#!/usr/bin/env bash
# Post-launch checks for a client domain: DNS, redirects, SSL, indexing, GTM.
# Catches the classic "looked live but wasn't" launch bugs.
# Usage: EXPECT_GTM=GTM-ABC1234 qa/golive-check.sh example.com
# Runbook: docs/runbooks/go-live.md
set -uo pipefail

DOMAIN="${1:?Usage: qa/golive-check.sh <apex-domain>}"
EXPECT_GTM="${EXPECT_GTM:-}"
fails=0

pass() { printf '\033[32mPASS\033[0m  %s\n' "$1"; }
warn() { printf '\033[33mWARN\033[0m  %s\n' "$1"; }
fail() { printf '\033[31mFAIL\033[0m  %s\n' "$1"; fails=$((fails + 1)); }

# Status code and Location header of one request, no redirects followed.
head_of() { curl -s -o /dev/null -m 15 -w '%{http_code} %{redirect_url}' "$1"; }

echo "== DNS"
for host in "$DOMAIN" "www.$DOMAIN"; do
  ips=$(dig +short "$host" A | grep -E '^[0-9.]+$' | tr '\n' ' ')
  [ -n "$ips" ] && pass "$host resolves: $ips" || fail "$host has no A record (directly or via CNAME)"
done
# Moving a site must never move email. Missing MX after a DNS change = client email is down.
mx=$(dig +short "$DOMAIN" MX | tr '\n' ' ')
if [ "$mx" = "0 . " ]; then
  pass "Null MX (RFC 7505): domain is set to receive no email"
elif [ -n "$mx" ]; then
  pass "MX records still present: $mx"
else
  warn "No MX records. Confirm the client has no email on this domain."
fi

echo "== Primary host and redirects"
final=$(curl -sL -o /dev/null -m 20 -w '%{url_effective}' "https://$DOMAIN/")
primary=$(echo "$final" | sed -E 's#^https?://([^/]+).*#\1#')
case "$final" in
  https://*) pass "Primary URL: $final" ;;
  *) fail "https://$DOMAIN/ does not end on HTTPS: $final" ;;
esac
for url in "http://$DOMAIN/" "http://www.$DOMAIN/" "https://www.$DOMAIN/" "https://$DOMAIN/"; do
  host=$(echo "$url" | sed -E 's#^https?://([^/]+).*#\1#')
  [ "$url" = "https://$primary/" ] && continue
  read -r code location <<<"$(head_of "$url")"
  if [[ "$code" =~ ^30[178]$ && "$location" == "https://$primary/"* ]]; then
    pass "$url → $code → $location"
  elif [[ "$code" == "302" && "$location" == "https://$primary/"* ]]; then
    warn "$url → 302 (temporary). Use 301 so search engines move rankings."
  elif [[ "$code" =~ ^30[178]$ ]] \
    && [ "$(curl -sL -o /dev/null -m 20 -w '%{url_effective}' "$url")" = "https://$primary/" ]; then
    # Reaches the primary URL, but through an extra hop. Each hop adds latency on mobile.
    warn "$url reaches https://$primary/ in 2+ hops (first: $location). One 301 is better."
  else
    fail "$url should 301 to https://$primary/ (got $code ${location:-no Location})"
  fi
done

echo "== SSL"
cert=$(echo | openssl s_client -connect "$primary:443" -servername "$primary" 2>/dev/null | openssl x509 2>/dev/null)
if [ -z "$cert" ]; then
  fail "No certificate on $primary:443"
else
  expiry=$(echo "$cert" | openssl x509 -noout -enddate | cut -d= -f2)
  echo "$cert" | openssl x509 -noout -checkend $((14 * 86400)) >/dev/null \
    && pass "Certificate valid > 14 days (expires $expiry)" \
    || fail "Certificate expires within 14 days ($expiry)"
  # Let's Encrypt and most hosts issue SAN certs: the cert must cover both hosts.
  sans=$(echo "$cert" | openssl x509 -noout -ext subjectAltName 2>/dev/null | grep -oE 'DNS:[^, ]+' | sed 's/^DNS://')
  for host in "$DOMAIN" "www.$DOMAIN"; do
    covered=no
    for san in $sans; do
      # A wildcard (*.example.com) covers exactly one label: www.example.com, not example.com.
      if [ "$san" = "$host" ] || { [[ "$san" == '*.'* ]] && [ "${host#*.}" = "${san#\*.}" ]; }; then
        covered=yes
      fi
    done
    [ "$covered" = yes ] && pass "Certificate covers $host" || fail "Certificate does not cover $host (SAN: $(echo $sans))"
  done
fi

echo "== Indexing"
headers=$(curl -sI -m 15 "$final")
html=$(curl -s -m 20 "$final")
# The #1 WordPress launch bug: "Discourage search engines" left on from staging.
if echo "$headers" | grep -qi '^x-robots-tag:.*noindex'; then
  fail "X-Robots-Tag: noindex header on production"
elif echo "$html" | grep -Eqi '<meta[^>]+name=["'"'"']robots["'"'"'][^>]+noindex'; then
  fail "<meta name=robots content=noindex> on production (Settings → Reading → Discourage search engines?)"
else
  pass "No noindex on the home page"
fi
robots=$(curl -s -m 15 "https://$primary/robots.txt")
if echo "$robots" | tr -d '\r' | grep -Eq '^Disallow:[[:space:]]*/[[:space:]]*$'; then
  fail "robots.txt has 'Disallow: /'"
else
  pass "robots.txt does not block the whole site"
fi

echo "== Tracking"
gtm_ids=$(echo "$html" | grep -oE 'GTM-[A-Z0-9]{4,10}' | sort -u | tr '\n' ' ')
if [ -z "$gtm_ids" ]; then
  fail "No GTM container on the page"
elif [ -n "$EXPECT_GTM" ] && [[ " $gtm_ids " != *" $EXPECT_GTM "* ]]; then
  fail "GTM on page ($gtm_ids) is not the expected production container $EXPECT_GTM"
else
  pass "GTM container on page: $gtm_ids"
fi
# A staging GTM environment adds gtm_auth / gtm_preview to the snippet. On prod that means
# live traffic goes to the staging environment and real conversions are lost.
echo "$html" | grep -q 'gtm_auth=\|gtm_preview=' \
  && fail "GTM snippet has gtm_auth / gtm_preview: staging environment on production" \
  || pass "GTM snippet uses the live environment"

echo
if [ "$fails" -gt 0 ]; then
  printf '\033[31m%d check(s) failed.\033[0m\n' "$fails"
  exit 1
fi
printf '\033[32mAll checks passed.\033[0m\n'
