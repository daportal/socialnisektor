FROM webdevops/php-nginx:7.4

COPY . /app

ENV WEB_DOCUMENT_ROOT=/app/www

RUN apt install cron && chmod 755 /app/custom.sh && bash /app/custom.sh && chown -R application:application /app