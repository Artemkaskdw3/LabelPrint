#!/bin/sh
touch /etc/periodic/hourly/mycron
echo '#!/bin/sh
find /var/www/html/public/uploads/ -not -path "*/.*" -type f -mmin +180 -delete > /dev/stdout
echo "cron done"' > /etc/periodic/hourly/mycron
chmod +x /etc/periodic/hourly/mycron
crond -b
