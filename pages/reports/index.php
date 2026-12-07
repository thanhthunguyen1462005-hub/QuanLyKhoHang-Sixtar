<?php
/**
 * FR-17: Báo cáo quản trị từ số liệu kho và chứng từ đã lưu.
 */
$pageTitle = 'Báo Cáo Quản Trị';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('reports');

$today = new DateTimeImmutable('today');
$defaultFrom = $today->modify('first day of this month')->format('Y-m-d');
$defaultTo = $today->format('Y-m-d');
$dateFrom = is_string($_GET['from'] ?? null) ? $_GET['from'] : $defaultFrom;
$dateTo = is_string($_GET['to'] ?? null) ? $_GET['to'] : $defaultTo;
$reportType = is_string($_GET['report_type'] ?? null) ? $_GET['report_type'] : 'all';
$productIdInput = is_string($_GET['product_id'] ?? null) ? trim($_GET['product_id']) : '';
$selectedProductId = $productIdInput === ''
    ? null
    : filter_var($productIdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$exportFormat = is_string($_GET['format'] ?? null) ? $_GET['format'] : '';
$pageError = '';
$auditLogError = '';
$products = [];
$reportTypes = [
    'all' => 'Tổng hợp',
    'inventory' => 'Tồn kho',
    'movements' => 'Nhập - xuất',
    'audits' => 'Kiểm kê',
];
$report = [
    'summary' => null,
    'warehouse_rows' => [],
    'period' => null,
    'daily' => [],
    'period_movements' => [],
    'ledger' => [],
    'low_stock' => [],
    'expiring' => [],
    'overdue' => [],
    'top_products' => [],
];

if ($selectedProductId === false) {
    $pageError = 'Mặt hàng được chọn không hợp lệ.';
    $selectedProductId = null;
}
if (!in_array($exportFormat, ['', 'excel', 'pdf'], true)) {
    $pageError = 'Định dạng xuất báo cáo không hợp lệ.';
    $exportFormat = '';
}
if (!isset($reportTypes[$reportType])) {
    $pageError = 'Loại báo cáo không hợp lệ.';
    $reportType = 'all';
}

$parseDate = static function (string $value): ?DateTimeImmutable {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $date->format('Y-m-d') === $value
            ? $date
            : null;
};

$fromDate = $parseDate($dateFrom);
$toDate = $parseDate($dateTo);
if ($fromDate === null || $toDate === null || $fromDate > $toDate) {
    $pageError = 'Khoảng thời gian không hợp lệ. Hãy chọn ngày bắt đầu và ngày kết thúc hợp lệ.';
    $dateFrom = $defaultFrom;
    $dateTo = $defaultTo;
    $fromDate = $parseDate($dateFrom);
    $toDate = $parseDate($dateTo);
} elseif ($fromDate->diff($toDate)->days > 365) {
    $pageError = 'Khoảng thời gian báo cáo không được vượt quá 366 ngày.';
    $dateFrom = $defaultFrom;
    $dateTo = $defaultTo;
    $fromDate = $parseDate($dateFrom);
    $toDate = $parseDate($dateTo);
}

$pdo = Database::getConnection();
if ($pdo === null) {
    $pageError = 'Không thể kết nối cơ sở dữ liệu. Báo cáo cần MySQL đang hoạt động.';
} else {
    try {
        $products = $pdo->query(
            'SELECT id, sku, name FROM products ORDER BY sku, name'
        )->fetchAll();
        if ($selectedProductId !== null
            && !in_array((int) $selectedProductId, array_map('intval', array_column($products, 'id')), true)) {
            $pageError = 'Mặt hàng được chọn không tồn tại.';
            $selectedProductId = null;
        }
    } catch (Throwable $exception) {
        error_log('Executive report product lookup failed: ' . $exception->getMessage());
        $pageError = 'Không thể tải danh sách mặt hàng cho báo cáo.';
    }
}

$productIdSql = $selectedProductId === null ? null : (string) (int) $selectedProductId;
$productCondition = static function (string $column) use ($productIdSql): string {
    return $productIdSql === null ? '' : ' AND ' . $column . ' = ' . $productIdSql;
};

if ($pdo !== null && $pageError === '') {
    try {
        $receiptProductFilter = $productIdSql === null
            ? ''
            : ' AND EXISTS (SELECT 1 FROM stock_receipt_items filter_ri WHERE filter_ri.stock_receipt_id = r.id AND filter_ri.product_id = ' . $productIdSql . ')';
        $issueProductFilter = $productIdSql === null
            ? ''
            : ' AND EXISTS (SELECT 1 FROM stock_issue_items filter_ii WHERE filter_ii.stock_issue_id = si.id AND filter_ii.product_id = ' . $productIdSql . ')';
        $transferProductFilter = $productIdSql === null
            ? ''
            : ' AND EXISTS (SELECT 1 FROM stock_transfer_items filter_ti WHERE filter_ti.transfer_id = t.id AND filter_ti.product_id = ' . $productIdSql . ')';
        $auditProductFilter = $productIdSql === null
            ? ''
            : ' AND EXISTS (SELECT 1 FROM inventory_audit_items filter_ai WHERE filter_ai.audit_id = a.id AND filter_ai.product_id = ' . $productIdSql . ')';
        $pendingAuditProductFilter = $productIdSql === null
            ? ''
            : ' AND EXISTS (SELECT 1 FROM inventory_audit_items ai WHERE ai.audit_id = a.id AND ai.product_id = ' . $productIdSql . ')';

        $report['summary'] = $pdo->query(
            "SELECT
                (SELECT COUNT(*) FROM products WHERE status = 'ACTIVE'" . $productCondition('id') . ") AS active_skus,
                (SELECT COUNT(*) FROM inventory WHERE quantity > 0 AND warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))" . $productCondition('product_id') . ") AS stock_positions,
                (SELECT COALESCE(SUM(i.quantity * p.cost_price), 0)
                 FROM inventory i INNER JOIN products p ON p.id = i.product_id
                 WHERE i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))" . $productCondition('i.product_id') . ") AS inventory_value,
                (SELECT COUNT(*) FROM (
                    SELECT p.id
                    FROM products p
                    LEFT JOIN inventory i ON i.product_id = p.id AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> 'DEFECTIVE_RETURN' AND status = 'ACTIVE' AND is_audit_locked = 0) AND i.lot_id IN (SELECT id FROM product_lots WHERE qc_status = 'PASSED' AND expiry_date >= CURDATE())
                    WHERE p.status = 'ACTIVE'" . $productCondition('p.id') . "
                    GROUP BY p.id, p.min_stock
                    HAVING COALESCE(SUM(i.quantity - i.reserved_quantity), 0) < p.min_stock
                ) low_stock_products) AS low_stock_skus,
                (SELECT COUNT(*) FROM (
                    SELECT l.id
                    FROM product_lots l
                    INNER JOIN inventory i ON i.lot_id = l.id AND i.quantity > 0 AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))
                    WHERE l.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)" . $productCondition('l.product_id') . "
                    GROUP BY l.id
                ) expiring_lots) AS expiring_lots,
                (SELECT COUNT(DISTINCT l.id)
                 FROM product_lots l
                 INNER JOIN inventory i ON i.lot_id = l.id AND i.quantity > 0 AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))
                 WHERE l.expiry_date < CURDATE()" . $productCondition('l.product_id') . ") AS overdue_lots,
                (SELECT COUNT(*) FROM inventory_audits a
                 WHERE a.status = 'WAITING_DIRECTOR'" . $pendingAuditProductFilter . ") AS pending_audits"
        )->fetch();

        $report['warehouse_rows'] = $pdo->query(
            'SELECT w.code, w.name,
                    COUNT(DISTINCT CASE WHEN i.quantity > 0 THEN i.id END) AS stock_positions,
                    COUNT(DISTINCT CASE WHEN i.quantity > 0 THEN i.product_id END) AS sku_count,
                    COALESCE(SUM(i.quantity * p.cost_price), 0) AS stock_value
             FROM warehouses w
             LEFT JOIN inventory i ON i.warehouse_id = w.id AND w.type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78)' . $productCondition('i.product_id') . '
             LEFT JOIN products p ON p.id = i.product_id
             GROUP BY w.id, w.code, w.name
             ORDER BY w.code'
        )->fetchAll();

        $periodQuery = $pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM stock_receipts r
                 WHERE r.status = 'RECEIVED' AND COALESCE(r.receipt_date, r.created_at) >= :receipt_from
                   AND COALESCE(r.receipt_date, r.created_at) < DATE_ADD(:receipt_to, INTERVAL 1 DAY)" . $receiptProductFilter . ") AS received_documents,
                (SELECT COUNT(*) FROM stock_issues si
                 WHERE si.status = 'ISSUED' AND COALESCE(si.issue_date, si.created_at) >= :issue_from
                   AND COALESCE(si.issue_date, si.created_at) < DATE_ADD(:issue_to, INTERVAL 1 DAY)" . $issueProductFilter . ") AS issued_documents,
                (SELECT COUNT(*) FROM stock_transfers t
                 WHERE t.status = 'COMPLETED' AND COALESCE(t.transfer_date, t.created_at) >= :transfer_from
                   AND COALESCE(t.transfer_date, t.created_at) < DATE_ADD(:transfer_to, INTERVAL 1 DAY)" . $transferProductFilter . ") AS completed_transfers,
                (SELECT COUNT(*) FROM inventory_audits a
                 WHERE a.status IN ('APPROVED', 'BALANCED') AND a.approved_at >= :approved_from
                   AND a.approved_at < DATE_ADD(:approved_to, INTERVAL 1 DAY)" . $auditProductFilter . ") AS approved_audits,
                (SELECT COUNT(*) FROM inventory_audits a
                 WHERE a.status = 'REJECTED' AND a.rejected_at >= :rejected_from
                   AND a.rejected_at < DATE_ADD(:rejected_to, INTERVAL 1 DAY)" . $auditProductFilter . ") AS rejected_audits,
                (SELECT COALESCE(SUM(ri.quantity * ri.unit_price), 0)
                 FROM stock_receipts r
                 INNER JOIN stock_receipt_items ri ON ri.stock_receipt_id = r.id
                 WHERE r.status = 'RECEIVED'
                   AND COALESCE(r.receipt_date, r.created_at) >= :received_value_from
                   AND COALESCE(r.receipt_date, r.created_at) < DATE_ADD(:received_value_to, INTERVAL 1 DAY)" . $productCondition('ri.product_id') . ") AS received_value,
                (SELECT COALESCE(SUM(COALESCE(ii.actual_quantity, 0) * p.cost_price), 0)
                 FROM stock_issues si
                 INNER JOIN stock_issue_items ii ON ii.stock_issue_id = si.id
                 INNER JOIN products p ON p.id = ii.product_id
                 WHERE si.status = 'ISSUED'
                   AND COALESCE(si.issue_date, si.created_at) >= :issued_value_from
                   AND COALESCE(si.issue_date, si.created_at) < DATE_ADD(:issued_value_to, INTERVAL 1 DAY)" . $productCondition('ii.product_id') . ") AS issued_cost_value"
        );
        $periodQuery->execute([
            'receipt_from' => $dateFrom,
            'receipt_to' => $dateTo,
            'issue_from' => $dateFrom,
            'issue_to' => $dateTo,
            'transfer_from' => $dateFrom,
            'transfer_to' => $dateTo,
            'approved_from' => $dateFrom,
            'approved_to' => $dateTo,
            'rejected_from' => $dateFrom,
            'rejected_to' => $dateTo,
            'received_value_from' => $dateFrom,
            'received_value_to' => $dateTo,
            'issued_value_from' => $dateFrom,
            'issued_value_to' => $dateTo,
        ]);
        $report['period'] = $periodQuery->fetch();

        $movementQuery = $pdo->prepare(
            "SELECT p.sku, p.name, p.unit,
                    SUM(m.received_quantity) AS received_quantity,
                    SUM(m.issued_quantity) AS issued_quantity,
                    SUM(m.received_value) AS received_value,
                    SUM(m.issued_cost_value) AS issued_cost_value
             FROM products p
             INNER JOIN (
                 SELECT ri.product_id,
                        SUM(ri.quantity) AS received_quantity,
                        0 AS issued_quantity,
                        SUM(ri.quantity * ri.unit_price) AS received_value,
                        0 AS issued_cost_value
                 FROM stock_receipts r
                 INNER JOIN stock_receipt_items ri ON ri.stock_receipt_id = r.id
                 WHERE r.status = 'RECEIVED'
                   AND COALESCE(r.receipt_date, r.created_at) >= :movement_receipt_from
                   AND COALESCE(r.receipt_date, r.created_at) < DATE_ADD(:movement_receipt_to, INTERVAL 1 DAY)
                   " . $productCondition('ri.product_id') . "
                 GROUP BY ri.product_id
                 UNION ALL
                 SELECT ii.product_id,
                        0 AS received_quantity,
                        SUM(COALESCE(ii.actual_quantity, 0)) AS issued_quantity,
                        0 AS received_value,
                        SUM(COALESCE(ii.actual_quantity, 0) * p_issue.cost_price) AS issued_cost_value
                 FROM stock_issues si
                 INNER JOIN stock_issue_items ii ON ii.stock_issue_id = si.id
                 INNER JOIN products p_issue ON p_issue.id = ii.product_id
                 WHERE si.status = 'ISSUED'
                   AND COALESCE(si.issue_date, si.created_at) >= :movement_issue_from
                   AND COALESCE(si.issue_date, si.created_at) < DATE_ADD(:movement_issue_to, INTERVAL 1 DAY)
                   " . $productCondition('ii.product_id') . "
                 GROUP BY ii.product_id
             ) m ON m.product_id = p.id
             GROUP BY p.id, p.sku, p.name, p.unit
             ORDER BY SUM(m.received_value + m.issued_cost_value) DESC, p.sku
             LIMIT 15"
        );
        $movementQuery->execute([
            'movement_receipt_from' => $dateFrom,
            'movement_receipt_to' => $dateTo,
            'movement_issue_from' => $dateFrom,
            'movement_issue_to' => $dateTo,
        ]);
        $report['period_movements'] = $movementQuery->fetchAll();

        $ledgerQuery = $pdo->prepare(
            "SELECT m.created_at, m.movement_type, w.code AS warehouse_code,
                    wl.location_code, p.sku, p.name AS product_name, p.unit,
                    l.lot_number, m.quantity_delta, m.quantity_before, m.quantity_after,
                    m.reference_type, m.reference_code, u.fullname AS actor
             FROM stock_movements m
             JOIN warehouses w ON w.id = m.warehouse_id
             JOIN warehouse_locations wl ON wl.id = m.location_id
             JOIN products p ON p.id = m.product_id
             JOIN product_lots l ON l.id = m.lot_id
             LEFT JOIN users u ON u.id = m.created_by
             WHERE m.created_at >= :from_date
               AND m.created_at < DATE_ADD(:to_date, INTERVAL 1 DAY)
               " . $productCondition('m.product_id') . "
             ORDER BY m.created_at DESC, m.id DESC
             LIMIT 250"
        );
        $ledgerQuery->execute(['from_date' => $dateFrom, 'to_date' => $dateTo]);
        $report['ledger'] = $ledgerQuery->fetchAll();

        $dailyQuery = $pdo->prepare(
            "SELECT activity_date, SUM(receipt_count) AS receipt_count, SUM(issue_count) AS issue_count
             FROM (
                 SELECT DATE(COALESCE(receipt_date, created_at)) AS activity_date,
                        COUNT(*) AS receipt_count, 0 AS issue_count
                 FROM stock_receipts
                 WHERE status = 'RECEIVED' AND COALESCE(receipt_date, created_at) >= :daily_receipt_from
                   AND COALESCE(receipt_date, created_at) < DATE_ADD(:daily_receipt_to, INTERVAL 1 DAY)
                   " . ($productIdSql === null ? '' : ' AND EXISTS (SELECT 1 FROM stock_receipt_items filter_ri WHERE filter_ri.stock_receipt_id = stock_receipts.id AND filter_ri.product_id = ' . $productIdSql . ')') . "
                 GROUP BY DATE(COALESCE(receipt_date, created_at))
                 UNION ALL
                 SELECT DATE(COALESCE(issue_date, created_at)) AS activity_date,
                        0 AS receipt_count, COUNT(*) AS issue_count
                 FROM stock_issues
                 WHERE status = 'ISSUED' AND COALESCE(issue_date, created_at) >= :daily_issue_from
                   AND COALESCE(issue_date, created_at) < DATE_ADD(:daily_issue_to, INTERVAL 1 DAY)
                   " . ($productIdSql === null ? '' : ' AND EXISTS (SELECT 1 FROM stock_issue_items filter_ii WHERE filter_ii.stock_issue_id = stock_issues.id AND filter_ii.product_id = ' . $productIdSql . ')') . "
                 GROUP BY DATE(COALESCE(issue_date, created_at))
             ) movements
             GROUP BY activity_date
             ORDER BY activity_date"
        );
        $dailyQuery->execute([
            'daily_receipt_from' => $dateFrom,
            'daily_receipt_to' => $dateTo,
            'daily_issue_from' => $dateFrom,
            'daily_issue_to' => $dateTo,
        ]);
        $report['daily'] = $dailyQuery->fetchAll();

        $report['low_stock'] = $pdo->query(
            "SELECT p.sku, p.name, p.unit, p.min_stock,
                    COALESCE(SUM(i.quantity - i.reserved_quantity), 0) AS available_quantity
             FROM products p
             LEFT JOIN inventory i ON i.product_id = p.id AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> 'DEFECTIVE_RETURN' AND status = 'ACTIVE' AND is_audit_locked = 0) AND i.lot_id IN (SELECT id FROM product_lots WHERE qc_status = 'PASSED' AND expiry_date >= CURDATE())
             WHERE p.status = 'ACTIVE'" . $productCondition('p.id') . "
             GROUP BY p.id, p.sku, p.name, p.unit, p.min_stock
             HAVING available_quantity < p.min_stock
             ORDER BY available_quantity ASC, p.sku
             LIMIT 8"
        )->fetchAll();

        $report['expiring'] = $pdo->query(
            "SELECT p.sku, p.name, p.unit, l.lot_number, l.expiry_date,
                    SUM(i.quantity) AS quantity,
                    DATEDIFF(l.expiry_date, CURDATE()) AS days_remaining
             FROM product_lots l
             INNER JOIN products p ON p.id = l.product_id
             INNER JOIN inventory i ON i.lot_id = l.id AND i.quantity > 0 AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))
             WHERE l.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)" . $productCondition('l.product_id') . "
             GROUP BY l.id, p.sku, p.name, p.unit, l.lot_number, l.expiry_date
             ORDER BY l.expiry_date, p.sku
             LIMIT 8"
        )->fetchAll();

        $report['overdue'] = $pdo->query(
            "SELECT p.sku, p.name, p.unit, l.lot_number, l.expiry_date,
                    SUM(i.quantity) AS quantity,
                    DATEDIFF(CURDATE(), l.expiry_date) AS days_overdue
             FROM product_lots l
             INNER JOIN products p ON p.id = l.product_id
             INNER JOIN inventory i ON i.lot_id = l.id AND i.quantity > 0 AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))
             WHERE l.expiry_date < CURDATE()" . $productCondition('l.product_id') . "
             GROUP BY l.id, p.sku, p.name, p.unit, l.lot_number, l.expiry_date
             ORDER BY l.expiry_date, p.sku
             LIMIT 8"
        )->fetchAll();

        $report['top_products'] = $pdo->query(
            "SELECT p.sku, p.name, p.unit, SUM(i.quantity) AS quantity,
                    SUM(i.quantity * p.cost_price) AS stock_value
             FROM inventory i
             INNER JOIN products p ON p.id = i.product_id
             WHERE i.quantity > 0 AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))" . $productCondition('i.product_id') . "
             GROUP BY p.id, p.sku, p.name, p.unit
             ORDER BY stock_value DESC
             LIMIT 8"
        )->fetchAll();
    } catch (Throwable $exception) {
        error_log('Executive report query failed: ' . $exception->getMessage());
        $pageError = 'Không thể tổng hợp báo cáo từ cơ sở dữ liệu. Vui lòng kiểm tra cấu trúc database.';
        $report = [
            'summary' => null,
            'warehouse_rows' => [],
            'period' => null,
            'daily' => [],
            'period_movements' => [],
            'ledger' => [],
            'low_stock' => [],
            'expiring' => [],
            'overdue' => [],
            'top_products' => [],
        ];
    }
}

