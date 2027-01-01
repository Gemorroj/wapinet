# Миграция форума PunBB

Старый форум остаётся доступным в read-only режиме; новый форум работает на основном сайте по `/forum`.

## 1. Старый форум

Переведите PunBB в read-only: запрет регистрации, новых тем, сообщений и редактирования.

## 2. Caddyfile (`/etc/frankenphp/Caddyfile`)

Удалить:

```caddyfile
@forum path_regexp forum ^/forum(.*)$
redir @forum https://forum.wapinet.ru{re.forum.1} 301
```

Если в Caddyfile остался блок `request_body { max_size 55MiB }` — удалите его: размер запроса проверяет Symfony и возвращает problem+json.

После блока `log { ... }` добавить:

```caddyfile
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
```

## 3. Manticore (`/etc/manticoresearch/manticore.conf`)

Добавить в конец:

```conf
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
```

```bash
sudo systemctl restart manticore
```

## 4. Каталог вложений

```bash
cd /var/www/wapinet
mkdir -p public/static/forum
chown -R frankenphp:frankenphp public/static/forum
chmod -R u+rwX,go+rX,go-w public/static/forum
```

## 5. Обновление кода и схемы БД

Перед обновлением сохраните обе базы (`wapinet` и старую `forum`):

```bash
cd /var/www/wapinet
sudo install -d -m 700 /var/backups/wapinet
sudo bin/dump-databases.sh /var/backups/wapinet
```

Восстановление при необходимости:

```bash
mysql -uroot -p wapinet < /var/backups/wapinet/wapinet.sql
mysql -uroot -p forum < /var/backups/wapinet/forum.sql
```

```bash
git -C /var/www/wapinet pull --ff-only
```

Если на сервере уже установлены юниты messenger и scheduler, обновите их и перечитайте systemd:

```bash
cp bin/messenger/messenger.service.dist bin/messenger/messenger.service
cp bin/messenger/scheduler.service.dist bin/messenger/scheduler.service
sudo systemctl daemon-reload
```

```bash
sudo /var/www/wapinet/bin/update-app.sh
```

## 6. Доступ к старой БД

```sql
GRANT SELECT ON forum.* TO 'wapinet'@'127.0.0.1';
```

Нужен только для `app:forum-migrate`; `doctrine:migrations:migrate` в апдейтере работает с основной БД.

## 7. Миграция

```bash
cd /var/www/wapinet
sudo -u frankenphp php-zts bin/console app:forum-migrate --dry-run
sudo -u frankenphp php-zts bin/console app:forum-migrate
```

Опции: `--legacy-database` (по умолчанию `FORUM_DATABASE_NAME`, `forum`), `--uploads-dir` (по умолчанию `../forum/app/uploads`), `--admin-username` (по умолчанию `Gemorroj`).

## 8. Индекс

```bash
sudo -u manticore env MYSQL_LIB=libmysqlclient.so.24 /usr/bin/indexer --rotate --all
sudo systemctl restart manticore
```

`indexer` внутри апдейтера выполняется до `app:forum-migrate`, поэтому после переноса данных нужен повторный запуск.

Проверить `/forum`, поиск и вложения. Старую БД, вложения и `GRANT SELECT` не удалять.
