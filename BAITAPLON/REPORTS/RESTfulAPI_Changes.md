# Các thay đổi đã thực hiện cho Client-Server RESTful API

## 1. Root entry đã được dọn sạch

- `frontend.php` đã được loại bỏ.
- `/BAITAPLON/index.php` chỉ redirect về `/BAITAPLON/client/`.
- Luồng giao diện chính luôn bắt đầu từ `client/index.php`.

## 2. Bổ sung models/entities

Đã thêm thư mục:

```text
server/models/
```

Một số entity chính:

```text
Student.php
Teacher.php
User.php
Course.php
CourseOffering.php
Grade.php
TrainingScore.php
Notification.php
```

Ý nghĩa:

```text
models/       -> mô tả đối tượng dữ liệu
repositories/ -> truy vấn và lưu dữ liệu xuống MySQL
controllers/  -> xử lý nghiệp vụ và trả JSON
```

## 3. Bổ sung route map

Đã thêm:

```text
server/routes/api_routes.php
server/routes/RouteRegistry.php
```

Route map giúp định nghĩa rõ:

```text
URL endpoint -> HTTP method -> Resource -> Controller -> Controller method
```

## 4. Bổ sung bảo mật thư mục server

Đã thêm:

```text
server/.htaccess
server/api/.htaccess
server/config/.htaccess
server/controllers/.htaccess
server/repositories/.htaccess
server/models/.htaccess
server/routes/.htaccess
server/scripts/.htaccess
```

Mục đích: chặn truy cập trực tiếp vào mã nguồn backend, chỉ cho phép client gọi API trong `server/api/`.

## 5. Ví dụ endpoint sau chỉnh sửa

```http
POST   /BAITAPLON/server/api/v1/auth/login.php
GET    /BAITAPLON/server/api/v1/admins/students.php
GET    /BAITAPLON/server/api/v1/admins/students.php?student_id=SV001
PATCH  /BAITAPLON/server/api/v1/teachers/offerings.php?offering_id=HP001&student_id=SV001&action=grade
DELETE /BAITAPLON/server/api/v1/admins/students.php?student_id=SV001
```
