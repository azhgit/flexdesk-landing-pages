# Public demo image: official WordPress + this theme + Secure Custom Fields + Elementor (free) + WP-CLI.
# Code lives in the image (a fresh copy on every deploy); only uploads live on a volume.
# Runbook: docs/runbooks/railway-demo.md
FROM wordpress:php8.3-apache

# Plugins come from the image, so pin them here (wp-admin installs are disabled: DISALLOW_FILE_MODS).
ARG SCF_VERSION=6.9.10
# Elementor is only for the page-builder comparison page (scripts/elementor-variant.php). Same version as local.
ARG ELEMENTOR_VERSION=4.4.2

RUN apt-get update \
 && apt-get install -y --no-install-recommends unzip less default-mysql-client \
 && rm -rf /var/lib/apt/lists/* \
 && curl -fsSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
 && chmod +x /usr/local/bin/wp \
 && curl -fsSL -o /tmp/scf.zip "https://downloads.wordpress.org/plugin/secure-custom-fields.${SCF_VERSION}.zip" \
 && unzip -q /tmp/scf.zip -d /usr/src/wordpress/wp-content/plugins/ \
 && rm /tmp/scf.zip \
 && curl -fsSL -o /tmp/elementor.zip "https://downloads.wordpress.org/plugin/elementor.${ELEMENTOR_VERSION}.zip" \
 && unzip -q /tmp/elementor.zip -d /usr/src/wordpress/wp-content/plugins/ \
 && rm /tmp/elementor.zip

# The official entrypoint copies /usr/src/wordpress to /var/www/html on start, theme included.
COPY --chown=www-data:www-data . /usr/src/wordpress/wp-content/themes/flexdesk/
COPY deploy/railway-entrypoint.sh /usr/local/bin/railway-entrypoint.sh
# The Zapier example plugin ships as an mu-plugin (loaded automatically, no activation). It does
# nothing unless FLEXDESK_ZAPIER_WEBHOOK is defined, and demo mode never fires flexdesk/lead_created.
RUN mkdir -p /usr/src/wordpress/wp-content/mu-plugins \
 && cp /usr/src/wordpress/wp-content/themes/flexdesk/examples/flexdesk-zapier-sync/flexdesk-zapier-sync.php /usr/src/wordpress/wp-content/mu-plugins/ \
 && chown -R www-data:www-data /usr/src/wordpress/wp-content/mu-plugins \
 && rm -rf /usr/src/wordpress/wp-content/themes/flexdesk/deploy /usr/src/wordpress/wp-content/themes/flexdesk/examples \
 && chmod +x /usr/local/bin/railway-entrypoint.sh

ENTRYPOINT ["railway-entrypoint.sh"]
CMD ["apache2-foreground"]
