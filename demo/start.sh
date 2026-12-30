#!/bin/sh
set -eu
export APP_ENV=production APP_DEBUG=false APP_NAME="Meridian ERP" LOG_CHANNEL=stderr
export APP_URL="${RENDER_EXTERNAL_URL:-http://localhost:8080}"
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
export DB_CONNECTION=sqlite DB_DATABASE=/tmp/meridian-template.sqlite DB_URL=''
export CACHE_STORE=file SESSION_DRIVER=file SESSION_LIFETIME=60 MAIL_MAILER=array QUEUE_CONNECTION=sync
export SESSION_SECURE_COOKIE=false
case "$APP_URL" in https://*) export SESSION_SECURE_COOKIE=true;; esac
rm -f "$DB_DATABASE" "$DB_DATABASE"-*
touch "$DB_DATABASE"
php artisan migrate --force
php demo/seed.php
# Enable role shortcuts in the disposable image only, never in a standard checkout.
if ! grep -q 'demo/routes.php' routes/web.php; then
    echo 'require base_path("demo/routes.php");' >> routes/web.php
fi
mkdir -p /tmp/meridian-visitors
chown www-data:www-data /tmp/meridian-visitors
chmod 700 /tmp/meridian-visitors
(while sleep 600; do find /tmp/meridian-visitors -type f -mmin +75 -delete; done) &
exec apache2-foreground
