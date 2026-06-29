# Security Notes

## 1. Chặn truy cập trực tiếp vào backend source

Đã thêm `.htaccess` tại `server/.htaccess` để chặn truy cập trực tiếp vào các thư mục mã nguồn và cấu hình.

Ví dụ URL sau sẽ bị chặn:

```text
/BAITAPLON/server/config/connectDB.php
/BAITAPLON/server/controllers/AdminController.php
/BAITAPLON/server/repositories/Api_m.php
/BAITAPLON/server/models/Student.php
/BAITAPLON/server/routes/api_routes.php
```

## 2. API vẫn được phép truy cập

Các endpoint hợp lệ trong `server/api/` vẫn hoạt động bình thường:

```text
/BAITAPLON/server/api/v1/auth/login.php
/BAITAPLON/server/api/v1/admins/students.php
```

## 3. Lưu ý khi chạy Apache

Để `.htaccess` có hiệu lực trên Ubuntu/Linux, cấu hình Apache cần bật `AllowOverride All` cho thư mục project hoặc `/var/www/html`.
