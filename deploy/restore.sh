#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

FILE="${1:-}"

if [ -z "$FILE" ] || [ ! -f "$FILE" ]; then
    echo "Usage: deploy/restore.sh /path/ke/gizi_YYYY-MM-DD_HHMMSS.sql.gz"
    exit 1
fi

if ! gzip -t "$FILE" 2>/dev/null; then
    echo "ERROR: file backup tidak valid atau rusak: $FILE"
    exit 1
fi

echo "PERINGATAN: restore akan MENGHAPUS seluruh data di database saat ini."
echo "File sumber: $FILE"
read -r -p "Ketik RESTORE untuk melanjutkan: " answer
[ "$answer" = "RESTORE" ] || { echo "Dibatalkan."; exit 1; }

if [ "${SKIP_PRE_RESTORE_BACKUP:-0}" != "1" ]; then
    echo "==> Backup database aktif sebelum restore"
    "$ROOT_DIR/deploy/backup.sh"
fi

echo "==> Kosongkan schema public"
docker compose exec -T db sh -c \
    'PGPASSWORD="$POSTGRES_PASSWORD" psql -h 127.0.0.1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -v ON_ERROR_STOP=1 -c "DROP SCHEMA public CASCADE; CREATE SCHEMA public;"'

echo "==> Restore dari $FILE"
gunzip -c "$FILE" | docker compose exec -T db sh -c \
    'PGPASSWORD="$POSTGRES_PASSWORD" psql -h 127.0.0.1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -v ON_ERROR_STOP=1'

echo "==> Restart app"
docker compose restart app

for _ in $(seq 1 30); do
    if docker compose exec -T app curl -fsS http://127.0.0.1:8080/up >/dev/null 2>&1; then
        echo "OK: restore selesai, app siap"
        exit 0
    fi
    sleep 2
done

echo "PERINGATAN: restore selesai tetapi app belum sehat. Cek: docker compose logs -f app"
exit 1
