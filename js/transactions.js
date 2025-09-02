// File: js/transactions.js
// Chức năng: Xử lý logic chung cho cả trang Nhập và Xuất hàng.

document.addEventListener('DOMContentLoaded', function() {
    // Xác định xem đây là trang nhập hay xuất dựa trên ID của bảng
    const isImportPage = !!document.getElementById('imports-table');
    const pageType = isImportPage ? 'import' : 'export';
    
    const apiUrl = `../php/api/${pageType}_api.php`;
    const tableBody = document.querySelector(`#${pageType}s-table tbody`);

    // --- 1. TẢI VÀ HIỂN THỊ DANH SÁCH GIAO DỊCH ---
    function loadTransactions() {
        fetch(apiUrl)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const transactions = isImportPage ? data.imports : data.exports;
                    renderTransactions(transactions, data.permission_level);
                } else {
                    alert(data.message || `Không thể tải danh sách phiếu ${pageType}.`);
                }
            })
            .catch(error => console.error(`Lỗi tải phiếu ${pageType}:`, error));
    }

    function renderTransactions(transactions, permissionLevel) {
        tableBody.innerHTML = '';
        if (transactions.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="8" style="text-align: center;">Chưa có phiếu nào.</td></tr>`;
            return;
        }

        transactions.forEach(tx => {
            const row = document.createElement('tr');
            const date = new Date(isImportPage ? tx.import_date : tx.export_date);
            const formattedDate = date.toLocaleString('vi-VN');

            const statusClass = tx.status === 'approved' ? 'status-approved' : 'status-pending';
            const statusText = tx.status === 'approved' ? 'Đã duyệt' : 'Chờ duyệt';
            
            // Nút duyệt chỉ hiển thị cho admin (level 1) và khi phiếu chưa được duyệt
            const approveButton = (permissionLevel == 1 && tx.status === 'pending')
                ? `<button class="approve-btn" data-id="${tx.id}">Duyệt</button>`
                : '';

            row.innerHTML = `
                <td>${tx.id}</td>
                <td>${tx.product_name}</td>
                <td>${tx.quantity}</td>
                <td>${tx.creator_name}</td>
                <td>${formattedDate}</td>
                <td><span class="${statusClass}">${statusText}</span></td>
                <td>${tx.approver_name || '---'}</td>
                <td>${approveButton}</td>
            `;
            tableBody.appendChild(row);
        });
    }

    // --- 2. XỬ LÝ SỰ KIỆN DUYỆT PHIẾU ---
    tableBody.addEventListener('click', function(event) {
        if (event.target.classList.contains('approve-btn')) {
            const transactionId = event.target.getAttribute('data-id');
            
            if (confirm(`Bạn có chắc chắn muốn duyệt phiếu #${transactionId} không?`)) {
                const formData = new FormData();
                formData.append('action', 'approve');
                formData.append('transaction_id', transactionId);

                fetch(apiUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        loadTransactions(); // Tải lại danh sách để cập nhật trạng thái
                    }
                })
                .catch(error => console.error(`Lỗi duyệt phiếu ${pageType}:`, error));
            }
        }
    });

    // Tải danh sách giao dịch ngay khi trang được mở
    loadTransactions();
});
