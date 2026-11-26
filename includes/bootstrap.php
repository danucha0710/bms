<?php
if (defined('BMS_BOOTSTRAP_LOADED')) {
    return;
}
define('BMS_BOOTSTRAP_LOADED', true);

date_default_timezone_set('Asia/Bangkok');

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * Start a hardened PHP session.
 */
function bms_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Completely destroy the current session and expire its cookie.
 */
function bms_destroy_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'] ?? '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => (bool)($params['secure'] ?? false),
            'httponly' => (bool)($params['httponly'] ?? true),
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}

/**
 * Resolve home dashboard URL based on user status.
 */
function bms_home_url(?string $status = null, bool $fromRoot = false): string
{
    $st = (string)($status ?? ($_SESSION['mem_status'] ?? ''));
    $prefix = $fromRoot ? '' : '../';

    if ($st === '0' || $st === '1') {
        return $prefix . 'admin/index.php';
    }
    if ($st === '2' || $st === '3') {
        return $prefix . 'user/index.php';
    }
    return $prefix . 'login.php';
}

/**
 * Ensure user is logged in with a valid role.
 */
function bms_require_login(string $loginUrl = '../login.php'): void
{
    bms_start_session();

    $memId  = (string)($_SESSION['mem_id'] ?? '');
    $status = isset($_SESSION['mem_status']) ? (string)$_SESSION['mem_status'] : '';

    if ($memId === '' || !in_array($status, ['0', '1', '2', '3'], true)) {
        bms_destroy_session();
        bms_redirect($loginUrl);
    }
}

/**
 * Ensure logged-in user holds one of the allowed roles.
 *
 * @param array<int, string|int> $allowedRoles
 */
function bms_require_role(array $allowedRoles, string $loginUrl = '../login.php', bool $jsonError = false): void
{
    bms_start_session();

    $memId  = (string)($_SESSION['mem_id'] ?? '');
    $status = isset($_SESSION['mem_status']) ? (string)$_SESSION['mem_status'] : '';

    if ($memId === '' || !in_array($status, ['0', '1', '2', '3'], true)) {
        bms_destroy_session();
        if ($jsonError) {
            if (!headers_sent()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo bms_json(['error' => 'Unauthorized']);
            exit();
        }
        bms_redirect($loginUrl);
    }

    $allowed = array_map('strval', $allowedRoles);
    if (!in_array($status, $allowed, true)) {
        if ($jsonError) {
            if (!headers_sent()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo bms_json(['error' => 'Forbidden']);
            exit();
        }
        $fromRoot = (strpos($loginUrl, '../') !== 0);
        bms_redirect(bms_home_url($status, $fromRoot));
    }
}

function bms_is_admin(): bool
{
    return (string)($_SESSION['mem_status'] ?? '') === '0';
}

function bms_is_staff(): bool
{
    return in_array((string)($_SESSION['mem_status'] ?? ''), ['0', '1'], true);
}

/**
 * Return or create the per-session CSRF token.
 */
function bms_csrf_token(): string
{
    bms_start_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function bms_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(bms_csrf_token()) . '">';
}

function bms_verify_csrf(?string $token = null): bool
{
    bms_start_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $inputToken   = $token ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($inputToken) || $inputToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $inputToken);
}

/**
 * Append a query parameter cleanly to a redirect URL.
 */
function bms_append_query_param(string $url, string $key, string $value): string
{
    $sep = (strpos($url, '?') === false) ? '?' : '&';
    return $url . $sep . rawurlencode($key) . '=' . rawurlencode($value);
}

/**
 * Enforce POST method and valid CSRF token; redirect on failure.
 */
function bms_require_csrf(string $redirectUrl): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !bms_verify_csrf()) {
        bms_redirect(bms_append_query_param($redirectUrl, 'error', 'csrf'));
    }
}

/**
 * HTML-escape helper safe for PHP 8.1+ (handles null/int).
 */
function e($val): string
{
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Safe JSON encoding for embedding inside <script> blocks.
 */
function bms_json($data): string
{
    $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return $encoded === false ? 'null' : $encoded;
}

/**
 * Clean output buffers and issue an HTTP redirect.
 */
function bms_redirect(string $url): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header('Location: ' . $url);
    }
    exit();
}

/**
 * Execute a prepared statement and return the mysqli_stmt.
 */
function bms_query(mysqli $db, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = $db->prepare($sql);
    if ($types !== '' && !empty($params)) {
        $bind = [$types];
        foreach ($params as $k => $v) {
            $bind[] = &$params[$k];
        }
        call_user_func_array([$stmt, 'bind_param'], $bind);
    }
    $stmt->execute();
    return $stmt;
}

