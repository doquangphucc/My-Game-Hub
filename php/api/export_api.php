<?php
// File: php/api/export_api.php
// Chức năng: Xử lý các yêu cầu liên quan đến xuất hàng.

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
$permission_level = $_SESSION['permission_level'];

// Lấy danh sách phiếu xuất
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $sql = "SELECT et.id, p.product_name, et.quantity, u_creator.full_name as creator_name, et.export_date, et.status, u_approver.full_name as approver_name
                FROM export_transactions et
                JOIN products p ON et.product_id = p.id
                JOIN users u_creator ON et.user_id = u_creator.id
                LEFT JOIN users u_approver ON et.approved_by_user_id = u_approver.id
                ORDER BY et.export_date DESC";
        $stmt = $pdo->query($sql);
        $exports = $stmt->fetchAll();
        $response = ['success' => true, 'exports' => $exports, 'permission_level' => $permission_level];
    } catch (PDOException $e) {
        http_response_code(500);
        $response['message'] = 'Lỗi database: ' . $e->getMessage();
    }
}

// Duyệt phiếu xuất
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'approve') {
    if ($permission_level != 1) {
        http_response_code(403);
        $response['message'] = 'Bạn không có quyền duyệt phiếu.';
    } elseif (empty($_POST['transaction_id'])) {
        $response['message'] = 'Thiếu ID của phiếu xuất.';
    } else {
        $transaction_id = $_POST['transaction_id'];
        
        $pdo->beginTransaction();
        try {
            // 1. Lấy thông tin phiếu xuất và số lượng tồn kho hiện tại
            $stmt_get = $pdo->prepare("
                SELECT et.product_id, et.quantity, et.status, p.quantity_on_hand 
                FROM export_transactions et
                JOIN products p ON et.product_id = p.id
                WHERE et.id = ? FOR UPDATE"); // FOR UPDATE để khóa dòng, tránh race condition
            $stmt_get->execute([$transaction_id]);
            $transaction = $stmt_get->fetch();

            if (!$transaction || $transaction['status'] == 'approved') {
                throw new Exception('Phiếu xuất không hợp lệ hoặc đã được duyệt.');
            }
            // 2. KIỂM TRA TỒN KHO
            if ($transaction['quantity'] > $transaction['quantity_on_hand']) {
                throw new Exception('Không đủ hàng trong kho để xuất. Tồn kho: ' . $transaction['quantity_on_hand']);
            }

            // 3. Cập nhật trạng thái phiếu xuất
            $stmt_update_tx = $pdo->prepare("UPDATE export_transactions SET status = 'approved', approved_by_user_id = ? WHERE id = ?");
            $stmt_update_tx->execute([$user_id, $transaction_id]);

            // 4. Cập nhật (trừ) số lượng tồn kho của sản phẩm
            $stmt_update_product = $pdo->prepare("UPDATE products SET quantity_on_hand = quantity_on_hand - ? WHERE id = ?");
            $stmt_update_product->execute([$transaction['quantity'], $transaction['product_id']]);

            $pdo->commit();
            $response = ['success' => true, 'message' => 'Duyệt phiếu xuất thành công!'];

        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            $response['message'] = $e->getMessage();
        }
    }
}

echo json_encode($response);
?>
