FROM webdevops/php-nginx:8.0

COPY . /app

ENV WEB_DOCUMENT_ROOT=/app/www

ADD nginx-custom.conf /opt/docker/etc/nginx/conf.d/nginx-custom.conf

ADD custom.sh /entrypoint.d/custom.sh

RUN docker-service enable cron && chmod 755 /entrypoint.d/custom.sh