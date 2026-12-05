<?php
$currentUser = currentUser();
$alertStats = getAlertSummary(Database::getConnection());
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
