-- ==============================================================================
-- CƠ SỞ DỮ LIỆU HOÀN CHỈNH: HỆ THỐNG QUẢN LÝ KHO NHÀ MÁY (COCA-COLA WMS)
-- Đáp ứng đầy đủ FR-01 -> FR-20 và NFR-01 -> NFR-12 theo Báo cáo Six Star
-- Tương thích MySQL / MariaDB (XAMPP)
-- ==============================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `quanlykhohang_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `quanlykhohang_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `request_status_history`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `in_app_notifications`;
DROP TABLE IF EXISTS `inventory_adjustments`;
DROP TABLE IF EXISTS `audit_reports`;
DROP TABLE IF EXISTS `inventory_audit_items`;
DROP TABLE IF EXISTS `inventory_audits`;
DROP TABLE IF EXISTS `audit_batches`;
DROP TABLE IF EXISTS `defective_return_dispositions`;
DROP TABLE IF EXISTS `defective_returns`;
DROP TABLE IF EXISTS `stock_transfer_items`;
DROP TABLE IF EXISTS `stock_transfers`;
DROP TABLE IF EXISTS `stock_issue_items`;
DROP TABLE IF EXISTS `stock_issues`;
DROP TABLE IF EXISTS `stock_receipt_items`;
DROP TABLE IF EXISTS `stock_receipts`;
DROP TABLE IF EXISTS `finished_goods_inbound_requests`;
DROP TABLE IF EXISTS `raw_material_inbound_requests`;
DROP TABLE IF EXISTS `raw_material_qc_lot_details`;
DROP TABLE IF EXISTS `qc_request_inspections`;
DROP TABLE IF EXISTS `qc_criterion_results`;
DROP TABLE IF EXISTS `qc_criteria`;
DROP TABLE IF EXISTS `qc_requests`;
DROP TABLE IF EXISTS `qc_inspections`;
DROP TABLE IF EXISTS `sales_order_inventory_reservations`;
DROP TABLE IF EXISTS `sales_order_items`;
DROP TABLE IF EXISTS `sales_orders`;
DROP TABLE IF EXISTS `material_request_items`;
DROP TABLE IF EXISTS `material_requests`;
DROP TABLE IF EXISTS `production_plan_shortages`;
DROP TABLE IF EXISTS `production_plans`;
DROP TABLE IF EXISTS `production_bom`;
DROP TABLE IF EXISTS `po_items`;
DROP TABLE IF EXISTS `purchase_orders`;
DROP TABLE IF EXISTS `inventory`;
DROP TABLE IF EXISTS `stock_movements`;
DROP TABLE IF EXISTS `product_lots`;
DROP TABLE IF EXISTS `warehouse_locations`;
DROP TABLE IF EXISTS `warehouse_zones`;
DROP TABLE IF EXISTS `warehouses`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `department_permissions`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `workshops`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------------------------
-- 1. PHÂN QUYỀN, XƯỞNG SẢN XUẤT & TÀI KHOẢN (FR-01, FR-20, NFR-06)
-- ------------------------------------------------------------------------------
CREATE TABLE `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `code`, `name`, `description`) VALUES
(1, 'admin', 'Quản trị hệ thống', 'Toàn quyền cấu hình, quản lý tài khoản và phân quyền'),
(2, 'director', 'Ban Giám đốc', 'Xem Dashboard, báo cáo KPI, phê duyệt biên bản kiểm kê cân bằng kho'),
(3, 'manager', 'Quản lý kho', 'Phê duyệt yêu cầu nhập/xuất/chuyển kho, chỉ định kho, xác minh kiểm kê'),
(4, 'staff', 'Nhân viên kho', 'Thực thi nhập/xuất kho, xếp kệ, quét mã vạch, kiểm đếm thực tế'),
(5, 'qc', 'QA/QC Chất lượng', 'Kiểm tra chất lượng nguyên liệu nhập, thành phẩm xưởng, hàng lỗi/trả về'),
(6, 'procurement', 'Bộ phận Mua hàng', 'Quản lý Nhà cung cấp, tạo Đơn mua hàng (PO) và yêu cầu nhập nguyên liệu'),
(7, 'workshop', 'Xưởng sản xuất', 'Lập yêu cầu nhận nguyên liệu và yêu cầu nhập thành phẩm'),
(8, 'planning', 'Lập kế hoạch', 'Theo dõi tồn kho, lập kế hoạch sản xuất'),
(9, 'sales', 'Bộ phận Bán hàng', 'Quản lý khách hàng, tạo đơn hàng bán thành phẩm');

CREATE TABLE `workshops` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `workshop_code` VARCHAR(20) NOT NULL UNIQUE,
    `workshop_name` VARCHAR(100) NOT NULL,
    `location` VARCHAR(255) NULL,
    `contact_phone` VARCHAR(20) NULL,
    `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `workshops` (`id`, `workshop_code`, `workshop_name`, `location`, `contact_phone`, `status`) VALUES
(1, 'PX01', 'Phân xưởng 1', 'Khu sản xuất trung tâm - Tầng 1', '0283888101', 'ACTIVE'),
(2, 'PX02', 'Phân xưởng 2', 'Khu dây chuyền PET - Line A', '0283888102', 'ACTIVE'),
(3, 'PX03', 'Phân xưởng 3', 'Khu dây chuyền Lon - Line B', '0283888103', 'ACTIVE'),
(4, 'PX04', 'Phân xưởng 4', 'Khu đóng gói tự động', '0283888104', 'ACTIVE'),
(5, 'PX05', 'Phân xưởng 5', 'Khu xử lý kỹ thuật xưởng', '0283888105', 'ACTIVE');

CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT NOT NULL,
    `employee_code` VARCHAR(20) NULL UNIQUE,
    `account_code` VARCHAR(20) NULL UNIQUE,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `fullname` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NULL,
    `phone` VARCHAR(20) NULL,
    `workshop_id` INT NULL,
    `warehouse_id` INT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `last_login` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`workshop_id`) REFERENCES `workshops`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mật khẩu mặc định cho toàn bộ tài khoản demo: 123456
