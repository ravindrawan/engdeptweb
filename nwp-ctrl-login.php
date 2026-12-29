<?php
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/secure_core/security.php';

nwp_check_ip_allowlist(false);
$cspNonce = bin2hex(random_bytes(16));
nwp_send_security_headers('admin_login', $cspNonce);
nwp_start_secure_session();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (nwp_validate_active_session()) {
        header('Location: ' . NWP_ADMIN_PANEL_PAGE);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    if (isset($db_connection_error) && $db_connection_error !== null) {
        http_response_code(503);
        echo json_encode(['status' => 'error', 'message' => 'System database is temporarily unavailable.']);
        exit;
    }

    nwp_ensure_security_schema($conn);

    if (!nwp_verify_csrf()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Security token expired. Please refresh this page and try again.']);
        exit;
    }

    // Honeypot trap against automated bots
    if (!empty($_POST['website_url'])) {
        usleep(400000);
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
        exit;
    }

    $ip = nwp_client_ip();
    $step = isset($_POST['step']) ? trim($_POST['step']) : 'credentials';

    if ($step === 'verify_2fa') {
        if (empty($_SESSION['pending_2fa']) || !is_array($_SESSION['pending_2fa'])) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'code' => 'NO_PENDING_2FA', 'message' => 'Verification session expired. Please sign in again.']);
            exit;
        }
        $pending = $_SESSION['pending_2fa'];
        if (time() > (int)$pending['expires_at']) {
            unset($_SESSION['pending_2fa']);
            http_response_code(401);
            echo json_encode(['status' => 'error', 'code' => 'NO_PENDING_2FA', 'message' => 'Verification timed out. Please sign in again.']);
            exit;
        }

        $uname = $pending['username'];
        $lockRem = nwp_is_locked_out($conn, $ip, $uname);
        if ($lockRem > 0) {
            nwp_audit_log($conn, 'login_blocked', '2FA blocked due to brute-force lockout', $uname);
            http_response_code(429);
            $mins = (int)ceil($lockRem / 60);
            echo json_encode(['status' => 'error', 'message' => "Too many failed attempts. Try again in $mins minute(s)."]);
            exit;
        }

        $code = isset($_POST['totp_code']) ? trim($_POST['totp_code']) : '';
        $uid = (int)$pending['user_id'];

        $stmt = $conn->prepare("SELECT id, username, full_name, role, totp_secret, totp_enabled, backup_codes, must_change_password, last_totp_slice FROM users WHERE id = ? AND role IN ('admin', 'staff') LIMIT 1");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $res = $stmt->get_result();
        $userRow = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$userRow || (int)$userRow['totp_enabled'] !== 1 || empty($userRow['totp_secret'])) {
            unset($_SESSION['pending_2fa']);
            http_response_code(401);
            echo json_encode(['status' => 'error', 'code' => 'NO_PENDING_2FA', 'message' => 'Invalid authentication state.']);
            exit;
        }

        $verified = false;
        $cleanDigits = preg_replace('/\s+/', '', $code);
        if (preg_match('/^\d{6}$/', $cleanDigits)) {
            $matchedSlice = nwp_totp_verify($userRow['totp_secret'], $cleanDigits, 1);
            if ($matchedSlice !== false) {
                $lastSlice = $userRow['last_totp_slice'] !== null ? (int)$userRow['last_totp_slice'] : -1;
                if ($matchedSlice > $lastSlice) {
                    $upStmt = $conn->prepare("UPDATE users SET last_totp_slice = ? WHERE id = ?");
                    $upStmt->bind_param('ii', $matchedSlice, $uid);
                    $upStmt->execute();
                    $upStmt->close();
                    $verified = true;
                }
            }
        } else {
            // Check single-use backup recovery code (format XXXX-XXXX)
            $normalized = strtoupper(preg_replace('/[^A-Z0-9]/', '', $code));
            if (strlen($normalized) === 8) {
                $formatted = substr($normalized, 0, 4) . '-' . substr($normalized, 4, 4);
                $hashes = json_decode((string)$userRow['backup_codes'], true);
                if (is_array($hashes)) {
                    foreach ($hashes as $idx => $h) {
                        if (is_string($h) && password_verify($formatted, $h)) {
                            array_splice($hashes, $idx, 1);
                            $newJson = json_encode(array_values($hashes));
                            $bStmt = $conn->prepare("UPDATE users SET backup_codes = ? WHERE id = ?");
                            $bStmt->bind_param('si', $newJson, $uid);
                            $bStmt->execute();
                            $bStmt->close();
                            nwp_audit_log($conn, 'backup_code_used', 'Used one-time recovery backup code', $userRow['username']);
                            $verified = true;
                            break;
                        }
                    }
                }
            }
        }

        if (!$verified) {
            usleep(random_int(300000, 600000));
            nwp_record_login_attempt($conn, $ip, $uname, false);
            nwp_audit_log($conn, '2fa_failed', 'Invalid 2FA or backup code supplied', $uname);
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Invalid authenticator or backup code.']);
            exit;
        }

        nwp_complete_admin_login($conn, $userRow, true);
        echo json_encode(['status' => 'success', 'redirect' => NWP_ADMIN_PANEL_PAGE]);
        exit;
    }

    // Step 1: Username + Password verification
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';

    if ($username === '' || $password === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Please enter both username and password.']);
        exit;
    }

    $lockRem = nwp_is_locked_out($conn, $ip, $username);
    if ($lockRem > 0) {
        nwp_audit_log($conn, 'login_blocked', 'Login blocked due to brute-force lockout', $username);
        http_response_code(429);
        $mins = (int)ceil($lockRem / 60);
        echo json_encode(['status' => 'error', 'message' => "Account/IP temporarily locked after multiple failed attempts. Try again in $mins minute(s)."]);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, username, password, full_name, role, totp_secret, totp_enabled, must_change_password FROM users WHERE username = ? AND role IN ('admin', 'staff') LIMIT 1");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $res = $stmt->get_result();
    $userRow = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    $passValid = false;
    if ($userRow) {
        $storedHash = (string)$userRow['password'];
        $info = password_get_info($storedHash);
        if (!empty($info['algo'])) {
            if (password_verify($password, $storedHash)) {
                $passValid = true;
                if (nwp_needs_rehash($storedHash)) {
                    $newHash = nwp_hash_password($password);
                    $uStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $uid = (int)$userRow['id'];
                    $uStmt->bind_param('si', $newHash, $uid);
                    $uStmt->execute();
                    $uStmt->close();
                }
            }
        } else {
            // Migrate legacy plaintext password immediately to strong hash and force password rotation
            if ($storedHash !== '' && hash_equals($storedHash, $password)) {
                $passValid = true;
                $newHash = nwp_hash_password($password);
                $uid = (int)$userRow['id'];
                $uStmt = $conn->prepare("UPDATE users SET password = ?, must_change_password = 1 WHERE id = ?");
                $uStmt->bind_param('si', $newHash, $uid);
                $uStmt->execute();
                $uStmt->close();
                $userRow['must_change_password'] = 1;
                nwp_audit_log($conn, 'legacy_password_migrated', 'Upgraded legacy password to strong hash; rotation required', $userRow['username']);
            }
        }
    }

    if (!$passValid) {
        usleep(random_int(300000, 600000));
        nwp_record_login_attempt($conn, $ip, $username, false);
        nwp_audit_log($conn, 'login_failed', 'Invalid username or password', $username);
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Invalid credentials.']);
        exit;
    }

    // Check if 2FA is enabled
    if ((int)$userRow['totp_enabled'] === 1 && !empty($userRow['totp_secret'])) {
        session_regenerate_id(true);
        $_SESSION['pending_2fa'] = [
            'user_id' => (int)$userRow['id'],
            'username' => $userRow['username'],
            'expires_at' => time() + 300
        ];
        echo json_encode([
            'status' => '2fa_required',
            'message' => 'Enter the 6-digit code from your Authenticator app or a backup code.'
        ]);
        exit;
    }

    nwp_complete_admin_login($conn, $userRow, false);
    echo json_encode(['status' => 'success', 'redirect' => NWP_ADMIN_PANEL_PAGE]);
    exit;
}

