<?php
$menu = $menu ?? '';
$currentMemId     = (string)($_SESSION['mem_id'] ?? '');
$currentMemStatus = (string)($_SESSION['mem_status'] ?? '');
$currentMemName   = (string)($_SESSION['mem_name'] ?? '');

$row_member = [
    'mem_id'       => $currentMemId,
    'mem_name'     => $currentMemName,
    'mem_status'   => $currentMemStatus,
    'mem_username' => '',
    'mem_phone'    => '',
    'mem_address'  => '',
];

if (isset($condb) && $currentMemId !== '') {
    $fetchedMember = bms_fetch_one(
        $condb,
        'SELECT mem_id, mem_name, mem_status, mem_username, mem_phone, mem_address FROM member WHERE mem_id = ? LIMIT 1',
        's',
        [$currentMemId]
    );
    if ($fetchedMember) {
        $row_member = $fetchedMember;
    }
}

$sidebarPendingGuarantee = 0;
if (($currentMemStatus === '2' || $currentMemStatus === '3') && isset($condb) && $currentMemId !== '') {
    if (bms_column_exists($condb, 'borrow_request', 'guarantor_1_id')) {
        $gRow = bms_fetch_one(
            $condb,
            'SELECT COUNT(*) AS c FROM borrow_request
             WHERE br_status = 0
               AND ((guarantor_1_id = ? AND guarantor_1_approve = 0)
                 OR (guarantor_2_id = ? AND guarantor_2_approve = 0))',
            'ss',
            [$currentMemId, $currentMemId]
        );
        $sidebarPendingGuarantee = (int)($gRow['c'] ?? 0);
    }
}
?>
<nav id="sidebar">
    <div class="p-3 border-bottom border-secondary">
        <div class="d-flex align-items-center">
            <div class="flex-shrink-0">
                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 45px; height: 45px;">
                    <i class="fas fa-user-circle text-secondary" style="font-size: 35px;"></i>
                </div>
            </div>
            <div class="flex-grow-1 ms-2 overflow-hidden">
                <h6 class="mb-0 text-white text-truncate"><?php echo e($currentMemName); ?></h6>
                <small>
                    <a href="#" class="text-info text-decoration-none" style="font-size: 0.75rem;" data-bs-toggle="modal" data-bs-target="#profileModal">
                        <i class="fas fa-user-edit"></i> แก้ไขข้อมูลส่วนตัว
                    </a>
                </small>
            </div>
            <button type="button" id="sidebarClose" class="btn btn-sm btn-outline-light d-lg-none ms-2 flex-shrink-0" aria-label="Close Sidebar">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <ul class="list-unstyled components">
        <?php if ($currentMemStatus === '0' || $currentMemStatus === '1'): ?>
            <li class="px-3 pb-1 text-uppercase text-muted" style="font-size: 0.7rem; letter-spacing: 1px;">Management</li>

            <li class="<?php echo ($menu === 'index') ? 'active' : ''; ?>">
                <a href="index.php"><i class="fas fa-chart-line me-2"></i> แผงควบคุม</a>
            </li>
            <li class="<?php echo ($menu === 'member') ? 'active' : ''; ?>">
                <a href="list_mem.php"><i class="fas fa-users me-2"></i> จัดการสมาชิก</a>
            </li>
            <li class="<?php echo ($menu === 'borrow_request') ? 'active' : ''; ?>">
                <a href="borrow_request.php"><i class="fas fa-file-signature me-2"></i> รายการคำขอกู้</a>
            </li>
            <li class="<?php echo ($menu === 'mustpay') ? 'active' : ''; ?>">
                <a href="mustpay.php"><i class="fas fa-calendar-check me-2"></i> รายการค้างชำระ</a>
            </li>

            <?php if ($currentMemStatus === '0'): ?>
            <li class="<?php echo ($menu === 'system') ? 'active' : ''; ?>">
                <a href="system.php"><i class="fas fa-cogs me-2 text-warning"></i> ตั้งค่าระบบ</a>
            </li>
            <?php endif; ?>

            <li class="px-3 pt-3 pb-1 text-uppercase text-muted" style="font-size: 0.7rem; letter-spacing: 1px;">Reports</li>

            <li class="<?php echo ($menu === 'receipt') ? 'active' : ''; ?>">
                <a href="receipt.php"><i class="fas fa-receipt me-2 text-info"></i> พิมพ์ใบเสร็จผู้กู้</a>
            </li>
            <li class="<?php echo ($menu === 'installments') ? 'active' : ''; ?>">
                <a href="installments.php"><i class="fas fa-list-ol me-2 text-warning"></i> รายการงวดทั้งหมด</a>
            </li>
        <?php else: ?>
            <li class="px-3 pt-3 pb-1 text-uppercase text-muted" style="font-size: 0.7rem; letter-spacing: 1px;">Member Menu</li>

            <li class="<?php echo ($menu === 'index') ? 'active' : ''; ?>">
                <a href="index.php"><i class="fas fa-home me-2"></i> หน้าแรก</a>
            </li>
            <li class="<?php echo ($menu === 'borrow') ? 'active' : ''; ?>">
                <a href="borrow.php"><i class="fas fa-hand-holding-usd me-2"></i> ยื่นคำขอกู้</a>
            </li>
            <li class="<?php echo ($menu === 'history') ? 'active' : ''; ?>">
                <a href="history.php"><i class="fas fa-history me-2"></i> ประวัติคำขอกู้</a>
            </li>
            <li class="<?php echo ($menu === 'guarantor') ? 'active' : ''; ?>">
                <a href="guarantor.php" class="d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-user-check me-2"></i> คำขอที่ต้องรับรอง</span>
                    <?php if ($sidebarPendingGuarantee > 0): ?>
                        <span class="badge rounded-pill bg-danger"><?php echo $sidebarPendingGuarantee; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endif; ?>

        <li class="mt-4 border-top border-secondary pt-2">
            <form action="../logout.php" method="POST" class="m-0" onsubmit="return confirm('คุณต้องการออกจากระบบใช่หรือไม่?');">
                <?php echo bms_csrf_field(); ?>
                <button type="submit" class="btn btn-link text-danger text-decoration-none w-100 text-start px-3 py-2" style="font-size: 1.1em;">
                    <i class="fas fa-power-off me-2"></i> ออกจากระบบ
                </button>
            </form>
        </li>
    </ul>
