FROM dunglas/frankenphp:1.14-php8.6

# Официальный образ использует docker-php, а henderkes-пакеты собраны под их
# static PHP, поэтому apt-репозиторий здесь не подходит — берём только .so.
# APCu 5.1.29-dev и Xdebug 3.6.0-alpha2: PECL-релизы ещё не поддерживают 8.6.
# После релиза заменить на install-php-extensions apcu xdebug.
ARG APCU_DEB_URL="https://pkg.henderkes.com/api/packages/86/debian/pool/php-zts/main/php-zts-apcu_5.1.29+php86.0+ext~~dev-2_amd64.deb"
ARG XDEBUG_DEB_URL="https://pkg.henderkes.com/api/packages/86/debian/pool/php-zts/main/php-zts-xdebug_3.6.0+php86.0+ext~alpha2~~dev0-2_amd64.deb"

RUN set -eux; \
    apt-get update; \
    apt-get upgrade -y; \
    apt-get install -y --no-install-recommends \
        acl \
        file \
        gettext \
        git \
        htop \
        mc \
        util-linux \
        ffmpeg \
        unzip \
        curl; \
    rm -rf /var/lib/apt/lists/*

ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_HOME=/var/www/.composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN set -eux; \
    install-php-extensions \
        gd \
        intl \
        mbstring \
        pcntl \
        pdo_mysql \
        zip

RUN set -eux; \
    ext_dir="$(php -r 'echo ini_get("extension_dir");')"; \
    curl -fsSL --retry 3 -o /tmp/apcu.deb "${APCU_DEB_URL}"; \
    curl -fsSL --retry 3 -o /tmp/xdebug.deb "${XDEBUG_DEB_URL}"; \
    dpkg-deb -x /tmp/apcu.deb /tmp/apcu; \
    dpkg-deb -x /tmp/xdebug.deb /tmp/xdebug; \
    cp /tmp/apcu/usr/lib/php-zts/modules/apcu-zts-86.so "$ext_dir/apcu.so"; \
    cp /tmp/xdebug/usr/lib/php-zts/modules/xdebug-zts-86.so "$ext_dir/xdebug.so"; \
    echo 'extension=apcu.so' > /usr/local/etc/php/conf.d/docker-php-ext-apcu.ini; \
    echo 'zend_extension=xdebug.so' > /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini; \
    rm -rf /tmp/apcu /tmp/apcu.deb /tmp/xdebug /tmp/xdebug.deb; \
    php -d apc.enable_cli=1 -r 'if (!extension_loaded("apcu") || !extension_loaded("xdebug") || !apcu_store("build-check", 1) || 1 !== apcu_fetch("build-check")) { exit(1); }'

RUN set -eux; \
    mkdir -p /var/www; \
    curl -fsSL -o /var/www/GeoLite2-City.mmdb https://github.com/P3TERX/GeoLite.mmdb/raw/download/GeoLite2-City.mmdb; \
    curl -fsSL -o /var/www/GeoLite2-ASN.mmdb https://github.com/P3TERX/GeoLite.mmdb/raw/download/GeoLite2-ASN.mmdb; \
    chmod 644 /var/www/GeoLite2-City.mmdb /var/www/GeoLite2-ASN.mmdb

RUN set -eux; \
    mkdir -p /opt/7z2606-linux-x64; \
    curl -fsSL -o /tmp/7z.tar.xz https://github.com/ip7z/7zip/releases/download/26.06/7z2606-linux-x64.tar.xz; \
    tar -xJf /tmp/7z.tar.xz -C /opt/7z2606-linux-x64; \
    rm -f /tmp/7z.tar.xz

WORKDIR /var/www/wapinet

ARG LOCAL_UID=1000
ARG LOCAL_GID=1000

# UID/GID как у владельца bind-mount'а.
RUN set -eux; \
    groupmod -o -g "${LOCAL_GID}" www-data; \
    usermod -o -u "${LOCAL_UID}" -g "${LOCAL_GID}" www-data; \
    mkdir -p /var/www/.composer /config/caddy /data/caddy; \
    chown -R www-data:www-data /var/www/.composer /config /data; \
    ln -s /opt/7z2606-linux-x64/7zz /usr/local/bin/7zz

COPY conf.d/ /usr/local/etc/php/conf.d/

USER www-data

EXPOSE 8080
