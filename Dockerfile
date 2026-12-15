FROM dunglas/frankenphp:1-php8.3-bookworm AS base

# gd: payment-proof image processing; pdo_mysql: database; redis: cache + admin sessions (Upstash);
# intl/zip/bcmath/exif: framework + packages
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions intl zip gd pdo_mysql redis bcmath exif

WORKDIR /app

FROM base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader \
    --prefer-dist

COPY . .
RUN mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative

FROM base AS runtime

COPY --from=dependencies --chown=www-data:www-data /app /app
COPY --chown=www-data:www-data Caddyfile /etc/frankenphp/Caddyfile

RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy

# Cache, rate limits and admin web sessions live in Upstash Redis (shared across instances),
# so the MySQL database only holds app data. API routes are stateless (Sanctum tokens).
# Upstash only has database 0, so the cache connection uses 0 too; key prefixes keep them apart.
# REDIS_URL (rediss://...) comes from the Upstash integration in Vercel.
# Jobs run inline: there is no long-running queue worker on this platform.
ENV PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    CACHE_STORE=redis \
    SESSION_DRIVER=redis \
    REDIS_CLIENT=phpredis \
    REDIS_DB=0 \
    REDIS_CACHE_DB=0 \
    QUEUE_CONNECTION=sync

USER www-data

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
