<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['0', '1']);

$menu = 'approve';
include(__DIR__ . '/../includes/header.php');

$br_id = (int)($_GET['br_id'] ?? 0);
if ($br_id <= 0) {
    bms_redirect('borrow_request.php?error=invalid');
}

$value = bms_fetch_one(
    $condb,
    'SELECT br.*, m.mem_name, m.mem_status, m.mem_amount_stock, m.mem_common_credit, m.mem_emergency_credit,
            g1.mem_name AS guarantor1_name,
            g2.mem_name AS guarantor2_name
     FROM borrow_request br
     INNER JOIN member m ON br.mem_id = m.mem_id
     LEFT JOIN member g1 ON br.guarantor_1_id = g1.mem_id
     LEFT JOIN member g2 ON br.guarantor_2_id = g2.mem_id
     WHERE br.br_id = ? LIMIT 1',
    'i',
    [$br_id]
);

if (!$value) {
    bms_redirect('borrow_request.php?error=invalid');
}

$row_system       = bms_get_system_config($condb);
$isAdmin          = bms_is_admin();
$isPending        = ((int)$value['br_status'] === 0);
$canEditFields    = $isAdmin && $isPending;
$brType           = (int)$value['br_type'];
$gType            = (int)$value['guarantee_type'];
$max_amount       = bms_get_max_credit($row_system, $value['mem_status'], $brType);
$max_months       = ($brType === 1) ? max(1, (int)$row_system['st_max_months_common']) : max(1, (int)$row_system['st_max_months_emergency']);
$display_interest = ($value['br_interest_rate'] !== '' && $value['br_interest_rate'] !== null)
    ? $value['br_interest_rate']
    : $row_system['st_interest'];

$guarantor_active   = (int)$row_system['st_guarantor_active'];
$g1_approve         = (int)($value['guarantor_1_approve'] ?? 0);
$g2_approve         = (int)($value['guarantor_2_approve'] ?? 0);
$both_guarantors_ok = ($gType === 1) ? (($g1_approve === 1 && $g2_approve === 1) || $guarantor_active === 0) : true;
$memStock           = (int)$value['mem_amount_stock'];
$stockOk            = ($gType === 2) ? ($memStock > 0 && $memStock >= (int)$value['br_amount']) : true;
$canApproveUi       = ($gType === 1) ? $both_guarantors_ok : $stockOk;
?>

