<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['0', '1']);

$menu = 'installments';
include(__DIR__ . '/../includes/header.php');

$loans = bms_fetch_all(
    $condb,
    'SELECT r.br_id, r.mem_id, r.br_type, r.br_amount, r.br_months_pay, m.mem_name,
            COUNT(CASE WHEN b.bw_status = 0 THEN 1 END) AS unpaid_count,
            COUNT(CASE WHEN b.bw_status = 1 THEN 1 END) AS paid_count,
            COUNT(CASE WHEN b.bw_status = 2 THEN 1 END) AS reset_count,
            COUNT(b.bw_id) AS total_count
     FROM borrow_request r
     INNER JOIN member m ON r.mem_id = m.mem_id
     LEFT JOIN borrowing b ON r.br_id = b.br_id
     WHERE r.br_status = 1
     GROUP BY r.br_id, r.mem_id, r.br_type, r.br_amount, r.br_months_pay, m.mem_name
     ORDER BY r.br_id DESC'
);

$allInstallments = bms_fetch_all(
    $condb,
    'SELECT b.br_id, b.bw_round, b.bw_amount, b.bw_date_pay, b.bw_status
     FROM borrowing b
     INNER JOIN borrow_request r ON b.br_id = r.br_id
     WHERE r.br_status = 1
     ORDER BY b.br_id ASC, b.bw_date_pay ASC, b.bw_id ASC'
);

$instByBr = [];
foreach ($allInstallments as $it) {
    $instByBr[(int)$it['br_id']][] = $it;
}
?>

<section class="content">
    <div class="container-fluid">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0"><i class="fas fa-list-ol me-2"></i> รายการงวดทั้งหมด</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle" id="tableSearch">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center text-nowrap">เลขที่คำขอ</th>
                                <th class="text-nowrap">ชื่อผู้กู้</th>
                                <th class="text-center text-nowrap">ประเภทเงินกู้</th>
                                <th class="text-end text-nowrap">จำนวนเงินกู้ (บาท)</th>
                                <th class="text-center text-nowrap">จำนวนงวด</th>
                                <th class="text-center text-nowrap">สถานะ</th>
                                <th class="text-center text-nowrap">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($loans as $ln): ?>
                            <tr>
                                <td class="text-center text-nowrap"><?php echo (int)$ln['br_id']; ?></td>
                                <td class="text-nowrap"><?php echo e($ln['mem_name']); ?></td>
                                <td class="text-center text-nowrap"><?php echo e(bms_loan_type_name($ln['br_type'])); ?></td>
                                <td class="text-end fw-bold text-nowrap"><?php echo number_format((float)$ln['br_amount']); ?></td>
                                <td class="text-center text-nowrap"><?php echo (int)$ln['br_months_pay']; ?></td>
                                <td class="text-center text-nowrap">
                                    <?php
                                    if ((int)$ln['total_count'] === 0) {
                                        echo '<span class="badge bg-light text-dark border">ไม่มีข้อมูล</span>';
                                    } elseif ((int)$ln['unpaid_count'] > 0) {
                                        echo '<span class="badge bg-warning text-dark">ชำระยังไม่ครบ</span>';
                                    } elseif ((int)$ln['reset_count'] > 0) {
                                        echo '<span class="badge bg-secondary">ยกเลิก (รีเซ็ท)</span>';
                                    } else {
                                        echo '<span class="badge bg-success">ชำระครบแล้ว</span>';
                                    }
                                    ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <button type="button"
                                            class="btn btn-info btn-sm btn-view-installments"
                                            data-bs-toggle="modal"
                                            data-bs-target="#installmentModal"
                                            data-brid="<?php echo (int)$ln['br_id']; ?>"
                                            data-mem="<?php echo e($ln['mem_name']); ?>">
                                        <i class="fas fa-list-ul"></i> ดูงวดทั้งหมด
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php foreach ($loans as $ln):
                    $brKey = (int)$ln['br_id'];
                    $rows  = $instByBr[$brKey] ?? [];
                ?>
                    <div id="inst-br-<?php echo $brKey; ?>" class="d-none">
                        <h6 class="mb-3">คำขอกู้เลขที่ <?php echo $brKey; ?> - <?php echo e($ln['mem_name']); ?></h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 15%;">งวดที่</th>
                                        <th class="text-end" style="width: 25%;">ยอดชำระ (บาท)</th>
                                        <th class="text-center" style="width: 25%;">กำหนดชำระ</th>
                                        <th class="text-center" style="width: 20%;">สถานะ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!empty($rows)): ?>
                                    <?php foreach ($rows as $it): ?>
                                    <tr>
                                        <td class="text-center"><?php echo e($it['bw_round']); ?></td>
                                        <td class="text-end"><?php echo number_format((float)$it['bw_amount']); ?></td>
                                        <td class="text-center"><?php echo e(date('d/m/Y', strtotime((string)$it['bw_date_pay']))); ?></td>
                                        <td class="text-center">
                                            <?php
                                            $bws = (int)$it['bw_status'];
                                            if ($bws === 1): ?>
                                                <span class="badge bg-success">ชำระแล้ว</span>
                                            <?php elseif ($bws === 2): ?>
                                                <span class="badge bg-secondary">ยกเลิก (รีเซ็ท)</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">ยังไม่ชำระ</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">ยังไม่มีการสร้างงวดผ่อนชำระสำหรับสัญญานี้</td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="installmentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-secondary text-white">
        <h5 class="modal-title">
            <i class="fas fa-list-ol me-2"></i> รายการงวดทั้งหมด
            <span id="instMemberName" class="fw-bold"></span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted mb-0">เลือกสัญญาจากตารางด้านบนเพื่อดูรายละเอียดงวดผ่อนชำระ</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('click', function(e) {
    var btn = e.target.closest('.btn-view-installments');
    if (!btn) return;
    var modal = document.getElementById('installmentModal');
    if (!modal) return;
    var modalBody = modal.querySelector('.modal-body');
    var memberSpan = document.getElementById('instMemberName');
    var brId = btn.getAttribute('data-brid');
    if (memberSpan) {
        memberSpan.textContent = ' (เลขที่คำขอ ' + brId + ')';
    }
    var src = document.getElementById('inst-br-' + brId);
    if (src && modalBody) {
        modalBody.innerHTML = src.innerHTML;
    } else if (modalBody) {
        modalBody.innerHTML = '<p class="text-muted mb-0">ไม่พบข้อมูลงวดผ่อนชำระ</p>';
    }
});
</script>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
