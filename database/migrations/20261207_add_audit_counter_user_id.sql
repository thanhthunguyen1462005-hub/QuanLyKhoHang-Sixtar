-- Migration: Bổ sung phân công người kiểm kê chéo cho biên bản kiểm kê (FR-15)
-- An toàn chạy lại nhiều lần (idempotent)

SET @col_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'inventory_audits'
      AND COLUMN_NAME = 'counter_user_id'
);

SET @sql_add_col := IF(
    @col_exists = 0,
    'ALTER TABLE `inventory_audits` ADD COLUMN `counter_user_id` INT NULL AFTER `created_by`',
    'SELECT 1'
);
PREPARE stmt FROM @sql_add_col;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_exists := (
    SELECT COUNT(*)
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'inventory_audits'
      AND COLUMN_NAME = 'counter_user_id'
      AND REFERENCED_TABLE_NAME = 'users'
);

SET @sql_add_fk := IF(
    @fk_exists = 0,
    'ALTER TABLE `inventory_audits` ADD CONSTRAINT `fk_inventory_audits_counter_user` FOREIGN KEY (`counter_user_id`) REFERENCES `users`(`id`)',
    'SELECT 1'
);
PREPARE stmt FROM @sql_add_fk;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
