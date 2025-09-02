<?php
// File: php/api/reports_api.php
// Chức năng: Cung cấp dữ liệu cho trang báo cáo.

session_start();
header('Content-Type: application/json');
require_once '../connect.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Bạn chưa đăng nhập.']);
    exit();
}

$response = ['success' => false, 'message' => 'Invalid Request'];

if (isset($_GET['action'])) {
    $action = $_GET['action'];

    // Lấy danh sách tóm tắt các giao dịch đã duyệt
    if ($action == 'get_summary') {
        try {
            $sql = "
                SELECT 'Nhập' as type, it.id, p.product_name, it.quantity, it.import_date as date, u_approver.full_name as approver_name
                FROM import_transactions it
                JOIN products p ON it.product_id = p.id
                JOIN users u_approver ON it.approved_by_user_id = u_approver.id
                WHERE it.status = 'approved'
                UNION ALL
                SELECT 'Xuất' as type, et.id, p.product_name, et.quantity, et.export_date as date, u_approver.full_name as approver_name
                FROM export_transactions et
                JOIN products p ON et.product_id = p.id
                JOIN users u_approver ON et.approved_by_user_id = u_approver.id
                WHERE et.status = 'approved'
                ORDER BY date DESC
            ";
            $stmt = $pdo->query($sql);
            $reports = $stmt->fetchAll();
            $response = ['success' => true, 'reports' => $reports];
        } catch (PDOException $e) {
            http_response_code(500);
            $response['message'] = 'Lỗi database: ' . $e->getMessage();
        }
    }

    // Lấy thông tin chi tiết của một giao dịch
    if ($action == 'get_details' && isset($_GET['id']) && isset($_GET['type'])) {
        $id = $_GET['id'];
        $type = $_GET['type'];
        $table = ($type == 'import') ? 'import_transactions' : 'export_transactions';
        $date_field = ($type == 'import') ? 'import_date' : 'export_date';

        try {
            $sql = "
                SELECT t.id, p.product_code, p.product_name, t.quantity, u_creator.full_name as creator_name, u_creator.position as creator_position, t.$date_field as date, u_approver.full_name as approver_name
                FROM $table t
                JOIN products p ON t.product_id = p.id
                JOIN users u_creator ON t.user_id = u_creator.id
                JOIN users u_approver ON t.approved_by_user_id = u_approver.id
                WHERE t.id = ? AND t.status = 'approved'
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            $details = $stmt->fetch();

            if ($details) {
                $response = ['success' => true, 'details' => $details];
            } else {
                $response['message'] = 'Không tìm thấy thông tin chi tiết hoặc giao dịch chưa được duyệt.';
            }
        } catch (PDOException $e) {
            http_response_code(500);
            $response['message'] = 'Lỗi database: ' . $e->getMessage();
        }
    }
}

echo json_encode($response);
?>
