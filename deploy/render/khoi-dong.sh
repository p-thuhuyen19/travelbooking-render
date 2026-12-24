#!/bin/bash
# Chạy mỗi lần container bật: mở database, đặt cấu hình theo địa chỉ web, rồi mở Apache.
set -euo pipefail
cd /var/www/html
. deploy/render/db.sh
export PORT="${PORT:-10000}"
# Có thể khai báo khóa bằng Environment hoặc Secret File tên .env của Render.
[ -f .env ] || { [ -f /etc/secrets/.env ] && install -m 640 -g www-data /etc/secrets/.env .env; } || true
gia_tri() { if [ -n "${!1:-}" ]; then echo "${!1}"; elif [ -f .env ]; then sed -nE "s/^$1=\"?([^\"\r]*)\"?\r?$/\1/p" .env | tail -1; fi; }

[ -n "$(gia_tri APP_KEY)" ] || { echo 'Thiếu APP_KEY. Dán nội dung file .env vào mục Environment trên Render.' >&2; exit 1; }

# Các giá trị trong .env trên máy không dùng được ở đây nên ghi đè.
export KEEP_LOGIN=true APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr TRAVEL_DEMO_ON_SERVER=true
export SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync SESSION_DOMAIN=null
export APP_URL="${RENDER_EXTERNAL_URL:-http://localhost:$PORT}"
export GOOGLE_REDIRECT_URI="$APP_URL/auth/google/callback" FACEBOOK_REDIRECT_URI="$APP_URL/auth/facebook/callback" MOMO_IPN_URL="$APP_URL/api/momo/ipn"
[ -z "${RENDER:-}" ] || export SESSION_SECURE_COOKIE=true

# Render miễn phí chặn cổng 25, 465, 587. Tắt gửi mail thay vì để khách chờ tới lúc hết giờ.
case "$(gia_tri MAIL_PORT)" in 25|465|587)
    if [ -n "${RENDER:-}" ] && [ "${CHO_PHEP_SMTP:-}" != 1 ]; then
        echo 'Render miễn phí chặn cổng mail này nên đã tắt gửi mail. Dùng dịch vụ có cổng 2525 để bật lại.'
        export MAIL_MAILER=log
    fi ;;
esac

bat_database
# Database quay về ban đầu sau mỗi lần khởi động. Đặt lại đúng mã ghi nhớ cũ (suy ra từ APP_KEY)
# để người đang đăng nhập không bị đăng xuất.
KHOA="$(gia_tri APP_KEY)"
mariadb "$DB_DATABASE" <<SQL
UPDATE TAIKHOAN SET remember_token = LEFT(SHA2(CONCAT('ghi-nho:', '${KHOA//\'/}', ':', MaTaiKhoan), 512), 60) WHERE remember_token IS NULL;
SQL
runuser -u www-data -- php artisan config:cache
runuser -u www-data -- php artisan view:cache

# Thay cho container scheduler: nhả ghế hết hạn và gửi vé.
(while true; do
    runuser -u www-data -- php artisan travelbooking:expire >/dev/null || true
    runuser -u www-data -- php artisan travelbooking:send-tickets >/dev/null || true
    sleep 20
done) &

echo "TravelBooking chạy tại $APP_URL"
exec apache2-foreground
