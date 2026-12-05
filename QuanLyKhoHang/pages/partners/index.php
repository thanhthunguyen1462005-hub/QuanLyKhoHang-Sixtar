<?php
/**
 * FR-05: QUẢN LÝ NHÀ CUNG CẤP & KHÁCH HÀNG
 */
$pageTitle = 'Nhà Cung Cấp & Khách Hàng (FR-05)';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
requirePageAccess('partners');

$pdo = Database::getConnection();
$tab = ($_GET['tab'] ?? 'suppliers') === 'customers' ? 'customers' : 'suppliers';
$canManageSuppliers = hasRole(ROLE_PROCUREMENT);
$canManageCustomers = hasRole(ROLE_SALES);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flashType = 'warning';
    $flashText = 'Yêu cầu không hợp lệ.';
    $redirectTab = ($_POST['redirect_tab'] ?? 'suppliers') === 'customers' ? 'customers' : 'suppliers';

    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $flashText = 'Phiên làm việc không hợp lệ.';
    } elseif ($pdo === null) {
        $flashType = 'danger';
        $flashText = 'Không thể kết nối cơ sở dữ liệu.';
    } else {
        $action = $_POST['action'] ?? '';
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $contact = trim((string) ($_POST['contact_person'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));

        try {
            if ($action === 'save_supplier') {
                if (!$canManageSuppliers) {
                    throw new DomainException('Chỉ Bộ phận Mua hàng mới có quyền quản lý Nhà cung cấp.');
                }
                if ($code === '' || $name === '') {
                    throw new DomainException('Vui lòng nhập đầy đủ Mã và Tên nhà cung cấp.');
                }
                $id = filter_var($_POST['partner_id'] ?? null, FILTER_VALIDATE_INT);
                $pdo->beginTransaction();
                if ($id) {
                    $pdo->prepare('UPDATE suppliers SET code=?, name=?, contact_person=?, phone=?, email=?, address=? WHERE id=?')
                        ->execute([$code, $name, $contact ?: null, $phone ?: null, $email ?: null, $address ?: null, $id]);
                    logAudit($pdo, 'UPDATE', 'SUPPLIER', (string) $id, ['code' => $code, 'name' => $name]);
                    $flashText = 'Đã cập nhật nhà cung cấp ' . $name;
                } else {
                    $pdo->prepare('INSERT INTO suppliers (code, name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?, ?)')
                        ->execute([$code, $name, $contact ?: null, $phone ?: null, $email ?: null, $address ?: null]);
                    $newId = (int) $pdo->lastInsertId();
                    logAudit($pdo, 'INSERT', 'SUPPLIER', (string) $newId, ['code' => $code, 'name' => $name]);
                    $flashText = 'Đã thêm nhà cung cấp ' . $name;
                }
                $pdo->commit();
                $flashType = 'success';
            } elseif ($action === 'save_customer') {
                $redirectTab = 'customers';
                if (!$canManageCustomers) {
                    throw new DomainException('Chỉ Bộ phận Bán hàng mới có quyền quản lý Khách hàng.');
                }
                if ($code === '' || $name === '') {
                    throw new DomainException('Vui lòng nhập đầy đủ Mã và Tên khách hàng.');
                }
                $id = filter_var($_POST['partner_id'] ?? null, FILTER_VALIDATE_INT);
                $pdo->beginTransaction();
                if ($id) {
                    $pdo->prepare('UPDATE customers SET code=?, name=?, phone=?, email=?, address=? WHERE id=?')
                        ->execute([$code, $name, $phone ?: null, $email ?: null, $address ?: null, $id]);
                    logAudit($pdo, 'UPDATE', 'CUSTOMER', (string) $id, ['code' => $code, 'name' => $name]);
                    $flashText = 'Đã cập nhật khách hàng ' . $name;
                } else {
                    $pdo->prepare('INSERT INTO customers (code, name, phone, email, address) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$code, $name, $phone ?: null, $email ?: null, $address ?: null]);
                    $newId = (int) $pdo->lastInsertId();
                    logAudit($pdo, 'INSERT', 'CUSTOMER', (string) $newId, ['code' => $code, 'name' => $name]);
                    $flashText = 'Đã thêm khách hàng ' . $name;
                }
                $pdo->commit();
                $flashType = 'success';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $flashType = 'danger';
            $flashText = $e->getCode() === '23000' ? 'Mã đối tác đã tồn tại.' : 'Lỗi lưu dữ liệu đối tác.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $flashText = $e->getMessage();
        }
    }

    setFlashMessage($flashType, $flashText);
    header('Location: ' . BASE_URL . '/pages/partners/?tab=' . $redirectTab);
    exit;
}

$flashMessage = consumeFlashMessage();
$suppliers = [];
$customers = [];
if ($pdo !== null) {
    $suppliers = $pdo->query(
        'SELECT s.*, COUNT(DISTINCT l.id) AS lot_count
         FROM suppliers s
         LEFT JOIN product_lots l ON l.supplier_id = s.id
         GROUP BY s.id
         ORDER BY s.code'
    )->fetchAll();

    $customers = $pdo->query(
        'SELECT c.*, COUNT(DISTINCT so.id) AS order_count
         FROM customers c
         LEFT JOIN sales_orders so ON so.customer_id = c.id
         GROUP BY c.id
         ORDER BY c.code'
    )->fetchAll();
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded-3 border">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-handshake text-primary me-2"></i>Nhà Cung Cấp &amp; Khách Hàng (FR-05)</h4>
            <div class="text-muted small">Quản lý hồ sơ Nhà cung cấp liên kết nguồn gốc lô nguyên liệu và Khách hàng phân phối thành phẩm.</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canManageSuppliers): ?>
                <button class="btn btn-primary btn-sm" onclick="openPartnerModal('supplier')"><i class="fa-solid fa-plus me-1"></i> Thêm Nhà Cung Cấp</button>
            <?php endif; ?>
            <?php if ($canManageCustomers): ?>
                <button class="btn btn-success btn-sm" onclick="openPartnerModal('customer')"><i class="fa-solid fa-plus me-1"></i> Thêm Khách Hàng</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($flashMessage !== null): ?>
        <div class="alert alert-<?= wmsEsc($flashMessage['type']) ?> alert-dismissible fade show">
            <?= wmsEsc($flashMessage['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <ul class="nav nav-pills mb-3">
        <li class="nav-item"><a class="nav-link <?= $tab === 'suppliers' ? 'active' : '' ?>" href="?tab=suppliers">Nhà cung cấp (<?= count($suppliers) ?>)</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'customers' ? 'active' : '' ?>" href="?tab=customers">Khách hàng (<?= count($customers) ?>)</a></li>
    </ul>

    <?php if ($tab === 'suppliers'): ?>
        <div class="custom-table shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Mã NCC</th><th>Tên Nhà Cung Cấp</th><th>Liên Hệ</th><th>Điện Thoại / Email</th><th>Địa Chỉ</th><th class="text-center">Số Lô Liên Kết</th><?php if ($canManageSuppliers): ?><th class="text-end">Sửa</th><?php endif; ?></tr></thead>
                    <tbody>
                        <?php foreach ($suppliers as $s): ?>
                            <tr>
                                <td><code><?= wmsEsc($s['code']) ?></code></td>
                                <td class="fw-semibold"><?= wmsEsc($s['name']) ?></td>
                                <td><?= wmsEsc($s['contact_person'] ?? '—') ?></td>
                                <td class="small"><?= wmsEsc($s['phone'] ?? '—') ?><br><span class="text-muted"><?= wmsEsc($s['email'] ?? '') ?></span></td>
                                <td class="small"><?= wmsEsc($s['address'] ?? '—') ?></td>
                                <td class="text-center"><span class="badge bg-info text-dark"><?= (int) $s['lot_count'] ?> lô</span></td>
                                <?php if ($canManageSuppliers): ?>
                                    <td class="text-end"><button class="btn btn-sm btn-light border" onclick='editPartner("supplier", <?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'><i class="fa-solid fa-pen"></i></button></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="custom-table shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Mã KH</th><th>Tên Khách Hàng</th><th>Điện Thoại / Email</th><th>Địa Chỉ</th><th class="text-center">Đơn Hàng</th><?php if ($canManageCustomers): ?><th class="text-end">Sửa</th><?php endif; ?></tr></thead>
                    <tbody>
                        <?php foreach ($customers as $c): ?>
                            <tr>
                                <td><code><?= wmsEsc($c['code']) ?></code></td>
                                <td class="fw-semibold"><?= wmsEsc($c['name']) ?></td>
                                <td class="small"><?= wmsEsc($c['phone'] ?? '—') ?><br><span class="text-muted"><?= wmsEsc($c['email'] ?? '') ?></span></td>
                                <td class="small"><?= wmsEsc($c['address'] ?? '—') ?></td>
                                <td class="text-center"><span class="badge bg-success"><?= (int) $c['order_count'] ?> đơn</span></td>
                                <?php if ($canManageCustomers): ?>
                                    <td class="text-end"><button class="btn btn-sm btn-light border" onclick='editPartner("customer", <?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'><i class="fa-solid fa-pen"></i></button></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="partnerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" id="partnerAction" value="save_supplier">
                <input type="hidden" name="redirect_tab" id="partnerTab" value="suppliers">
                <input type="hidden" name="partner_id" id="partnerId" value="">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="partnerModalTitle">Đối Tác</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-5"><label class="form-label small fw-bold">Mã đối tác *</label><input type="text" name="code" id="partnerCode" class="form-control form-control-sm" required></div>
                        <div class="col-md-7"><label class="form-label small fw-bold">Tên đối tác *</label><input type="text" name="name" id="partnerName" class="form-control form-control-sm" required></div>
                        <div class="col-md-6" id="contactGroup"><label class="form-label small fw-bold">Người liên hệ</label><input type="text" name="contact_person" id="partnerContact" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Số điện thoại</label><input type="text" name="phone" id="partnerPhone" class="form-control form-control-sm"></div>
                        <div class="col-12"><label class="form-label small fw-bold">Email</label><input type="email" name="email" id="partnerEmail" class="form-control form-control-sm"></div>
                        <div class="col-12"><label class="form-label small fw-bold">Địa chỉ</label><textarea name="address" id="partnerAddress" rows="2" class="form-control form-control-sm"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary btn-sm">Lưu thông tin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openPartnerModal(kind) {
    document.getElementById('partnerId').value = '';
    document.getElementById('partnerCode').value = '';
    document.getElementById('partnerName').value = '';
    document.getElementById('partnerContact').value = '';
    document.getElementById('partnerPhone').value = '';
    document.getElementById('partnerEmail').value = '';
    document.getElementById('partnerAddress').value = '';
    if (kind === 'supplier') {
        document.getElementById('partnerModalTitle').textContent = 'Thêm Nhà Cung Cấp';
        document.getElementById('partnerAction').value = 'save_supplier';
        document.getElementById('partnerTab').value = 'suppliers';
        document.getElementById('contactGroup').style.display = '';
    } else {
        document.getElementById('partnerModalTitle').textContent = 'Thêm Khách Hàng';
        document.getElementById('partnerAction').value = 'save_customer';
        document.getElementById('partnerTab').value = 'customers';
        document.getElementById('contactGroup').style.display = 'none';
    }
    new bootstrap.Modal(document.getElementById('partnerModal')).show();
}
function editPartner(kind, obj) {
    openPartnerModal(kind);
    document.getElementById('partnerModalTitle').textContent = (kind === 'supplier' ? 'Sửa Nhà Cung Cấp: ' : 'Sửa Khách Hàng: ') + obj.code;
    document.getElementById('partnerId').value = obj.id;
    document.getElementById('partnerCode').value = obj.code || '';
    document.getElementById('partnerName').value = obj.name || '';
    document.getElementById('partnerContact').value = obj.contact_person || '';
    document.getElementById('partnerPhone').value = obj.phone || '';
    document.getElementById('partnerEmail').value = obj.email || '';
    document.getElementById('partnerAddress').value = obj.address || '';
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
