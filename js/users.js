// File: js/users.js
// Chức năng: Xử lý logic cho trang Quản lý Người dùng.

document.addEventListener('DOMContentLoaded', function() {
    const usersTableBody = document.querySelector('#users-table tbody');
    const modal = document.getElementById('user-modal');
    const modalTitle = document.getElementById('modal-title');
    const userForm = document.getElementById('user-form');
    const addUserBtn = document.getElementById('add-user-btn');
    const closeBtn = document.querySelector('.close-btn');

    // --- MỞ/ĐÓNG MODAL ---
    function openModal() { modal.style.display = 'block'; }
    function closeModal() { modal.style.display = 'none'; userForm.reset(); document.getElementById('user_id').value = ''; }
    addUserBtn.onclick = function() {
        modalTitle.textContent = 'Thêm người dùng mới';
        openModal();
    };
    closeBtn.onclick = closeModal;
    window.onclick = function(event) { if (event.target == modal) { closeModal(); } };

    // --- TẢI VÀ HIỂN THỊ DANH SÁCH ---
    function loadUsers() {
        fetch('../php/api/users_api.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderUsers(data.users);
                } else {
                    alert(data.message);
                    // Nếu lỗi do không có quyền, chuyển về dashboard
                    if (response.status === 403) window.location.href = 'dashboard.html';
                }
            });
    }

    function renderUsers(users) {
        usersTableBody.innerHTML = '';
        users.forEach(user => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${user.id}</td>
                <td>${user.username}</td>
                <td>${user.full_name}</td>
                <td>${user.position || '---'}</td>
                <td>${user.permission_level}</td>
                <td>
                    <button class="edit-btn" data-id="${user.id}">Sửa</button>
                    <button class="delete-btn" data-id="${user.id}">Xóa</button>
                </td>
            `;
            usersTableBody.appendChild(row);
        });
    }

    // --- XỬ LÝ SỰ KIỆN TRÊN BẢNG (SỬA/XÓA) ---
    usersTableBody.addEventListener('click', function(event) {
        const target = event.target;
        const id = target.getAttribute('data-id');

        // Sửa người dùng
        if (target.classList.contains('edit-btn')) {
            fetch(`../php/api/users_api.php?action=get_single&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const user = data.user;
                        document.getElementById('user_id').value = user.id;
                        document.getElementById('username').value = user.username;
                        document.getElementById('full_name').value = user.full_name;
                        document.getElementById('position').value = user.position;
                        document.getElementById('permission_level').value = user.permission_level;
                        modalTitle.textContent = 'Sửa thông tin người dùng';
                        openModal();
                    } else {
                        alert(data.message);
                    }
                });
        }

        // Xóa người dùng
        if (target.classList.contains('delete-btn')) {
            if (confirm(`Bạn có chắc muốn xóa người dùng có ID ${id}?`)) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);
                fetch('../php/api/users_api.php', { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        alert(data.message);
                        if (data.success) loadUsers();
                    });
            }
        }
    });

    // --- XỬ LÝ SUBMIT FORM (THÊM/SỬA) ---
    userForm.addEventListener('submit', function(event) {
        event.preventDefault();
        const id = document.getElementById('user_id').value;
        const action = id ? 'update' : 'add';
        
        const formData = new FormData(userForm);
        formData.append('action', action);

        fetch('../php/api/users_api.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    closeModal();
                    loadUsers();
                }
            });
    });

    loadUsers();
});
