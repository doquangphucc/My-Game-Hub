// File: js/reports.js
// Chức năng: Xử lý logic cho trang Báo cáo.

document.addEventListener('DOMContentLoaded', function() {
    const reportsTableBody = document.querySelector('#reports-table tbody');

    function loadReports() {
        fetch('../php/api/reports_api.php?action=get_summary')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderReports(data.reports);
                } else {
                    alert(data.message || 'Không thể tải báo cáo.');
                }
            })
            .catch(error => console.error('Lỗi tải báo cáo:', error));
    }

    function renderReports(reports) {
        reportsTableBody.innerHTML = '';
        if (reports.length === 0) {
            reportsTableBody.innerHTML = '<tr><td colspan="7" style="text-align: center;">Chưa có giao dịch nào được duyệt.</td></tr>';
            return;
        }

        reports.forEach(report => {
            const row = document.createElement('tr');
            const date = new Date(report.date);
            const formattedDate = date.toLocaleString('vi-VN');
            const type_text = report.type === 'Nhập' ? 'import' : 'export';

            row.innerHTML = `
                <td>${report.type}</td>
                <td>${report.id}</td>
                <td>${report.product_name}</td>
                <td>${report.quantity}</td>
                <td>${formattedDate}</td>
                <td>${report.approver_name}</td>
                <td>
                    <a href="report_detail.html?type=${type_text}&id=${report.id}" class="detail-btn" target="_blank">Xem chi tiết</a>
                </td>
            `;
            reportsTableBody.appendChild(row);
        });
    }

    loadReports();
});
