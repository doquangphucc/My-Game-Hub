<?php
// File: php/api/import_api.php
// Chức năng: Xử lý các yêu cầu liên quan đến nhập hàng.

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

// Lấy danh sách phiếu nhập
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $sql = "SELECT it.id, p.product_name, it.quantity, u_creator.full_name as creator_name, it.import_date, it.status, u_approver.full_name as approver_name
                FROM import_transactions it
                JOIN products p ON it.product_id = p.id
                JOIN users u_creator ON it.user_id = u_creator.id
                LEFT JOIN users u_approver ON it.approved_by_user_id = u_approver.id
                ORDER BY it.import_date DESC";
        $stmt = $pdo->query($sql);
        $imports = $stmt->fetchAll();
        $response = ['success' => true, 'imports' => $imports, 'permission_level' => $permission_level];
    } catch (PDOException $e) {
        http_response_code(500);
        $response['message'] = 'Lỗi database: ' . $e->getMessage();
    }
}

// Duyệt phiếu nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'approve') {
    if ($permission_level != 1) {
        http_response_code(403);
        $response['message'] = 'Bạn không có quyền duyệt phiếu.';
    } elseif (empty($_POST['transaction_id'])) {
        $response['message'] = 'Thiếu ID của phiếu nhập.';
    } else {
        $transaction_id = $_POST['transaction_id'];
        
        // Bắt đầu một transaction để đảm bảo cả 2 hành động cùng thành công hoặc thất bại
        $pdo->beginTransaction();
        try {
            // 1. Lấy thông tin phiếu nhập để biết sản phẩm và số lượng
            $stmt_get = $pdo->prepare("SELECT product_id, quantity, status FROM import_transactions WHERE id = ?");
            $stmt_get->execute([$transaction_id]);
            $transaction = $stmt_get->fetch();

            if (!$transaction || $transaction['status'] == 'approved') {
                throw new Exception('Phiếu nhập không hợp lệ hoặc đã được duyệt.');
            }

            // 2. Cập nhật trạng thái phiếu nhập
            $stmt_update_tx = $pdo->prepare("UPDATE import_transactions SET status = 'approved', approved_by_user_id = ? WHERE id = ?");
            $stmt_update_tx->execute([$user_id, $transaction_id]);

            // 3. Cập nhật (cộng) số lượng tồn kho của sản phẩm
            $stmt_update_product = $pdo->prepare("UPDATE products SET quantity_on_hand = quantity_on_hand + ? WHERE id = ?");
            $stmt_update_product->execute([$transaction['quantity'], $transaction['product_id']]);

            // Nếu tất cả thành công, commit transaction
            $pdo->commit();
            $response = ['success' => true, 'message' => 'Duyệt phiếu nhập thành công!'];

        } catch (Exception $e) {
            // Nếu có lỗi, rollback tất cả thay đổi
            $pdo->rollBack();
            http_response_code(500);
            $response['message'] = $e->getMessage();
        }
    }
}

echo json_encode($response);
?>
