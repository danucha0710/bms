<?php
require_once __DIR__ . '/includes/bootstrap.php';

bms_start_session();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !bms_verify_csrf()) {
    $memId  = (string)($_SESSION['mem_id'] ?? '');
    $status = isset($_SESSION['mem_status']) ? (string)$_SESSION['mem_status'] : '';
    if ($memId !== '' && in_array($status, ['0', '1', '2', '3'], true)) {
        bms_redirect(bms_home_url($status, true));
    }
    bms_redirect('login.php');
}

bms_destroy_session();
bms_redirect('login.php?logout=1');
