<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../config/condb.php';

bms_require_login('../login.php');

$menu = $menu ?? '';
$sys_header = bms_get_system_config($condb);
$orgNameHeader = !empty($sys_header['st_org_name']) ? (string)$sys_header['st_org_name'] : 'BPCC Borrow Money System';
$logoFileHeader = basename((string)($sys_header['st_logo'] ?? ''));
$faviconHeader = ($logoFileHeader !== '' && is_file(__DIR__ . '/../assets/images/' . $logoFileHeader))
    ? '../assets/images/' . $logoFileHeader
    : '../assets/img/bpcc_logo.png';
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e($orgNameHeader); ?></title>

  <link rel="icon" type="image/png" sizes="76x76" href="<?php echo e($faviconHeader); ?>">
  <link rel="stylesheet" href="../assets/plugins/bootstrap-5/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body>

<div class="wrapper">
    <?php include(__DIR__ . '/sidebar.php'); ?>
    <div id="sidebarOverlay" aria-hidden="true"></div>

    <div id="content">
        <?php include(__DIR__ . '/navbar.php'); ?>

        <div class="container-fluid bms-main-container">
