<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['2', '3']);

$menu = 'borrow';
include(__DIR__ . '/../includes/header.php');

$mem_id = (string)$_SESSION['mem_id'];
$member = bms_fetch_one(
    $condb,
    'SELECT mem_name, mem_common_credit, mem_emergency_credit, mem_amount_stock, mem_status FROM member WHERE mem_id = ? LIMIT 1',
    's',
    [$mem_id]
);
if ($member === null) {
    bms_destroy_session();
    bms_redirect('../login.php');
}

$sys            = bms_get_system_config($condb);
$guarantor_list = bms_fetch_all(
    $condb,
    'SELECT mem_id, mem_name, mem_status FROM member WHERE mem_status IN (2, 3) AND mem_id != ? ORDER BY mem_name ASC',
    's',
    [$mem_id]
);

$active_loans = [];
foreach ([1, 2] as $loan_type) {
    $row_active = bms_fetch_one(
        $condb,
        'SELECT r.br_id, r.br_amount, r.br_months_pay,
                COUNT(CASE WHEN b.bw_status = 0 THEN 1 END) AS unpaid_count,
                COUNT(CASE WHEN b.bw_status = 1 THEN 1 END) AS paid_count
         FROM borrow_request r
         INNER JOIN borrowing b ON r.br_id = b.br_id
         WHERE r.mem_id = ? AND r.br_type = ? AND r.br_status = 1
         GROUP BY r.br_id, r.br_amount, r.br_months_pay
         HAVING unpaid_count > 0
         ORDER BY r.br_id DESC
         LIMIT 1',
        'si',
        [$mem_id, $loan_type]
    );
    if ($row_active !== null) {
        $mpa = max(1, (int)$row_active['br_months_pay']);
        $row_active['remaining_principal'] = (int)round(((float)$row_active['br_amount'] / (float)$mpa) * (float)$row_active['unpaid_count']);
        $active_loans[$loan_type] = $row_active;
    }
}

$errMessages = [
    'active_loan'      => 'ไม่สามารถยื่นคำขอกู้ประเภทนี้ได้ เนื่องจากยังมีสัญญาที่ค้างชำระอยู่ กรุณาเลือก <strong>กู้เพิ่ม</strong> หากต้องการเริ่มสัญญาใหม่และรวมยอด',
    'invalid_reset'    => 'ข้อมูลสัญญาเดิมสำหรับการกู้เพิ่มไม่ถูกต้อง หรือไม่มีงวดค้างชำระ',
    'over_limit'       => 'จำนวนเงินกู้เกินวงเงินสูงสุดที่ระบบกำหนด',
    'over_months'      => 'จำนวนงวดผ่อนชำระเกินระยะเวลาสูงสุดที่ระบบกำหนด',
    'bad_guarantor'    => 'ข้อมูลผู้ค้ำประกันไม่ถูกต้อง กรุณาเลือกผู้ค้ำประกัน 2 ท่านที่แตกต่างกัน',
    'low_stock'        => 'จำนวนเงินหุ้นสะสมไม่เพียงพอต่อวงเงินกู้ที่ร้องขอ',
    'low_reset_amount' => 'วงเงินที่กู้ใหม่ต้องมากกว่ายอดหนี้คงเหลือเดิม',
    'pending_exists'   => 'คุณมีคำขอกู้ประเภทนี้ที่กำลังรอพิจารณาอยู่แล้ว กรุณารอผลการพิจารณาก่อนยื่นใหม่',
    'csrf'             => 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณายื่นคำขอใหม่อีกครั้ง',
    '1'                => 'ไม่สามารถบันทึกคำขอกู้ได้ กรุณาตรวจสอบข้อมูลแล้วลองใหม่อีกครั้ง',
];
$errCode = (string)($_GET['err'] ?? ($_GET['error'] ?? ''));
$errHtml = $errMessages[$errCode] ?? '';
$maxCommonUser = bms_get_max_credit($sys, $member['mem_status'], 1);
?>

