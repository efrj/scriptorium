FROM php:8.5-cli-alpine

# Install system dependencies & PostgreSQL / SQLite dev libs
RUN apk add --no-cache \
    git \
    unzip \
    libzip-dev \
    postgresql-dev \
    sqlite-dev \
    icu-dev \
    linux-headers \
    $PHPIZE_DEPS \
    # PDO, pdo_sqlite and OPcache are built into the PHP 8.5 base image.
    && docker-php-ext-install \
        pdo_pgsql \
        pdo_mysql \
        intl \
        zip \
    && { \
        echo 'opcache.enable_cli=1'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.max_accelerated_files=20000'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
# The yiisoft/config plugin loads config/configuration.php (and App\Environment) during install.
COPY config ./config
COPY src ./src
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && mkdir -p data runtime \
    && chown -R nobody:nogroup data runtime

USER nobody

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8080/about") === false ? 1 : 0);'

CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]
