<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['0', '1']);
bms_require_csrf('list_mem.php');

$action = (string)($_POST['member'] ?? '');

if ($action === 'add') {
    $mem_status   = trim((string)($_POST['mem_status'] ?? ''));
    $mem_username = trim((string)($_POST['mem_username'] ?? ''));
    $mem_name     = trim((string)($_POST['mem_name'] ?? ''));
    $mem_id       = trim((string)($_POST['mem_id'] ?? ''));
    $mem_phone    = trim((string)($_POST['mem_phone'] ?? ''));
    $mem_address  = trim((string)($_POST['mem_address'] ?? ''));
    $password_raw = (string)($_POST['mem_password'] ?? '');

    if (!in_array($mem_status, ['0', '1', '2', '3'], true)) {
        bms_redirect('list_mem.php?error=invalid');
    }
    if (!bms_is_admin() && $mem_status === '0') {
        bms_redirect('list_mem.php?error=forbidden');
    }
    if (
        !preg_match('/^\d{13}$/', $mem_id)
        || !preg_match('/^\d{10}$/', $mem_phone)
        || $mem_username === '' || mb_strlen($mem_username) > 20
        || $mem_name === '' || mb_strlen($mem_name) > 80
    ) {
        bms_redirect('list_mem.php?error=invalid');
    }

    if ($password_raw === '') {
        $password_raw = $mem_phone;
    }
    $mem_password = password_hash($password_raw, PASSWORD_DEFAULT);

    $sys = bms_get_system_config($condb);
    if ($mem_status === '2') {
        $mem_common_credit    = (int)$sys['st_max_amount_common_teacher'];
        $mem_emergency_credit = (int)$sys['st_max_amount_emergency'];
    } elseif ($mem_status === '3') {
        $mem_common_credit    = (int)$sys['st_max_amount_common_officer'];
        $mem_emergency_credit = (int)$sys['st_max_amount_emergency'];
    } else {
        $mem_common_credit    = 0;
        $mem_emergency_credit = 0;
    }

    $min_stock = (int)$sys['st_min_stock_savings'];
    $max_stock = (int)$sys['st_max_stock_savings'];
    if ($mem_status === '0' || $mem_status === '1') {
        $mem_stock_savings = 0;
    } else {
        $mem_stock_savings = (int)($_POST['mem_stock_savings'] ?? 0);
        if ($mem_stock_savings < $min_stock) {
            $mem_stock_savings = $min_stock;
        }
        if ($max_stock > 0 && $mem_stock_savings > $max_stock) {
            $mem_stock_savings = $max_stock;
        }
        if ($mem_stock_savings < 0) {
            $mem_stock_savings = 0;
        }
    }

    $dup = bms_fetch_one(
        $condb,
        'SELECT mem_id FROM member WHERE mem_id = ? OR mem_username = ? LIMIT 1',
        'ss',
        [$mem_id, $mem_username]
    );
    if ($dup !== null) {
        bms_redirect('list_mem.php?error=duplicate');
    }

    $mem_register_date = date('Y-m-d H:i:s');
    $mem_status_int    = (int)$mem_status;
    $mem_amount_stock  = 0;

    bms_execute(
        $condb,
        'INSERT INTO member (
            mem_id, mem_username, mem_name, mem_address, mem_phone,
            mem_status, mem_password, mem_amount_stock, mem_stock_savings,
            mem_common_credit, mem_emergency_credit, mem_register_date
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        'sssssisiiiis',
        [
            $mem_id,
            $mem_username,
            $mem_name,
            $mem_address,
            $mem_phone,
            $mem_status_int,
            $mem_password,
            $mem_amount_stock,
            $mem_stock_savings,
            $mem_common_credit,
            $mem_emergency_credit,
            $mem_register_date,
        ]
    );

    bms_log($condb, (string)$_SESSION['mem_id'], 'เพิ่มสมาชิกใหม่: ' . $mem_id . ' (' . $mem_name . ')');
    bms_redirect('list_mem.php?mem_add=1');
}

