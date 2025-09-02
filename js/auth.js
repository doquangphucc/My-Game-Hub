// File: js/auth.js
// Chức năng: Xử lý sự kiện form đăng nhập và giao tiếp với auth_api.php

document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('login-form');
    const errorMessage = document.getElementById('error-message');
    const loginButton = document.getElementById('login-button');

    loginForm.addEventListener('submit', function(event) {
        event.preventDefault();

        const formData = new FormData(loginForm);
        formData.append('action', 'login');

        loginButton.disabled = true;
        loginButton.textContent = 'Đang xử lý...';
        errorMessage.textContent = '';

        // ĐÃ THAY ĐỔI ĐƯỜNG DẪN API (xóa ../)
        fetch('php/api/auth_api.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // ĐÃ THAY ĐỔI ĐƯỜNG DẪN CHUYỂN HƯỚNG
                window.location.href = 'html/dashboard.html';
            } else {
                errorMessage.textContent = data.message || 'Đã xảy ra lỗi không xác định.';
            }
        })
        .catch(error => {
            console.error('Lỗi Fetch:', error);
            errorMessage.textContent = 'Không thể kết nối đến máy chủ. Vui lòng thử lại.';
        })
        .finally(() => {
            loginButton.disabled = false;
            loginButton.textContent = 'Đăng nhập';
        });
    });

    // ĐÃ THAY ĐỔI ĐƯỜNG DẪN API (xóa ../)
    fetch('php/api/auth_api.php?action=check_session')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // ĐÃ THAY ĐỔI ĐƯỜNG DẪN CHUYỂN HƯỚNG
                window.location.href = 'html/dashboard.html';
            }
        })
        .catch(error => console.error('Lỗi kiểm tra session:', error));
});
