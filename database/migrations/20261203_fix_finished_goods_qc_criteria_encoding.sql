USE `quanlykhohang_db`;
SET NAMES utf8mb4;

START TRANSACTION;

UPDATE `qc_criteria` AS c
JOIN `products` AS p ON p.`id` = c.`product_id`
SET c.`is_active` = 0
WHERE p.`type` = 'FINISHED_GOODS'
  AND HEX(c.`criterion_name`) IN (
      '4E676FC39FE29591C3AD69207175616E',
      '4368C39FE29591C39174206CC3A3E29691C39FE29597C3BA6E67207468656F207175792063E2949CC3AD6368',
      '42616F2062E2949CC2BC202F2074E2949CC2BC6E68207472C39FE29591C3AD6E672062C39FE29591C3BA6F207175C39FE29591C3BA6E'
  );

INSERT INTO `qc_criteria` (`product_id`, `criterion_name`, `is_required`, `is_active`)
SELECT p.`id`, criteria.`criterion_name`, 1, 1
FROM `products` AS p
CROSS JOIN (
    SELECT 'Ngoại quan & cảm quan' AS `criterion_name`
    UNION ALL SELECT 'Chất lượng theo quy cách kỹ thuật'
    UNION ALL SELECT 'Bao bì / điều kiện bảo quản'
) AS criteria
WHERE p.`type` = 'FINISHED_GOODS'
ON DUPLICATE KEY UPDATE
    `is_required` = VALUES(`is_required`),
    `is_active` = 1;

COMMIT;
