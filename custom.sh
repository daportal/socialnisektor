#!/bin/bash

#localedef -v -c -i cs_CZ -f UTF-8 cs_CZ.UTF-8

echo "" > /app/config/local.neon
echo "parameters:" >> /app/config/local.neon
echo "  db_host: '$db_host'" >> /app/config/local.neon
echo "  db_port: $db_port" >> /app/config/local.neon
echo "  db_name: '$db_name'" >> /app/config/local.neon
echo "  db_user: '$db_user'" >> /app/config/local.neon
echo "  db_password: '$db_password'" >> /app/config/local.neon
echo "  recaptcha:" >> /app/config/local.neon
echo "    siteKey: '$recaptcha_siteKey'" >> /app/config/local.neon
echo "    secretKey: '$recaptcha_secretKey'" >> /app/config/local.neon
echo "  fakturoid:" >> /app/config/local.neon
echo "    key: 'e8eb710a7fbeb2e06f6a6342bf97e421b5cc0d74'" >> /app/config/local.neon
echo "    slug: 'testamentor'" >> /app/config/local.neon
echo "  spaces:" >> /app/config/local.neon
echo "    bucket: 'verejnasfera-cz'" >> /app/config/local.neon
echo "    endpoint: 'https://ams3.digitaloceanspaces.com'" >> /app/config/local.neon
echo "    key: 'EWOEGTTZ36OFGHWVF4I3'" >> /app/config/local.neon
echo "    secret: '35qj7LlDAH8ZZ76QEE4vg4wKtRaK3ynGMNbNqH9sEMQ'" >> /app/config/local.neon
echo "    region: 'ams3'" >> /app/config/local.neon
echo "    cdn_bucket: 'ventuco-europe'" >> /app/config/local.neon
echo "  google:" >> /app/config/local.neon
echo "    maps: 'AIzaSyBPkjrWGCcpQU4A91t1746ILmIP4gorzJc'" >> /app/config/local.neon
echo "" >> /app/config/local.neon
echo "database:" >> /app/config/local.neon
echo "  dsn: 'mysql:host=$db_host:$db_port;dbname=$db_name'" >> /app/config/local.neon
echo "  user: '$db_user'" >> /app/config/local.neon
echo "  password: '$db_password'" >> /app/config/local.neon
echo "  options:" >> /app/config/local.neon
echo "    lazy: false" >> /app/config/local.neon
#echo "    PDO::MYSQL_ATTR_INIT_COMMAND: \"set sql_mode = ''\"" >> /app/app/config/local.neon

#sed -i "s/root.*/root   \/data\/www\/default\/www;/" /etc/nginx/hosts.d/default.conf
#sed -i "s/index.*/index     index.php;\n try_files \$uri \$uri\/ \/index.php?\$args;/" /etc/nginx/hosts.d/default.conf

echo "*/30 * * * * root /usr/local/bin/php /app/bin/console scheduler:run >> /var/log/cron.log 2>&1" >> /etc/crontab

chown -R application:application /app
touch /var/log/cron.log
#anacron
