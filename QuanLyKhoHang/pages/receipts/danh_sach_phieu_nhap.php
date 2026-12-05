<?php

require_once __DIR__ . '/../../config/constants.php';

requirePageAccess('receipts_raw');

header('Location: ' . BASE_URL . '/pages/receipts/?type=raw');

exit;
