#!/bin/bash

#localedef -v -c -i cs_CZ -f UTF-8 cs_CZ.UTF-8

echo "" > /app/app/config/local.neon
echo "parameters:" >> /app/app/config/local.neon
echo "  recaptcha:" >> /app/app/config/local.neon
echo "    siteKey: '$siteKey'" >> /app/app/config/local.neon
echo "    secretKey: '$secretKey'" >> /app/app/config/local.neon
echo "  fakturoid:" >> /app/app/config/local.neon
echo "    key: 'e8eb710a7fbeb2e06f6a6342bf97e421b5cc0d74'" >> /app/app/config/local.neon
echo "    slug: 'testamentor'" >> /app/app/config/local.neon
echo "" >> /app/app/config/local.neon
echo "database:" >> /app/app/config/local.neon
echo "  dsn: 'mysql:host=$db_host;dbname=$db_name'" >> /app/app/config/local.neon
echo "  user: '$db_user'" >> /app/app/config/local.neon
echo "  password: '$db_password'" >> /app/app/config/local.neon
echo "  options:" >> /app/app/config/local.neon
echo "    lazy: false" >> /app/app/config/local.neon
#echo "    PDO::MYSQL_ATTR_INIT_COMMAND: \"set sql_mode = ''\"" >> /app/app/config/local.neon

#sed -i "s/root.*/root   \/data\/www\/default\/www;/" /etc/nginx/hosts.d/default.conf
#sed -i "s/index.*/index     index.php;\n try_files \$uri \$uri\/ \/index.php?\$args;/" /etc/nginx/hosts.d/default.conf

if [ $cron -eq 1 ]; then
  echo "*/15 * * * * root php /app/bin/cron.php" >> /etc/crontab
  #echo "*/5 * * * * root chown -R www:www /app/*" >> /etc/crontab
fi

chown -R application:application /app
touch /var/log/cron.log
#anacron

/entrypoint