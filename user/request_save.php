<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['2', '3']);
bms_require_csrf('borrow.php');

$mem_id         = (string)$_SESSION['mem_id'];
$br_type        = (int)($_POST['br_type'] ?? 0);
$guarantee_type = (int)($_POST['guarantee_type'] ?? 0);
$br_details     = trim((string)($_POST['br_details'] ?? ''));
$br_is_reset    = (int)($_POST['br_is_reset'] ?? 0);
$br_reset_br_id = (int)($_POST['br_reset_br_id'] ?? 0);

if ($br_type === 1) {
    $br_amount     = (float)($_POST['br_amount_common'] ?? 0);
    $br_months_pay = (int)($_POST['br_months_pay_common'] ?? 0);
} else {
    $br_amount     = (float)($_POST['br_amount_emergency'] ?? 0);
    $br_months_pay = (int)($_POST['br_months_pay_emergency'] ?? 0);
}

if (!in_array($br_type, [1, 2], true) || !in_array($guarantee_type, [1, 2], true) || $br_details === '' || $br_amount <= 0 || $br_months_pay <= 0) {
    bms_redirect('borrow.php?err=1');
}

$member = bms_fetch_one(
    $condb,
    'SELECT mem_id, mem_status, mem_amount_stock FROM member WHERE mem_id = ? LIMIT 1',
    's',
    [$mem_id]
);
if ($member === null) {
    bms_destroy_session();
    bms_redirect('../login.php');
}

$sys              = bms_get_system_config($condb);
$br_interest_rate = (float)$sys['st_interest'];
$maxCredit        = bms_get_max_credit($sys, $member['mem_status'], $br_type);
$maxMonths        = ($br_type === 1) ? max(1, (int)$sys['st_max_months_common']) : max(1, (int)$sys['st_max_months_emergency']);

if ($br_amount > $maxCredit) {
    bms_redirect('borrow.php?err=over_limit');
}
if ($br_months_pay > $maxMonths) {
    bms_redirect('borrow.php?err=over_months');
}

// Prevent submitting duplicate pending request of the same loan type
$pendingSameType = bms_fetch_one(
    $condb,
    'SELECT br_id FROM borrow_request WHERE mem_id = ? AND br_type = ? AND br_status = 0 LIMIT 1',
    'si',
    [$mem_id, $br_type]
);
if ($pendingSameType !== null) {
    bms_redirect('borrow.php?err=pending_exists');
}

if ($br_is_reset === 0) {
    $activeRow = bms_fetch_one(
        $condb,
        'SELECT r.br_id
         FROM borrow_request r
         INNER JOIN borrowing b ON r.br_id = b.br_id
         WHERE r.mem_id = ? AND r.br_type = ? AND r.br_status = 1 AND b.bw_status = 0
         LIMIT 1',
        'si',
        [$mem_id, $br_type]
    );
    if ($activeRow !== null) {
        bms_redirect('borrow.php?err=active_loan');
    }
} else {
    if ($br_reset_br_id <= 0) {
        bms_redirect('borrow.php?err=invalid_reset');
    }
    $oldRow = bms_fetch_one(
        $condb,
        'SELECT r.br_id, r.br_amount, r.br_months_pay,
                (SELECT COUNT(*) FROM borrowing b2 WHERE b2.br_id = r.br_id AND b2.bw_status = 0) AS ucnt
         FROM borrow_request r
         WHERE r.br_id = ? AND r.mem_id = ? AND r.br_type = ? AND r.br_status = 1
         LIMIT 1',
        'isi',
        [$br_reset_br_id, $mem_id, $br_type]
    );
    $ucnt = $oldRow ? (int)$oldRow['ucnt'] : 0;
    if ($oldRow === null || $ucnt < 1) {
        bms_redirect('borrow.php?err=invalid_reset');
    }
    $mpa                = max(1, (int)$oldRow['br_months_pay']);
    $remainingPrincipal = (int)round(((float)$oldRow['br_amount'] / (float)$mpa) * (float)$ucnt);
    if ($br_amount <= $remainingPrincipal) {
        bms_redirect('borrow.php?err=low_reset_amount');
    }
}

$guarantor_1_id = null;
$guarantor_2_id = null;
$g_active       = (int)$sys['st_guarantor_active'];
$g_app_val      = ($g_active === 0) ? 1 : 0;

