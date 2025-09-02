<?php
// File: php/api/products_api.php
// Chức năng: Xử lý các yêu cầu CRUD (Create, Read, Update, Delete) cho sản phẩm.

session_start();
header('Content-Type: application/json');
require_once '../connect.php';

// --- KIỂM TRA ĐĂNG NHẬP ---
if (!isset($_SESSION['user_id'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Bạn chưa đăng nhập.']);
    exit();
}

$response = ['success' => false, 'message' => 'Invalid Request'];
$permission_level = $_SESSION['permission_level'];

// --- XỬ LÝ YÊU CẦU GET (Lấy danh sách sản phẩm) ---
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
        $products = $stmt->fetchAll();
        $response = ['success' => true, 'products' => $products];
    } catch (PDOException $e) {
        http_response_code(500);
        $response['message'] = 'Lỗi database: ' . $e->getMessage();
    }
}

// --- XỬ LÝ YÊU CẦU POST (Thêm hoặc Xóa sản phẩm) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Chỉ Admin (1) hoặc Manager (2) mới có quyền thêm/xóa
    if ($permission_level > 2) {
        http_response_code(403); // Forbidden
        $response['message'] = 'Bạn không có quyền thực hiện chức năng này.';
        echo json_encode($response);
        exit();
    }

    $action = $_POST['action'];

    // --- THÊM SẢN PHẨM ---
    if ($action == 'add') {
        // Validate input
        if (empty($_POST['product_code']) || empty($_POST['product_name']) || empty($_POST['category'])) {
            $response['message'] = 'Vui lòng điền đầy đủ các trường bắt buộc.';
        } else {
            try {
                $sql = "INSERT INTO products (product_code, product_name, category, detail_1, detail_2, detail_3, quantity_on_hand) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $_POST['product_code'],
                    $_POST['product_name'],
                    $_POST['category'],
                    $_POST['detail_1'] ?? null,
                    $_POST['detail_2'] ?? null,
                    $_POST['detail_3'] ?? null,
                    $_POST['quantity_on_hand'] ?? 0
                ]);
                $response = ['success' => true, 'message' => 'Thêm sản phẩm thành công!'];
            } catch (PDOException $e) {
                http_response_code(500);
                // Lỗi 23000 thường là do trùng lặp (UNIQUE constraint)
                if ($e->getCode() == 23000) {
                    $response['message'] = 'Mã sản phẩm đã tồn tại. Vui lòng chọn mã khác.';
                } else {
                    $response['message'] = 'Lỗi database: ' . $e->getMessage();
                }
            }
        }
    }

    // --- XÓA SẢN PHẨM ---
    if ($action == 'delete') {
        if (!empty($_POST['product_id'])) {
            try {
                $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                $stmt->execute([$_POST['product_id']]);
                $response = ['success' => true, 'message' => 'Xóa sản phẩm thành công!'];
            } catch (PDOException $e) {
                http_response_code(500);
                 // Lỗi 23000 khi xóa thường là do có khóa ngoại tham chiếu đến
                if ($e->getCode() == 23000) {
                    $response['message'] = 'Không thể xóa sản phẩm này vì đã có giao dịch liên quan.';
                } else {
                    $response['message'] = 'Lỗi database: ' . $e->getMessage();
                }
            }
        } else {
            $response['message'] = 'Thiếu ID sản phẩm.';
        }
    }
}

echo json_encode($response);
?>
