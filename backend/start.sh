#!/bin/sh
set -e
sed -i "s/^Listen .*/Listen ${PORT:-80}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:.*>/<VirtualHost *:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf
a2dismod -f mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod mpm_prefork >/dev/null
php /var/www/lib/setup.php
exec apache2-foreground
