# Runbook: public demo on Railway

The public portfolio demo runs on Railway: one WordPress service built from this repo, one MySQL service, one volume for uploads. Demo mode is on (`docs/runbooks/demo-site.md`).

| | |
| --- | --- |
| Project | `flexdesk-demo` (personal Railway workspace), environment `production` |
| URL | https://wordpress-production-622fbbd9.up.railway.app |
| Services | `wordpress` (Dockerfile `deploy/Dockerfile`), `MySQL` (Railway template) |
| Volume | `wordpress-uploads` → `/var/www/html/wp-content/uploads` |
| Cost | Railway Hobby plan, usage-based (about US$5/month for this size) |

## How it is built

```
repo (theme) → deploy/Dockerfile → image: wordpress:php8.3-apache + theme + SCF + WP-CLI
                                     └─ on start: official entrypoint copies /usr/src/wordpress → /var/www/html
wordpress ──(private network)── MySQL
    └─ volume: wp-content/uploads only
```

Decisions:

1. **Code in the image, only uploads on the volume.** Every deploy starts from a clean copy of WordPress + theme + plugin. If the whole `/var/www/html` were on the volume, the entrypoint would see existing files and never copy the new theme.
2. **Plugins are pinned in the Dockerfile** (`SCF_VERSION`, `ELEMENTOR_VERSION`) and `DISALLOW_FILE_MODS` blocks installs from wp-admin. A plugin update is a reviewed commit, like on a client site with a deploy pipeline.
3. **Configuration is environment variables**, never Git: `WORDPRESS_DB_*` reference the MySQL service (`${{MySQL.MYSQLHOST}}` …), 8 `WORDPRESS_*_KEY/SALT` secrets (random, set once; changing them logs everyone out), and `WORDPRESS_CONFIG_EXTRA`:

   ```php
   define('FLEXDESK_DEMO_MODE', true);
   define('FLEXDESK_GTM_ID', 'GTM-PR8BZNKV');   // live container: the demo is this portfolio's "production"
   define('WP_ENVIRONMENT_TYPE', 'staging');    // seed.php runs without `force`
   define('DISALLOW_FILE_EDIT', true);
   define('DISALLOW_FILE_MODS', true);
   ```

4. **HTTPS:** Railway ends TLS at its proxy. The official image's `wp-config.php` sets `$_SERVER['HTTPS'] = 'on'` from `X-Forwarded-Proto`, so WordPress builds `https://` URLs.
5. **Volume permissions:** Railway mounts volumes owned by root; `deploy/railway-entrypoint.sh` runs `chown -R www-data` on uploads before Apache starts.
6. **One Apache MPM:** the first Railway deploy crashed in a loop with `AH00534: apache2: Configuration error: More than one MPM loaded`, although the same image passed locally. `mod_php` needs `mpm_prefork`, so the entrypoint removes `mpm_event` / `mpm_worker` from `mods-enabled` at every start and logs `railway-entrypoint: MPM enabled: …`. Tested locally by enabling `mpm_event` on purpose: `apache2ctl -t` → `Syntax OK`.
7. **No `railway.json`:** Railway stops reading `railway.json` / `railway.toml` on 2026-12-01 and new services cannot opt in. The Dockerfile path and restart policy are service settings instead.
8. **`.dockerignore`** keeps the image to what runs: no `vendor/`, `node_modules/`, `qa/`, `docs/`, `.git`. `seed/` stays (the demo needs it).

## Deploy

**Automatic:** the `wordpress` service follows GitHub repo, branch `main`. Every merge to `main` builds `deploy/Dockerfile` and deploys. Check the result:

```bash
cd "$HOME/Local Sites/flexdesk/app/public/wp-content/themes/flexdesk"
railway deployment list --service wordpress --json    # newest first; wait for SUCCESS
```

Setup (2026-11-28): the Railway GitHub App needs access to the repo first (GitHub → `https://github.com/apps/railway-app/installations/new` → only `flexdesk`). Without it, connecting the source fails with "User does not have access to the repo".

**Manual (testing a branch before merge):** `railway up` deploys the local folder to the same live service, so the next merge to `main` replaces it.

```bash
railway up --service wordpress --detach -m "what changed"
```

Deploys change code only. The database (pages, seed content) and the uploads volume stay. After content changes in `seed/seed.php`, rerun the seed (see First install).

## First install (once, after the first deploy)

```bash
railway ssh --service wordpress -- wp --allow-root core install \
  --url=https://wordpress-production-622fbbd9.up.railway.app --title="FlexDesk demo" \
  --admin_user=<user> --admin_password=<strong> --admin_email=<email> --skip-email
railway ssh --service wordpress -- wp --allow-root plugin activate secure-custom-fields
railway ssh --service wordpress -- wp --allow-root theme activate flexdesk
railway ssh --service wordpress -- wp --allow-root rewrite structure '/%postname%/'
railway ssh --service wordpress -- wp --allow-root eval-file wp-content/themes/flexdesk/seed/seed.php
railway ssh --service wordpress -- chown -R www-data:www-data /var/www/html/wp-content/uploads
```

The seed is idempotent: rerun the `eval-file` line after content changes. A promo banner added in wp-admin survives a reseed (the seed keeps `promo_banner` rows; everything else in a landing page's sections is rewritten). The demo guide links the Elementor page only when it exists (`scripts/elementor-variant.php`, see `elementor-variant.md`).

## Verified before the first Railway deploy (2026-11-27)

Same image, run locally with `mysql:8.4` in Docker:

- install, SCF, theme, seed: all succeeded (3 locations, 4 LPs, demo guide).
- `/`, 4 LPs: HTTP 200; LP HTML has `GTM-PR8BZNKV`, demo notice, `noindex`, `fd_hp`, images from the uploads volume.
- Playwright (`BLOCK_VENDOR_TAGS=1`): 12/12 on `/toronto-king-west/`.

Gotcha: in zsh, `W="docker exec … wp"; $W …` does not split into words (command not found). Use a function or write the command out.
