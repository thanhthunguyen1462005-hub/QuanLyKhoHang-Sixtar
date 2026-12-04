USE `quanlykhohang_db`;

START TRANSACTION;

INSERT INTO `inventory_audits`
    (`audit_code`, `warehouse_id`, `title`, `audit_date`, `created_by`, `verified_by`, `status`, `notes`)
SELECT samples.`audit_code`, w.`id`, samples.`title`, CURRENT_DATE(),
       creator.`id`, verifier.`id`, 'WAITING_DIRECTOR', 'Biên bản đã được Quản lý kho xác minh.'
FROM (
    SELECT 'KK-2026-11-05' AS `audit_code`, 'KNL-01' AS `warehouse_code`,
           'Kiểm kê nắp chai nhựa thực phẩm' AS `title`
    UNION ALL
    SELECT 'KK-2026-11-06', 'KNL-01', 'Kiểm kê siro glucose thực phẩm'
    UNION ALL
    SELECT 'KK-2026-11-07', 'KNL-02', 'Kiểm kê màng co đóng gói'
    UNION ALL
    SELECT 'KK-2026-11-08', 'KNL-02', 'Kiểm kê nước cốt Coca-Cola'
    UNION ALL
    SELECT 'KK-2026-11-09', 'KNL-03', 'Kiểm kê axit citric thực phẩm'
) samples
INNER JOIN `warehouses` w ON w.`code` = samples.`warehouse_code`
INNER JOIN `users` creator ON creator.`username` = 'thukho'
INNER JOIN `users` verifier ON verifier.`username` = 'quanlykho'
WHERE NOT EXISTS (
    SELECT 1 FROM `inventory_audits` a WHERE a.`audit_code` = samples.`audit_code`
);

INSERT INTO `inventory_audit_items`
    (`audit_id`, `product_id`, `lot_id`, `location_id`, `system_quantity`, `actual_quantity`,
     `discrepancy_reason`, `recommended_action`)
SELECT a.`id`, p.`id`, l.`id`, wl.`id`, i.`quantity`,
       i.`quantity` + samples.`quantity_delta`,
       samples.`discrepancy_reason`, samples.`recommended_action`
FROM (
    SELECT 'KK-2026-11-05' AS `audit_code`, 'KNL-01' AS `warehouse_code`,
           'BB-CAP-02' AS `product_sku`, 'LOT-CHO-NHAP-008' AS `lot_number`,
           'KNL-01-VT-016' AS `location_code`, -2 AS `quantity_delta`,
           'Phát hiện thiếu 2 nắp chai khi kiểm đếm thực tế.' AS `discrepancy_reason`,
           'Điều chỉnh giảm 2 cái sau khi được phê duyệt.' AS `recommended_action`
    UNION ALL
    SELECT 'KK-2026-11-06', 'KNL-01', 'NVL-GLUCOSE-02', 'LOT-DEMO-GLUCOSE-002',
           'KNL01-A-R01-S01-B01', 0,
           'Số lượng thực tế khớp với số liệu trên sổ sách.',
           'Giữ nguyên tồn kho sau khi được phê duyệt.'
    UNION ALL
    SELECT 'KK-2026-11-07', 'KNL-02', 'BB-SHRINK-04', 'LOT-CHO-NHAP-010',
           'KNL02-A-R01-S01-B01', 3,
           'Phát hiện thừa 3 màng co tại vị trí lưu trữ.',
           'Điều chỉnh tăng 3 cái sau khi được phê duyệt.'
    UNION ALL
    SELECT 'KK-2026-11-08', 'KNL-02', 'NVL-COCA-01', 'LOT-CONC-2026-044',
           'KNL02-A-R01-S01-B01', -1,
           'Phát hiện thiếu 1 Kg nước cốt khi đối chiếu.',
           'Điều chỉnh giảm 1 Kg sau khi được phê duyệt.'
    UNION ALL
    SELECT 'KK-2026-11-09', 'KNL-03', 'NVL-CITRIC-02', 'LOT-DEMO-CITRIC-006',
           'KNL03-A-R01-B03', 2,
           'Phát hiện thừa 2 Kg axit citric tại vị trí lưu trữ.',
           'Điều chỉnh tăng 2 Kg sau khi được phê duyệt.'
) samples
INNER JOIN `inventory_audits` a ON a.`audit_code` = samples.`audit_code`
INNER JOIN `warehouses` w ON w.`code` = samples.`warehouse_code` AND w.`id` = a.`warehouse_id`
INNER JOIN `products` p ON p.`sku` = samples.`product_sku`
INNER JOIN `product_lots` l ON l.`product_id` = p.`id` AND l.`lot_number` = samples.`lot_number`
INNER JOIN `warehouse_locations` wl
    ON wl.`warehouse_id` = w.`id` AND wl.`location_code` = samples.`location_code`
INNER JOIN `inventory` i
    ON i.`warehouse_id` = w.`id`
   AND i.`location_id` = wl.`id`
   AND i.`product_id` = p.`id`
   AND i.`lot_id` = l.`id`
WHERE NOT EXISTS (
    SELECT 1 FROM `inventory_audit_items` ai WHERE ai.`audit_id` = a.`id`
);

COMMIT;
