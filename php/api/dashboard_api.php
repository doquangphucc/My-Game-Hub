<?php
// File: php/api/dashboard_api.php
// Chức năng: Cung cấp dữ liệu thống kê cho trang Dashboard.

// --- BẬT CHẾ ĐỘ BÁO LỖI ĐỂ DEBUG ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ------------------------------------

session_start();
header('Content-Type: application/json');
require_once '../connect.php';

// Kiểm tra xem user đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Bạn chưa đăng nhập.']);
    exit();
}

$response = ['success' => false];
$today = date('Y-m-d');

try {
    // 1. Lấy số lượng hàng nhập hôm nay
    $stmt_import = $pdo->prepare("SELECT COUNT(*) as count FROM import_transactions WHERE DATE(import_date) = ?");
    $stmt_import->execute([$today]);
    $imports_today = $stmt_import->fetchColumn();

    // 2. Lấy số lượng hàng xuất hôm nay
    $stmt_export = $pdo->prepare("SELECT COUNT(*) as count FROM export_transactions WHERE DATE(export_date) = ?");
    $stmt_export->execute([$today]);
    $exports_today = $stmt_export->fetchColumn();

    // 3. Lấy tổng số loại sản phẩm
    $stmt_products = $pdo->prepare("SELECT COUNT(*) as count FROM products");
    $stmt_products->execute();
    $total_products = $stmt_products->fetchColumn();

    // 4. Lấy danh sách giao dịch hôm nay (cả nhập và xuất) - VIẾT LẠI ĐỂ TƯƠNG THÍCH
    $query_imports = "
        SELECT 'Nhập' as type, p.product_name, it.quantity, it.import_date as transaction_date, u.full_name as user_name, it.status
        FROM import_transactions it
        JOIN products p ON it.product_id = p.id
        JOIN users u ON it.user_id = u.id
        WHERE DATE(it.import_date) = ?
    ";
    $stmt_i = $pdo->prepare($query_imports);
    $stmt_i->execute([$today]);
    $import_list = $stmt_i->fetchAll();

    $query_exports = "
        SELECT 'Xuất' as type, p.product_name, et.quantity, et.export_date as transaction_date, u.full_name as user_name, et.status
        FROM export_transactions et
        JOIN products p ON et.product_id = p.id
        JOIN users u ON et.user_id = u.id
        WHERE DATE(et.export_date) = ?
    ";
    $stmt_e = $pdo->prepare($query_exports);
    $stmt_e->execute([$today]);
    $export_list = $stmt_e->fetchAll();

    // Gộp 2 mảng kết quả lại
    $transactions = array_merge($import_list, $export_list);

    // Sắp xếp mảng đã gộp theo thời gian
    usort($transactions, function($a, $b) {
        return strtotime($b['transaction_date']) - strtotime($a['transaction_date']);
    });


    $response['success'] = true;
    $response['stats'] = [
        'imports_today' => $imports_today,
        'exports_today' => $exports_today,
        'total_products' => $total_products
    ];
    $response['transactions'] = $transactions;

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Lỗi truy vấn database: ' . $e->getMessage();
}

echo json_encode($response);
?>