$csrfToken = nwp_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Admin Security Gateway | NWP Engineering Department</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy-deep: #060d1f;
            --navy-mid: #0f1e3d;
            --gold: #d4af37;
            --gold-soft: rgba(212, 175, 55, 0.16);
            --border: rgba(255, 255, 255, 0.12);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Outfit', sans-serif; }
        body {
            min-height: 100vh;
            background: radial-gradient(circle at top right, #1e3a8a 0%, #0a142d 45%, #050a18 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #f8fafc;
        }
        .gateway-card {
            width: 100%;
            max-width: 430px;
            background: rgba(15, 23, 42, 0.92);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 38px 34px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(212, 175, 55, 0.14);
            backdrop-filter: blur(14px);
        }
        .shield-badge {
            width: 68px;
            height: 68px;
            margin: 0 auto 16px;
            border-radius: 18px;
            background: linear-gradient(135deg, rgba(212,175,55,0.22), rgba(30,58,138,0.45));
            border: 1px solid rgba(212, 175, 55, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
            color: var(--gold);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
        }
        .header { text-align: center; margin-bottom: 26px; }
        .header h1 { font-size: 1.45rem; font-weight: 700; letter-spacing: 0.3px; color: #ffffff; }
        .header p { font-size: 0.86rem; color: #94a3b8; margin-top: 6px; }
        .sec-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 12px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.4px;
            background: rgba(16, 185, 129, 0.12);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.25);
        }
        .form-group { margin-bottom: 18px; position: relative; }
        .form-group label { display: block; font-size: 0.84rem; font-weight: 600; color: #cbd5e1; margin-bottom: 7px; }
        .input-wrap { position: relative; }
        .input-wrap i.left-ico {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 0.95rem;
        }
        .form-control {
            width: 100%;
            padding: 12px 40px 12px 40px;
            background: rgba(2, 6, 23, 0.75);
            border: 1.5px solid #334155;
            border-radius: 10px;
            color: #f8fafc;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px var(--gold-soft);
        }
        .toggle-pass {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 4px;
        }
        .toggle-pass:hover { color: #f8fafc; }
        .hp-field { position: absolute; left: -9999px; opacity: 0; pointer-events: none; }
        .submit-btn {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #d4af37, #b58e1f);
            color: #091124;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform 0.15s, box-shadow 0.2s;
            margin-top: 6px;
        }
        .submit-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 8px 22px rgba(212, 175, 55, 0.35);
        }
        .submit-btn:disabled { opacity: 0.65; cursor: not-allowed; }
        .secondary-btn {
            width: 100%;
            margin-top: 10px;
            padding: 10px;
            background: transparent;
            border: 1px solid #334155;
            border-radius: 10px;
            color: #cbd5e1;
            font-size: 0.86rem;
            cursor: pointer;
        }
        .secondary-btn:hover { background: rgba(255,255,255,0.05); }
        .alert-box {
            display: none;
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 0.86rem;
            margin-bottom: 18px;
            line-height: 1.45;
        }
        .alert-box.error {
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
        }
        .alert-box.info {
            background: rgba(59, 130, 246, 0.14);
            border: 1px solid rgba(59, 130, 246, 0.4);
            color: #93c5fd;
        }
        .footer-note {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid rgba(255,255,255,0.08);
            text-align: center;
            font-size: 0.78rem;
            color: #64748b;
        }
        .totp-input {
            text-align: center;
            letter-spacing: 5px;
            font-size: 1.25rem;
            font-weight: 700;
            padding-left: 15px !important;
            padding-right: 15px !important;
        }
        #step2Form { display: none; }
    </style>
</head>
<body>
    <div class="gateway-card">
        <div class="header">
            <div class="shield-badge"><i class="fas fa-shield-halved"></i></div>
            <h1>Admin Security Gateway</h1>
            <p>NWP Engineering Department Administration</p>
            <div class="sec-pill"><i class="fas fa-lock"></i> Protected by CSRF, Rate-Limiting &amp; 2FA</div>
        </div>

        <div id="alertBox" class="alert-box error" role="alert"></div>

        <!-- Step 1: Credentials -->
        <form id="step1Form" autocomplete="off">
            <input type="hidden" id="csrfToken" value="<?= nwp_e($csrfToken) ?>">
            <input type="text" name="website_url" id="hpWebsite" class="hp-field" tabindex="-1" autocomplete="off">

            <div class="form-group">
                <label for="username">Administrator Username</label>
                <div class="input-wrap">
                    <i class="fas fa-user-shield left-ico"></i>
                    <input type="text" id="username" class="form-control" placeholder="Enter admin username" required autofocus>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <i class="fas fa-key left-ico"></i>
                    <input type="password" id="password" class="form-control" placeholder="Enter password" required>
                    <button type="button" class="toggle-pass" id="togglePass" aria-label="Toggle password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" id="step1Btn" class="submit-btn">
                <span>Verify &amp; Sign In</span> <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <!-- Step 2: 2FA Verification -->
        <form id="step2Form" autocomplete="off">
            <div class="form-group">
                <label for="totpCode">Authenticator 6-Digit Code (or Backup Code)</label>
                <div class="input-wrap">
                    <input type="text" id="totpCode" class="form-control totp-input" placeholder="000000" maxlength="12" required>
                </div>
                <p style="font-size:0.78rem; color:#94a3b8; margin-top:8px; text-align:center;">
                    Open Google Authenticator / Authy, or enter an emergency recovery code (e.g. ABCD-1234).
                </p>
            </div>
            <button type="submit" id="step2Btn" class="submit-btn">
                <i class="fas fa-check-double"></i> <span>Complete Verification</span>
            </button>
            <button type="button" id="backStep1Btn" class="secondary-btn">
                <i class="fas fa-arrow-left"></i> Back to Credentials
            </button>
        </form>

        <div class="footer-note">
            All authentication events and IP addresses are logged for security auditing.
        </div>
    </div>

    <script nonce="<?= nwp_e($cspNonce) ?>">
        const alertBox = document.getElementById('alertBox');
        const step1Form = document.getElementById('step1Form');
        const step2Form = document.getElementById('step2Form');
        const step1Btn = document.getElementById('step1Btn');
        const step2Btn = document.getElementById('step2Btn');
        const csrfInput = document.getElementById('csrfToken');
        const passInput = document.getElementById('password');
        const togglePass = document.getElementById('togglePass');

        function showAlert(msg, type = 'error') {
            alertBox.className = 'alert-box ' + type;
            alertBox.textContent = msg;
            alertBox.style.display = 'block';
        }
        function hideAlert() {
            alertBox.style.display = 'none';
        }

        togglePass.addEventListener('click', () => {
            const isPwd = passInput.type === 'password';
            passInput.type = isPwd ? 'text' : 'password';
            togglePass.innerHTML = isPwd ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        });

        step1Form.addEventListener('submit', async (e) => {
            e.preventDefault();
            hideAlert();
            step1Btn.disabled = true;
            step1Btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Authenticating...</span>';

            try {
                const fd = new FormData();
                fd.append('step', 'credentials');
                fd.append('csrf_token', csrfInput.value);
                fd.append('website_url', document.getElementById('hpWebsite').value);
                fd.append('username', document.getElementById('username').value.trim());
                fd.append('password', passInput.value);

                const res = await fetch('nwp-ctrl-login.php', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin'
                });
                const data = await res.json();

                if (data.status === 'success') {
                    window.location.href = data.redirect || 'nwp-ctrl-panel.php';
                    return;
                }
                if (data.status === '2fa_required') {
                    step1Form.style.display = 'none';
                    step2Form.style.display = 'block';
                    showAlert(data.message || 'Two-factor verification required.', 'info');
                    document.getElementById('totpCode').focus();
                } else {
                    showAlert(data.message || 'Authentication failed.', 'error');
                }
            } catch (err) {
                showAlert('Network or server error occurred. Please try again.', 'error');
            } finally {
                step1Btn.disabled = false;
                step1Btn.innerHTML = '<span>Verify &amp; Sign In</span> <i class="fas fa-arrow-right"></i>';
            }
        });

        step2Form.addEventListener('submit', async (e) => {
            e.preventDefault();
            hideAlert();
            step2Btn.disabled = true;
            step2Btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Verifying...</span>';

            try {
                const fd = new FormData();
                fd.append('step', 'verify_2fa');
                fd.append('csrf_token', csrfInput.value);
                fd.append('totp_code', document.getElementById('totpCode').value.trim());

                const res = await fetch('nwp-ctrl-login.php', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin'
                });
                const data = await res.json();

                if (data.status === 'success') {
                    window.location.href = data.redirect || 'nwp-ctrl-panel.php';
                    return;
                }
                if (data.code === 'NO_PENDING_2FA') {
                    step2Form.style.display = 'none';
                    step1Form.style.display = 'block';
                }
                showAlert(data.message || 'Verification failed.', 'error');
            } catch (err) {
                showAlert('Verification request failed.', 'error');
            } finally {
                step2Btn.disabled = false;
                step2Btn.innerHTML = '<i class="fas fa-check-double"></i> <span>Complete Verification</span>';
            }
        });

        document.getElementById('backStep1Btn').addEventListener('click', () => {
            hideAlert();
            step2Form.style.display = 'none';
            step1Form.style.display = 'block';
            document.getElementById('totpCode').value = '';
        });
    </script>
</body>
</html>
