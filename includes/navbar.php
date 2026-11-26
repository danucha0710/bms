<?php
$menu = $menu ?? '';
$memName   = (string)($_SESSION['mem_name'] ?? '');
$memStatus = (string)($_SESSION['mem_status'] ?? '');
?>
<nav class="navbar navbar-light bg-white shadow-sm border-bottom sticky-top">
  <div class="container-fluid flex-nowrap gap-2">

    <div class="d-flex align-items-center gap-2 min-w-0">
      <button type="button" id="sidebarCollapse" class="btn btn-light border text-secondary flex-shrink-0" aria-label="Toggle Sidebar">
        <i class="fas fa-bars"></i>
      </button>

      <a class="nav-link px-2 py-1 text-nowrap <?php echo ($menu === 'index') ? 'active fw-bold text-primary' : 'text-secondary'; ?>" href="index.php">
        <i class="fas fa-home me-1"></i><span class="d-none d-sm-inline">หน้าแรก</span>
      </a>
    </div>

    <div class="d-flex align-items-center gap-2 ms-auto min-w-0">
      <?php echo bms_role_badge($memStatus); ?>
      <a href="#" class="text-decoration-none text-secondary small d-inline-flex align-items-center min-w-0" data-bs-toggle="modal" data-bs-target="#profileModal" title="แก้ไขข้อมูลส่วนตัว">
        <span class="d-none d-md-inline me-1">ยินดีต้อนรับ:</span>
        <strong class="text-dark text-truncate bms-navbar-user"><?php echo e($memName); ?></strong>
      </a>
    </div>

  </div>
</nav>
