UPDATE warehouses
SET name = CASE code
    WHEN 'KNL-01' THEN 'Kho nguyên liệu 01'
    WHEN 'KNL-02' THEN 'Kho nguyên liệu 02'
    WHEN 'KNL-03' THEN 'Kho nguyên liệu 03'
    WHEN 'KNL-04' THEN 'Kho nguyên liệu 04'
    WHEN 'KNL-05' THEN 'Kho nguyên liệu 05'
    WHEN 'KTP-01' THEN 'Kho thành phẩm 01'
    WHEN 'KTP-02' THEN 'Kho thành phẩm 02'
    WHEN 'KTP-03' THEN 'Kho thành phẩm 03'
    WHEN 'KTP-04' THEN 'Kho thành phẩm 04'
    WHEN 'KTP-05' THEN 'Kho thành phẩm 05'
    WHEN 'KHL-01' THEN 'Kho cách ly hàng lỗi & hàng trả về'
    ELSE name
END
WHERE code IN (
    'KNL-01', 'KNL-02', 'KNL-03',
    'KNL-04', 'KNL-05',
    'KTP-01', 'KTP-02', 'KTP-03',
    'KTP-04', 'KTP-05',
    'KHL-01'
);