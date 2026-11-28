#!/bin/bash
# Parte do deploy que roda no servidor (chamada por deploy/deploy.sh).
# Não mexe no WordPress em public_html nem no .env do servidor.
set -euo pipefail

PHP=/opt/alt/php83/usr/bin/php
APP="${DEPLOY_APP_DIR:-$HOME/domains/yppy.com.br/yppy-site}"
TMP="$HOME/deploy-tmp"

cd "$APP"

if [ ! -f .env ]; then
    echo "Falta o .env do servidor em $APP (crie antes do primeiro deploy)." >&2
    exit 1
fi

# Modo manutenção durante a troca; volta ao ar mesmo se algo falhar.
"$PHP" artisan down --retry=15 >/dev/null 2>&1 || true
trap '"$PHP" artisan up >/dev/null 2>&1 || true' EXIT

tar -xf "$TMP/app.tar"
rm -rf public/build
tar -xf "$TMP/build.tar"
(cd storage/app/public && tar -xf "$TMP/og.tar")

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

"$PHP" /usr/local/bin/composer install --no-dev --optimize-autoloader --no-interaction --no-progress 2>&1 | tail -2

# O domínio roda PHP 8.2 (WordPress); este app usa 8.3 só nesta pasta.
grep -q 'alt-php83' public/.htaccess || sed -i '1i AddHandler application/x-httpd-alt-php83___lsphp .php\n' public/.htaccess

[ -L public/storage ] || "$PHP" artisan storage:link
"$PHP" artisan migrate --force
"$PHP" artisan optimize >/dev/null

echo "${DEPLOY_COMMIT:-?} $(date -u +%Y-%m-%dT%H:%M:%SZ)" >> storage/logs/deploys.log
rm -rf "$TMP"
echo "deploy ok"
