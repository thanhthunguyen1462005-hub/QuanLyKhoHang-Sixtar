UPDATE workshops
SET workshop_name = CASE workshop_code
    WHEN 'PX01' THEN 'Phân xưởng 1'
    WHEN 'PX02' THEN 'Phân xưởng 2'
    WHEN 'PX03' THEN 'Phân xưởng 3'
    WHEN 'PX04' THEN 'Phân xưởng 4'
    WHEN 'PX05' THEN 'Phân xưởng 5'
END
WHERE workshop_code IN (
    'PX01', 'PX02', 'PX03', 'PX04', 'PX05'
);