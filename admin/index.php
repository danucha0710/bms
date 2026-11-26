<?php
require_once __DIR__ . '/../includes/bootstrap.php';
bms_require_role(['0', '1']);

$menu = 'index';
include(__DIR__ . '/../includes/header.php');

$waitRow  = bms_fetch_one($condb, 'SELECT COUNT(*) AS total FROM borrow_request WHERE br_status = 0');
$cnt_wait = (int)($waitRow['total'] ?? 0);

$memRow  = bms_fetch_one($condb, 'SELECT COUNT(*) AS total FROM member');
$cnt_mem = (int)($memRow['total'] ?? 0);

$moneyRow  = bms_fetch_one($condb, 'SELECT COALESCE(SUM(br_amount), 0) AS total FROM borrow_request WHERE br_status = 1');
$sum_money = (float)($moneyRow['total'] ?? 0);

$firstDueRow = bms_fetch_one($condb, 'SELECT MIN(bw_date_pay) AS first_due FROM borrowing WHERE bw_status = 0');
$cnt_due = 0;
if ($firstDueRow && !empty($firstDueRow['first_due'])) {
    $ym = date('Y-m', strtotime((string)$firstDueRow['first_due']));
    $dueRow = bms_fetch_one(
        $condb,
        "SELECT COUNT(*) AS total FROM borrowing WHERE bw_status = 0 AND DATE_FORMAT(bw_date_pay, '%Y-%m') = ?",
        's',
        [$ym]
    );
    $cnt_due = (int)($dueRow['total'] ?? 0);
}

$chart7_labels = [];
$chart7_values = [];
$date_map      = [];
$rowsLast7 = bms_fetch_all(
    $condb,
    'SELECT DATE(br_date_request) AS d, COUNT(*) AS c
     FROM borrow_request
     WHERE br_date_request >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(br_date_request)'
);
foreach ($rowsLast7 as $r) {
    $date_map[$r['d']] = (int)$r['c'];
}
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $chart7_labels[] = date('d/m', strtotime($d));
    $chart7_values[] = $date_map[$d] ?? 0;
}

$chartM_labels = [];
$chartM_values = [];
$month_map     = [];
$startMonth    = date('Y-m-01', strtotime('-5 months'));
$rowsMonth = bms_fetch_all(
    $condb,
    "SELECT DATE_FORMAT(br_date_approve, '%Y-%m') AS ym, COALESCE(SUM(br_amount), 0) AS total
     FROM borrow_request
     WHERE br_status = 1 AND br_date_approve >= ?
     GROUP BY DATE_FORMAT(br_date_approve, '%Y-%m')
     ORDER BY ym",
    's',
    [$startMonth]
);
foreach ($rowsMonth as $r) {
    $month_map[$r['ym']] = (float)$r['total'];
}
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-{$i} months"));
    $chartM_labels[] = date('m/Y', strtotime($ym . '-01'));
    $chartM_values[] = $month_map[$ym] ?? 0;
}
?>

