        </div>
    </div>
</div>

<footer class="bg-white text-center text-lg-start border-top mt-auto py-3">
  <div class="text-center text-secondary">
    Copyright &copy; <?php echo date('Y'); ?>
    <span class="text-primary fw-bold">BPCC Borrow Money System</span>. All rights reserved.
  </div>
</footer>

<?php
if (isset($condb) && $condb instanceof mysqli) {
    mysqli_close($condb);
}
?>

<!-- Toast แจ้งเตือนมุมขวาบน -->
<div class="position-fixed top-0 end-0 p-3 bms-toast-wrap" style="z-index: 1080; pointer-events: none;">
  <div id="statusToast" class="toast bg-success text-white border-0 shadow-sm" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex align-items-center">
      <div class="toast-body d-flex align-items-center gap-2" id="statusToastMessage"></div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>

<script src="../assets/plugins/datatables/js/jquery-3.5.1.js"></script>
<script src="../assets/plugins/bootstrap-5/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/datatables/js/jquery.dataTables.min.js"></script>
<script src="../assets/plugins/datatables/js/dataTables.bootstrap5.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const sidebarToggle = document.getElementById('sidebarCollapse');
    const sidebarClose  = document.getElementById('sidebarClose');
    const sidebar       = document.getElementById('sidebar');
    const overlay       = document.getElementById('sidebarOverlay');
    const isMobileOrTablet = () => window.innerWidth < 992;

    function closeMobileSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('active');
        if (overlay) overlay.classList.remove('show');
        document.body.classList.remove('sidebar-open');
    }

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            const willActivate = !sidebar.classList.contains('active');
            sidebar.classList.toggle('active');
            if (isMobileOrTablet()) {
                if (overlay) overlay.classList.toggle('show', willActivate);
                document.body.classList.toggle('sidebar-open', willActivate);
            }
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', closeMobileSidebar);
    }
    if (overlay) {
        overlay.addEventListener('click', closeMobileSidebar);
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && isMobileOrTablet() && sidebar && sidebar.classList.contains('active')) {
            closeMobileSidebar();
        }
    });
    window.addEventListener('resize', function() {
        if (!isMobileOrTablet()) {
            if (overlay) overlay.classList.remove('show');
            document.body.classList.remove('sidebar-open');
        } else if (sidebar && !sidebar.classList.contains('active')) {
            if (overlay) overlay.classList.remove('show');
            document.body.classList.remove('sidebar-open');
        }
    });
    var profileModalEl = document.getElementById('profileModal');
    if (profileModalEl) {
        profileModalEl.addEventListener('show.bs.modal', function() {
            if (isMobileOrTablet()) closeMobileSidebar();
        });
    }

    if (window.jQuery && $.fn.DataTable && $('#tableSearch').length) {
        var dtOrder = (typeof window.DATATABLE_DEFAULT_ORDER !== 'undefined')
            ? window.DATATABLE_DEFAULT_ORDER
            : (typeof window.MUSTPAY_ORDER !== 'undefined')
                ? window.MUSTPAY_ORDER
                : [[0, "desc"]];
        var dtOpts = {
            "autoWidth": false,
            "order": dtOrder,
            "pageLength": 25,
            "lengthMenu": [[25, 50, 100, -1], [25, 50, 100, "All"]],
            "language": {
                "search": "ค้นหา:",
                "lengthMenu": "แสดง _MENU_ รายการ",
                "info": "แสดง _START_ ถึง _END_ จาก _TOTAL_ รายการ",
                "paginate": {
                    "first": "หน้าแรก",
                    "last": "หน้าสุดท้าย",
                    "next": "ถัดไป",
                    "previous": "ก่อนหน้า"
                },
                "zeroRecords": "ไม่พบข้อมูล",
                "emptyTable": "ไม่มีข้อมูลในตาราง",
                "infoEmpty": "ไม่มีข้อมูลแสดง",
                "infoFiltered": "(กรองจากทั้งหมด _MAX_ รายการ)"
            }
        };
        if (typeof window.DATATABLE_COLUMN_DEFS !== 'undefined') {
            dtOpts.columnDefs = window.DATATABLE_COLUMN_DEFS;
        }
        $('#tableSearch').DataTable(dtOpts);
    }
});
</script>

