-- ==============================================================================
-- MIGRATION (IDEMPOTENT): Bổ sung cột users.warehouse_id, 15 tài khoản xưởng/kho
-- và 46 dòng tồn kho nguyên liệu demo (DEMO-NVL-20261206-*)
-- Tương thích MySQL 8.4 (Aiven) & MariaDB 10.x (XAMPP)
-- Không xóa hay ghi đè dữ liệu hiện có trên DB chung
-- ==============================================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------------------------
-- 1. Thêm cột `warehouse_id` + khóa ngoại `fk_users_warehouse` trên bảng `users`
-- ------------------------------------------------------------------------------
SET @has_users_warehouse_col := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'warehouse_id'
);
SET @sql_add_users_warehouse_col := IF(
    @has_users_warehouse_col = 0,
    'ALTER TABLE `users` ADD COLUMN `warehouse_id` INT NULL AFTER `workshop_id`',
    'DO 0'
);
PREPARE stmt_add_users_warehouse_col FROM @sql_add_users_warehouse_col;
EXECUTE stmt_add_users_warehouse_col;
DEALLOCATE PREPARE stmt_add_users_warehouse_col;

SET @has_users_warehouse_fk := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND CONSTRAINT_NAME = 'fk_users_warehouse'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql_add_users_warehouse_fk := IF(
    @has_users_warehouse_fk = 0,
    'ALTER TABLE `users` ADD CONSTRAINT `fk_users_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE SET NULL',
    'DO 0'
);
PREPARE stmt_add_users_warehouse_fk FROM @sql_add_users_warehouse_fk;
EXECUTE stmt_add_users_warehouse_fk;
DEALLOCATE PREPARE stmt_add_users_warehouse_fk;

-- ------------------------------------------------------------------------------
-- 2. Bổ sung 15 tài khoản mới (mật khẩu mặc định: 123456)
--    - 4 tài khoản Quản đốc phân xưởng: xuong2..xuong5
--    - 11 tài khoản Nhân viên thủ kho theo từng kho: knl01..05, ktp01..05, khl01
-- ------------------------------------------------------------------------------
INSERT IGNORE INTO `users` (
    `role_id`, `employee_code`, `account_code`, `username`, `password`,
    `fullname`, `email`, `phone`, `workshop_id`, `warehouse_id`, `is_active`
)
SELECT r.`id`, src.`employee_code`, src.`account_code`, src.`username`,
       '$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi',
       src.`fullname`, NULL, NULL, ws.`id`, wh.`id`, 1
FROM (
    SELECT 'workshop' AS `role_code`, 'NV26070011' AS `employee_code`, 'TK260011' AS `account_code`, 'xuong2' AS `username`, 'Quản đốc phân xưởng 2' AS `fullname`, 'PX02' AS `workshop_code`, NULL AS `warehouse_code`
    UNION ALL SELECT 'workshop', 'NV26070012', 'TK260012', 'xuong3', 'Quản đốc phân xưởng 3', 'PX03', NULL
    UNION ALL SELECT 'workshop', 'NV26070013', 'TK260013', 'xuong4', 'Quản đốc phân xưởng 4', 'PX04', NULL
    UNION ALL SELECT 'workshop', 'NV26070014', 'TK260014', 'xuong5', 'Quản đốc phân xưởng 5', 'PX05', NULL
    UNION ALL SELECT 'staff', 'NV26040018', 'TK260018', 'knl01', 'Nhân viên Kho nguyên liệu 01', NULL, 'KNL-01'
    UNION ALL SELECT 'staff', 'NV26040019', 'TK260019', 'knl02', 'Nhân viên Kho nguyên liệu 02', NULL, 'KNL-02'
    UNION ALL SELECT 'staff', 'NV26040020', 'TK260020', 'knl03', 'Nhân viên Kho nguyên liệu 03', NULL, 'KNL-03'
    UNION ALL SELECT 'staff', 'NV26040021', 'TK260021', 'knl04', 'Nhân viên Kho nguyên liệu 04', NULL, 'KNL-04'
    UNION ALL SELECT 'staff', 'NV26040022', 'TK260022', 'knl05', 'Nhân viên Kho nguyên liệu 05', NULL, 'KNL-05'
    UNION ALL SELECT 'staff', 'NV26040023', 'TK260023', 'ktp01', 'Nhân viên Kho thành phẩm 01', NULL, 'KTP-01'
    UNION ALL SELECT 'staff', 'NV26040024', 'TK260024', 'ktp02', 'Nhân viên Kho thành phẩm 02', NULL, 'KTP-02'
    UNION ALL SELECT 'staff', 'NV26040025', 'TK260025', 'ktp03', 'Nhân viên Kho thành phẩm 03', NULL, 'KTP-03'
    UNION ALL SELECT 'staff', 'NV26040026', 'TK260026', 'ktp04', 'Nhân viên Kho thành phẩm 04', NULL, 'KTP-04'
    UNION ALL SELECT 'staff', 'NV26040027', 'TK260027', 'ktp05', 'Nhân viên Kho thành phẩm 05', NULL, 'KTP-05'
    UNION ALL SELECT 'staff', 'NV26040028', 'TK260028', 'khl01', 'Nhân viên Kho Cách ly hàng lỗi & hàng trả về', NULL, 'KHL-01'
) AS src
INNER JOIN `roles` r ON r.`code` = src.`role_code`
LEFT JOIN `workshops` ws ON ws.`workshop_code` = src.`workshop_code`
LEFT JOIN `warehouses` wh ON wh.`code` = src.`warehouse_code`;

