-- ==============================================================================
-- NÂNG CẤP & HOÀN THIỆN CSDL HIỆN HÀNH `quanlykhohang_db` (IDEMPOTENT)
-- Chạy an toàn trên database đang có dữ liệu mà không làm mất dữ liệu cũ
-- ==============================================================================
USE `quanlykhohang_db`;

-- 1. Bổ sung cột cho bảng users
ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `employee_code` VARCHAR(20) NULL AFTER `role_id`,
    ADD COLUMN IF NOT EXISTS `account_code` VARCHAR(20) NULL AFTER `employee_code`;

UPDATE `users`
SET `employee_code` = CONCAT('NV26', LPAD(`role_id`, 2, '0'), LPAD(`id`, 4, '0')),
    `account_code`  = CONCAT('TK26', LPAD(`id`, 4, '0'))
WHERE `employee_code` IS NULL OR `account_code` IS NULL;

-- 2. Bổ sung khóa kiểm kê trên kho & trạng thái vị trí lưu trữ
ALTER TABLE `warehouses`
    ADD COLUMN IF NOT EXISTS `is_audit_locked` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`;

ALTER TABLE `warehouse_locations`
    ADD COLUMN IF NOT EXISTS `status` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_occupied`;

INSERT IGNORE INTO `warehouse_locations` (`warehouse_id`, `zone_id`, `location_code`, `aisle`, `rack`, `shelf`, `bin`, `max_weight_kg`, `is_occupied`, `status`) VALUES
(6, 3, 'KTP01-B-R05-S01-B02', 'B', 'R05', 'S01', 'B02', 3000.00, 0, 1),
(7, NULL, 'KTP02-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 3000.00, 0, 1),
(8, NULL, 'KTP03-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 3000.00, 0, 1),
(9, NULL, 'KTP04-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 1500.00, 0, 1),
(10, NULL, 'KTP05-A-R01-S01-B01', 'A', 'R01', 'S01', 'B01', 3000.00, 0, 1),
(11, 4, 'KHL01-ERR-R01-S01-B01', 'ERR', 'R01', 'S01', 'B01', 1500.00, 0, 1);

-- 3. Bổ sung trường giá vốn trên product_lots và thành phẩm lon 330ml
ALTER TABLE `product_lots`
    ADD COLUMN IF NOT EXISTS `unit_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `expiry_date`;

ALTER TABLE `product_lots`
    MODIFY COLUMN `qc_status` ENUM('PENDING', 'PASSED', 'REJECTED') NOT NULL DEFAULT 'PENDING';

UPDATE `product_lots` l
INNER JOIN `products` p ON p.`id` = l.`product_id`
SET l.`unit_cost` = p.`cost_price`
WHERE l.`unit_cost` = 0;

INSERT IGNORE INTO `products` (`sku`, `barcode`, `name`, `category_id`, `unit`, `type`, `min_stock`, `max_stock`, `cost_price`, `sale_price`, `status`) VALUES
('TP-COCA-330', '893600001202', 'Coca-Cola Original 330 ml (thùng 24 lon)', 5, 'Thùng', 'FINISHED_GOODS', 80, 2500, 95000.00, 138000.00, 'ACTIVE');
UPDATE `products`
SET `name` = 'Coca-Cola Original 330 ml (thùng 24 lon)'
WHERE `sku` = 'TP-COCA-330';

-- 4. Deduplicate BOM rows in place. Keep the oldest row and preserve the
-- greatest configured quantity; this avoids rebuilding the table or its FKs.
UPDATE `production_bom` b
INNER JOIN (
    SELECT `product_id`, `material_id`, MAX(`quantity_per_unit`) AS `quantity_per_unit`
    FROM `production_bom`
    GROUP BY `product_id`, `material_id`
) d ON d.`product_id` = b.`product_id` AND d.`material_id` = b.`material_id`
SET b.`quantity_per_unit` = d.`quantity_per_unit`;
DELETE duplicate_row
FROM `production_bom` duplicate_row
INNER JOIN `production_bom` keeper
    ON keeper.`product_id` = duplicate_row.`product_id`
   AND keeper.`material_id` = duplicate_row.`material_id`
   AND keeper.`id` < duplicate_row.`id`;

SET @bom_unique_exists := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'production_bom'
      AND index_name = 'uq_product_material'
);
SET @bom_unique_ddl := IF(
    @bom_unique_exists = 0,
    'ALTER TABLE `production_bom` ADD UNIQUE KEY `uq_product_material` (`product_id`, `material_id`)',
    'SELECT 1'
);
PREPARE bom_unique_stmt FROM @bom_unique_ddl;
EXECUTE bom_unique_stmt;
DEALLOCATE PREPARE bom_unique_stmt;

-- 5. Bổ sung cột cho production_plans & material_requests
ALTER TABLE `production_plans`
    ADD COLUMN IF NOT EXISTS `completed_quantity` INT NOT NULL DEFAULT 0 AFTER `planned_quantity`;

ALTER TABLE `material_requests`
    ADD COLUMN IF NOT EXISTS `workshop_id` INT NULL AFTER `production_plan_id`,
    ADD COLUMN IF NOT EXISTS `approved_warehouse_id` INT NULL AFTER `status`,
    ADD COLUMN IF NOT EXISTS `approved_by` INT NULL AFTER `approved_warehouse_id`,
    ADD COLUMN IF NOT EXISTS `approved_at` DATETIME NULL AFTER `approved_by`,
    ADD COLUMN IF NOT EXISTS `rejection_reason` TEXT NULL AFTER `approved_at`;

-- 6. Bổ sung cột cho qc_requests & qc_criteria cho toàn bộ sản phẩm
ALTER TABLE `qc_requests`
    ADD COLUMN IF NOT EXISTS `request_type` ENUM('INCOMING_MATERIAL', 'PRODUCTION_OUTPUT', 'CUSTOMER_RETURN') NOT NULL DEFAULT 'INCOMING_MATERIAL' AFTER `request_code`,
    ADD COLUMN IF NOT EXISTS `reference_code` VARCHAR(50) NULL AFTER `request_type`,
    ADD COLUMN IF NOT EXISTS `expected_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0 AFTER `lot_id`,
    ADD COLUMN IF NOT EXISTS `requested_by` INT NULL AFTER `status`;

ALTER TABLE `qc_requests`
    MODIFY COLUMN `expected_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0;

INSERT IGNORE INTO `qc_criteria` (`product_id`, `criterion_name`)
SELECT id, 'Ngoại quan' FROM `products`;
INSERT IGNORE INTO `qc_criteria` (`product_id`, `criterion_name`)
SELECT id, 'Chất lượng theo quy cách' FROM `products`;
INSERT IGNORE INTO `qc_criteria` (`product_id`, `criterion_name`)
SELECT id, 'Bao bì / tình trạng bảo quản' FROM `products`;

-- 7. Chuẩn hóa raw_material_inbound_requests
ALTER TABLE `raw_material_inbound_requests`
    MODIFY COLUMN `warehouse_id` INT NULL,
    MODIFY COLUMN `assigned_by` INT NULL,
    MODIFY COLUMN `status` ENUM('PENDING_APPROVAL', 'WAITING_RECEIPT', 'RECEIPT_CREATED', 'RECEIVED', 'REJECTED', 'CANCELLED') NOT NULL DEFAULT 'PENDING_APPROVAL',
    ADD COLUMN IF NOT EXISTS `notes` TEXT NULL AFTER `status`;

UPDATE `raw_material_inbound_requests`
SET `status` = 'WAITING_RECEIPT'
WHERE `status` = '' OR `status` IS NULL;

-- 8. Bảng Yêu cầu nhập thành phẩm từ Xưởng (FR-08)
CREATE TABLE IF NOT EXISTS `finished_goods_inbound_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `request_code` VARCHAR(50) NOT NULL UNIQUE,
    `production_plan_id` INT NOT NULL,
    `workshop_id` INT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `requested_quantity` INT NOT NULL,
    `qc_inspection_id` INT NULL,
    `warehouse_id` INT NULL,
    `assigned_by` INT NULL,
    `status` ENUM('WAITING_QC', 'PENDING_APPROVAL', 'WAITING_RECEIPT', 'RECEIPT_CREATED', 'REJECTED', 'CANCELLED') NOT NULL DEFAULT 'WAITING_QC',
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

-- 9. Bảng Đơn bán hàng (FR-09)
CREATE TABLE IF NOT EXISTS `sales_orders` (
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

CREATE TABLE IF NOT EXISTS `sales_order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sales_order_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `ordered_qty` INT NOT NULL,
    `shipped_qty` INT NOT NULL DEFAULT 0,
    `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `sales_orders` (`id`, `order_code`, `customer_id`, `created_by`, `order_date`, `delivery_date`, `status`, `approved_warehouse_id`, `approved_by`, `approved_at`, `total_amount`, `notes`) VALUES
(1, 'DH-2026-12-001', 1, 9, '2026-12-01', '2026-12-05', 'APPROVED', 6, 3, NOW(), 14400000.00, 'Đơn hàng giao nhà phân phối miền Nam - đã chỉ định kho KTP-01');

INSERT IGNORE INTO `sales_order_items` (`id`, `sales_order_id`, `product_id`, `ordered_qty`, `shipped_qty`, `unit_price`) VALUES
(1, 1, 5, 120, 0, 120000.00);

-- 10. Bảng Chi tiết điều chuyển nội bộ (FR-10)
CREATE TABLE IF NOT EXISTS `stock_transfer_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `transfer_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `from_location_id` INT NOT NULL,
    `to_location_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    FOREIGN KEY (`transfer_id`) REFERENCES `stock_transfers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots`(`id`),
    FOREIGN KEY (`from_location_id`) REFERENCES `warehouse_locations`(`id`),
    FOREIGN KEY (`to_location_id`) REFERENCES `warehouse_locations`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Immutable movements used by issue/transfer workflows and stock-card reports.
CREATE TABLE IF NOT EXISTS `stock_movements` (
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

-- Preserve fractional units (e.g. kg/litre) across stock, movement, receipt,
-- issue, transfer and count records. DECIMAL widening does not round existing
-- integer quantities.
ALTER TABLE `inventory`
    MODIFY COLUMN `quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    MODIFY COLUMN `reserved_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0;
ALTER TABLE `stock_receipt_items`
    MODIFY COLUMN `quantity` DECIMAL(18,3) NOT NULL;
ALTER TABLE `stock_issue_items`
    MODIFY COLUMN `requested_quantity` DECIMAL(18,3) NOT NULL,
    MODIFY COLUMN `actual_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0;
ALTER TABLE `stock_transfer_items`
    MODIFY COLUMN `quantity` DECIMAL(18,3) NOT NULL;
ALTER TABLE `po_items`
    MODIFY COLUMN `ordered_qty` DECIMAL(18,3) NOT NULL,
    MODIFY COLUMN `received_qty` DECIMAL(18,3) NOT NULL DEFAULT 0;
ALTER TABLE `qc_inspections`
    MODIFY COLUMN `passed_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    MODIFY COLUMN `rejected_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0;
ALTER TABLE `raw_material_qc_lot_details`
    MODIFY COLUMN `delivered_qty` DECIMAL(18,3) NOT NULL DEFAULT 0,
    MODIFY COLUMN `passed_qty` DECIMAL(18,3) NOT NULL DEFAULT 0,
    MODIFY COLUMN `rejected_qty` DECIMAL(18,3) NOT NULL DEFAULT 0;
ALTER TABLE `finished_goods_inbound_requests`
    MODIFY COLUMN `requested_quantity` DECIMAL(18,3) NOT NULL,
    MODIFY COLUMN `status` ENUM('WAITING_QC', 'PENDING_APPROVAL', 'WAITING_RECEIPT', 'RECEIPT_CREATED', 'RECEIVED', 'REJECTED', 'CANCELLED') NOT NULL DEFAULT 'WAITING_QC';
ALTER TABLE `inventory_audit_items`
    MODIFY COLUMN `lot_id` INT NULL,
    MODIFY COLUMN `system_quantity` DECIMAL(18,3) NOT NULL,
    MODIFY COLUMN `actual_quantity` DECIMAL(18,3) NULL,
    MODIFY COLUMN `difference` DECIMAL(18,3) GENERATED ALWAYS AS (`actual_quantity` - `system_quantity`) STORED;
ALTER TABLE `inventory_adjustments`
    MODIFY COLUMN `quantity_before` DECIMAL(18,3) NOT NULL,
    MODIFY COLUMN `quantity_after` DECIMAL(18,3) NOT NULL,
    MODIFY COLUMN `quantity_delta` DECIMAL(18,3) NOT NULL;

-- 11. Bảng Hàng lỗi, hư hỏng, hết hạn & Hàng trả về (FR-11)
CREATE TABLE IF NOT EXISTS `defective_returns` (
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

ALTER TABLE `defective_returns`
    MODIFY COLUMN `disposition` ENUM('PENDING_QC', 'RETURN_TO_SUPPLIER', 'REWORK_WORKSHOP', 'RESTOCK_GOODS', 'MOVE_TO_DEFECTIVE', 'DISPOSED', 'MULTIPLE') NOT NULL DEFAULT 'PENDING_QC';
ALTER TABLE `stock_transfers`
    ADD COLUMN IF NOT EXISTS `defective_return_id` INT NULL AFTER `approved_by`;
ALTER TABLE `stock_issues`
    ADD COLUMN IF NOT EXISTS `defective_return_id` INT NULL AFTER `approved_by`,
    ADD COLUMN IF NOT EXISTS `defective_disposition` ENUM('RETURN_TO_SUPPLIER', 'REWORK_WORKSHOP', 'DISPOSED') NULL AFTER `defective_return_id`;

CREATE TABLE IF NOT EXISTS `defective_return_dispositions` (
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

-- 12. Đợt kiểm kê, điều chỉnh tồn & báo cáo kiểm kê tổng hợp (FR-15)
CREATE TABLE IF NOT EXISTS `audit_batches` (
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

INSERT IGNORE INTO `audit_batches` (`id`, `batch_code`, `title`, `audit_type`, `start_date`, `end_date`, `approval_deadline`, `status`, `created_by`, `notes`) VALUES
(1, 'DOT-KK-2026-Q4', 'Đợt kiểm kê định kỳ Quý 4/2026', 'PERIODIC', '2026-11-01', '2026-12-15', '2026-12-20', 'IN_PROGRESS', 2, 'Đợt kiểm kê định kỳ toàn nhà máy');

ALTER TABLE `inventory_audits`
    ADD COLUMN IF NOT EXISTS `batch_id` INT NULL AFTER `id`,
    ADD COLUMN IF NOT EXISTS `locked_at` DATETIME NULL AFTER `audit_date`;

ALTER TABLE `inventory_audit_items`
    ADD COLUMN IF NOT EXISTS `item_condition` ENUM('NORMAL', 'DAMAGED', 'EXPIRED', 'UNIDENTIFIED') NOT NULL DEFAULT 'NORMAL' AFTER `difference`;

CREATE TABLE IF NOT EXISTS `inventory_adjustments` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `adjustment_code` VARCHAR(50) NOT NULL UNIQUE,
    `audit_id` INT NULL,
    `warehouse_id` INT NOT NULL,
    `location_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `adjustment_type` ENUM('INCREASE', 'DECREASE', 'REVALUE') NOT NULL,
    `quantity_before` INT NOT NULL,
    `quantity_after` INT NOT NULL,
    `quantity_delta` INT NOT NULL,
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

CREATE TABLE IF NOT EXISTS `audit_reports` (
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

-- 13. Bảng lịch sử trạng thái phiếu yêu cầu (FR-19) & cập nhật thông báo
ALTER TABLE `in_app_notifications`
    MODIFY COLUMN `audit_id` INT NULL,
    ADD COLUMN IF NOT EXISTS `is_read` TINYINT(1) NOT NULL DEFAULT 0 AFTER `message`;

CREATE TABLE IF NOT EXISTS `request_status_history` (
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
