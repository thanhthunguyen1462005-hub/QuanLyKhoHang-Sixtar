-- Links make-to-order production plans to approved sales orders and tracks
-- order-specific stock reservations without dedicating a warehouse per order.
USE `quanlykhohang_db`;

ALTER TABLE `production_plans`
    ADD COLUMN IF NOT EXISTS `order_code` VARCHAR(50) NULL AFTER `status`;

CREATE TABLE IF NOT EXISTS `sales_order_inventory_reservations` (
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

ALTER TABLE `stock_issue_items`
    ADD COLUMN IF NOT EXISTS `sales_order_reservation_id` BIGINT NULL AFTER `stock_issue_id`;

SET @reservation_fk_exists = (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'stock_issue_items'
      AND CONSTRAINT_NAME = 'fk_stock_issue_sales_order_reservation'
);
SET @reservation_fk_sql = IF(
    @reservation_fk_exists = 0,
    'ALTER TABLE `stock_issue_items`
       ADD CONSTRAINT `fk_stock_issue_sales_order_reservation`
       FOREIGN KEY (`sales_order_reservation_id`)
       REFERENCES `sales_order_inventory_reservations` (`id`) ON DELETE RESTRICT',
    'SELECT 1'
);
PREPARE reservation_fk_stmt FROM @reservation_fk_sql;
EXECUTE reservation_fk_stmt;
DEALLOCATE PREPARE reservation_fk_stmt;