-- ------------------------------------------------------------------------------
-- 3. Bổ sung 10 lô nguyên liệu mẫu (DEMO-NVL-20261206-*)
-- ------------------------------------------------------------------------------
INSERT IGNORE INTO `product_lots` (
    `product_id`, `lot_number`, `supplier_id`, `mfg_date`, `expiry_date`,
    `unit_cost`, `qc_status`, `notes`
)
SELECT p.`id`, src.`lot_number`, NULL, '2026-12-06', '2027-12-06',
       src.`unit_cost`, 'PASSED', 'Dữ liệu lô nguyên liệu mẫu phục vụ demo'
FROM (
    SELECT 'NVL-SIRO-01' AS `sku`, 'DEMO-NVL-20261206-NVL-SIRO-01' AS `lot_number`, 22000.00 AS `unit_cost`
    UNION ALL SELECT 'NVL-COCA-01', 'DEMO-NVL-20261206-NVL-COCA-01', 180000.00
    UNION ALL SELECT 'NVL-CO2-01', 'DEMO-NVL-20261206-NVL-CO2-01', 950000.00
    UNION ALL SELECT 'BB-PET-01', 'DEMO-NVL-20261206-BB-PET-01', 1200.00
    UNION ALL SELECT 'NVL-GLUCOSE-02', 'DEMO-NVL-20261206-NVL-GLUCOSE-02', 28000.00
    UNION ALL SELECT 'NVL-FLAVOR-02', 'DEMO-NVL-20261206-NVL-FLAVOR-02', 145000.00
    UNION ALL SELECT 'NVL-CITRIC-02', 'DEMO-NVL-20261206-NVL-CITRIC-02', 42000.00
    UNION ALL SELECT 'BB-CAP-02', 'DEMO-NVL-20261206-BB-CAP-02', 350.00
    UNION ALL SELECT 'BB-LABEL-03', 'DEMO-NVL-20261206-BB-LABEL-03', 250.00
    UNION ALL SELECT 'BB-SHRINK-04', 'DEMO-NVL-20261206-BB-SHRINK-04', 850.00
) AS src
INNER JOIN `products` p ON p.`sku` = src.`sku`;

