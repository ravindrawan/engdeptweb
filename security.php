<?php
if (!defined('NWP_SECURE_BOOT')) {
    define('NWP_SECURE_BOOT', true);
}

// Prevent error leakage in responses
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/totp.php';

function nwp_is_https() {
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

function nwp_client_ip() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? trim($_SERVER['REMOTE_ADDR']) : '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function nwp_ip_prefix($ip) {
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $parts = explode('.', $ip);
        return $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $packed = @inet_pton($ip);
        if ($packed !== false && strlen($packed) === 16) {
            return bin2hex(substr($packed, 0, 8)) . '::/64';
        }
    }
    return $ip;
}

function nwp_send_security_headers($context = 'api', $nonce = '') {
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');
    header('X-Frame-Options: DENY');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');

    if (nwp_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    if ($context === 'admin_login' || $context === 'admin_panel' || $context === 'api') {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }

    if ($context === 'admin_login') {
        $scriptSrc = $nonce !== '' ? "'self' 'nonce-" . $nonce . "'" : "'self'";
        header("Content-Security-Policy: default-src 'self'; script-src $scriptSrc; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
    } elseif ($context === 'admin_panel') {
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: blob: https://ui-avatars.com https://upload.wikimedia.org; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
    }
}

function nwp_start_secure_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return;
    }

    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    @ini_set('session.use_trans_sid', '0');
    @ini_set('session.cookie_httponly', '1');
    @ini_set('session.cookie_samesite', 'Strict');

    $isHttps = nwp_is_https();
    @ini_set('session.cookie_secure', $isHttps ? '1' : '0');

    session_name(NWP_SESSION_NAME);

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
    } else {
        session_set_cookie_params(0, '/; samesite=Strict', '', $isHttps, true);
    }

    session_start();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function nwp_destroy_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        $params = session_get_cookie_params();
        if (PHP_VERSION_ID >= 70300) {
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => isset($params['samesite']) ? $params['samesite'] : 'Strict'
            ]);
        } else {
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        @session_destroy();
    }
}

function nwp_csrf_token() {
    nwp_start_secure_session();
    return $_SESSION['csrf_token'];
}

function nwp_verify_csrf() {
    nwp_start_secure_session();
    $sessionToken = isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '';
    if ($sessionToken === '') {
        return false;
    }
    $provided = '';
    if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $provided = trim($_SERVER['HTTP_X_CSRF_TOKEN']);
    } elseif (!empty($_POST['csrf_token'])) {
        $provided = trim($_POST['csrf_token']);
    }
    if ($provided === '') {
        return false;
    }
    return hash_equals($sessionToken, $provided);
}

function nwp_hash_password($plain) {
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($plain, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1
        ]);
    }
    return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
}

function nwp_needs_rehash($hash) {
    if (defined('PASSWORD_ARGON2ID')) {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1
        ]);
    }
    return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]);
}

function nwp_password_algo_label() {
    return defined('PASSWORD_ARGON2ID') ? 'Argon2id' : 'Bcrypt (Cost 12)';
}

