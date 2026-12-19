FROM dunglas/frankenphp:1-php8.5-alpine

# Install required PHP extensions (PDO, pdo_sqlite and OPcache are built into PHP 8.5).
RUN install-php-extensions \
        pdo_pgsql \
        pdo_mysql \
        intl \
        zip \
    && { \
        echo 'expose_php=Off'; \
        echo 'memory_limit=256M'; \
        echo 'opcache.enable=1'; \
        echo 'opcache.enable_cli=1'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.max_accelerated_files=20000'; \
    } > /usr/local/etc/php/conf.d/scriptorium.ini

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
# The yiisoft/config plugin loads config/configuration.php (and App\Environment) during install.
COPY config ./config
COPY src ./src
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
COPY docker/Caddyfile /etc/caddy/Caddyfile

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && mkdir -p data runtime /tmp/caddy-config /tmp/caddy-data \
    && chown -R nobody:nogroup data runtime /tmp/caddy-config /tmp/caddy-data

ENV XDG_CONFIG_HOME=/tmp/caddy-config \
    XDG_DATA_HOME=/tmp/caddy-data

USER nobody

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8080/about") === false ? 1 : 0);'

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
