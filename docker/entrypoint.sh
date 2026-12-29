#!/bin/sh
set -e

mkdir -p \
    /var/www/html/bootstrap/cache \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs

# Sinkronkan vendor/ di Linux volume agar super cepat dan selalu cocok dengan composer.lock
CUR_HASH=""
if [ -f /var/www/html/composer.lock ]; then
    CUR_HASH=$(md5sum /var/www/html/composer.lock | awk '{print $1}')
fi
VOL_HASH=""
if [ -f /var/www/html/vendor/.lock_hash ]; then
    VOL_HASH=$(cat /var/www/html/vendor/.lock_hash)
fi
IMG_HASH=""
if [ -f /opt/mbg-vendor/vendor/.lock_hash ]; then
    IMG_HASH=$(cat /opt/mbg-vendor/vendor/.lock_hash)
fi

if [ ! -f /var/www/html/vendor/autoload.php ] || [ "$CUR_HASH" != "$VOL_HASH" ]; then
    if [ -n "$CUR_HASH" ] && [ "$CUR_HASH" = "$IMG_HASH" ] && [ -d /opt/mbg-vendor/vendor ]; then
        cp -a /opt/mbg-vendor/vendor/. /var/www/html/vendor/
    elif [ -f /var/www/html/composer.json ]; then
        composer install --working-dir=/var/www/html --no-interaction --no-scripts --prefer-dist --optimize-autoloader
        echo "$CUR_HASH" > /var/www/html/vendor/.lock_hash
    fi
fi

if [ ! -e /var/www/html/public/storage ] || [ -L /var/www/html/public/storage ]; then
    rm -rf /var/www/html/public/storage || true
    ln -s ../storage/app/public /var/www/html/public/storage || true
fi

if [ -f /var/www/html/artisan ] && [ -f /var/www/html/vendor/autoload.php ]; then
    php /var/www/html/artisan package:discover --ansi || true
    php /var/www/html/artisan route:cache --ansi || true
    php /var/www/html/artisan view:cache --ansi || true
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache || true
chmod -R ug+rwx /var/www/html/storage /var/www/html/bootstrap/cache || true

exec "$@"
