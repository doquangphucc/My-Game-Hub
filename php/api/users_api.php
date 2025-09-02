<?php
// File: php/api/users_api.php
// Chức năng: Xử lý các yêu cầu CRUD cho người dùng (chỉ dành cho Admin).

session_start();
header('Content-Type: application/json');
require_once '../connect.php';

// --- KIỂM TRA QUYỀN ADMIN ---
if (!isset($_SESSION['user_id']) || $_SESSION['permission_level'] != 1) {
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'Bạn không có quyền truy cập chức năng này.']);
    exit();
}

$response = ['success' => false, 'message' => 'Invalid Request'];

// --- LẤY DANH SÁCH HOẶC CHI TIẾT NGƯỜI DÙNG (GET) ---
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Lấy thông tin chi tiết của một người dùng để sửa
    if (isset($_GET['action']) && $_GET['action'] == 'get_single' && isset($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT id, username, full_name, position, permission_level FROM users WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $user = $stmt->fetch();
        $response = $user ? ['success' => true, 'user' => $user] : ['success' => false, 'message' => 'Không tìm thấy người dùng.'];
    } 
    // Lấy toàn bộ danh sách người dùng
    else {
        $stmt = $pdo->query("SELECT id, username, full_name, position, permission_level FROM users ORDER BY id ASC");
        $users = $stmt->fetchAll();
        $response = ['success' => true, 'users' => $users];
    }
}

// --- THÊM, SỬA, XÓA NGƯỜI DÙNG (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // THÊM NGƯỜI DÙNG
    if ($action == 'add') {
        if (empty($_POST['username']) || empty($_POST['password']) || empty($_POST['full_name']) || empty($_POST['permission_level'])) {
            $response['message'] = 'Vui lòng điền đầy đủ các trường bắt buộc.';
        } else {
            try {
                $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (username, password, full_name, position, permission_level) VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_POST['username'], $hashed_password, $_POST['full_name'], $_POST['position'], $_POST['permission_level']]);
                $response = ['success' => true, 'message' => 'Thêm người dùng thành công!'];
            } catch (PDOException $e) {
                $response['message'] = ($e->getCode() == 23000) ? 'Tên đăng nhập đã tồn tại.' : 'Lỗi database: ' . $e->getMessage();
            }
        }
    }

    // CẬP NHẬT NGƯỜI DÙNG
    if ($action == 'update') {
        if (empty($_POST['id']) || empty($_POST['username']) || empty($_POST['full_name']) || empty($_POST['permission_level'])) {
            $response['message'] = 'Vui lòng điền đầy đủ các trường bắt buộc.';
        } else {
            try {
                // Chỉ cập nhật mật khẩu nếu người dùng nhập mật khẩu mới
                if (!empty($_POST['password'])) {
                    $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET username=?, password=?, full_name=?, position=?, permission_level=? WHERE id=?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$_POST['username'], $hashed_password, $_POST['full_name'], $_POST['position'], $_POST['permission_level'], $_POST['id']]);
                } else {
                    $sql = "UPDATE users SET username=?, full_name=?, position=?, permission_level=? WHERE id=?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$_POST['username'], $_POST['full_name'], $_POST['position'], $_POST['permission_level'], $_POST['id']]);
                }
                $response = ['success' => true, 'message' => 'Cập nhật thông tin thành công!'];
            } catch (PDOException $e) {
                $response['message'] = ($e->getCode() == 23000) ? 'Tên đăng nhập đã tồn tại.' : 'Lỗi database: ' . $e->getMessage();
            }
        }
    }

    // XÓA NGƯỜI DÙNG
    if ($action == 'delete') {
        if (!empty($_POST['id'])) {
            if ($_POST['id'] == $_SESSION['user_id']) {
                $response['message'] = 'Bạn không thể xóa chính tài khoản của mình.';
            } else {
                try {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $response = ['success' => true, 'message' => 'Xóa người dùng thành công!'];
                } catch (PDOException $e) {
                    $response['message'] = 'Lỗi database: ' . $e->getMessage();
                }
            }
        } else {
            $response['message'] = 'Thiếu ID người dùng.';
        }
    }
}

echo json_encode($response);
?>
