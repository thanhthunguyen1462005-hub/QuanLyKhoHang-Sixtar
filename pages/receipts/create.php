<?php
$pageTitle = 'Lập phiếu nhập kho nguyên liệu';

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/raw_receipt_helpers.php';

requirePageAccess('receipts_raw');

if (!hasRole(ROLE_STAFF)) {
    setFlashMessage('warning', 'Chỉ Nhân viên kho được lập phiếu nhập nguyên liệu.');
    header('Location: ' . BASE_URL . '/pages/receipts/?type=raw');
    exit;
}

$pdo = Database::getConnection();

$id = filter_var(
    $_GET['request_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

try {
    if (!$pdo || !$id) {
        throw new DomainException('Không tìm thấy yêu cầu nhập kho hợp lệ.');
    }

    $request = rawReceiptRequest($pdo, $id);

    $lots = rawReceiptLots($pdo, $request);

    $locations = rawReceiptLocations(
        $pdo,
        (int) $request['warehouse_id']
    );

} catch (Throwable $e) {

    if (!($e instanceof DomainException)) {
        error_log($e->getMessage());
    }

    setFlashMessage(
        'warning',
        $e instanceof DomainException
        ? $e->getMessage()
        : 'Không tải được yêu cầu nhập kho.'
    );

    header('Location: ./?type=raw');
    exit;
}

$fmt = static fn($n) => number_format((float) $n, 3, ',', '.');

$val = static fn($n) => number_format((float) $n, 3, '.', '');

$qcLabel = static fn($s) => [
    'PASSED' => 'Đạt',
    'PARTIAL' => 'Đạt một phần',
    'REJECTED' => 'Không đạt'
][$s] ?? $s;


// Thông tin yêu cầu nhập kho

$fields = [
    'Mã yêu cầu nhập kho' => $request['request_code'],
    'Ngày yêu cầu' => $request['created_at'],
    'Loại nhập kho' => 'Nhập nguyên liệu từ nhà cung cấp',
    'Mã đơn mua hàng' => $request['po_code'],
    'Nhà cung cấp' => $request['supplier_name'],
    'Kho nhập được chỉ định' => $request['warehouse_code'] . ' - ' . $request['warehouse_name'],
    'Trạng thái yêu cầu' => 'Đã duyệt, chờ nhập kho'
];


// Thông tin kiểm định chất lượng

$qcFields = [
    'Mã biên bản kiểm định' => $request['qc_code'],
    'Mã lô' => implode(', ', array_column($lots, 'lot_number')),
    'Ngày kiểm định' => $request['inspection_date'],
    'Nhân viên kiểm định' => $request['inspector_name'],
    'Kết quả kiểm định' => $qcLabel($request['qc_result'])
];


// Tổng hợp theo từng nguyên liệu

$groups = [];

foreach ($lots as $lot) {

    $pid = $lot['product_id'];

    if (!isset($groups[$pid])) {

        $groups[$pid] = [
            'sku' => $lot['sku'],
            'name' => $lot['product_name'],
            'unit' => $lot['unit'],
            'delivered' => 0,
            'passed' => 0,
            'rejected' => 0,
            'remaining' => 0
        ];

    }

    foreach ([
        'delivered' => 'delivered_qty',
        'passed' => 'passed_qty',
        'rejected' => 'rejected_qty',
        'remaining' => 'remaining'
    ] as $key => $col) {

        $groups[$pid][$key] += (float) $lot[$col];

    }

}

$hasAllowed = array_sum(array_column($lots, 'remaining')) > 0;

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';

?>

<div class="page-container">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h4 class="fw-bold">

            <i class="fa-solid fa-boxes-stacked me-2"></i>

            Lập phiếu nhập kho nguyên liệu

        </h4>

        <a href="./?type=raw" class="btn btn-secondary">
            Quay lại
        </a>

    </div>


    <!-- Thông tin yêu cầu và kiểm định chất lượng -->

    <?php foreach ([
        'Thông tin yêu cầu nhập kho' => $fields,
        'Thông tin kiểm định chất lượng' => $qcFields
    ] as $title => $data): ?>

        <div class="card shadow-sm mb-4">

            <div class="card-header bg-white">

                <h5 class="mb-0">
                    <?= wmsEsc($title) ?>
                </h5>

            </div>

            <div class="card-body">

                <div class="row g-3">

                    <?php foreach ($data as $label => $value): ?>

                        <div class="col-md-4">

                            <label class="form-label">

                                <?= wmsEsc($label) ?>

                            </label>

                            <input class="form-control" value="<?= wmsEsc($value) ?>" readonly>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>

    <?php endforeach; ?>


    <form id="receiptForm" action="phieu_nhap_kho.php" method="post">

        <?= csrfField() ?>

        <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">


        <!-- Danh sách nguyên liệu và lô hàng -->

        <div class="card shadow-sm mb-4">

            <div class="card-header bg-white">

                <h5 class="mb-0">
                    Danh sách nguyên liệu và lô hàng
                </h5>

            </div>

            <div class="card-body table-responsive">

                <table class="table table-bordered align-middle">

                    <thead class="table-light">

                        <tr>

                            <th>STT</th>

                            <th>Mã nguyên liệu</th>

                            <th>Tên nguyên liệu</th>

                            <th>Mã lô</th>

                            <th>Ngày sản xuất</th>

                            <th>Hạn sử dụng</th>

                            <th>ĐVT</th>

                            <th>Số lượng lô hàng</th>

                            <th>Kết quả QC</th>

                            <th>SL được phép nhập tại kho (còn lại)</th>

                            <th>Số lượng thực nhập</th>

                            <th>Vị trí lưu trữ</th>

                        </tr>

                    </thead>

                    <tbody>

                            <?php foreach ($lots as $i => $lot):

                                $eligible = $lot['remaining'] > 0;

                                $lid = (int) $lot['lot_id'];

                                ?>

                            <tr>

                                <td>
                                        <?= $i + 1 ?>
                                </td>

                                <td>
                                        <?= wmsEsc($lot['sku']) ?>
                                </td>

                                <td>
                                        <?= wmsEsc($lot['product_name']) ?>
                                </td>

                                <td>
                                        <?= wmsEsc($lot['lot_number']) ?>
                                </td>

                                <td>
                                        <?= wmsEsc($lot['mfg_date']) ?>
                                </td>

                                <td>
                                        <?= wmsEsc($lot['expiry_date']) ?>
                                </td>

                                <td>
                                        <?= wmsEsc($lot['unit']) ?>
                                </td>

                                <td>
                                        <?= $fmt($lot['delivered_qty']) ?>
                                </td>

                                <td>
                                        <?= wmsEsc($qcLabel($lot['qc_result'])) ?>
                                </td>

                                <td>
                                        <?= $fmt($lot['remaining']) ?>
                                </td>

                                <td>

                                        <?php if ($eligible): ?>

                                        <input type="hidden" name="remaining_at_open[<?= $lid ?>]"
                                            value="<?= $val($lot['remaining']) ?>">

                                        <input type="number" name="quantities[<?= $lid ?>]" class="form-control actual-qty"
                                            style="min-width:110px" data-product="<?= (int) $lot['product_id'] ?>" step="0.001"
                                            min="0" max="<?= $val($lot['remaining']) ?>" required value="" placeholder="0">

                                        <?php else: ?>

                                        0

                                        <?php endif; ?>

                                </td>

                                <td>

                                        <?php if ($eligible): ?>

                                        <select class="form-select location-select" style="min-width:185px"
                                            name="locations[<?= $lid ?>]">

                                            <option value="">
                                                -- Chọn vị trí --
                                            </option>

                                                <?php foreach ($locations as $loc): ?>

                                                <option value="<?= (int) $loc['id'] ?>">

                                                        <?= wmsEsc($loc['location_code']) ?>

                                                    (<?= $fmt($loc['max_weight_kg']) ?> kg)

                                                </option>

                                                <?php endforeach; ?>

                                        </select>

                                        <?php else: ?>

                                        <span class="text-muted">
                                            Không còn lượng được phép nhập
                                        </span>

                                        <?php endif; ?>

                                </td>

                            </tr>

                            <?php endforeach; ?>

                    </tbody>

                </table>

                <?php if (!$locations): ?>

                    <div class="alert alert-warning">

                        Kho chưa có vị trí lưu trữ đang hoạt động.

                    </div>

                <?php endif; ?>

            </div>

        </div>


        <!-- Tổng hợp số lượng nhập kho -->

        <div class="card shadow-sm mb-4">

            <div class="card-header bg-white">

                <h5 class="mb-0">

                    Tổng hợp số lượng nhập kho và ghi chú

                </h5>

            </div>

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-bordered align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Mã nguyên liệu</th>

                                <th>Tên nguyên liệu</th>

                                <th>ĐVT</th>

                                <th>Tổng số lượng lô hàng</th>

                                <th>Số lượng đạt QC</th>

                                <th>Số lượng không đạt QC</th>

                                <th>Số lượng được phép nhập tại kho (còn lại)</th>

                                <th>Tổng số lượng thực nhập</th>

                                <th>Chênh lệch nhập kho</th>

                            </tr>

                        </thead>

                        <tbody>

                                <?php foreach ($groups as $pid => $g): ?>

                                <tr data-summary="<?= (int) $pid ?>" data-allowed="<?= $val($g['remaining']) ?>">

                                    <td>
                                            <?= wmsEsc($g['sku']) ?>
                                    </td>

                                    <td>
                                            <?= wmsEsc($g['name']) ?>
                                    </td>

                                    <td>
                                            <?= wmsEsc($g['unit']) ?>
                                    </td>

                                    <td>
                                            <?= $fmt($g['delivered']) ?>
                                    </td>

                                    <td>
                                            <?= $fmt($g['passed']) ?>
                                    </td>

                                    <td>
                                            <?= $fmt($g['rejected']) ?>
                                    </td>

                                    <td>
                                            <?= $fmt($g['remaining']) ?>
                                    </td>

                                    <td class="summary-actual">
                                        0,000
                                    </td>

                                    <td class="summary-diff">
                                            <?= $fmt(-$g['remaining']) ?>
                                    </td>

                                </tr>

                                <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>


                <!-- Ghi chú -->

                <div class="mt-3">

                    <label class="form-label" for="receiptNotes">
                        Ghi chú
                    </label>

                    <textarea id="receiptNotes" class="form-control" maxlength="1000" name="notes" rows="3"
                        placeholder="Nhập ghi chú nếu có"></textarea>

                </div>


                <div id="messageBox" class="mt-3" role="status" aria-live="polite"></div>


                <div class="d-flex justify-content-end gap-2 mt-4">

                    <a href="./?type=raw" class="btn btn-secondary">

                        Hủy

                    </a>

                    <button id="submitBtn" type="submit" class="btn btn-primary" <?= !$hasAllowed || !$locations ? 'disabled' : '' ?>>

                        Xác nhận lập phiếu nhập kho

                    </button>

                </div>

            </div>

        </div>

    </form>

</div>


<script>

    document.addEventListener('DOMContentLoaded', () => {

        const form = document.getElementById('receiptForm');

        const button = document.getElementById('submitBtn');

        const msg = document.getElementById('messageBox');

        const inputs = [...form.querySelectorAll('.actual-qty')];

        const fmt = new Intl.NumberFormat('vi-VN', {

            minimumFractionDigits: 3,

            maximumFractionDigits: 3

        });


        // Tự động tổng hợp số lượng và chênh lệch

        function summarize() {

            const totals = {};

            for (const input of inputs) {

                const value = Number(input.value);

                if (Number.isFinite(value) && value >= 0) {

                    totals[input.dataset.product] =
                        (totals[input.dataset.product] || 0)
                        + Math.round(value * 1000);

                }

                input.closest('tr')
                    .querySelector('.location-select')
                    .required = value > 0;

            }

            for (const row of form.querySelectorAll('[data-summary]')) {

                const actual =
                    (totals[row.dataset.summary] || 0) / 1000;

                const difference = Math.round(
                    (actual - Number(row.dataset.allowed)) * 1000
                ) / 1000;

                row.querySelector('.summary-actual').textContent =
                    fmt.format(actual);

                const cell = row.querySelector('.summary-diff');

                cell.textContent = fmt.format(difference);

                cell.classList.toggle('text-danger', difference < 0);

            }

        }

        inputs.forEach(input => {

            input.addEventListener('input', summarize);

        });

        summarize();


        // Hiển thị thông báo

        function show(text, success) {

            msg.className =
                'mt-3 alert alert-' + (success ? 'success' : 'danger');

            msg.textContent = text;

        }


        // Xử lý xác nhận lập phiếu nhập

        form.addEventListener('submit', async e => {

            e.preventDefault();

            if (!form.reportValidity()) {
                return;
            }

            if (!inputs.some(input => Number(input.value) > 0)) {

                show(
                    'Số lượng thực nhập không hợp lệ: tổng thực nhập phải lớn hơn 0.',
                    false
                );

                return;

            }

            if (!confirm('Xác nhận lập phiếu và cập nhật tồn kho ngay?')) {

                return;

            }

            button.disabled = true;

            button.textContent = 'Đang lưu phiếu...';

            try {

                const response = await fetch(form.action, {

                    method: 'POST',

                    body: new FormData(form),

                    credentials: 'same-origin'

                });

                const result = await response.json();

                if (!response.ok || !result.success) {

                    throw new Error(
                        result.message || 'Không thể lập phiếu nhập kho.'
                    );

                }

                show(result.message, true);

                for (const input of form.querySelectorAll('input,select,textarea')) {

                    input.disabled = true;

                }

                button.textContent = 'Đã lập phiếu';

                const back = document.createElement('a');

                back.href = './?type=raw';

                back.className = 'btn btn-outline-primary ms-2';

                back.textContent = 'Về danh sách phiếu';

                button.after(back);

            } catch (err) {

                show(
                    err.message ||
                    'Không thể lập phiếu nhập kho do lỗi hệ thống. Vui lòng thử lại.',
                    false
                );

                button.disabled = false;

                button.textContent = 'Xác nhận lập phiếu nhập kho';

            }

        });

    });

</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>