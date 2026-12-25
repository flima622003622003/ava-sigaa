FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libldap2-dev libsqlite3-dev \
    && docker-php-ext-configure ldap --with-libdir=lib/$(uname -m)-linux-gnu \
    && docker-php-ext-install zip ldap pdo_sqlite bcmath \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# PHP2Shell (CVE-2026-109618/109619): exige PHP 8.4.27+ (reconstruir com --pull) e desliga o progresso de upload.
COPY seguranca.ini /usr/local/etc/php/conf.d/zz-seguranca.ini
COPY envio.ini /usr/local/etc/php/conf.d/zz-envio.ini

WORKDIR /var/www
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
