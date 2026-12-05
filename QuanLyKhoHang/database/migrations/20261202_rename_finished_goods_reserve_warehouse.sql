-- Finished goods warehouses are physical locations, not order/QC statuses.
-- Safe to rerun; this only updates warehouse and zone descriptions.
START TRANSACTION;

UPDATE warehouses
SET name = CONCAT('Kho thành phẩm ', LPAD(CAST(SUBSTRING(code, 5) AS UNSIGNED), 2, '0')),
    location_description = CONCAT('Khu vực kho thành phẩm ', LPAD(CAST(SUBSTRING(code, 5) AS UNSIGNED), 2, '0'))
WHERE code IN ('KTP-01', 'KTP-02', 'KTP-03', 'KTP-04', 'KTP-05');

UPDATE warehouse_zones z
INNER JOIN warehouses w ON w.id = z.warehouse_id
SET z.zone_name = CONCAT('Khu lưu trữ thành phẩm ', LPAD(CAST(SUBSTRING(w.code, 5) AS UNSIGNED), 2, '0'))
WHERE w.code IN ('KTP-01', 'KTP-02', 'KTP-03', 'KTP-04', 'KTP-05');

COMMIT;
