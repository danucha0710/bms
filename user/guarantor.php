<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['2', '3']);

$menu = 'guarantor';
include(__DIR__ . '/../includes/header.php');

$mem_id  = (string)$_SESSION['mem_id'];
$has_col = bms_column_exists($condb, 'borrow_request', 'guarantor_1_id');

$list = [];
if ($has_col) {
    $rows = bms_fetch_all(
        $condb,
        'SELECT br.br_id, br.mem_id, br.br_type, br.br_amount, br.br_months_pay, br.br_date_request, br.br_details,
                br.guarantor_1_id, br.guarantor_2_id, br.guarantor_1_approve, br.guarantor_2_approve,
                m.mem_name AS borrower_name
         FROM borrow_request br
         INNER JOIN member m ON br.mem_id = m.mem_id
         WHERE br.br_status = 0
           AND (br.guarantor_1_id = ? OR br.guarantor_2_id = ?)
         ORDER BY br.br_id DESC',
        'ss',
        [$mem_id, $mem_id]
    );

    foreach ($rows as $r) {
        $r['my_role']    = ((string)$r['guarantor_1_id'] === $mem_id) ? 1 : 2;
        $r['my_approve'] = ($r['my_role'] === 1) ? (int)($r['guarantor_1_approve'] ?? 0) : (int)($r['guarantor_2_approve'] ?? 0);
        $list[]          = $r;
    }
}
?>

<section class="content">
  <div class="container-fluid py-2">
    <?php if (!empty($_GET['done'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="fas fa-check-circle me-2"></i> บันทึกผลการรับรองการค้ำประกันเรียบร้อยแล้ว
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if (!empty($_GET['err'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <i class="fas fa-times-circle me-2"></i> ไม่สามารถดำเนินการได้ คำขอนี้อาจถูกดำเนินการไปแล้ว
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="fas fa-user-check me-2"></i> คำขอที่ต้องรับรอง (ในฐานะผู้ค้ำประกัน)</h5>
      </div>
      <div class="card-body p-0">
        <?php if (!$has_col): ?>
        <div class="p-4 text-muted text-center">ระบบยังไม่ได้เปิดใช้การรับรองจากผู้ค้ำ กรุณาติดต่อผู้ดูแลระบบ</div>
        <?php elseif (empty($list)): ?>
        <div class="text-center text-muted py-5">
          <i class="fas fa-check-circle fa-3x mb-3 text-success opacity-50"></i>
          <p class="mb-0">ไม่มีคำขอที่รอการรับรองจากคุณ</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="text-center text-nowrap">เลขที่</th>
                <th class="text-nowrap">ผู้ขอกู้</th>
                <th class="text-nowrap">ประเภท</th>
                <th class="text-end text-nowrap">ยอดกู้ (บาท)</th>
                <th class="text-center text-nowrap">งวด (เดือน)</th>
                <th>เหตุผลการกู้</th>
                <th class="text-center text-nowrap">ลำดับที่ผู้ค้ำ</th>
                <th class="text-center text-nowrap">สถานะการรับรอง</th>
                <th class="text-center text-nowrap">จัดการ</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($list as $r): ?>
              <tr>
                <td class="text-center text-nowrap"><?php echo (int)$r['br_id']; ?></td>
                <td class="text-nowrap"><?php echo e($r['borrower_name']); ?></td>
                <td class="text-nowrap"><?php echo e(bms_loan_type_name($r['br_type'])); ?></td>
                <td class="text-end fw-bold text-nowrap"><?php echo number_format((float)$r['br_amount']); ?></td>
                <td class="text-center text-nowrap"><?php echo (int)$r['br_months_pay']; ?></td>
                <td class="small"><?php echo e($r['br_details']); ?></td>
                <td class="text-center text-nowrap">ผู้ค้ำคนที่ <?php echo (int)$r['my_role']; ?></td>
                <td class="text-center text-nowrap">
                  <?php
                  if ($r['my_approve'] === 0) echo '<span class="badge bg-warning text-dark">รอรับรอง</span>';
                  elseif ($r['my_approve'] === 1) echo '<span class="badge bg-success">อนุมัติแล้ว</span>';
                  else echo '<span class="badge bg-danger">ไม่อนุมัติ</span>';
                  ?>
                </td>
                <td class="text-center text-nowrap">
                  <?php if ($r['my_approve'] === 0): ?>
                  <form action="guarantor_approve.php" method="POST" class="d-inline">
                    <?php echo bms_csrf_field(); ?>
                    <input type="hidden" name="br_id" value="<?php echo (int)$r['br_id']; ?>">
                    <input type="hidden" name="role" value="<?php echo (int)$r['my_role']; ?>">
                    <button type="submit" name="action" value="1" class="btn btn-success btn-sm me-1" onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการ ยืนยันอนุมัติ การค้ำประกันนี้?');"><i class="fas fa-check"></i> อนุมัติ</button>
                    <button type="submit" name="action" value="2" class="btn btn-danger btn-sm" onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการ ไม่อนุมัติ การค้ำประกันนี้?');"><i class="fas fa-times"></i> ไม่อนุมัติ</button>
                  </form>
                  <?php else: ?>
                  -
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
