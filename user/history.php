<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['2', '3']);

$menu = 'history';
include(__DIR__ . '/../includes/header.php');

$mem_id = (string)$_SESSION['mem_id'];
$rows   = bms_fetch_all(
    $condb,
    'SELECT br.*,
            (SELECT COUNT(*) FROM borrowing b WHERE b.br_id = br.br_id) AS _bw_cnt,
            (SELECT COUNT(*) FROM borrowing b WHERE b.br_id = br.br_id AND b.bw_status = 0) AS _bw_unpaid
     FROM borrow_request br
     WHERE br.mem_id = ?
     ORDER BY br.br_id DESC',
    's',
    [$mem_id]
);
?>

<section class="content">
  <div class="container-fluid py-2">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-history me-2"></i> ประวัติคำขอกู้ของฉัน</h5>
        <a href="borrow.php" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i> ยื่นคำขอใหม่</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="text-center text-nowrap">เลขที่</th>
                <th class="text-nowrap">ประเภท</th>
                <th class="text-end text-nowrap">ยอดกู้ (บาท)</th>
                <th class="text-center text-nowrap">ผ่อน (เดือน)</th>
                <th class="text-center text-nowrap">ผู้ค้ำ 1</th>
                <th class="text-center text-nowrap">ผู้ค้ำ 2</th>
                <th class="text-center text-nowrap">สถานะคำขอ</th>
                <th class="text-center text-nowrap">วันที่ยื่น</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
              <tr>
                <td class="text-center text-nowrap"><?php echo (int)$row['br_id']; ?></td>
                <td class="text-nowrap"><?php echo e(bms_loan_type_name($row['br_type'])); ?></td>
                <td class="text-end fw-bold text-nowrap"><?php echo number_format((float)$row['br_amount']); ?></td>
                <td class="text-center text-nowrap"><?php echo (int)$row['br_months_pay']; ?></td>
                <td class="text-center text-nowrap"><?php echo ((int)$row['guarantee_type'] === 1) ? bms_guarantor_status_badge($row['guarantor_1_approve'] ?? null) : '<span class="badge bg-info text-dark">ใช้หุ้นค้ำ</span>'; ?></td>
                <td class="text-center text-nowrap"><?php echo ((int)$row['guarantee_type'] === 1) ? bms_guarantor_status_badge($row['guarantor_2_approve'] ?? null) : '-'; ?></td>
                <td class="text-center text-nowrap"><?php echo bms_request_status_badge($row); ?></td>
                <td class="text-center text-nowrap"><?php echo e(date('d/m/Y', strtotime((string)$row['br_date_request']))); ?></td>
              </tr>
              <?php if ((int)$row['br_status'] === 2 && trim((string)$row['br_respond']) !== ''): ?>
              <tr class="table-danger">
                <td colspan="8" class="small">เหตุผลที่ไม่อนุมัติ: <?php echo e($row['br_respond']); ?></td>
              </tr>
              <?php endif; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if (empty($rows)): ?>
        <div class="text-center text-muted py-5">
          <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
          <p class="mb-0">ยังไม่มีประวัติคำขอกู้</p>
          <a href="borrow.php" class="btn btn-primary btn-sm mt-2">ยื่นคำขอกู้</a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