if ($guarantee_type === 1) {
    $guarantor_1_id = trim((string)($_POST['guarantor_1_id'] ?? ''));
    $guarantor_2_id = trim((string)($_POST['guarantor_2_id'] ?? ''));
    if (
        $guarantor_1_id === '' || $guarantor_2_id === ''
        || $guarantor_1_id === $guarantor_2_id
        || $guarantor_1_id === $mem_id || $guarantor_2_id === $mem_id
    ) {
        bms_redirect('borrow.php?err=bad_guarantor');
    }
    $g1Exists = bms_fetch_one($condb, 'SELECT mem_id FROM member WHERE mem_id = ? AND mem_status IN (2, 3) LIMIT 1', 's', [$guarantor_1_id]);
    $g2Exists = bms_fetch_one($condb, 'SELECT mem_id FROM member WHERE mem_id = ? AND mem_status IN (2, 3) LIMIT 1', 's', [$guarantor_2_id]);
    if ($g1Exists === null || $g2Exists === null) {
        bms_redirect('borrow.php?err=bad_guarantor');
    }
} else {
    $memStock = (int)$member['mem_amount_stock'];
    if ($memStock <= 0 || $br_amount > $memStock) {
        bms_redirect('borrow.php?err=low_stock');
    }
}

$dateNow        = date('Y-m-d H:i:s');
$hasResetCols   = bms_column_exists($condb, 'borrow_request', 'br_is_reset') && bms_column_exists($condb, 'borrow_request', 'br_reset_br_id');
$approveDateVal = bms_column_is_nullable($condb, 'borrow_request', 'br_date_approve') ? null : $dateNow;

$cols     = [];
$types    = '';
$params   = [];
$addField = function (string $col, string $type, $val) use (&$cols, &$types, &$params): void {
    $cols[]   = $col;
    $types   .= $type;
    $params[] = $val;
};

$addField('mem_id', 's', $mem_id);
$addField('br_type', 'i', $br_type);
$addField('br_amount', 'i', (int)round($br_amount));
$addField('br_months_pay', 'i', $br_months_pay);
$addField('guarantee_type', 'i', $guarantee_type);
if ($guarantee_type === 1) {
    $addField('guarantor_1_id', 's', $guarantor_1_id);
    $addField('guarantor_2_id', 's', $guarantor_2_id);
    $addField('guarantor_1_approve', 'i', $g_app_val);
    $addField('guarantor_2_approve', 'i', $g_app_val);
}
$addField('br_details', 's', $br_details);
$addField('br_respond', 's', '');
$addField('br_status', 'i', 0);
$addField('br_approve_by', 's', '');
$addField('br_interest_rate', 'd', $br_interest_rate);
$addField('br_date_request', 's', $dateNow);
$addField('br_date_approve', 's', $approveDateVal);

if ($hasResetCols && $br_is_reset === 1 && $br_reset_br_id > 0) {
    $addField('br_is_reset', 'i', 0);
    $addField('br_reset_br_id', 'i', $br_reset_br_id);
}

$placeholders = implode(', ', array_fill(0, count($cols), '?'));
$sqlInsert    = 'INSERT INTO borrow_request (' . implode(', ', $cols) . ') VALUES (' . $placeholders . ')';

mysqli_begin_transaction($condb);
try {
    $stmt    = bms_query($condb, $sqlInsert, $types, $params);
    $brIdNew = (int)$condb->insert_id;
    $stmt->close();

    if ($guarantee_type === 1 && $g_active === 1 && $brIdNew > 0) {
        $alertMsg = "คุณถูกระบุเป็นผู้ค้ำประกันคำขอกู้เลขที่ {$brIdNew} กรุณาเข้าสู่ระบบเพื่อยืนยันการค้ำประกัน";
        bms_execute($condb, 'INSERT INTO borrow_alert (mem_id, ba_message, ba_date, ba_read_status) VALUES (?, ?, ?, 0)', 'sss', [$guarantor_1_id, $alertMsg, $dateNow]);
        bms_execute($condb, 'INSERT INTO borrow_alert (mem_id, ba_message, ba_date, ba_read_status) VALUES (?, ?, ?, 0)', 'sss', [$guarantor_2_id, $alertMsg, $dateNow]);
    }

    bms_log($condb, $mem_id, 'ยื่นคำขอกู้เลขที่ #' . $brIdNew . ' จำนวน ' . number_format($br_amount) . ' บาท');
    mysqli_commit($condb);
} catch (Throwable $e) {
    mysqli_rollback($condb);
    error_log('User borrow request save error: ' . $e->getMessage());
    bms_redirect('borrow.php?err=1');
}

bms_redirect('index.php?save_ok=1');
