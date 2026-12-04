USE `quanlykhohang_db`;

UPDATE `inventory_audits`
SET `title` = CASE `audit_code`
    WHEN 'TEST-UI-REJECT-2026-11' THEN 'Kiểm kê nguyên liệu đường tinh luyện và siro'
    WHEN 'TEST-UI-APPROVE-2026-11' THEN 'Kiểm kê thành phẩm Coca-Cola chai PET'
END
WHERE `audit_code` IN (
    'TEST-UI-REJECT-2026-11',
    'TEST-UI-APPROVE-2026-11'
);
