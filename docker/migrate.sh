#!/bin/sh
set -eu

# Dijalankan oleh deploy.sh (VPS) atau pre-deploy command Railway.
php artisan migrate --force

# Seeder tidak dijalankan otomatis. Aktifkan lewat RUN_SEED=true hanya saat
# provisioning awal; jangan dibiarkan true pada deploy berikutnya.
if [ "${RUN_SEED:-false}" = "true" ]; then
    php artisan db:seed --force
fi