if ($action === 'edit') {
    $mem_id_old   = trim((string)($_POST['mem_id_old'] ?? ''));
    $mem_username = trim((string)($_POST['mem_username'] ?? ''));
    $mem_name     = trim((string)($_POST['mem_name'] ?? ''));
    $mem_phone    = trim((string)($_POST['mem_phone'] ?? ''));
    $mem_address  = trim((string)($_POST['mem_address'] ?? ''));
    $new_pass     = (string)($_POST['mem_password_new'] ?? '');

    if ($mem_id_old === '') {
        bms_redirect('list_mem.php?error=invalid');
    }

    $row_cur = bms_fetch_one(
        $condb,
        'SELECT mem_status FROM member WHERE mem_id = ? LIMIT 1',
        's',
        [$mem_id_old]
    );
    if ($row_cur === null) {
        bms_redirect('list_mem.php?error=1');
    }

    $cur_status = (string)$row_cur['mem_status'];
    if (!bms_is_admin() && $cur_status === '0') {
        bms_redirect('list_mem.php?error=forbidden');
    }

    if (
        !preg_match('/^\d{10}$/', $mem_phone)
        || $mem_username === '' || mb_strlen($mem_username) > 20
        || $mem_name === '' || mb_strlen($mem_name) > 80
    ) {
        bms_redirect('list_mem.php?error=invalid');
    }

    $dup = bms_fetch_one(
        $condb,
        'SELECT mem_id FROM member WHERE mem_username = ? AND mem_id != ? LIMIT 1',
        'ss',
        [$mem_username, $mem_id_old]
    );
    if ($dup !== null) {
        bms_redirect('list_mem.php?error=duplicate');
    }

    $sys       = bms_get_system_config($condb);
    $min_stock = (int)$sys['st_min_stock_savings'];
    $max_stock = (int)$sys['st_max_stock_savings'];

    if ($cur_status === '0' || $cur_status === '1') {
        $mem_stock_savings = 0;
    } else {
        $mem_stock_savings = (int)($_POST['mem_stock_savings'] ?? 0);
        if ($mem_stock_savings < $min_stock) {
            $mem_stock_savings = $min_stock;
        }
        if ($max_stock > 0 && $mem_stock_savings > $max_stock) {
            $mem_stock_savings = $max_stock;
        }
        if ($mem_stock_savings < 0) {
            $mem_stock_savings = 0;
        }
    }

    if ($new_pass !== '') {
        $mem_password_new = password_hash($new_pass, PASSWORD_DEFAULT);
        bms_execute(
            $condb,
            'UPDATE member SET mem_username = ?, mem_name = ?, mem_phone = ?, mem_address = ?, mem_stock_savings = ?, mem_password = ? WHERE mem_id = ?',
            'ssssiss',
            [$mem_username, $mem_name, $mem_phone, $mem_address, $mem_stock_savings, $mem_password_new, $mem_id_old]
        );
    } else {
        bms_execute(
            $condb,
            'UPDATE member SET mem_username = ?, mem_name = ?, mem_phone = ?, mem_address = ?, mem_stock_savings = ? WHERE mem_id = ?',
            'ssssis',
            [$mem_username, $mem_name, $mem_phone, $mem_address, $mem_stock_savings, $mem_id_old]
        );
    }

    if ($mem_id_old === (string)$_SESSION['mem_id']) {
        $_SESSION['mem_name'] = $mem_name;
    }

    bms_log($condb, (string)$_SESSION['mem_id'], 'แก้ไขข้อมูลสมาชิก: ' . $mem_id_old . ' (' . $mem_name . ')');
    bms_redirect('list_mem.php?mem_edit=1');
}

