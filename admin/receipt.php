<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['0', '1']);

$menu = 'receipt';
include(__DIR__ . '/../includes/header.php');

$month_ym      = trim((string)($_GET['month_ym'] ?? ''));
$mem_id_filter = trim((string)($_GET['mem_id'] ?? ''));

if ($month_ym === '') {
    $rowLast = bms_fetch_one($condb, 'SELECT MAX(bw_date_pay) AS last_paid FROM borrowing WHERE bw_status = 1');
    if ($rowLast && !empty($rowLast['last_paid'])) {
        $month_ym = date('Y-m', strtotime((string)$rowLast['last_paid']));
    }
}

$conditions = ['b.bw_status = 1'];
$types      = '';
$params     = [];

if ($month_ym !== '' && preg_match('/^\d{4}-\d{2}$/', $month_ym)) {
    $conditions[] = "DATE_FORMAT(b.bw_date_pay, '%Y-%m') = ?";
    $types       .= 's';
    $params[]     = $month_ym;
}
if ($mem_id_filter !== '') {
    $conditions[] = 'b.mem_id = ?';
    $types       .= 's';
    $params[]     = $mem_id_filter;
}

$whereSql = implode(' AND ', $conditions);
$rows = bms_fetch_all(
    $condb,
    "SELECT b.mem_id, m.mem_name, DATE_FORMAT(b.bw_date_pay, '%Y-%m') AS ym,
            SUM(CASE WHEN r.br_type = 1 THEN b.bw_amount ELSE 0 END) AS total_common,
            SUM(CASE WHEN r.br_type = 2 THEN b.bw_amount ELSE 0 END) AS total_emergency,
            m.mem_stock_savings
     FROM borrowing b
     INNER JOIN member m ON b.mem_id = m.mem_id
     INNER JOIN borrow_request r ON b.br_id = r.br_id
     WHERE {$whereSql}
     GROUP BY b.mem_id, m.mem_name, ym, m.mem_stock_savings
     ORDER BY ym DESC, m.mem_name ASC",
    $types,
    $params
);

$members = bms_fetch_all($condb, 'SELECT mem_id, mem_name FROM member WHERE mem_status IN (2, 3) ORDER BY mem_name ASC');
?>

<section class="content">
    <div class="container-fluid">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0"><i class="fas fa-receipt me-2"></i> รายงานใบเสร็จรับเงิน (ผู้กู้)</h5>
            </div>
            <div class="card-body">
                <form method="get" action="receipt.php" class="row g-3 mb-4">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label">ประจำเดือน</label>
                        <input type="month" class="form-control" name="month_ym" value="<?php echo e($month_ym); ?>">
                    </div>
                    <div class="col-12 col-sm-6 col-md-5">
                        <label class="form-label">สมาชิก</label>
                        <select class="form-select" name="mem_id">
                            <option value="">-- ทุกคน --</option>
                            <?php foreach ($members as $m): ?>
                            <option value="<?php echo e($m['mem_id']); ?>" <?php echo ($mem_id_filter === (string)$m['mem_id']) ? 'selected' : ''; ?>>
                                <?php echo e($m['mem_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-4 d-flex flex-wrap align-items-end gap-2">
                        <button type="submit" class="btn btn-outline-primary"><i class="fas fa-search"></i> ค้นหา</button>
                        <a href="receipt.php" class="btn btn-outline-secondary">ล้าง</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center text-nowrap">เดือน</th>
                                <th class="text-nowrap">ชื่อ-นามสกุล</th>
                                <th class="text-end text-nowrap">เงินกู้สามัญ (บาท)</th>
                                <th class="text-end text-nowrap">เงินกู้ฉุกเฉิน (บาท)</th>
                                <th class="text-end text-nowrap">เงินออมหุ้น/เดือน (บาท)</th>
                                <th class="text-end text-nowrap">ยอดรวมที่ชำระ (บาท)</th>
                                <th class="text-center text-nowrap">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($rows)): ?>
                                <?php foreach ($rows as $row):
                                    $sum_common    = (float)$row['total_common'];
                                    $sum_emergency = (float)$row['total_emergency'];
                                    $stock_saving  = (float)$row['mem_stock_savings'];
                                    $total_all     = $sum_common + $sum_emergency + $stock_saving;
                                    $ym_label      = !empty($row['ym']) ? date('m/Y', strtotime((string)$row['ym'] . '-01')) : '-';
                                    $printUrl      = 'receipt_print.php?mem_id=' . urlencode((string)$row['mem_id']) . '&ym=' . urlencode((string)$row['ym']);
                                ?>
                                <tr>
                                    <td class="text-center text-nowrap"><?php echo e($ym_label); ?></td>
                                    <td class="text-nowrap"><?php echo e($row['mem_name']); ?></td>
                                    <td class="text-end text-nowrap"><?php echo $sum_common ? number_format($sum_common) : '-'; ?></td>
                                    <td class="text-end text-nowrap"><?php echo $sum_emergency ? number_format($sum_emergency) : '-'; ?></td>
                                    <td class="text-end text-nowrap"><?php echo $stock_saving ? number_format($stock_saving) : '-'; ?></td>
                                    <td class="text-end fw-bold text-danger text-nowrap"><?php echo number_format($total_all); ?></td>
                                    <td class="text-center text-nowrap">
                                        <a href="<?php echo e($printUrl); ?>" target="_blank" class="btn btn-success btn-sm">
                                            <i class="fas fa-print"></i> พิมพ์ใบเสร็จ
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">ไม่มีรายการชำระเงินตามเงื่อนไขที่เลือก</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
