#!/usr/bin/env bash
# Monthly WordPress health and security check: updates, known vulnerabilities,
# PHP version, hardening, admin users, exposed files. Exits 1 on any FAIL.
#
# WP is the WP-CLI command for the target site:
#   Local:     WP="wp"                                              (inside the `flexdesk` shell)
#   WP Engine: WP="ssh install@install.ssh.wpengine.net wp"
# Optional: WPSCAN_API_TOKEN (free tier: 25 requests/day) for vulnerability lookups.
# Recommended: WP_APP_USER + WP_APP_PASSWORD (an admin's Application Password) to read the
#   PHP version of the web runtime (PHP-FPM / mod_php). Without them, only the CLI PHP is
#   checked, and it can differ from what serves the site.
# INSECURE=1 skips TLS verification (LocalWP self-signed certificate only).
#
# Usage: WP="wp" qa/site-health.sh
# Runbook: docs/runbooks/site-health.md
set -uo pipefail

WP="${WP:-wp}"
fails=0

pass() { printf '\033[32mPASS\033[0m  %s\n' "$1"; }
warn() { printf '\033[33mWARN\033[0m  %s\n' "$1"; }
fail() { printf '\033[31mFAIL\033[0m  %s\n' "$1"; fails=$((fails + 1)); }
wp_() {
  # ssh joins its arguments with spaces and the remote shell parses them again, so
  # `wp eval 'echo PHP_VERSION;'` would arrive split into words. Quote them first.
  if [[ "${WP%% *}" == *ssh ]]; then
    $WP "$(printf '%q ' "$@")" 2>/dev/null
  else
    $WP "$@" 2>/dev/null
  fi
}
# True when version $1 is lower than $2.
version_lt() { [ "$1" != "$2" ] && [ "$(printf '%s\n%s\n' "$1" "$2" | sort -V | head -1)" = "$1" ]; }

home=$(wp_ option get home) || { echo "WP-CLI failed. Check the WP variable: $WP"; exit 2; }
echo "Site: $home"

echo "== WordPress core"
core=$(wp_ core version)
updates=$(wp_ core check-update --format=json)
if [ -z "$updates" ] || [ "$updates" = "[]" ]; then
  pass "Core $core is the latest"
elif echo "$updates" | jq -e 'any(.[]; .update_type == "minor")' >/dev/null; then
  # Minor releases (6.8.1 → 6.8.2) are security and bug fixes. Apply them now.
  fail "Core $core has a minor (security) update: $(echo "$updates" | jq -r '[.[] | select(.update_type == "minor") | .version] | join(", ")')"
else
  warn "Core $core has a major update: $(echo "$updates" | jq -r '[.[].version] | join(", ")'). Test on staging first."
fi

echo "== Plugins and themes"
plugins=$(wp_ plugin list --format=json --fields=name,status,version,update,update_version)
echo "$plugins" | jq -r '.[] | select(.update == "available") | "\(.name) \(.version) → \(.update_version)"' \
  | while read -r line; do warn "Plugin update: $line"; done
echo "$plugins" | jq -e 'all(.[]; .update != "available")' >/dev/null && pass "All plugins up to date"
# Inactive code can still be reached directly over HTTP. Delete what you do not use.
inactive=$(echo "$plugins" | jq -r '[.[] | select(.status == "inactive") | .name] | join(", ")')
[ -n "$inactive" ] && warn "Inactive plugins (delete them): $inactive" || pass "No inactive plugins"
themes=$(wp_ theme list --format=json --fields=name,status,update)
inactive_themes=$(echo "$themes" | jq -r '[.[] | select(.status == "inactive") | .name] | join(", ")')
theme_count=$(echo "$themes" | jq '[.[] | select(.status == "inactive")] | length')
# Keep exactly one default theme as a fallback; more is extra attack surface.
[ "$theme_count" -gt 1 ] && warn "Inactive themes (keep one default as fallback): $inactive_themes" || pass "Inactive themes: ${inactive_themes:-none}"

