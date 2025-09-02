<?php
// File: php/connect.php
// Chức năng: Tạo kết nối đến database bằng PDO để tái sử dụng trong các file API.

// Nhúng file config để lấy thông tin kết nối
require_once 'config.php';

// Cài đặt múi giờ mặc định cho tất cả các hàm date/time trong PHP
date_default_timezone_set(TIMEZONE);

// Chuỗi DSN (Data Source Name) để PDO biết cần kết nối đến đâu
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

// Các tùy chọn cho kết nối PDO để tăng cường bảo mật và xử lý lỗi
$options = [
    // Báo lỗi PDO dưới dạng exception, giúp dễ dàng bắt lỗi
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    // Trả về kết quả truy vấn dưới dạng mảng kết hợp (tên cột => giá trị)
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Tắt chế độ mô phỏng prepare statement để chống SQL Injection hiệu quả hơn
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// Sử dụng khối try-catch để bắt lỗi nếu kết nối thất bại
try {
    // Tạo một đối tượng PDO mới, đây chính là kết nối đến database
    $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, $options);
} catch (\PDOException $e) {
    // Nếu có lỗi, hiển thị thông báo lỗi và dừng chương trình.
    // Trong môi trường thực tế, bạn nên ghi lỗi vào file log thay vì hiển thị ra màn hình.
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi kết nối database: ' . $e->getMessage()]);
    exit();
}

// Từ bây giờ, các file API khác chỉ cần `require_once 'connect.php';`
// và sau đó có thể sử dụng biến `$pdo` để thực hiện các truy vấn.
?>
