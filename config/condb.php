<?php
if (defined('BMS_DB_LOADED')) {
    return;
}
define('BMS_DB_LOADED', true);

date_default_timezone_set('Asia/Bangkok');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$dbConfig = [
    'host' => 'localhost',
    'port' => 3306,
    'user' => 'root',
    'pass' => '',
    'name' => 'bms',
];

$envPath = __DIR__ . '/env.php';
if (is_file($envPath)) {
    $envOverrides = require $envPath;
    if (is_array($envOverrides)) {
        $dbConfig = array_merge($dbConfig, $envOverrides);
    }
}

$servername = (string)$dbConfig['host'];
$port       = !empty($dbConfig['port']) ? (int)$dbConfig['port'] : 3306;
$username   = (string)$dbConfig['user'];
$password   = (string)$dbConfig['pass'];
$dbname     = (string)$dbConfig['name'];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $condb = mysqli_connect($servername, $username, $password, $dbname, $port);
    mysqli_set_charset($condb, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('BMS DB connection error: ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้ในขณะนี้ กรุณาติดต่อผู้ดูแลระบบ';
    exit();
}