echo "== Known vulnerabilities (WPScan)"
if [ -z "${WPSCAN_API_TOKEN:-}" ]; then
  warn "WPSCAN_API_TOKEN not set: vulnerability lookup skipped"
else
  while read -r slug version; do
    resp=$(curl -s -m 20 -H "Authorization: Token token=$WPSCAN_API_TOKEN" "https://wpscan.com/api/v3/plugins/$slug")
    if ! echo "$resp" | jq -e --arg s "$slug" '.[$s]' >/dev/null 2>&1; then
      warn "$slug: no WPScan data ($(echo "$resp" | jq -r '.status // .error // "unknown response"' 2>/dev/null))"
      continue
    fi
    # Vulnerable when there is no fix yet, or the fix is newer than the installed version.
    hits=0
    while IFS=$'\t' read -r fixed title; do
      if [ "$fixed" = "null" ] || version_lt "$version" "$fixed"; then
        fail "$slug $version: $title (fixed in: $fixed)"; hits=1
      fi
    done < <(echo "$resp" | jq -r --arg s "$slug" '.[$s].vulnerabilities[]? | "\(.fixed_in // "null")\t\(.title)"')
    [ "$hits" -eq 0 ] && pass "$slug $version: no known open vulnerabilities"
  done < <(echo "$plugins" | jq -r '.[] | "\(.name) \(.version)"')
fi

echo "== PHP"
cli_php=$(wp_ eval 'echo PHP_VERSION;')
cli_up=$(wp_ eval 'echo (int) ini_get("session.upload_progress.enabled");')
# The web runtime can be a different PHP build with a different php.ini than WP-CLI uses.
# Judge the web runtime when we can read it; fall back to the CLI with a warning.
php="$cli_php"; up="$cli_up"; sapi="cli"
if [ -n "${WP_APP_USER:-}" ] && [ -n "${WP_APP_PASSWORD:-}" ]; then
  runtime=$(curl -s -m 15 ${INSECURE:+-k} -u "$WP_APP_USER:$WP_APP_PASSWORD" "${home/http:/https:}/wp-json/flexdesk/v1/runtime")
  if echo "$runtime" | jq -e '.php_version' >/dev/null 2>&1; then
    php=$(echo "$runtime" | jq -r '.php_version')
    sapi=$(echo "$runtime" | jq -r '.php_sapi')
    up=$(echo "$runtime" | jq -r 'if .session_upload_progress then 1 else 0 end')
    pass "Web runtime read: PHP $php ($sapi)"
    [ "$php" != "$cli_php" ] && warn "CLI PHP is $cli_php but the web runs $php. Judging the web runtime; update both."
  else
    fail "Could not read the web runtime (check WP_APP_USER / WP_APP_PASSWORD): $(echo "$runtime" | jq -r '.code // .' 2>/dev/null | head -c 120)"
  fi
else
  warn "Web runtime not verified: judging the CLI PHP ($cli_php), which can differ from PHP-FPM / mod_php. Set WP_APP_USER and WP_APP_PASSWORD."