function nwp_validate_password_strength($password) {
    $len = strlen($password);
    if ($len < NWP_PASSWORD_MIN_LEN) {
        return 'Password must be at least ' . NWP_PASSWORD_MIN_LEN . ' characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must include at least one uppercase letter (A-Z).';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must include at least one lowercase letter (a-z).';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must include at least one number (0-9).';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must include at least one special character (e.g. !@#$%^&*).';
    }
    return null;
}

function nwp_ensure_security_schema($conn) {
    static $done = false;
    if ($done || !$conn) {
        return;
    }
    $done = true;

    $cols = [
        'totp_secret' => 'VARCHAR(64) NULL',
        'totp_enabled' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'backup_codes' => 'TEXT NULL',
        'must_change_password' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'last_login_at' => 'TIMESTAMP NULL DEFAULT NULL',
        'last_login_ip' => 'VARCHAR(45) NULL DEFAULT NULL',
        'last_totp_slice' => 'BIGINT NULL DEFAULT NULL',
        'failed_attempts' => 'INT NOT NULL DEFAULT 0',
        'locked_until' => 'TIMESTAMP NULL DEFAULT NULL'
    ];
    foreach ($cols as $col => $def) {
        $chk = @$conn->query("SHOW COLUMNS FROM users LIKE '$col'");
        if ($chk && $chk->num_rows === 0) {
            @$conn->query("ALTER TABLE users ADD COLUMN $col $def");
        }
    }

    @$conn->query("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        username VARCHAR(100) NOT NULL DEFAULT '',
        success TINYINT(1) NOT NULL DEFAULT 0,
        attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip_time (ip_address, attempted_at),
        INDEX idx_user_time (username, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    @$conn->query("CREATE TABLE IF NOT EXISTS security_audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NULL,
        action VARCHAR(80) NOT NULL,
        details TEXT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    @$conn->query("CREATE TABLE IF NOT EXISTS feedback_rate_limits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_fb_ip_time (ip_address, submitted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function nwp_audit_log($conn, $action, $details = '', $username = null) {
    if (!$conn) {
        return;
    }
    if ($username === null && isset($_SESSION['admin_username'])) {
        $username = $_SESSION['admin_username'];
    }
    $ip = nwp_client_ip();
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 250) : '';
    $stmt = @$conn->prepare("INSERT INTO security_audit_logs (username, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('sssss', $username, $action, $details, $ip, $ua);
        @$stmt->execute();
        $stmt->close();
    }
}

function nwp_check_ip_allowlist($isApi = false) {
    $allow = NWP_ADMIN_IP_ALLOWLIST;
    if (!is_array($allow) || count($allow) === 0) {
        return;
    }
    $ip = nwp_client_ip();
    if (!in_array($ip, $allow, true)) {
        http_response_code(403);
        if ($isApi) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'code' => 'IP_FORBIDDEN', 'message' => 'Access denied from this network address.']);
        } else {
            echo 'Access denied from this network address.';
        }
        exit;
    }
}

function nwp_is_locked_out($conn, $ip, $username = '') {
    if (!$conn) {
        return 0;
    }
    $window = (int)NWP_LOCKOUT_SECONDS;
    $since = date('Y-m-d H:i:s', time() - $window);

    // Check IP-based failures
    $stmt = @$conn->prepare("SELECT COUNT(*) AS cnt, MAX(attempted_at) AS last_at FROM login_attempts WHERE ip_address = ? AND success = 0 AND attempted_at >= ?");
    if ($stmt) {
        $stmt->bind_param('ss', $ip, $since);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        if ($row && (int)$row['cnt'] >= NWP_MAX_LOGIN_ATTEMPTS) {
            $rem = (strtotime($row['last_at']) + $window) - time();
            if ($rem > 0) {
                return $rem;
            }
        }
    }

    // Check username-based failures
    if ($username !== '') {
        $stmt = @$conn->prepare("SELECT COUNT(*) AS cnt, MAX(attempted_at) AS last_at FROM login_attempts WHERE username = ? AND success = 0 AND attempted_at >= ?");
        if ($stmt) {
            $stmt->bind_param('ss', $username, $since);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();
            if ($row && (int)$row['cnt'] >= NWP_MAX_LOGIN_ATTEMPTS) {
                $rem = (strtotime($row['last_at']) + $window) - time();
                if ($rem > 0) {
                    return $rem;
                }
            }
        }
    }

    return 0;
}

function nwp_record_login_attempt($conn, $ip, $username, $success) {
    if (!$conn) {
        return;
    }
    $ok = $success ? 1 : 0;
    $stmt = @$conn->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('ssi', $ip, $username, $ok);
        @$stmt->execute();
        $stmt->close();
    }
    $pruneBefore = date('Y-m-d H:i:s', time() - 86400);
    $pruneStmt = @$conn->prepare("DELETE FROM login_attempts WHERE attempted_at < ?");
    if ($pruneStmt) {
        $pruneStmt->bind_param('s', $pruneBefore);
        @$pruneStmt->execute();
        $pruneStmt->close();
    }
}

function nwp_clear_login_attempts($conn, $ip, $username) {
    if (!$conn) {
        return;
    }
    $stmt = @$conn->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND username = ? AND success = 0");
    if ($stmt) {
        $stmt->bind_param('ss', $ip, $username);
        @$stmt->execute();
        $stmt->close();
    }
}

