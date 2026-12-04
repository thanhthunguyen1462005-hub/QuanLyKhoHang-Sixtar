USE `quanlykhohang_db`;

ALTER TABLE `qc_requests`
    MODIFY COLUMN `expected_quantity` DECIMAL(18,3) NOT NULL DEFAULT 0;