function bms_fetch_one(mysqli $db, string $sql, string $types = '', array $params = []): ?array
{
    $stmt = bms_query($db, $sql, $types, $params);
    $res  = $stmt->get_result();
    $row  = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

function bms_fetch_all(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    $stmt = bms_query($db, $sql, $types, $params);
    $res  = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

function bms_execute(mysqli $db, string $sql, string $types = '', array $params = []): int
{
    $stmt = bms_query($db, $sql, $types, $params);
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

/**
 * Safely check if a column exists on a table (cached per request).
 */
function bms_column_exists(mysqli $db, string $table, string $column): bool
{
    static $cache = [];

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return false;
    }

    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $row = bms_fetch_one(
        $db,
        'SELECT 1 AS found FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
        'ss',
        [$table, $column]
    );

    $cache[$key] = ($row !== null);
    return $cache[$key];
}

/**
 * Check if a column allows NULL values (cached per request).
 */
function bms_column_is_nullable(mysqli $db, string $table, string $column): bool
{
    static $cache = [];

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return false;
    }

    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $row = bms_fetch_one(
        $db,
        'SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
        'ss',
        [$table, $column]
    );

    $cache[$key] = ($row !== null && strtoupper((string)$row['IS_NULLABLE']) === 'YES');
    return $cache[$key];
}

/**
 * Fetch system settings (st_id = 1) merged with safe defaults.
 */
function bms_get_system_config(mysqli $db, bool $refresh = false): array
{
    static $cached = null;
    if ($cached !== null && !$refresh) {
        return $cached;
    }

    $defaults = [
        'st_id'                       => 1,
        'st_max_amount_common_teacher'=> 0,
        'st_max_amount_common_officer'=> 0,
        'st_max_amount_emergency'     => 0,
        'st_min_stock_savings'        => 0,
        'st_max_stock_savings'        => 0,
        'st_amount_cost_teacher'      => 0,
        'st_amount_cost_officer'      => 0,
        'st_max_months_common'        => 1,
        'st_max_months_emergency'     => 1,
        'st_interest'                 => 0,
        'st_stock_price'              => 0,
        'st_dividend_rate'            => 0,
        'st_average_return_rate'      => 0,
        'st_dateline'                 => 1,
        'st_guarantor_active'         => 1,
        'st_logo'                     => '',
        'st_org_name'                 => 'BPCC Borrow Money System',
        'st_president_name'           => '',
        'st_finance_name'             => '',
    ];

    $row = bms_fetch_one($db, 'SELECT * FROM `system` WHERE st_id = 1 LIMIT 1');
    if ($row) {
        foreach ($row as $k => $v) {
            if ($v !== null && $v !== '') {
                $defaults[$k] = $v;
            } elseif (!array_key_exists($k, $defaults)) {
                $defaults[$k] = $v;
            }
        }
    }

    $cached = $defaults;
    return $cached;
}

/**
 * Write an audit log entry into borrow_log without interrupting main flow on error.
 */
function bms_log(mysqli $db, string $memId, string $text): void
{
    if ($memId === '' || $text === '') {
        return;
    }
    try {
        bms_execute(
            $db,
            'INSERT INTO borrow_log (mem_id, bl_text, bl_date) VALUES (?, ?, ?)',
            'sss',
            [$memId, $text, date('Y-m-d H:i:s')]
        );
    } catch (Throwable $e) {
        error_log('BMS audit log failed: ' . $e->getMessage());
    }
}

function bms_role_name($status): string
{
    $map = [
        '0' => 'ผู้ดูแลระบบ',
        '1' => 'จนท.คีย์ข้อมูล',
        '2' => 'ครู',
        '3' => 'เจ้าหน้าที่',
    ];
    return $map[(string)$status] ?? 'สมาชิก';
}

function bms_role_badge($status): string
{
    switch ((string)$status) {
        case '0':
            return '<span class="badge bg-danger">ผู้ดูแลระบบ</span>';
        case '1':
            return '<span class="badge bg-primary">จนท.คีย์ข้อมูล</span>';
        case '2':
            return '<span class="badge bg-warning text-dark">ครู</span>';
        case '3':
            return '<span class="badge bg-info text-dark">เจ้าหน้าที่</span>';
        default:
            return '<span class="badge bg-secondary">สมาชิกทั่วไป</span>';
    }
}

function bms_loan_type_name($type): string
{
    if ((int)$type === 1) {
        return 'เงินกู้สามัญ';
    }
    if ((int)$type === 2) {
        return 'เงินกู้ฉุกเฉิน';
    }
    return '-';
}

function bms_loan_type_badge($type): string
{
    if ((int)$type === 1) {
        return '<span class="text-primary fw-semibold">เงินกู้สามัญ</span>';
    }
    if ((int)$type === 2) {
        return '<span class="text-danger fw-semibold">เงินกู้ฉุกเฉิน</span>';
    }
    return '-';
}

function bms_guarantee_type_name($type): string
{
    if ((int)$type === 1) {
        return 'ค้ำประกันด้วยบุคคล';
    }
    if ((int)$type === 2) {
        return 'ค้ำประกันด้วยจำนวนหุ้น';
    }
    return '-';
}

function bms_request_status_badge(array $row): string
{
    $st = isset($row['br_status']) ? (int)$row['br_status'] : -1;
    if ($st === 0) {
        return '<span class="badge bg-warning text-dark">รอพิจารณา</span>';
    }
    if ($st === 2) {
        return '<span class="badge bg-danger">ไม่อนุมัติ</span>';
    }
    if ($st === 1) {
        $isReset = isset($row['br_is_reset']) ? (int)$row['br_is_reset'] : 0;
        if ($isReset === 1) {
            return '<span class="badge bg-info text-dark">รีเซ็ต</span>';
        }
        if (array_key_exists('_bw_cnt', $row) && array_key_exists('_bw_unpaid', $row)) {
            $bwCnt    = (int)$row['_bw_cnt'];
            $bwUnpaid = (int)$row['_bw_unpaid'];
            if ($bwCnt > 0 && $bwUnpaid === 0) {
                return '<span class="badge bg-primary">ชำระแล้ว</span>';
            }
        }
        return '<span class="badge bg-success">อนุมัติ</span>';
    }
    return '<span class="badge bg-secondary">-</span>';
}

function bms_guarantor_status_badge($approve): string
{
    if ($approve === null || $approve === '' || !is_numeric($approve)) {
        return '-';
    }
    $g = (int)$approve;
    if ($g === 1) {
        return '<span class="badge bg-success">อนุมัติ</span>';
    }
    if ($g === 2) {
        return '<span class="badge bg-danger">ไม่อนุมัติ</span>';
    }
    return '<span class="badge bg-secondary">รอยืนยัน</span>';
}

function bms_get_max_credit(array $sys, $memStatus, int $brType): int
{
    if ($brType === 2) {
        return max(0, (int)($sys['st_max_amount_emergency'] ?? 0));
    }
    if ($brType === 1) {
        if ((int)$memStatus === 2) {
            return max(0, (int)($sys['st_max_amount_common_teacher'] ?? 0));
        }
        if ((int)$memStatus === 3) {
            return max(0, (int)($sys['st_max_amount_common_officer'] ?? 0));
        }
        return max(
            0,
            (int)($sys['st_max_amount_common_teacher'] ?? 0),
            (int)($sys['st_max_amount_common_officer'] ?? 0)
        );
    }
    return 0;
}

/**
 * Calculate loan repayment schedule safely without month-overflow or negative-principal bugs.
 *
 * @return array<int, array{round:string, principal:float, interest:int, amount:int, date_pay:string}>
 */
function bms_calculate_installments(
    float $approvedAmount,
    int $months,
    float $annualRate,
    int $brType,
    int $memStatus,
    array $sys,
    string $approveDate
): array {
    if ($approvedAmount <= 0 || $months <= 0) {
        return [];
    }

    $dateline = (int)($sys['st_dateline'] ?? 1);
    if ($dateline < 1) {
        $dateline = 1;
    } elseif ($dateline > 31) {
        $dateline = 31;
    }

    $baseDateStr = substr($approveDate, 0, 10);
    $approveDt   = DateTime::createFromFormat('Y-m-d', $baseDateStr) ?: new DateTime();
    $baseMonth   = (clone $approveDt)->modify('first day of next month');

    $fixedPrincipal = 0.0;
    if ($brType === 1) {
        $fixedPrincipal = ($memStatus === 2)
            ? (float)($sys['st_amount_cost_teacher'] ?? 0)
            : (float)($sys['st_amount_cost_officer'] ?? 0);
    }

    $useFixedCommon = (
        $brType === 1
        && $fixedPrincipal > 0
        && ($fixedPrincipal * ($months - 1)) < $approvedAmount
        && $approvedAmount <= ($fixedPrincipal * $months)
    );

    $evenPrincipal = floor($approvedAmount / $months);
    $monthlyRate   = max(0.0, $annualRate) / 12.0;
    $remaining     = $approvedAmount;
    $schedule      = [];

    for ($i = 1; $i <= $months; $i++) {
        $interest = (int)ceil((max(0.0, $remaining) * $monthlyRate) / 100.0);

        if ($i === $months) {
            $principalThis = max(0.0, $remaining);
        } elseif ($useFixedCommon) {
            $principalThis = min($remaining, $fixedPrincipal);
        } else {
            $principalThis = min($remaining, $evenPrincipal);
        }

        $remaining -= $principalThis;
        if ($remaining < 0.0001) {
            $remaining = 0.0;
        }

        $payDate = clone $baseMonth;
        if ($i > 1) {
            $payDate->modify('+' . ($i - 1) . ' months');
        }
        $maxDays = (int)$payDate->format('t');
        $dayUse  = min($dateline, $maxDays);
        $payDate->setDate((int)$payDate->format('Y'), (int)$payDate->format('m'), $dayUse);

        $schedule[] = [
            'round'     => $i . '/' . $months,
            'principal' => $principalThis,
            'interest'  => $interest,
            'amount'    => (int)round($principalThis + $interest),
            'date_pay'  => $payDate->format('Y-m-d'),
        ];
    }

    return $schedule;
}
