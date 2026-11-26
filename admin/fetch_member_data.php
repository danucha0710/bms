<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_role(['0', '1'], '../login.php', true);

$mem_id = trim((string)($_GET['mem_id'] ?? ''));
if ($mem_id === '') {
    echo "<p class='text-danger mb-0'>รหัสสมาชิกไม่ถูกต้อง</p>";
    exit();
}

$sys         = bms_get_system_config($condb);
$stock_price = (float)$sys['st_stock_price'];

$row_member = bms_fetch_one(
    $condb,
    'SELECT mem_amount_stock, mem_common_credit, mem_emergency_credit FROM member WHERE mem_id = ? LIMIT 1',
    's',
    [$mem_id]
);

if ($row_member) {
    $stock_amount     = (int)$row_member['mem_amount_stock'];
    $common_credit    = (int)$row_member['mem_common_credit'];
    $emergency_credit = (int)$row_member['mem_emergency_credit'];

    $shareText = '';
    if ($stock_price > 0) {
        $shareCount = (int)floor($stock_amount / $stock_price);
        $shareText = ' <span class="text-muted">(ประมาณ ' . number_format($shareCount) . ' หุ้น @ ' . number_format($stock_price, 2) . ' บาท/หุ้น)</span>';
    }

    echo "<p class='mb-2'><strong>จำนวนเงินหุ้นสะสม " . number_format($stock_amount) . " บาท</strong>" . $shareText . "</p>";
    echo "<p class='mb-2'>วงเงินกู้สามัญคงเหลือ " . number_format($common_credit) . " บาท</p>";
    echo "<p class='mb-0'>วงเงินกู้ฉุกเฉินคงเหลือ " . number_format($emergency_credit) . " บาท</p>";
} else {
    echo "<p class='text-danger mb-0'>ไม่พบข้อมูลสมาชิกรหัสนี้</p>";
}