fi
# Two separate questions:
#   1. Is the branch (8.3) still supported?  php.net/supported-versions
#   2. Is the patch release (8.3.37) new enough to include the latest security fixes?
# A supported branch on an old patch release is still exploitable.
# Update min_patch after every PHP security release: php.net/ChangeLog-8.php
#   2026-10-21: 8.2.35 / 8.3.36 / 8.4.27 / 8.5.12 fix PHP2Shell (CVE-2026-109618/109619).
#   2026-11-19: 8.2.36 / 8.3.37 / 8.4.28 / 8.5.13 also fix phpAfterShell (CVE-2026-126714),
#               CVE-2026-115560 and an incomplete PHP2Shell fix (CVE-2026-129481). Use these.
# Version numbers do not show vendor backports (e.g. distro or CloudLinux builds of 8.1).
# On such hosts, confirm the CVE fixes in the vendor changelog instead of trusting this check.
case "$php" in
  7.*|8.0.*|8.1.*) fail "PHP $php is end-of-life: PHP shipped no PHP2Shell fix for it (only vendor backports, if any)" ;;
  *)
    branch=$(echo "$php" | cut -d. -f1,2)
    case "$branch" in
      8.2) min_patch=8.2.36 ;;
      8.3) min_patch=8.3.37 ;;
      8.4) min_patch=8.4.28 ;;
      8.5) min_patch=8.5.13 ;;
      *) min_patch="" ;; # newer branch than this table: released with the fixes
    esac
    if [ -n "$min_patch" ] && version_lt "$php" "$min_patch"; then
      fail "PHP $php is missing security fixes: update to $min_patch or later"
    elif [ "$branch" = "8.2" ]; then
      warn "PHP $php is patched, but 8.2 security support ends 2026-12-31. Move to 8.3+."
    else
      pass "PHP $php is a supported, patched release"
    fi
    ;;
esac
# Apache mod_php had the highest PHP2Shell risk: exploits ran before any site code.
[ "$sapi" = "apache2handler" ] && warn "PHP runs as Apache mod_php: highest-risk setup for PHP2Shell. Prefer PHP-FPM."
# CVE-2026-115560 (session deserialization): CERT-EU mitigation is to turn upload progress off.
# PHP turned it off by default on 2026-11-19; older php.ini files may still turn it on.
[ "$up" = "0" ] \
  && pass "session.upload_progress.enabled is off" \
  || warn "session.upload_progress.enabled is on: turn it off unless an upload progress bar needs it (CVE-2026-115560)"

echo "== Integrity (signs of a past compromise)"
# Patching stops future attacks. It does not prove the site was not hit before the patch.
if wp_ core verify-checksums >/dev/null; then
  pass "WordPress core files match the official checksums"
else
  fail "WordPress core files differ from the official checksums: run 'wp core verify-checksums' and inspect"
fi
# Only plugins from wordpress.org have checksums; others are reported as unverifiable.
# Exit 0 prints "Success: Verified N of N plugins." (text, not JSON). Only a failure prints JSON.
if pc_out=$(wp_ plugin verify-checksums --all --format=json); then
  pass "Plugin files match their wordpress.org checksums"
else
  pc=$(echo "$pc_out" | grep -m1 '^\[')
  modified=$(echo "$pc" | jq -r '[.[] | select(.message | test("Could not retrieve") | not) | "\(.plugin_name): \(.file)"] | .[:5] | join(", ")')
  unverifiable=$(echo "$pc" | jq -r '[.[] | select(.message | test("Could not retrieve")) | .plugin_name] | unique | join(", ")')
  [ -n "$modified" ] && fail "Plugin files differ from checksums: $modified"
  [ -n "$unverifiable" ] && warn "No checksums (not on wordpress.org, or premium): $unverifiable. Compare with a fresh copy."
  [ -z "$modified" ] && [ -z "$unverifiable" ] && fail "wp plugin verify-checksums failed without details: run it by hand"
fi
# Uploads should hold media, not code. A PHP file there is the classic web shell location.
# Tiny index.php files ("Silence is golden") are normal and skipped.
shells=$(wp_ eval '
  $dir = wp_upload_dir()["basedir"];
  if (!is_dir($dir)) { return; }
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $f) {
    if (preg_match("/\.(php\d?|phtml|phar)$/i", $f->getFilename()) && !($f->getFilename() === "index.php" && $f->getSize() < 100)) {
      echo substr($f->getPathname(), strlen($dir)), "\n";
    }
  }')
[ -z "$shells" ] && pass "No PHP files in uploads" || fail "PHP files in uploads (possible web shell): $(echo "$shells" | head -5 | tr '\n' ' ')"

