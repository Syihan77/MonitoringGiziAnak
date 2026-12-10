#!/bin/sh
set -eu

: "${PORT:=8080}"
export PORT

envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf

if [ "${RUN_OPTIMIZE:-true}" = "true" ]; then
    php artisan optimize
    chown -R www-data:www-data storage bootstrap/cache
fi

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
