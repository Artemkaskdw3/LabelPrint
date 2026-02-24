#!/bin/sh
echo "max_execution_time = 600" >  /usr/local/etc/php/conf.d/overrides.ini
echo "error_reporting = E_ALL & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED & ~E_WARNING" >>  /usr/local/etc/php/conf.d/overrides.ini
echo "php_admin_value[error_reporting] = E_ALL & ~E_NOTICE & ~E_WARNING & ~E_STRICT & ~E_DEPRECATED" >> /usr/local/etc/php-fpm.d/www.conf
mkdir /var/log/php
echo "log_errors = On" >> /usr/local/etc/php/conf.d/docker-vars.ini
echo "error_log = /var/log/php/error.log" >> /usr/local/etc/php/conf.d/docker-vars.ini
echo "pm = dynamic" >> /usr/local/etc/php-fpm.d/www.conf
echo "pm.max_children = 30" >> /usr/local/etc/php-fpm.d/www.conf
echo "pm.start_servers = 5" >> /usr/local/etc/php-fpm.d/www.conf
echo "pm.min_spare_servers = 2" >> /usr/local/etc/php-fpm.d/www.conf
echo "pm.max_spare_servers = 8" >> /usr/local/etc/php-fpm.d/www.conf
echo "pm.max_requests = 300" >> /usr/local/etc/php-fpm.d/www.conf
echo "pm.status_path = /status" >> /usr/local/etc/php-fpm.d/www.conf
echo "ping.path = /ping" >> /usr/local/etc/php-fpm.d/www.conf

echo "php_admin_flag[log_errors] = on" >> /usr/local/etc/php-fpm.d/www.conf
echo "php_admin_value[error_log] = /var/log/php/error.log" >> /usr/local/etc/php-fpm.d/www.conf


echo "date.timezone=Europe/Moscow" > /usr/local/etc/php/conf.d/timezone.ini
supervisorctl restart php-fpm