echo "== Hardening (wp-config.php)"
[ "$(wp_ config get DISALLOW_FILE_EDIT)" = "1" ] \
  && pass "DISALLOW_FILE_EDIT is on" \
  || warn "DISALLOW_FILE_EDIT is off: a stolen admin login can edit PHP from wp-admin"
display=$(wp_ eval 'echo (WP_DEBUG && WP_DEBUG_DISPLAY) ? "on" : "off";')
[ "$display" = "off" ] && pass "Errors are not displayed to visitors" || fail "WP_DEBUG_DISPLAY is on: PHP errors and paths are shown to visitors"

echo "== Admin users"
admins=$(wp_ user list --role=administrator --field=user_login | tr '\n' ' ')
echo " $admins " | grep -qi ' admin ' && fail "An administrator is named 'admin' (first guess in brute-force attacks)" || pass "No 'admin' username"
count=$(echo "$admins" | wc -w | tr -d ' ')
[ "$count" -le 3 ] && pass "$count administrator(s): $admins" || warn "$count administrators: $admins. Remove people who no longer need it."

echo "== Exposed files"
for path in wp-content/debug.log .env wp-config.php.bak; do
  code=$(curl -sk -o /dev/null -m 15 -w '%{http_code}' "$home/$path")
  [ "$code" = "200" ] && fail "$home/$path is publicly readable (HTTP 200)" || pass "$path not served (HTTP $code)"
done
echo "== Information disclosure"
# Login usernames: public REST and author archives reveal them, which halves a brute-force attack.
users=$(curl -sk -m 15 "$home/wp-json/wp/v2/users" | jq -r '[.[]?.slug] | join(", ")' 2>/dev/null)
[ -n "$users" ] && warn "REST /wp/v2/users lists usernames publicly: $users" || pass "REST does not list users publicly"
author=$(curl -sk -o /dev/null -m 15 -w '%{redirect_url}' "$home/?author=1")
[[ "$author" == */author/* ]] && warn "?author=1 reveals a username: $author" || pass "?author=1 does not reveal a username"
https_home="${home/http:/https:}"
headers=$(curl -skI -m 15 "$https_home/")
# A version in X-Powered-By tells scanners exactly which CVEs to try (php.ini: expose_php = Off).
powered=$(echo "$headers" | grep -i '^x-powered-by:' | tr -d '\r')
echo "$powered" | grep -qE '[0-9]+\.[0-9]+' && warn "PHP version disclosed: $powered (set expose_php = Off)" || pass "No PHP version in headers"

echo "== Security headers ($https_home)"
for h in "strict-transport-security|HSTS: browsers always use HTTPS" \
         "x-content-type-options|stops MIME sniffing" \
         "referrer-policy|limits URL leaks (gclid, utm) to other sites"; do
  name=${h%%|*}; why=${h#*|}
  echo "$headers" | grep -qi "^$name:" && pass "$name present" || warn "$name missing ($why)"
done
# Clickjacking: either header blocks framing of the form and wp-login.php.
echo "$headers" | grep -qiE '^x-frame-options:|^content-security-policy:.*frame-ancestors' \
  && pass "Framing restricted (X-Frame-Options or CSP frame-ancestors)" \
  || warn "x-frame-options / CSP frame-ancestors missing (clickjacking)"

echo "== XML-RPC"
xmlrpc=$(curl -sk -m 15 -X POST -H 'Content-Type: text/xml' \
  -d '<?xml version="1.0"?><methodCall><methodName>system.listMethods</methodName></methodCall>' "$home/xmlrpc.php")
echo "$xmlrpc" | grep -q '<methodResponse>' \
  && warn "xmlrpc.php answers requests: block it unless Jetpack or the mobile app needs it" \
  || pass "xmlrpc.php does not answer"

echo
if [ "$fails" -gt 0 ]; then
  printf '\033[31m%d check(s) failed.\033[0m\n' "$fails"
  exit 1
fi
printf '\033[32mAll checks passed.\033[0m\n'
