# RESTful API theo mô hình Client-Server

Project sử dụng mô hình client-server:

```text
Client: /BAITAPLON/client/
Server API: /BAITAPLON/server/api/v1/
Database: MySQL, chỉ backend được kết nối
```

## 1. Base URL

```http
http://127.0.0.1/BAITAPLON/server/api/v1
```

Ví dụ:

```http
POST   /BAITAPLON/server/api/v1/auth/login.php
GET    /BAITAPLON/server/api/v1/admins/students.php
GET    /BAITAPLON/server/api/v1/admins/students.php?student_id=SV001
PUT    /BAITAPLON/server/api/v1/admins/students.php?student_id=SV001
DELETE /BAITAPLON/server/api/v1/admins/students.php?student_id=SV001
```

## 2. Cấu trúc API

```text
server/api/
├── bootstrap.php
└── v1/
    ├── auth/
    ├── students/
    ├── teachers/
    ├── admins/
    ├── settings/
    ├── notifications/
    └── profile/
```

Mỗi file endpoint tự nạp `server/api/bootstrap.php`, kiểm tra HTTP method, gọi controller và trả JSON.

## 3. Route map

Route map nằm tại:

```text
server/routes/api_routes.php
```

File này mô tả:

```text
Endpoint -> HTTP method -> Resource -> Controller -> Controller method
```

Nhờ vậy project vẫn dễ hiểu vì API được tách từng endpoint riêng, nhưng vẫn có bản đồ định tuyến rõ ràng để trình bày trong báo cáo.

## 4. Auth API

| Method | Endpoint | Ý nghĩa |
|---|---|---|
| POST | `/auth/login.php` | Đăng nhập |
| POST | `/auth/logout.php` | Đăng xuất |
| GET | `/auth/me.php` | Lấy thông tin user hiện tại |
| GET | `/auth/session-token.php` | Lấy token từ session |
| POST | `/auth/change-password.php` | Đổi mật khẩu |

## 5. Admin - Sinh viên

| Method | Endpoint | Ý nghĩa |
|---|---|---|
| GET | `/admins/students.php` | Danh sách sinh viên |
| GET | `/admins/students.php?student_id=SV001` | Chi tiết sinh viên |
| POST | `/admins/students.php` | Thêm sinh viên |
| PUT/PATCH | `/admins/students.php?student_id=SV001` | Cập nhật sinh viên |
| DELETE | `/admins/students.php?student_id=SV001` | Xóa sinh viên |
| GET | `/admins/students.php?action=export` | Xuất Excel |
| POST | `/admins/students.php?action=import` | Import Excel |

## 6. Response JSON chuẩn

```json
{
  "success": true,
  "message": null,
  "data": {},
  "errors": [],
  "meta": {
    "status_code": 200,
    "method": "GET",
    "path": "/BAITAPLON/server/api/v1/admins/students.php",
    "api_version": "v1",
    "timestamp": "2026-06-28T...",
    "routing_style": "client-server-endpoints-with-route-map",
    "route": {
      "route_name": "admins.students",
      "resource": "students",
      "controller": "AdminController",
      "endpoint": "/server/api/v1/admins/students.php"
    }
  }
}
```
