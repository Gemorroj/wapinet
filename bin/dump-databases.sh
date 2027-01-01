#!/usr/bin/env bash
set -euo pipefail

umask 077

OUTPUT_DIR="${1:-.}"
mkdir -p "$OUTPUT_DIR"

mysqldump --single-transaction --triggers --routines --events --set-gtid-purged=OFF -uroot -p wapinet > "$OUTPUT_DIR/wapinet.sql"
mysqldump --single-transaction --triggers --routines --events --set-gtid-purged=OFF -uroot -p forum > "$OUTPUT_DIR/forum.sql"