<section class="content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">

        <div class="card shadow-sm border-0">
          <div class="card-header bg-secondary text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="card-title m-0">
                <i class="fas fa-clipboard-check me-1"></i> พิจารณาคำขอกู้ (เลขที่คำขอ: <?php echo (int)$value['br_id']; ?>)
            </h5>
            <a href="borrow_request.php" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> ย้อนกลับ</a>
          </div>

          <div class="card-body">
            <form action="borrow_db.php" method="POST" id="approveForm" onsubmit="return validateApproveForm(this);">
              <?php echo bms_csrf_field(); ?>
              <input type="hidden" name="borrow" value="approve">
              <input type="hidden" name="br_id" value="<?php echo (int)$value['br_id']; ?>">

              <h6 class="text-primary border-bottom pb-2 mb-3">ข้อมูลผู้ขอกู้</h6>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label fw-bold">ชื่อ-นามสกุล</label>
                <div class="col-sm-9">
                  <input type="text" class="form-control-plaintext" value="<?php echo e($value['mem_name']); ?>" readonly>
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label fw-bold">ประเภทเงินกู้</label>
                <div class="col-sm-9 d-flex flex-wrap align-items-center gap-2">
                   <span class="badge <?php echo ($brType === 1) ? 'bg-primary' : 'bg-danger'; ?> fs-6">
                       <?php echo e(bms_loan_type_name($brType)); ?>
                   </span>
                   <?php
                   $predBr     = isset($value['br_reset_br_id']) ? (int)$value['br_reset_br_id'] : 0;
                   $isResetRow = isset($value['br_is_reset']) ? (int)$value['br_is_reset'] : 0;
                   if ($isResetRow === 1 && $predBr > 0): ?>
                   <span class="badge bg-info text-dark fs-6">
                       <i class="fas fa-sync-alt me-1"></i> สัญญาเดิมถูกรีเซ็ต
                   </span>
                   <span class="text-muted small">(สัญญาใหม่ #<?php echo $predBr; ?>)</span>
                   <?php elseif ($predBr > 0 && $isResetRow === 0): ?>
                   <span class="badge bg-warning text-dark fs-6">
                       <i class="fas fa-sync-alt me-1"></i> กู้แทนสัญญาเดิม
                   </span>
                   <span class="text-muted small">(ยกเลิกงวดที่เหลือของสัญญา #<?php echo $predBr; ?> เมื่ออนุมัติ)</span>
                   <?php endif; ?>
                </div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">จำนวนเงินที่ขอกู้</label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="br_amount"
                            min="1"
                            max="<?php echo $max_amount; ?>"
                            value="<?php echo e((int)$value['br_amount']); ?>"
                            <?php echo $canEditFields ? 'required' : 'readonly'; ?>>
                        <span class="input-group-text">บาท</span>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">ระยะเวลาผ่อนชำระ</label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="br_months_pay"
                            min="1"
                            max="<?php echo $max_months; ?>"
                            value="<?php echo e((int)$value['br_months_pay']); ?>"
                            <?php echo $canEditFields ? 'required' : 'readonly'; ?>>
                        <span class="input-group-text">เดือน</span>
                    </div>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-3 col-form-label fw-bold">อัตราดอกเบี้ย</label>
                <div class="col-sm-6 col-md-4">
                  <div class="input-group">
                    <input type="number" class="form-control" name="br_interest_rate" id="br_interest_rate" value="<?php echo e($display_interest); ?>" step="0.01" min="0" max="100" <?php echo $canEditFields ? '' : 'readonly'; ?>>
                    <span class="input-group-text">% ต่อปี</span>
                  </div>
                </div>
              </div>

              <h6 class="text-primary border-bottom pb-2 mb-3 mt-4">ข้อมูลหลักประกัน</h6>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label fw-bold">รูปแบบการค้ำประกัน</label>
                <div class="col-sm-9">
                  <input type="text" class="form-control-plaintext" value="<?php echo e(bms_guarantee_type_name($gType)); ?>" readonly>
                </div>
              </div>

              <?php if ($gType === 1): ?>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label fw-bold">ผู้ค้ำประกัน</label>
                <div class="col-sm-9">
                  <?php if ($guarantor_active === 0): ?>
                  <div class="alert alert-info py-2 px-3 mb-2">
                      <i class="fas fa-info-circle"></i> ระบบปิดการรับรองจากผู้ค้ำประกัน (สามารถอนุมัติได้ทันที)
                  </div>
                  <?php endif; ?>
                  <ul class="list-group">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                      <span>1. <?php echo !empty($value['guarantor1_name']) ? e($value['guarantor1_name']) : '-'; ?></span>
                      <?php echo bms_guarantor_status_badge($g1_approve); ?>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                      <span>2. <?php echo !empty($value['guarantor2_name']) ? e($value['guarantor2_name']) : '-'; ?></span>
                      <?php echo bms_guarantor_status_badge($g2_approve); ?>
                    </li>
                  </ul>
                  <?php if (!$both_guarantors_ok && $isPending): ?>
                  <p class="text-warning small mb-0 mt-2"><i class="fas fa-exclamation-triangle"></i> ระบบจะอนุมัติคำขอนี้ได้เมื่อผู้ค้ำทั้ง 2 คนกดอนุมัติแล้วเท่านั้น</p>
                  <?php endif; ?>
                </div>
              </div>
              <?php elseif ($gType === 2): ?>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label fw-bold">จำนวนเงินหุ้นสะสม</label>
                <div class="col-sm-9">
                  <div class="alert <?php echo $stockOk ? 'alert-success' : 'alert-danger'; ?> py-2 px-3 mb-0">
                    หุ้นสะสมปัจจุบัน: <strong><?php echo number_format($memStock); ?> บาท</strong>
                    / ยอดที่ขอกู้: <strong><?php echo number_format((int)$value['br_amount']); ?> บาท</strong>
                    <?php if (!$stockOk): ?>
                      <div class="small mt-1"><i class="fas fa-exclamation-triangle"></i> จำนวนเงินหุ้นสะสมไม่เพียงพอต่อวงเงินกู้ที่ร้องขอ</div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <?php endif; ?>

              <div class="row mb-3">
                <label class="col-sm-3 col-form-label fw-bold">เหตุผลการกู้</label>
                <div class="col-sm-9">
                  <textarea class="form-control bg-light" rows="3" readonly><?php echo e($value['br_details']); ?></textarea>
                </div>
              </div>

              <?php if ($isPending): ?>
                  <?php if ($isAdmin): ?>
                  <div class="alert alert-warning mt-4">
                    <h5 class="alert-heading"><i class="fas fa-gavel"></i> ส่วนการพิจารณาอนุมัติ</h5>
                    <hr>

                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label fw-bold">ผลการพิจารณา</label>
                        <div class="col-sm-9">
                            <div class="btn-group" role="group">
                                <input type="radio" class="btn-check" name="br_status" id="status_approve" value="1" onchange="toggleReason(1)" <?php echo !$canApproveUi ? 'disabled' : ''; ?> required>
                                <label class="btn btn-outline-success <?php echo !$canApproveUi ? 'disabled' : ''; ?>" for="status_approve">
                                    <i class="fas fa-check-circle"></i> อนุมัติ
                                </label>

                                <input type="radio" class="btn-check" name="br_status" id="status_reject" value="2" onchange="toggleReason(2)">
                                <label class="btn btn-outline-danger" for="status_reject">
                                    <i class="fas fa-times-circle"></i> ไม่อนุมัติ
                                </label>
                            </div>
                            <?php if ($gType === 1 && !$both_guarantors_ok): ?>
                            <p class="text-muted small mb-0 mt-1">ปุ่มอนุมัติจะเปิดเมื่อผู้ค้ำทั้ง 2 คนกดอนุมัติแล้ว</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="reject_options" style="display:none;">
                        <div class="row mb-3">
                            <label class="col-sm-3 col-form-label fw-bold text-danger">เหตุผลที่ไม่อนุมัติ</label>
                            <div class="col-sm-9">
                                <textarea class="form-control" name="br_respond" id="reject_reason" rows="3" placeholder="กรุณาระบุเหตุผลที่ไม่อนุมัติ (บังคับ)"></textarea>
                                <small class="text-danger d-block mt-1">กรุณากรอกเหตุผลก่อนส่งผลพิจารณา</small>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-success px-5">
                            <i class="fas fa-save"></i> บันทึกผลการพิจารณา
                        </button>
                    </div>
                  </div>
                  <?php else: ?>
                  <div class="alert alert-info mt-4 mb-0">
                    <i class="fas fa-info-circle me-1"></i> คำขอนี้อยู่ระหว่างรอผู้ดูแลระบบ (Admin) พิจารณาอนุมัติ
                  </div>
                  <?php endif; ?>
              <?php else: ?>
                  <div class="alert <?php echo ((int)$value['br_status'] === 1) ? 'alert-success' : 'alert-danger'; ?> mt-4">
                    <h5 class="alert-heading">
                        <i class="fas <?php echo ((int)$value['br_status'] === 1) ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                        ผลการพิจารณา: <?php echo ((int)$value['br_status'] === 1) ? 'อนุมัติ' : 'ไม่อนุมัติ'; ?>
                    </h5>
                    <hr>
                    <?php if ((int)$value['br_status'] === 1): ?>
                        <p class="mb-0"><strong>อัตราดอกเบี้ย:</strong> <?php echo e($value['br_interest_rate']); ?>% ต่อปี</p>
                    <?php else: ?>
                        <p class="mb-0"><strong>เหตุผล:</strong> <?php echo e($value['br_respond']); ?></p>
                    <?php endif; ?>
                  </div>
              <?php endif; ?>

            </form>
          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<script>
function validateApproveForm() {
    var statusReject = document.getElementById('status_reject');
    var reasonEl = document.getElementById('reject_reason');
    if (statusReject && statusReject.checked && reasonEl) {
        var reason = (reasonEl.value || '').trim();
        if (reason === '') {
            alert('กรุณาระบุเหตุผลที่ไม่อนุมัติก่อนส่งผลพิจารณา');
            reasonEl.focus();
            return false;
        }
    }
    return confirm('ยืนยันผลการพิจารณา?');
}
function toggleReason(status) {
    const rejectDiv = document.getElementById('reject_options');
    const reasonInput = document.getElementById('reject_reason');
    if (!rejectDiv || !reasonInput) return;

    if (status == 1) {
        rejectDiv.style.display = 'none';
        reasonInput.required = false;
        reasonInput.value = '';
    } else {
        rejectDiv.style.display = 'block';
        reasonInput.required = true;
    }
}
</script>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