<?php
$toastMessage = null;
$toastIsError = false;

$successAlerts = [
    'save_ok'   => 'บันทึกข้อมูลสำเร็จ',
    'mem_add'   => 'เพิ่มข้อมูลสมาชิกสำเร็จ',
    'mem_edit'  => 'แก้ไขข้อมูลสมาชิกสำเร็จ',
    'mem_editp' => 'แก้ไขข้อมูลส่วนตัวสำเร็จ',
    'mem_del'   => 'ลบข้อมูลสมาชิกสำเร็จ',
    'approved'  => 'อนุมัติคำขอกู้และสร้างตารางงวดเรียบร้อย',
    'rejected'  => 'บันทึกผลการไม่อนุมัติเรียบร้อย',
    'done'      => 'บันทึกการทำรายการสำเร็จ',
];

$errorSubMessages = [
    'duplicate'       => 'เลขบัตรประชาชนหรือชื่อผู้ใช้งานนี้มีอยู่ในระบบแล้ว',
    'csrf'            => 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง',
    'already'         => 'รายการนี้ถูกดำเนินการไปแล้ว',
    'has_loans'       => 'ไม่สามารถลบสมาชิกที่มีประวัติคำขอกู้หรือเป็นผู้ค้ำประกันได้',
    'self_delete'     => 'ไม่สามารถลบบัญชีของตนเองได้',
    'forbidden'       => 'คุณไม่มีสิทธิ์ดำเนินการในรายการนี้',
    'invalid_file'    => 'ไฟล์รูปภาพไม่ถูกต้อง (รองรับ PNG, JPG, WEBP ขนาดไม่เกิน 2MB)',
    'invalid'         => 'ข้อมูลที่ส่งมาไม่ถูกต้องหรือไม่ครบถ้วน',
    'no_select'       => 'กรุณาเลือกรายการที่ต้องการดำเนินการ',
    'guarantor_wait'  => 'ยังไม่สามารถอนุมัติได้ เนื่องจากผู้ค้ำประกันยังรับรองไม่ครบ',
    'low_stock'       => 'จำนวนเงินหุ้นสะสมไม่เพียงพอต่อวงเงินกู้',
    'active_loan'     => 'ยังมีสัญญากู้ประเภทนี้ที่ค้างชำระอยู่',
    'invalid_reset'   => 'ข้อมูลสัญญากู้เดิมสำหรับการกู้เพิ่มไม่ถูกต้อง',
];

foreach ($successAlerts as $key => $msg) {
    if (isset($_GET[$key])) {
        $toastMessage = $msg;
        $toastIsError = false;
        break;
    }
}

if ($toastMessage === null && (isset($_GET['error']) || isset($_GET['err']))) {
    $toastIsError = true;
    $code = (string)($_GET['error'] ?? $_GET['err'] ?? '');
    $toastMessage = $errorSubMessages[$code] ?? 'เกิดข้อผิดพลาด โปรดลองใหม่อีกครั้ง';
}

if ($toastMessage !== null):
    $bgClasses = $toastIsError ? ['bg-danger', 'text-white', 'text-bg-danger'] : ['bg-success', 'text-white', 'text-bg-success'];
    $iconClass = $toastIsError ? 'fas fa-times-circle' : 'fas fa-check-circle';
?>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var toastEl = document.getElementById('statusToast');
            var bodyEl  = document.getElementById('statusToastMessage');
            if (!toastEl || !bodyEl || typeof bootstrap === 'undefined') return;

            toastEl.classList.remove('bg-success', 'bg-danger', 'text-white', 'text-bg-success', 'text-bg-danger');
            <?php echo bms_json($bgClasses); ?>.forEach(function(cls) { toastEl.classList.add(cls); });

            bodyEl.textContent = '';
            var icon = document.createElement('i');
            icon.className = <?php echo bms_json($iconClass); ?>;
            bodyEl.appendChild(icon);
            bodyEl.appendChild(document.createTextNode(' ' + <?php echo bms_json($toastMessage); ?>));

            var toast = new bootstrap.Toast(toastEl, { delay: 3500 });
            toast.show();
        });
    </script>
<?php endif; ?>

</body>
</html>
