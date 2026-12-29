# Runbook: monthly site health and security (WP Engine)

Script: `qa/site-health.sh`. Run it monthly per client site, and right after any security advisory for a plugin the client uses.

## Monthly routine

1. Run the check against production:

   ```bash
   cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
   WP="ssh install@install.ssh.wpengine.net wp" \
   WP_APP_USER=ops-admin WP_APP_PASSWORD="xxxx xxxx xxxx xxxx xxxx xxxx" \
   WPSCAN_API_TOKEN=xxxx qa/site-health.sh
   ```

   Replace `install` with the WP Engine install name. Exit code 1 = at least one FAIL.
   The Application Password (Users → Profile → Application Passwords) lets the script read the **web** PHP version. Without it, the script only sees the CLI PHP and says so with a WARN.
2. Fix every FAIL the same day. Plan every WARN in the next update window.
3. Apply updates with the procedure below.
4. Write the result in the client's maintenance log: date, versions before → after, issues found.

## Update procedure

Never update production first. A plugin update can break the form or the tracking with no visible error.

1. **Back up.** Create a WP Engine backup point on production. Write down its timestamp.
2. **Copy production → staging**, so staging has the real plugins and data.
3. **Update on staging**, in this order:
   1. WordPress core minor (security) releases.
   2. Plugins, one at a time for the ones that touch forms, tracking, cache or SEO. Check the changelog for "breaking" or "requires PHP".
   3. WordPress core major releases, only after the plugins support it.
4. **Run the QA suite on staging:**
   - `npm run qa` (form + conversions fire once)
   - `npm run qa:visual` (layout did not move)
   - `npm run qa:perf` (no CWV regression)
5. **Submit one real form** with GTM Preview open.
6. **Repeat the updates on production**, then run `qa/golive-check.sh` and the conversion monitor workflow once.
7. **Rollback:** restore the backup point from step 1.

## PHP upgrade procedure

Two different questions:

1. **Is the branch supported?** (php.net/supported-versions) 8.1 ended 2025-12-31; 8.2 ends 2026-12-31; 8.3 ends 2027-12-31.
2. **Is the patch release current?** A supported branch on an old patch release is still exploitable. PHP2Shell (CVE-2026-109618/109619, unauthenticated RCE, exploited in the wild, CISA KEV 2026-10-26) affected every PHP from 5.4 to 8.5.11. The 2026-11-19 release (8.2.36, 8.3.37, 8.4.28, 8.5.13) fixed it fully plus 17 more CVEs.

The theme's minimum is **PHP 8.3** (`style.css`). Production sites must run the **latest patch** of 8.3, 8.4 or 8.5. Update `min_patch` in `qa/site-health.sh` after every PHP security release (php.net/ChangeLog-8.php).

1. On staging, set the new PHP version in the WP Engine portal (per environment).
2. Turn on logging: `WP_DEBUG` true, `WP_DEBUG_DISPLAY` false, `WP_DEBUG_LOG` to a path outside the web root (see findings below).
3. Run the QA suite, then click through wp-admin (ACF screens, plugin settings).
4. Read the log for `Deprecated` and `Fatal error`. A deprecation is a future fatal on the next PHP version.
5. Switch production. Watch the log and the conversion monitor for 24 hours.

## What `site-health.sh` checks

| Section | FAIL | WARN |
| --- | --- | --- |
| Core | minor (security) update available | major update available |
| Plugins / themes | — | update available; inactive plugins; more than one inactive theme |
| Vulnerabilities (WPScan) | installed version < `fixed_in`, or no fix yet | token not set |
| PHP (web runtime) | end-of-life branch; patch release older than `min_patch`; runtime endpoint unreadable | CLI-only check; CLI ≠ web version; patched 8.2; Apache mod_php; `session.upload_progress.enabled` on |
| Integrity | core or plugin files differ from checksums; PHP files in uploads | plugins without checksums (premium / not on wordpress.org) |
| Hardening | `WP_DEBUG_DISPLAY` on | `DISALLOW_FILE_EDIT` off |
| Admin users | a user named `admin` | more than 3 administrators |
| Exposed files | `debug.log`, `.env`, `wp-config.php.bak` return HTTP 200 | — |
| Information disclosure | — | usernames in REST `/wp/v2/users` or `?author=1`; PHP version in `X-Powered-By` |
| Security headers | — | missing HSTS, `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options` / CSP `frame-ancestors` |
| XML-RPC | — | `xmlrpc.php` answers |

