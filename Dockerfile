FROM webdevops/php-nginx:7.4

COPY . /app

ENV WEB_DOCUMENT_ROOT=/app/www

ADD custom.sh /entrypoint.d/custom.sh

RUN apt install cron && chmod 755 /entrypoint.d/custom.sh