-- ------------------------------------------------------------------------------
-- 4. Bổ sung 46 vị trí lưu trữ mới tại các kho nguyên liệu KNL-01..KNL-05
-- ------------------------------------------------------------------------------
INSERT IGNORE INTO `warehouse_locations` (
    `warehouse_id`, `zone_id`, `location_code`, `aisle`, `rack`, `shelf`, `bin`,
    `max_weight_kg`, `is_occupied`, `status`
)
SELECT wh.`id`, wz.`id`, src.`location_code`, 'D', 'R01', 'S01', src.`bin`, 2000.00, 1, 1
FROM (
    SELECT 'KNL-02' AS `wh_code`, 'ZONE-A3' AS `zone_code`, 'KNL02-D-R01-S01-B1' AS `location_code`, 'B1' AS `bin`
    UNION ALL SELECT 'KNL-03', 'ZONE-A4', 'KNL03-D-R01-S01-B1', 'B1'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B1', 'B1'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B1', 'B1'
    UNION ALL SELECT 'KNL-01', 'ZONE-A1', 'KNL01-D-R01-S01-B2', 'B2'
    UNION ALL SELECT 'KNL-03', 'ZONE-A4', 'KNL03-D-R01-S01-B2', 'B2'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B2', 'B2'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B2', 'B2'
    UNION ALL SELECT 'KNL-01', 'ZONE-A1', 'KNL01-D-R01-S01-B3', 'B3'
    UNION ALL SELECT 'KNL-02', 'ZONE-A3', 'KNL02-D-R01-S01-B3', 'B3'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B3', 'B3'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B3', 'B3'
    UNION ALL SELECT 'KNL-01', 'ZONE-A1', 'KNL01-D-R01-S01-B4', 'B4'
    UNION ALL SELECT 'KNL-02', 'ZONE-A3', 'KNL02-D-R01-S01-B4', 'B4'
    UNION ALL SELECT 'KNL-03', 'ZONE-A4', 'KNL03-D-R01-S01-B4', 'B4'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B4', 'B4'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B4', 'B4'
    UNION ALL SELECT 'KNL-01', 'ZONE-A1', 'KNL01-D-R01-S01-B6', 'B6'
    UNION ALL SELECT 'KNL-02', 'ZONE-A3', 'KNL02-D-R01-S01-B6', 'B6'
    UNION ALL SELECT 'KNL-03', 'ZONE-A4', 'KNL03-D-R01-S01-B6', 'B6'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B6', 'B6'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B6', 'B6'
    UNION ALL SELECT 'KNL-01', 'ZONE-A1', 'KNL01-D-R01-S01-B7', 'B7'
    UNION ALL SELECT 'KNL-03', 'ZONE-A4', 'KNL03-D-R01-S01-B7', 'B7'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B7', 'B7'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B7', 'B7'
    UNION ALL SELECT 'KNL-01', 'ZONE-A1', 'KNL01-D-R01-S01-B8', 'B8'
    UNION ALL SELECT 'KNL-02', 'ZONE-A3', 'KNL02-D-R01-S01-B8', 'B8'
    UNION ALL SELECT 'KNL-03', 'ZONE-A4', 'KNL03-D-R01-S01-B8', 'B8'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B8', 'B8'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B8', 'B8'
    UNION ALL SELECT 'KNL-01', 'ZONE-A1', 'KNL01-D-R01-S01-B9', 'B9'
    UNION ALL SELECT 'KNL-02', 'ZONE-A3', 'KNL02-D-R01-S01-B9', 'B9'
    UNION ALL SELECT 'KNL-03', 'ZONE-A4', 'KNL03-D-R01-S01-B9', 'B9'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B9', 'B9'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B9', 'B9'
    UNION ALL SELECT 'KNL-01', 'ZONE-A1', 'KNL01-D-R01-S01-B10', 'B10'
    UNION ALL SELECT 'KNL-02', 'ZONE-A3', 'KNL02-D-R01-S01-B10', 'B10'
    UNION ALL SELECT 'KNL-03', 'ZONE-A4', 'KNL03-D-R01-S01-B10', 'B10'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B10', 'B10'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B10', 'B10'
    UNION ALL SELECT 'KNL-01', 'ZONE-A1', 'KNL01-D-R01-S01-B11', 'B11'
    UNION ALL SELECT 'KNL-02', 'ZONE-A3', 'KNL02-D-R01-S01-B11', 'B11'
    UNION ALL SELECT 'KNL-03', 'ZONE-A4', 'KNL03-D-R01-S01-B11', 'B11'
    UNION ALL SELECT 'KNL-04', 'ZONE-B1', 'KNL04-D-R01-S01-B11', 'B11'
    UNION ALL SELECT 'KNL-05', 'ZONE-B2', 'KNL05-D-R01-S01-B11', 'B11'
) AS src
INNER JOIN `warehouses` wh ON wh.`code` = src.`wh_code`
LEFT JOIN `warehouse_zones` wz ON wz.`warehouse_id` = wh.`id` AND wz.`zone_code` = src.`zone_code`;