The vulnerability lookup sends the plugin slugs to wpscan.com. The free WPScan token allows 25 requests per day, which covers about one site per day.

## Findings

- **2026-11-27, local site (`flexdesk.local`)**: exit 1 with 2 FAILs.
  1. `wp-content/debug.log` returned HTTP 200. Anyone could download PHP errors, file paths and SQL errors. Fix for any environment: write the log outside the web root, for example `define('WP_DEBUG_LOG', '/home/site/logs/wp-debug.log');` (a path is supported since WordPress 5.1). Run the script on WP Engine to confirm what production returns; this was not tested there.
  2. Administrator named `admin`. Acceptable on a local dev site. On production, create a new admin, move content to it, and delete `admin`.
  - WARNs: 3 inactive default themes, `DISALLOW_FILE_EDIT` off, `xmlrpc.php` answers.
- **Logic tests**: `version_lt` compares numerically (`4.1.2 < 4.1.10` is true). With a mocked WPScan response for version 1.5.0, a vulnerability fixed in 1.2.0 passes; one fixed in 1.6.0 and one with no fix fail.
- **SSH quoting**: `ssh` joins its arguments with spaces and the remote shell parses them again. Without quoting, `wp eval 'echo PHP_VERSION;'` failed with `Too many positional arguments: PHP_VERSION`. The script now quotes arguments with `printf %q` when `WP` starts with `ssh`. Verified with a fake `ssh` that re-parses the command like a remote shell; the output matched the local run.
- **2026-11-27, PHP patch check** (fake WP-CLI, 12 versions): 8.1.34 FAIL (end-of-life); 8.2.35 FAIL; 8.2.36 WARN; 8.3.30 / 8.3.36 FAIL; 8.3.37 / 8.3.40 PASS; 8.4.27 FAIL; 8.4.28 PASS; 8.5.12 FAIL; 8.5.13 PASS; 8.6.0 PASS. Real local site: **FAIL, PHP 8.3.30** is missing the PHP2Shell and November fixes, and `session.upload_progress.enabled` is on. Fix: update PHP in Local (Site → Overview → PHP version).
- **Not tested**: a real WP Engine SSH session, the core-update branches (the local site is on the latest core) and a real WPScan API call (no token).

## PHP2Shell / phpAfterShell response (Oct–Nov 2026)

**What happened.** PHP2Shell (CVE-2026-109618, CVE-2026-109619, CVSS 9.2) is an unauthenticated RCE in the PHP engine, exploited in the wild (CISA KEV, 2026-10-26). phpAfterShell (CVE-2026-126714) and CVE-2026-115560 followed in November with public PoCs. A fully updated WordPress, theme and plugins do not help: the bug is in PHP itself.

**Which version is enough.** Many advisories list the October releases (8.2.35 / 8.3.36 / 8.4.27 / 8.5.12). Those fix PHP2Shell only. The November 19 releases (**8.2.36 / 8.3.37 / 8.4.28 / 8.5.13**) also fix phpAfterShell, CVE-2026-115560 and an incomplete PHP2Shell fix (CVE-2026-129481). `qa/site-health.sh` uses the November versions.

### Per client site

