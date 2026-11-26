<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['0', '1']);

$br_id = (int)($_GET['br_id'] ?? 0);
$bw_id = (int)($_GET['bw_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['confirm_pay'])) {
    bms_require_csrf('mustpay.php');

    $postBwId = (int)($_POST['bw_id'] ?? $bw_id);
    if ($postBwId <= 0) {
        bms_redirect('mustpay.php?error=invalid');
    }

    $paidInput = trim((string)($_POST['bw_date_paid'] ?? ''));
    if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $paidInput, $m)) {
        $bwDatePayValue = $m[1];
    } else {
        $bwDatePayValue = date('Y-m-d');
    }

    $sys = bms_get_system_config($condb);

    mysqli_begin_transaction($condb);
    try {
        $payRow = bms_fetch_one(
            $condb,
            'SELECT b.bw_id, b.br_id, b.bw_amount, b.mem_id, b.bw_status, r.br_type,
                    m.mem_status, m.mem_common_credit, m.mem_emergency_credit
             FROM borrowing b
             INNER JOIN borrow_request r ON b.br_id = r.br_id
             INNER JOIN member m ON b.mem_id = m.mem_id
             WHERE b.bw_id = ?
             FOR UPDATE',
            'i',
            [$postBwId]
        );

        if ($payRow === null) {
            mysqli_rollback($condb);
            bms_redirect('mustpay.php?error=invalid');
        }
        if ((int)$payRow['bw_status'] !== 0) {
            mysqli_rollback($condb);
            bms_redirect('mustpay.php?error=already');
        }

        $affected = bms_execute(
            $condb,
            'UPDATE borrowing SET bw_status = 1, bw_date_pay = ? WHERE bw_id = ? AND bw_status = 0',
            'si',
            [$bwDatePayValue, $postBwId]
        );
        if ($affected !== 1) {
            throw new RuntimeException('Installment already paid or missing.');
        }

        $payAmount = (int)$payRow['bw_amount'];
        $memIdPay  = (string)$payRow['mem_id'];
        $brType    = (int)$payRow['br_type'];
        $maxCredit = bms_get_max_credit($sys, $payRow['mem_status'], $brType);

        if ($payAmount > 0 && $memIdPay !== '') {
            if ($brType === 1) {
                $newCredit = min($maxCredit, (int)$payRow['mem_common_credit'] + $payAmount);
                bms_execute($condb, 'UPDATE member SET mem_common_credit = ? WHERE mem_id = ?', 'is', [$newCredit, $memIdPay]);
            } else {
                $newCredit = min($maxCredit, (int)$payRow['mem_emergency_credit'] + $payAmount);
                bms_execute($condb, 'UPDATE member SET mem_emergency_credit = ? WHERE mem_id = ?', 'is', [$newCredit, $memIdPay]);
            }

            bms_execute(
                $condb,
                'UPDATE member SET mem_amount_stock = mem_amount_stock + mem_stock_savings WHERE mem_id = ?',
                's',
                [$memIdPay]
            );
        }

        bms_log($condb, (string)$_SESSION['mem_id'], "รับชำระค่างวด #{$postBwId} (สัญญา #{$payRow['br_id']}) สมาชิก {$memIdPay} จำนวน " . number_format($payAmount) . " บาท");
        mysqli_commit($condb);
        bms_redirect('mustpay.php?save_ok=1');
    } catch (Throwable $e) {
        mysqli_rollback($condb);
        error_log('Single payment error: ' . $e->getMessage());
        bms_redirect('mustpay.php?error=1');
    }
}

$menu = 'mustpay';
include(__DIR__ . '/../includes/header.php');

if ($br_id <= 0 || $bw_id <= 0) {
    bms_redirect('mustpay.php?error=invalid');
}

$row = bms_fetch_one(
    $condb,
    'SELECT b.*, m.mem_name, r.br_type
     FROM borrowing b
     INNER JOIN member m ON b.mem_id = m.mem_id
     INNER JOIN borrow_request r ON b.br_id = r.br_id
     WHERE b.bw_id = ? AND b.br_id = ?
     LIMIT 1',
    'ii',
    [$bw_id, $br_id]
);

if ($row === null) {
    bms_redirect('mustpay.php?error=invalid');
}
if ((int)$row['bw_status'] !== 0) {
    bms_redirect('mustpay.php?error=already');
}

$default_datetime = date('Y-m-d\TH:i');
?>

<section class="content mt-2">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-success text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="card-title m-0"><i class="fas fa-money-bill-wave"></i> แจ้งชำระเงิน</h5>
                        <a href="mustpay.php" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> ย้อนกลับ</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="35%">ชื่อ-นามสกุล</th>
                                    <td><?php echo e($row['mem_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>ประเภทเงินกู้</th>
                                    <td><?php echo e(bms_loan_type_name($row['br_type'])); ?></td>
                                </tr>
                                <tr>
                                    <th>งวดที่</th>
                                    <td><?php echo e($row['bw_round']); ?></td>
                                </tr>
                                <tr>
                                    <th>ยอดชำระ (บาท)</th>
                                    <td class="fw-bold text-danger"><?php echo number_format((float)$row['bw_amount']); ?></td>
                                </tr>
                                <tr>
                                    <th>กำหนดชำระ</th>
                                    <td><?php echo e(date('d/m/Y', strtotime((string)$row['bw_date_pay']))); ?></td>
                                </tr>
                            </table>
                        </div>

                        <form method="post" action="payment.php?br_id=<?php echo $br_id; ?>&bw_id=<?php echo $bw_id; ?>">
                            <?php echo bms_csrf_field(); ?>
                            <input type="hidden" name="confirm_pay" value="1">
                            <input type="hidden" name="bw_id" value="<?php echo $bw_id; ?>">
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label fw-bold">วันเวลาที่ชำระเงิน</label>
                                <div class="col-sm-8 col-md-6">
                                    <input type="datetime-local" class="form-control" name="bw_date_paid" value="<?php echo e($default_datetime); ?>" required>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check"></i> ยืนยันชำระเงิน
                                </button>
                                <a href="mustpay.php" class="btn btn-secondary">ยกเลิก</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
