<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['0', '1']);
bms_require_csrf('borrow_request.php');

$borrow = (string)($_POST['borrow'] ?? '');
$actor  = (string)$_SESSION['mem_id'];

if ($borrow === 'add') {
    $mem_id         = trim((string)($_POST['mem_id'] ?? ''));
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

    $sys = bms_get_system_config($condb);
    $br_interest_rate = isset($_POST['br_interest_rate']) && $_POST['br_interest_rate'] !== ''
        ? (float)$_POST['br_interest_rate']
        : (float)$sys['st_interest'];

    if (
        $mem_id === ''
        || !in_array($br_type, [1, 2], true)
        || !in_array($guarantee_type, [1, 2], true)
        || $br_details === ''
        || $br_amount <= 0
        || $br_months_pay <= 0
        || $br_interest_rate < 0
        || $br_interest_rate > 100
    ) {
        bms_redirect('borrow_request.php?error=invalid');
    }

    $borrower = bms_fetch_one(
        $condb,
        'SELECT mem_id, mem_name, mem_status, mem_amount_stock FROM member WHERE mem_id = ? AND mem_status IN (2, 3) LIMIT 1',
        's',
        [$mem_id]
    );
    if ($borrower === null) {
        bms_redirect('borrow_request.php?error=invalid');
    }

    $maxCredit = bms_get_max_credit($sys, $borrower['mem_status'], $br_type);
    $maxMonths = ($br_type === 1) ? max(1, (int)$sys['st_max_months_common']) : max(1, (int)$sys['st_max_months_emergency']);
    if ($br_amount > $maxCredit || $br_months_pay > $maxMonths) {
        bms_redirect('borrow_request.php?error=invalid');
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
            bms_redirect('borrow_request.php?error=active_loan');
        }
    } else {
        if ($br_reset_br_id <= 0) {
            bms_redirect('borrow_request.php?error=invalid_reset');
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
            bms_redirect('borrow_request.php?error=invalid_reset');
        }
        $mpa               = max(1, (int)$oldRow['br_months_pay']);
        $remainingPrincipal = (int)round(((float)$oldRow['br_amount'] / (float)$mpa) * (float)$ucnt);
        if ($br_amount <= $remainingPrincipal) {
            bms_redirect('borrow_request.php?error=invalid');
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
            bms_redirect('borrow_request.php?error=invalid');
        }
        $g1Exists = bms_fetch_one($condb, 'SELECT mem_id FROM member WHERE mem_id = ? AND mem_status IN (2, 3) LIMIT 1', 's', [$guarantor_1_id]);
        $g2Exists = bms_fetch_one($condb, 'SELECT mem_id FROM member WHERE mem_id = ? AND mem_status IN (2, 3) LIMIT 1', 's', [$guarantor_2_id]);
        if ($g1Exists === null || $g2Exists === null) {
            bms_redirect('borrow_request.php?error=invalid');
        }
    } else {
        $memStock = (int)$borrower['mem_amount_stock'];
        if ($memStock <= 0 || $br_amount > $memStock) {
            bms_redirect('borrow_request.php?error=low_stock');
        }
    }

    $dateNow        = date('Y-m-d H:i:s');
    $hasResetCols   = bms_column_exists($condb, 'borrow_request', 'br_is_reset') && bms_column_exists($condb, 'borrow_request', 'br_reset_br_id');
    $approveDateVal = bms_column_is_nullable($condb, 'borrow_request', 'br_date_approve') ? null : $dateNow;

    $cols   = [];
    $types  = '';
    $params = [];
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
        $stmt = bms_query($condb, $sqlInsert, $types, $params);
        $brIdNew = (int)$condb->insert_id;
        $stmt->close();

        if ($guarantee_type === 1 && $g_active === 1 && $brIdNew > 0) {
            $alertMsg = "คุณถูกระบุเป็นผู้ค้ำประกันคำขอกู้เลขที่ {$brIdNew} กรุณาเข้าสู่ระบบเพื่อยืนยันการค้ำประกัน";
            bms_execute($condb, 'INSERT INTO borrow_alert (mem_id, ba_message, ba_date, ba_read_status) VALUES (?, ?, ?, 0)', 'sss', [$guarantor_1_id, $alertMsg, $dateNow]);
            bms_execute($condb, 'INSERT INTO borrow_alert (mem_id, ba_message, ba_date, ba_read_status) VALUES (?, ?, ?, 0)', 'sss', [$guarantor_2_id, $alertMsg, $dateNow]);
        }

        bms_log($condb, $actor, 'สร้างคำขอกู้เลขที่ #' . $brIdNew . ' ให้สมาชิก ' . $mem_id . ' จำนวน ' . number_format($br_amount) . ' บาท');
        mysqli_commit($condb);
    } catch (Throwable $e) {
        mysqli_rollback($condb);
        error_log('Admin add borrow request error: ' . $e->getMessage());
        bms_redirect('borrow_request.php?error=1');
    }

    bms_redirect('borrow_request.php?save_ok=1');
}

