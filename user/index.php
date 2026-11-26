<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['2', '3']);

$menu = 'index';
include(__DIR__ . '/../includes/header.php');

$mem_id = (string)$_SESSION['mem_id'];

$member = bms_fetch_one(
    $condb,
    'SELECT mem_name, mem_common_credit, mem_emergency_credit, mem_amount_stock FROM member WHERE mem_id = ? LIMIT 1',
    's',
    [$mem_id]
);
if ($member === null) {
    bms_destroy_session();
    bms_redirect('../login.php');
}

$pending_guarantee_count = 0;
if (bms_column_exists($condb, 'borrow_request', 'guarantor_1_id')) {
    $gRow = bms_fetch_one(
        $condb,
        'SELECT COUNT(*) AS c FROM borrow_request
         WHERE br_status = 0
           AND ((guarantor_1_id = ? AND guarantor_1_approve = 0)
             OR (guarantor_2_id = ? AND guarantor_2_approve = 0))',
        'ss',
        [$mem_id, $mem_id]
    );
    $pending_guarantee_count = (int)($gRow['c'] ?? 0);
}

$unreadAlerts = bms_fetch_all(
    $condb,
    'SELECT ba_id, ba_message, ba_date FROM borrow_alert WHERE mem_id = ? AND ba_read_status = 0 ORDER BY ba_id DESC LIMIT 10',
    's',
    [$mem_id]
);

$recentRequests = bms_fetch_all(
    $condb,
    'SELECT br.*,
            (SELECT COUNT(*) FROM borrowing b WHERE b.br_id = br.br_id) AS _bw_cnt,
            (SELECT COUNT(*) FROM borrowing b WHERE b.br_id = br.br_id AND b.bw_status = 0) AS _bw_unpaid
     FROM borrow_request br
     WHERE br.mem_id = ?
     ORDER BY br.br_id DESC
     LIMIT 10',
    's',
    [$mem_id]
);
?>