function nwp_complete_admin_login($conn, array $userRow, $via2fa = false) {
    session_regenerate_id(true);
    $now = time();
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $ip = nwp_client_ip();

    $_SESSION['admin_authenticated'] = true;
    $_SESSION['admin_id'] = (int)$userRow['id'];
    $_SESSION['admin_username'] = $userRow['username'];
    $_SESSION['admin_name'] = !empty($userRow['full_name']) ? $userRow['full_name'] : $userRow['username'];
    $_SESSION['admin_role'] = $userRow['role'];
    $_SESSION['must_change_password'] = !empty($userRow['must_change_password']);
    $_SESSION['ua_hash'] = hash('sha256', $ua);
    $_SESSION['ip_prefix'] = nwp_ip_prefix($ip);
    $_SESSION['created_at'] = $now;
    $_SESSION['last_activity'] = $now;
    $_SESSION['last_regen'] = $now;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    unset($_SESSION['pending_2fa']);

    nwp_clear_login_attempts($conn, $ip, $userRow['username']);
    nwp_record_login_attempt($conn, $ip, $userRow['username'], true);

    $stmt = @$conn->prepare("UPDATE users SET last_login_at = NOW(), last_login_ip = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?");
    if ($stmt) {
        $uid = (int)$userRow['id'];
        $stmt->bind_param('si', $ip, $uid);
        @$stmt->execute();
        $stmt->close();
    }

    nwp_audit_log($conn, $via2fa ? 'login_success_2fa' : 'login_success', 'Authenticated into admin portal', $userRow['username']);
}

function nwp_validate_active_session() {
    nwp_start_secure_session();
    if (empty($_SESSION['admin_authenticated']) || $_SESSION['admin_authenticated'] !== true) {
        return false;
    }
    $role = isset($_SESSION['admin_role']) ? $_SESSION['admin_role'] : '';
    if (!in_array($role, ['admin', 'staff'], true)) {
        nwp_destroy_session();
        return false;
    }

    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $uaHash = hash('sha256', $ua);
    if (empty($_SESSION['ua_hash']) || !hash_equals($_SESSION['ua_hash'], $uaHash)) {
        nwp_destroy_session();
        return false;
    }

    $ipPrefix = nwp_ip_prefix(nwp_client_ip());
    if (empty($_SESSION['ip_prefix']) || !hash_equals($_SESSION['ip_prefix'], $ipPrefix)) {
        nwp_destroy_session();
        return false;
    }

    $now = time();
    $createdAt = isset($_SESSION['created_at']) ? (int)$_SESSION['created_at'] : 0;
    $lastActivity = isset($_SESSION['last_activity']) ? (int)$_SESSION['last_activity'] : 0;

    if ($now - $lastActivity > NWP_SESSION_IDLE_TIMEOUT || $now - $createdAt > NWP_SESSION_MAX_LIFETIME) {
        nwp_destroy_session();
        return false;
    }

    $lastRegen = isset($_SESSION['last_regen']) ? (int)$_SESSION['last_regen'] : 0;
    if ($now - $lastRegen > NWP_SESSION_REGEN_INTERVAL) {
        session_regenerate_id(true);
        $_SESSION['last_regen'] = $now;
    }

    $_SESSION['last_activity'] = $now;
    return true;
}

function nwp_role_allows($userRole, $minRole) {
    if ($minRole === 'admin') {
        return $userRole === 'admin';
    }
    return in_array($userRole, ['admin', 'staff'], true);
}

function nwp_require_admin_page($minRole = 'staff') {
    nwp_check_ip_allowlist(false);
    if (!nwp_validate_active_session()) {
        header('Location: ' . NWP_ADMIN_LOGIN_PAGE);
        exit;
    }
    if (!nwp_role_allows($_SESSION['admin_role'], $minRole)) {
        http_response_code(403);
        exit('Access Denied: Insufficient permissions.');
    }
}

function nwp_require_admin_api($minRole = 'staff', $requireCsrf = true, $allowDuringPasswordChange = false) {
    nwp_check_ip_allowlist(true);
    if (!nwp_validate_active_session()) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'code' => 'AUTH_REQUIRED', 'message' => 'Authentication required.']);
        exit;
    }
    if (!nwp_role_allows($_SESSION['admin_role'], $minRole)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'code' => 'FORBIDDEN', 'message' => 'Administrator privileges required.']);
        exit;
    }
    if ($requireCsrf && !nwp_verify_csrf()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'code' => 'CSRF_INVALID', 'message' => 'Invalid or expired security token. Please refresh the page.']);
        exit;
    }
    if (!$allowDuringPasswordChange && $requireCsrf && !empty($_SESSION['must_change_password'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'code' => 'PASSWORD_CHANGE_REQUIRED', 'message' => 'You must change your temporary password before making changes.']);
        exit;
    }
}

function nwp_e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