-- ------------------------------------------------------------------------------
-- 5. Bổ sung 46 dòng tồn kho nguyên liệu demo + lịch sử biến động (DEMO_SEED)
-- ------------------------------------------------------------------------------
INSERT IGNORE INTO `inventory` (
    `warehouse_id`, `location_id`, `product_id`, `lot_id`, `quantity`, `reserved_quantity`
)
SELECT wh.`id`, loc.`id`, p.`id`, lot.`id`, src.`qty`, 0.000
FROM (
    SELECT 'KNL-02' AS `wh_code`, 'KNL02-D-R01-S01-B1' AS `location_code`, 'NVL-SIRO-01' AS `sku`, 'DEMO-NVL-20261206-NVL-SIRO-01' AS `lot_number`, 1000.000 AS `qty`
    UNION ALL SELECT 'KNL-03', 'KNL03-D-R01-S01-B1', 'NVL-SIRO-01', 'DEMO-NVL-20261206-NVL-SIRO-01', 1000.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B1', 'NVL-SIRO-01', 'DEMO-NVL-20261206-NVL-SIRO-01', 1000.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B1', 'NVL-SIRO-01', 'DEMO-NVL-20261206-NVL-SIRO-01', 1000.000
    UNION ALL SELECT 'KNL-01', 'KNL01-D-R01-S01-B2', 'NVL-COCA-01', 'DEMO-NVL-20261206-NVL-COCA-01', 1000.000
    UNION ALL SELECT 'KNL-03', 'KNL03-D-R01-S01-B2', 'NVL-COCA-01', 'DEMO-NVL-20261206-NVL-COCA-01', 1000.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B2', 'NVL-COCA-01', 'DEMO-NVL-20261206-NVL-COCA-01', 1000.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B2', 'NVL-COCA-01', 'DEMO-NVL-20261206-NVL-COCA-01', 1000.000
    UNION ALL SELECT 'KNL-01', 'KNL01-D-R01-S01-B3', 'NVL-CO2-01', 'DEMO-NVL-20261206-NVL-CO2-01', 50.000
    UNION ALL SELECT 'KNL-02', 'KNL02-D-R01-S01-B3', 'NVL-CO2-01', 'DEMO-NVL-20261206-NVL-CO2-01', 50.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B3', 'NVL-CO2-01', 'DEMO-NVL-20261206-NVL-CO2-01', 50.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B3', 'NVL-CO2-01', 'DEMO-NVL-20261206-NVL-CO2-01', 50.000
    UNION ALL SELECT 'KNL-01', 'KNL01-D-R01-S01-B4', 'BB-PET-01', 'DEMO-NVL-20261206-BB-PET-01', 10000.000
    UNION ALL SELECT 'KNL-02', 'KNL02-D-R01-S01-B4', 'BB-PET-01', 'DEMO-NVL-20261206-BB-PET-01', 10000.000
    UNION ALL SELECT 'KNL-03', 'KNL03-D-R01-S01-B4', 'BB-PET-01', 'DEMO-NVL-20261206-BB-PET-01', 10000.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B4', 'BB-PET-01', 'DEMO-NVL-20261206-BB-PET-01', 9500.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B4', 'BB-PET-01', 'DEMO-NVL-20261206-BB-PET-01', 10000.000
    UNION ALL SELECT 'KNL-01', 'KNL01-D-R01-S01-B6', 'NVL-GLUCOSE-02', 'DEMO-NVL-20261206-NVL-GLUCOSE-02', 100.000
    UNION ALL SELECT 'KNL-02', 'KNL02-D-R01-S01-B6', 'NVL-GLUCOSE-02', 'DEMO-NVL-20261206-NVL-GLUCOSE-02', 1000.000
    UNION ALL SELECT 'KNL-03', 'KNL03-D-R01-S01-B6', 'NVL-GLUCOSE-02', 'DEMO-NVL-20261206-NVL-GLUCOSE-02', 1000.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B6', 'NVL-GLUCOSE-02', 'DEMO-NVL-20261206-NVL-GLUCOSE-02', 1000.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B6', 'NVL-GLUCOSE-02', 'DEMO-NVL-20261206-NVL-GLUCOSE-02', 1000.000
    UNION ALL SELECT 'KNL-01', 'KNL01-D-R01-S01-B7', 'NVL-FLAVOR-02', 'DEMO-NVL-20261206-NVL-FLAVOR-02', 1000.000
    UNION ALL SELECT 'KNL-03', 'KNL03-D-R01-S01-B7', 'NVL-FLAVOR-02', 'DEMO-NVL-20261206-NVL-FLAVOR-02', 1000.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B7', 'NVL-FLAVOR-02', 'DEMO-NVL-20261206-NVL-FLAVOR-02', 1000.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B7', 'NVL-FLAVOR-02', 'DEMO-NVL-20261206-NVL-FLAVOR-02', 1000.000
    UNION ALL SELECT 'KNL-01', 'KNL01-D-R01-S01-B8', 'NVL-CITRIC-02', 'DEMO-NVL-20261206-NVL-CITRIC-02', 1000.000
    UNION ALL SELECT 'KNL-02', 'KNL02-D-R01-S01-B8', 'NVL-CITRIC-02', 'DEMO-NVL-20261206-NVL-CITRIC-02', 1000.000
    UNION ALL SELECT 'KNL-03', 'KNL03-D-R01-S01-B8', 'NVL-CITRIC-02', 'DEMO-NVL-20261206-NVL-CITRIC-02', 500.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B8', 'NVL-CITRIC-02', 'DEMO-NVL-20261206-NVL-CITRIC-02', 1000.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B8', 'NVL-CITRIC-02', 'DEMO-NVL-20261206-NVL-CITRIC-02', 1000.000
    UNION ALL SELECT 'KNL-01', 'KNL01-D-R01-S01-B9', 'BB-CAP-02', 'DEMO-NVL-20261206-BB-CAP-02', 10000.000
    UNION ALL SELECT 'KNL-02', 'KNL02-D-R01-S01-B9', 'BB-CAP-02', 'DEMO-NVL-20261206-BB-CAP-02', 10000.000
    UNION ALL SELECT 'KNL-03', 'KNL03-D-R01-S01-B9', 'BB-CAP-02', 'DEMO-NVL-20261206-BB-CAP-02', 10000.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B9', 'BB-CAP-02', 'DEMO-NVL-20261206-BB-CAP-02', 6000.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B9', 'BB-CAP-02', 'DEMO-NVL-20261206-BB-CAP-02', 10000.000
    UNION ALL SELECT 'KNL-01', 'KNL01-D-R01-S01-B10', 'BB-LABEL-03', 'DEMO-NVL-20261206-BB-LABEL-03', 9000.000
    UNION ALL SELECT 'KNL-02', 'KNL02-D-R01-S01-B10', 'BB-LABEL-03', 'DEMO-NVL-20261206-BB-LABEL-03', 10000.000
    UNION ALL SELECT 'KNL-03', 'KNL03-D-R01-S01-B10', 'BB-LABEL-03', 'DEMO-NVL-20261206-BB-LABEL-03', 10000.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B10', 'BB-LABEL-03', 'DEMO-NVL-20261206-BB-LABEL-03', 10000.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B10', 'BB-LABEL-03', 'DEMO-NVL-20261206-BB-LABEL-03', 9600.000
    UNION ALL SELECT 'KNL-01', 'KNL01-D-R01-S01-B11', 'BB-SHRINK-04', 'DEMO-NVL-20261206-BB-SHRINK-04', 10000.000
    UNION ALL SELECT 'KNL-02', 'KNL02-D-R01-S01-B11', 'BB-SHRINK-04', 'DEMO-NVL-20261206-BB-SHRINK-04', 10000.000
    UNION ALL SELECT 'KNL-03', 'KNL03-D-R01-S01-B11', 'BB-SHRINK-04', 'DEMO-NVL-20261206-BB-SHRINK-04', 10000.000
    UNION ALL SELECT 'KNL-04', 'KNL04-D-R01-S01-B11', 'BB-SHRINK-04', 'DEMO-NVL-20261206-BB-SHRINK-04', 10000.000
    UNION ALL SELECT 'KNL-05', 'KNL05-D-R01-S01-B11', 'BB-SHRINK-04', 'DEMO-NVL-20261206-BB-SHRINK-04', 9300.000
) AS src
INNER JOIN `warehouses` wh ON wh.`code` = src.`wh_code`
INNER JOIN `warehouse_locations` loc ON loc.`location_code` = src.`location_code`
INNER JOIN `products` p ON p.`sku` = src.`sku`
INNER JOIN `product_lots` lot ON lot.`product_id` = p.`id` AND lot.`lot_number` = src.`lot_number`;

