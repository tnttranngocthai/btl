# Client-Server Architecture

Project đã được tổ chức lại theo mô hình client-server rõ ràng.

## 1. Luồng chạy chính

```text
Browser
  -> /BAITAPLON/client/index.php
  -> fetch('/BAITAPLON/server/api/v1/...')
  -> server/api/v1/*.php
  -> Controller
  -> Repository
  -> MySQL
  -> JSON Response
```

## 2. Vai trò thư mục

| Thành phần | Vai trò |
|---|---|
| `client/` | Chỉ chứa giao diện, CSS, JS, template; không kết nối database |
| `server/api/v1/` | Các endpoint API công khai để client gọi |
| `server/controllers/` | Xử lý nghiệp vụ, kiểm tra quyền, trả JSON |
| `server/repositories/` | Truy vấn database |
| `server/models/` | Mô tả cấu trúc dữ liệu/entity như Student, Teacher, Course, Grade |
| `server/routes/api_routes.php` | Bản đồ định tuyến API: URL -> Controller -> Method |
| `server/config/` | Cấu hình database, bị chặn truy cập trực tiếp bằng `.htaccess` |

## 3. Root entry

Web app không chạy giao diện ở root nữa.

- `/BAITAPLON/index.php` chỉ redirect về `/BAITAPLON/client/`.
- `frontend.php` đã được loại bỏ để tránh xung đột với `client/index.php`.
- Luồng giao diện chính bắt đầu tại `client/index.php`.

## 4. API endpoint

Ví dụ:

```http
POST /BAITAPLON/server/api/v1/auth/login.php
GET  /BAITAPLON/server/api/v1/admins/students.php
GET  /BAITAPLON/server/api/v1/admins/students.php?student_id=SV001
PUT  /BAITAPLON/server/api/v1/admins/students.php?student_id=SV001
DELETE /BAITAPLON/server/api/v1/admins/students.php?student_id=SV001
```

## 5. Route map

Project dùng endpoint file riêng để dễ hiểu khi bảo vệ, đồng thời có `server/routes/api_routes.php` để định nghĩa rõ:

```text
URL endpoint -> HTTP method -> Resource -> Controller -> Controller method
```

Route map này giúp báo cáo/kiểm thử rõ ràng hơn mà không biến project thành một router trung tâm phức tạp.

## 6. Bảo mật thư mục backend

Đã thêm `.htaccess` trong `server/` để chặn truy cập trực tiếp vào:

```text
server/config/
server/controllers/
server/repositories/
server/models/
server/routes/
server/scripts/
server/Public/Classes/
```

Chỉ khu vực API công khai `server/api/` được phép truy cập từ client.
