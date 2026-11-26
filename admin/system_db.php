<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['0']);
bms_require_csrf('system.php');

if ((string)($_POST['system'] ?? '') !== 'setting') {
    bms_redirect('system.php');
}

$st_max_amount_common_teacher = max(0, (int)($_POST['st_max_amount_common_teacher'] ?? 0));
$st_max_amount_common_officer = max(0, (int)($_POST['st_max_amount_common_officer'] ?? 0));
$st_max_amount_emergency      = max(0, (int)($_POST['st_max_amount_emergency'] ?? 0));
$st_min_stock_savings         = max(0, (int)($_POST['st_min_stock_savings'] ?? 0));
$st_max_stock_savings         = max(0, (int)($_POST['st_max_stock_savings'] ?? 0));
$st_amount_cost_teacher       = max(0, (int)($_POST['st_amount_cost_teacher'] ?? 0));
$st_amount_cost_officer       = max(0, (int)($_POST['st_amount_cost_officer'] ?? 0));
$st_max_months_common         = max(1, (int)($_POST['st_max_months_common'] ?? 1));
$st_max_months_emergency      = max(1, (int)($_POST['st_max_months_emergency'] ?? 1));
$st_interest                  = (float)($_POST['st_interest'] ?? 0);
$st_stock_price               = max(0.0, (float)($_POST['st_stock_price'] ?? 0));
$st_dividend_rate             = (float)($_POST['st_dividend_rate'] ?? 0);
$st_average_return_rate       = (float)($_POST['st_average_return_rate'] ?? 0);
$st_dateline                  = (int)($_POST['st_dateline'] ?? 1);
$st_guarantor_active          = isset($_POST['st_guarantor_active']) ? 1 : 0;
$st_org_name                  = mb_substr(trim((string)($_POST['st_org_name'] ?? '')), 0, 255);
$st_president_name            = mb_substr(trim((string)($_POST['st_president_name'] ?? '')), 0, 255);
$st_finance_name              = mb_substr(trim((string)($_POST['st_finance_name'] ?? '')), 0, 255);

if (
    $st_dateline < 1 || $st_dateline > 31
    || $st_interest < 0 || $st_interest > 100
    || $st_dividend_rate < 0 || $st_dividend_rate > 100
    || $st_average_return_rate < 0 || $st_average_return_rate > 100
    || ($st_max_stock_savings > 0 && $st_max_stock_savings < $st_min_stock_savings)
) {
    bms_redirect('system.php?error=invalid');
}

$newLogoName = null;
if (isset($_FILES['st_logo']) && (int)$_FILES['st_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['st_logo'];
    if ((int)$file['error'] !== UPLOAD_ERR_OK || (int)$file['size'] <= 0 || (int)$file['size'] > 2 * 1024 * 1024) {
        bms_redirect('system.php?error=invalid_file');
    }

    $tmpName = (string)$file['tmp_name'];
    if (!is_uploaded_file($tmpName)) {
        bms_redirect('system.php?error=invalid_file');
    }

    $mimeMap = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmpName);
    $imgInfo = @getimagesize($tmpName);
    if ($mime === false || !isset($mimeMap[$mime]) || $imgInfo === false) {
        bms_redirect('system.php?error=invalid_file');
    }

    $ext         = $mimeMap[$mime];
    $newLogoName = 'logo_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $imageDir    = __DIR__ . '/../assets/images/';
    if (!is_dir($imageDir)) {
        mkdir($imageDir, 0755, true);
    }

    $currentSys = bms_get_system_config($condb, true);
    $oldLogo    = basename((string)($currentSys['st_logo'] ?? ''));

    if (!move_uploaded_file($tmpName, $imageDir . $newLogoName)) {
        bms_redirect('system.php?error=invalid_file');
    }

    if ($oldLogo !== '' && $oldLogo !== $newLogoName && is_file($imageDir . $oldLogo)) {
        @unlink($imageDir . $oldLogo);
    }
}

$setClauses = [
    'st_max_amount_common_teacher = ?',
    'st_max_amount_common_officer = ?',
    'st_max_amount_emergency = ?',
    'st_min_stock_savings = ?',
    'st_max_stock_savings = ?',
    'st_amount_cost_teacher = ?',
    'st_amount_cost_officer = ?',
    'st_max_months_common = ?',
    'st_max_months_emergency = ?',
    'st_interest = ?',
    'st_stock_price = ?',
    'st_dividend_rate = ?',
    'st_average_return_rate = ?',
    'st_dateline = ?',
];
$types  = 'iiiiiiiiiddddi';
$params = [
    $st_max_amount_common_teacher,
    $st_max_amount_common_officer,
    $st_max_amount_emergency,
    $st_min_stock_savings,
    $st_max_stock_savings,
    $st_amount_cost_teacher,
    $st_amount_cost_officer,
    $st_max_months_common,
    $st_max_months_emergency,
    $st_interest,
    $st_stock_price,
    $st_dividend_rate,
    $st_average_return_rate,
    $st_dateline,
];

if (bms_column_exists($condb, 'system', 'st_guarantor_active')) {
    $setClauses[] = 'st_guarantor_active = ?';
    $types       .= 'i';
    $params[]     = $st_guarantor_active;
}
if (bms_column_exists($condb, 'system', 'st_org_name')) {
    $setClauses[] = 'st_org_name = ?';
    $types       .= 's';
    $params[]     = $st_org_name;
}
if (bms_column_exists($condb, 'system', 'st_president_name')) {
    $setClauses[] = 'st_president_name = ?';
    $types       .= 's';
    $params[]     = $st_president_name;
}
if (bms_column_exists($condb, 'system', 'st_finance_name')) {
    $setClauses[] = 'st_finance_name = ?';
    $types       .= 's';
    $params[]     = $st_finance_name;
}
if ($newLogoName !== null && bms_column_exists($condb, 'system', 'st_logo')) {
    $setClauses[] = 'st_logo = ?';
    $types       .= 's';
    $params[]     = $newLogoName;
}

$sql = 'UPDATE `system` SET ' . implode(', ', $setClauses) . ' WHERE st_id = 1';
bms_execute($condb, $sql, $types, $params);

$logText = "ปรับปรุงการตั้งค่าระบบ: "
    . "[กู้สามัญครู: {$st_max_amount_common_teacher}, กู้สามัญเจ้าหน้าที่: {$st_max_amount_common_officer}, กู้ฉุกเฉิน: {$st_max_amount_emergency}] "
    . "[เงินออมหุ้นขั้นต่ำ: {$st_min_stock_savings}, เงินออมหุ้นสูงสุด: {$st_max_stock_savings}] "
    . "[ดอกเบี้ย: {$st_interest}%, ราคาหุ้น: {$st_stock_price}, ปันผล: {$st_dividend_rate}%, เฉลี่ยคืน: {$st_average_return_rate}%] "
    . "[ตัดรอบวันที่: {$st_dateline}]";

bms_log($condb, (string)$_SESSION['mem_id'], $logText);
bms_redirect('system.php?save_ok=1');
