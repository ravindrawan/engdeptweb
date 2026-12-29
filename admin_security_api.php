<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/secure_core/security.php';
require_once __DIR__ . '/secure_core/file_store.php';

nwp_send_security_headers('api');

if (isset($db_connection_error) && $db_connection_error !== null) {
    http_response_code(503);
    echo json_encode(['status' => 'error', 'message' => 'Database unavailable.']);
    exit;
}

nwp_ensure_security_schema($conn);

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';

if ($method === 'GET') {
    if ($action === 'session_status') {
        nwp_require_admin_api('staff', false, true);
        $uid = (int)$_SESSION['admin_id'];
        $stmt = $conn->prepare("SELECT username, full_name, role, totp_enabled, backup_codes, must_change_password, last_login_at, last_login_ip FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            nwp_destroy_session();
            http_response_code(401);
            echo json_encode(['status' => 'error', 'code' => 'AUTH_REQUIRED', 'message' => 'Account not found.']);
            exit;
        }

        $backupArr = json_decode((string)$row['backup_codes'], true);
        $backupCount = is_array($backupArr) ? count($backupArr) : 0;

        echo json_encode([
            'status' => 'success',
            'session' => [
                'username' => $row['username'],
                'name' => $row['full_name'] ?: $row['username'],
                'role' => $row['role'],
                'totp_enabled' => ((int)$row['totp_enabled'] === 1),
                'must_change_password' => ((int)$row['must_change_password'] === 1),
                'backup_codes_remaining' => $backupCount,
                'last_login_at' => $row['last_login_at'],
                'last_login_ip' => $row['last_login_ip'],
                'current_ip' => nwp_client_ip(),
                'idle_timeout' => NWP_SESSION_IDLE_TIMEOUT,
                'last_activity' => isset($_SESSION['last_activity']) ? (int)$_SESSION['last_activity'] : time(),
                'password_algo' => nwp_password_algo_label()
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'audit_logs') {
        nwp_require_admin_api('admin', false, true);
        $logs = [];
        $res = $conn->query("SELECT id, username, action, details, ip_address, created_at FROM security_audit_logs ORDER BY id DESC LIMIT 100");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $logs[] = $r;
            }
        }
        $failed24h = 0;
        $since24h = date('Y-m-d H:i:s', time() - 86400);
        $fStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM login_attempts WHERE success = 0 AND attempted_at >= ?");
        if ($fStmt) {
            $fStmt->bind_param('s', $since24h);
            $fStmt->execute();
            $fRes = $fStmt->get_result();
            if ($fRes && $fRow = $fRes->fetch_assoc()) {
                $failed24h = (int)$fRow['cnt'];
            }
            $fStmt->close();
        }
        echo json_encode([
            'status' => 'success',
            'logs' => $logs,
            'failed_attempts_24h' => $failed24h
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'file_vault_status') {
        nwp_require_admin_api('staff', false, true);
        $stats = nwp_file_store_stats($conn);
        echo json_encode(['status' => 'success', 'vault' => $stats], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Unknown action.']);
    exit;
}

if ($method === 'POST') {
    if ($action === 'logout') {
        nwp_require_admin_api('staff', true, true);
        nwp_audit_log($conn, 'logout', 'Admin signed out');
        nwp_destroy_session();
        echo json_encode(['status' => 'success', 'redirect' => NWP_ADMIN_LOGIN_PAGE]);
        exit;
    }

    if ($action === 'change_password') {
        nwp_require_admin_api('staff', true, true);
        $currentPass = isset($_POST['current_password']) ? (string)$_POST['current_password'] : '';
        $newPass = isset($_POST['new_password']) ? (string)$_POST['new_password'] : '';
        $confirmPass = isset($_POST['confirm_password']) ? (string)$_POST['confirm_password'] : '';

        if ($currentPass === '' || $newPass === '' || $confirmPass === '') {
            echo json_encode(['status' => 'error', 'message' => 'All password fields are required.']);
            exit;
        }
        if ($newPass !== $confirmPass) {
            echo json_encode(['status' => 'error', 'message' => 'New password and confirmation do not match.']);
            exit;
        }
        $strengthErr = nwp_validate_password_strength($newPass);
        if ($strengthErr !== null) {
            echo json_encode(['status' => 'error', 'message' => $strengthErr]);
            exit;
        }

        $uid = (int)$_SESSION['admin_id'];
        $stmt = $conn->prepare("SELECT password, username FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            echo json_encode(['status' => 'error', 'message' => 'User record not found.']);
            exit;
        }

        $stored = (string)$row['password'];
        $info = password_get_info($stored);
        $currentValid = !empty($info['algo']) ? password_verify($currentPass, $stored) : hash_equals($stored, $currentPass);

        if (!$currentValid) {
            nwp_audit_log($conn, 'password_change_failed', 'Incorrect current password entered');
            echo json_encode(['status' => 'error', 'message' => 'Current password is incorrect.']);
            exit;
        }
        if (hash_equals($currentPass, $newPass)) {
            echo json_encode(['status' => 'error', 'message' => 'New password must be different from your current password.']);
            exit;
        }

        $newHash = nwp_hash_password($newPass);
        $upStmt = $conn->prepare("UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?");
        $upStmt->bind_param('si', $newHash, $uid);
        if ($upStmt->execute()) {
            $upStmt->close();
            $_SESSION['must_change_password'] = false;
            session_regenerate_id(true);
            nwp_audit_log($conn, 'password_changed', 'Password rotated successfully');
            echo json_encode(['status' => 'success', 'message' => 'Password updated successfully.']);
        } else {
            $upStmt->close();
            echo json_encode(['status' => 'error', 'message' => 'Failed to update password.']);
        }
        exit;
    }

    if ($action === 'totp_init') {
        nwp_require_admin_api('staff', true, false);
        $secret = nwp_totp_generate_secret(32);
        $_SESSION['totp_setup_secret'] = $secret;
        $uri = nwp_totp_get_uri($secret, $_SESSION['admin_username'], NWP_TOTP_ISSUER);
        echo json_encode([
            'status' => 'success',
            'secret' => $secret,
            'otpauth_uri' => $uri
        ]);
        exit;
    }

    if ($action === 'totp_enable') {
        nwp_require_admin_api('staff', true, false);
        $secret = isset($_SESSION['totp_setup_secret']) ? $_SESSION['totp_setup_secret'] : '';
        $code = isset($_POST['code']) ? trim($_POST['code']) : '';
        if ($secret === '') {
            echo json_encode(['status' => 'error', 'message' => '2FA setup session expired. Click Setup 2FA again.']);
            exit;
        }
        $matchedSlice = nwp_totp_verify($secret, $code, 1);
        if ($matchedSlice === false) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid 6-digit code. Check your phone clock and try again.']);
            exit;
        }

        $codes = nwp_generate_backup_codes(8);
        $hashesJson = json_encode($codes['hashes']);
        $uid = (int)$_SESSION['admin_id'];
        $stmt = $conn->prepare("UPDATE users SET totp_secret = ?, totp_enabled = 1, backup_codes = ?, last_totp_slice = ? WHERE id = ?");
        $stmt->bind_param('ssii', $secret, $hashesJson, $matchedSlice, $uid);
        if ($stmt->execute()) {
            $stmt->close();
            unset($_SESSION['totp_setup_secret']);
            nwp_audit_log($conn, '2fa_enabled', 'TOTP Two-Factor Authentication enabled');
            echo json_encode([
                'status' => 'success',
                'message' => 'Two-Factor Authentication is now active!',
                'backup_codes' => $codes['plain']
            ]);
        } else {
            $stmt->close();
            echo json_encode(['status' => 'error', 'message' => 'Failed to save 2FA configuration.']);
        }
        exit;
    }

    if ($action === 'totp_disable') {
        nwp_require_admin_api('staff', true, false);
        $currentPass = isset($_POST['current_password']) ? (string)$_POST['current_password'] : '';
        if ($currentPass === '') {
            echo json_encode(['status' => 'error', 'message' => 'Current password is required to disable 2FA.']);
            exit;
        }

        $uid = (int)$_SESSION['admin_id'];
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            echo json_encode(['status' => 'error', 'message' => 'User record not found.']);
            exit;
        }
        $stored = (string)$row['password'];
        $info = password_get_info($stored);
        $valid = !empty($info['algo']) ? password_verify($currentPass, $stored) : hash_equals($stored, $currentPass);
        if (!$valid) {
            nwp_audit_log($conn, '2fa_disable_failed', 'Incorrect password when attempting to disable 2FA');
            echo json_encode(['status' => 'error', 'message' => 'Current password is incorrect.']);
            exit;
        }

        $upStmt = $conn->prepare("UPDATE users SET totp_secret = NULL, totp_enabled = 0, backup_codes = NULL, last_totp_slice = NULL WHERE id = ?");
        $upStmt->bind_param('i', $uid);
        $upStmt->execute();
        $upStmt->close();

        nwp_audit_log($conn, '2fa_disabled', 'TOTP Two-Factor Authentication disabled');
        echo json_encode(['status' => 'success', 'message' => 'Two-Factor Authentication has been disabled.']);
        exit;
    }

    if ($action === 'sync_file_vault') {
        nwp_require_admin_api('staff', true, true);
        $resStats = nwp_file_store_sync_disk($conn);
        nwp_audit_log($conn, 'file_vault_sync', 'Backed up: ' . $resStats['backed_up_now'] . ', Restored: ' . $resStats['restored_now']);
        echo json_encode([
            'status' => 'success',
            'message' => 'File vault synced successfully.',
            'vault' => $resStats
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Unknown action.']);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
