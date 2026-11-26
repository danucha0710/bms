<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['2', '3']);
bms_require_csrf('guarantor.php');

$mem_id = (string)$_SESSION['mem_id'];
$br_id  = (int)($_POST['br_id'] ?? 0);
$role   = (int)($_POST['role'] ?? 0);
$action = (int)($_POST['action'] ?? 0); // 1=อนุมัติ, 2=ไม่อนุมัติ

if ($br_id <= 0 || !in_array($role, [1, 2], true) || !in_array($action, [1, 2], true)) {
    bms_redirect('guarantor.php?err=1');
}

$col         = ($role === 1) ? 'guarantor_1_id' : 'guarantor_2_id';
$approve_col = ($role === 1) ? 'guarantor_1_approve' : 'guarantor_2_approve';
$date_col    = ($role === 1) ? 'guarantor_1_approve_date' : 'guarantor_2_approve_date';
$dateNow     = date('Y-m-d H:i:s');

$reqRow = bms_fetch_one(
    $condb,
    "SELECT br_id, mem_id FROM borrow_request WHERE br_id = ? AND {$col} = ? AND br_status = 0 AND {$approve_col} = 0 LIMIT 1",
    'is',
    [$br_id, $mem_id]
);
if ($reqRow === null) {
    bms_redirect('guarantor.php?err=1');
}

$affected = bms_execute(
    $condb,
    "UPDATE borrow_request SET {$approve_col} = ?, {$date_col} = ? WHERE br_id = ? AND {$col} = ? AND br_status = 0 AND {$approve_col} = 0",
    'isis',
    [$action, $dateNow, $br_id, $mem_id]
);

if ($affected === 1) {
    $decisionText = ($action === 1) ? 'อนุมัติรับรอง' : 'ปฏิเสธ';
    $borrowerId   = (string)$reqRow['mem_id'];
    $gName        = (string)($_SESSION['mem_name'] ?? $mem_id);

    $alertMsg = "ผู้ค้ำประกันคนที่ {$role} ({$gName}) ได้{$decisionText}คำขอกู้เลขที่ #{$br_id} ของคุณแล้ว";
    bms_execute(
        $condb,
        'INSERT INTO borrow_alert (mem_id, ba_message, ba_date, ba_read_status) VALUES (?, ?, ?, 0)',
        'sss',
        [$borrowerId, $alertMsg, $dateNow]
    );
    bms_log($condb, $mem_id, "{$decisionText}การค้ำประกันคำขอกู้ #{$br_id} (ผู้ค้ำคนที่ {$role})");

    bms_redirect('guarantor.php?done=1');
}

bms_redirect('guarantor.php?err=1');
