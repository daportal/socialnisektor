#!/bin/bash

#localedef -v -c -i cs_CZ -f UTF-8 cs_CZ.UTF-8

echo "" > /data/www/default/app/config/local.neon
echo "parameters:" >> /data/www/default/app/config/local.neon
echo "  recaptcha:" >> /data/www/default/app/config/local.neon
echo "    siteKey: '$siteKey'" >> /data/www/default/app/config/local.neon
echo "    secretKey: '$secretKey'" >> /data/www/default/app/config/local.neon
echo "  fakturoid:" >> /data/www/default/app/config/local.neon
echo "    key: 'e8eb710a7fbeb2e06f6a6342bf97e421b5cc0d74'" >> /data/www/default/app/config/local.neon
echo "    slug: 'testamentor'" >> /data/www/default/app/config/local.neon
echo "" >> /data/www/default/app/config/local.neon
echo "database:" >> /data/www/default/app/config/local.neon
echo "  dsn: 'mysql:host=$db_host;dbname=$db_name'" >> /data/www/default/app/config/local.neon
echo "  user: '$db_user'" >> /data/www/default/app/config/local.neon
echo "  password: '$db_password'" >> /data/www/default/app/config/local.neon
echo "  options:" >> /data/www/default/app/config/local.neon
echo "    lazy: false" >> /data/www/default/app/config/local.neon
#echo "    PDO::MYSQL_ATTR_INIT_COMMAND: \"set sql_mode = ''\"" >> /data/www/default/app/config/local.neon

sed -i "s/root.*/root   \/data\/www\/default\/www;/" /etc/nginx/hosts.d/default.conf
sed -i "s/index.*/index     index.php;\n try_files \$uri \$uri\/ \/index.php?\$args;/" /etc/nginx/hosts.d/default.conf

if [ $cron -eq 1 ]; then
  echo "*/15 * * * * www php74 /data/www/default/bin/cron.php" >> /etc/crontab
  echo "*/5 * * * * root chown -R www:www /data/www/default/*" >> /etc/crontab
fi

touch /var/log/cron.log
#anacron