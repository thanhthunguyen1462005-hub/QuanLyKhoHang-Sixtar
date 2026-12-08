-- Fix reference_code mismatch on seeded production output QC request YC-QC-002
-- Aligns qc_requests.reference_code with finished_goods_inbound_requests.request_code (YCN-TP-2026-001)
-- Safe and idempotent to run on existing databases.

UPDATE `qc_requests` qr
JOIN `finished_goods_inbound_requests` fgi
  ON fgi.`request_code` = 'YCN-TP-2026-001'
 AND fgi.`lot_id` = qr.`lot_id`
SET qr.`reference_code` = fgi.`request_code`
WHERE qr.`request_code` = 'YC-QC-002'
  AND qr.`request_type` = 'PRODUCTION_OUTPUT'
  AND qr.`reference_code` = 'KHSX-20261201-002';