if ($borrow === 'approve') {
    if (!bms_is_admin()) {
        bms_redirect('borrow_request.php?error=forbidden');
    }

    $br_id     = (int)($_POST['br_id'] ?? 0);
    $br_status = (int)($_POST['br_status'] ?? 0);

    if ($br_id <= 0 || !in_array($br_status, [1, 2], true)) {
        bms_redirect('borrow_request.php?error=invalid');
    }

    $sys     = bms_get_system_config($condb, true);
    $dateNow = date('Y-m-d H:i:s');

    mysqli_begin_transaction($condb);
    try {
        $row = bms_fetch_one(
            $condb,
            'SELECT br.*, m.mem_status, m.mem_amount_stock, m.mem_common_credit, m.mem_emergency_credit
             FROM borrow_request br
             INNER JOIN member m ON br.mem_id = m.mem_id
             WHERE br.br_id = ?
             FOR UPDATE',
            'i',
            [$br_id]
        );

        if ($row === null) {
            mysqli_rollback($condb);
            bms_redirect('borrow_request.php?error=invalid');
        }
        if ((int)$row['br_status'] !== 0) {
            mysqli_rollback($condb);
            bms_redirect('borrow_request.php?error=already');
        }

        $borrowerId = (string)$row['mem_id'];
        $memStatus  = (int)$row['mem_status'];
        $brType     = (int)$row['br_type'];
        $gType      = (int)$row['guarantee_type'];

        if ($br_status === 1) {
            $approvedAmount = (float)($_POST['br_amount'] ?? $row['br_amount']);
            $approvedMonths = (int)($_POST['br_months_pay'] ?? $row['br_months_pay']);
            $approvedRate   = isset($_POST['br_interest_rate']) && $_POST['br_interest_rate'] !== ''
                ? (float)$_POST['br_interest_rate']
                : (float)$row['br_interest_rate'];

            $maxCredit = bms_get_max_credit($sys, $memStatus, $brType);
            $maxMonths = ($brType === 1) ? max(1, (int)$sys['st_max_months_common']) : max(1, (int)$sys['st_max_months_emergency']);

            if (
                $approvedAmount <= 0
                || $approvedAmount > $maxCredit
                || $approvedMonths < 1
                || $approvedMonths > $maxMonths
                || $approvedRate < 0
                || $approvedRate > 100
            ) {
                mysqli_rollback($condb);
                bms_redirect('approve.php?br_id=' . $br_id . '&error=invalid');
            }

            if ($gType === 1) {
                $gActive   = (int)$sys['st_guarantor_active'];
                $g1Approve = (int)($row['guarantor_1_approve'] ?? 0);
                $g2Approve = (int)($row['guarantor_2_approve'] ?? 0);
                if ($gActive !== 0 && !($g1Approve === 1 && $g2Approve === 1)) {
                    mysqli_rollback($condb);
                    bms_redirect('approve.php?br_id=' . $br_id . '&error=guarantor_wait');
                }
            } elseif ($gType === 2) {
                $memStock = (int)$row['mem_amount_stock'];
                if ($memStock <= 0 || $memStock < $approvedAmount) {
                    mysqli_rollback($condb);
                    bms_redirect('approve.php?br_id=' . $br_id . '&error=low_stock');
                }
            } else {
                mysqli_rollback($condb);
                bms_redirect('approve.php?br_id=' . $br_id . '&error=invalid');
            }

            $updated = bms_execute(
                $condb,
                'UPDATE borrow_request
                 SET br_amount = ?, br_months_pay = ?, br_status = 1, br_approve_by = ?, br_interest_rate = ?, br_date_approve = ?
                 WHERE br_id = ? AND br_status = 0',
                'iisdsi',
                [(int)round($approvedAmount), $approvedMonths, $actor, $approvedRate, $dateNow, $br_id]
            );
            if ($updated !== 1) {
                throw new RuntimeException('Failed to update borrow_request status.');
            }

            if ($memStatus === 2 || $memStatus === 3) {
                $schedule = bms_calculate_installments(
                    $approvedAmount,
                    $approvedMonths,
                    $approvedRate,
                    $brType,
                    $memStatus,
                    $sys,
                    $dateNow
                );
                foreach ($schedule as $inst) {
                    bms_execute(
                        $condb,
                        'INSERT INTO borrowing (br_id, mem_id, bw_amount, bw_round, bw_date_pay, bw_status) VALUES (?, ?, ?, ?, ?, 0)',
                        'isiss',
                        [$br_id, $borrowerId, $inst['amount'], $inst['round'], $inst['date_pay']]
                    );
                }
            }

            $cancelledPrincipal = 0;
            $predecessorBr      = isset($row['br_reset_br_id']) ? (int)$row['br_reset_br_id'] : 0;
            $hasResetCols       = bms_column_exists($condb, 'borrow_request', 'br_is_reset') && bms_column_exists($condb, 'borrow_request', 'br_reset_br_id');

            if ($predecessorBr > 0) {
                $predRow = bms_fetch_one(
                    $condb,
                    'SELECT br_id, br_amount, br_months_pay FROM borrow_request WHERE br_id = ? AND mem_id = ? AND br_status = 1 LIMIT 1 FOR UPDATE',
                    'is',
                    [$predecessorBr, $borrowerId]
                );
                $unpaidRows = bms_fetch_all(
                    $condb,
                    'SELECT bw_id FROM borrowing WHERE br_id = ? AND bw_status = 0 FOR UPDATE',
                    'i',
                    [$predecessorBr]
                );
                $unpaidCnt = count($unpaidRows);
                if ($predRow !== null && $unpaidCnt > 0) {
                    $mpa = max(1, (int)$predRow['br_months_pay']);
                    $cancelledPrincipal = (int)round(((float)$predRow['br_amount'] / (float)$mpa) * (float)$unpaidCnt);
                }
                bms_execute($condb, 'UPDATE borrowing SET bw_status = 2 WHERE br_id = ? AND bw_status = 0', 'i', [$predecessorBr]);
                if ($hasResetCols) {
                    bms_execute(
                        $condb,
                        'UPDATE borrow_request SET br_is_reset = 1, br_reset_br_id = ? WHERE br_id = ? AND mem_id = ? LIMIT 1',
                        'iis',
                        [$br_id, $predecessorBr, $borrowerId]
                    );
                }
            }

            if ($memStatus === 2 || $memStatus === 3) {
                $creditCol     = ($brType === 1) ? 'mem_common_credit' : 'mem_emergency_credit';
                $currentCredit = (int)$row[$creditCol];
                $newCredit     = min($maxCredit, max(0, $currentCredit + $cancelledPrincipal - (int)round($approvedAmount)));
                bms_execute(
                    $condb,
                    "UPDATE member SET {$creditCol} = ? WHERE mem_id = ?",
                    'is',
                    [$newCredit, $borrowerId]
                );
            }

            $alertMsg = "คำขอกู้เลขที่ #{$br_id} จำนวน " . number_format($approvedAmount) . " บาท ได้รับการอนุมัติแล้ว";
            bms_execute($condb, 'INSERT INTO borrow_alert (mem_id, ba_message, ba_date, ba_read_status) VALUES (?, ?, ?, 0)', 'sss', [$borrowerId, $alertMsg, $dateNow]);
            bms_log($condb, $actor, "อนุมัติคำขอกู้ #{$br_id} สมาชิก {$borrowerId} วงเงิน " . number_format($approvedAmount) . " บาท ({$approvedMonths} งวด)");

            mysqli_commit($condb);
            bms_redirect('borrow_request.php?approved=1');
        }

        // Reject (br_status === 2)
        $br_respond = trim((string)($_POST['br_respond'] ?? ''));
        if ($br_respond === '') {
            mysqli_rollback($condb);
            bms_redirect('approve.php?br_id=' . $br_id . '&error=invalid');
        }

        $updated = bms_execute(
            $condb,
            'UPDATE borrow_request
             SET br_status = 2, br_approve_by = ?, br_respond = ?, br_date_approve = ?
             WHERE br_id = ? AND br_status = 0',
            'sssi',
            [$actor, $br_respond, $dateNow, $br_id]
        );
        if ($updated !== 1) {
            throw new RuntimeException('Failed to reject borrow_request.');
        }

        if (bms_column_exists($condb, 'borrow_request', 'br_is_reset') && bms_column_exists($condb, 'borrow_request', 'br_reset_br_id')) {
            bms_execute($condb, 'UPDATE borrow_request SET br_is_reset = 0, br_reset_br_id = NULL WHERE br_reset_br_id = ?', 'i', [$br_id]);
        }

        $alertMsg = "คำขอกู้เลขที่ #{$br_id} ไม่ได้รับการอนุมัติ เหตุผล: {$br_respond}";
        bms_execute($condb, 'INSERT INTO borrow_alert (mem_id, ba_message, ba_date, ba_read_status) VALUES (?, ?, ?, 0)', 'sss', [$borrowerId, $alertMsg, $dateNow]);
        bms_log($condb, $actor, "ไม่อนุมัติคำขอกู้ #{$br_id} สมาชิก {$borrowerId} เหตุผล: {$br_respond}");

        mysqli_commit($condb);
        bms_redirect('borrow_request.php?rejected=1');
    } catch (Throwable $e) {
        mysqli_rollback($condb);
        error_log('Approve/Reject borrow error: ' . $e->getMessage());
        bms_redirect('approve.php?br_id=' . $br_id . '&error=1');
    }
}

bms_redirect('borrow_request.php');
