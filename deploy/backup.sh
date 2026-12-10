#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

BACKUP_DIR="${BACKUP_DIR:-/var/backups/nutritumbuh}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
STAMP="$(date +%Y-%m-%d_%H%M%S)"
FILE="${BACKUP_DIR}/gizi_${STAMP}.sql.gz"

mkdir -p "$BACKUP_DIR"

trap 'rm -f "$FILE"' ERR INT TERM

echo "==> Dump database ke $FILE"
docker compose exec -T db sh -c \
    'PGPASSWORD="$POSTGRES_PASSWORD" pg_dump -h 127.0.0.1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner --no-privileges' \
    | gzip -9 > "$FILE"

if [ ! -s "$FILE" ]; then
    echo "ERROR: file backup kosong."
    exit 1
fi

gzip -t "$FILE"
trap - ERR INT TERM

echo "==> Hapus backup lebih dari ${RETENTION_DAYS} hari"
find "$BACKUP_DIR" -type f -name 'gizi_*.sql.gz' -mtime +"$RETENTION_DAYS" -delete

if [ -n "${RCLONE_REMOTE:-}" ]; then
    if ! command -v rclone >/dev/null 2>&1; then
        echo "ERROR: RCLONE_REMOTE diatur tetapi rclone tidak terpasang."
        exit 1
    fi
    echo "==> Salin ke offsite: $RCLONE_REMOTE"
    rclone copy "$FILE" "$RCLONE_REMOTE"
else
    echo "PERINGATAN: RCLONE_REMOTE belum diatur; backup hanya tersimpan lokal."
fi

echo "OK: $FILE ($(du -h "$FILE" | cut -f1))"
