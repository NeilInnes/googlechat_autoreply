FROM php:8.5-cli-alpine AS base

FROM base AS build

WORKDIR /app
COPY --from=composer/composer:latest-bin /composer /usr/bin/composer
RUN apk --no-cache add zip
COPY . /app
RUN composer install --prefer-dist --no-interaction --no-scripts --no-dev --no-progress -o

FROM base AS run

WORKDIR /app
USER www-data
COPY --chown=www-data:www-data --from=build /app/vendor /app/vendor
COPY --chown=www-data:www-data src/ /app/src
COPY --chown=www-data:www-data run.php /app/run.php
COPY --chown=www-data:www-data auth.php /app/auth.php
CMD php run.php
