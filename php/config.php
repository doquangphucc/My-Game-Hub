<?php
// File: php/config.php
// Chức năng: Lưu trữ thông tin cấu hình kết nối database và các cài đặt chung.

// -- THÔNG TIN DATABASE --
// Tên database của bạn
define('DB_NAME', 'kn3p4jer78tb_xuatnhapkho');

// Username để kết nối database
define('DB_USER', 'kn3p4jer78tb_xuatnhapkhotong');

// Mật khẩu để kết nối database
define('DB_PASSWORD', 'quangphuc2003');

// Host của database (thường là 'localhost')
define('DB_HOST', 'localhost');

// Bảng mã (character set) của database
define('DB_CHARSET', 'utf8mb4');


// -- CÀI ĐẶT MÚI GIỜ --
// Cài đặt múi giờ Việt Nam để đảm bảo thời gian được ghi nhận chính xác
define('TIMEZONE', 'Asia/Ho_Chi_Minh');
?>
