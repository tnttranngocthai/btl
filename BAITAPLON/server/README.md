# Backend Server

Đây là phần server của mô hình client-server.

## Vai trò

- `api/v1/`: endpoint API công khai cho client gọi.
- `controllers/`: xử lý nghiệp vụ và trả JSON.
- `repositories/`: truy vấn database.
- `models/`: định nghĩa cấu trúc dữ liệu/entity.
- `routes/api_routes.php`: bản đồ định tuyến API.
- `config/`: cấu hình database, bị chặn truy cập trực tiếp.

## Bảo mật

File `server/.htaccess` chặn truy cập trực tiếp vào source backend. Client chỉ nên gọi API trong `server/api/v1/`.