INSERT INTO `users` (`id`, `role_id`, `employee_code`, `account_code`, `username`, `password`, `fullname`, `email`, `phone`, `workshop_id`, `is_active`) VALUES
(1, 1, 'NV26010001', 'TK260001', 'admin', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Vũ Quản Trị Hệ Thống', 'admin@factory.com', '0901000001', NULL, 1),
(2, 2, 'NV26020002', 'TK260002', 'giamdoc', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Trần Tổng Giám Đốc', 'director@factory.com', '0901000002', NULL, 1),
(3, 3, 'NV26030003', 'TK260003', 'quanlykho', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Lê Quản Lý Kho', 'warehouse.manager@factory.com', '0901000003', NULL, 1),
(4, 4, 'NV26040004', 'TK260004', 'thukho', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nguyễn Nhân Viên Thủ Kho', 'thukho@factory.com', '0901000004', NULL, 1),
(5, 5, 'NV26050005', 'TK260005', 'qaqc', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Phạm Kiểm Định QA/QC', 'qc@factory.com', '0901000005', NULL, 1),
(6, 6, 'NV26060006', 'TK260006', 'muahang', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Hoàng Nhân Viên Mua Hàng', 'procurement@factory.com', '0901000006', NULL, 1),
(7, 7, 'NV26070007', 'TK260007', 'xuong1', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Đặng Quản Đốc Xưởng 1', 'workshop@factory.com', '0901000007', 1, 1),
(8, 8, 'NV26080008', 'TK260008', 'kehoach', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Bùi Kỹ Sư Kế Hoạch', 'planning@factory.com', '0901000008', NULL, 1),
(9, 9, 'NV26090009', 'TK260009', 'banhang', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Đỗ Chuyên Viên Bán Hàng', 'sales@factory.com', '0901000009', NULL, 1);

CREATE TABLE `department_permissions` (
    `role_code` VARCHAR(50) NOT NULL,
    `permission_code` VARCHAR(80) NOT NULL,
    `description` VARCHAR(255) NULL,
    PRIMARY KEY (`role_code`, `permission_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `department_permissions` (`role_code`, `permission_code`, `description`) VALUES
('planning', 'production_bom.view', 'Xem định mức BOM và tồn kho'),
('planning', 'production_plan.create', 'Tạo kế hoạch sản xuất'),
('planning', 'production_plan.view', 'Xem kế hoạch và lịch sử chuyển Xưởng'),
('workshop', 'material_request.create', 'Lập và gửi phiếu yêu cầu nguyên liệu'),
('workshop', 'material_request.view', 'Xem trạng thái phiếu yêu cầu'),
('workshop', 'production_bom.view', 'Xem BOM để tính nguyên liệu'),
('workshop', 'production_plan.view_assigned', 'Xem kế hoạch sản xuất để tiếp nhận');

-- ------------------------------------------------------------------------------
-- 2. HỆ THỐNG KHO & VỊ TRÍ LƯU TRỮ (FR-02, FR-04)
-- ------------------------------------------------------------------------------
CREATE TABLE `warehouses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `type` ENUM('RAW_MATERIAL', 'FINISHED_GOODS', 'DEFECTIVE_RETURN') NOT NULL,
    `capacity_m3` DECIMAL(12,2) DEFAULT 1000.00,
    `manager_id` INT NULL,
    `location_description` VARCHAR(255) NULL,
    `status` ENUM('ACTIVE', 'MAINTENANCE', 'INACTIVE') DEFAULT 'ACTIVE',
    `is_audit_locked` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`manager_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `warehouses` (`id`, `code`, `name`, `type`, `capacity_m3`, `manager_id`, `location_description`, `status`) VALUES
(1, 'KNL-01', 'Kho nguyên liệu 01', 'RAW_MATERIAL', 2500.00, 3, 'Khu A - kho nguyên liệu 01', 'ACTIVE'),
(2, 'KNL-02', 'Kho nguyên liệu 02', 'RAW_MATERIAL', 1800.00, 3, 'Khu A - kho nguyên liệu 02', 'ACTIVE'),
(3, 'KNL-03', 'Kho nguyên liệu 03', 'RAW_MATERIAL', 800.00, 3, 'Khu vực kho nguyên liệu 03', 'ACTIVE'),
(4, 'KNL-04', 'Kho nguyên liệu 04', 'RAW_MATERIAL', 3000.00, 3, 'Khu B - kho nguyên liệu 04', 'ACTIVE'),
(5, 'KNL-05', 'Kho nguyên liệu 05', 'RAW_MATERIAL', 2000.00, 3, 'Khu B - kho nguyên liệu 05', 'ACTIVE'),
(6, 'KTP-01', 'Kho thành phẩm 01', 'FINISHED_GOODS', 3500.00, 3, 'Khu vực kho thành phẩm 01', 'ACTIVE'),
(7, 'KTP-02', 'Kho thành phẩm 02', 'FINISHED_GOODS', 4000.00, 3, 'Khu vực kho thành phẩm 02', 'ACTIVE'),
(8, 'KTP-03', 'Kho thành phẩm 03', 'FINISHED_GOODS', 3000.00, 3, 'Khu vực kho thành phẩm 03', 'ACTIVE'),
(9, 'KTP-04', 'Kho thành phẩm 04', 'FINISHED_GOODS', 900.00, 3, 'Khu vực kho thành phẩm 04', 'ACTIVE'),
(10, 'KTP-05', 'Kho thành phẩm 05', 'FINISHED_GOODS', 2800.00, 3, 'Khu vực kho thành phẩm 05', 'ACTIVE'),
(11, 'KHL-01', 'Kho cách ly hàng lỗi & hàng trả về', 'DEFECTIVE_RETURN', 1500.00, 3, 'Khu cách ly chờ QA/QC xử lý', 'ACTIVE');

ALTER TABLE `users`
    ADD CONSTRAINT `fk_users_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE SET NULL;

-- Bổ sung tài khoản Quản đốc phân xưởng (PX02-PX05) và Nhân viên thủ kho theo từng kho (mật khẩu: 123456)
INSERT INTO `users` (`role_id`, `employee_code`, `account_code`, `username`, `password`, `fullname`, `email`, `phone`, `workshop_id`, `warehouse_id`, `is_active`) VALUES
(7, 'NV26070011', 'TK260011', 'xuong2', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Quản đốc phân xưởng 2', NULL, NULL, 2, NULL, 1),
(7, 'NV26070012', 'TK260012', 'xuong3', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Quản đốc phân xưởng 3', NULL, NULL, 3, NULL, 1),
(7, 'NV26070013', 'TK260013', 'xuong4', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Quản đốc phân xưởng 4', NULL, NULL, 4, NULL, 1),
(7, 'NV26070014', 'TK260014', 'xuong5', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Quản đốc phân xưởng 5', NULL, NULL, 5, NULL, 1),
(4, 'NV26040018', 'TK260018', 'knl01', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho nguyên liệu 01', NULL, NULL, NULL, 1, 1),
(4, 'NV26040019', 'TK260019', 'knl02', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho nguyên liệu 02', NULL, NULL, NULL, 2, 1),
(4, 'NV26040020', 'TK260020', 'knl03', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho nguyên liệu 03', NULL, NULL, NULL, 3, 1),
(4, 'NV26040021', 'TK260021', 'knl04', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho nguyên liệu 04', NULL, NULL, NULL, 4, 1),
(4, 'NV26040022', 'TK260022', 'knl05', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho nguyên liệu 05', NULL, NULL, NULL, 5, 1),
(4, 'NV26040023', 'TK260023', 'ktp01', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho thành phẩm 01', NULL, NULL, NULL, 6, 1),
(4, 'NV26040024', 'TK260024', 'ktp02', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho thành phẩm 02', NULL, NULL, NULL, 7, 1),
(4, 'NV26040025', 'TK260025', 'ktp03', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho thành phẩm 03', NULL, NULL, NULL, 8, 1),
(4, 'NV26040026', 'TK260026', 'ktp04', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho thành phẩm 04', NULL, NULL, NULL, 9, 1),
(4, 'NV26040027', 'TK260027', 'ktp05', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho thành phẩm 05', NULL, NULL, NULL, 10, 1),
(4, 'NV26040028', 'TK260028', 'khl01', '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi', 'Nhân viên Kho cách ly hàng lỗi & hàng trả về', NULL, NULL, NULL, 11, 1);

CREATE TABLE `warehouse_zones` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `warehouse_id` INT NOT NULL,
    `zone_code` VARCHAR(50) NOT NULL,
    `zone_name` VARCHAR(100) NOT NULL,
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `warehouse_zones` (`id`, `warehouse_id`, `zone_code`, `zone_name`) VALUES
(1, 1, 'ZONE-A1', 'Đường tinh luyện và nguyên liệu khô'),
(2, 1, 'ZONE-A2', 'Siro nền và nguyên liệu chờ kiểm tra'),
(3, 2, 'ZONE-A3', 'Nước cốt và hương liệu'),
(4, 3, 'ZONE-A4', 'CO₂ thực phẩm và phụ gia'),
(5, 4, 'ZONE-B1', 'Chai PET và nắp chai'),
(6, 5, 'ZONE-B2', 'Nhãn chai, màng co & thùng carton'),
(7, 6, 'ZONE-TP1', 'Khu lưu trữ thành phẩm 01'),
(8, 7, 'ZONE-TP2', 'Khu lưu trữ thành phẩm 02'),
(9, 8, 'ZONE-TP3', 'Khu lưu trữ thành phẩm 03'),
(10, 9, 'ZONE-TP4', 'Khu lưu trữ thành phẩm 04'),
(11, 10, 'ZONE-TP5', 'Khu lưu trữ thành phẩm 05'),
(12, 11, 'ZONE-ERR', 'Khu chờ QA/QC thẩm định hàng lỗi & trả về');

CREATE TABLE `warehouse_locations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `warehouse_id` INT NOT NULL,
    `zone_id` INT NULL,
    `location_code` VARCHAR(50) NOT NULL UNIQUE,
    `aisle` VARCHAR(20) NOT NULL,
    `rack` VARCHAR(20) NOT NULL,
    `shelf` VARCHAR(20) NOT NULL,
    `bin` VARCHAR(20) NOT NULL,
    `max_weight_kg` DECIMAL(10,2) DEFAULT 1000.00,
    `is_occupied` TINYINT(1) DEFAULT 0,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`zone_id`) REFERENCES `warehouse_zones`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `warehouse_locations` (`id`, `warehouse_id`, `zone_id`, `location_code`, `aisle`, `rack`, `shelf`, `bin`, `max_weight_kg`, `is_occupied`, `status`) VALUES
(1, 1, 1, 'KNL01-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 2000.00, 1, 1),
(2, 1, 1, 'KNL01-A-R01-S01-B02', 'A', 'R01', 'S01', 'B02', 2000.00, 1, 1),
(3, 1, 2, 'KNL01-A-R01-S02-B01', 'A', 'R01', 'S02', 'B01', 2000.00, 0, 1),
(4, 2, 3, 'KNL02-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 1500.00, 1, 1),
(5, 2, 3, 'KNL02-A-R01-S01-B02', 'A', 'R01', 'S01', 'B02', 1500.00, 0, 1),
(6, 3, 4, 'KNL03-A-R01-S01-B03', 'A', 'R01', 'S01', 'B03', 1500.00, 1, 1),
(7, 4, 5, 'KNL04-B-R01-S01-B01', 'B', 'R01', 'S01', 'B01', 2500.00, 1, 1),
(8, 4, 5, 'KNL04-B-R01-S01-B02', 'B', 'R01', 'S01', 'B02', 2500.00, 0, 1),
(9, 5, 6, 'KNL05-B-R01-S01-B01', 'B', 'R01', 'S01', 'B01', 2000.00, 1, 1),
(10, 6, 7, 'KTP01-B-R05-S01-B01', 'B', 'R05', 'S01', 'B01', 3000.00, 1, 1),
(11, 6, 7, 'KTP01-B-R05-S01-B02', 'B', 'R05', 'S01', 'B02', 3000.00, 0, 1),
(12, 7, 8, 'KTP02-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 3000.00, 0, 1),
(13, 8, 9, 'KTP03-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 3000.00, 0, 1),
(14, 9, 10, 'KTP04-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 1500.00, 0, 1),
(15, 10, 11, 'KTP05-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 3000.00, 0, 1),
(16, 11, 12, 'KHL01-ERR-R01-S01-B01', 'ERR', 'R01', 'S01', 'B01', 1500.00, 0, 1);

-- ------------------------------------------------------------------------------
-- 3. DANH MỤC, HÀNG HÓA, ĐỐI TÁC (FR-03, FR-05)
-- ------------------------------------------------------------------------------
CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `type` ENUM('RAW_MATERIAL', 'FINISHED_GOODS') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`id`, `name`, `code`, `type`) VALUES
(1, 'Đường và siro nền', 'CAT-SUGAR-SYRUP', 'RAW_MATERIAL'),
(2, 'Nước cốt và hương liệu', 'CAT-CONCENTRATE', 'RAW_MATERIAL'),
(3, 'CO₂ thực phẩm và phụ gia', 'CAT-FOOD-GAS', 'RAW_MATERIAL'),
(4, 'Bao bì chai PET và lon', 'CAT-BEVERAGE-PACK', 'RAW_MATERIAL'),
(5, 'Nước ngọt thành phẩm', 'CAT-SOFT-DRINK', 'FINISHED_GOODS');

CREATE TABLE `suppliers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `contact_person` VARCHAR(100) NULL,
    `phone` VARCHAR(20) NULL,
    `email` VARCHAR(100) NULL,
    `address` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `suppliers` (`id`, `code`, `name`, `contact_person`, `phone`, `email`, `address`) VALUES
(1, 'NCC-SUGAR', 'Nhà cung cấp Đường tinh luyện', 'Nguyễn Minh An', '02837770001', 'sugar@example.com', 'Khu công nghiệp Biên Hòa, Đồng Nai'),
(2, 'NCC-INGREDIENT', 'Nhà cung cấp nguyên liệu đồ uống', 'Trần Thu Hà', '02837770002', 'ingredient@example.com', 'Khu công nghiệp Tân Tạo, TP.HCM'),
(3, 'NCC-PACK', 'Nhà cung cấp bao bì thực phẩm', 'Lê Quốc Bảo', '02837770003', 'packaging@example.com', 'Khu công nghiệp VSIP 1, Bình Dương');

CREATE TABLE `customers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NULL,
    `email` VARCHAR(100) NULL,
    `address` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customers` (`id`, `code`, `name`, `phone`, `email`, `address`) VALUES
(1, 'KH-DISTRIBUTOR-01', 'Nhà phân phối nước giải khát miền Nam', '02837771001', 'distribution@example.com', 'TP. Hồ Chí Minh'),
(2, 'KH-RETAIL-01', 'Hệ thống siêu thị & bán lẻ toàn quốc', '02837771002', 'retail@example.com', 'TP. Hồ Chí Minh');

CREATE TABLE `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sku` VARCHAR(60) NOT NULL UNIQUE,
    `barcode` VARCHAR(100) NOT NULL UNIQUE,
    `name` VARCHAR(200) NOT NULL,
    `category_id` INT NOT NULL,
    `unit` VARCHAR(30) NOT NULL,
    `type` ENUM('RAW_MATERIAL', 'FINISHED_GOODS') NOT NULL,
    `min_stock` INT DEFAULT 10,
    `max_stock` INT DEFAULT 1000,
    `cost_price` DECIMAL(15,2) DEFAULT 0.00,
    `sale_price` DECIMAL(15,2) DEFAULT 0.00,
    `image_url` VARCHAR(255) NULL,
    `storage_weight_kg` DECIMAL(12,3) NULL,
    `status` ENUM('ACTIVE', 'DISCONTINUED') DEFAULT 'ACTIVE',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `products` (`id`, `sku`, `barcode`, `name`, `category_id`, `unit`, `type`, `min_stock`, `max_stock`, `cost_price`, `sale_price`, `storage_weight_kg`, `status`) VALUES
(1, 'NVL-SIRO-01', '893600001101', 'Đường tinh luyện sản xuất siro', 1, 'Kg', 'RAW_MATERIAL', 500, 10000, 22000.00, 0.00, NULL, 'ACTIVE'),
(2, 'NVL-COCA-01', '893600001102', 'Nước cốt cô đặc hương Coca-Cola', 2, 'Kg', 'RAW_MATERIAL', 100, 2000, 180000.00, 0.00, NULL, 'ACTIVE'),
(3, 'NVL-CO2-01', '893600001103', 'Khí CO₂ tinh khiết cấp thực phẩm', 3, 'Bình', 'RAW_MATERIAL', 20, 200, 950000.00, 0.00, NULL, 'ACTIVE'),
(4, 'BB-PET-01', '893600001104', 'Phôi chai PET dùng cho nước giải khát', 4, 'Cái', 'RAW_MATERIAL', 5000, 100000, 1200.00, 0.00, NULL, 'ACTIVE'),
(5, 'TP-COCA-500', '893600001201', 'Coca-Cola Original 500 ml (thùng 24 chai PET)', 5, 'Thùng', 'FINISHED_GOODS', 100, 3000, 85000.00, 120000.00, 13.000, 'ACTIVE'),
(6, 'NVL-GLUCOSE-02', '8992600000002', 'Siro glucose thực phẩm', 1, 'Kg', 'RAW_MATERIAL', 200, 100000, 28000.00, 0.00, NULL, 'ACTIVE'),
(7, 'NVL-FLAVOR-02', '8992600000004', 'Hương liệu thực phẩm dùng cho nước giải khát', 2, 'Kg', 'RAW_MATERIAL', 50, 10000, 145000.00, 0.00, NULL, 'ACTIVE'),
(8, 'NVL-CITRIC-02', '8992600000006', 'Axit citric thực phẩm điều chỉnh độ chua', 3, 'Kg', 'RAW_MATERIAL', 50, 10000, 42000.00, 0.00, NULL, 'ACTIVE'),
(9, 'BB-CAP-02', '8992600000008', 'Nắp chai nhựa thực phẩm', 4, 'Cái', 'RAW_MATERIAL', 1000, 100000, 350.00, 0.00, NULL, 'ACTIVE'),
(10, 'BB-LABEL-03', '8992600000009', 'Nhãn chai Coca-Cola', 4, 'Cái', 'RAW_MATERIAL', 1000, 100000, 250.00, 0.00, NULL, 'ACTIVE'),
(11, 'BB-SHRINK-04', '8992600000010', 'Màng co đóng gói lốc nước giải khát', 4, 'Cái', 'RAW_MATERIAL', 500, 100000, 850.00, 0.00, NULL, 'ACTIVE'),
(12, 'TP-COCA-330', '893600001202', 'Coca-Cola Original 330 ml (thùng 24 lon)', 5, 'Thùng', 'FINISHED_GOODS', 80, 2500, 95000.00, 138000.00, 9.000, 'ACTIVE');

-- ------------------------------------------------------------------------------
-- 4. LÔ HÀNG & TỒN KHO THỰC TẾ (FR-03, FR-12, FR-13 - FEFO/FIFO)
-- ------------------------------------------------------------------------------
CREATE TABLE `product_lots` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `lot_number` VARCHAR(100) NOT NULL,
    `supplier_id` INT NULL,
    `mfg_date` DATE NOT NULL,
    `expiry_date` DATE NOT NULL,
    `unit_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `qc_status` ENUM('PENDING', 'PASSED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_product_lot` (`product_id`, `lot_number`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`supplier_id`) REFERENCES `suppliers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `product_lots` (`id`, `product_id`, `lot_number`, `supplier_id`, `mfg_date`, `expiry_date`, `unit_cost`, `qc_status`, `notes`) VALUES
(1, 1, 'LOT-SIRO-2026-110', 1, '2026-10-20', '2027-01-15', 22000.00, 'PASSED', 'Lô đường tinh luyện chuẩn bị xuất FEFO'),
(2, 1, 'LOT-SIRO-2026-111', 1, '2026-10-28', '2027-06-28', 22000.00, 'PASSED', 'Lô đường tinh luyện mới'),
(3, 2, 'LOT-CONC-2026-044', 2, '2026-10-01', '2026-12-25', 180000.00, 'PASSED', 'Lô nước cốt cận hạn ưu tiên FEFO'),
(4, 3, 'LOT-CO2-2026-044', 2, '2026-10-10', '2027-10-10', 950000.00, 'PASSED', NULL),
(5, 4, 'LOT-PET-2026-090', 3, '2026-09-10', '2028-09-10', 1200.00, 'PASSED', NULL),
(6, 5, 'LOT-CC-2026-108', NULL, '2026-10-15', '2027-05-01', 85000.00, 'PASSED', 'Thành phẩm xuất xưởng đạt chuẩn'),
(7, 6, 'LOT-DEMO-GLUCOSE-002', 1, '2026-10-20', '2027-10-20', 28000.00, 'PASSED', NULL),
(8, 7, 'LOT-DEMO-FLAVOR-004', 2, '2026-10-20', '2027-10-20', 145000.00, 'PASSED', NULL),
(9, 8, 'LOT-DEMO-CITRIC-006', 2, '2026-10-20', '2027-10-20', 42000.00, 'PASSED', NULL),
(10, 9, 'LOT-DEMO-CAP-008', 3, '2026-10-20', '2027-10-20', 350.00, 'PASSED', NULL),
(11, 10, 'LOT-DEMO-LABEL-009', 3, '2026-10-20', '2027-10-20', 250.00, 'PASSED', NULL),
(12, 11, 'LOT-DEMO-SHRINK-010', 3, '2026-10-20', '2027-10-20', 850.00, 'PASSED', NULL),
(13, 1, 'LOT-CHO-NHAP-001', 1, '2026-11-25', '2027-11-25', 22000.00, 'PASSED', 'Lô chờ nhập kho từ PO'),
(14, 12, 'LOT-CC330-2026-110', NULL, '2026-11-20', '2027-08-20', 95000.00, 'PENDING', 'Lô thành phẩm 330ml chờ QA/QC kiểm định');

CREATE TABLE `inventory` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `warehouse_id` INT NOT NULL,
    `location_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `reserved_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `last_updated` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_stock_pos` (`warehouse_id`, `location_id`, `product_id`, `lot_id`),
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`),
    FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations`(`id`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_movements` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `movement_type` ENUM('RECEIPT', 'ISSUE', 'TRANSFER_IN', 'TRANSFER_OUT', 'ADJUSTMENT', 'RETURN_IN', 'DISPOSAL') NOT NULL,
    `warehouse_id` INT NOT NULL,
    `location_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `quantity_delta` DECIMAL(18,3) NOT NULL,
    `quantity_before` DECIMAL(18,3) NOT NULL,
    `quantity_after` DECIMAL(18,3) NOT NULL,
    `reference_type` VARCHAR(30) NOT NULL,
    `reference_id` BIGINT NOT NULL,
    `reference_code` VARCHAR(50) NOT NULL,
    `created_by` INT NULL,
    `notes` VARCHAR(500) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_stock_movements_position_time` (`warehouse_id`, `location_id`, `product_id`, `lot_id`, `created_at`),
    INDEX `idx_stock_movements_reference` (`reference_type`, `reference_id`),
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`),
    FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations`(`id`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inventory` (`warehouse_id`, `location_id`, `product_id`, `lot_id`, `quantity`, `reserved_quantity`) VALUES
(1, 1, 1, 1, 2319, 0),
(1, 2, 1, 2, 2795, 0),
(2, 4, 2, 3, 240, 0),
(3, 6, 3, 4, 36, 0),
(4, 7, 4, 5, 18000, 0),
(6, 10, 5, 6, 682, 120),
(1, 1, 6, 7, 600, 0),
(2, 4, 7, 8, 120, 0),
(3, 6, 8, 9, 302, 0),
(4, 7, 9, 10, 5000, 0),
(5, 9, 10, 11, 5000, 0),
(5, 9, 11, 12, 2000, 0);

-- ------------------------------------------------------------------------------
-- 5. KẾ HOẠCH SẢN XUẤT, ĐỊNH MỨC BOM & YÊU CẦU XƯỞNG (FR-07, FR-08)
-- ------------------------------------------------------------------------------
CREATE TABLE `production_bom` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `material_id` INT NOT NULL,
    `quantity_per_unit` DECIMAL(18,6) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_product_material` (`product_id`, `material_id`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`material_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `production_bom` (`product_id`, `material_id`, `quantity_per_unit`) VALUES
(5, 1, 0.500000),
(5, 2, 0.050000),
(5, 3, 0.010000),
(5, 4, 24.000000),
(12, 1, 0.350000),
(12, 2, 0.035000),
(12, 3, 0.008000);

CREATE TABLE `production_plans` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `plan_code` VARCHAR(50) NOT NULL UNIQUE,
    `product_id` INT NOT NULL,
    `workshop_id` INT NULL,
    `planned_quantity` INT NOT NULL,
    `completed_quantity` INT NOT NULL DEFAULT 0,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `status` ENUM('PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED', 'PENDING_APPROVAL') NOT NULL DEFAULT 'PLANNED',
    `order_code` VARCHAR(50) NULL,
    `created_by` INT NOT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`workshop_id`) REFERENCES `workshops`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS production_plan_shortages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    production_plan_id INT NOT NULL,
    material_id INT NOT NULL,
    required_quantity DECIMAL(24,6) NOT NULL,
    available_quantity DECIMAL(24,6) NOT NULL,
    shortage_quantity DECIMAL(24,6) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_plan_shortage (
        production_plan_id, material_id
    ),
    FOREIGN KEY (production_plan_id)
        REFERENCES production_plans(id)
        ON DELETE CASCADE,
    FOREIGN KEY (material_id)
        REFERENCES products(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `production_plans` (`id`, `plan_code`, `product_id`, `workshop_id`, `planned_quantity`, `completed_quantity`, `start_date`, `end_date`, `status`, `created_by`, `notes`) VALUES
(1, 'KHSX-20261102-9FC82C85', 5, 2, 100, 0, '2026-12-01', '2026-12-20', 'PLANNED', 8, 'Kế hoạch sản xuất Coca-Cola Original 500 ml tháng 12'),
(2, 'KHSX-20261201-002', 12, 3, 50, 0, '2026-12-02', '2026-12-25', 'IN_PROGRESS', 8, 'Kế hoạch sản xuất Coca-Cola lon 330 ml');

CREATE TABLE `material_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `request_code` VARCHAR(50) NOT NULL UNIQUE,
    `production_plan_id` INT NOT NULL,
    `workshop_id` INT NULL,
    `needed_date` DATE NULL,
    `priority` ENUM('NORMAL', 'HIGH', 'URGENT') NOT NULL DEFAULT 'NORMAL',
    `status` ENUM('PENDING', 'APPROVED', 'REJECTED', 'FULFILLED') NOT NULL DEFAULT 'PENDING',
    `approved_warehouse_id` INT NULL,
    `approved_by` INT NULL,
    `approved_at` DATETIME NULL,
    `rejection_reason` TEXT NULL,
    `note` VARCHAR(1000) NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`production_plan_id`) REFERENCES `production_plans`(`id`),
    FOREIGN KEY (`workshop_id`) REFERENCES `workshops`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`approved_warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `material_request_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `request_id` INT NOT NULL,
    `material_id` INT NOT NULL,
    `quantity_per_unit` DECIMAL(18,6) NULL,
    `requested_quantity` DECIMAL(18,6) NOT NULL,
    `unit` VARCHAR(50) NULL,
    UNIQUE KEY `uq_request_material` (`request_id`, `material_id`),
    FOREIGN KEY (`request_id`) REFERENCES `material_requests`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`material_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. ĐƠN MUA HÀNG (PO), ĐƠN BÁN HÀNG (SO) & KIỂM ĐỊNH QA/QC (FR-06, 08, 09, 11)
-- ------------------------------------------------------------------------------
CREATE TABLE `purchase_orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `po_code` VARCHAR(50) NOT NULL UNIQUE,
    `supplier_id` INT NOT NULL,
    `created_by` INT NOT NULL,
    `order_date` DATE NOT NULL,
    `expected_delivery` DATE NULL,
    `status` ENUM('PENDING', 'APPROVED', 'QC_INSPECTING', 'APPROVED_FOR_RECEIPT', 'COMPLETED', 'CANCELLED') DEFAULT 'PENDING',
    `total_amount` DECIMAL(15,2) DEFAULT 0.00,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`supplier_id`) REFERENCES `suppliers`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `purchase_orders` (`id`, `po_code`, `supplier_id`, `created_by`, `order_date`, `expected_delivery`, `status`, `total_amount`, `notes`) VALUES
(1, 'PO-2026-11-001', 1, 6, '2026-11-01', '2026-11-05', 'COMPLETED', 44000000.00, 'Đơn mua đường tinh luyện'),
(2, 'PO-CHO-NHAP-20261201-01', 1, 6, '2026-12-01', '2026-12-05', 'APPROVED_FOR_RECEIPT', 17600000.00, 'Đơn mua hàng đã kiểm định QC đạt, chờ lập phiếu nhập kho');

CREATE TABLE `po_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `po_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `ordered_qty` DECIMAL(18,3) NOT NULL,
    `received_qty` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `unit_price` DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (`po_id`) REFERENCES `purchase_orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `po_items` (`id`, `po_id`, `product_id`, `ordered_qty`, `received_qty`, `unit_price`) VALUES
(1, 1, 1, 2000, 2000, 22000.00),
(2, 2, 1, 800, 0, 22000.00);

CREATE TABLE `sales_orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_code` VARCHAR(50) NOT NULL UNIQUE,
    `customer_id` INT NOT NULL,
    `created_by` INT NOT NULL,
    `order_date` DATE NOT NULL,
    `delivery_date` DATE NULL,
    `status` ENUM('PENDING', 'APPROVED', 'SHIPPED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    `approved_warehouse_id` INT NULL,
    `approved_by` INT NULL,
    `approved_at` DATETIME NULL,
    `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
    FOREIGN KEY (`approved_warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sales_orders` (`id`, `order_code`, `customer_id`, `created_by`, `order_date`, `delivery_date`, `status`, `approved_warehouse_id`, `approved_by`, `approved_at`, `total_amount`, `notes`) VALUES
(1, 'DH-2026-12-001', 1, 9, '2026-12-01', '2026-12-05', 'APPROVED', 6, 3, NOW(), 14400000.00, 'Đơn hàng giao nhà phân phối miền Nam - đã chỉ định kho KTP-01');

CREATE TABLE `sales_order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sales_order_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `ordered_qty` INT NOT NULL,
    `shipped_qty` INT NOT NULL DEFAULT 0,
    `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sales_order_items` (`sales_order_id`, `product_id`, `ordered_qty`, `shipped_qty`, `unit_price`) VALUES
(1, 5, 120, 0, 120000.00);

CREATE TABLE `sales_order_inventory_reservations` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `sales_order_item_id` INT NOT NULL,
    `inventory_id` INT NOT NULL,
    `reserved_quantity` DECIMAL(18,3) NOT NULL,
    `issued_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_sales_order_inventory_reservation` (`sales_order_item_id`, `inventory_id`),
    FOREIGN KEY (`sales_order_item_id`) REFERENCES `sales_order_items`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`inventory_id`) REFERENCES `inventory`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sales_order_inventory_reservations`
    (`sales_order_item_id`, `inventory_id`, `reserved_quantity`, `issued_quantity`)
SELECT soi.id, i.id, 120, 0
FROM sales_order_items soi
JOIN sales_orders so ON so.id = soi.sales_order_id
JOIN inventory i ON i.warehouse_id = so.approved_warehouse_id
    AND i.product_id = soi.product_id
WHERE so.order_code = 'DH-2026-12-001'
  AND i.quantity >= 120
LIMIT 1;

CREATE TABLE `qc_inspections` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `qc_code` VARCHAR(50) NOT NULL UNIQUE,
    `inspection_type` ENUM('INCOMING_MATERIAL', 'PRODUCTION_OUTPUT', 'CUSTOMER_RETURN') NOT NULL,
    `reference_code` VARCHAR(50) NOT NULL,
    `inspector_id` INT NOT NULL,
    `inspection_date` DATETIME NOT NULL,
    `result` ENUM('PASSED', 'REJECTED', 'PARTIAL') NOT NULL,
    `passed_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `rejected_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `defect_reason` TEXT NULL,
    `notes` TEXT NULL,
    `approval_status` ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'APPROVED',
    FOREIGN KEY (`inspector_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `qc_inspections` (`id`, `qc_code`, `inspection_type`, `reference_code`, `inspector_id`, `inspection_date`, `result`, `passed_quantity`, `rejected_quantity`, `notes`, `approval_status`) VALUES
(1, 'QC-2026-11-01', 'INCOMING_MATERIAL', 'PO-2026-11-001', 5, '2026-11-01 09:30:00', 'PASSED', 2000, 0, 'Đạt chuẩn VSATTP', 'APPROVED'),
(2, 'QC-CHO-NHAP-001', 'INCOMING_MATERIAL', 'PO-CHO-NHAP-20261201-01', 5, '2026-12-01 10:00:00', 'PASSED', 800, 0, 'Đạt chuẩn nhập kho nguyên liệu', 'APPROVED');

CREATE TABLE `qc_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `request_code` VARCHAR(50) NOT NULL UNIQUE,
    `request_type` ENUM('INCOMING_MATERIAL', 'PRODUCTION_OUTPUT', 'CUSTOMER_RETURN') NOT NULL DEFAULT 'INCOMING_MATERIAL',
    `reference_code` VARCHAR(50) NULL,
    `lot_id` INT NOT NULL,
    `expected_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `status` ENUM('PENDING', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    `requested_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`),
    FOREIGN KEY (`requested_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `qc_requests` (`id`, `request_code`, `request_type`, `reference_code`, `lot_id`, `expected_quantity`, `status`, `requested_by`) VALUES
(1, 'YC-QC-001', 'INCOMING_MATERIAL', 'PO-CHO-NHAP-20261201-01', 13, 800, 'COMPLETED', 3),
(2, 'YC-QC-002', 'PRODUCTION_OUTPUT', 'YCN-TP-2026-001', 14, 50, 'PENDING', 3);

CREATE TABLE `qc_criteria` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `criterion_name` VARCHAR(150) NOT NULL,
    `is_required` TINYINT(1) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY `uq_qc_criterion` (`product_id`, `criterion_name`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `qc_criteria` (`product_id`, `criterion_name`)
SELECT id, 'Ngoại quan & cảm quan' FROM `products`;
INSERT IGNORE INTO `qc_criteria` (`product_id`, `criterion_name`)
SELECT id, 'Chất lượng theo quy cách kỹ thuật' FROM `products`;
INSERT IGNORE INTO `qc_criteria` (`product_id`, `criterion_name`)
SELECT id, 'Bao bì / điều kiện bảo quản' FROM `products`;

CREATE TABLE `qc_criterion_results` (
    `inspection_id` INT NOT NULL,
    `criterion_id` INT NOT NULL,
    `result` ENUM('PASSED', 'REJECTED') NOT NULL,
    `notes` VARCHAR(500) NULL,
    PRIMARY KEY (`inspection_id`, `criterion_id`),
    FOREIGN KEY (`inspection_id`) REFERENCES `qc_inspections`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`criterion_id`) REFERENCES `qc_criteria`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `qc_request_inspections` (
    `request_id` INT NOT NULL PRIMARY KEY,
    `inspection_id` INT NOT NULL UNIQUE,
    FOREIGN KEY (`request_id`) REFERENCES `qc_requests`(`id`),
    FOREIGN KEY (`inspection_id`) REFERENCES `qc_inspections`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `qc_request_inspections` (`request_id`, `inspection_id`) VALUES (1, 2);

CREATE TABLE `raw_material_qc_lot_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `qc_inspection_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `delivered_qty` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `passed_qty` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `rejected_qty` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `qc_result` ENUM('PASSED', 'REJECTED', 'PARTIAL') NOT NULL,
    UNIQUE KEY `uq_qc_lot` (`qc_inspection_id`, `lot_id`),
    FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `raw_material_qc_lot_details` (`qc_inspection_id`, `lot_id`, `delivered_qty`, `passed_qty`, `rejected_qty`, `qc_result`) VALUES
(1, 1, 2000, 2000, 0, 'PASSED'),
(2, 13, 800, 800, 0, 'PASSED');

-- ------------------------------------------------------------------------------
-- 7. YÊU CẦU NHẬP KHO & PHIẾU NHẬP - XUẤT - ĐIỀU CHUYỂN - HÀNG LỖI (FR-06..11)
-- ------------------------------------------------------------------------------
CREATE TABLE `raw_material_inbound_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `request_code` VARCHAR(50) NOT NULL UNIQUE,
    `po_id` INT NOT NULL,
    `qc_inspection_id` INT NOT NULL UNIQUE,
    `warehouse_id` INT NULL,
    `assigned_by` INT NULL,
    `status` ENUM('PENDING_APPROVAL', 'WAITING_RECEIPT', 'RECEIPT_CREATED', 'RECEIVED', 'REJECTED', 'CANCELLED') NOT NULL DEFAULT 'PENDING_APPROVAL',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`po_id`) REFERENCES `purchase_orders`(`id`),
    FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections`(`id`),
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `raw_material_inbound_requests` (`id`, `request_code`, `po_id`, `qc_inspection_id`, `warehouse_id`, `assigned_by`, `status`, `notes`) VALUES
(1, 'YCN-NL-2026-001', 1, 1, 1, 3, 'RECEIPT_CREATED', 'Đã nhập kho KNL-01'),
(2, 'YCN-CHO-NHAP-001', 2, 2, 1, 3, 'WAITING_RECEIPT', 'Quản lý kho đã chỉ định kho KNL-01, chờ thủ kho lập phiếu nhập');

CREATE TABLE `finished_goods_inbound_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `request_code` VARCHAR(50) NOT NULL UNIQUE,
    `production_plan_id` INT NOT NULL,
    `workshop_id` INT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `requested_quantity` DECIMAL(18,3) NOT NULL,
    `qc_inspection_id` INT NULL,
    `warehouse_id` INT NULL,
    `assigned_by` INT NULL,
    `status` ENUM('WAITING_QC', 'PENDING_APPROVAL', 'WAITING_RECEIPT', 'RECEIPT_CREATED', 'RECEIVED', 'REJECTED', 'CANCELLED') NOT NULL DEFAULT 'WAITING_QC',
    `created_by` INT NOT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`production_plan_id`) REFERENCES `production_plans`(`id`),
    FOREIGN KEY (`workshop_id`) REFERENCES `workshops`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`),
    FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `finished_goods_inbound_requests` (`request_code`, `production_plan_id`, `workshop_id`, `product_id`, `lot_id`, `requested_quantity`, `status`, `created_by`, `notes`) VALUES
('YCN-TP-2026-001', 2, 3, 12, 14, 50, 'WAITING_QC', 7, 'Xưởng 3 hoàn thành lô 330ml, chờ QA/QC kiểm định');

CREATE TABLE `stock_receipts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `receipt_code` VARCHAR(50) NOT NULL UNIQUE,
    `receipt_type` ENUM('RAW_MATERIAL', 'FINISHED_GOODS', 'DEFECTIVE_RETURN') NOT NULL,
    `reference_doc` VARCHAR(50) NOT NULL,
    `qc_inspection_id` INT NULL,
    `warehouse_id` INT NOT NULL,
    `created_by` INT NOT NULL,
    `approved_by` INT NULL,
    `status` ENUM('PENDING', 'APPROVED', 'RECEIVED', 'REJECTED') DEFAULT 'RECEIVED',
    `receipt_date` DATETIME NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`),
    FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_receipts` (`id`, `receipt_code`, `receipt_type`, `reference_doc`, `qc_inspection_id`, `warehouse_id`, `created_by`, `approved_by`, `status`, `receipt_date`, `notes`) VALUES
(1, 'PN-NVL-20261101-001', 'RAW_MATERIAL', 'PO-2026-11-001', 1, 1, 4, 3, 'RECEIVED', '2026-11-01 10:15:00', 'Phiếu nhập đường tinh luyện vào KNL-01');

CREATE TABLE `stock_receipt_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `stock_receipt_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `location_id` INT NOT NULL,
    `quantity` DECIMAL(18,3) NOT NULL,
    `unit_price` DECIMAL(15,2) DEFAULT 0.00,
    FOREIGN KEY (`stock_receipt_id`) REFERENCES `stock_receipts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`),
    FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_receipt_items` (`stock_receipt_id`, `product_id`, `lot_id`, `location_id`, `quantity`, `unit_price`) VALUES
(1, 1, 1, 1, 2000, 22000.00);

CREATE TABLE `stock_issues` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `issue_code` VARCHAR(50) NOT NULL UNIQUE,
    `issue_type` ENUM('TO_WORKSHOP', 'TO_CUSTOMER', 'TRANSFER', 'DISPOSAL') NOT NULL,
    `reference_doc` VARCHAR(50) NOT NULL,
    `warehouse_id` INT NOT NULL,
    `created_by` INT NOT NULL,
    `approved_by` INT NULL,
    `defective_return_id` INT NULL,
    `defective_disposition` ENUM('RETURN_TO_SUPPLIER', 'REWORK_WORKSHOP', 'DISPOSED') NULL,
    `status` ENUM('DRAFT', 'WAITING_APPROVAL', 'APPROVED', 'ISSUED', 'CANCELLED') DEFAULT 'ISSUED',
    `issue_date` DATETIME NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_issue_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `stock_issue_id` INT NOT NULL,
    `sales_order_reservation_id` BIGINT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `location_id` INT NOT NULL,
    `requested_quantity` DECIMAL(18,3) NOT NULL,
    `actual_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    FOREIGN KEY (`stock_issue_id`) REFERENCES `stock_issues`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`sales_order_reservation_id`) REFERENCES `sales_order_inventory_reservations`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`),
    FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_transfers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `transfer_code` VARCHAR(50) NOT NULL UNIQUE,
    `from_warehouse_id` INT NOT NULL,
    `to_warehouse_id` INT NULL,
    `created_by` INT NOT NULL,
    `approved_by` INT NULL,
    `defective_return_id` INT NULL,
    `status` ENUM('PENDING', 'IN_TRANSIT', 'COMPLETED', 'REJECTED') DEFAULT 'PENDING',
    `transfer_date` DATETIME NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `requested_product_id` INT NULL,
    `requested_quantity` DECIMAL(18,3) NULL,
    `dispatched_by` INT NULL,
    `received_by` INT NULL,
    `received_at` DATETIME NULL,
    `resolution_note` TEXT NULL,
    FOREIGN KEY (`from_warehouse_id`) REFERENCES `warehouses`(`id`),
    FOREIGN KEY (`to_warehouse_id`) REFERENCES `warehouses`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_transfer_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `transfer_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `from_location_id` INT NOT NULL,
    `to_location_id` INT NULL,
    `quantity` DECIMAL(18,3) NOT NULL,
    `received_quantity` DECIMAL(18,3) NULL,
    FOREIGN KEY (`transfer_id`) REFERENCES `stock_transfers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`),
    FOREIGN KEY (`from_location_id`) REFERENCES `warehouse_locations`(`id`),
    FOREIGN KEY (`to_location_id`) REFERENCES `warehouse_locations`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `defective_returns` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `record_code` VARCHAR(50) NOT NULL UNIQUE,
    `source_type` ENUM('SUPPLIER_RETURN', 'CUSTOMER_RETURN', 'WAREHOUSE_DEFECTIVE') NOT NULL,
    `reference_doc` VARCHAR(50) NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NULL,
    `source_warehouse_id` INT NULL,
    `source_location_id` INT NULL,
    `quantity` INT NOT NULL,
    `qc_inspection_id` INT NULL,
    `disposition` ENUM('PENDING_QC', 'RETURN_TO_SUPPLIER', 'REWORK_WORKSHOP', 'RESTOCK_GOODS', 'MOVE_TO_DEFECTIVE', 'DISPOSED', 'MULTIPLE') NOT NULL DEFAULT 'PENDING_QC',
    `status` ENUM('OPEN', 'QC_DONE', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'OPEN',
    `reason` TEXT NOT NULL,
    `notes` TEXT NULL,
    `created_by` INT NOT NULL,
    `processed_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `completed_at` DATETIME NULL,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`source_warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`source_location_id`) REFERENCES `warehouse_locations`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
    FOREIGN KEY (`processed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `defective_return_dispositions` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `defective_return_id` INT NOT NULL,
    `disposition` ENUM('RETURN_TO_SUPPLIER', 'REWORK_WORKSHOP', 'RESTOCK_GOODS', 'MOVE_TO_DEFECTIVE', 'DISPOSED') NOT NULL,
    `quantity` DECIMAL(18,3) NOT NULL,
    `document_type` ENUM('RECEIPT', 'ISSUE', 'TRANSFER') NOT NULL,
    `document_code` VARCHAR(50) NOT NULL,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_defective_return_disposition_document` (`defective_return_id`, `document_type`, `document_code`),
    INDEX `idx_defective_return_dispositions_code` (`document_type`, `document_code`),
    FOREIGN KEY (`defective_return_id`) REFERENCES `defective_returns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 8. KIỂM KÊ, ĐỢT KIỂM KÊ, CÂN BẰNG & BÁO CÁO TỔNG HỢP (FR-15, FR-17)
-- ------------------------------------------------------------------------------
CREATE TABLE `audit_batches` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `batch_code` VARCHAR(50) NOT NULL UNIQUE,
    `title` VARCHAR(200) NOT NULL,
    `audit_type` ENUM('PERIODIC', 'ADHOC') NOT NULL DEFAULT 'PERIODIC',
    `start_date` DATE NOT NULL,
    `end_date` DATE NULL,
    `approval_deadline` DATE NULL,
    `status` ENUM('PLANNED', 'IN_PROGRESS', 'COMPLETED') NOT NULL DEFAULT 'IN_PROGRESS',
    `created_by` INT NOT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_batches` (`id`, `batch_code`, `title`, `audit_type`, `start_date`, `end_date`, `approval_deadline`, `status`, `created_by`, `notes`) VALUES
(1, 'DOT-KK-2026-Q4', 'Đợt kiểm kê định kỳ Quý 4/2026', 'PERIODIC', '2026-11-01', '2026-12-15', '2026-12-20', 'IN_PROGRESS', 2, 'Kiểm kê định kỳ các kho nguyên liệu và thành phẩm');

CREATE TABLE `inventory_audits` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `batch_id` INT NULL,
    `audit_code` VARCHAR(50) NOT NULL UNIQUE,
    `warehouse_id` INT NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `audit_date` DATE NOT NULL,
    `locked_at` DATETIME NULL,
    `created_by` INT NOT NULL,
    `counter_user_id` INT NULL,
    `verified_by` INT NULL,
    `approved_by_director` INT NULL,
    `status` ENUM('IN_PROGRESS', 'WAITING_MANAGER', 'WAITING_DIRECTOR', 'APPROVED', 'BALANCED', 'REJECTED') DEFAULT 'IN_PROGRESS',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `approved_at` DATETIME NULL,
    `rejected_by_director` INT NULL,
    `rejected_at` DATETIME NULL,
    `rejection_reason` TEXT NULL,
    FOREIGN KEY (`batch_id`) REFERENCES `audit_batches`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
    FOREIGN KEY (`counter_user_id`) REFERENCES `users`(`id`),
    FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`),
    FOREIGN KEY (`approved_by_director`) REFERENCES `users`(`id`),
    FOREIGN KEY (`rejected_by_director`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inventory_audits` (`id`, `batch_id`, `audit_code`, `warehouse_id`, `title`, `audit_date`, `locked_at`, `created_by`, `verified_by`, `status`, `notes`) VALUES
(1, 1, 'KK-2026-11-05', 1, 'Kiểm kê nắp chai nhựa & đường tinh luyện tại KNL-01', '2026-11-02', '2026-11-02 08:00:00', 4, 3, 'WAITING_DIRECTOR', 'Biên bản đã được Quản lý kho xác minh, chờ Ban Giám đốc phê duyệt.');

CREATE TABLE `inventory_audit_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `audit_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NULL,
    `location_id` INT NOT NULL,
    `system_quantity` DECIMAL(18,3) NOT NULL,
    `actual_quantity` DECIMAL(18,3) NULL,
    `difference` DECIMAL(18,3) GENERATED ALWAYS AS (`actual_quantity` - `system_quantity`) STORED,
    `item_condition` ENUM('NORMAL', 'DAMAGED', 'EXPIRED', 'UNIDENTIFIED') NOT NULL DEFAULT 'NORMAL',
    `discrepancy_reason` VARCHAR(255) NULL,
    `recommended_action` TEXT NULL,
    FOREIGN KEY (`audit_id`) REFERENCES `inventory_audits`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inventory_audit_items` (`audit_id`, `product_id`, `lot_id`, `location_id`, `system_quantity`, `actual_quantity`, `item_condition`, `discrepancy_reason`, `recommended_action`) VALUES
(1, 1, 1, 1, 2319, 2317, 'NORMAL', 'Hao hụt cân đối chiếu đường khi cấp pha chế.', 'Điều chỉnh giảm 2 Kg sau khi Ban Giám đốc phê duyệt.');

CREATE TABLE `inventory_adjustments` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `adjustment_code` VARCHAR(50) NOT NULL UNIQUE,
    `audit_id` INT NULL,
    `warehouse_id` INT NOT NULL,
    `location_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `adjustment_type` ENUM('INCREASE', 'DECREASE', 'REVALUE') NOT NULL,
    `quantity_before` DECIMAL(18,3) NOT NULL,
    `quantity_after` DECIMAL(18,3) NOT NULL,
    `quantity_delta` DECIMAL(18,3) NOT NULL,
    `reason` TEXT NULL,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`audit_id`) REFERENCES `inventory_audits`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`),
    FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations`(`id`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_reports` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `report_code` VARCHAR(50) NOT NULL UNIQUE,
    `batch_id` INT NOT NULL UNIQUE,
    `total_warehouses` INT NOT NULL DEFAULT 0,
    `total_audits` INT NOT NULL DEFAULT 0,
    `surplus_value` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `shortage_value` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `summary_json` LONGTEXT NULL,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`batch_id`) REFERENCES `audit_batches`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 9. THÔNG BÁO, LỊCH SỬ TRẠNG THÁI & NHẬT KÝ HỆ THỐNG (FR-18, FR-19, NFR-12)
-- ------------------------------------------------------------------------------
CREATE TABLE `in_app_notifications` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `audit_id` INT NULL,
    `title` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`audit_id`) REFERENCES `inventory_audits`(`id`) ON DELETE CASCADE,
    INDEX `idx_notifications_user_created` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `request_status_history` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `doc_type` VARCHAR(50) NOT NULL,
    `doc_code` VARCHAR(50) NOT NULL,
    `old_status` VARCHAR(50) NULL,
    `new_status` VARCHAR(50) NOT NULL,
    `department` VARCHAR(100) NULL,
    `changed_by` INT NULL,
    `reason` VARCHAR(500) NULL,
    `changed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_doc_history` (`doc_type`, `doc_code`),
    FOREIGN KEY (`changed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `action` VARCHAR(50) NOT NULL,
    `module` VARCHAR(50) NOT NULL,
    `record_id` VARCHAR(50) NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `details` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_logs` (`user_id`, `action`, `module`, `record_id`, `details`) VALUES
(1, 'INITIALIZE', 'SYSTEM', '0', 'Hệ thống Quản lý Kho Thông minh (Coca-Cola WMS) được khởi tạo đầy đủ.');

-- COMPLETE_PRODUCTION_BOM_20261207
-- Dinh muc gia dinh phuc vu demo WMS.

INSERT INTO categories (name, code, type)
SELECT 'Nước dùng trong sản xuất', 'CAT-PROCESS-WATER', 'RAW_MATERIAL'
WHERE NOT EXISTS (
    SELECT 1 FROM categories
    WHERE code = 'CAT-PROCESS-WATER'
);

INSERT INTO products (
    sku, barcode, name, category_id, unit,
    type, min_stock, max_stock,
    cost_price, sale_price, status
)
SELECT
    n.sku,
    n.barcode,
    n.material_name,
    c.id,
    n.unit,
    'RAW_MATERIAL',
    n.min_stock,
    n.max_stock,
    n.cost_price,
    0,
    'ACTIVE'
FROM (
    SELECT
        'NVL-WATER-01' AS sku,
        '8992600000011' AS barcode,
        'Nước đã qua xử lý dùng trong sản xuất' AS material_name,
        'CAT-PROCESS-WATER' AS category_code,
        'Lít' AS unit,
        1000 AS min_stock,
        100000 AS max_stock,
        500 AS cost_price

    UNION ALL SELECT
        'BB-CAN-BODY-05',
        '8992600000012',
        'Thân lon nhôm 330 ml',
        'CAT-BEVERAGE-PACK',
        'Cái', 1000, 100000, 1500

    UNION ALL SELECT
        'BB-CAN-LID-06',
        '8992600000013',
        'Nắp lon nhôm',
        'CAT-BEVERAGE-PACK',
        'Cái', 1000, 100000, 400

    UNION ALL SELECT
        'BB-CARTON-07',
        '8992600000014',
        'Thùng carton đóng gói 24 sản phẩm',
        'CAT-BEVERAGE-PACK',
        'Cái', 500, 100000, 3500
) n
JOIN categories c
    ON c.code = n.category_code
   AND c.type = 'RAW_MATERIAL'
WHERE NOT EXISTS (
    SELECT 1
    FROM products existing_product
    WHERE existing_product.sku = n.sku
);

INSERT INTO production_bom (
    product_id,
    material_id,
    quantity_per_unit
)
SELECT
    p.id,
    m.id,
    b.qty
FROM (
    SELECT
        'TP-COCA-500' AS finished_sku,
        'NVL-SIRO-01' AS material_sku,
        0.500000 AS qty

    UNION ALL SELECT 'TP-COCA-500', 'NVL-COCA-01', 0.050000
    UNION ALL SELECT 'TP-COCA-500', 'NVL-CO2-01', 0.010000
    UNION ALL SELECT 'TP-COCA-500', 'NVL-WATER-01', 11.000000
    UNION ALL SELECT 'TP-COCA-500', 'BB-PET-01', 24.000000
    UNION ALL SELECT 'TP-COCA-500', 'BB-CAP-02', 24.000000
    UNION ALL SELECT 'TP-COCA-500', 'BB-LABEL-03', 24.000000
    UNION ALL SELECT 'TP-COCA-500', 'BB-SHRINK-04', 4.000000
    UNION ALL SELECT 'TP-COCA-500', 'BB-CARTON-07', 1.000000

    UNION ALL SELECT 'TP-COCA-330', 'NVL-SIRO-01', 0.350000
    UNION ALL SELECT 'TP-COCA-330', 'NVL-COCA-01', 0.035000
    UNION ALL SELECT 'TP-COCA-330', 'NVL-CO2-01', 0.008000
    UNION ALL SELECT 'TP-COCA-330', 'NVL-WATER-01', 7.300000
    UNION ALL SELECT 'TP-COCA-330', 'BB-CAN-BODY-05', 24.000000
    UNION ALL SELECT 'TP-COCA-330', 'BB-CAN-LID-06', 24.000000
    UNION ALL SELECT 'TP-COCA-330', 'BB-SHRINK-04', 4.000000
    UNION ALL SELECT 'TP-COCA-330', 'BB-CARTON-07', 1.000000

) b
JOIN products p
    ON p.sku = b.finished_sku
   AND p.type = 'FINISHED_GOODS'
JOIN products m
    ON m.sku = b.material_sku
   AND m.type = 'RAW_MATERIAL'
   AND m.status = 'ACTIVE'
ON DUPLICATE KEY UPDATE
    quantity_per_unit = VALUES(quantity_per_unit);
