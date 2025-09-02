<?php
// File: php/api/transactions_api.php
// Chức năng: Xử lý tạo phiếu nhập/xuất nhanh và lấy danh sách sản phẩm.

session_start();
header('Content-Type: application/json');
require_once '../connect.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Bạn chưa đăng nhập.']);
    exit();
}

$response = ['success' => false, 'message' => 'Invalid Request'];
$user_id = $_SESSION['user_id'];

// Lấy danh sách sản phẩm để gợi ý
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] == 'get_products_list') {
    try {
        $stmt = $pdo->query("SELECT id, product_code, product_name, quantity_on_hand FROM products");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $response = ['success' => true, 'products' => $products];
    } catch (PDOException $e) {
        http_response_code(500);
        $response['message'] = 'Lỗi database: ' . $e->getMessage();
    }
}

// Xử lý tạo phiếu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $product_id = $_POST['product_id'] ?? null;
    $quantity = $_POST['quantity'] ?? null;

    if (empty($product_id) || empty($quantity) || !is_numeric($quantity) || $quantity <= 0) {
        $response['message'] = 'Vui lòng chọn sản phẩm và nhập số lượng hợp lệ.';
    } else {
        try {
            // TẠO PHIẾU NHẬP
            if ($action == 'add_import') {
                $stmt = $pdo->prepare("INSERT INTO import_transactions (product_id, user_id, quantity) VALUES (?, ?, ?)");
                $stmt->execute([$product_id, $user_id, $quantity]);
                $response = ['success' => true, 'message' => 'Tạo phiếu nhập thành công! Phiếu đang chờ duyệt.'];
            }
            // TẠO PHIẾU XUẤT
            elseif ($action == 'add_export') {
                // Kiểm tra tồn kho trước khi tạo phiếu
                $stmt_check = $pdo->prepare("SELECT quantity_on_hand FROM products WHERE id = ?");
                $stmt_check->execute([$product_id]);
                $current_quantity = $stmt_check->fetchColumn();

                if ($quantity > $current_quantity) {
                    $response['message'] = 'Số lượng xuất vượt quá tồn kho. Tồn kho hiện tại: ' . $current_quantity;
                } else {
                    $stmt = $pdo->prepare("INSERT INTO export_transactions (product_id, user_id, quantity) VALUES (?, ?, ?)");
                    $stmt->execute([$product_id, $user_id, $quantity]);
                    $response = ['success' => true, 'message' => 'Tạo phiếu xuất thành công! Phiếu đang chờ duyệt.'];
                }
            }
        } catch (PDOException $e) {
            http_response_code(500);
            $response['message'] = 'Lỗi database: ' . $e->getMessage();
        }
    }
}

echo json_encode($response);
?>
