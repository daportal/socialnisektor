FROM registry.gitlab.com/premium-partners/web-server/alpine:latest

COPY . /data/www/default

ADD cron.conf /etc/supervisor.d/cron.conf

ADD custom.sh /custom.sh

RUN chmod 755 /custom.sh

CMD ["/custom.sh"]
