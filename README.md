# TravelBooking

Ứng dụng Laravel 11, PHP 8.3 và MySQL 5.7. Khách hàng và nhân viên đăng nhập chung trên cùng website. Hệ thống chuyển hướng theo vai trò và sử dụng chung cơ sở dữ liệu.

## Cài lần đầu trên Windows

Mở Docker Desktop ở chế độ Linux containers. Cần Docker Compose v2, Git và kết nối Internet. Chạy trong PowerShell tại thư mục cha.

```powershell
git clone https://github.com/KimQuyen123/Web_DuLich.git TravelBooking
Set-Location TravelBooking
powershell -NoProfile -ExecutionPolicy Bypass -File .\setup.ps1
```

Mở [trang chủ](http://localhost:8003) hoặc [đăng nhập](http://localhost:8003/dang-nhap). Nếu cổng bận, thêm `-Port 8015` khi chạy setup lần đầu và mở [localhost:8015](http://localhost:8015). Khi chạy nhiều bản, đặt `$env:COMPOSE_PROJECT_NAME='travelbooking-test'` trước khi cài và dùng cùng tên trong các phiên PowerShell sau để tách volume.

Script tạo khóa và mật khẩu riêng nếu chưa có .env. Giữ lại .env để đọc dữ liệu mã hóa. Nếu đã có .env, script giữ nguyên cấu hình hiện tại.

## Tài khoản mẫu chỉ dùng trên máy cá nhân

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Khách hàng | khachhang@gmail.com | khachhang123@ |
| Quản trị | admin@gmail.com | admin123@ |
| Điều hành | vanhanh@gmail.com | vanhanh123@ |
| Chăm sóc khách hàng | cskh@gmail.com | cskh123@ |
| Kế toán | ketoan@gmail.com | ketoan123@ |

Khi chưa điền khóa MoMo, VNPay trong .env, thanh toán chạy ở chế độ mô phỏng. Email và SMS mặc định chỉ ghi log để tránh gửi tới địa chỉ mẫu; muốn gửi vé điện tử thật, điền các dòng MAIL_ trong .env. Google và Facebook cần khóa OAuth riêng và địa chỉ callback đúng cổng. Không công khai máy chủ có các tài khoản mẫu.

## Dữ liệu trình diễn

Khi volume MySQL trống, Docker nhập `database/presentation.sql`. Sau đó setup chạy các migration trong `database/migrations` và `PresentationAccountsSeeder` để tạo lịch bảy ngày và dữ liệu mẫu trong `web_dulich_compact`. Chọn ngày đi theo `TRAVEL_DEMO_DATE` trong .env. Ngày mặc định là 25/12/2026 hoặc ngày mai nếu cài muộn hơn.

Với bản cài mới, mục tiêu là 25 khách hàng, 8 nhân viên, 60 đơn và 20 đánh giá. Ghế được giữ 10 phút từ lúc chọn ghế đầu tiên tới khi mở mã thanh toán; mở được mã MoMo hoặc VNPay thì giữ thêm, tối đa 30 phút. Số liệu Dashboard phụ thuộc khoảng ngày lọc. Dữ liệu được tạo tại máy người cài, không kèm phiên đăng nhập hoặc bản sao database cá nhân.

Để bổ sung dữ liệu trên bản demo đã cài đúng schema, sao lưu trước rồi chạy lệnh sau khi app và db đang hoạt động.

```powershell
docker compose exec app php artisan db:seed --class=PresentationAccountsSeeder --no-interaction
```

## Chạy lại

```powershell
docker compose up -d
docker compose ps
docker compose port app 8000
```

Nếu website chưa phản hồi, xem `docker compose logs --tail=50 app db scheduler`. Nếu tải thư viện bị gián đoạn, chạy lại setup.ps1. Dừng bằng `docker compose stop`.

## Quy định làm việc nhóm

- Mỗi thành viên làm việc trên branch riêng.
- Không chỉnh sửa database chung khi chưa thống nhất.
- Không push trực tiếp lên main.
- Không đưa `.env`, `vendor` và `node_modules` lên GitHub.
- Không chạy `docker compose down -v` vì sẽ xóa dữ liệu MySQL.