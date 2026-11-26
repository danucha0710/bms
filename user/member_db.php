<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['2', '3']);
bms_require_csrf('index.php');

$mem_id = (string)$_SESSION['mem_id'];
$action = (string)($_POST['member'] ?? '');

if ($action === 'read_alerts') {
    bms_execute(
        $condb,
        'UPDATE borrow_alert SET ba_read_status = 1 WHERE mem_id = ? AND ba_read_status = 0',
        's',
        [$mem_id]
    );
    bms_redirect('index.php?done=1');
}

if ($action !== 'edit_profile') {
    bms_redirect('index.php');
}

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
    bms_destroy_session();
    bms_redirect('../login.php');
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
