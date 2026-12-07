<?php
$currentUser = currentUser();
$alertStats = getAlertSummary(Database::getConnection());
$finishedOrderAlerts = [];

if (
    $currentUser
    && $currentUser['role'] === ROLE_STAFF
    && ($currentUser['warehouse_type'] ?? '') === 'FINISHED_GOODS'
    && canAccessPage('issues_finished')
) {
    try {
        $alertPdo = Database::getConnection();

        if ($alertPdo instanceof PDO) {

            $alertQuery = $alertPdo->prepare("
                SELECT so.order_code,
                       so.delivery_date,
                       c.name AS customer_name,
                       w.code AS warehouse_code
                FROM sales_orders so
                JOIN warehouses w
                    ON w.id = so.approved_warehouse_id
                JOIN customers c
                    ON c.id = so.customer_id
                WHERE so.status = 'APPROVED'
                  AND so.approved_warehouse_id = ?
                  AND w.type = 'FINISHED_GOODS'
                  AND w.status = 'ACTIVE'
                  AND w.is_audit_locked = 0
                  AND EXISTS (
                      SELECT 1
                      FROM sales_order_items soi
                      WHERE soi.sales_order_id = so.id
                        AND soi.ordered_qty > soi.shipped_qty
                  )
                ORDER BY so.delivery_date IS NULL,
                         so.delivery_date, so.id
            ");

            $alertQuery->execute([
                (int)$currentUser['warehouse_id']
            ]);

            $finishedOrderAlerts =
                $alertQuery->fetchAll(PDO::FETCH_ASSOC);
        }

    } catch (Throwable $e) {
        error_log('Finished order alerts: ' . $e->getMessage());
    }
}

$alertStats['total'] += count($finishedOrderAlerts);
?>
<div class="app-main">
<header class="app-header">
    <div class="d-flex align-items-center gap-3">
        <button id="sidebarToggle" class="btn btn-sm btn-light border d-lg-none" type="button" aria-label="Mở menu">
            <i class="fa-solid fa-bars"></i>
        </button>
        <?php if (canAccessPage('inventory')): ?>
            <form action="<?= BASE_URL ?>/pages/inventory/" method="get" class="position-relative d-none d-md-block" style="width: 320px;">
                <i class="fa-solid fa-magnifying-glass position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                <input type="search" id="globalQuickSearch" name="q" class="form-control form-control-sm ps-5 rounded-pill bg-light border-0"
                       placeholder="Tìm SKU, Barcode, Số Lô, Vị trí kệ..." autocomplete="off">
            </form>
        <?php endif; ?>
    </div>

    <div class="d-flex align-items-center gap-3">
        <?php if (canAccessPage('inventory')): ?>
            <div class="dropdown">
                <button class="btn btn-light rounded-circle position-relative p-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Xem cảnh báo tồn kho" style="width: 40px; height: 40px;">
                    <i class="fa-regular fa-bell text-secondary"></i>
                    <?php if ($alertStats['total'] > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;"><?= (int) $alertStats['total'] ?></span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-0" style="width: 300px;">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light rounded-top">
                        <h6 class="mb-0 fw-bold small">Cảnh báo hệ thống (FR-13)</h6>
                        <span class="badge bg-danger"><?= (int) $alertStats['total'] ?></span>
                    </div>
                    <div class="list-group list-group-flush">

                        <?php if ($finishedOrderAlerts !== []): ?>

                            <div class="list-group-item bg-warning-subtle fw-bold small">
                                Đơn hàng cần xuất
                                <span class="badge bg-danger">
                                    <?= count($finishedOrderAlerts) ?>
                                </span>
                            </div>

                            <?php foreach (array_slice($finishedOrderAlerts, 0, 5) as $orderAlert): ?>

                                <a href="<?= BASE_URL ?>/pages/issues/?type=finished&amp;reference=<?= rawurlencode($orderAlert['order_code']) ?>"
                                    class="list-group-item list-group-item-action small">

                                    <div class="fw-bold text-primary">
                                        <i class="fa-solid fa-truck me-1"></i>
                                        <?= wmsEsc($orderAlert['order_code']) ?>
                                    </div>

                                    <div><?= wmsEsc($orderAlert['customer_name']) ?></div>

                                    <div class="text-muted">
                                        <?= wmsEsc($orderAlert['warehouse_code']) ?>
                                        - Đã duyệt, chưa giao đủ
                                    </div>

                                    <div class="text-muted">
                                        Ngày giao:
                                        <?= wmsEsc($orderAlert['delivery_date'] ?? 'Chưa xác định') ?>
                                    </div>

                                </a>

                            <?php endforeach; ?>

                            <a href="<?= BASE_URL ?>/pages/issues/?type=finished"
                                class="list-group-item list-group-item-action text-primary small">
                                Xem tất cả đơn hàng cần xử lý
                            </a>

                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/pages/inventory/?alert=LOW" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small py-2">
                            <span><i class="fa-solid fa-arrow-trend-down text-danger me-2"></i>SKU dưới định mức Min</span>
                            <span class="badge bg-danger"><?= (int) $alertStats['low_stock'] ?></span>
                        </a>
                        <a href="<?= BASE_URL ?>/pages/inventory/?alert=EXPIRING" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small py-2">
                            <span><i class="fa-solid fa-hourglass-half text-warning me-2"></i>Lô cận HSD (&le; 60 ngày)</span>
                            <span class="badge bg-warning text-dark"><?= (int) $alertStats['expiring'] ?></span>
                        </a>
                        <a href="<?= BASE_URL ?>/pages/inventory/?alert=EXPIRED" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small py-2">
                            <span><i class="fa-solid fa-calendar-xmark text-dark me-2"></i>Lô đã quá hạn</span>
                            <span class="badge bg-dark"><?= (int) $alertStats['expired'] ?></span>
                        </a>
                    </div>
                    <div class="p-2 text-center border-top">
                        <a href="<?= BASE_URL ?>/pages/inventory/" class="small text-primary text-decoration-none fw-semibold">Tra cứu tồn kho &rarr;</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (hasRole(ROLE_PLANNING, ROLE_MANAGER) && canAccessPage('production_planning')): ?>
    <?php

    require_once __DIR__ . '/production_demand_helpers.php';

    $planningAlertCount = 0;

    try {
        $planningPdo = Database::getConnection();

        if ($planningPdo instanceof PDO) {

            $planningAlerts = productionDemandSnapshot($planningPdo);

            $planningAlertCount = count(
                $planningAlerts['orders']
            );

            foreach ($planningAlerts['low_stock'] as $alert) {
                if ((float)$alert['replenish_quantity'] > 0) {
                    $planningAlertCount++;
                }
            }
        }
    } catch (Throwable $e) {
        error_log('Planning notification: ' . $e->getMessage());
    }
    ?>

    <a href="<?= BASE_URL ?>/pages/production_planning/#productionDemand"
       class="btn btn-light position-relative"
       title="Nhu cầu sản xuất">

        <i class="fa-solid fa-clipboard-list text-primary"></i>

        <?php if ($planningAlertCount > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                <?= $planningAlertCount ?>
            </span>
        <?php endif; ?>

    </a>

<?php endif; ?>

<div class="dropdown">
            <button class="btn d-flex align-items-center gap-2 border-0 bg-transparent dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="user-menu-icon"><i class="fa-solid <?= htmlspecialchars(ROLES_LIST[$currentUser['role']]['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></span>
                <span class="text-start d-none d-sm-block">
                    <span class="d-block fw-semibold text-dark" style="font-size: 0.875rem;"><?= htmlspecialchars($currentUser['fullname'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="d-block text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($currentUser['role_name'], ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-2">
                <li><h6 class="dropdown-header">Tài khoản: <?= htmlspecialchars($currentUser['username'], ENT_QUOTES, 'UTF-8') ?></h6></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="post" action="<?= BASE_URL ?>/auth/logout.php" class="px-2">
                        <?= csrfField() ?>
                        <button type="submit" class="dropdown-item py-2 text-danger rounded">
                            <i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Đăng xuất
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
<main class="app-content">
