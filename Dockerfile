FROM php:8.5-cli-alpine AS php
RUN docker-php-ext-install pcntl

FROM composer:2 AS composer
FROM php AS build
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN apk add --no-cache unzip
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --classmap-authoritative

FROM php
LABEL org.opencontainers.image.source="https://github.com/hardimpactdev/orbit-reverb"
WORKDIR /app
COPY --from=build /app /app
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr CACHE_STORE=array \
    SESSION_DRIVER=array QUEUE_CONNECTION=sync REVERB_APPS_FILE=/etc/orbit-reverb/apps.json
EXPOSE 8080
CMD ["php", "artisan", "orbit:reverb:start"]
