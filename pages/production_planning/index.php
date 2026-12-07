
<?php
$pageTitle = 'Lập kế hoạch sản xuất';

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/material_allocation_helpers.php';

requirePageAccess('production_planning');

$materials = [];
$finishedProducts = [];
$workshops = [];
$salesOrderLines = [];
$lowFinishedStock = [];
require_once __DIR__ . "/../../includes/production_demand_helpers.php";
$dbError = null;

try {
    $pdo = Database::getConnection();

    if (!$pdo) {
        throw new RuntimeException('Không thể kết nối database.');
    }

    $sql = "
        SELECT
            p.id,
            p.sku,
            p.name,
            p.unit,
            COALESCE(SUM(i.quantity), 0) AS stock,
            COALESCE(SUM(i.reserved_quantity), 0) AS reserved,
            COALESCE(
                SUM(i.quantity - i.reserved_quantity),
                0
            ) AS available
        FROM products p
        LEFT JOIN inventory i
            ON i.product_id = p.id
        WHERE p.type = 'RAW_MATERIAL'
        GROUP BY p.id, p.sku, p.name, p.unit
        ORDER BY p.id
    ";

    $workshops = $pdo->query(
        "SELECT id, workshop_code, workshop_name FROM workshops
         WHERE status = 'ACTIVE' ORDER BY workshop_code"
    )->fetchAll();
    $materials = $pdo->query($sql)->fetchAll();

    $stockOverview = materialStockOverview($pdo);

    foreach ($materials as &$material) {

        $stock = materialStockForProduct(
            $stockOverview,
            (int) $material['id']
        );

        $material['available'] = $stock['available'];
    }

    unset($material);
    $finishedProducts = $pdo->query("
    SELECT id, sku, name, unit
    FROM products
    WHERE type = 'FINISHED_GOODS'
      AND status = 'ACTIVE'
    ORDER BY name
")->fetchAll();
    $planningDemand = productionDemandSnapshot($pdo);
    $salesOrderLines = $planningDemand['orders'];
    $lowFinishedStock = $planningDemand['low_stock'];

} catch (Throwable $e) {
    error_log($e->getMessage());
    $dbError = 'Không thể tải dữ liệu nguyên liệu từ MySQL.';
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-container">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 bg-white border rounded-3 p-3 mb-4">
    <div>
      <h4 class="fw-bold mb-1"><i class="fa-solid fa-calendar-days text-primary me-2"></i>Lập kế hoạch sản xuất</h4>
      <div class="text-muted small">Sản xuất thông thường và sản xuất theo đơn hàng.</div>
    </div>
    <?php if (hasRole(ROLE_PLANNING)): ?>
        <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-primary"
        data-bs-toggle="modal" data-bs-target="#planModal"
        data-plan-type="NORMAL">
        <i class="fa-solid fa-plus me-1"></i>Sản xuất thông thường
    </button>
    <button type="button" class="btn btn-warning"
        data-bs-toggle="modal" data-bs-target="#planModal"
        data-plan-type="ORDER">
        <i class="fa-solid fa-clipboard-list me-1"></i>Sản xuất theo đơn hàng
    </button>
</div>
    <?php endif; ?>
  </div>
  <div class="alert alert-info small">
    Thành phẩm đạt QA/QC và nhập kho được cập nhật vào tồn kho.
</div>
  <div id="planSuccess" class="alert alert-success d-none" role="status"></div>

<div id="productionDemand" class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-bold">
        Đơn hàng cần sản xuất bổ sung
        <span class="badge bg-warning text-dark">
            <?= count($salesOrderLines) ?>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Đơn hàng</th>
                    <th>Kho được duyệt</th>
                    <th>Thành phẩm</th>
                    <th>Ngày giao</th>
                    <th>Khách đặt</th>
                    <th>Đã giao</th>
                    <th>Kho đáp ứng</th>
                    <th>Đã lên kế hoạch</th>
                    <th>Cần sản xuất</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($salesOrderLines as $line): ?>
                <tr>
                    <td><?= wmsEsc($line['order_code']) ?></td>
                    <td><?= wmsEsc($line['warehouse_code']) ?></td>
                    <td>
                        <strong><?= wmsEsc($line['sku']) ?></strong>
                        <div class="small">
                            <?= wmsEsc($line['product_name']) ?>
                        </div>
                    </td>
                    <td><?= wmsEsc($line['delivery_date'] ?? '—') ?></td>
                    <td><?= number_format($line['ordered_qty'], 0, '.', '') ?></td>
                    <td><?= number_format($line['shipped_qty'], 0, '.', '') ?></td>
                    <td><?= number_format($line['stock_covered'], 0, '.', '') ?></td>
                    <td><?= number_format($line['planned_qty'], 0, '.', '') ?></td>
                    <td class="text-danger fw-bold">
                        <?= number_format($line['production_quantity'], 0, '.', '') ?>
                        thùng
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$salesOrderLines): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted">
                        Không có đơn hàng cần lập thêm kế hoạch sản xuất.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="replenishmentDemand" class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-bold">
        Cảnh báo bổ sung tồn kho thành phẩm
        <span class="badge bg-danger">
            <?= count($lowFinishedStock) ?>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Thành phẩm</th>
                    <th>Tồn đạt QC, còn hạn</th>
                    <th>Min</th>
                    <th>Max</th>
                    <th>Đã lên KH thông thường</th>
                    <th>Đề xuất bổ sung tới Min</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($lowFinishedStock as $item): ?>
                <tr>
                    <td>
                        <strong><?= wmsEsc($item['sku']) ?></strong>
                        <div class="small">
                            <?= wmsEsc($item['product_name']) ?>
                        </div>
                    </td>
                    <td class="text-danger fw-bold">
                        <?= number_format($item['stock_quantity'], 0, '.', '') ?>
                    </td>
                    <td><?= number_format($item['min_stock'], 0, '.', '') ?></td>
                    <td><?= number_format($item['max_stock'], 0, '.', '') ?></td>
                    <td><?= number_format($item['planned_quantity'], 0, '.', '') ?></td>
                    <td class="fw-bold">
                        <?= number_format($item['replenish_quantity'], 0, '.', '') ?>
                        <?= wmsEsc($item['unit']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$lowFinishedStock): ?>
                <tr>
                    <td colspan="6" class="text-center text-success">
                        Không có thành phẩm dưới định mức Min.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-muted">
        Tồn được tính trên toàn bộ 5 kho thành phẩm.
        Kế hoạch bổ sung tồn kho không cần gắn với đơn hàng.
    </div>
</div>

  
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        Tồn kho nguyên liệu từ MySQL
    </div>

    <div class="table-responsive">
        <table class="table table-bordered mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã nguyên liệu</th>
                    <th>Tên nguyên liệu</th>
                    <th>Tồn kho</th>
                    <th>Đã giữ</th>
                    <th>Tổng khả dụng</th>
                    <th>Đơn vị</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($dbError): ?>
                    <tr>
                        <td colspan="6" class="text-danger text-center">
                            <?= htmlspecialchars($dbError) ?>
                        </td>
                    </tr>
                <?php elseif (empty($materials)): ?>
                    <tr>
                        <td colspan="6" class="text-center">
                            Chưa có dữ liệu nguyên liệu.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($materials as $material): ?>
                        <tr>
                            <td><?= htmlspecialchars($material['sku']) ?></td>
                            <td><?= htmlspecialchars($material['name']) ?></td>
                            <td><?= number_format((float)$material['stock'], 0, '.', '') ?></td>
                            <td><?= number_format((float)$material['reserved'], 0, '.', '') ?></td>
                            <td class="fw-bold">
                                <?= number_format((float)$material['available'], 0, '.', '') ?>
                            </td>
                            <td><?= htmlspecialchars($material['unit']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Danh sách kế hoạch sản xuất</div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Mã kế hoạch</th><th>Loại kế hoạch / Đơn hàng</th><th>Sản phẩm</th><th>Phân xưởng</th><th>Số lượng</th><th>Ngày bắt đầu</th><th>Ngày kết thúc</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody id="plansBody"></tbody>
      </table>
    </div>
  </div>
</div>
<div class="modal fade" id="planModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Tạo kế hoạch sản xuất</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
    <form id="planForm">
    <?= csrfField() ?>
      <div class="modal-body"><div class="row g-3">
        <div class="col-12">
    <label for="planType" class="form-label">Loại kế hoạch</label>
    <select id="planType" class="form-select">
        <option value="NORMAL">Sản xuất thông thường</option>
        <option value="ORDER">Sản xuất theo đơn hàng</option>
    </select>
</div>

<div class="col-12 d-none" id="wmsOrderLineWrap">
    <label class="form-label" for="orderLine">Đơn hàng cần sản xuất *</label>
          <select class="form-select" id="orderLine">
            <option value="">-- Chọn đơn hàng còn thiếu thành phẩm --</option>
            <?php foreach ($salesOrderLines as $line): ?>
              <option value="<?= wmsEsc($line['order_code'] . '|' . (int) $line['product_id']) ?>"
                      data-product-id="<?= (int) $line['product_id'] ?>"
                      data-max-quantity="<?= (int) $line['production_quantity'] ?>">
                <?= wmsEsc($line['order_code'] . ' · ' . $line['sku'] . ' · ' . $line['product_name'] . ' · cần sản xuất ' . number_format((float) $line['production_quantity'], 0, '.', '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Chỉ các SO đã duyệt và còn thiếu sản lượng mới xuất hiện.</div>
        </div>
        <div class="col-md-6"><label class="form-label" for="product">Sản phẩm *</label>
<select class="form-select" id="product" required>
    <option value="">-- Chọn thành phẩm --</option>
    <?php foreach ($finishedProducts as $product): ?>
        <option value="<?= (int) $product['id'] ?>">
            <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
        </option>
    <?php endforeach; ?>
</select>
</div>
        <div class="col-md-6"><label class="form-label" for="quantity">Số lượng (thùng) *</label><input class="form-control" type="number" id="quantity" min="1" max="1000000" step="1" required></div>
        <div class="col-12">
            <label class="form-label" for="workshop">Phân xưởng thực hiện *</label>
            <select class="form-select" id="workshop" required>
                <option value="">-- Chọn phân xưởng --</option>
                <?php foreach ($workshops as $workshop): ?>
                    <option value="<?= (int) $workshop['id'] ?>">
                        <?= wmsEsc($workshop['workshop_code'] . ' - ' . $workshop['workshop_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">Chỉ phân xưởng được giao mới có thể gửi yêu cầu nguyên liệu và báo cáo thành phẩm.</div>
        </div>
        <div class="col-md-6"><label class="form-label" for="startDate">Ngày bắt đầu *</label><input class="form-control" type="date" id="startDate" required></div>
        <div class="col-md-6"><label class="form-label" for="endDate">Ngày kết thúc *</label><input class="form-control" type="date" id="endDate" required></div>
        <div class="col-12">
    <div class="border rounded p-3 bg-light">
        <h6 class="fw-bold mb-2">Nguyên liệu cần dùng</h6>

        <div class="table-responsive">
            <table class="table table-sm table-bordered bg-white mb-2">
                <thead>
                    <tr>
                        <th>Nguyên liệu</th>
                        <th>Cần dùng</th>
                        <th>Tổng khả dụng</th>
                        <th>Đánh giá</th>
                    </tr>
                </thead>
                <tbody id="bomBody">
                    <tr>
                        <td colspan="4" class="text-muted text-center">
                            Chọn sản phẩm và nhập số lượng để tính.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="bomSummary" class="small"></div>
        <div class="text-muted small mt-2">
            Định mức đang sử dụng là số liệu giả định phục vụ demo đồ án.
        </div>
    </div>
</div>
        <div class="col-12"><label class="form-label" for="note">Ghi chú</label><textarea class="form-control" id="note" rows="2" maxlength="500"></textarea></div>
      </div><div id="formError" class="text-danger small mt-3" role="alert"></div></div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button><button type="submit" class="btn btn-primary">Lưu kế hoạch</button></div>
    </form>
  </div></div>
</div>
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Chi tiết kế hoạch</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
    <div class="modal-body" id="detailContent"></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button></div>
  </div></div>
</div>

<script>
(() => {
    'use strict';

    const $ = id => document.getElementById(id);

    const wmsPlanningMessage =
        sessionStorage.getItem('wmsPlanningMessage');

    if (wmsPlanningMessage) {
        $('planSuccess').textContent = wmsPlanningMessage;
        $('planSuccess').classList.remove('d-none');
        sessionStorage.removeItem('wmsPlanningMessage');
    }

    const escapeHtml = value =>
        String(value ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[ch]));

    const formatNumber = n =>
        Number(n).toFixed(0);

    const formatDate = date => {
        const parts = String(date ?? '').split('-');
        return parts.length === 3
            ? `${parts[2]}/${parts[1]}/${parts[0]}`
            : escapeHtml(date);
    };

let bomMaterials = [];
let bomLoadedProductId = null;
let bomRequestId = 0;

function renderBom() {
    const productId = Number($('product').value);
    const quantity = Number($('quantity').value);

    if (!productId || !Number.isSafeInteger(quantity) || quantity < 1) {
        $('bomBody').innerHTML = `
            <tr>
                <td colspan="4" class="text-center text-muted">
                    Chọn sản phẩm và nhập số lượng hợp lệ để tính.
                </td>
            </tr>
        `;
        $('bomSummary').textContent = '';
        return;
    }

    if (bomLoadedProductId !== productId) {
        $('bomBody').innerHTML = `
            <tr>
                <td colspan="4" class="text-center text-muted">
                    Đang tải định mức nguyên liệu...
                </td>
            </tr>
        `;
        $('bomSummary').textContent = '';
        return;
    }

    if (!Array.isArray(bomMaterials) || bomMaterials.length === 0) {
        $('bomBody').innerHTML = `
            <tr>
                <td colspan="4" class="text-center text-warning">
                    Sản phẩm chưa có định mức nguyên liệu.
                </td>
            </tr>
        `;
        $('bomSummary').textContent = '';
        return;
    }

    let shortageCount = 0;

    $('bomBody').innerHTML = bomMaterials.map(material => {
        const required =
            Math.ceil(Number((Number(material.quantity_per_unit) * quantity).toFixed(6)));

        const available = Number(material.available);
        const shortage = Math.max(0, required - available);
        const enough = shortage <= 0.000001;

        if (!enough) shortageCount++;

        return `
            <tr>
                <td>${escapeHtml(material.material_name)}</td>
                <td>
                    ${formatNumber(required)}
                    ${escapeHtml(material.unit)}
                </td>
                <td>
                    ${formatNumber(available)}
                    ${escapeHtml(material.unit)}
                </td>
                <td>
                    <span class="badge ${enough ? 'bg-success' : 'bg-danger'}">
                        ${enough ? 'Đủ' : 'Thiếu ' + formatNumber(shortage)}
                    </span>
                </td>
            </tr>
        `;
    }).join('');

    $('bomSummary').innerHTML = shortageCount === 0
        ? '<span class="text-success fw-bold">Đủ nguyên liệu theo tồn kho hiện tại.</span>'
        : `<span class="text-danger fw-bold">
            Có ${shortageCount} nguyên liệu bị thiếu.
           </span>`;
}

async function loadBom() {
    const productId = Number($('product').value);
    const requestId = ++bomRequestId;

    bomMaterials = [];
    bomLoadedProductId = null;

    if (!productId) {
        renderBom();
        return;
    }

    renderBom();

    try {
        const response = await fetch(
            `api.php?bom_product_id=${encodeURIComponent(productId)}`,
            {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }
        );

        const result = await response.json();

        // Bỏ qua kết quả cũ nếu người dùng đã đổi sản phẩm.
        if (requestId !== bomRequestId) return;

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Không thể tải định mức.');
        }

        bomMaterials = Array.isArray(result.materials)
    ? result.materials
    : [];
        bomLoadedProductId = productId;
        renderBom();

    } catch (error) {
        if (requestId !== bomRequestId) return;

        $('bomBody').innerHTML = `
            <tr>
                <td colspan="4" class="text-center text-danger">
                    ${escapeHtml(error.message)}
                </td>
            </tr>
        `;
        $('bomSummary').textContent = '';
    }
}

$('product').addEventListener('change', loadBom);
$('quantity').addEventListener('input', renderBom);
function syncWmsPlanType() {
    const byOrder = $('planType').value === 'ORDER';

    $('wmsOrderLineWrap').classList.toggle('d-none', !byOrder);
    $('orderLine').required = byOrder;
    $('orderLine').disabled = !byOrder;

    if (!byOrder) {
        $('orderLine').value = '';
        $('product').disabled = false;
        $('quantity').max = '1000000';
    }
}

$('planType').addEventListener('change', syncWmsPlanType);

$('planModal').addEventListener('show.bs.modal', event => {

    $('planForm').reset();

    $('product').disabled = false;
    $('quantity').max = '1000000';

    $('planType').value =
        event.relatedTarget?.dataset.planType || 'NORMAL';

    syncWmsPlanType();
    loadBom();
});
    let plans = [];

    const canApprove = <?= hasRole(ROLE_MANAGER) ? 'true' : 'false' ?>;

    const planStatus = status => ({
        PENDING_APPROVAL: 'Chờ phê duyệt',
        PLANNED: 'Đã lập kế hoạch',
        IN_PROGRESS: 'Đang thực hiện',
        COMPLETED: 'Hoàn thành',
        CANCELLED: 'Đã hủy'
    }[status] || status);

    function render() {
        $('plansBody').innerHTML = plans.length
            ? plans.map(p => `
                <tr>
                    <td>${escapeHtml(p.plan_code)}</td>
                    <td>${escapeHtml(p.order_code || 'Sản xuất thông thường')}</td>
                    <td>${escapeHtml(p.product_name)}</td>
                    <td>${escapeHtml(p.workshop_name || 'Chưa chỉ định')}</td>
                    <td>${formatNumber(p.quantity)}</td>
                    <td>${formatDate(p.start_date)}</td>
                    <td>${formatDate(p.end_date)}</td>
                    <td>
                        <span class="badge bg-secondary">
                            ${escapeHtml(planStatus(p.status))}
                        </span>
                    </td>
                    <td>
                        <button type="button"
                            class="btn btn-sm btn-outline-primary view-plan"
                            data-id="${Number(p.id)}">
                            Xem
                        </button>

                        ${canApprove && p.status === 'PENDING_APPROVAL'
                            ? `<button type="button"
                                class="btn btn-sm btn-success approve-plan"
                                data-id="${Number(p.id)}">
                                Phê duyệt
                               </button>`
                            : ''
                        }
                    </td>
                </tr>
            `).join('')
            : `<tr>
                <td colspan="9" class="text-center text-muted py-4">
                    Chưa có kế hoạch trong MySQL.
                </td>
               </tr>`;
    }

    async function loadPlans() {
        const response = await fetch('api.php', {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Không thể tải kế hoạch.');
        }

        plans = result.plans;
        render();
    }

    $('planForm').addEventListener('submit', async event => {
        event.preventDefault();

        $('formError').textContent = '';

        const productId = Number($('product').value);
        const quantity = Number($('quantity').value);
        const workshopId = Number($('workshop').value);
        const start = $('startDate').value;
        const end = $('endDate').value;
        const orderLine = $('orderLine').selectedOptions[0];
        const orderCode = $('orderLine').value
            ? $('orderLine').value.split('|', 2)[0]
            : '';
        const maxOrderQuantity = Number(orderLine.dataset.maxQuantity || 0);
        const planType = $('planType').value;

        if (planType === 'ORDER' && !orderCode) {
            $('formError').textContent =
                'Vui lòng chọn đơn hàng còn thiếu thành phẩm.';
            return;
        }

        if (
            !Number.isSafeInteger(productId) ||
            productId < 1 ||
            !Number.isSafeInteger(workshopId) ||
            workshopId < 1 ||
            !Number.isSafeInteger(quantity) ||
            quantity < 1 ||
            quantity > 1000000 ||
            !start ||
            !end ||
            end < start
        ) {
            $('formError').textContent =
                'Vui lòng chọn sản phẩm, phân xưởng, số lượng và ngày hợp lệ.';
            return;
        }
        if (orderCode && quantity > maxOrderQuantity) {
            $('formError').textContent =
                'Số lượng kế hoạch vượt phần còn thiếu của đơn bán.';
            return;
        }

        const formData = new FormData();

        formData.append('product_id', String(productId));
        formData.append('workshop_id', String(workshopId));
        formData.append('quantity', String(quantity));
        formData.append('start_date', start);
        formData.append('end_date', end);
        formData.append('note', $('note').value.trim());
        formData.append('order_code', orderCode);
        formData.append('plan_type', planType);

        formData.append(
            'csrf_token',
            $('planForm').querySelector('[name="csrf_token"]').value
        );

        const submitButton =
            $('planForm').querySelector('[type="submit"]');

        submitButton.disabled = true;

        try {
            const response = await fetch('api.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                if (Number.isFinite(Number(result.remaining_quantity))) {
                    const orderOption = $('orderLine').selectedOptions[0];
                    orderOption.dataset.maxQuantity = String(result.remaining_quantity);
                    $('quantity').max = String(result.remaining_quantity);
                }
                throw new Error(result.message || 'Không thể lưu kế hoạch.');
            }

            sessionStorage.setItem(
                'wmsPlanningMessage',
                result.message
            );
            window.location.reload();
            return;

} catch (error) {
            $('formError').textContent = error.message;
        } finally {
            submitButton.disabled = false;
        }
    });

    $('orderLine').addEventListener('change', () => {
        const option = $('orderLine').selectedOptions[0];
        const productId = option.dataset.productId || '';
        $('product').disabled = productId !== '';
        if (productId) {
            $('product').value = productId;
            $('quantity').max = option.dataset.maxQuantity;
            loadBom();
        } else {
            $('product').value = '';
            $('quantity').max = '1000000';
            renderBom();
        }
    });

   $('plansBody').addEventListener('click', async event => {
    const button = event.target.closest('.view-plan');

    if (!button) return;

    const plan = plans.find(
        p => Number(p.id) === Number(button.dataset.id)
    );

    if (!plan) return;

    // Hiển thị thông tin kế hoạch trước.
    $('detailContent').dataset.planId = String(plan.id);
    $('detailContent').innerHTML = `
        <p><strong>Mã kế hoạch:</strong>
            ${escapeHtml(plan.plan_code)}</p>

        <p><strong>Sản phẩm:</strong>
            ${escapeHtml(plan.product_name)}</p>

        <p><strong>Phân xưởng:</strong>
            ${escapeHtml(plan.workshop_name || 'Chưa chỉ định')}</p>

        <p><strong>Số lượng:</strong>
            ${formatNumber(plan.quantity)} thùng</p>

        <p><strong>Ngày bắt đầu:</strong>
            ${formatDate(plan.start_date)}</p>

        <p><strong>Ngày kết thúc:</strong>
            ${formatDate(plan.end_date)}</p>

        <p><strong>Trạng thái:</strong>
            ${escapeHtml(
                planStatus(plan.status)
            )}</p>

        <p><strong>Ghi chú:</strong>
            ${escapeHtml(plan.note || 'Không có')}</p>

        <hr>

        <h6 class="fw-bold">Nhu cầu bổ sung đã ghi nhận</h6>

        ${plan.shortages && plan.shortages.length
            ? `<div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>Nguyên liệu</th>
                            <th>Cần dùng</th>
                            <th>Khả dụng khi lập</th>
                            <th>Cần bổ sung</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${plan.shortages.map(m => `
                            <tr>
                                <td>${escapeHtml(m.material_name)}</td>
                                <td>${formatNumber(m.required_quantity)}</td>
                                <td>${formatNumber(m.available_quantity)}</td>
                                <td class="text-danger fw-bold">
                                    ${formatNumber(m.shortage_quantity)}
                                    ${escapeHtml(m.unit)}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
               </div>`
            : '<p class="text-muted">Không có nhu cầu bổ sung được ghi nhận.</p>'
        }

        <hr>

        <h6 class="fw-bold">Nguyên liệu cần dùng</h6>

        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>Nguyên liệu</th>
                        <th>Cần dùng</th>
                        <th>Tổng khả dụng</th>
                        <th>Đánh giá</th>
                    </tr>
                </thead>
                <tbody id="detailBomBody">
                    <tr>
                        <td colspan="4" class="text-center text-muted">
                            Đang tải nguyên liệu...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="detailBomSummary" class="small"></div>

        <p class="text-muted small mt-2">
            Định mức minh họa cho đồ án.
            Tồn kho được lấy tại thời điểm xem kế hoạch.
        </p>
    `;

    bootstrap.Modal
        .getOrCreateInstance($('detailModal'))
        .show();

    // Lấy nguyên liệu theo sản phẩm của kế hoạch.
    try {
        const response = await fetch(
            `api.php?bom_product_id=${encodeURIComponent(plan.product_id)}`,
            {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Không thể tải nguyên liệu.'
            );
        }

        const materials = Array.isArray(result.materials)
            ? result.materials
            : [];

        // Nếu người dùng đã chuyển sang kế hoạch khác,
        // không hiển thị kết quả của yêu cầu cũ.
        if (
            $('detailContent').querySelector('#detailBomBody') === null ||
            $('detailContent').dataset.planId !== String(plan.id)
        ) {
            return;
        }

        if (materials.length === 0) {
            $('detailBomBody').innerHTML = `
                <tr>
                    <td colspan="4" class="text-center text-warning">
                        Sản phẩm chưa có định mức nguyên liệu.
                    </td>
                </tr>
            `;
            return;
        }

        let shortageCount = 0;

        $('detailBomBody').innerHTML = materials.map(material => {
            const required =
                Math.ceil(Number((Number(material.quantity_per_unit) * Number(plan.quantity)).toFixed(6)));

            const available = Number(material.available);

            const shortage = Math.max(0, required - available);
            const enough = shortage <= 0.000001;

            if (!enough) shortageCount++;

            return `
                <tr>
                    <td>${escapeHtml(material.material_name)}</td>

                    <td>
                        ${formatNumber(required)}
                        ${escapeHtml(material.unit)}
                    </td>

                    <td>
                        ${formatNumber(available)}
                        ${escapeHtml(material.unit)}
                    </td>

                    <td>
                        <span class="badge ${enough ? 'bg-success' : 'bg-danger'}">
                            ${enough
                                ? 'Đủ'
                                : 'Thiếu ' + formatNumber(shortage)}
                        </span>
                    </td>
                </tr>
            `;
        }).join('');

        $('detailBomSummary').innerHTML = shortageCount === 0
            ? '<span class="text-success fw-bold">Đủ nguyên liệu theo tồn kho hiện tại.</span>'
            : `<span class="text-danger fw-bold">
                Có ${shortageCount} nguyên liệu bị thiếu.
               </span>`;

    } catch (error) {
        if ($('detailContent').dataset.planId !== String(plan.id)) {
            return;
        }

        $('detailBomBody').innerHTML = `
            <tr>
                <td colspan="4" class="text-center text-danger">
                    ${escapeHtml(error.message)}
                </td>
            </tr>
        `;
    }
});

    $('plansBody').addEventListener('click', async event => {
        const button = event.target.closest('.approve-plan');

        if (!button || !canApprove) return;

        if (!confirm('Phê duyệt và giao kế hoạch này cho phân xưởng?')) {
            return;
        }

        button.disabled = true;

        const data = new FormData();

        data.append('action', 'approve');
        data.append('plan_id', button.dataset.id);

        data.append(
            'csrf_token',
            $('planForm').querySelector('[name="csrf_token"]').value
        );

        try {
            const response = await fetch('api.php', {
                method: 'POST',
                body: data,
                credentials: 'same-origin'
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message);
            }

            $('planSuccess').textContent = result.message;
            $('planSuccess').classList.remove('d-none');

            await loadPlans();

        } catch (error) {
            alert(error.message);
        } finally {
            button.disabled = false;
        }
    });

    loadPlans().catch(error => {
        $('plansBody').innerHTML = `
            <tr>
                <td colspan="9" class="text-danger text-center py-4">
                    ${escapeHtml(error.message)}
                </td>
            </tr>
        `;
    });
})();
</script>


<?php include __DIR__ . '/../../includes/footer.php'; ?>