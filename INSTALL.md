# Установка

Актуально для Ubuntu 26.04. Обзор проекта — в [`README.md`](README.md).

Стек: FrankenPHP (worker mode), PHP, MySQL, Manticore, systemd.

## Система

```bash
apt update && sudo apt dist-upgrade && sudo apt autoremove --purge
apt install software-properties-common curl wget git unzip htop mc rsync
install -d /var/www
hostnamectl set-hostname wapinet.ru
timedatectl set-timezone UTC

# edit /etc/hosts to associate domain to ip address without dns requests. see https://www.linode.com/docs/guides/getting-started/#update-your-systems-hosts-file
# 00- sshd использует первое встреченное значение
cat > /etc/ssh/sshd_config.d/00-wapinet.conf <<'EOF'
Port 2200
PubkeyAuthentication yes
PasswordAuthentication no
KbdInteractiveAuthentication no
PermitRootLogin prohibit-password
EOF
sshd -t
sshd -T | grep -E '^(port|pubkeyauthentication|passwordauthentication|kbdinteractiveauthentication|permitrootlogin) '

# edit /root/.ssh/authorized_keys - add public key

sudo ufw allow 2200/tcp
reboot
```

## MySQL

```bash
cd /
curl -O -L https://dev.mysql.com/get/mysql-apt-config_0.8.40-1_all.deb
dpkg -i mysql-apt-config_0.8.40-1_all.deb
rm mysql-apt-config_0.8.40-1_all.deb
# в mysql-apt-config выбрать Ubuntu 26.04 (Resolute) и MySQL 9.7 LTS
apt update
apt install mysql-client mysql-server
```

```bash
cat > /etc/mysql/mysql.conf.d/z_wapinet.cnf <<'EOF'
[mysqld]
bind-address = 127.0.0.1,::1
mysqlx-bind-address = 127.0.0.1,::1
skip-log-bin
skip-external-locking
skip-name-resolve

innodb_file_per_table=1
max_connections=50
innodb_flush_log_at_trx_commit=2

innodb_buffer_pool_size=256M
innodb_buffer_pool_instances=1
innodb_log_buffer_size=32M

key_buffer_size=0
innodb_flush_method=O_DIRECT

table_open_cache=2000
join_buffer_size=2M

innodb_fast_shutdown=0
EOF

systemctl restart mysql
```

## Manticore

```bash
cd /
curl -O -L https://repo.manticoresearch.com/manticore-repo.noarch.deb
dpkg -i manticore-repo.noarch.deb
rm manticore-repo.noarch.deb
apt update
apt install manticore
apt install libmysqlclient24
```

