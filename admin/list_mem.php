<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['0', '1']);

$menu = 'member';
include(__DIR__ . '/../includes/header.php');

$sys = bms_get_system_config($condb);
$sys_common_teacher    = (int)$sys['st_max_amount_common_teacher'];
$sys_common_officer    = (int)$sys['st_max_amount_common_officer'];
$sys_emergency         = (int)$sys['st_max_amount_emergency'];
$sys_min_stock_savings = (int)$sys['st_min_stock_savings'];
$sys_max_stock_savings = (int)$sys['st_max_stock_savings'];

$members = bms_fetch_all(
    $condb,
    'SELECT mem_id, mem_name, mem_address, mem_phone, mem_status, mem_username, mem_amount_stock, mem_stock_savings, mem_common_credit, mem_emergency_credit, mem_register_date
     FROM member
     ORDER BY mem_status ASC, mem_register_date DESC'
);

$isAdmin       = bms_is_admin();
$currentUserId = (string)$_SESSION['mem_id'];
?>
    <section class="content mt-2">
      <div class="container-fluid">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0">
                    <i class="fas fa-users me-1"></i> รายการสมาชิกทั้งหมด
                </h5>
                <button type="button" class="btn btn-light btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="fa fa-plus"></i> เพิ่มสมาชิกใหม่
                </button>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table id="tableSearch" class="table table-bordered table-hover table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center text-nowrap">ลำดับ</th>
                                <th class="text-center text-nowrap">ชื่อ-นามสกุล</th>
                                <th class="text-center text-nowrap">เบอร์โทร</th>
                                <th class="text-center text-nowrap">สถานะ</th>
                                <th class="text-center text-nowrap">จำนวนเงินหุ้น</th>
                                <th class="text-center text-nowrap">เงินออมหุ้น/เดือน</th>
                                <th class="text-center text-nowrap">วงเงินสามัญ</th>
                                <th class="text-center text-nowrap">วงเงินฉุกเฉิน</th>
                                <th class="text-center text-nowrap">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $i = 1; foreach ($members as $row):
                            $rowStatus = (string)$row['mem_status'];
                            $canEdit   = $isAdmin || $rowStatus !== '0';
                            $canDelete = $isAdmin && ($row['mem_id'] !== $currentUserId);
                            $modalKey  = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$row['mem_id']);
                        ?>
                            <tr>
                                <td class="text-center text-nowrap"><?php echo $i++; ?></td>
                                <td class="text-nowrap"><?php echo e($row['mem_name']); ?></td>
                                <td class="text-start text-nowrap"><?php echo e($row['mem_phone']); ?></td>
                                <td class="text-start text-nowrap"><?php echo bms_role_badge($row['mem_status']); ?></td>
                                <td class="text-end text-nowrap"><?php echo number_format((int)$row['mem_amount_stock']); ?></td>
                                <td class="text-end text-nowrap"><?php echo number_format((int)$row['mem_stock_savings']); ?></td>
                                <td class="text-end text-nowrap"><?php echo number_format((int)$row['mem_common_credit']); ?></td>
                                <td class="text-end text-nowrap"><?php echo number_format((int)$row['mem_emergency_credit']); ?></td>
                                <td class="text-center text-nowrap">
                                    <div class="btn-group" role="group">
                                        <?php if ($canEdit): ?>
                                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?php echo e($modalKey); ?>" title="แก้ไข">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                        <form action="member_db.php" method="POST" class="d-inline js-delete-member-form" data-member-name="<?php echo e($row['mem_name']); ?>">
                                            <?php echo bms_csrf_field(); ?>
                                            <input type="hidden" name="member" value="del">
                                            <input type="hidden" name="mem_id" value="<?php echo e($row['mem_id']); ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="ลบ">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        <?php if (!$canEdit && !$canDelete): ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </div>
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

    <div class="modal fade" id="addModal" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <form action="member_db.php" method="POST">
            <?php echo bms_csrf_field(); ?>
            <input type="hidden" name="member" value="add">

            <div class="modal-header bg-success text-white">
              <h5 class="modal-title"><i class="fas fa-user-plus"></i> เพิ่มสมาชิกใหม่</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">ระดับการใช้งาน</label>
                <div class="col-sm-9">
                  <select class="form-select" name="mem_status" required>
                    <option value="" selected disabled>-- กรุณาเลือก --</option>
                    <?php if ($isAdmin): ?>
                        <option value="0">ผู้ดูแลระบบ (Admin)</option>
                    <?php endif; ?>
                    <option value="1">พนักงานคีย์ข้อมูล</option>
                    <option value="2">ครู</option>
                    <option value="3">เจ้าหน้าที่</option>
                  </select>
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">ชื่อผู้ใช้งาน (Username)</label>
                <div class="col-sm-9">
                  <input type="text" class="form-control" name="mem_username" maxlength="20" required placeholder="ใช้สำหรับ Login">
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">ชื่อ-นามสกุล</label>
                <div class="col-sm-9">
                  <input type="text" class="form-control" name="mem_name" maxlength="80" required placeholder="นาย/นาง/นางสาว...">
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">เลขบัตรประชาชน</label>
                <div class="col-sm-9">
                  <input type="text" class="form-control" name="mem_id" pattern="[0-9]{13}" maxlength="13" required placeholder="เลข 13 หลัก">
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">รหัสผ่านเริ่มต้น</label>
                <div class="col-sm-9">
                  <input type="password" class="form-control" name="mem_password" autocomplete="new-password" required placeholder="กำหนดรหัสผ่าน">
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">เบอร์โทรศัพท์</label>
                <div class="col-sm-9">
                  <input type="tel" name="mem_phone" class="form-control" pattern="[0-9]{10}" maxlength="10" required placeholder="เลข 10 หลัก">
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">ที่อยู่</label>
                <div class="col-sm-9">
                  <textarea name="mem_address" class="form-control" rows="2"></textarea>
                </div>
              </div>
              <hr>
              <h6 class="text-primary fw-bold">วงเงินกู้ / เงินออมหุ้น (อิงตามการตั้งค่าใน ตั้งค่าระบบ)</h6>
              <div class="row mb-3">
                <div class="col-md-6">
                  <label class="form-label small">
                    เงินออมหุ้น/เดือน (บาท)
                    <?php if ($sys_min_stock_savings || $sys_max_stock_savings): ?>
                      <span class="text-muted small">
                        (ขั้นต่ำ <?php echo number_format($sys_min_stock_savings); ?> บาท
                        <?php if ($sys_max_stock_savings): ?>, สูงสุด <?php echo number_format($sys_max_stock_savings); ?> บาท<?php endif; ?>)
                      </span>
                    <?php endif; ?>
                  </label>
                  <input
                    type="number"
                    class="form-control"
                    id="add_stock_savings"
                    name="mem_stock_savings"
                    min="<?php echo $sys_min_stock_savings; ?>"
                    <?php if ($sys_max_stock_savings > 0): ?>
                      max="<?php echo $sys_max_stock_savings; ?>"
                    <?php endif; ?>
                    step="1"
                    value="<?php echo $sys_min_stock_savings > 0 ? $sys_min_stock_savings : 0; ?>"
                  >
                </div>
              </div>
              <div class="row mb-3">
                <div class="col-md-6">
                  <label class="form-label small">วงเงินกู้สามัญ (บาท)</label>
                  <input type="text" class="form-control bg-light" id="add_common_credit" readonly value="— เลือกระดับการใช้งานก่อน">
                </div>
                <div class="col-md-6">
                  <label class="form-label small">วงเงินกู้ฉุกเฉิน (บาท)</label>
                  <input type="text" class="form-control bg-light" id="add_emergency_credit" readonly value="— เลือกระดับการใช้งานก่อน">
                </div>
              </div>
            </div>

            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
              <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> บันทึกข้อมูล</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <?php foreach ($members as $row):
        if (!$isAdmin && (string)$row['mem_status'] === '0') {
            continue;
        }
        $modalKey = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$row['mem_id']);
    ?>
    <div class="modal fade" id="editModal<?php echo e($modalKey); ?>" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <form action="member_db.php" method="POST">
            <?php echo bms_csrf_field(); ?>
            <input type="hidden" name="member" value="edit">
            <input type="hidden" name="mem_id_old" value="<?php echo e($row['mem_id']); ?>">

            <div class="modal-header bg-warning">
              <h5 class="modal-title"><i class="fas fa-edit"></i> แก้ไขข้อมูล</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
               <div class="row mb-3">
                <label class="col-sm-3 col-form-label">ระดับการใช้งาน</label>
                <div class="col-sm-9">
                  <input type="hidden" class="js-edit-mem-status-value" value="<?php echo e($row['mem_status']); ?>">
                  <select class="form-select bg-light" disabled aria-label="ระดับการใช้งาน (อ่านอย่างเดียว)">
                    <?php if ($isAdmin): ?>
                        <option value="0" <?php echo ((string)$row['mem_status'] === '0') ? 'selected' : ''; ?>>ผู้ดูแลระบบ</option>
                    <?php endif; ?>
                    <option value="1" <?php echo ((string)$row['mem_status'] === '1') ? 'selected' : ''; ?>>พนักงานคีย์ข้อมูล</option>
                    <option value="2" <?php echo ((string)$row['mem_status'] === '2') ? 'selected' : ''; ?>>ครู</option>
                    <option value="3" <?php echo ((string)$row['mem_status'] === '3') ? 'selected' : ''; ?>>เจ้าหน้าที่</option>
                  </select>
                  <small class="text-muted">* ไม่สามารถแก้ไขได้จากหน้านี้</small>
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">Username</label>
                <div class="col-sm-9">
                  <input type="text" class="form-control" name="mem_username" maxlength="20" value="<?php echo e($row['mem_username']); ?>" required>
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">ชื่อ-นามสกุล</label>
                <div class="col-sm-9">
                  <input type="text" class="form-control" name="mem_name" maxlength="80" value="<?php echo e($row['mem_name']); ?>" required>
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">เลขบัตรประชาชน</label>
                <div class="col-sm-9">
                    <input type="text" class="form-control bg-light" value="<?php echo e($row['mem_id']); ?>" readonly>
                    <small class="text-muted">* เลขบัตรประชาชนไม่สามารถแก้ไขได้</small>
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">รหัสผ่านใหม่</label>
                <div class="col-sm-9">
                    <input type="password" class="form-control" name="mem_password_new" autocomplete="new-password" placeholder="เว้นว่างไว้หากไม่ต้องการเปลี่ยนรหัสผ่าน">
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">เบอร์โทรศัพท์</label>
                <div class="col-sm-9">
                  <input type="tel" name="mem_phone" class="form-control" pattern="[0-9]{10}" maxlength="10" value="<?php echo e($row['mem_phone']); ?>" required>
                </div>
              </div>
              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">ที่อยู่</label>
                <div class="col-sm-9">
                  <textarea class="form-control" name="mem_address" rows="2"><?php echo e($row['mem_address']); ?></textarea>
                </div>
              </div>

              <hr>
              <h6 class="text-primary fw-bold">วงเงินกู้ / เงินออมหุ้น (อิงตามการตั้งค่าใน ตั้งค่าระบบ)</h6>
              <div class="row mb-3">
                <div class="col-md-6">
                  <label class="form-label small">
                      เงินออมหุ้น/เดือน (บาท)
                      <?php if ($sys_min_stock_savings || $sys_max_stock_savings): ?>
                        <span class="text-muted small">
                          (ขั้นต่ำ <?php echo number_format($sys_min_stock_savings); ?> บาท
                          <?php if ($sys_max_stock_savings): ?>, สูงสุด <?php echo number_format($sys_max_stock_savings); ?> บาท<?php endif; ?>)
                        </span>
                      <?php endif; ?>
                    </label>
                    <input
                      type="number"
                      class="form-control edit-stock-savings"
                      name="mem_stock_savings"
                      min="<?php echo $sys_min_stock_savings; ?>"
                      <?php if ($sys_max_stock_savings > 0): ?>
                        max="<?php echo $sys_max_stock_savings; ?>"
                      <?php endif; ?>
                      step="1"
                      value="<?php echo (int)$row['mem_stock_savings']; ?>"
                    >
                 </div>
                 <div class="col-md-6">
                   <label class="form-label small">จำนวนเงินหุ้น (บาท)</label>
                   <input
                     type="number"
                     class="form-control edit-amount-stock bg-light"
                     min="0"
                     step="1"
                     value="<?php echo (int)$row['mem_amount_stock']; ?>"
                     readonly
                     tabindex="-1"
                   >
                 </div>
              </div>
              <div class="row mb-3">
                 <div class="col-md-6">
                    <label class="form-label small">วงเงินกู้สามัญ (บาท) <span class="edit-max-common-hint text-muted small"></span></label>
                    <input type="number" class="form-control edit-common-credit bg-light" min="0" value="<?php echo (int)$row['mem_common_credit']; ?>" readonly tabindex="-1">
                 </div>
                 <div class="col-md-6">
                    <label class="form-label small">วงเงินกู้ฉุกเฉิน (บาท) <span class="edit-max-emergency-hint text-muted small"></span></label>
                    <input type="number" class="form-control edit-emergency-credit bg-light" min="0" value="<?php echo (int)$row['mem_emergency_credit']; ?>" readonly tabindex="-1">
                 </div>
              </div>
            </div>

            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
              <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกการแก้ไข</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php endforeach; ?>

