<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/condb.php';

bms_start_session();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !bms_verify_csrf()) {
    bms_redirect('login.php?err=csrf');
}

// Session-based login rate limiting (5 failures -> 5 minutes cooldown)
$now         = time();
$maxAttempts = 5;
$lockSeconds = 300;
$attempts    = $_SESSION['login_attempts'] ?? ['count' => 0, 'locked_until' => 0];

if (!empty($attempts['locked_until']) && (int)$attempts['locked_until'] > $now) {
    bms_redirect('login.php?err=rate_limit');
}
if (!empty($attempts['locked_until']) && (int)$attempts['locked_until'] <= $now) {
    $attempts = ['count' => 0, 'locked_until' => 0];
}

$userLogin = trim((string)($_POST['user_login'] ?? ''));
$password  = (string)($_POST['mem_password'] ?? '');

if ($userLogin === '' || $password === '') {
    bms_redirect('login.php?err=empty');
}

$rows = bms_fetch_all(
    $condb,
    'SELECT mem_id, mem_name, mem_status, mem_password FROM member WHERE mem_username = ? OR mem_id = ? LIMIT 2',
    'ss',
    [$userLogin, $userLogin]
);

if (count($rows) > 1) {
    bms_redirect('login.php?err=duplicate');
}

$passwordMatch = false;
$row           = $rows[0] ?? null;

if ($row !== null) {
    $storedHash = (string)$row['mem_password'];

    if (preg_match('/^\$2[ayb]\$/', $storedHash) || preg_match('/^\$argon2/', $storedHash)) {
        if (password_verify($password, $storedHash)) {
            $passwordMatch = true;
            if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                bms_execute(
                    $condb,
                    'UPDATE member SET mem_password = ? WHERE mem_id = ?',
                    'ss',
                    [$newHash, (string)$row['mem_id']]
                );
            }
        }
    } else {
        if (hash_equals($storedHash, $password)) {
            $passwordMatch = true;
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            bms_execute(
                $condb,
                'UPDATE member SET mem_password = ? WHERE mem_id = ?',
                'ss',
                [$newHash, (string)$row['mem_id']]
            );
        }
    }
}

if (!$passwordMatch || $row === null) {
    $attempts['count'] = (int)($attempts['count'] ?? 0) + 1;
    if ($attempts['count'] >= $maxAttempts) {
        $attempts['locked_until'] = $now + $lockSeconds;
    }
    $_SESSION['login_attempts'] = $attempts;
    bms_redirect('login.php?err=invalid');
}

unset($_SESSION['login_attempts']);
session_regenerate_id(true);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$_SESSION['mem_id']     = (string)$row['mem_id'];
$_SESSION['mem_name']   = (string)$row['mem_name'];
$_SESSION['mem_status'] = (string)$row['mem_status'];

bms_log($condb, (string)$row['mem_id'], 'เข้าสู่ระบบ');

bms_redirect(bms_home_url((string)$row['mem_status'], true));
