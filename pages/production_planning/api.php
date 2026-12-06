
<?php
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
require_once __DIR__ . '/../../includes/material_allocation_helpers.php';

header('Content-Type: application/json; charset=utf-8');

function sendJson(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Kiểm tra đăng nhập và phân quyền.
if (currentUser() === null) {
    sendJson(401, [
        'success' => false,
        'message' => 'Vui lòng đăng nhập.'
    ]);
}

if (!canAccessPage('production_planning') || !hasRole(ROLE_PLANNING, ROLE_MANAGER)) {
    sendJson(403, [
        'success' => false,
        'message' => 'Bạn không có quyền lập kế hoạch sản xuất.'
    ]);
}

try {
    $pdo = Database::getConnection();

    if (!$pdo) {
        sendJson(503, [
            'success' => false,
            'message' => 'Không thể kết nối MySQL.'
        ]);
    }

    // Lấy định mức nguyên liệu và tồn kho khả dụng cho thành phẩm.
if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && isset($_GET['bom_product_id'])
) {
    $productId = filter_var(
        $_GET['bom_product_id'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!$productId) {
        sendJson(422, [
            'success' => false,
            'message' => 'Mã sản phẩm không hợp lệ.'
        ]);
    }

    $stmt = $pdo->prepare("
        SELECT
            b.material_id,
            m.name AS material_name,
            m.unit,
            b.quantity_per_unit
        FROM production_bom b
        JOIN products m
            ON m.id = b.material_id
           AND m.type = 'RAW_MATERIAL'

        WHERE b.product_id = ?
        ORDER BY b.material_id
    ");

    $stmt->execute([$productId]);

    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stockOverview = materialStockOverview($pdo);

    foreach ($materials as &$material) {

        $material = array_merge(
            $material,
            materialStockForProduct(
                $stockOverview,
                (int) $material['material_id']
            )
        );
    }

    unset($material);

    sendJson(200, [
        'success' => true,
        'materials' => $materials
    ]);
}
    // Đọc danh sách kế hoạch.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->query("
            SELECT
                pp.id,
                pp.plan_code,
                pp.product_id,
                pp.workshop_id,
                CONCAT(w.workshop_code, ' - ', w.workshop_name) AS workshop_name,
                p.name AS product_name,
                pp.planned_quantity AS quantity,
                pp.start_date,
                pp.end_date,
                pp.status,
                pp.order_code,
                pp.notes AS note
            FROM production_plans pp
            JOIN products p ON p.id = pp.product_id
            LEFT JOIN workshops w ON w.id = pp.workshop_id
            ORDER BY pp.id DESC
        ");

        $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $shortages = $pdo->query(
            "SELECT s.*, p.sku, p.name AS material_name, p.unit
             FROM production_plan_shortages s
             JOIN products p ON p.id = s.material_id
             ORDER BY s.material_id"
        )->fetchAll(PDO::FETCH_ASSOC);

        $shortagesByPlan = [];

        foreach ($shortages as $row) {
            $shortagesByPlan[(int) $row['production_plan_id']][] = $row;
        }

        foreach ($plans as &$plan) {
            $plan['shortages'] =
                $shortagesByPlan[(int) $plan['id']] ?? [];
        }

        unset($plan);

        sendJson(200, [
            'success' => true,
            'plans' => $plans
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');
        sendJson(405, [
            'success' => false,
            'message' => 'Phương thức không được hỗ trợ.'
        ]);
    }

    // Kiểm tra CSRF.
    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        sendJson(403, [
            'success' => false,
            'message' => 'Phiên bảo mật không hợp lệ. Hãy tải lại trang.'
        ]);
    }

    $action = $_POST['action'] ?? 'create';

    if ($action === 'approve') {
        if (!hasRole(ROLE_MANAGER)) {
            sendJson(403, [
                'success' => false,
                'message' => 'Chỉ quản lý kho được phê duyệt kế hoạch.'
            ]);
        }

        $planId = filter_var(
            $_POST['plan_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$planId) {
            sendJson(422, [
                'success' => false,
                'message' => 'Mã kế hoạch không hợp lệ.'
            ]);
        }

        $pdo->beginTransaction();

        $query = $pdo->prepare(
            "SELECT pp.id, pp.status, w.status AS workshop_status
             FROM production_plans pp
             LEFT JOIN workshops w ON w.id = pp.workshop_id
             WHERE pp.id = ?
             FOR UPDATE"
        );

        $query->execute([$planId]);
        $plan = $query->fetch();

        if (
            !$plan
            || $plan['status'] !== 'PENDING_APPROVAL'
            || $plan['workshop_status'] !== 'ACTIVE'
        ) {
            $pdo->rollBack();

            sendJson(422, [
                'success' => false,
                'message' => 'Kế hoạch không còn chờ duyệt hoặc phân xưởng không hoạt động.'
            ]);
        }

        $update = $pdo->prepare(
            "UPDATE production_plans
             SET status = 'PLANNED'
             WHERE id = ?
               AND status = 'PENDING_APPROVAL'"
        );

        $update->execute([$planId]);

        logAudit(
            $pdo,
            'APPROVE',
            'production_planning',
            (string) $planId,
            'Phê duyệt và giao kế hoạch cho phân xưởng.'
        );

        $pdo->commit();

        sendJson(200, [
            'success' => true,
            'message' => 'Đã phê duyệt và giao kế hoạch cho phân xưởng.'
        ]);
    }

    if ($action !== 'create') {
        sendJson(422, [
            'success' => false,
            'message' => 'Thao tác không hợp lệ.'
        ]);
    }

    if (!hasRole(ROLE_PLANNING)) {
        sendJson(403, [
            'success' => false,
            'message' => 'Chỉ bộ phận lập kế hoạch được tạo kế hoạch.'
        ]);
    }

    // Kiểm tra dữ liệu đầu vào.
    $productId = filter_var(
        $_POST['product_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $workshopId = filter_var(
        $_POST['workshop_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $quantity = filter_var(
        $_POST['quantity'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 1,
            'max_range' => 1000000
        ]]
    );

    $start = $_POST['start_date'] ?? '';
    $end = $_POST['end_date'] ?? '';
    $note = trim((string) ($_POST['note'] ?? ''));
    $orderCode = trim(is_string($_POST['order_code'] ?? null) ? $_POST['order_code'] : '');

    $validDate = static function ($value): bool {
        if (!is_string($value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false
            && $date->format('Y-m-d') === $value;
    };

    if (
        !$productId ||
        !$workshopId ||
        !$quantity ||
        !$validDate($start) ||
        !$validDate($end) ||
        $end < $start ||
        mb_strlen($note, 'UTF-8') > 500 ||
        mb_strlen($orderCode, 'UTF-8') > 50
    ) {
        sendJson(422, [
            'success' => false,
            'message' => 'Thông tin kế hoạch không hợp lệ.'
        ]);
    }

    // Chỉ cho lập kế hoạch với thành phẩm đang hoạt động.
    $stmt = $pdo->prepare("
        SELECT id
        FROM products
        WHERE id = ?
          AND type = 'FINISHED_GOODS'
          AND status = 'ACTIVE'
        LIMIT 1
    ");

    $stmt->execute([$productId]);

    if (!$stmt->fetch()) {
        sendJson(422, [
            'success' => false,
            'message' => 'Sản phẩm không tồn tại hoặc không được phép lập kế hoạch.'
        ]);
    }

    $pdo->beginTransaction();
    $workshopQuery = $pdo->prepare(
        "SELECT id FROM workshops WHERE id = ? AND status = 'ACTIVE' FOR UPDATE"
    );
    $workshopQuery->execute([$workshopId]);
    if (!$workshopQuery->fetchColumn()) {
        $pdo->rollBack();
        sendJson(422, [
            'success' => false,
            'message' => 'Phân xưởng không tồn tại hoặc không hoạt động.'
        ]);
    }

    $newlyReserved = 0.0;
    if ($orderCode !== '') {
        $orderLineQuery = $pdo->prepare(
            "SELECT so.id AS sales_order_id, so.status, so.approved_warehouse_id,
                    soi.id AS sales_order_item_id, soi.ordered_qty, soi.shipped_qty
             FROM sales_orders so
             JOIN sales_order_items soi ON soi.sales_order_id = so.id
             WHERE so.order_code = :order_code AND soi.product_id = :product_id
             FOR UPDATE"
        );
        $orderLineQuery->execute([
            'order_code' => $orderCode,
            'product_id' => $productId,
        ]);
        $orderLine = $orderLineQuery->fetch();
        if ($orderLine === false || $orderLine['status'] !== 'APPROVED'
            || $orderLine['approved_warehouse_id'] === null) {
            $pdo->rollBack();
            sendJson(422, [
                'success' => false,
                'message' => 'Đơn bán không tồn tại, chưa duyệt hoặc không có sản phẩm đã chọn.'
            ]);
        }

        $newlyReserved = reserveAvailableForSalesOrderItem(
            $pdo,
            (int) $orderLine['sales_order_item_id'],
            (int) $orderLine['approved_warehouse_id']
        );

        $reservedQuery = $pdo->prepare(
            'SELECT COALESCE(SUM(reserved_quantity - issued_quantity), 0)
             FROM sales_order_inventory_reservations
             WHERE sales_order_item_id = :id'
        );
        $reservedQuery->execute(['id' => $orderLine['sales_order_item_id']]);
        $plannedQuery = $pdo->prepare(
            "SELECT COALESCE(SUM(GREATEST(planned_quantity - completed_quantity, 0)), 0)
             FROM production_plans
             WHERE order_code = :order_code AND product_id = :product_id
               AND status <> 'CANCELLED'"
        );
        $plannedQuery->execute([
            'order_code' => $orderCode,
            'product_id' => $productId,
        ]);
        $remainingToProduce = (float) $orderLine['ordered_qty']
            - (float) $orderLine['shipped_qty']
            - (float) $reservedQuery->fetchColumn()
            - (float) $plannedQuery->fetchColumn();
        $remainingToProduce = max(0, round($remainingToProduce, 3));
        if ($remainingToProduce <= 0.0005) {
            $pdo->commit();
            sendJson(200, [
                'success' => true,
                'plan_created' => false,
                'message' => 'Đã giữ ' . number_format($newlyReserved, 3, ',', '.')
                    . ' đơn vị hàng sẵn có cho SO; hiện không còn thiếu sản lượng nên không cần lập kế hoạch.'
            ]);
        }
        if ($quantity > $remainingToProduce + 0.0005) {
            $pdo->commit();
            sendJson(422, [
                'success' => false,
                'message' => 'Đã giữ thêm hàng sẵn có cho SO. Số lượng tối đa còn cần sản xuất là '
                    . number_format($remainingToProduce, 3, ',', '.') . '.',
                'remaining_quantity' => $remainingToProduce,
            ]);
        }
    }

    $bomQuery = $pdo->prepare(
        "SELECT b.material_id, b.quantity_per_unit,
                p.type, p.status
         FROM production_bom b
         JOIN products p ON p.id = b.material_id
         WHERE b.product_id = ?"
    );

    $bomQuery->execute([$productId]);
    $bom = $bomQuery->fetchAll(PDO::FETCH_ASSOC);

    if (!$bom) {
        $pdo->rollBack();

        sendJson(422, [
            'success' => false,
            'message' => 'Sản phẩm chưa có định mức nguyên liệu.'
        ]);
    }

    $stockOverview = materialStockOverview($pdo);
    $missingMaterials = [];

    foreach ($bom as $material) {
        if (
            $material['type'] !== 'RAW_MATERIAL'
            || $material['status'] !== 'ACTIVE'
            || (float) $material['quantity_per_unit'] <= 0
        ) {
            $pdo->rollBack();

            sendJson(422, [
                'success' => false,
                'message' => 'Định mức nguyên liệu không hợp lệ.'
            ]);
        }

        $materialId = (int) $material['material_id'];

        $required = round(
            (float) $material['quantity_per_unit'] * $quantity,
            6
        );

        $stock = materialStockForProduct(
            $stockOverview,
            $materialId
        );

        $available = (float) $stock['available'];

        $shortage = round(
            max(0, $required - $available),
            6
        );

        if ($shortage > 0) {
            $missingMaterials[] = [
                'material_id' => $materialId,
                'required' => $required,
                'available' => $available,
                'shortage' => $shortage
            ];
        }
    }

    // Mã ngẫu nhiên để hạn chế trùng kế hoạch.
    $planCode = 'KHSX-' . date('Y') . '-'
        . strtoupper(bin2hex(random_bytes(6)));

    $stmt = $pdo->prepare("
        INSERT INTO production_plans
            (plan_code, product_id, workshop_id, planned_quantity,
             start_date, end_date, status, order_code, created_by, notes)
        VALUES
            (?, ?, ?, ?, ?, ?, 'PENDING_APPROVAL', ?, ?, ?)
    ");

    $stmt->execute([
        $planCode,
        $productId,
        $workshopId,
        $quantity,
        $start,
        $end,
        $orderCode !== '' ? $orderCode : null,
        (int) currentUser()['id'],
        $note !== '' ? $note : null
    ]);
    $planId = (int) $pdo->lastInsertId();

    $insertShortage = $pdo->prepare(
        "INSERT INTO production_plan_shortages
            (production_plan_id, material_id,
             required_quantity, available_quantity,
             shortage_quantity)
         VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($missingMaterials as $material) {
        $insertShortage->execute([
            $planId,
            $material['material_id'],
            $material['required'],
            $material['available'],
            $material['shortage']
        ]);
    }

    logAudit(
        $pdo,
        'CREATE',
        'production_planning',
        (string) $planId,
        [
            'status' => 'PENDING_APPROVAL',
            'shortage_count' => count($missingMaterials)
        ]
    );

    $pdo->commit();

    sendJson(201, [
        'success' => true,
        'plan_created' => true,
        'message' => 'Đã gửi kế hoạch chờ phê duyệt. Số nguyên liệu cần bổ sung: '
    . count($missingMaterials),
        'id' => $planId,
        'plan_code' => $planCode
    ]);

} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Production planning API: ' . $e->getMessage());

    sendJson(500, [
        'success' => false,
        'message' => 'Có lỗi khi xử lý kế hoạch.'
    ]);
}
