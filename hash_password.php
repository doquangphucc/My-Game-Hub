<?php
// File này chỉ dùng để tạo chuỗi mã hóa mật khẩu một lần.

$passwordToHash = 'admin123';

$hashedPassword = password_hash($passwordToHash, PASSWORD_DEFAULT);

echo 'Mật khẩu gốc: ' . $passwordToHash . '<br><br>';
echo 'Chuỗi mã hóa (sao chép toàn bộ chuỗi này):<br>';
echo '<textarea rows="4" cols="80">' . $hashedPassword . '</textarea>';

// Sau khi dùng xong, bạn có thể xóa file này đi.
?>
