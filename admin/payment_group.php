<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['0', '1']);
bms_require_csrf('mustpay.php');

$redirect = 'mustpay.php';

if (!isset($_POST['group_pay'], $_POST['month_ym'], $_POST['pay_date'])) {
    bms_redirect($redirect . '?error=invalid');
}

$month_ym = trim((string)$_POST['month_ym']);
$pay_date = trim((string)$_POST['pay_date']);
if (!preg_match('/^\d{4}-\d{2}$/', $month_ym)) {
    bms_redirect($redirect . '?error=invalid');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pay_date)) {
    $pay_date = date('Y-m-d');
}

$rawIds = (isset($_POST['mem_ids']) && is_array($_POST['mem_ids'])) ? $_POST['mem_ids'] : [];
$memIds = [];
foreach ($rawIds as $id) {
    $clean = trim((string)$id);
    if ($clean !== '') {
        $memIds[$clean] = $clean;
    }
}
$memIds = array_values($memIds);

if (empty($memIds)) {
    bms_redirect($redirect . '?err=no_select');
}

$sys          = bms_get_system_config($condb);
$placeholders = implode(', ', array_fill(0, count($memIds), '?'));
$types        = 's' . str_repeat('s', count($memIds));
$params       = array_merge([$month_ym], $memIds);

mysqli_begin_transaction($condb);
try {
    $rowsToPay = bms_fetch_all(
        $condb,
        "SELECT b.bw_id, b.mem_id, b.bw_amount, r.br_type, m.mem_status
         FROM borrowing b
         INNER JOIN borrow_request r ON b.br_id = r.br_id
         INNER JOIN member m ON b.mem_id = m.mem_id
         WHERE b.bw_status = 0
           AND DATE_FORMAT(b.bw_date_pay, '%Y-%m') = ?
           AND b.mem_id IN ({$placeholders})
         FOR UPDATE",
        $types,
        $params
    );

    if (empty($rowsToPay)) {
        mysqli_rollback($condb);
        bms_redirect($redirect . '?error=already');
    }

    $affectedTotal   = 0;
    $membersForStock = [];

    foreach ($rowsToPay as $r) {
        $bwId = (int)$r['bw_id'];
        $upd  = bms_execute(
            $condb,
            'UPDATE borrowing SET bw_status = 1, bw_date_pay = ? WHERE bw_id = ? AND bw_status = 0',
            'si',
            [$pay_date, $bwId]
        );
        if ($upd !== 1) {
            continue;
        }

        $affectedTotal++;
        $mid       = (string)$r['mem_id'];
        $amount    = (int)$r['bw_amount'];
        $brType    = (int)$r['br_type'];
        $maxCredit = bms_get_max_credit($sys, $r['mem_status'], $brType);

        if ($amount > 0) {
            if ($brType === 1) {
                bms_execute(
                    $condb,
                    'UPDATE member SET mem_common_credit = LEAST(mem_common_credit + ?, ?) WHERE mem_id = ?',
                    'iis',
                    [$amount, $maxCredit, $mid]
                );
            } else {
                bms_execute(
                    $condb,
                    'UPDATE member SET mem_emergency_credit = LEAST(mem_emergency_credit + ?, ?) WHERE mem_id = ?',
                    'iis',
                    [$amount, $maxCredit, $mid]
                );
            }
        }

        $membersForStock[$mid] = true;
    }

    foreach (array_keys($membersForStock) as $mid) {
        bms_execute(
            $condb,
            'UPDATE member SET mem_amount_stock = mem_amount_stock + mem_stock_savings WHERE mem_id = ?',
            's',
            [$mid]
        );
    }

    bms_log(
        $condb,
        (string)$_SESSION['mem_id'],
        "รับชำระเงินแบบกลุ่ม เดือน {$month_ym} จำนวน {$affectedTotal} งวด (" . count($membersForStock) . ' ราย)'
    );

    mysqli_commit($condb);
    bms_redirect($redirect . '?save_ok=1&group=1&count=' . $affectedTotal . '&ym=' . rawurlencode($month_ym));
} catch (Throwable $e) {
    mysqli_rollback($condb);
    error_log('Group payment error: ' . $e->getMessage());
    bms_redirect($redirect . '?error=1');
}
