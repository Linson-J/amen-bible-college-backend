#!/bin/sh
# Warm Laravel's caches at container start (env vars are only available at runtime, not build time).
# Failures must not stop the server from booting.
php artisan config:cache  || echo "config:cache failed" >&2
php artisan view:cache    || echo "view:cache failed" >&2
php artisan event:cache   || echo "event:cache failed" >&2
exec frankenphp run --config /etc/frankenphp/Caddyfile
