#!/usr/bin/env bash
set -euo pipefail

SCRIPT_PATH="$(readlink -f "${BASH_SOURCE[0]}")"
cd "$(dirname "$SCRIPT_PATH")/.."

LOCK_FILE="/run/lock/wapinet-update.lock"
mkdir -p "$(dirname "$LOCK_FILE")"
exec 9>"$LOCK_FILE"
if ! flock -n 9; then
    echo "Обновление уже запущено (${LOCK_FILE})." >&2
    exit 1
fi

cleanup() {
    status=$?
    if [ "$status" -ne 0 ]; then
        echo "Обновление прервано: сервисы остановлены, проверьте ошибку выше." >&2
    fi
    exit "$status"
}
trap cleanup EXIT

systemctl stop frankenphp messenger scheduler

git pull --ff-only

export COMPOSER_ALLOW_SUPERUSER=1
php-zts ../composer.phar install --no-interaction --prefer-dist --no-progress --no-dev --optimize-autoloader

mkdir -p var/cache var/log var/tmp
chown -R frankenphp:frankenphp var

sudo -u frankenphp php-zts bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=prod
sudo -u frankenphp php-zts bin/console cache:clear --env=prod
sudo -u frankenphp php-zts bin/console cache:warmup --env=prod

sudo -u manticore env MYSQL_LIB=libmysqlclient.so.24 /usr/bin/indexer --rotate --all

chown -R frankenphp:frankenphp var

systemctl start frankenphp

HEALTHCHECK_URL="${HEALTHCHECK_URL:-https://wapinet.ru/api/health}"
for _ in $(seq 1 15); do
    if curl -fsS --max-time 5 "$HEALTHCHECK_URL" >/dev/null; then
        systemctl start messenger scheduler
        exit 0
    fi
    sleep 2
done

echo "Проверка ${HEALTHCHECK_URL} не прошла после запуска frankenphp." >&2
exit 1
