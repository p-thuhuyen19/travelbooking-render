#!/bin/bash
# Chạy lúc build: tạo database, nạp dữ liệu và chạy các migration tháng 12.
set -euo pipefail
cd "$(dirname "$0")/../.."
. deploy/render/db.sh
bat_database
mariadb -e "CREATE DATABASE $DB_DATABASE CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER '$DB_USERNAME'@'localhost' IDENTIFIED BY '$DB_PASSWORD'; GRANT ALL ON $DB_DATABASE.* TO '$DB_USERNAME'@'localhost';"
# Bỏ DEFINER để trigger không đòi tài khoản chỉ có trên máy gốc.
if [ -f deploy/render/database.sql ]; then cat deploy/render/database.sql; else zcat deploy/render/database.sql.gz; fi \
    | sed -E 's/DEFINER=`[^`]*`@`[^`]*`//g' | mariadb "$DB_DATABASE"
for file in database/migrations/2026_12_*.php; do php artisan migrate --force --path="$file"; done
mariadb "$DB_DATABASE" -N -e "SELECT CONCAT('Đã nạp ', COUNT(*), ' chuyến.') FROM CHUYEN"
rm -f deploy/render/database.sql deploy/render/database.sql.gz storage/logs/*.log
chown -R www-data:www-data storage bootstrap/cache
mariadb-admin shutdown
wait
