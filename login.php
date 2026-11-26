<?php
require_once __DIR__ . '/includes/bootstrap.php';

bms_start_session();

$memId  = (string)($_SESSION['mem_id'] ?? '');
$status = isset($_SESSION['mem_status']) ? (string)$_SESSION['mem_status'] : '';
if ($memId !== '' && in_array($status, ['0', '1', '2', '3'], true)) {
    bms_redirect(bms_home_url($status, true));
}

$orgName = 'BPCC Borrow Money System';
$logoSrc = 'assets/img/bpcc_logo.png';

try {
    require_once __DIR__ . '/config/condb.php';
    $sys = bms_get_system_config($condb);
    if (!empty($sys['st_org_name'])) {
        $orgName = (string)$sys['st_org_name'];
    }
    $logoFile = basename((string)($sys['st_logo'] ?? ''));
    if ($logoFile !== '' && is_file(__DIR__ . '/assets/images/' . $logoFile)) {
        $logoSrc = 'assets/images/' . $logoFile;
    }
} catch (Throwable $e) {
    error_log('Login page config load error: ' . $e->getMessage());
}

$errCode  = isset($_GET['err']) ? (string)$_GET['err'] : '';
$alertMsg = '';
$alertCls = 'alert-danger';

if ($errCode === 'invalid') {
    $alertMsg = 'ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง';
} elseif ($errCode === 'empty') {
    $alertMsg = 'กรุณากรอกชื่อผู้ใช้งานและรหัสผ่านให้ครบถ้วน';
} elseif ($errCode === 'csrf') {
    $alertMsg = 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณาลองเข้าสู่ระบบใหม่อีกครั้ง';
} elseif ($errCode === 'rate_limit') {
    $alertMsg = 'พยายามเข้าสู่ระบบผิดเกินกำหนด กรุณารอสักครู่แล้วลองใหม่อีกครั้ง';
} elseif ($errCode === 'duplicate') {
    $alertMsg = 'พบข้อมูลผู้ใช้งานซ้ำในระบบ กรุณาติดต่อผู้ดูแลระบบ';
} elseif (!empty($_GET['relogin'])) {
    $alertMsg = 'ข้อมูลบัญชีมีการเปลี่ยนแปลง กรุณาเข้าสู่ระบบใหม่อีกครั้ง';
    $alertCls = 'alert-info';
} elseif (!empty($_GET['logout'])) {
    $alertMsg = 'ออกจากระบบเรียบร้อยแล้ว';
    $alertCls = 'alert-success';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e($orgName); ?> | เข้าสู่ระบบ</title>
  <link rel="icon" type="image/png" sizes="76x76" href="<?php echo e($logoSrc); ?>">
  <link rel="stylesheet" href="assets/plugins/bootstrap-5/bootstrap.min.css">
  <link rel="stylesheet" href="assets/plugins/fontawesome-free/css/all.min.css">
  <style>
    body {
        background-color: #f4f6f9;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Kanit', 'Sarabun', 'Segoe UI', Tahoma, sans-serif;
        margin: 0;
        padding: 16px;
    }
    .login-card {
        width: 100%;
        max-width: 420px;
        border-radius: 15px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        background-color: #ffffff;
        padding: 32px;
    }
    .login-logo {
        width: 110px;
        height: auto;
        margin-bottom: 16px;
    }
    .input-group-text {
        background-color: #f8f9fa;
        border-right: none;
        color: #0d6efd;
    }
    .form-control {
        border-left: none;
    }
    .form-control:focus {
        box-shadow: none;
        border-color: #dee2e6;
    }
    .btn-primary {
        background-color: #0d6efd;
        border: none;
        padding: 12px;
    }
    @media (max-width: 575.98px) {
        .login-card {
            padding: 24px 20px;
            border-radius: 12px;
        }
        .login-logo {
            width: 90px;
            margin-bottom: 12px;
        }
        .form-control {
            font-size: 1rem;
        }
    }
  </style>
</head>
<body>

  <div class="login-card">
    <div class="card-body text-center p-0">
      <img src="<?php echo e($logoSrc); ?>" class="login-logo" alt="Logo">
      <h4 class="mb-1 fw-bold text-dark">เข้าสู่ระบบ</h4>
      <p class="text-muted small mb-4"><?php echo e($orgName); ?></p>

      <?php if ($alertMsg !== ''): ?>
        <div class="alert <?php echo e($alertCls); ?> text-start small py-2 mb-3" role="alert">
          <?php echo e($alertMsg); ?>
        </div>
      <?php endif; ?>

      <form action="check_login.php" method="post" autocomplete="off">
        <?php echo bms_csrf_field(); ?>

        <div class="input-group mb-3">
            <span class="input-group-text"><i class="fas fa-user"></i></span>
            <input type="text" class="form-control" name="user_login" placeholder="ชื่อผู้ใช้งาน หรือ เลขบัตรประชาชน" required autofocus>
        </div>

        <div class="input-group mb-4">
          <span class="input-group-text"><i class="fas fa-lock"></i></span>
          <input type="password" class="form-control" name="mem_password" placeholder="รหัสผ่าน (Password)" required>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-primary btn-lg rounded-pill shadow-sm">
             <i class="fas fa-sign-in-alt me-1"></i> เข้าสู่ระบบ
          </button>
        </div>
      </form>

      <div class="mt-4 text-muted small">
          BPCC Borrow Money System &copy; <?php echo date('Y'); ?>
      </div>
    </div>
  </div>

  <script src="assets/plugins/bootstrap-5/bootstrap.bundle.min.js"></script>
</body>
</html>