```bash
cat > /etc/manticoresearch/manticore.conf <<'EOF'
common {
    plugin_dir = /usr/local/lib/manticore
}
indexer
{
    mem_limit = 128M
}
searchd
{
    # listen = localhost:9312
    listen = localhost:9306:mysql
    listen = localhost:9308:http
    log = /var/log/manticore/searchd.log
    query_log = /var/log/manticore/query.log
    query_log_format = sphinxql
    pid_file = /run/manticore/searchd.pid
    # data_dir = /var/lib/manticore
    binlog_path = # disable logging

    qcache_max_bytes = 32M
    qcache_thresh_msec = 1000
    qcache_ttl_sec = 600
    max_packet_size = 32M
    network_timeout = 10
    client_timeout = 30
    predicted_time_costs = doc=0.1, hit=0.01, skip=0.001, match=0.001
}

source config
{
    type = mysql
    sql_host = 127.0.0.1
    sql_user = wapinet
    sql_pass = password
    sql_db = wapinet
    sql_port = 3306
    sql_query_pre = SET NAMES utf8mb4
}

source files:config
{
    sql_query = \
        SELECT f.id, \
        f.description, \
        f.original_file_name, \
        f.mime_type, \
        f.user_id, \
        f.count_views, \
        UNIX_TIMESTAMP(f.created_at) AS created_at_ts, \
        ( \
            SELECT GROUP_CONCAT(t.name SEPARATOR " ") \
            FROM tag AS t \
            WHERE t.id IN(SELECT file_tags.tag_id FROM file_tags WHERE file_tags.file_id = f.id) \
        ) AS tag_name \
        FROM file AS f \
        WHERE f.password IS NULL \
        AND f.hidden = 0

    sql_field_string = description
    sql_field_string = original_file_name
    sql_field_string = tag_name
    sql_attr_string = mime_type
    sql_attr_uint = user_id
    sql_attr_uint = count_views
    sql_attr_timestamp = created_at_ts
    sql_attr_multi = uint tag_id from query; \
        SELECT ft.file_id AS id, ft.tag_id FROM file_tags ft
}

index files
{
    type = plain
    source = files
    path = /var/lib/manticore/files
    morphology = stem_enru, soundex, metaphone
    html_strip = 0
    min_infix_len = 3
    min_word_len = 2
    expand_keywords = 1
    index_exact_words = 1
    charset_table = 0..9, english, russian, _
}

source users:config
{
    sql_query = \
        SELECT u.id, \
        u.username, \
        u.email, \
        u.info \
        FROM user AS u \
        WHERE u.enabled = 1

    sql_field_string = username
    sql_field_string = email
    sql_field_string = info
}

index users
{
    type = plain
    source = users
    path = /var/lib/manticore/users
    morphology = stem_enru, soundex, metaphone
    html_strip = 0
    min_infix_len = 3
    min_word_len = 2
    expand_keywords = 1
    index_exact_words = 1
    charset_table = 0..9, english, russian, _
}

source gist:config
{
    sql_query = \
        SELECT g.id, \
        g.subject, \
        g.body, \
        g.user_id, \
        UNIX_TIMESTAMP(g.created_at) AS created_at_ts \
        FROM gist AS g

    sql_field_string = subject
    sql_field_string = body
    sql_attr_uint = user_id
    sql_attr_timestamp = created_at_ts
}

index gist
{
    type = plain
    source = gist
    path = /var/lib/manticore/gist
    morphology = stem_enru, soundex, metaphone
    html_strip = 0
    min_infix_len = 3
    min_word_len = 2
    expand_keywords = 1
    index_exact_words = 1
    charset_table = 0..9, english, russian, _
}

source forum_post:config
{
    sql_query = \
        SELECT p.id, \
        p.message, \
        t.subject, \
        t.forum_id, \
        t.id AS topic_id, \
        p.user_id, \
        UNIX_TIMESTAMP(p.created_at) AS created_at_ts \
        FROM forum_post AS p \
        INNER JOIN forum_topic AS t ON t.id = p.topic_id

    sql_field_string = message
    sql_field_string = subject
    sql_attr_uint = forum_id
    sql_attr_uint = topic_id
    sql_attr_uint = user_id
    sql_attr_timestamp = created_at_ts
}

index forum_post
{
    type = plain
    source = forum_post
    path = /var/lib/manticore/forum_post
    morphology = stem_enru, soundex, metaphone
    html_strip = 0
    min_infix_len = 3
    min_word_len = 2
    expand_keywords = 1
    index_exact_words = 1
    charset_table = 0..9, english, russian, _
}
EOF

systemctl enable manticore
systemctl restart manticore

# После импорта данных и после каждого изменения данных:
# sudo -u manticore env MYSQL_LIB=libmysqlclient.so.24 /usr/bin/indexer --rotate --all
```

## FrankenPHP

```bash
VERSION=86
install -d /etc/apt/keyrings
curl -fsSL "https://pkg.henderkes.com/api/packages/${VERSION}/debian/repository.key" \
  -o "/etc/apt/keyrings/static-php${VERSION}.asc"
echo "deb [signed-by=/etc/apt/keyrings/static-php${VERSION}.asc] https://pkg.henderkes.com/api/packages/${VERSION}/debian php-zts main" \
  | tee /etc/apt/sources.list.d/static-php${VERSION}.list
apt update
apt install frankenphp
frankenphp version
systemctl stop frankenphp

apt install \
  php-zts-cli \
  php-zts-apcu \
  php-zts-curl \
  php-zts-fileinfo \
  php-zts-gd \
  php-zts-intl \
  php-zts-mysqlnd \
  php-zts-pdo \
  php-zts-pdo-mysql \
  php-zts-zip
```

Пакет `php-zts-cli` устанавливает CLI-бинарник `/usr/bin/php-zts`: его используем для консольных команд, `PHP_PATH` и systemd-юнитов. FrankenPHP нужен только как веб-сервер.

Для PECL-расширений, которых нет в `php-zts-*`, можно использовать PIE:

```bash
apt install pie-zts
pie-zts install vendor/package
```

Проверка PHP и расширений:

```bash
php-zts -v
php-zts --ini
php-zts -r 'foreach (["apcu","fileinfo","gd","intl","pdo_mysql","sodium","simplexml","zip","curl","mbstring","Zend OPcache","pcntl"] as $e) printf("%s=%s\n", $e, extension_loaded($e) ? "ok" : "MISSING");'
```

Пути deb-пакета: `/etc/php-zts/php.ini`, `/etc/php-zts/conf.d/*.ini`, `/etc/frankenphp/Caddyfile`. Если `php-zts --ini` показывает другие пути — использовать их.

Composer:

```bash
cd /var/www
curl -L -o composer.phar https://getcomposer.org/download/latest-stable/composer.phar
chmod 755 composer.phar
```

## GeoIP, 7zip, ffmpeg

