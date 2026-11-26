<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['0', '1']);

$menu = 'mustpay';
include(__DIR__ . '/../includes/header.php');

$monthRows = bms_fetch_all(
    $condb,
    "SELECT DISTINCT DATE_FORMAT(bw_date_pay, '%Y-%m') AS ym
     FROM borrowing
     WHERE bw_status = 0
     ORDER BY ym ASC"
);
$available_months = array_column($monthRows, 'ym');

$selected_ym = trim((string)($_GET['ym'] ?? ''));
if ($selected_ym === '' && !empty($available_months)) {
    $selected_ym = (string)$available_months[0];
}
if ($selected_ym !== '' && !in_array($selected_ym, $available_months, true)) {
    $selected_ym = !empty($available_months) ? (string)$available_months[0] : '';
}

$month_ym    = $selected_ym;
$month_label = $month_ym !== '' ? date('m/Y', strtotime($month_ym . '-01')) : '-';

$group_members = [];
$rows          = [];
if ($month_ym !== '') {
    $group_members = bms_fetch_all(
        $condb,
        "SELECT DISTINCT b.mem_id, m.mem_name
         FROM borrowing b
         INNER JOIN member m ON b.mem_id = m.mem_id
         WHERE b.bw_status = 0 AND DATE_FORMAT(b.bw_date_pay, '%Y-%m') = ?
         ORDER BY m.mem_name ASC",
        's',
        [$month_ym]
    );

    $rows = bms_fetch_all(
        $condb,
        "SELECT b.mem_id, m.mem_name, m.mem_stock_savings,
                SUM(CASE WHEN r.br_type = 1 THEN b.bw_amount ELSE 0 END) AS total_common,
                SUM(CASE WHEN r.br_type = 2 THEN b.bw_amount ELSE 0 END) AS total_emergency
         FROM borrowing b
         INNER JOIN member m ON b.mem_id = m.mem_id
         INNER JOIN borrow_request r ON b.br_id = r.br_id
         WHERE b.bw_status = 0 AND DATE_FORMAT(b.bw_date_pay, '%Y-%m') = ?
         GROUP BY b.mem_id, m.mem_name, m.mem_stock_savings
         ORDER BY m.mem_name ASC",
        's',
        [$month_ym]
    );
}
$rowcount = count($rows);
?>