<section class="content">
  <div class="container-fluid py-2">
    <?php if (!empty($_GET['save_ok'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="fas fa-check-circle me-2"></i> บันทึกคำขอกู้เรียบร้อย รอการรับรองจากผู้ค้ำและพิจารณาจากแอดมิน
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if (!empty($_GET['mem_editp'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="fas fa-check-circle me-2"></i> แก้ไขข้อมูลส่วนตัวเรียบร้อย
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($unreadAlerts)): ?>
    <div class="card border-warning shadow-sm mb-4">
      <div class="card-header bg-warning bg-opacity-25 d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark"><i class="fas fa-bell me-2 text-warning"></i> การแจ้งเตือนใหม่ (<?php echo count($unreadAlerts); ?> รายการ)</span>
        <form action="member_db.php" method="POST" class="m-0">
          <?php echo bms_csrf_field(); ?>
          <input type="hidden" name="member" value="read_alerts">
          <button type="submit" class="btn btn-sm btn-outline-dark">
            <i class="fas fa-check-double me-1"></i> รับทราบทั้งหมด
          </button>
        </form>
      </div>
      <ul class="list-group list-group-flush">
        <?php foreach ($unreadAlerts as $al): ?>
        <li class="list-group-item d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-1 small">
          <span><?php echo e($al['ba_message']); ?></span>
          <span class="text-muted text-nowrap ms-sm-2"><?php echo e(date('d/m/Y H:i', strtotime((string)$al['ba_date']))); ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body d-flex align-items-center">
            <div class="flex-shrink-0 bg-primary bg-opacity-10 rounded-3 p-3 me-3">
              <i class="fas fa-wallet text-primary fa-2x"></i>
            </div>
            <div>
              <p class="text-muted small mb-1">วงเงินกู้สามัญ</p>
              <h5 class="mb-0 text-primary"><?php echo number_format((int)$member['mem_common_credit']); ?> <small class="fs-6 fw-normal">บาท</small></h5>
            </div>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body d-flex align-items-center">
            <div class="flex-shrink-0 bg-danger bg-opacity-10 rounded-3 p-3 me-3">
              <i class="fas fa-first-aid text-danger fa-2x"></i>
            </div>
            <div>
              <p class="text-muted small mb-1">วงเงินกู้ฉุกเฉิน</p>
              <h5 class="mb-0 text-danger"><?php echo number_format((int)$member['mem_emergency_credit']); ?> <small class="fs-6 fw-normal">บาท</small></h5>
            </div>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <a href="borrow.php" class="text-decoration-none">
          <div class="card border-0 shadow-sm h-100 border-primary border-2 hover-shadow">
            <div class="card-body d-flex align-items-center justify-content-center text-center">
              <div>
                <i class="fas fa-plus-circle text-primary fa-3x mb-2"></i>
                <p class="mb-0 fw-bold text-dark">ยื่นคำขอกู้</p>
                <small class="text-muted">เพิ่มคำขอกู้ใหม่</small>
              </div>
            </div>
          </div>
        </a>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <a href="guarantor.php" class="text-decoration-none">
          <div class="card border-0 shadow-sm h-100 hover-shadow">
            <div class="card-body d-flex align-items-center justify-content-center text-center">
              <div>
                <i class="fas fa-user-check text-info fa-3x mb-2"></i>
                <p class="mb-0 fw-bold text-dark">
                  คำขอกู้ที่ต้องรับรอง
                  <?php if ($pending_guarantee_count > 0): ?>
                  <span class="badge rounded-pill bg-danger ms-1"><?php echo $pending_guarantee_count; ?></span>
                  <?php endif; ?>
                </p>
                <small class="text-muted">ในฐานะผู้ค้ำประกัน</small>
              </div>
            </div>
          </div>
        </a>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-list me-2"></i> รายการคำขอกู้ของฉัน</h5>
        <a href="history.php" class="btn btn-sm btn-outline-primary">ดูทั้งหมด</a>
      </div>
      <div class="card-body p-0">
        <?php if (!empty($recentRequests)): ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="text-center text-nowrap">เลขที่คำขอกู้</th>
                <th class="text-nowrap">ประเภท</th>
                <th class="text-end text-nowrap">ยอดกู้ (บาท)</th>
                <th class="text-center text-nowrap">งวดผ่อน (เดือน)</th>
                <th class="text-center text-nowrap">ผู้ค้ำประกัน</th>
                <th class="text-center text-nowrap">สถานะ</th>
                <th class="text-center text-nowrap">วันที่ยื่น</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentRequests as $row): ?>
              <tr>
                <td class="text-center text-nowrap"><?php echo (int)$row['br_id']; ?></td>
                <td class="text-nowrap"><?php echo e(bms_loan_type_name($row['br_type'])); ?></td>
                <td class="text-end fw-bold text-nowrap"><?php echo number_format((float)$row['br_amount']); ?></td>
                <td class="text-center text-nowrap"><?php echo (int)$row['br_months_pay']; ?></td>
                <td class="text-center small text-nowrap">
                  <?php if ((int)$row['guarantee_type'] === 2): ?>
                    <span class="badge bg-info text-dark">ใช้หุ้นค้ำ</span>
                  <?php else: ?>
                    <?php echo bms_guarantor_status_badge($row['guarantor_1_approve'] ?? null); ?>
                    /
                    <?php echo bms_guarantor_status_badge($row['guarantor_2_approve'] ?? null); ?>
                  <?php endif; ?>
                </td>
                <td class="text-center text-nowrap"><?php echo bms_request_status_badge($row); ?></td>
                <td class="text-center text-nowrap"><?php echo e(date('d/m/Y', strtotime((string)$row['br_date_request']))); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
        <div class="text-center text-muted py-5">
          <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
          <p class="mb-0">ยังไม่มีคำขอกู้</p>
          <a href="borrow.php" class="btn btn-primary btn-sm mt-2">ยื่นคำขอกู้</a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