if ($action === 'edit_profile') {
    $mem_id       = (string)$_SESSION['mem_id'];
    $mem_username = trim((string)($_POST['mem_username'] ?? ''));
    $mem_name     = trim((string)($_POST['mem_name'] ?? ''));
    $mem_phone    = trim((string)($_POST['mem_phone'] ?? ''));
    $mem_address  = trim((string)($_POST['mem_address'] ?? ''));
    $new_pass     = (string)($_POST['mem_password_new'] ?? '');

    if (
        !preg_match('/^\d{10}$/', $mem_phone)
        || $mem_username === '' || mb_strlen($mem_username) > 20
        || $mem_name === '' || mb_strlen($mem_name) > 80
    ) {
        bms_redirect('index.php?error=invalid');
    }

    $row_old = bms_fetch_one($condb, 'SELECT mem_username FROM member WHERE mem_id = ? LIMIT 1', 's', [$mem_id]);
    if ($row_old === null) {
        bms_redirect('index.php?error=1');
    }

    $dup = bms_fetch_one(
        $condb,
        'SELECT mem_id FROM member WHERE mem_username = ? AND mem_id != ? LIMIT 1',
        'ss',
        [$mem_username, $mem_id]
    );
    if ($dup !== null) {
        bms_redirect('index.php?error=duplicate');
    }

    $is_password_changed = ($new_pass !== '');
    $is_username_changed = ($mem_username !== (string)$row_old['mem_username']);

    if ($is_password_changed) {
        $mem_password_new = password_hash($new_pass, PASSWORD_DEFAULT);
        bms_execute(
            $condb,
            'UPDATE member SET mem_username = ?, mem_name = ?, mem_phone = ?, mem_address = ?, mem_password = ? WHERE mem_id = ?',
            'ssssss',
            [$mem_username, $mem_name, $mem_phone, $mem_address, $mem_password_new, $mem_id]
        );
    } else {
        bms_execute(
            $condb,
            'UPDATE member SET mem_username = ?, mem_name = ?, mem_phone = ?, mem_address = ? WHERE mem_id = ?',
            'sssss',
            [$mem_username, $mem_name, $mem_phone, $mem_address, $mem_id]
        );
    }

    bms_log($condb, $mem_id, 'แก้ไขข้อมูลส่วนตัว');

    if ($is_password_changed || $is_username_changed) {
        bms_destroy_session();
        bms_redirect('../login.php?relogin=1');
    }

    $_SESSION['mem_name'] = $mem_name;
    bms_redirect('index.php?mem_editp=1');
}

if ($action === 'del') {
    if (!bms_is_admin()) {
        bms_redirect('list_mem.php?error=forbidden');
    }

    $mem_id = trim((string)($_POST['mem_id'] ?? ''));
    if ($mem_id === '') {
        bms_redirect('list_mem.php?error=invalid');
    }
    if ($mem_id === (string)$_SESSION['mem_id']) {
        bms_redirect('list_mem.php?error=self_delete');
    }

    $hasReq = bms_fetch_one(
        $condb,
        'SELECT br_id FROM borrow_request WHERE mem_id = ? OR guarantor_1_id = ? OR guarantor_2_id = ? LIMIT 1',
        'sss',
        [$mem_id, $mem_id, $mem_id]
    );
    $hasBw = bms_fetch_one(
        $condb,
        'SELECT bw_id FROM borrowing WHERE mem_id = ? LIMIT 1',
        's',
        [$mem_id]
    );

    if ($hasReq !== null || $hasBw !== null) {
        bms_redirect('list_mem.php?error=has_loans');
    }

    $affected = bms_execute($condb, 'DELETE FROM member WHERE mem_id = ? LIMIT 1', 's', [$mem_id]);
    if ($affected > 0) {
        bms_log($condb, (string)$_SESSION['mem_id'], 'ลบสมาชิก: ' . $mem_id);
        bms_redirect('list_mem.php?mem_del=1');
    }

    bms_redirect('list_mem.php?error=1');
}

bms_redirect('list_mem.php');
