// File: js/dashboard.js
// Chức năng: Lấy và hiển thị dữ liệu, xử lý nhập/xuất nhanh cho trang Dashboard.

document.addEventListener('DOMContentLoaded', function() {
    // Các element cũ
    const importsTodayEl = document.getElementById('imports-today');
    const exportsTodayEl = document.getElementById('exports-today');
    const totalProductsEl = document.getElementById('total-products');
    const transactionsTableBody = document.querySelector('#transactions-table tbody');

    // (MỚI) Các element cho chức năng nhập/xuất nhanh
    const modal = document.getElementById('transaction-modal');
    const modalTitle = document.getElementById('modal-title');
    const transactionForm = document.getElementById('transaction-form');
    const quickImportBtn = document.getElementById('quick-import-btn');
    const quickExportBtn = document.getElementById('quick-export-btn');
    const closeBtn = document.querySelector('.close-btn');
    const productList = document.getElementById('product-list');
    const productCodeInput = document.getElementById('product_code');
    const productInfo = document.getElementById('product-info');
    const quantityInput = document.getElementById('quantity');
    
    let productsData = []; // Biến để lưu danh sách sản phẩm
    let currentAction = ''; // 'add_import' hoặc 'add_export'

    // --- 1. TẢI DỮ LIỆU BAN ĐẦU CHO DASHBOARD ---
    function loadDashboardData() {
        fetch('../php/api/dashboard_api.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    importsTodayEl.textContent = data.stats.imports_today;
                    exportsTodayEl.textContent = data.stats.exports_today;
                    totalProductsEl.textContent = data.stats.total_products;
                    renderTransactions(data.transactions);
                } else {
                    alert(data.message || 'Không thể tải dữ liệu dashboard.');
                }
            })
            .catch(error => console.error('Lỗi khi tải dữ liệu dashboard:', error));
    }

    function renderTransactions(transactions) {
        transactionsTableBody.innerHTML = '';
        if (transactions.length === 0) {
            transactionsTableBody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Không có giao dịch nào trong ngày hôm nay.</td></tr>';
            return;
        }
        transactions.forEach(tx => {
            const row = document.createElement('tr');
            const statusClass = tx.status === 'approved' ? 'status-approved' : 'status-pending';
            const statusText = tx.status === 'approved' ? 'Đã duyệt' : 'Chờ duyệt';
            row.innerHTML = `
                <td>${tx.type}</td>
                <td>${tx.product_name}</td>
                <td>${tx.quantity}</td>
                <td>${tx.user_name}</td>
                <td>${new Date(tx.transaction_date).toLocaleTimeString('vi-VN')}</td>
                <td><span class="${statusClass}">${statusText}</span></td>
            `;
            transactionsTableBody.appendChild(row);
        });
    }

    // --- 2. XỬ LÝ CHỨC NĂNG NHẬP/XUẤT NHANH ---
    // Tải danh sách sản phẩm một lần
    function loadProductsList() {
        fetch('../php/api/transactions_api.php?action=get_products_list')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    productsData = data.products;
                    productList.innerHTML = '';
                    productsData.forEach(p => {
                        const option = document.createElement('option');
                        option.value = p.product_code;
                        option.textContent = p.product_name;
                        productList.appendChild(option);
                    });
                }
            });
    }

    // Mở modal
    function openModal(type) {
        currentAction = type === 'import' ? 'add_import' : 'add_export';
        modalTitle.textContent = type === 'import' ? 'Tạo Phiếu Nhập Kho' : 'Tạo Phiếu Xuất Kho';
        transactionForm.reset();
        productInfo.textContent = '';
        modal.style.display = 'block';
    }

    // Đóng modal
    function closeModal() {
        modal.style.display = 'none';
    }

    // Gán sự kiện cho các nút
    quickImportBtn.onclick = () => openModal('import');
    quickExportBtn.onclick = () => openModal('export');
    closeBtn.onclick = closeModal;
    window.onclick = (event) => { if (event.target == modal) closeModal(); };

    // Hiển thị thông tin sản phẩm khi người dùng chọn
    productCodeInput.addEventListener('input', () => {
        const selectedProduct = productsData.find(p => p.product_code === productCodeInput.value);
        if (selectedProduct) {
            productInfo.textContent = `Tên: ${selectedProduct.product_name} | Tồn kho: ${selectedProduct.quantity_on_hand}`;
        } else {
            productInfo.textContent = '';
        }
    });

    // Xử lý submit form
    transactionForm.addEventListener('submit', function(event) {
        event.preventDefault();
        const selectedProduct = productsData.find(p => p.product_code === productCodeInput.value);
        
        if (!selectedProduct) {
            alert('Mã sản phẩm không hợp lệ. Vui lòng chọn từ danh sách gợi ý.');
            return;
        }

        const quantity = parseInt(quantityInput.value, 10);

        // Kiểm tra tồn kho phía client cho phiếu xuất
        if (currentAction === 'add_export' && quantity > selectedProduct.quantity_on_hand) {
            alert(`Số lượng xuất (${quantity}) vượt quá tồn kho (${selectedProduct.quantity_on_hand}).`);
            return;
        }

        const formData = new FormData();
        formData.append('action', currentAction);
        formData.append('product_id', selectedProduct.id);
        formData.append('quantity', quantity);

        fetch('../php/api/transactions_api.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                closeModal();
                loadDashboardData(); // Tải lại dữ liệu dashboard để cập nhật bảng
            }
        })
        .catch(error => console.error('Lỗi tạo phiếu:', error));
    });

    // --- 3. KHỞI CHẠY ---
    loadDashboardData();
    loadProductsList();
});