1. **Check the web runtime, not the CLI.** `php -v` and WP-CLI show the CLI binary. PHP-FPM or mod_php can be a different build with a different `php.ini`. Run `qa/site-health.sh` with `WP_APP_USER` / `WP_APP_PASSWORD`; it reads the version, SAPI and `session.upload_progress.enabled` from `GET /wp-json/flexdesk/v1/runtime` (admins only, `inc/health.php`).
2. **Update PHP** on the host to the latest patch of 8.3+, and restart PHP-FPM so every worker runs the new build.
3. **Backports:** if the host ships an old branch with vendor patches (CloudLinux, distro packages), the version number says nothing. Ask the host for the package changelog that names the CVEs.
4. **Do not rely on a WAF** (Cloudflare etc.). It blocks known payloads only. Updating PHP is the only full fix.
5. **Turn off** `session.upload_progress.enabled` unless a feature needs it.
6. **Check for a past compromise.** Patching does not prove the site was not hit between 2026-10-21 and the patch date:
   1. Run the Integrity section of `qa/site-health.sh` (core / plugin checksums, PHP files in uploads).
   2. Review web server and PHP error logs for that window: unexpected POSTs to unusual paths, PHP fatal errors about memory, new admin logins.
   3. List administrators (`wp user list --role=administrator`) and compare with the expected list.
   4. If anything is suspicious: follow "If a site is hacked", and rotate the DB password, WordPress salts (`wp config shuffle-salts`), Application Passwords and third-party API keys (CRM, Zapier, Ads API).
7. **Tell the account manager** the same day which sites were on a vulnerable version, for how long, and what the checks found.

### Verification (2026-11-27, local site)

| Test | Result |
| --- | --- |
| `GET /runtime` without auth, or wrong password | 401 `rest_forbidden` (version not disclosed) |
| `GET /runtime` with Application Password | `{"php_version":"8.3.30","php_sapi":"fpm-fcgi","session_upload_progress":true}` |
| Fake CLI 8.3.37 + real web 8.3.30, with password | WARN CLI ≠ web; **FAIL** 8.3.30 |
| Same, without password (old behaviour) | WARN not verified; **false PASS** on 8.3.37 |
| Planted `uploads/2026/11/thumb.php` | FAIL: possible web shell |
| Appended a line to `query-monitor.php` | FAIL: plugin files differ from checksums |

All test files and Application Passwords were removed afterwards; `wp plugin verify-checksums query-monitor` passes again.

**Local site status (2026-11-27, after updating Local): patched.** Web runtime PHP 8.3.37 (`fpm-fcgi`), `session.upload_progress.enabled` off, core and plugin checksums clean, no PHP files in uploads. Local still has PHP 8.2.29 installed (unused); remove it in Local's settings.

**Recheck findings (same day):**

- Bug fixed: `wp plugin verify-checksums --format=json` prints plain text (`Success: …`) when all plugins pass, so `jq` failed and no result was shown. The script now uses the exit code; verified clean (PASS) and tampered (FAIL).
- New checks, all WARN on the local site: REST `/wp/v2/users` and `?author=1` reveal the `admin` username; `X-Powered-By: PHP/8.3.37`; no HSTS, `X-Content-Type-Options`, `Referrer-Policy` or framing protection.
- Still FAIL: public `debug.log`, administrator named `admin`. Still WARN: `DISALLOW_FILE_EDIT` off, `xmlrpc.php` answers, 3 inactive themes.
- Not in this script: the lead endpoint has no rate limit (bots that run JS create fake leads and fake Ads conversions), and the anonymous `wp_rest` nonce can expire inside cached pages (12–24 h). Both need code changes in `inc/lead-form.php`.

## If a site is hacked

1. Put the site in maintenance mode or restore the last clean backup point on a copy first, to confirm it is clean.
2. Reset all administrator passwords and the WordPress salts (`wp config shuffle-salts`), and rotate SFTP / SSH keys.
3. Find the entry point (the plugin from the vulnerability check, or the access logs) and update or remove it before restoring, or the site is reinfected.
4. Tell the account manager the same day, with what happened, what was exposed, and what is fixed.
