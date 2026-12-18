# IQSkool — PHP-FPM 8.3 image for local development, CI and production builds.
# Extensions: pdo_mysql, intl, opcache, redis (sodium and mbstring are built in).
FROM php:8.3-fpm

# WITH_REDIS=0 skips the PECL redis extension (sessions then fall back to files) — only for networks that block PECL.
ARG WITH_REDIS=1

RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev unzip git \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql intl opcache \
 && if [ "$WITH_REDIS" = "1" ]; then pecl install redis && docker-php-ext-enable redis; fi \
 && apt-get purge -y --auto-remove \
 && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY infra/docker/php/php.ini /usr/local/etc/php/conf.d/zz-iqskool.ini

WORKDIR /var/www/iqskool