<section class="content">
    <div class="container-fluid">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0"><i class="fas fa-file-invoice-dollar me-1"></i> รายการค้างชำระ</h5>
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#groupPayModal">
                    <i class="fas fa-users"></i> แจ้งชำระเงินแบบกลุ่ม
                </button>
            </div>

            <div class="card-body">
                <div class="alert alert-light border mb-3 d-flex flex-wrap align-items-center gap-2">
                    <?php if (!empty($available_months)): ?>
                        <label class="form-label mb-0 fw-bold text-nowrap" for="monthSelector">
                            <i class="fas fa-calendar-alt me-1 text-secondary"></i> เลือกเดือน:
                        </label>
                        <select class="form-select w-auto" id="monthSelector" onchange="window.location='mustpay.php?ym=' + encodeURIComponent(this.value);">
                            <?php foreach ($available_months as $ym_opt):
                                $lbl = date('m/Y', strtotime($ym_opt . '-01'));
                            ?>
                            <option value="<?php echo e($ym_opt); ?>" <?php echo ($ym_opt === $month_ym) ? 'selected' : ''; ?>>
                                <?php echo e($lbl); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                    <i class="fas fa-info-circle text-info"></i>
                    <?php if ($month_ym !== ''): ?>
                        แสดงรายการค้างชำระรวมต่อคน สำหรับงวดที่ถึงกำหนดในเดือน <strong><?php echo e($month_label); ?></strong>
                        (พบ <?php echo $rowcount; ?> ราย)
                    <?php else: ?>
                        ไม่มีรายการค้างชำระ
                    <?php endif; ?>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped align-middle" id="tableSearch">
                        <thead class="table-light">
                            <tr>
                                <th class="text-nowrap">ชื่อ-นามสกุล</th>
                                <th class="text-end text-nowrap">เงินกู้สามัญค้างชำระ (บาท)</th>
                                <th class="text-end text-nowrap">เงินกู้ฉุกเฉินค้างชำระ (บาท)</th>
                                <th class="text-end text-nowrap">เงินออมหุ้น/เดือน (บาท)</th>
                                <th class="text-end text-nowrap">ยอดรวมที่ต้องชำระ (บาท)</th>
                                <th class="text-center text-nowrap">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $value):
                                $sum_common    = (float)$value['total_common'];
                                $sum_emergency = (float)$value['total_emergency'];
                                $stock_saving  = (float)$value['mem_stock_savings'];
                                $total_all     = $sum_common + $sum_emergency + $stock_saving;
                            ?>
                            <tr>
                                <td class="text-nowrap"><?php echo e($value['mem_name']); ?></td>
                                <td class="text-end text-nowrap"><?php echo $sum_common ? number_format($sum_common) : '-'; ?></td>
                                <td class="text-end text-nowrap"><?php echo $sum_emergency ? number_format($sum_emergency) : '-'; ?></td>
                                <td class="text-end text-nowrap"><?php echo $stock_saving ? number_format($stock_saving) : '-'; ?></td>
                                <td class="text-end fw-bold text-danger text-nowrap"><?php echo number_format($total_all); ?></td>
                                <td class="text-center text-nowrap">
                                    <?php if ($total_all > 0 && $month_ym !== ''): ?>
                                    <form action="payment_group.php" method="POST" class="d-inline"
                                          onsubmit="return confirm('ยืนยันการชำระเงินสำหรับสมาชิกคนนี้หรือไม่?');">
                                        <?php echo bms_csrf_field(); ?>
                                        <input type="hidden" name="group_pay" value="1">
                                        <input type="hidden" name="month_ym" value="<?php echo e($month_ym); ?>">
                                        <input type="hidden" name="pay_date" value="<?php echo e(date('Y-m-d')); ?>">
                                        <input type="hidden" name="mem_ids[]" value="<?php echo e($value['mem_id']); ?>">
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="fas fa-money-bill-wave"></i> แจ้งชำระเงิน
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal แจ้งชำระแบบกลุ่ม -->
<div class="modal fade" id="groupPayModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-users"></i> แจ้งชำระเงินแบบกลุ่ม (เดือน <?php echo e($month_label); ?>)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <?php if (count($group_members) > 0): ?>
            <form action="payment_group.php" method="POST">
                <?php echo bms_csrf_field(); ?>
                <div class="modal-body">
                    <input type="hidden" name="month_ym" value="<?php echo e($month_ym); ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">วันที่ชำระเงิน</label>
                        <input type="date" class="form-control" name="pay_date" value="<?php echo e(date('Y-m-d')); ?>" required>
                    </div>
                    <p class="text-muted small">รายชื่อผู้มีงวดค้างชำระในเดือน <?php echo e($month_label); ?> — เลือก All หรือติ๊กรายบุคคล</p>
                    <div class="border rounded p-2 bg-light" style="max-height: 320px; overflow-y: auto;">
                        <div class="form-check mb-2 border-bottom pb-2">
                            <input class="form-check-input" type="checkbox" id="groupPayAll">
                            <label class="form-check-label fw-bold" for="groupPayAll">เลือกทั้งหมด (All)</label>
                        </div>
                        <?php foreach ($group_members as $gm):
                            $cbId = 'mem_' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$gm['mem_id']);
                        ?>
                        <div class="form-check mb-1">
                            <input class="form-check-input group-pay-cb" type="checkbox"
                                   name="mem_ids[]"
                                   value="<?php echo e($gm['mem_id']); ?>"
                                   id="<?php echo e($cbId); ?>">
                            <label class="form-check-label" for="<?php echo e($cbId); ?>">
                                <?php echo e($gm['mem_name']); ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success" name="group_pay" value="1">
                        <i class="fas fa-check"></i> ยืนยันแจ้งชำระแบบกลุ่ม
                    </button>
                </div>
            </form>
            <?php else: ?>
            <div class="modal-body">
                <p class="text-muted mb-0">ไม่มีรายการค้างชำระในเดือนนี้</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
window.DATATABLE_DEFAULT_ORDER = [[0, "asc"]];

document.addEventListener('DOMContentLoaded', function() {
    var groupPayAll = document.getElementById('groupPayAll');
    var groupCbs = document.querySelectorAll('.group-pay-cb');
    if (groupPayAll && groupCbs.length) {
        groupPayAll.addEventListener('change', function() {
            groupCbs.forEach(function(cb) { cb.checked = groupPayAll.checked; });
        });
        groupCbs.forEach(function(cb) {
            cb.addEventListener('change', function() {
                var checked = document.querySelectorAll('.group-pay-cb:checked').length;
                groupPayAll.checked = (checked === groupCbs.length);
            });
        });
    }
});
</script>
<?php include(__DIR__ . '/../includes/footer.php'); ?>
