FROM php:8.2-cli-alpine AS base

FROM base AS build

WORKDIR /app
COPY . /app
COPY --from=composer/composer:latest-bin /composer /usr/bin/composer
RUN apk --no-cache add zip
RUN composer install --prefer-dist --no-interaction --no-scripts --no-dev --no-progress -o

FROM base AS run

WORKDIR /app
USER www-data
COPY --chown=www-data:www-data --from=build /app/vendor /app/vendor
COPY --chown=www-data:www-data src/ /app/src
COPY --chown=www-data:www-data run.php /app/run.php
COPY --chown=www-data:www-data command.sh /app/command.sh
RUN chmod u+x /app/command.sh
CMD /app/command.sh