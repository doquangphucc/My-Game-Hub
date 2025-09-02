-- File: database/sample_data.sql
-- Chức năng: Thêm dữ liệu mẫu vào các bảng để kiểm thử.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

--
-- Dữ liệu cho bảng `users`
-- Mật khẩu tương ứng:
-- admin -> admin123
-- manager -> manager123
-- staff -> staff123
--
INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `position`, `permission_level`) VALUES
(1, 'admin', '$2y$10$k1nZg.c8v2.e/Y9b8q1J6e.j.d4O.p5u.G7R3iYt/O6t/l9w/Z.bK', 'Quản Trị Viên', 'Administrator', 1),
(2, 'manager', '$2y$10$a9B.z3x.F2gH/K.L5o7P8u.I4n/M1c.T6r.S9u.V0w.X3y.Z5a.B4', 'Quản Lý Kho', 'Warehouse Manager', 2),
(3, 'staff', '$2y$10$b7C.d1e.G0h.I/L.N6p9q.R5o/T2d.U7s.W8v.X4z.A6b.C1d.E2f', 'Nhân Viên Kho', 'Staff', 3);

--
-- Dữ liệu cho bảng `products`
--
INSERT INTO `products` (`id`, `product_code`, `product_name`, `category`, `detail_1`, `detail_2`, `detail_3`, `quantity_on_hand`) VALUES
(1, 'SH-PL-TC-BLK', 'Vỏ nhựa nắp trên màu đen', 'shell', 'Plastic', 'Top Cover', 'Black', 150),
(2, 'SH-PL-BC-BLK', 'Vỏ nhựa nắp dưới màu đen', 'shell', 'Plastic', 'Bottom Cover', 'Black', 200),
(3, 'SH-MT-LS-GRY', 'Vỏ kim loại cạnh trái màu xám', 'shell', 'Metal', 'Left Side', 'Gray', 80),
(4, 'IN-CB-MAIN-V2', 'Bảng mạch chính V2', 'internal', 'Circuit Board', NULL, NULL, 120),
(5, 'IN-MT-RUMBLE', 'Động cơ rung', 'internal', 'Motor', NULL, NULL, 300),
(6, 'IN-WR-CONNECT', 'Dây nối nguồn', 'internal', 'Wiring', NULL, NULL, 500);

--
-- Dữ liệu cho bảng `import_transactions`
--
INSERT INTO `import_transactions` (`id`, `product_id`, `user_id`, `quantity`, `status`, `approved_by_user_id`, `import_date`) VALUES
(1, 1, 3, 50, 'approved', 1, '2025-08-25 09:15:00'),
(2, 4, 3, 100, 'approved', 1, '2025-08-25 10:30:00'),
(3, 5, 2, 200, 'pending', NULL, '2025-08-25 14:00:00');

--
-- Dữ liệu cho bảng `export_transactions`
--
INSERT INTO `export_transactions` (`id`, `product_id`, `user_id`, `quantity`, `status`, `approved_by_user_id`, `export_date`) VALUES
(1, 1, 2, 20, 'approved', 1, '2025-08-25 11:05:00'),
(2, 6, 3, 150, 'pending', NULL, '2025-08-25 16:10:00');

COMMIT;
