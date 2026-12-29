# Runbook: PHPCS (security, i18n, PHP compatibility)

Ruleset: `phpcs.xml.dist`. Workflow: `.github/workflows/phpcs.yml` (every PR that touches PHP, and pushes to `main`).

## Commands

```bash
cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
composer install
composer lint                                   # = vendor/bin/phpcs
vendor/bin/phpcs inc/schema.php                 # one file
vendor/bin/phpcs --runtime-set testVersion 8.4- # "what breaks if we move to PHP 8.4?"
```

Composer is not installed globally on this Mac. Install it with `brew install composer`, or run a downloaded `composer.phar` with Local's PHP.

## What the ruleset checks

| Area | Rules | Catches |
| --- | --- | --- |
| PHP compatibility | `PHPCompatibilityWP`, `testVersion 8.3-` | Syntax newer than 8.3; features removed or deprecated in later versions |
| Security | `WordPress.Security`, `WordPress.DB.PreparedSQL*` | Unescaped output, unsanitized / unslashed input, missing nonce, SQL without `$wpdb->prepare()` |
| i18n | `WordPress.WP.I18n` (text domain `flexdesk`) | Missing or wrong text domain |
| WordPress API | `DeprecatedFunctions`, `DeprecatedParameters` (min WP 6.5) | Deprecated core functions |
| Bugs | `StrictComparisons`, `StrictInArray`, `DevelopmentFunctions` | `==`, `in_array()` without strict, `var_dump` / `error_log` left in |

**Formatting is not enforced.** The theme uses spaces and short arrays, not the WordPress tab / `array()` style. The full `WordPress` standard would report hundreds of formatting issues and hide the security ones. If the team adopts a format later, add it as a separate, auto-fixable rule set (`phpcbf`).

## Design decisions

- **`testVersion` = `8.3-`**, matching `style.css` "Requires PHP: 8.3" (WordPress refuses to activate the theme below it), `composer.json` and `README.md`. History: 8.1 → 8.2 → 8.3 on 2026-11-27. 8.3 was moved forward from January 2027 after PHP2Shell (CVE-2026-109618/109619): PHP shipped no fix for end-of-life branches, and 8.2 reaches end-of-life on 2026-12-31. `testVersion` checks syntax only. Runtime vulnerabilities depend on the patch release, which `qa/site-health.sh` checks.
- **PHPCompatibility `10.0.0-alpha2`, pinned.** The stable 9.3.5 does not know PHP 8.x changes, so it cannot prepare a PHP upgrade. `10.0.0-alpha3` requires PHPCS 4, but WPCS 3.4 requires PHPCS 3. `alpha2` supports both, so it is the newest version that installs next to WPCS. Revisit when PHPCompatibility 10 is stable or WPCS supports PHPCS 4.
- **Warnings fail CI too.** The PHP 8.4 deprecations are warnings. A deprecation is a future fatal error.
- **Intentional exceptions use an inline ignore with a reason**, never a disabled rule: `// phpcs:ignore <Sniff.Code> -- reason`. Example: `inc/lead-form.php` logs `wp_mail` failures with `error_log()` on purpose.

## Verification (2026-11-27)

1. All 13 PHP files scanned. One finding: the intentional `error_log()` in `inc/lead-form.php`, now marked with an inline ignore. Exit 0.
2. A probe file with one known violation per line. Every rule fired:

   | Probe | Result |
   | --- | --- |
   | `echo $_GET['q'];` | error: not escaped, not sanitized, not unslashed; warning: no nonce |
   | `$wpdb->query("… {$_POST['id']}")` | error: use `$wpdb->prepare()` |
   | `esc_html_e('Hello', 'wrong-domain')` | error: text domain mismatch |
   | `$a == '1'` | error: loose comparison |
   | `in_array($a, [...])` | warning: no strict |
   | `function f(string $x = null)` | warning: implicit nullable, deprecated in PHP 8.4 |
   | `readonly class Money {}` | error: needs PHP 8.2 (probe ran with `testVersion 8.1-`) |
   | `var_dump($a)` | warning: debug code |

## Limit: PHPCS would not have caught the dataLayer bug

`echo wp_json_encode(...)` is **not** reported as unescaped output: WPCS treats `wp_json_encode` as safe. But inside a `<script>` tag it is only safe with `JSON_HEX_TAG`. Static analysis finds known patterns; context bugs still need review and a real browser test.