</nav>

<div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg">
      <form action="member_db.php" method="POST">
        <?php echo bms_csrf_field(); ?>
        <input type="hidden" name="member" value="edit_profile">

        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"><i class="fas fa-user-circle me-2"></i> ข้อมูลโปรไฟล์ส่วนตัว</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4 text-dark">
          <div class="row mb-3 align-items-center">
            <label class="col-sm-3 col-form-label fw-bold">ระดับผู้ใช้งาน</label>
            <div class="col-sm-9">
              <span class="badge bg-info text-dark fs-6"><?php echo e(bms_role_name($row_member['mem_status'])); ?></span>
            </div>
          </div>

          <div class="row mb-3">
            <label class="col-sm-3 col-form-label fw-bold">ชื่อ-นามสกุล</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" name="mem_name" maxlength="80" value="<?php echo e($row_member['mem_name']); ?>" required>
            </div>
          </div>

          <div class="row mb-3">
            <label class="col-sm-3 col-form-label fw-bold">เลขบัตรประชาชน</label>
            <div class="col-sm-9">
              <input type="text" class="form-control bg-light" value="<?php echo e($row_member['mem_id']); ?>" readonly>
              <small class="text-muted">* ข้อมูลนี้ใช้เป็นรหัสล็อกอินหลัก ไม่สามารถแก้ไขได้</small>
            </div>
          </div>

          <hr class="my-4">
          <div class="row mb-3">
            <label class="col-sm-3 col-form-label fw-bold">ชื่อผู้ใช้งาน (Username)</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" name="mem_username" maxlength="20" value="<?php echo e($row_member['mem_username']); ?>" required placeholder="กำหนดชื่อผู้ใช้งานสำหรับ Login">
              <small class="text-muted text-danger">* ห้ามใช้ซ้ำกับสมาชิกท่านอื่น</small>
            </div>
          </div>
          <div class="row mb-3">
            <label class="col-sm-3 col-form-label fw-bold">รหัสผ่านใหม่</label>
            <div class="col-sm-9">
              <h6 class="text-primary mb-2"><i class="fas fa-key"></i> เปลี่ยนรหัสผ่านใหม่ (หากไม่เปลี่ยนให้เว้นว่างไว้)</h6>
              <input type="password" class="form-control" name="mem_password_new" autocomplete="new-password" placeholder="ตั้งรหัสผ่านใหม่ที่นี่">
            </div>
          </div>

          <hr class="my-4">

          <div class="row mb-3">
            <label class="col-sm-3 col-form-label fw-bold">เบอร์โทรศัพท์</label>
            <div class="col-sm-9">
              <input type="tel" name="mem_phone" class="form-control" pattern="[0-9]{10}" maxlength="10" value="<?php echo e($row_member['mem_phone']); ?>" required>
            </div>
          </div>

          <div class="row mb-3">
            <label class="col-sm-3 col-form-label fw-bold">ที่อยู่</label>
            <div class="col-sm-9">
              <textarea name="mem_address" class="form-control" rows="3"><?php echo e($row_member['mem_address']); ?></textarea>
            </div>
          </div>
        </div>

        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">ยกเลิก</button>
          <button type="submit" class="btn btn-primary px-4 shadow-sm"><i class="fas fa-save me-1"></i> บันทึกข้อมูล</button>
        </div>
      </form>
    </div>
  </div>
</div>