```bash
cd /var/www
curl -L -o GeoLite2-City.mmdb https://github.com/P3TERX/GeoLite.mmdb/raw/download/GeoLite2-City.mmdb
curl -L -o GeoLite2-ASN.mmdb https://github.com/P3TERX/GeoLite.mmdb/raw/download/GeoLite2-ASN.mmdb

cd /opt
mkdir 7z2607-linux-x64
cd 7z2607-linux-x64
curl -fL -o 7z.tar.xz "https://github.com/ip7z/7zip/releases/download/26.07/7z2607-linux-x64.tar.xz"
tar xJf 7z.tar.xz
rm -f 7z.tar.xz
/opt/7z2607-linux-x64/7zz i

add-apt-repository ppa:ubuntuhandbook1/ffmpeg9
apt update
apt install ffmpeg
```

## Установка сайта

```bash
cd /var/www
git clone https://github.com/Gemorroj/wapinet.git
cd wapinet

cp .env.dist .env
# edit .env: APP_ENV=prod, APP_DEBUG=0, DATABASE_URL, MANTICORE_HOST, DEFAULT_URI,
# MAILER_DSN, PHP_PATH=/usr/bin/php-zts, P7Z_PATH=/usr/local/bin/7zz и т.д.
```

```bash
cat > /etc/php-zts/conf.d/zz-wapinet.ini <<'INI'
memory_limit = 256M
max_execution_time = 120
max_input_time = -1

post_max_size = 55M
upload_max_filesize = 50M

date.timezone = UTC
expose_php = Off
display_errors = Off
log_errors = On

realpath_cache_size = 16M
realpath_cache_ttl = 600

opcache.enable = 1
opcache.enable_cli = 1
opcache.memory_consumption = 256
opcache.interned_strings_buffer = 18
opcache.max_accelerated_files = 100000
opcache.validate_timestamps = 0

apc.enabled = 1
apc.shm_size = 64M
apc.enable_cli = 0
INI

cat > /etc/frankenphp/Caddyfile <<'CADDY'
{
    frankenphp {
        num_threads 4
        max_threads 12
        max_wait_time 30s
    }
}

wapinet.ru {
    root * /var/www/wapinet/public
    encode zstd br gzip

    header {
        Strict-Transport-Security "max-age=31536000; includeSubDomains"
        X-Frame-Options "DENY"
        X-Content-Type-Options "nosniff"
        -Server
    }

    log {
        output file /var/log/frankenphp/wapinet-access.log {
            roll_size 100MiB
            roll_keep 10
            roll_keep_for 720h
        }
        format json
    }

    # Let Symfony authorize and label files, then serve their bytes directly from Caddy.
    request_header X-Sendfile-Type x-accel-redirect
    request_header X-Accel-Mapping /var/www/wapinet/public/=/public/,/var/www/wapinet/var/tmp/=/var/tmp/

    intercept {
        @accel header X-Accel-Redirect *
        handle_response @accel {
            root /var/www/wapinet
            rewrite * {resp.header.X-Accel-Redirect}
            method * GET
            header -X-Accel-Redirect
            header X-Content-Type-Options "nosniff"
            file_server
        }
    }

    @hidden {
        path_regexp hidden (^|/)\.
        not path /.well-known/*
    }
    respond @hidden 404

    @php path /api /api/* /media/cache/resolve /media/cache/resolve/* /index.php /_profiler /_profiler/* /_wdt /_wdt/*
    handle @php {
        php_server {
            root /var/www/wapinet/public
            try_files {path} index.php
            worker {
                file /var/www/wapinet/public/index.php
                num 8
                env FRANKENPHP_WORKER 1
                env FRANKENPHP_LOOP_MAX 500
            }
        }
    }

    @static path /static /static/*
    handle @static {
        log_skip
        header Content-Disposition "attachment"
        header X-Content-Type-Options "nosniff"
        header Cache-Control "public, max-age=2592000"
        file_server
    }

    @appIndex path /app /app/ /app/index.html
    handle @appIndex {
        header Cache-Control "no-cache"
        file_server
    }

    @assets path /app/* /bundles/* /resources/* /media/*
    handle @assets {
        log_skip
        header Cache-Control "public, max-age=2592000"
        file_server
    }

    handle {
        try_files {path} /app/index.html
        header Cache-Control "no-cache"
        file_server
    }
}

www.wapinet.ru {
    redir https://wapinet.ru{uri} 301
}
CADDY

cd /var/www/wapinet
cp bin/frankenphp/frankenphp.service.dist bin/frankenphp/frankenphp.service
ln -s /var/www/wapinet/bin/frankenphp/frankenphp.service /etc/systemd/system/frankenphp.service

install -d -o frankenphp -g frankenphp /var/lib/frankenphp
install -d -o frankenphp -g frankenphp -m 0750 /var/log/frankenphp

systemctl daemon-reload
```

