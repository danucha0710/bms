<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['0', '1']);

$sys       = bms_get_system_config($condb);
$orgName   = !empty($sys['st_org_name']) ? (string)$sys['st_org_name'] : 'BPCC Borrow Money System';
$logoFile  = basename((string)($sys['st_logo'] ?? ''));
$logoSrc   = ($logoFile !== '' && is_file(__DIR__ . '/../assets/images/' . $logoFile))
    ? '../assets/images/' . $logoFile
    : '../assets/img/bpcc_logo.png';
$president = trim((string)($sys['st_president_name'] ?? ''));
$finance   = trim((string)($sys['st_finance_name'] ?? ''));

$mem_id = trim((string)($_GET['mem_id'] ?? ''));
$ym     = trim((string)($_GET['ym'] ?? ''));

if ($mem_id !== '' && preg_match('/^\d{4}-\d{2}$/', $ym)) {
    $member = bms_fetch_one(
        $condb,
        'SELECT mem_id, mem_name, mem_address, mem_phone, mem_stock_savings FROM member WHERE mem_id = ? LIMIT 1',
        's',
        [$mem_id]
    );
    if ($member === null) {
        echo '<p>ไม่พบข้อมูลสมาชิก</p>';
        exit();
    }

    $items = bms_fetch_all(
        $condb,
        "SELECT b.bw_amount, b.bw_round, b.bw_date_pay,
                r.br_id, r.br_type, r.br_months_pay, r.br_interest_rate
         FROM borrowing b
         INNER JOIN borrow_request r ON b.br_id = r.br_id
         WHERE b.bw_status = 1 AND b.mem_id = ? AND DATE_FORMAT(b.bw_date_pay, '%Y-%m') = ?
         ORDER BY b.bw_date_pay ASC, b.bw_id ASC",
        'ss',
        [$mem_id, $ym]
    );
    if (empty($items)) {
        echo '<p>ไม่พบงวดที่ชำระในเดือนนี้</p>';
        exit();
    }

    $sum_common     = 0.0;
    $sum_emergency  = 0.0;
    $first_pay_date = null;
    foreach ($items as $r) {
        if ((int)$r['br_type'] === 1) {
            $sum_common += (float)$r['bw_amount'];
        } else {
            $sum_emergency += (float)$r['bw_amount'];
        }
        if ($first_pay_date === null) {
            $first_pay_date = (string)$r['bw_date_pay'];
        }
    }

    $stock_saving        = (float)$member['mem_stock_savings'];
    $total_all           = $sum_common + $sum_emergency + $stock_saving;
    $receipt_no          = 'M' . date('Ym', strtotime($ym . '-01')) . '-' . substr($mem_id, -4);
    $pay_date_th         = $first_pay_date ? date('d/m/Y', strtotime($first_pay_date)) : date('d/m/Y');
    $month_label         = date('m/Y', strtotime($ym . '-01'));
    $first_round         = (string)($items[0]['bw_round'] ?? '');
    $month_label_display = $month_label . ($first_round !== '' ? ' (' . $first_round . ')' : '');
} else {
    $bw_id = (int)($_GET['bw_id'] ?? 0);
    if ($bw_id <= 0) {
        echo '<p>ไม่พบรายการ</p>';
        exit();
    }

    $row = bms_fetch_one(
        $condb,
        'SELECT b.bw_id, b.mem_id, b.br_id, b.bw_amount, b.bw_round, b.bw_date_pay,
                m.mem_name, m.mem_address, m.mem_phone,
                r.br_type, r.br_amount AS loan_amount, r.br_months_pay, r.br_interest_rate
         FROM borrowing b
         INNER JOIN member m ON b.mem_id = m.mem_id
         INNER JOIN borrow_request r ON b.br_id = r.br_id
         WHERE b.bw_id = ? AND b.bw_status = 1
         LIMIT 1',
        'i',
        [$bw_id]
    );
    if ($row === null) {
        echo '<p>ไม่พบข้อมูลใบเสร็จ</p>';
        exit();
    }

    $typeLabel_single = bms_loan_type_name($row['br_type']);
    $receipt_no       = 'R' . str_pad((string)$row['bw_id'], 6, '0', STR_PAD_LEFT);
    $pay_date_th      = date('d/m/Y', strtotime((string)$row['bw_date_pay']));
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ใบเสร็จรับเงิน - <?php echo e($receipt_no); ?></title>
    <link rel="stylesheet" href="../assets/plugins/bootstrap-5/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
    <style>
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .receipt-box { box-shadow: none; border: 1px solid #333; }
        }
        .receipt-box { max-width: 640px; margin: 0 auto; border: 2px solid #333; padding: 24px; }
        .receipt-header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 12px; margin-bottom: 18px; }
        .receipt-title { font-size: 1.4rem; font-weight: bold; }
        .receipt-row { display: flex; margin-bottom: 8px; gap: 8px; }
        .receipt-label { width: 180px; flex-shrink: 0; font-weight: 500; }
        .receipt-value { flex-grow: 1; word-break: break-word; }
        .amount-big { font-size: 1.35rem; font-weight: bold; color: #c00; }
        .sign-line { border-bottom: 1px solid #333; width: 210px; max-width: 100%; display: inline-block; margin-top: 36px; text-align: center; }
        @media screen and (max-width: 575.98px) {
            body { padding-left: 10px; padding-right: 10px; }
            .receipt-box { padding: 16px; }
            .receipt-row { flex-direction: column; gap: 2px; margin-bottom: 10px; }
            .receipt-label { width: 100%; font-size: 0.875rem; color: #555; }
            .sign-line { width: 100%; max-width: 210px; margin-top: 28px; }
        }
    </style>
</head>
<body class="bg-light py-4">
    <div class="container no-print mb-3 d-flex flex-wrap gap-2">
        <a href="receipt.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> กลับ</a>
        <button type="button" class="btn btn-success" onclick="window.print();"><i class="fas fa-print"></i> พิมพ์ใบเสร็จ</button>
    </div>

    <div class="receipt-box bg-white">
        <div class="receipt-header">
            <img src="<?php echo e($logoSrc); ?>" alt="Logo" style="max-height: 64px;" class="mb-2">
            <div class="fw-bold"><?php echo e($orgName); ?></div>
            <div class="receipt-title mt-1">ใบเสร็จรับเงิน</div>
        </div>

        <div class="receipt-row">
            <span class="receipt-label">เลขที่ใบเสร็จ</span>
            <span class="receipt-value"><?php echo e($receipt_no); ?></span>
        </div>
        <div class="receipt-row">
            <span class="receipt-label">วันที่ออกใบเสร็จ</span>
            <span class="receipt-value"><?php echo e($pay_date_th); ?></span>
        </div>

        <?php if (isset($items)): ?>
        <div class="receipt-row">
            <span class="receipt-label">ประจำเดือน</span>
            <span class="receipt-value"><?php echo e($month_label_display); ?></span>
        </div>
        <div class="receipt-row">
            <span class="receipt-label">ได้รับเงินจาก</span>
            <span class="receipt-value"><?php echo e($member['mem_name']); ?></span>
        </div>
        <div class="receipt-row">
            <span class="receipt-label">ที่อยู่</span>
            <span class="receipt-value"><?php echo e($member['mem_address']); ?></span>
        </div>
        <div class="receipt-row">
            <span class="receipt-label">เบอร์โทร</span>
            <span class="receipt-value"><?php echo e($member['mem_phone']); ?></span>
        </div>

        <hr class="my-3">
        <h6 class="mb-2">รายละเอียดรายการที่ชำระประจำเดือน</h6>
        <table class="table table-sm table-bordered mb-3">
            <thead>
                <tr>
                    <th>รายการ</th>
                    <th class="text-end">จำนวนเงิน (บาท)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>ชำระเงินกู้สามัญรวมทั้งเดือน</td>
                    <td class="text-end"><?php echo number_format($sum_common); ?></td>
                </tr>
                <tr>
                    <td>ชำระเงินกู้ฉุกเฉินรวมทั้งเดือน</td>
                    <td class="text-end"><?php echo number_format($sum_emergency); ?></td>
                </tr>
                <tr>
                    <td>เงินออมหุ้นประจำเดือน</td>
                    <td class="text-end"><?php echo number_format($stock_saving); ?></td>
                </tr>
                <tr>
                    <th class="text-end">รวมทั้งสิ้น</th>
                    <th class="text-end amount-big"><?php echo number_format($total_all); ?></th>
                </tr>
            </tbody>
        </table>
        <?php else: ?>
        <div class="receipt-row">
            <span class="receipt-label">ได้รับเงินจาก</span>
            <span class="receipt-value"><?php echo e($row['mem_name']); ?></span>
        </div>
        <div class="receipt-row">
            <span class="receipt-label">ที่อยู่</span>
            <span class="receipt-value"><?php echo e($row['mem_address']); ?></span>
        </div>
        <div class="receipt-row">
            <span class="receipt-label">เบอร์โทร</span>
            <span class="receipt-value"><?php echo e($row['mem_phone']); ?></span>
        </div>
        <div class="receipt-row">
            <span class="receipt-label">คำขอกู้เลขที่</span>
            <span class="receipt-value"><?php echo (int)$row['br_id']; ?> (<?php echo e($typeLabel_single); ?>)</span>
        </div>
        <div class="receipt-row">
            <span class="receipt-label">ชำระงวดที่</span>
            <span class="receipt-value"><?php echo e($row['bw_round']); ?> จาก <?php echo (int)$row['br_months_pay']; ?> งวด</span>
        </div>
        <div class="receipt-row">
            <span class="receipt-label">จำนวนเงิน (บาท)</span>
            <span class="receipt-value amount-big"><?php echo number_format((float)$row['bw_amount']); ?></span>
        </div>
        <?php endif; ?>

        <div class="row mt-4 mt-sm-5 pt-3 text-center gy-3">
            <div class="col-12 col-sm-6">
                <?php if ($president !== ''): ?>
                <div class="sign-line"></div>
                <div class="small mt-1">(<?php echo e($president); ?>)</div>
                <div class="small text-muted">ประธาน</div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-sm-6">
                <div class="sign-line"></div>
                <?php if ($finance !== ''): ?>
                <div class="small mt-1">(<?php echo e($finance); ?>)</div>
                <?php endif; ?>
                <div class="small text-muted">ลงชื่อเจ้าหน้าที่การเงิน / ผู้รับเงิน</div>
            </div>
        </div>
    </div>

    <script>
        if (window.location.search.indexOf('print=1') !== -1) {
            window.onload = function() { window.print(); };
        }
    </script>
</body>
</html>
