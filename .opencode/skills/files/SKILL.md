---
name: files
description: 'Use when changing the file exchange, uploads, previews, conversions or archiver of wapinet — файлообменник, загрузка файлов, превью, конвертация, архивы.'
---

# Wapinet Files

- Файлы файлообменника намеренно лежат в `public/static/file` (вложения форума — в `public/static/forum`), пока превью, Liip Imagine и конвертации используют прямые публичные URL. Не переноси их в приватное хранилище без переделки пайплайна (см. README «Отложено»).
- Метаданные, превью, конвертации и уведомления выполняются Messenger-воркерами; HTTP-слой читает только готовые производные. Для старых файлов без производных есть `app:files:generate-missing-meta`.
- Скачивание файлов и архивов: PHP проверяет доступ и ставит заголовки/счётчики, Caddy отдаёт байты через `X-Accel-Redirect`; маппинг покрывает `public/` и `var/tmp/`.