$reportLogDetails = [
    'from' => $dateFrom,
    'to' => $dateTo,
    'report_type' => $reportType,
    'product_id' => $selectedProductId,
    'product_sku' => null,
    'product_name' => null,
];
foreach ($products as $product) {
    if ($selectedProductId !== null && (int) $product['id'] === (int) $selectedProductId) {
        $reportLogDetails['product_sku'] = $product['sku'];
        $reportLogDetails['product_name'] = $product['name'];
        break;
    }
}
$selectedProductLabel = $reportLogDetails['product_sku'] === null
    ? ''
    : $reportLogDetails['product_sku'] . ' · ' . $reportLogDetails['product_name'];
$includeInventory = in_array($reportType, ['all', 'inventory'], true);
$includeMovements = in_array($reportType, ['all', 'movements'], true);
$includeAudits = in_array($reportType, ['all', 'audits'], true);

if ($pdo instanceof PDO && $pageError === '' && $report['summary'] !== null) {
    $auditAction = $exportFormat === ''
        ? 'VIEW'
        : ($exportFormat === 'excel' ? 'EXPORT_EXCEL' : 'EXPORT_PDF');
    try {
        logAudit($pdo, $auditAction, 'EXECUTIVE_REPORT', null, $reportLogDetails);
    } catch (Throwable $exception) {
        error_log('Executive report audit log failed: ' . $exception->getMessage());
        $auditLogError = 'Không thể ghi nhật ký thao tác báo cáo. Vui lòng thử lại.';
    }
}

