FROM webdevops/php-nginx:7.4

COPY . /app

ENV WEB_DOCUMENT_ROOT=/app/www

RUN apt install cron

ADD cron.conf /etc/supervisor.d/cron.conf
ADD custom.sh /custom.sh

CMD ["/custom.sh"]
