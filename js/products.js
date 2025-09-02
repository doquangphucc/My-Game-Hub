// File: js/products.js
// Chức năng: Xử lý logic cho trang Quản lý Sản phẩm.

document.addEventListener('DOMContentLoaded', function() {
    const productsTableBody = document.querySelector('#products-table tbody');
    const addProductForm = document.getElementById('add-product-form');

    // --- 1. TẢI VÀ HIỂN THỊ DANH SÁCH SẢN PHẨM ---
    function loadProducts() {
        fetch('../php/api/products_api.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderProducts(data.products);
                } else {
                    alert(data.message || 'Không thể tải danh sách sản phẩm.');
                }
            })
            .catch(error => console.error('Lỗi tải sản phẩm:', error));
    }

    function renderProducts(products) {
        productsTableBody.innerHTML = ''; // Xóa dữ liệu cũ
        if (products.length === 0) {
            productsTableBody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Chưa có sản phẩm nào.</td></tr>';
            return;
        }
        products.forEach(product => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${product.id}</td>
                <td>${product.product_code}</td>
                <td>${product.product_name}</td>
                <td>${product.category}</td>
                <td>${product.quantity_on_hand}</td>
                <td>
                    <button class="delete-btn" data-id="${product.id}">Xóa</button>
                </td>
            `;
            productsTableBody.appendChild(row);
        });
    }

    // --- 2. XỬ LÝ THÊM SẢN PHẨM MỚI ---
    addProductForm.addEventListener('submit', function(event) {
        event.preventDefault();

        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('product_code', document.getElementById('product_code').value);
        formData.append('product_name', document.getElementById('product_name').value);
        formData.append('category', document.getElementById('category').value);
        formData.append('quantity_on_hand', document.getElementById('quantity_on_hand').value);
        formData.append('detail_1', document.getElementById('detail_1').value);
        formData.append('detail_2', document.getElementById('detail_2').value);
        formData.append('detail_3', document.getElementById('detail_3').value);

        fetch('../php/api/products_api.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                addProductForm.reset(); // Xóa trắng form
                loadProducts(); // Tải lại danh sách sản phẩm
            }
        })
        .catch(error => console.error('Lỗi thêm sản phẩm:', error));
    });

    // --- 3. XỬ LÝ XÓA SẢN PHẨM ---
    productsTableBody.addEventListener('click', function(event) {
        if (event.target.classList.contains('delete-btn')) {
            const productId = event.target.getAttribute('data-id');
            
            if (confirm(`Bạn có chắc chắn muốn xóa sản phẩm có ID là ${productId} không?`)) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('product_id', productId);

                fetch('../php/api/products_api.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        loadProducts(); // Tải lại danh sách
                    }
                })
                .catch(error => console.error('Lỗi xóa sản phẩm:', error));
            }
        }
    });

    // Tải danh sách sản phẩm ngay khi trang được mở
    loadProducts();
});
