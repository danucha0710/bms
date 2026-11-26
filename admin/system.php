<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['0']);

$menu = 'system';
include(__DIR__ . '/../includes/header.php');

$value = bms_get_system_config($condb, true);
$logoFile = basename((string)($value['st_logo'] ?? ''));
?>

    <section class="content">
      <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-12">

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="card-title m-0"><i class="fas fa-cogs me-1"></i> ตั้งค่าระบบ</h5>
                    </div>

                    <div class="card-body">
                        <form action="system_db.php" method="POST" enctype="multipart/form-data">
                            <?php echo bms_csrf_field(); ?>
                            <input type="hidden" name="system" value="setting">

                            <h6 class="text-primary border-bottom pb-2 mb-3">1. กำหนดวงเงินกู้สูงสุด</h6>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">เงินกู้สามัญ (ครู)</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" step="1" name="st_max_amount_common_teacher" value="<?php echo e((int)$value['st_max_amount_common_teacher']); ?>" required>
                                        <span class="input-group-text">บาท</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">เงินกู้สามัญ (เจ้าหน้าที่)</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" step="1" name="st_max_amount_common_officer" value="<?php echo e((int)$value['st_max_amount_common_officer']); ?>" required>
                                        <span class="input-group-text">บาท</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">เงินกู้ฉุกเฉิน</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" step="1" name="st_max_amount_emergency" value="<?php echo e((int)$value['st_max_amount_emergency']); ?>" required>
                                        <span class="input-group-text">บาท</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">เงินออมหุ้นขั้นต่ำ</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" step="1" name="st_min_stock_savings" value="<?php echo e((int)$value['st_min_stock_savings']); ?>">
                                        <span class="input-group-text">บาท</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">เงินออมหุ้นสูงสุด</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" step="1" name="st_max_stock_savings" value="<?php echo e((int)$value['st_max_stock_savings']); ?>">
                                        <span class="input-group-text">บาท</span>
                                    </div>
                                </div>
                            </div>

                            <h6 class="text-primary border-bottom pb-2 mb-3 mt-4">2. จำนวนเงินต้น</h6>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">สำหรับครู</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" step="1" name="st_amount_cost_teacher" value="<?php echo e((int)$value['st_amount_cost_teacher']); ?>" required>
                                        <span class="input-group-text">บาท</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">สำหรับเจ้าหน้าที่</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" step="1" name="st_amount_cost_officer" value="<?php echo e((int)$value['st_amount_cost_officer']); ?>" required>
                                        <span class="input-group-text">บาท</span>
                                    </div>
                                </div>
                            </div>

                            <h6 class="text-primary border-bottom pb-2 mb-3 mt-4">3. ระยะเวลาผ่อนชำระสูงสุด</h6>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">เงินกู้สามัญ</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="1" step="1" name="st_max_months_common" value="<?php echo e(max(1, (int)$value['st_max_months_common'])); ?>" required>
                                        <span class="input-group-text">งวด (เดือน)</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">เงินกู้ฉุกเฉิน</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="1" step="1" name="st_max_months_emergency" value="<?php echo e(max(1, (int)$value['st_max_months_emergency'])); ?>" required>
                                        <span class="input-group-text">งวด (เดือน)</span>
                                    </div>
                                </div>
                            </div>

                            <h6 class="text-primary border-bottom pb-2 mb-3 mt-4">4. อัตราดอกเบี้ยและหุ้น</h6>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">อัตราดอกเบี้ยต่อปี</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" max="100" step="0.01" name="st_interest" value="<?php echo e($value['st_interest']); ?>" required>
                                        <span class="input-group-text bg-warning text-dark">% ต่อปี</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">ราคาหุ้น</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" step="0.01" name="st_stock_price" value="<?php echo e($value['st_stock_price']); ?>" required>
                                        <span class="input-group-text">บาท/หุ้น</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">เงินปันผล</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" max="100" step="0.01" name="st_dividend_rate" value="<?php echo e($value['st_dividend_rate']); ?>" required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">เงินเฉลี่ยคืน</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="0" max="100" step="0.01" name="st_average_return_rate" value="<?php echo e($value['st_average_return_rate']); ?>" required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>

                            <h6 class="text-primary border-bottom pb-2 mb-3 mt-4">5. การตั้งค่าข้อมูลพื้นฐานหน่วยงาน</h6>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">รูปภาพโลโก้</label>
                                <div class="col-sm-8 col-lg-6">
                                    <?php if ($logoFile !== '' && is_file(__DIR__ . '/../assets/images/' . $logoFile)): ?>
                                        <div class="mb-2">
                                            <img src="../assets/images/<?php echo e($logoFile); ?>" alt="Logo" style="max-height: 80px;" class="border rounded p-1">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control" name="st_logo" accept="image/png, image/jpeg, image/webp">
                                    <small class="text-muted">* รองรับไฟล์ PNG, JPG, WEBP ขนาดไม่เกิน 2MB (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)</small>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">ชื่อหน่วยงาน</label>
                                <div class="col-sm-8 col-lg-6">
                                    <input type="text" class="form-control" name="st_org_name" maxlength="255" value="<?php echo e($value['st_org_name']); ?>">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">ชื่อประธาน</label>
                                <div class="col-sm-8 col-lg-6">
                                    <input type="text" class="form-control" name="st_president_name" maxlength="255" value="<?php echo e($value['st_president_name']); ?>">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">ชื่อเจ้าหน้าที่การเงิน</label>
                                <div class="col-sm-8 col-lg-6">
                                    <input type="text" class="form-control" name="st_finance_name" maxlength="255" value="<?php echo e($value['st_finance_name']); ?>">
                                </div>
                            </div>

                            <h6 class="text-primary border-bottom pb-2 mb-3 mt-4">6. การตั้งค่าอื่นๆ</h6>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">ตัดรอบชำระเงินทุกวันที่</label>
                                <div class="col-sm-8 col-md-5 col-lg-4">
                                    <div class="input-group">
                                        <input type="number" class="form-control" min="1" max="31" step="1" name="st_dateline" value="<?php echo e((int)$value['st_dateline']); ?>" required>
                                        <span class="input-group-text">ของเดือน</span>
                                    </div>
                                    <small class="text-muted">* หากระบุ 31 ระบบจะปัดเป็นวันสุดท้ายของเดือนนั้นๆ</small>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-4 col-form-label">การรับรองจากผู้ค้ำประกัน</label>
                                <div class="col-sm-8 col-lg-6 d-flex align-items-center">
                                    <div class="form-check form-switch fs-5">
                                        <input class="form-check-input" type="checkbox" id="st_guarantor_active" name="st_guarantor_active" value="1" <?php echo ((int)$value['st_guarantor_active'] === 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label ms-2 fs-6 mt-1" for="st_guarantor_active">เปิดใช้งาน (ผู้ค้ำต้องกดยืนยัน)</label>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col-12 text-center">
                                    <button type="submit" class="btn btn-success px-5" onclick="return confirm('ยืนยันการบันทึกการตั้งค่า?');">
                                        <i class="fas fa-save"></i> บันทึกการตั้งค่า
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
      </div>
    </section>
<?php include(__DIR__ . '/../includes/footer.php'); ?>