<section class="content">
  <div class="container-fluid py-2">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-9 col-xl-8">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-primary text-white py-3">
            <h5 class="mb-0"><i class="fas fa-hand-holding-usd me-2"></i> ยื่นคำขอกู้เงิน</h5>
          </div>
            <div class="card-body p-3 p-md-4">
            <div class="alert alert-light border mb-3">
              <strong>ผู้ขอกู้:</strong> <?php echo e($member['mem_name']); ?>
              &nbsp;|&nbsp; วงเงินสามัญ: <?php echo number_format((int)$member['mem_common_credit']); ?> บาท
              &nbsp;|&nbsp; วงเงินฉุกเฉิน: <?php echo number_format((int)$member['mem_emergency_credit']); ?> บาท
              &nbsp;|&nbsp; จำนวนเงินหุ้น: <?php echo number_format((int)$member['mem_amount_stock']); ?> บาท
            </div>

            <?php if (!empty($active_loans)): ?>
            <div class="alert alert-warning border-warning mb-3">
              <div class="d-flex align-items-start gap-2">
                <i class="fas fa-exclamation-triangle text-warning mt-1"></i>
                <div>
                  <strong>สัญญาเงินกู้ที่ยังค้างชำระ:</strong>
                  <?php foreach ($active_loans as $type => $loan): ?>
                  <div class="mt-1">
                    <span class="badge <?php echo ((int)$type === 1) ? 'bg-primary' : 'bg-warning text-dark'; ?>">
                      <?php echo ((int)$type === 1) ? 'สามัญ' : 'ฉุกเฉิน'; ?>
                    </span>
                    สัญญาเลขที่ <strong>#<?php echo (int)$loan['br_id']; ?></strong>
                    &nbsp;|&nbsp; วงเงิน <?php echo number_format((float)$loan['br_amount']); ?> บาท
                    &nbsp;|&nbsp; เหลืออีก <strong><?php echo (int)$loan['unpaid_count']; ?></strong>
                    / <?php echo (int)$loan['br_months_pay']; ?> งวด
                  </div>
                  <?php endforeach; ?>
                  <div class="mt-2 small text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    การยื่นคำขอกู้ซ้ำประเภทเดิมต้องเลือก <strong>กู้เพิ่ม</strong> — งวดที่เหลือจะถูกยกเลิกและคำนวณงวดใหม่เมื่อผู้ดูแลระบบอนุมัติคำขอใหม่
                  </div>
                </div>
              </div>
            </div>
            <?php endif; ?>

            <?php if ($errHtml !== ''): ?>
            <div class="alert alert-danger mb-3">
              <i class="fas fa-ban me-1"></i> <?php echo $errHtml; ?>
            </div>
            <?php endif; ?>

            <form action="request_save.php" method="POST" id="formBorrow">
              <?php echo bms_csrf_field(); ?>
              <input type="hidden" name="br_is_reset" id="br_is_reset" value="0">
              <input type="hidden" name="br_reset_br_id" id="br_reset_br_id" value="">

              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">ประเภทเงินกู้</label>
                <div class="col-sm-9">
                  <select class="form-select" name="br_type" id="br_type" required>
                    <option value="" selected disabled>-- เลือก --</option>
                    <option value="1">เงินกู้สามัญ</option>
                    <option value="2">เงินกู้ฉุกเฉิน</option>
                  </select>
                </div>
              </div>

              <div id="loan_details" style="display:none;">
                <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">วงเงินกู้ (บาท)</label>
                  <div class="col-sm-9 col-md-6">
                    <input type="number" class="form-control" id="amt_common" name="br_amount_common" min="1" max="<?php echo $maxCommonUser; ?>" style="display:none;" placeholder="สูงสุด <?php echo number_format($maxCommonUser); ?> บาท">
                    <input type="number" class="form-control" id="amt_emergency" name="br_amount_emergency" min="1" max="<?php echo (int)$sys['st_max_amount_emergency']; ?>" style="display:none;" placeholder="สูงสุด <?php echo number_format((int)$sys['st_max_amount_emergency']); ?>">
                  </div>
                </div>
                <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">งวดผ่อนชำระ (เดือน)</label>
                  <div class="col-sm-9 col-md-6">
                    <input
                      type="number"
                      class="form-control"
                      id="pay_common"
                      name="br_months_pay_common"
                      min="1"
                      max="<?php echo (int)$sys['st_max_months_common']; ?>"
                      style="display:none;"
                      placeholder="สูงสุด <?php echo (int)$sys['st_max_months_common']; ?> เดือน"
                    >
                    <input
                      type="number"
                      class="form-control"
                      id="pay_emergency"
                      name="br_months_pay_emergency"
                      min="1"
                      max="<?php echo (int)$sys['st_max_months_emergency']; ?>"
                      style="display:none;"
                      placeholder="สูงสุด <?php echo (int)$sys['st_max_months_emergency']; ?> เดือน"
                    >
                  </div>
                </div>
              </div>

              <div id="reset_section" style="display:none;" class="mb-3">
                <div class="alert alert-danger border-danger py-3">
                  <div class="d-flex flex-wrap gap-2">
                    <i class="fas fa-sync-alt text-danger mt-1 fs-5"></i>
                    <div class="w-100">
                      <strong class="text-danger">คำเตือน: มีสัญญาเงินกู้ประเภทนี้ที่ยังค้างชำระ</strong>
                      <p class="mb-2 mt-1 small" id="reset_info_text"></p>

                      <div id="reset_calc_section" class="p-2 mb-2 bg-white rounded border border-danger small" style="display:none;">
                        <div class="d-flex justify-content-between mb-1">
                          <span>วงเงินกู้ใหม่:</span>
                          <strong id="calc_new_amt">0 บาท</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1 text-danger">
                          <span>หักยอดหนี้คงเหลือเดิม:</span>
                          <strong id="calc_old_bal">0 บาท</strong>
                        </div>
                        <hr class="my-1">
                        <div class="d-flex justify-content-between text-success">
                          <span>ยอดเงินที่คาดว่าจะได้รับจริง:</span>
                          <strong id="calc_receive_amt">0 บาท</strong>
                        </div>
                        <div id="calc_error" class="text-danger mt-1 fw-bold text-center" style="display:none;">
                          <i class="fas fa-exclamation-circle"></i> วงเงินที่กู้ใหม่ต้องมากกว่ายอดหนี้คงเหลือเดิม
                        </div>
                      </div>

                      <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="confirm_reset">
                        <label class="form-check-label fw-semibold text-danger" for="confirm_reset">
                          ฉันเข้าใจและยืนยันขอ <strong>กู้เพิ่ม</strong> (นำยอดเดิมมารวมและคำนวณงวดจ่ายใหม่ เมื่อผู้ดูแลระบบอนุมัติ)
                        </label>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">อัตราดอกเบี้ย (% ต่อปี)</label>
                <div class="col-sm-6 col-md-4">
                  <input type="number" class="form-control" value="<?php echo e($sys['st_interest']); ?>" step="0.01" min="0" readonly>
                  <small class="text-muted">(ตามระบบ)</small>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">การค้ำประกัน</label>
                <div class="col-sm-9">
                  <select class="form-select" name="guarantee_type" id="guarantee_type" required>
                    <option value="" selected disabled>-- เลือก --</option>
                    <option value="1">ใช้บุคคลค้ำประกัน</option>
                    <option value="2">ใช้หุ้นค้ำประกัน</option>
                  </select>
                </div>
              </div>

              <div id="guarantor_section" style="display:none;">
                <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">ผู้ค้ำคนที่ 1</label>
                  <div class="col-sm-9 position-relative">
                    <input type="text" class="form-control" id="guarantor_1_search" placeholder="พิมพ์ชื่อเพื่อค้นหา..." autocomplete="off">
                    <input type="hidden" name="guarantor_1_id" id="guarantor_1_id">
                    <div id="guarantor1Dropdown" class="list-group position-absolute w-100 shadow" style="display:none; max-height:200px; overflow-y:auto; z-index:10;"></div>
                  </div>
                </div>
                <div class="row mb-3">
                  <label class="col-sm-3 col-form-label">ผู้ค้ำคนที่ 2</label>
                  <div class="col-sm-9 position-relative">
                    <input type="text" class="form-control" id="guarantor_2_search" placeholder="พิมพ์ชื่อเพื่อค้นหา..." autocomplete="off">
                    <input type="hidden" name="guarantor_2_id" id="guarantor_2_id">
                    <div id="guarantor2Dropdown" class="list-group position-absolute w-100 shadow" style="display:none; max-height:200px; overflow-y:auto; z-index:10;"></div>
                  </div>
                </div>
                <p class="text-muted small">เมื่อยื่นคำขอแล้ว ผู้ค้ำทั้งสองจะต้องเข้าสู่ระบบเพื่ออนุมัติ/รับรองก่อนส่งให้เจ้าหน้าที่พิจารณา</p>
              </div>

              <div class="row mb-3">
                <label class="col-sm-3 col-form-label">เหตุผลการกู้</label>
                <div class="col-sm-9">
                  <textarea class="form-control" name="br_details" rows="3" required placeholder="ระบุเหตุผล/รายละเอียด..."></textarea>
                </div>
              </div>

              <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> ยื่นคำขอ</button>
                <a href="index.php" class="btn btn-outline-secondary">ยกเลิก</a>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