Зависимости и кэш:

```bash
cd /var/www/wapinet
php-zts ../composer.phar install --no-dev --optimize-autoloader
php-zts bin/console about
php-zts bin/console cache:clear --env=prod
php-zts bin/console cache:warmup --env=prod
```

Права на записываемые каталоги:

```bash
chown -R root:root .
mkdir -p public/static/file public/static/forum public/media/cache/resolve/thumbnail/static public/media/cache/thumbnail/static
chown -R frankenphp:frankenphp var public/static/file public/static/forum public/media/cache
chmod -R u+rwX,g+rwX,o-rwx var
chmod -R u+rwX,go+rX,go-w public/static/file public/static/forum public/media/cache
```

## СУБД

```bash
mysql -u root -p
```

```sql
CREATE DATABASE IF NOT EXISTS wapinet CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER 'wapinet'@'127.0.0.1' IDENTIFIED BY 'password';
GRANT ALL ON wapinet.* TO 'wapinet'@'127.0.0.1';
QUIT;
```

Перенос старого форума PunBB описан отдельно в [`FORUM_MIGRATION.md`](FORUM_MIGRATION.md).

```bash
rsync -aH --info=progress2 --partial --chown=frankenphp:frankenphp -e 'ssh -p 2200' root@oldip:/var/www/wapinet/public/static/file/ /var/www/wapinet/public/static/file/
mysql -h 127.0.0.1 -u wapinet -p wapinet < wapinet.sql
sudo -u frankenphp php-zts bin/console doctrine:migrations:migrate --no-interaction --env=prod

# Первичная индексация Manticore и загрузка таблиц в searchd
sudo -u manticore env MYSQL_LIB=libmysqlclient.so.24 /usr/bin/indexer --rotate --all
systemctl restart manticore

# Ежедневная индексация через systemd timer
cp bin/manticore/manticore-indexer.service.dist bin/manticore/manticore-indexer.service
cp bin/manticore/manticore-indexer.timer.dist bin/manticore/manticore-indexer.timer
ln -s /var/www/wapinet/bin/manticore/manticore-indexer.service /etc/systemd/system/manticore-indexer.service
ln -s /var/www/wapinet/bin/manticore/manticore-indexer.timer /etc/systemd/system/manticore-indexer.timer
systemctl daemon-reload
systemctl enable --now manticore-indexer.timer
```

`Persistent=true` догоняет пропущенный запуск после простоя, поэтому при первом включении таймер может сразу запустить индексацию. Логи — в journald.

## Запуск FrankenPHP

DNS для `wapinet.ru`/`www.wapinet.ru` уже должен указывать на сервер, порты 80/443 открыты:

```bash
systemctl enable frankenphp
systemctl start frankenphp
systemctl status frankenphp
journalctl -u frankenphp -f
tail -f /var/log/frankenphp/wapinet-access.log
```

Access-лог (JSON) пишется в `/var/log/frankenphp/wapinet-access.log` с встроенной ротацией Caddy; логи запуска, TLS и ошибок FrankenPHP — в journald (`journalctl -u frankenphp`).

Проверка HTTPS и worker mode:

```bash
curl -I https://wapinet.ru
curl -s https://wapinet.ru/api/health
```

Если используется firewall:

```bash
ufw allow 80/tcp
ufw allow 443/tcp
ufw allow 443/udp
ufw allow 2200/tcp
```

## Messenger и scheduler

```bash
cp bin/messenger/messenger.service.dist bin/messenger/messenger.service
cp bin/messenger/scheduler.service.dist bin/messenger/scheduler.service
ln -s /var/www/wapinet/bin/messenger/messenger.service /etc/systemd/system/messenger.service
ln -s /var/www/wapinet/bin/messenger/scheduler.service /etc/systemd/system/scheduler.service
systemctl daemon-reload
systemctl enable --now messenger scheduler
```


## Обновление

Перед обновлением сделайте резервную копию баз данных:

```bash
sudo /var/www/wapinet/bin/dump-databases.sh /var/backups/wapinet
```

```bash
sudo /var/www/wapinet/bin/update-app.sh
```

Если в репозитории менялись systemd-юниты (`bin/**/*.service.dist`) или пример Caddyfile, обнови соответствующие файлы на сервере и выполни `systemctl daemon-reload`.

Обновление баз GeoIP:

```bash
sudo /var/www/wapinet/bin/update-geoip.sh
```

`systemctl reload frankenphp` перезагружает только Caddyfile. После изменения PHP-кода нужен `restart`: в `opcache.validate_timestamps=0` старый код иначе останется в OPcache/worker’ах. Изменение параметров `output file` в блоке `log` тоже требует `restart`, а не `reload`.
