# PHP2Shell: CVE-2026-109618 and CVE-2026-109619 are fixed in PHP 8.3.36.
FROM php:8.3.36-apache-trixie


RUN apt-get update && apt-get install -y \
    git \
    curl \
    unzip \
    zip \
    libbrotli1 \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libxml2-dev \
    # Debian DSA-6582-1 fixes CVE-2026-111497 in this trixie package version.
    && dpkg --compare-versions "$(dpkg-query -W -f='${Version}' libbrotli1)" ge 1.1.0-2+deb13u1 \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install \
        mysqli \
        pdo \
        pdo_mysql \
        bcmath \
        gd \
        intl \
        zip \
        opcache \
        xml


COPY --from=composer:latest /usr/bin/composer /usr/bin/composer


WORKDIR /var/www/html


RUN a2enmod rewrite headers setenvif remoteip \
    && sed -ri -e 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && printf '%s\n' \
        'ServerTokens Prod' \
        'ServerSignature Off' \
        'SetEnvIf X-Forwarded-Proto "https" HTTPS=on' \
        'RemoteIPHeader X-Real-IP' \
        'RemoteIPTrustedProxy 172.16.0.0/12 127.0.0.1' \
        > /etc/apache2/conf-enabled/zz-smart-thesis-security.conf

# Load the production baseline and an explicit, automatically scanned override.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'display_errors=Off' \
        'display_startup_errors=Off' \
        'log_errors=On' \
        'expose_php=Off' \
        'memory_limit=256M' \
        'max_execution_time=60' \
        'max_input_time=60' \
        'upload_max_filesize=50M' \
        'post_max_size=64M' \
        'max_file_uploads=20' \
        'session.cookie_httponly=1' \
        'session.cookie_samesite=Lax' \
        'session.use_strict_mode=1' \
        > "$PHP_INI_DIR/conf.d/zz-smart-thesis-production.ini"

COPY bootstrap /opt/smart-thesis-bootstrap
COPY docker-entrypoint-smartthesis.sh /usr/local/bin/docker-entrypoint-smartthesis.sh
RUN chmod 0755 /usr/local/bin/docker-entrypoint-smartthesis.sh \
    && printf '#!/bin/sh\nexec php /opt/smart-thesis-bootstrap/chain-runner.php "$@"\n' > /usr/local/bin/smart-thesis-chain-runner \
    && chmod 0755 /usr/local/bin/smart-thesis-chain-runner

ENTRYPOINT ["docker-entrypoint-smartthesis.sh"]
CMD ["apache2-foreground"]
