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