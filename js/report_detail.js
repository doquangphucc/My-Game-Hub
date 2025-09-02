// File: js/report_detail.js
// Chức năng: Lấy và hiển thị dữ liệu chi tiết cho một báo cáo.

document.addEventListener('DOMContentLoaded', function() {
    // Lấy các tham số 'type' và 'id' từ URL
    const urlParams = new URLSearchParams(window.location.search);
    const type = urlParams.get('type'); // 'import' or 'export'
    const id = urlParams.get('id');

    if (!type || !id) {
        document.body.innerHTML = '<h1>Lỗi: Thiếu thông tin phiếu giao dịch.</h1>';
        return;
    }

    // Điền ngày tạo báo cáo
    document.getElementById('report-creation-date').textContent = new Date().toLocaleString('vi-VN');

    // Gọi API để lấy dữ liệu chi tiết
    fetch(`../php/api/reports_api.php?action=get_details&type=${type}&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.details) {
                populateDetails(data.details, type);
            } else {
                document.body.innerHTML = `<h1>Lỗi: ${data.message || 'Không tìm thấy chi tiết giao dịch.'}</h1>`;
            }
        })
        .catch(error => {
            console.error('Lỗi tải chi tiết báo cáo:', error);
            document.body.innerHTML = '<h1>Lỗi kết nối đến máy chủ.</h1>';
        });

    // Hàm để điền dữ liệu vào các thẻ span
    function populateDetails(details, type) {
        const typeText = type === 'import' ? 'Phiếu Nhập Kho' : 'Phiếu Xuất Kho';
        document.getElementById('report-title').textContent = `CHI TIẾT ${typeText.toUpperCase()}`;
        
        document.getElementById('detail-type').textContent = typeText;
        document.getElementById('detail-id').textContent = details.id;
        document.getElementById('detail-date').textContent = new Date(details.date).toLocaleString('vi-VN');
        
        document.getElementById('detail-product-code').textContent = details.product_code;
        document.getElementById('detail-product-name').textContent = details.product_name;
        document.getElementById('detail-quantity').textContent = details.quantity;
        
        document.getElementById('detail-creator-name').textContent = details.creator_name;
        document.getElementById('detail-creator-position').textContent = details.creator_position;
        document.getElementById('detail-approver-name').textContent = details.approver_name;
    }
});
