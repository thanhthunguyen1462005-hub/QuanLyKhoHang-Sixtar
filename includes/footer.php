<?php
/**
 * Footer Template - WMS Factory
 */
?>
    </main>

<!-- Footer Bar -->
<footer class="app-footer bg-white border-top py-3 px-4 d-flex flex-wrap justify-content-between align-items-center text-muted small">
    <div>
        <strong><?= APP_NAME ?> v<?= APP_VERSION ?></strong> &copy; <?= date('Y') ?> - Quản lý kho nguyên liệu, bao bì & nước ngọt thành phẩm
    </div>
    <div class="d-flex gap-3">
        <span>Tuân thủ: ISO 9001:2015</span>
        <span>•</span>
        <span>Nguyên tắc: FEFO / FIFO</span>
        <span>•</span>
        <span>Bảo mật: RBAC 9 Vai trò</span>
    </div>
</footer>
</div> <!-- /app-main -->
</div> <!-- /app-wrapper -->

<!-- Bootstrap 5.3 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom Main JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= @filemtime(__DIR__ . '/../assets/js/main.js') ?: APP_VERSION ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/table-pagination.js?v=<?= @filemtime(__DIR__ . '/../assets/js/table-pagination.js') ?: APP_VERSION ?>"></script>

</body>
</html>