<script>
(function() {
  var sysCommonTeacher = <?php echo $sys_common_teacher; ?>;
  var sysCommonOfficer = <?php echo $sys_common_officer; ?>;
  var sysEmergency     = <?php echo $sys_emergency; ?>;
  var sysMinStock      = <?php echo $sys_min_stock_savings; ?>;
  var sysMaxStock      = <?php echo $sys_max_stock_savings; ?>;

  var sel         = document.querySelector('#addModal select[name="mem_status"]');
  var commonEl    = document.getElementById('add_common_credit');
  var emergencyEl = document.getElementById('add_emergency_credit');
  var stockEl     = document.getElementById('add_stock_savings');

  function fmt(n) { return n.toLocaleString('th-TH'); }

  function updateAddCreditsAndStock() {
    var v = sel ? sel.value : '';
    if (v === '') {
      commonEl.value = '— เลือกระดับการใช้งานก่อน';
      emergencyEl.value = '— เลือกระดับการใช้งานก่อน';
    } else if (v === '0' || v === '1') {
      commonEl.value = '0 (ไม่ใช้วงเงินกู้)';
      emergencyEl.value = '0 (ไม่ใช้วงเงินกู้)';
    } else if (v === '2') {
      commonEl.value = fmt(sysCommonTeacher);
      emergencyEl.value = fmt(sysEmergency);
    } else if (v === '3') {
      commonEl.value = fmt(sysCommonOfficer);
      emergencyEl.value = fmt(sysEmergency);
    } else {
      commonEl.value = '0';
      emergencyEl.value = '0';
    }

    if (!stockEl) return;
    if (v === '0' || v === '1') {
      stockEl.value = 0;
      stockEl.readOnly = true;
      stockEl.classList.add('bg-light');
      stockEl.removeAttribute('min');
      stockEl.removeAttribute('max');
    } else {
      stockEl.readOnly = false;
      stockEl.classList.remove('bg-light');
      if (sysMinStock >= 0) stockEl.min = sysMinStock;
      else stockEl.removeAttribute('min');
      if (sysMaxStock > 0) stockEl.max = sysMaxStock;
      else stockEl.removeAttribute('max');
      if (!stockEl.value || parseInt(stockEl.value, 10) < sysMinStock) {
        stockEl.value = sysMinStock > 0 ? sysMinStock : 0;
      }
    }
  }

  if (sel) sel.addEventListener('change', updateAddCreditsAndStock);
  var addModalEl = document.getElementById('addModal');
  if (addModalEl) addModalEl.addEventListener('show.bs.modal', updateAddCreditsAndStock);

  document.querySelectorAll('.modal').forEach(function(modal) {
    var commonInp     = modal.querySelector('.edit-common-credit');
    var emergencyInp  = modal.querySelector('.edit-emergency-credit');
    var stockInp      = modal.querySelector('.edit-stock-savings');
    var commonHint    = modal.querySelector('.edit-max-common-hint');
    var emergencyHint = modal.querySelector('.edit-max-emergency-hint');
    if (!commonInp || !emergencyInp) return;

    function memStatusVal() {
      var h = modal.querySelector('.js-edit-mem-status-value');
      return h ? h.value : '';
    }

    function toggleEditStockSavingsOnly() {
      var v = memStatusVal();
      if (commonHint) commonHint.textContent = '(อ่านอย่างเดียว)';
      if (emergencyHint) emergencyHint.textContent = '(อ่านอย่างเดียว)';
      if (!stockInp) return;
      if (v === '0' || v === '1') {
        stockInp.value = 0;
        stockInp.readOnly = true;
        stockInp.classList.add('bg-light');
        stockInp.removeAttribute('min');
        stockInp.removeAttribute('max');
      } else {
        stockInp.readOnly = false;
        stockInp.classList.remove('bg-light');
        if (sysMinStock >= 0) stockInp.min = sysMinStock;
        else stockInp.removeAttribute('min');
        if (sysMaxStock > 0) stockInp.max = sysMaxStock;
        else stockInp.removeAttribute('max');
        var sv = parseInt(stockInp.value, 10);
        if (isNaN(sv) || sv < sysMinStock) {
          stockInp.value = sysMinStock > 0 ? sysMinStock : 0;
        } else if (sysMaxStock > 0 && sv > sysMaxStock) {
          stockInp.value = sysMaxStock;
        }
      }
    }
    modal.addEventListener('show.bs.modal', toggleEditStockSavingsOnly);
  });

  document.addEventListener('submit', function(e) {
    var form = e.target;
    if (form && form.classList && form.classList.contains('js-delete-member-form')) {
      var name = form.getAttribute('data-member-name') || '';
      if (!confirm('ต้องการลบข้อมูล ' + name + ' ใช่หรือไม่?')) {
        e.preventDefault();
      }
    }
  });
})();

window.DATATABLE_DEFAULT_ORDER = [[0, "asc"]];
window.DATATABLE_COLUMN_DEFS = [{ "type": "num", "targets": 0 }];
</script>
<?php include(__DIR__ . '/../includes/footer.php'); ?>
