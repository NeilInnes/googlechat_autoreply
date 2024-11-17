FROM dockyard.visualsoft.io/vs-platform/php-cli-8.1:latest

COPY --chown=www-data:www-data vendor/ /app/vendor
COPY --chown=www-data:www-data src/ /app/src
COPY --chown=www-data:www-data run.php /app/run.php
COPY --chown=www-data:www-data command.sh /app/command.sh