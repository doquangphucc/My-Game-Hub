<?php
// File: php/api/auth_api.php
// Chức năng: Xử lý các yêu cầu liên quan đến xác thực người dùng.

// Bắt đầu hoặc tiếp tục một phiên làm việc (session)
// Session rất quan trọng để duy trì trạng thái đăng nhập của người dùng
session_start();

// Thiết lập header để trình duyệt biết rằng file này trả về dữ liệu dạng JSON
header('Content-Type: application/json');

// Nhúng file kết nối database để có thể sử dụng biến $pdo
require_once '../connect.php';

// Khởi tạo một mảng response mặc định
$response = ['success' => false, 'message' => 'Invalid Request'];

// --- XỬ LÝ YÊU CẦU ĐĂNG NHẬP (phương thức POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'login') {
    // Kiểm tra xem username và password có được gửi lên không
    if (!empty($_POST['username']) && !empty($_POST['password'])) {
        $username = $_POST['username'];
        $password = $_POST['password'];

        try {
            // Chuẩn bị câu lệnh SQL để tìm user theo username
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // Nếu tìm thấy user và mật khẩu khớp (dùng password_verify)
            if ($user && password_verify($password, $user['password'])) {
                // Lưu thông tin cần thiết vào session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['permission_level'] = $user['permission_level'];
                
                // Ghi lại lịch sử đăng nhập thành công vào bảng login_history
                $logStmt = $pdo->prepare("INSERT INTO login_history (user_id) VALUES (?)");
                $logStmt->execute([$user['id']]);

                // Cập nhật response thành công
                $response = ['success' => true, 'message' => 'Đăng nhập thành công!'];
            } else {
                // Nếu sai thông tin
                $response['message'] = 'Sai tên đăng nhập hoặc mật khẩu.';
            }
        } catch (PDOException $e) {
            $response['message'] = 'Lỗi database: ' . $e->getMessage();
        }
    } else {
        $response['message'] = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    }
}

// --- XỬ LÝ CÁC YÊU CẦU KHÁC (phương thức GET) ---
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];

    // Xử lý đăng xuất
    if ($action == 'logout') {
        session_unset(); // Xóa tất cả các biến session
        session_destroy(); // Hủy session
        $response = ['success' => true, 'message' => 'Đã đăng xuất.'];
    } 
    // Xử lý kiểm tra phiên đăng nhập
    else if ($action == 'check_session') {
        if (isset($_SESSION['user_id'])) {
            // Nếu người dùng đã đăng nhập, trả về thông tin của họ
            $response = [
                'success' => true,
                'user' => [
                    'username' => $_SESSION['username'],
                    'full_name' => $_SESSION['full_name'],
                    'permission_level' => $_SESSION['permission_level']
                ]
            ];
        } else {
            // Nếu chưa đăng nhập
            $response['message'] = 'Người dùng chưa đăng nhập.';
        }
    }
}

// Cuối cùng, in ra chuỗi JSON để phía client (JavaScript) có thể nhận và xử lý
echo json_encode($response);
?>
