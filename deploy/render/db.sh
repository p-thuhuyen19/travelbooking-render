# Dùng chung cho lúc build và lúc chạy. Database chỉ nhận kết nối trong container (skip-networking).
export DB_CONNECTION=mysql DB_HOST=localhost DB_PORT=3306 DB_SOCKET=/run/mysqld/mysqld.sock
export DB_DATABASE=web_dulich_compact DB_USERNAME=travel DB_PASSWORD=travel
unset DB_URL DATABASE_URL

bat_database() {
    install -d -o mysql -g mysql /run/mysqld
    mariadbd --user=mysql &
    for _ in $(seq 90); do mariadb-admin ping --silent 2>/dev/null && return 0; sleep 1; done
    echo 'Database không khởi động được.' >&2
    return 1
}