if ($exportFormat === 'excel' && $pageError === '') {
    if ($auditLogError !== '') {
        http_response_code(500);
        exit(htmlspecialchars($auditLogError, ENT_QUOTES, 'UTF-8'));
    }

    $spreadsheetRows = [
        ['BÁO CÁO QUẢN TRỊ'],
        ['Từ ngày', $dateFrom, 'Đến ngày', $dateTo],
        ['Loại báo cáo', $reportTypes[$reportType]],
        ['Mặt hàng', $reportLogDetails['product_sku'] ?? 'Tất cả mặt hàng'],
        [],
    ];
    if ($includeInventory) {
        array_push(
            $spreadsheetRows,
            ['TỒN KHO HIỆN TẠI'],
            ['Chỉ tiêu', 'Giá trị'],
            ['SKU đang hoạt động', $report['summary']['active_skus']],
            ['Vị trí đang có hàng', $report['summary']['stock_positions']],
            ['Giá trị tồn theo giá vốn', $report['summary']['inventory_value']],
            ['SKU dưới mức tồn tối thiểu', $report['summary']['low_stock_skus']],
            ['Lô cận hạn trong 60 ngày', $report['summary']['expiring_lots']],
            ['Lô quá hạn còn tồn', $report['summary']['overdue_lots']],
            [],
            ['GIÁ TRỊ TỒN THEO KHO'],
            ['Mã kho', 'Tên kho', 'Vị trí', 'SKU', 'Giá trị tồn']
        );
        foreach ($report['warehouse_rows'] as $row) {
            $spreadsheetRows[] = [$row['code'], $row['name'], $row['stock_positions'], $row['sku_count'], $row['stock_value']];
        }
        array_push($spreadsheetRows, [], ['MẶT HÀNG DƯỚI MỨC TỒN TỐI THIỂU'], ['SKU', 'Mặt hàng', 'Đơn vị', 'Khả dụng', 'Tối thiểu']);
        foreach ($report['low_stock'] as $row) {
            $spreadsheetRows[] = [$row['sku'], $row['name'], $row['unit'], $row['available_quantity'], $row['min_stock']];
        }
        array_push($spreadsheetRows, [], ['LÔ CẬN HẠN'], ['SKU', 'Mặt hàng', 'Số lô', 'Hạn dùng', 'Tồn', 'Còn ngày']);
        foreach ($report['expiring'] as $row) {
            $spreadsheetRows[] = [$row['sku'], $row['name'], $row['lot_number'], $row['expiry_date'], $row['quantity'], $row['days_remaining']];
        }
        array_push($spreadsheetRows, [], ['LÔ QUÁ HẠN'], ['SKU', 'Mặt hàng', 'Số lô', 'Hạn dùng', 'Tồn', 'Quá hạn (ngày)']);
        foreach ($report['overdue'] as $row) {
            $spreadsheetRows[] = [$row['sku'], $row['name'], $row['lot_number'], $row['expiry_date'], $row['quantity'], $row['days_overdue']];
        }
        array_push($spreadsheetRows, [], ['TOP MẶT HÀNG THEO GIÁ TRỊ TỒN'], ['SKU', 'Mặt hàng', 'Đơn vị', 'Tồn hiện tại', 'Giá trị tồn']);
        foreach ($report['top_products'] as $row) {
            $spreadsheetRows[] = [$row['sku'], $row['name'], $row['unit'], $row['quantity'], $row['stock_value']];
        }
    }

    if ($includeMovements) {
        array_push(
            $spreadsheetRows,
            [],
            ['CHỨNG TỪ TRONG KỲ'],
            ['Loại chứng từ', 'Số lượng / Giá trị'],
            ['Phiếu nhập đã hoàn tất', $report['period']['received_documents']],
            ['Phiếu xuất đã hoàn tất', $report['period']['issued_documents']],
            ['Điều chuyển hoàn tất', $report['period']['completed_transfers']],
            ['Giá trị hàng nhập', $report['period']['received_value']],
            ['Chi phí hàng xuất ước tính', $report['period']['issued_cost_value']],
            [],
            ['SỐ CHỨNG TỪ NHẬP / XUẤT THEO NGÀY'],
            ['Ngày', 'Phiếu nhập', 'Phiếu xuất']
        );
        foreach ($report['daily'] as $row) {
            $spreadsheetRows[] = [$row['activity_date'], $row['receipt_count'], $row['issue_count']];
        }
        array_push($spreadsheetRows, [], ['NHẬP / XUẤT THEO MẶT HÀNG'], ['SKU', 'Mặt hàng', 'Đơn vị', 'Đã nhập', 'Đã xuất', 'Giá trị nhập', 'Chi phí xuất ước tính']);
        foreach ($report['period_movements'] as $row) {
            $spreadsheetRows[] = [
                $row['sku'], $row['name'], $row['unit'], $row['received_quantity'],
                $row['issued_quantity'], $row['received_value'], $row['issued_cost_value'],
            ];
        }
        array_push($spreadsheetRows, [], ['SỔ BIẾN ĐỘNG TỒN KHO'], ['Thời điểm', 'Loại', 'Kho', 'Vị trí', 'SKU', 'Mặt hàng', 'Đơn vị', 'Số lô', 'Trước', 'Thay đổi', 'Sau', 'Chứng từ', 'Người ghi']);
        foreach ($report['ledger'] as $row) {
            $spreadsheetRows[] = [
                $row['created_at'], $row['movement_type'], $row['warehouse_code'], $row['location_code'],
                $row['sku'], $row['product_name'], $row['unit'], $row['lot_number'],
                $row['quantity_before'], $row['quantity_delta'], $row['quantity_after'],
                $row['reference_code'] . ' (' . $row['reference_type'] . ')', $row['actor'] ?? '',
            ];
        }
    }

    if ($includeAudits) {
        array_push(
            $spreadsheetRows,
            [],
            ['THỐNG KÊ KIỂM KÊ'],
            ['Trạng thái', 'Số lượng'],
            ['Biên bản chờ Ban Giám đốc', $report['summary']['pending_audits']],
            ['Biên bản đã duyệt trong kỳ', $report['period']['approved_audits']],
            ['Biên bản bị từ chối trong kỳ', $report['period']['rejected_audits']]
        );
    }

    $spreadsheetXml = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<?mso-application progid="Excel.Sheet"?>'
        . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
        . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
        . ' xmlns:x="urn:schemas-microsoft-com:office:excel"'
        . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
        . '<Worksheet ss:Name="Bao cao quan tri"><Table>';
    foreach ($spreadsheetRows as $row) {
        $spreadsheetXml .= '<Row>';
        foreach ($row as $value) {
            $spreadsheetXml .= '<Cell><Data ss:Type="String">'
                . htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8')
                . '</Data></Cell>';
        }
        $spreadsheetXml .= '</Row>';
    }
    $spreadsheetXml .= '</Table></Worksheet></Workbook>';

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="bao-cao-quan-tri-' . date('Ymd-His') . '.xls"');
    echo $spreadsheetXml;
    exit;
}

