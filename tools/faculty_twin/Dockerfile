FROM smart-thesis-restoration/php:8.3
RUN apt-get update -qq && apt-get install -y -qq libfaketime=0.9.10+2024-06-05+gba9ed5b2-0.6 && rm -rf /var/lib/apt/lists/*

RUN sed -i "s!/var/www/html!/var/www/src!g" /etc/apache2/sites-available/000-default.conf
