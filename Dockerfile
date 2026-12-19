# syntax=docker/dockerfile:1

# Pinned: a later build of this tag dropped pecl, which install-php-extensions needs for imagick.
FROM dunglas/frankenphp:1-php8.6-trixie@sha256:daa6a68f8d59f5d09a1d0ea981e8193c6a9edb8ea81b3071d2b9915fb1b1ba69 AS base
# imagick 3.8 still uses XtOffsetOf, a C macro PHP 8.6 removed.
RUN CFLAGS='-g -O2 -DXtOffsetOf=offsetof' install-php-extensions bcmath imagick intl mbstring pcntl pdo_pgsql zip
# Thumbnails: ffmpeg for video frames, Ghostscript for PDF pages, libde265 for HEIC photos.
RUN apt-get update \
    && apt-get install -y --no-install-recommends ffmpeg ghostscript libheif-plugin-libde265 \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /app

# PHP and Node in one stage: the Vite build runs artisan to generate Wayfinder routes.
FROM base AS deps
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node:24-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN composer dump-autoload \
    && cp .env.example .env \
    && php artisan key:generate \
    && php artisan typescript:transform

FROM deps AS assets
RUN npm run build

# The definition of done; `docker build --target ci .` fails when a check fails.
# Built assets come first because page tests render the Vite manifest.
FROM assets AS ci
RUN php artisan test \
    && vendor/bin/phpstan analyse --no-progress --memory-limit=1G \
    && vendor/bin/pint --test \
    && npm run check \
    && npm run lint

FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-dev --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover

FROM base AS runtime
ARG UID=10010
ARG APP_VERSION=dev
RUN groupadd --gid ${UID} honk \
    && useradd --uid ${UID} --gid honk --no-create-home --shell /usr/sbin/nologin honk
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/entrypoint.sh /usr/local/bin/honk-entrypoint
# Port 8080 needs no privileges; the file capability would stop it running with all capabilities dropped.
RUN setcap -r /usr/local/bin/frankenphp \
    && mkdir -p database/data \
    && chown -R honk:honk storage bootstrap/cache database/data /config/caddy /data/caddy
ENV APP_VERSION=${APP_VERSION} \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/database/data/database.sqlite \
    QUEUE_CONNECTION=sync \
    SERVER_NAME=:8080
USER honk
EXPOSE 8080
HEALTHCHECK --interval=10s --timeout=3s --start-period=10s \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8080/up") === false ? 1 : 0);'
ENTRYPOINT ["honk-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
