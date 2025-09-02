// File: js/main.js
// Chức năng: Xử lý logic chung cho tất cả các trang quản trị.

document.addEventListener('DOMContentLoaded', function() {
    const userInfoSpan = document.getElementById('user-info-fullname');
    const logoutButton = document.getElementById('logout-button');
    const navUsers = document.getElementById('nav-users');

    fetch('../php/api/auth_api.php?action=check_session')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.user) {
                userInfoSpan.textContent = data.user.full_name;
                if (data.user.permission_level == 1) {
                    navUsers.style.display = 'block';
                }
            } else {
                alert('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
                // ĐÃ THAY ĐỔI ĐƯỜNG DẪN CHUYỂN HƯỚNG
                window.location.href = '../index.html';
            }
        })
        .catch(error => {
            console.error('Lỗi kiểm tra session:', error);
            alert('Không thể kết nối đến máy chủ. Vui lòng thử lại.');
            // ĐÃ THAY ĐỔI ĐƯỜNG DẪN CHUYỂN HƯỚNG
            window.location.href = '../index.html';
        });

    if (logoutButton) {
        logoutButton.addEventListener('click', function() {
            fetch('../php/api/auth_api.php?action=logout')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // ĐÃ THAY ĐỔI ĐƯỜNG DẪN CHUYỂN HƯỚNG
                        window.location.href = '../index.html';
                    } else {
                        alert('Đăng xuất thất bại. Vui lòng thử lại.');
                    }
                })
                .catch(error => {
                    console.error('Lỗi đăng xuất:', error);
                    alert('Lỗi kết nối khi đăng xuất.');
                });
        });
    }

    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.sidebar-nav a');
    navLinks.forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
        }
    });
});
