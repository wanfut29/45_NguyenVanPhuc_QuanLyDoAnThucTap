#!/bin/sh
set -eu

mkdir -p /var/lib/smart-thesis/ddss /var/lib/smart-thesis/storage /var/lib/smart-thesis/trust-evidence

if [ -d /opt/smart-thesis-bootstrap/trust-evidence ]; then
    cp -f /opt/smart-thesis-bootstrap/trust-evidence/*.json /var/lib/smart-thesis/trust-evidence/ 2>/dev/null || true
    chown -R www-data:www-data /var/lib/smart-thesis/trust-evidence
    chmod 0700 /var/lib/smart-thesis/trust-evidence
    chmod 0600 /var/lib/smart-thesis/trust-evidence/*.json 2>/dev/null || true
fi

if [ -f /opt/smart-thesis-bootstrap/scope.json ]; then
    cp /opt/smart-thesis-bootstrap/scope.json /var/lib/smart-thesis/ddss/scope.json
    chown www-data:www-data /var/lib/smart-thesis/ddss/scope.json
    chmod 0600 /var/lib/smart-thesis/ddss/scope.json
fi

if [ ! -f /var/lib/smart-thesis/academic_keyring.json ] && [ -f /opt/smart-thesis-bootstrap/academic_keyring.json ]; then
    cp /opt/smart-thesis-bootstrap/academic_keyring.json /var/lib/smart-thesis/academic_keyring.json
    chown www-data:www-data /var/lib/smart-thesis/academic_keyring.json
    chmod 0600 /var/lib/smart-thesis/academic_keyring.json
fi

for st_dir in sdae_lite_full_lifecycle ccp_showcase submissions; do
    if [ -d "/opt/smart-thesis-storage/${st_dir}" ] && [ ! -d "/var/lib/smart-thesis/storage/${st_dir}" ]; then
        cp -a "/opt/smart-thesis-storage/${st_dir}" "/var/lib/smart-thesis/storage/${st_dir}"
        chown -R www-data:www-data "/var/lib/smart-thesis/storage/${st_dir}"
    fi
done

if [ ! -f /var/www/html/.env ] && [ -f /opt/smart-thesis-bootstrap/.env.docker.default ]; then
    cp /opt/smart-thesis-bootstrap/.env.docker.default /var/www/html/.env
    chown www-data:www-data /var/www/html/.env
    chmod 0640 /var/www/html/.env
fi

if [ -f /var/www/html/composer.json ] && [ ! -f /var/www/html/vendor/autoload.php ]; then
    composer install --working-dir=/var/www/html --no-interaction --prefer-dist --optimize-autoloader
fi

mkdir -p /var/www/html/uploads /var/www/html/storage
chown -R www-data:www-data /var/www/html/uploads /var/www/html/storage /var/lib/smart-thesis/storage

exec docker-php-entrypoint "$@"