INSERT INTO `stock_movements` (
    `movement_type`, `warehouse_id`, `location_id`, `product_id`, `lot_id`,
    `quantity_delta`, `quantity_before`, `quantity_after`,
    `reference_type`, `reference_id`, `reference_code`, `created_by`, `notes`
)
SELECT
    'ADJUSTMENT', i.`warehouse_id`, i.`location_id`, i.`product_id`, i.`lot_id`,
    i.`quantity`, 0.000, i.`quantity`,
    'DEMO_SEED', i.`id`, 'DEMO-NVL-20261206', NULL, 'Bổ sung dữ liệu tồn kho mẫu phục vụ demo'
FROM `inventory` i
INNER JOIN `product_lots` l ON l.`id` = i.`lot_id`
WHERE l.`lot_number` LIKE 'DEMO-NVL-20261206-%'
  AND NOT EXISTS (
      SELECT 1
      FROM `stock_movements` sm
      WHERE sm.`reference_type` = 'DEMO_SEED'
        AND sm.`reference_code` = 'DEMO-NVL-20261206'
        AND sm.`warehouse_id` = i.`warehouse_id`
        AND sm.`location_id` = i.`location_id`
        AND sm.`product_id` = i.`product_id`
        AND sm.`lot_id` = i.`lot_id`
  );
