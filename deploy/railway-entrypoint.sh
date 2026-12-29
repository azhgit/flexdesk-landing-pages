#!/usr/bin/env bash
# Runs before the official WordPress entrypoint. Runbook: docs/runbooks/railway-demo.md
set -euo pipefail

# 1. Apache allows one MPM. mod_php needs prefork. On Railway the container started with a second
#    MPM enabled ("AH00534: More than one MPM loaded") although the same image ran fine locally,
#    so enforce prefork at start, not only at build time.
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod -q mpm_prefork
echo "railway-entrypoint: MPM enabled: $(ls /etc/apache2/mods-enabled | grep '^mpm_' | tr '\n' ' ')"

# 2. Railway mounts volumes owned by root; Apache workers run as www-data and must write uploads
#    (media uploads, and files the seed imports with `wp --allow-root`).
uploads=/var/www/html/wp-content/uploads
mkdir -p "$uploads"
chown -R www-data:www-data "$uploads"

exec docker-entrypoint.sh "$@"
