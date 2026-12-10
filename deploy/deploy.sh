#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

COMPOSE="docker compose"
SEED=0

for arg in "$@"; do
    case "$arg" in
        --seed) SEED=1 ;;
        -h|--help)
            echo "Usage: deploy/deploy.sh [--seed]"
            echo "  --seed   jalankan seeder awal (hanya saat provisioning pertama)"
            exit 0
            ;;
        *)
            echo "Argumen tidak dikenal: $arg"
            exit 1
            ;;
    esac
done

if [ ! -f .env ]; then
    echo "ERROR: .env belum ada. Salin deploy/env.production.example ke .env lalu isi nilainya."
    exit 1
fi

if ! command -v docker >/dev/null 2>&1; then
    echo "ERROR: Docker belum terpasang."
    exit 1
fi

if ! docker compose version >/dev/null 2>&1; then
    echo "ERROR: plugin docker compose belum tersedia."
    exit 1
fi

if ! docker info >/dev/null 2>&1; then
    echo "ERROR: daemon Docker tidak berjalan atau tidak dapat diakses."
    exit 1
fi

command -v curl >/dev/null 2>&1 || { echo "ERROR: curl belum terpasang."; exit 1; }
command -v openssl >/dev/null 2>&1 || { echo "ERROR: openssl belum terpasang."; exit 1; }

if ! grep -Eq '^APP_KEY=.+' .env; then
    echo "==> APP_KEY kosong, membuat kunci baru (hanya sekali)"
    key="base64:$(openssl rand -base64 32)"
    if grep -q '^APP_KEY=' .env; then
        sed -i "s|^APP_KEY=.*|APP_KEY=${key}|" .env
    else
        printf '\nAPP_KEY=%s\n' "$key" >> .env
    fi
fi

grep -Eq '^APP_DOMAIN=.+' .env || { echo "ERROR: APP_DOMAIN belum diisi."; exit 1; }
grep -Eq '^ACME_EMAIL=.+' .env || { echo "ERROR: ACME_EMAIL belum diisi."; exit 1; }
grep -Eq '^APP_URL=https://.+' .env || echo "PERINGATAN: APP_URL sebaiknya https://<APP_DOMAIN>."
grep -Eq '^POSTGRES_DB=.+' .env || { echo "ERROR: POSTGRES_DB belum diisi."; exit 1; }
grep -Eq '^POSTGRES_USER=.+' .env || { echo "ERROR: POSTGRES_USER belum diisi."; exit 1; }
grep -Eq '^POSTGRES_PASSWORD=.+' .env || { echo "ERROR: POSTGRES_PASSWORD belum diisi."; exit 1; }
grep -Eq '^RESEND_API_KEY=.+' .env || echo "PERINGATAN: RESEND_API_KEY kosong; email verifikasi/reset tidak akan terkirim."

if [ "$(stat -c '%a' .env 2>/dev/null || echo '')" != "600" ]; then
    echo "PERINGATAN: izin .env bukan 600. Jalankan: chmod 600 .env"
fi

domain="$(grep -E '^APP_DOMAIN=' .env | head -n1 | cut -d= -f2- | tr -d '"\r')"
case "$domain" in
    http://*|https://*|*/*|*' '*)
        echo "ERROR: APP_DOMAIN harus hostname tanpa skema, spasi, atau slash."
        exit 1
        ;;
esac

echo "==> Build image"
$COMPOSE build

echo "==> Nyalakan database"
$COMPOSE up -d --wait db

echo "==> Verifikasi kredensial database"
$COMPOSE exec -T db sh -c 'PGPASSWORD="$POSTGRES_PASSWORD" psql -h 127.0.0.1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "SELECT 1" >/dev/null'

echo "==> Jalankan migrasi"
$COMPOSE run --rm --no-deps app sh /usr/local/bin/migrate.sh

if [ "$SEED" -eq 1 ]; then
    echo "==> Seed data awal"
    $COMPOSE run --rm --no-deps app php artisan db:seed --force
fi

echo "==> Nyalakan seluruh service"
$COMPOSE up -d --remove-orphans

echo "==> Status"
$COMPOSE ps

echo "==> Menunggu https://${domain}/up"
for _ in $(seq 1 60); do
    if curl --max-time 10 -fsS "https://${domain}/up" >/dev/null 2>&1; then
        echo "OK: https://${domain}/up"
        exit 0
    fi
    sleep 5
done

echo "PERINGATAN: health check publik belum berhasil."
echo "Cek log: $COMPOSE logs -f caddy app"
exit 1