$chartLabels = array_map(static function (array $row): string {
    return date('d/m', strtotime($row['activity_date']));
}, $report['daily']);
$chartReceipts = array_map('intval', array_column($report['daily'], 'receipt_count'));
$chartIssues = array_map('intval', array_column($report['daily'], 'issue_count'));
$productOptions = array_map(static function (array $product): array {
    return [
        'label' => $product['sku'] . ' · ' . $product['name'],
        'id' => (int) $product['id'],
    ];
}, $products);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<style>
    .executive-report[data-report-type="inventory"] [data-report-section]:not([data-report-section="inventory"]),
    .executive-report[data-report-type="movements"] [data-report-section]:not([data-report-section="movements"]),
    .executive-report[data-report-type="audits"] [data-report-section]:not([data-report-section="audits"]) {
        display: none !important;
    }
</style>

<div class="page-container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 bg-white p-3 rounded-3 border mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-chart-line text-primary me-2"></i>Báo Cáo Quản Trị (FR-17)</h4>
            <div class="text-muted small">Tồn kho hiện tại, chứng từ đã hoàn tất và biến động nhập/xuất theo từng SKU trong kỳ.</div>
        </div>
        <div class="d-flex flex-wrap gap-2 report-actions">
            <a href="<?= BASE_URL ?>/pages/audit_logs/" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-clock-rotate-left me-1"></i>Tra cứu nhật ký
            </a>
            <?php
            $exportParameters = [
                'from' => $dateFrom,
                'to' => $dateTo,
                'report_type' => $reportType,
                'format' => 'excel',
            ];
            if ($selectedProductId !== null) {
                $exportParameters['product_id'] = (int) $selectedProductId;
            }
            $excelUrl = BASE_URL . '/pages/reports/?' . http_build_query($exportParameters);
            $exportParameters['format'] = 'pdf';
            $pdfUrl = BASE_URL . '/pages/reports/?' . http_build_query($exportParameters);
            ?>
            <a href="<?= htmlspecialchars($excelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success btn-sm">
                <i class="fa-solid fa-file-excel me-1"></i>Xuất Excel
            </a>
            <a href="<?= htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-outline-danger btn-sm">
                <i class="fa-solid fa-file-pdf me-1"></i>Lưu PDF
            </a>
        </div>
    </div>

    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($auditLogError !== ''): ?>
        <div class="alert alert-warning" role="alert"><?= htmlspecialchars($auditLogError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form id="reportFilters" method="get" class="card border-0 shadow-sm mb-4 report-filters">
        <div class="card-body d-flex flex-wrap align-items-end gap-3">
            <div>
                <label for="reportType" class="form-label small fw-semibold">Loại báo cáo</label>
                <select id="reportType" name="report_type" class="form-select form-select-sm">
                    <?php foreach ($reportTypes as $type => $label): ?>
                        <option value="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>" <?= $reportType === $type ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="reportFrom" class="form-label small fw-semibold">Từ ngày</label>
                <input type="date" id="reportFrom" name="from" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div>
                <label for="reportTo" class="form-label small fw-semibold">Đến ngày</label>
                <input type="date" id="reportTo" name="to" class="form-control form-control-sm" value="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="flex-grow-1" style="min-width: 260px;">
                <label for="reportProductSearch" class="form-label small fw-semibold">Tìm kiếm hàng hóa</label>
                <input
                    type="search"
                    id="reportProductSearch"
                    class="form-control form-control-sm"
                    list="reportProductOptions"
                    value="<?= htmlspecialchars($selectedProductLabel, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Nhập mã SKU hoặc tên hàng"
                    autocomplete="off"
                    aria-describedby="reportProductHelp"
                >
                <datalist id="reportProductOptions">
                    <?php foreach ($products as $product): ?>
                        <option value="<?= htmlspecialchars($product['sku'] . ' · ' . $product['name'], ENT_QUOTES, 'UTF-8') ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <input type="hidden" id="reportProductId" name="product_id" value="<?= $selectedProductId === null ? '' : (int) $selectedProductId ?>">
                <div id="reportProductHelp" class="form-text">Chọn một mặt hàng trong danh sách gợi ý hoặc để trống để xem tất cả.</div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter me-1"></i>Xem báo cáo</button>
            <span class="small text-muted">Tối đa 366 ngày; tồn kho là ảnh chụp hiện tại.</span>
        </div>
    </form>

    <div class="executive-report" data-report-type="<?= htmlspecialchars($reportType, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($report['summary'] !== null && $report['period'] !== null): ?>
        <?php $summary = $report['summary']; $period = $report['period']; ?>
        <h6 class="text-uppercase text-muted fw-bold small mb-3" data-report-section="inventory">Tồn kho hiện tại</h6>
        <div class="row g-3 mb-4">
            <?php
            $cards = [
                ['section' => 'inventory', 'label' => 'SKU đang hoạt động', 'value' => number_format((int) $summary['active_skus'], 0, '.', ''), 'icon' => 'fa-boxes-stacked', 'color' => 'primary'],
                ['section' => 'inventory', 'label' => 'Vị trí đang có hàng', 'value' => number_format((int) $summary['stock_positions'], 0, '.', ''), 'icon' => 'fa-location-dot', 'color' => 'success'],
                ['section' => 'inventory', 'label' => 'Giá trị tồn theo giá vốn', 'value' => formatCurrency((float) $summary['inventory_value']), 'icon' => 'fa-coins', 'color' => 'info'],
                ['section' => 'inventory', 'label' => 'SKU dưới mức tồn tối thiểu', 'value' => number_format((int) $summary['low_stock_skus'], 0, '.', ''), 'icon' => 'fa-triangle-exclamation', 'color' => 'warning'],
                ['section' => 'inventory', 'label' => 'Lô cận hạn trong 60 ngày', 'value' => number_format((int) $summary['expiring_lots'], 0, '.', ''), 'icon' => 'fa-hourglass-half', 'color' => 'danger'],
                ['section' => 'inventory', 'label' => 'Lô quá hạn còn tồn', 'value' => number_format((int) $summary['overdue_lots'], 0, '.', ''), 'icon' => 'fa-calendar-xmark', 'color' => 'danger'],
            ];
            ?>
            <?php foreach ($cards as $card): ?>
                <div class="col-sm-6 col-xl-4" data-report-section="<?= htmlspecialchars($card['section'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="stat-card <?= $card['color'] ?> h-100">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stat-label"><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="stat-value mt-2"><?= htmlspecialchars($card['value'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <div class="icon-box"><i class="fa-solid <?= htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <h6 class="text-uppercase text-muted fw-bold small mb-3" data-report-section="audits">Kiểm kê</h6>
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-4" data-report-section="audits">
                <div class="stat-card secondary h-100">
                    <div class="stat-label">Biên bản chờ Ban Giám đốc</div>
                    <div class="stat-value mt-2"><?= number_format((int) $summary['pending_audits'], 0, '.', '') ?></div>
                </div>
            </div>
        </div>

        <h6 class="text-uppercase text-muted fw-bold small mb-3" data-report-section="movements">
            Chứng từ hoàn tất từ <?= htmlspecialchars(date('d/m/Y', strtotime($dateFrom)), ENT_QUOTES, 'UTF-8') ?>
            đến <?= htmlspecialchars(date('d/m/Y', strtotime($dateTo)), ENT_QUOTES, 'UTF-8') ?>
        </h6>
        <div class="row g-3 mb-4">
            <?php
            $periodCards = [
                ['section' => 'movements', 'label' => 'Phiếu nhập đã hoàn tất', 'value' => $period['received_documents'], 'icon' => 'fa-arrow-down', 'color' => 'primary'],
                ['section' => 'movements', 'label' => 'Phiếu xuất đã hoàn tất', 'value' => $period['issued_documents'], 'icon' => 'fa-arrow-up', 'color' => 'warning'],
                ['section' => 'movements', 'label' => 'Điều chuyển hoàn tất', 'value' => $period['completed_transfers'], 'icon' => 'fa-right-left', 'color' => 'info'],
            ];
            ?>
            <?php foreach ($periodCards as $card): ?>
                <div class="col-sm-6 col-xl" data-report-section="<?= htmlspecialchars($card['section'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="card border-0 shadow-sm h-100"><div class="card-body">
                        <div class="small text-muted"><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="fs-3 fw-bold text-<?= $card['color'] ?> mt-2">
                            <i class="fa-solid <?= htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8') ?> me-2"></i><?= number_format((int) $card['value'], 0, '.', '') ?>
                        </div>
                    </div></div>
                </div>
            <?php endforeach; ?>
        </div>
        <h6 class="text-uppercase text-muted fw-bold small mb-3" data-report-section="audits">Kết quả kiểm kê trong kỳ</h6>
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl" data-report-section="audits">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="small text-muted">Biên bản đã duyệt trong kỳ</div>
                    <div class="fs-3 fw-bold text-success mt-2"><?= number_format((int) $period['approved_audits'], 0, '.', '') ?></div>
                </div></div>
            </div>
            <div class="col-sm-6 col-xl" data-report-section="audits">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="small text-muted">Biên bản bị từ chối trong kỳ</div>
                    <div class="fs-3 fw-bold text-danger mt-2"><?= number_format((int) $period['rejected_audits'], 0, '.', '') ?></div>
                </div></div>
            </div>
        </div>
        <?php if ((int) $period['received_documents'] === 0
            && (int) $period['issued_documents'] === 0
            && (int) $period['completed_transfers'] === 0): ?>
            <div class="alert alert-info" role="status" data-report-section="movements">
                Kỳ này chưa có phiếu nhập, xuất hoặc điều chuyển đã hoàn tất được lưu trong database.
                Các biểu mẫu nhập/xuất hiện chưa ghi giao dịch thật; vì vậy những chỉ số này là 0, không phải dữ liệu ước đoán.
            </div>
        <?php endif; ?>
        <div class="row g-3 mb-4">
            <div class="col-md-6" data-report-section="movements">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="small text-muted">Giá trị hàng nhập theo đơn giá trên phiếu</div>
                    <div class="fs-4 fw-bold text-primary mt-2"><?= formatCurrency((float) $period['received_value']) ?></div>
                </div></div>
            </div>
            <div class="col-md-6" data-report-section="movements">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="small text-muted">Giá trị hàng xuất ước tính theo giá vốn hiện tại</div>
                    <div class="fs-4 fw-bold text-warning mt-2"><?= formatCurrency((float) $period['issued_cost_value']) ?></div>
                </div></div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-7" data-report-section="movements">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold">Số chứng từ nhập/xuất theo ngày</div>
                    <div class="card-body">
                        <?php if ($report['daily'] === []): ?>
                            <div class="text-muted small">Chưa có phiếu nhập hoặc xuất hoàn tất trong khoảng thời gian này.</div>
                        <?php else: ?>
                            <canvas id="movementChart" height="120" aria-label="Biểu đồ chứng từ nhập và xuất"></canvas>
                        <?php endif; ?>
                        <div class="small text-muted mt-2">Biểu đồ đếm chứng từ hoàn tất. Số lượng chi tiết được nhóm theo SKU và đơn vị; điều chuyển hiện chỉ có đầu phiếu, chưa có chi tiết hàng.</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-5" data-report-section="inventory">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold">Giá trị tồn theo kho (giá vốn)</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead><tr><th>Kho</th><th class="text-end">Vị trí</th><th class="text-end">SKU</th><th class="text-end">Giá trị tồn</th></tr></thead>
                            <tbody>
                                <?php foreach ($report['warehouse_rows'] as $warehouse): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($warehouse['code'], ENT_QUOTES, 'UTF-8') ?></strong><div class="small text-muted"><?= htmlspecialchars($warehouse['name'], ENT_QUOTES, 'UTF-8') ?></div></td>
                                        <td class="text-end"><?= number_format((int) $warehouse['stock_positions'], 0, '.', '') ?></td>
                                        <td class="text-end"><?= number_format((int) $warehouse['sku_count'], 0, '.', '') ?></td>
                                        <td class="text-end"><?= formatCurrency((float) $warehouse['stock_value']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($report['warehouse_rows'] === []): ?>
                                    <tr><td colspan="4" class="text-center text-muted">Chưa có dữ liệu kho.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" data-report-section="movements">
            <div class="card-header bg-white fw-bold">Nhập / xuất theo mặt hàng trong kỳ</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>SKU</th><th>Mặt hàng</th><th class="text-end">Đã nhập</th><th class="text-end">Đã xuất</th><th class="text-end">Giá trị nhập</th><th class="text-end">Chi phí xuất ước tính</th></tr></thead>
                    <tbody>
                        <?php foreach ($report['period_movements'] as $movement): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($movement['sku'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= htmlspecialchars($movement['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end"><?= number_format((float) $movement['received_quantity'], 0, '.', '') ?> <?= htmlspecialchars($movement['unit'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end"><?= number_format((float) $movement['issued_quantity'], 0, '.', '') ?> <?= htmlspecialchars($movement['unit'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end"><?= formatCurrency((float) $movement['received_value']) ?></td>
                                <td class="text-end"><?= formatCurrency((float) $movement['issued_cost_value']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($report['period_movements'] === []): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Chưa có phiếu nhập/xuất đã hoàn tất có dòng hàng trong kỳ.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" data-report-section="movements">
            <div class="card-header bg-white fw-bold">Sổ biến động tồn kho (tối đa 250 dòng trong kỳ)</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Thời điểm</th><th>Loại</th><th>Kho / vị trí</th><th>Hàng / lô</th><th class="text-end">Trước</th><th class="text-end">Thay đổi</th><th class="text-end">Sau</th><th>Chứng từ</th><th>Người ghi</th></tr></thead>
                    <tbody>
                    <?php foreach ($report['ledger'] as $entry): ?>
                        <tr>
                            <td class="text-nowrap"><?= htmlspecialchars($entry['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge text-bg-light border"><?= htmlspecialchars($entry['movement_type'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars($entry['warehouse_code'] . ' / ' . $entry['location_code'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><strong><?= htmlspecialchars($entry['sku'], ENT_QUOTES, 'UTF-8') ?></strong><div class="small text-muted"><?= htmlspecialchars($entry['lot_number'], ENT_QUOTES, 'UTF-8') ?></div></td>
                            <td class="text-end"><?= number_format((float) $entry['quantity_before'], 0, '.', '') ?></td>
                            <td class="text-end <?= (float) $entry['quantity_delta'] < 0 ? 'text-danger' : 'text-success' ?>"><?= (float) $entry['quantity_delta'] > 0 ? '+' : '' ?><?= number_format((float) $entry['quantity_delta'], 0, '.', '') ?> <?= htmlspecialchars($entry['unit'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= number_format((float) $entry['quantity_after'], 0, '.', '') ?></td>
                            <td><?= htmlspecialchars($entry['reference_code'] . ' (' . $entry['reference_type'] . ')', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($entry['actor'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($report['ledger'] === []): ?><tr><td colspan="9" class="text-center text-muted py-3">Chưa có biến động ghi sổ trong khoảng thời gian này.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-6" data-report-section="inventory">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold">SKU dưới mức tồn tối thiểu</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>SKU</th><th>Mặt hàng</th><th class="text-end">Khả dụng</th><th class="text-end">Tối thiểu</th></tr></thead>
                            <tbody>
                                <?php foreach ($report['low_stock'] as $item): ?>
                                    <tr><td><?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></td><td class="text-end text-danger fw-semibold"><?= number_format((float) $item['available_quantity'], 0, '.', '') ?> <?= htmlspecialchars($item['unit'], ENT_QUOTES, 'UTF-8') ?></td><td class="text-end"><?= number_format((int) $item['min_stock'], 0, '.', '') ?></td></tr>
                                <?php endforeach; ?>
                                <?php if ($report['low_stock'] === []): ?><tr><td colspan="4" class="text-center text-success">Không có SKU dưới mức tồn tối thiểu.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-xl-6" data-report-section="inventory">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold">Lô hàng cận hạn (60 ngày)</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>SKU / Số lô</th><th class="text-end">Tồn</th><th>Hạn dùng</th><th class="text-end">Còn ngày</th></tr></thead>
                            <tbody>
                                <?php foreach ($report['expiring'] as $lot): ?>
                                    <tr><td><strong><?= htmlspecialchars($lot['sku'], ENT_QUOTES, 'UTF-8') ?></strong><div class="small text-muted"><?= htmlspecialchars($lot['lot_number'], ENT_QUOTES, 'UTF-8') ?></div></td><td class="text-end"><?= number_format((float) $lot['quantity'], 0, '.', '') ?> <?= htmlspecialchars($lot['unit'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(date('d/m/Y', strtotime($lot['expiry_date'])), ENT_QUOTES, 'UTF-8') ?></td><td class="text-end text-warning fw-semibold"><?= number_format((int) $lot['days_remaining'], 0, '.', '') ?></td></tr>
                                <?php endforeach; ?>
                                <?php if ($report['expiring'] === []): ?><tr><td colspan="4" class="text-center text-success">Không có lô sắp hết hạn trong 60 ngày.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" data-report-section="inventory">
            <div class="card-header bg-white fw-bold text-danger">Lô đã quá hạn nhưng vẫn còn tồn</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>SKU / Số lô</th><th class="text-end">Tồn</th><th>Hạn dùng</th><th class="text-end">Quá hạn</th></tr></thead>
                    <tbody>
                        <?php foreach ($report['overdue'] as $lot): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($lot['sku'], ENT_QUOTES, 'UTF-8') ?></strong><div class="small text-muted"><?= htmlspecialchars($lot['lot_number'], ENT_QUOTES, 'UTF-8') ?></div></td>
                                <td class="text-end"><?= number_format((float) $lot['quantity'], 0, '.', '') ?> <?= htmlspecialchars($lot['unit'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(date('d/m/Y', strtotime($lot['expiry_date'])), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end text-danger fw-semibold"><?= number_format((int) $lot['days_overdue'], 0, '.', '') ?> ngày</td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($report['overdue'] === []): ?>
                            <tr><td colspan="4" class="text-center text-success py-3">Không có lô quá hạn còn tồn.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" data-report-section="inventory">
            <div class="card-header bg-white fw-bold">Top mặt hàng theo giá trị tồn</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>SKU</th><th>Mặt hàng</th><th class="text-end">Tồn hiện tại</th><th class="text-end">Giá trị tồn</th></tr></thead>
                    <tbody>
                        <?php foreach ($report['top_products'] as $item): ?>
                            <tr><td><?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></td><td class="text-end"><?= number_format((float) $item['quantity'], 0, '.', '') ?> <?= htmlspecialchars($item['unit'], ENT_QUOTES, 'UTF-8') ?></td><td class="text-end fw-semibold"><?= formatCurrency((float) $item['stock_value']) ?></td></tr>
                        <?php endforeach; ?>
                        <?php if ($report['top_products'] === []): ?><tr><td colspan="4" class="text-center text-muted">Chưa có tồn kho để thống kê.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    </div>
</div>

<script>
    (function () {
        const form = document.getElementById('reportFilters');
        const productSearch = document.getElementById('reportProductSearch');
        const productId = document.getElementById('reportProductId');
        const productOptions = new Map(
            <?= json_encode($productOptions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
                .map(function (product) {
                    return [product.label.toLocaleLowerCase('vi'), String(product.id)];
                })
        );

        function validateProductSelection() {
            const value = productSearch.value.trim();
            if (value === '') {
                productId.value = '';
                productSearch.setCustomValidity('');
                return true;
            }

            const matchingId = productOptions.get(value.toLocaleLowerCase('vi'));
            productId.value = matchingId || '';
            productSearch.setCustomValidity(
                matchingId ? '' : 'Hãy chọn một mặt hàng trong danh sách gợi ý.'
            );
            return Boolean(matchingId);
        }

        productSearch.addEventListener('input', validateProductSelection);
        form.addEventListener('submit', function (event) {
            if (!validateProductSelection()) {
                event.preventDefault();
                productSearch.reportValidity();
            }
        });
    }());
</script>

<?php if ($report['daily'] !== []): ?>
    <script>
        new Chart(document.getElementById('movementChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
                datasets: [
                    { label: 'Phiếu nhập hoàn tất', data: <?= json_encode($chartReceipts) ?>, backgroundColor: '#2563eb' },
                    { label: 'Phiếu xuất hoàn tất', data: <?= json_encode($chartIssues) ?>, backgroundColor: '#f59e0b' }
                ]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    </script>
<?php endif; ?>

<?php if ($exportFormat === 'pdf' && $pageError === '' && $auditLogError === ''): ?>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        @media print {
            .app-sidebar, #sidebar, .sidebar, .navbar, .app-header, .app-footer, #sidebarOverlay,
            .report-actions, .report-filters, footer, .btn { display: none !important; }
            .app-wrapper, .app-main { display: block !important; min-height: 0 !important; }
            .page-container { margin: 0 !important; padding: 0 !important; width: 100% !important; }
            .card, .stat-card { box-shadow: none !important; break-inside: avoid; }
            .table-responsive { overflow: visible !important; }
            body { background: #fff !important; }
        }
    </style>
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
