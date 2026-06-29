# API Route Map

Route map chính nằm tại:

```text
server/routes/api_routes.php
```

File này định nghĩa endpoint, HTTP method, resource, controller và controller method tương ứng.

Ví dụ:

```php
[
    'name' => 'admins.students',
    'methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
    'endpoint' => '/server/api/v1/admins/students.php',
    'controller' => 'AdminController',
    'controller_methods' => [
        'adminStudents',
        'adminStudentDetail',
        'adminCreateStudent',
        'adminUpdateStudent',
        'adminDeleteStudent'
    ],
    'resource' => 'students'
]
```

Cách này vẫn giữ API theo từng endpoint riêng, nhưng có bản đồ định tuyến rõ để thầy/cô xem cấu trúc API.