<section class="content">
  <div class="container-fluid">
    <div class="row g-3 mb-4">
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body d-flex align-items-center justify-content-between gap-3">
            <div class="bms-stat-icon bg-warning bg-opacity-25 text-warning">
              <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <div class="text-end">
              <p class="text-muted small mb-1">รอพิจารณาอนุมัติ</p>
              <h4 class="mb-0 text-warning fw-bold"><?php echo number_format($cnt_wait); ?> รายการ</h4>
            </div>
          </div>
          <div class="card-footer bg-transparent border-top py-2">
            <small class="text-muted"><span class="text-danger fw-bold">Action:</span> รีบดำเนินการตรวจสอบ</small>
          </div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body d-flex align-items-center justify-content-between gap-3">
            <div class="bms-stat-icon bg-primary bg-opacity-10 text-primary">
              <i class="fas fa-users"></i>
            </div>
            <div class="text-end">
              <p class="text-muted small mb-1">สมาชิกทั้งหมด</p>
              <h4 class="mb-0 fw-bold"><?php echo number_format($cnt_mem); ?> คน</h4>
            </div>
          </div>
          <div class="card-footer bg-transparent border-top py-2">
            <small class="text-muted">ข้อมูลล่าสุด ณ วันนี้</small>
          </div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body d-flex align-items-center justify-content-between gap-3">
            <div class="bms-stat-icon bg-success bg-opacity-10 text-success">
              <i class="fas fa-coins"></i>
            </div>
            <div class="text-end">
              <p class="text-muted small mb-1">ยอดปล่อยกู้รวม</p>
              <h4 class="mb-0 fw-bold text-success"><?php echo number_format($sum_money); ?></h4>
            </div>
          </div>
          <div class="card-footer bg-transparent border-top py-2">
            <small class="text-muted">บาท (เฉพาะที่อนุมัติแล้ว)</small>
          </div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body d-flex align-items-center justify-content-between gap-3">
            <div class="bms-stat-icon bg-info bg-opacity-10 text-info">
              <i class="fas fa-hand-holding-usd"></i>
            </div>
            <div class="text-end">
              <p class="text-muted small mb-1">งวดรอชำระเดือนนี้</p>
              <h4 class="mb-0 fw-bold text-info"><?php echo number_format($cnt_due); ?> รายการ</h4>
            </div>
          </div>
          <div class="card-footer bg-transparent border-top py-2">
            <small class="text-muted">ติดตามการชำระเงิน</small>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-12 col-lg-6 mb-4">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold"><i class="fas fa-chart-bar text-primary me-2"></i>สถิติการขอกู้ (7 วันย้อนหลัง)</h6>
          </div>
          <div class="card-body">
            <div class="bms-chart-wrap">
              <canvas id="chart-bars"></canvas>
            </div>
          </div>
          <div class="card-footer bg-transparent border-top py-2 text-muted small">
            <i class="fas fa-history me-1"></i> จำนวนคำขอกู้ต่อวัน 7 วันที่ผ่านมา
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-6 mb-4">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold"><i class="fas fa-chart-line text-success me-2"></i>แนวโน้มยอดเงินกู้ (รายเดือน)</h6>
          </div>
          <div class="card-body">
            <div class="bms-chart-wrap">
              <canvas id="chart-line"></canvas>
            </div>
          </div>
          <div class="card-footer bg-transparent border-top py-2 text-muted small">
            <i class="fas fa-chart-line me-1"></i> ยอดปล่อยกู้รวมรายเดือน (6 เดือนย้อนหลัง)
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="../assets/js/plugins/chartjs.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  if (typeof Chart === 'undefined') return;

  var ctxBar = document.getElementById('chart-bars').getContext('2d');
  new Chart(ctxBar, {
    type: 'bar',
    data: {
      labels: <?php echo bms_json($chart7_labels); ?>,
      datasets: [{
        label: 'จำนวนคำขอกู้',
        data: <?php echo bms_json($chart7_values); ?>,
        backgroundColor: 'rgba(13, 110, 253, 0.7)',
        borderColor: 'rgba(13, 110, 253, 1)',
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          ticks: { precision: 0 }
        }
      }
    }
  });

  var ctxLine = document.getElementById('chart-line').getContext('2d');
  new Chart(ctxLine, {
    type: 'line',
    data: {
      labels: <?php echo bms_json($chartM_labels); ?>,
      datasets: [{
        label: 'ยอดปล่อยกู้ (บาท)',
        data: <?php echo bms_json($chartM_values); ?>,
        borderColor: 'rgba(25, 135, 84, 1)',
        backgroundColor: 'rgba(25, 135, 84, 0.2)',
        borderWidth: 2,
        fill: true,
        tension: 0.3
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true
        }
      }
    }
  });
});
</script>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