(function() {
  var guarantorList = <?php echo bms_json($guarantor_list); ?> || [];
  var memberStock = <?php echo (int)$member['mem_amount_stock']; ?>;
  var maxCommon = <?php echo $maxCommonUser; ?>;
  var activeLoansData = <?php echo bms_json($active_loans); ?>;

  function renderGuarantor(q, dropdown, idEl, searchEl, excludeId) {
    var list = guarantorList.filter(function(m) {
      if (excludeId && m.mem_id === excludeId) return false;
      if (!q) return true;
      return (m.mem_name && m.mem_name.toLowerCase().indexOf(q.toLowerCase()) !== -1) || (m.mem_id && m.mem_id.indexOf(q) !== -1);
    });
    dropdown.innerHTML = '';
    list.forEach(function(m) {
      var a = document.createElement('a');
      a.href = '#';
      a.className = 'list-group-item list-group-item-action';
      a.textContent = m.mem_name;
      a.onclick = function(e) {
        e.preventDefault();
        idEl.value = m.mem_id;
        searchEl.value = m.mem_name;
        dropdown.style.display = 'none';
      };
      dropdown.appendChild(a);
    });
    dropdown.style.display = list.length ? 'block' : 'none';
  }

  var brTypeEl = document.getElementById('br_type');
  if (brTypeEl) {
    brTypeEl.onchange = function() {
      var d = document.getElementById('loan_details');
      d.style.display = 'block';
      var v = this.value;
      document.getElementById('amt_common').style.display = v == '1' ? 'block' : 'none';
      document.getElementById('amt_emergency').style.display = v == '2' ? 'block' : 'none';
      document.getElementById('pay_common').style.display = v == '1' ? 'block' : 'none';
      document.getElementById('pay_emergency').style.display = v == '2' ? 'block' : 'none';
      document.getElementById('amt_common').required = v == '1';
      document.getElementById('amt_emergency').required = v == '2';
      document.getElementById('pay_common').required = v == '1';
      document.getElementById('pay_emergency').required = v == '2';
      if (v == '1') { document.getElementById('amt_common').max = maxCommon; }

      var activeLoan = (activeLoansData && activeLoansData[v]) ? activeLoansData[v] : null;
      var resetSection = document.getElementById('reset_section');
      var brIsReset = document.getElementById('br_is_reset');
      var brResetBrId = document.getElementById('br_reset_br_id');
      var confirmReset = document.getElementById('confirm_reset');
      var resetCalcSection = document.getElementById('reset_calc_section');
      var infoEl = document.getElementById('reset_info_text');

      if (activeLoan) {
        var typeName = v == '1' ? 'เงินกู้สามัญ' : 'เงินกู้ฉุกเฉิน';
        infoEl.textContent = 'สัญญา' + typeName + ' เลขที่ #' + activeLoan.br_id + ' ยังเหลืออีก ' + activeLoan.unpaid_count + '/' + activeLoan.br_months_pay + ' งวด (ยอดหนี้คงเหลือ ' + Number(activeLoan.remaining_principal).toLocaleString('th-TH') + ' บาท)';
        resetSection.style.display = 'block';
        if (resetCalcSection) resetCalcSection.style.display = 'block';
        brIsReset.value = '1';
        brResetBrId.value = activeLoan.br_id;
        if (confirmReset) confirmReset.checked = false;
        updateResetCalc();
      } else {
        resetSection.style.display = 'none';
        if (resetCalcSection) resetCalcSection.style.display = 'none';
        brIsReset.value = '0';
        brResetBrId.value = '';
        if (confirmReset) confirmReset.checked = false;
      }
    };
  }

  function updateResetCalc() {
    var bType = document.getElementById('br_type').value;
    if (!bType || !activeLoansData[bType]) return;

    var activeLoan = activeLoansData[bType];
    var oldBal = parseFloat(activeLoan.remaining_principal || 0);
    var newAmtInput = (bType == '1') ? document.getElementById('amt_common') : document.getElementById('amt_emergency');
    var newAmt = parseFloat(newAmtInput.value || 0);

    document.getElementById('calc_new_amt').innerText = newAmt.toLocaleString('th-TH') + ' บาท';
    document.getElementById('calc_old_bal').innerText = oldBal.toLocaleString('th-TH') + ' บาท';

    var recvAmt = newAmt - oldBal;
    var recvEl = document.getElementById('calc_receive_amt');
    var errEl = document.getElementById('calc_error');
    var confirmReset = document.getElementById('confirm_reset');

    if (newAmt > 0 && newAmt <= oldBal) {
      recvEl.innerText = '0 บาท';
      recvEl.className = 'text-danger';
      errEl.style.display = 'block';
      confirmReset.checked = false;
      confirmReset.disabled = true;
    } else {
      recvEl.innerText = (recvAmt > 0 ? recvAmt : 0).toLocaleString('th-TH') + ' บาท';
      recvEl.className = 'text-success';
      errEl.style.display = 'none';
      confirmReset.disabled = false;
    }
  }

  var amtComm = document.getElementById('amt_common');
  var amtEmer = document.getElementById('amt_emergency');
  if (amtComm) amtComm.addEventListener('input', updateResetCalc);
  if (amtEmer) amtEmer.addEventListener('input', updateResetCalc);

  var guarTypeEl = document.getElementById('guarantee_type');
  if (guarTypeEl) {
    guarTypeEl.onchange = function() {
      document.getElementById('guarantor_section').style.display = this.value == '1' ? 'block' : 'none';
    };
  }

  [1, 2].forEach(function(num) {
    var otherNum = num === 1 ? 2 : 1;
    var search = document.getElementById('guarantor_' + num + '_search');
    var drop = document.getElementById('guarantor' + num + 'Dropdown');
    var idEl = document.getElementById('guarantor_' + num + '_id');
    var otherIdEl = document.getElementById('guarantor_' + otherNum + '_id');
    if (!search || !drop) return;
    search.onfocus = function() { renderGuarantor(search.value, drop, idEl, search, otherIdEl ? otherIdEl.value : ''); };
    search.oninput = function() { idEl.value = ''; renderGuarantor(search.value, drop, idEl, search, otherIdEl ? otherIdEl.value : ''); };
    drop.onmousedown = function(e) { e.preventDefault(); };
    search.onblur = function() { setTimeout(function() { drop.style.display = 'none'; }, 200); };
  });

  var form = document.getElementById('formBorrow');
  if (form) {
    form.addEventListener('submit', function(e) {
      var brIsResetVal = document.getElementById('br_is_reset').value;
      var bType = document.getElementById('br_type').value;
      var amount = (bType === '1')
        ? parseFloat(document.getElementById('amt_common').value || '0')
        : (bType === '2' ? parseFloat(document.getElementById('amt_emergency').value || '0') : 0);

      if (brIsResetVal == '1') {
        var confirmReset = document.getElementById('confirm_reset');
        var activeLoan = activeLoansData[bType];
        var oldBal = activeLoan ? parseFloat(activeLoan.remaining_principal || 0) : 0;

        if (amount <= oldBal) {
          alert('ไม่สามารถบันทึกคำขอได้ เนื่องจากวงเงินที่กู้ใหม่ต้องมากกว่ายอดหนี้คงเหลือเดิม');
          e.preventDefault();
          return false;
        }
        if (!confirmReset || !confirmReset.checked) {
          alert('กรุณายืนยันการกู้เพิ่มก่อนดำเนินการต่อ\n(ติ๊กเครื่องหมายยืนยันในกล่องแจ้งเตือนสีแดง)');
          e.preventDefault();
          return false;
        }
      }

      var gType = document.getElementById('guarantee_type').value;
      if (gType === '1') {
        var g1Id = document.getElementById('guarantor_1_id').value;
        var g2Id = document.getElementById('guarantor_2_id').value;
        if (!g1Id || !g2Id) {
          alert('กรุณาเลือกผู้ค้ำประกันให้ครบทั้ง 2 คนจากรายชื่อที่ค้นพบ');
          e.preventDefault();
          return false;
        }
        if (g1Id === g2Id) {
          alert('ผู้ค้ำคนที่ 1 และ ผู้ค้ำคนที่ 2 ต้องไม่เป็นบุคคลเดียวกัน');
          e.preventDefault();
          return false;
        }
      }

      if (gType === '2') {
        if (memberStock <= 0) {
          alert('ไม่สามารถใช้หุ้นค้ำประกันได้ เนื่องจากยังไม่มีจำนวนเงินหุ้นสะสม');
          e.preventDefault();
          return false;
        }
        if (amount <= 0 || isNaN(amount)) {
          alert('กรุณากรอกวงเงินกู้ให้ถูกต้องก่อน');
          e.preventDefault();
          return false;
        }
        if (amount > memberStock) {
          alert('วงเงินที่จะกู้ต้องไม่มากกว่าจำนวนเงินหุ้น (' + memberStock.toLocaleString() + ' บาท)');
          e.preventDefault();
          return false;
        }
      }
    });
  }
})();
</script>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
