FROM webdevops/php-nginx:8.1

COPY . /app

ENV WEB_DOCUMENT_ROOT=/app/www

ADD nginx-custom.conf /opt/docker/etc/nginx/conf.d/nginx-custom.conf
ADD custom.sh /entrypoint.d/custom.sh

RUN composer config -d /app --no-plugins allow-plugins.symfony/thanks false && \
    composer config -d /app allow-plugins.dealerdirect/phpcodesniffer-composer-installer false && \
    composer install -d /app && \
    docker-service enable cron && chmod 755 /entrypoint.d/custom.sh
