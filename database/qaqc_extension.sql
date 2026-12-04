-- QA/QC extension for an existing compatible WMS database.
-- Back up first. For a complete legacy upgrade, use the reviewed full WMS
-- migration instead; this file only prepares the QA/QC tables and fields.
USE `quanlykhohang_db`;

CREATE TABLE IF NOT EXISTS `qc_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `request_code` VARCHAR(50) NOT NULL UNIQUE,
    `lot_id` INT NOT NULL,
    `status` ENUM('PENDING', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `qc_requests`
    ADD COLUMN IF NOT EXISTS `request_type` ENUM('INCOMING_MATERIAL', 'PRODUCTION_OUTPUT', 'CUSTOMER_RETURN') NOT NULL DEFAULT 'INCOMING_MATERIAL' AFTER `request_code`,
    ADD COLUMN IF NOT EXISTS `reference_code` VARCHAR(50) NULL AFTER `request_type`,
    ADD COLUMN IF NOT EXISTS `expected_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0 AFTER `lot_id`,
    ADD COLUMN IF NOT EXISTS `requested_by` INT NULL AFTER `status`;

ALTER TABLE `qc_inspections`
    MODIFY COLUMN `passed_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    MODIFY COLUMN `rejected_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `approval_status` ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'APPROVED';

CREATE TABLE IF NOT EXISTS `qc_criteria` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `criterion_name` VARCHAR(150) NOT NULL,
    `is_required` TINYINT(1) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY `uq_qc_criterion` (`product_id`, `criterion_name`),
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qc_criterion_results` (
    `inspection_id` INT NOT NULL,
    `criterion_id` INT NOT NULL,
    `result` ENUM('PASSED', 'REJECTED') NOT NULL,
    `notes` VARCHAR(500) NULL,
    PRIMARY KEY (`inspection_id`, `criterion_id`),
    FOREIGN KEY (`inspection_id`) REFERENCES `qc_inspections` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`criterion_id`) REFERENCES `qc_criteria` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qc_request_inspections` (
    `request_id` INT NOT NULL PRIMARY KEY,
    `inspection_id` INT NOT NULL UNIQUE,
    FOREIGN KEY (`request_id`) REFERENCES `qc_requests` (`id`),
    FOREIGN KEY (`inspection_id`) REFERENCES `qc_inspections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `raw_material_qc_lot_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `qc_inspection_id` INT NOT NULL,
    `lot_id` INT NOT NULL,
    `delivered_qty` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `passed_qty` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `rejected_qty` DECIMAL(18,3) NOT NULL DEFAULT 0,
    `qc_result` ENUM('PASSED', 'REJECTED', 'PARTIAL') NOT NULL,
    UNIQUE KEY `uq_qc_lot` (`qc_inspection_id`, `lot_id`),
    FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `qc_requests`
    (`request_code`, `lot_id`, `expected_quantity`)
SELECT CONCAT('YC-', l.`id`), l.`id`, 0
FROM `product_lots` l
INNER JOIN `products` p ON p.`id` = l.`product_id`
WHERE p.`type` = 'RAW_MATERIAL';

INSERT IGNORE INTO `qc_criteria` (`product_id`, `criterion_name`)
SELECT `id`, 'Ngoại quan' FROM `products`;
INSERT IGNORE INTO `qc_criteria` (`product_id`, `criterion_name`)
SELECT `id`, 'Chất lượng theo quy cách' FROM `products`;
INSERT IGNORE INTO `qc_criteria` (`product_id`, `criterion_name`)
SELECT `id`, 'Bao bì / tình trạng bảo quản' FROM `products`;
