<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/secure_core/security.php';

nwp_send_security_headers('api');

if (isset($db_connection_error) && $db_connection_error !== null) {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Database unavailable."]);
    exit;
}

nwp_ensure_security_schema($conn);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        nwp_require_admin_api('admin', false);
        $sql = "SELECT id, username, role, totp_enabled, last_login_at FROM users WHERE role IN ('admin', 'staff') ORDER BY id ASC";
        $result = $conn->query($sql);
        $users = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
        }
        echo json_encode(["status" => "success", "users" => $users], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('admin', true);
        if (!isset($_POST['username']) || !isset($_POST['password'])) {
            echo json_encode(["status" => "error", "message" => "Missing username or password"]);
            exit;
        }
        $username = trim((string)$_POST['username']);
        $password = (string)$_POST['password'];
        $role = isset($_POST['role']) ? trim((string)$_POST['role']) : 'staff';

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            echo json_encode(["status" => "error", "message" => "Username must be 3-50 characters (letters, numbers, _, ., - only)."]);
            exit;
        }
        if (!in_array($role, ['admin', 'staff'], true)) {
            echo json_encode(["status" => "error", "message" => "Invalid role. Only 'admin' and 'staff' are permitted."]);
            exit;
        }
        $pwErr = nwp_validate_password_strength($password);
        if ($pwErr !== null) {
            echo json_encode(["status" => "error", "message" => $pwErr]);
            exit;
        }

        $passwordHash = nwp_hash_password($password);
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, full_name, must_change_password) VALUES (?, ?, ?, ?, 0)");
        $stmt->bind_param('ssss', $username, $passwordHash, $role, $username);
        if ($stmt->execute()) {
            $stmt->close();
            nwp_audit_log($conn, 'user_created', "Created $role account: $username");
            echo json_encode(["status" => "success", "message" => "User added successfully"]);
        } else {
            $errCode = $stmt->errno;
            error_log('manage_users POST error: ' . $stmt->error);
            $stmt->close();
            $msg = ($errCode === 1062) ? "Username already exists." : "Error adding user.";
            echo json_encode(["status" => "error", "message" => $msg]);
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('admin', true);
        if (!isset($_GET['username'])) {
            echo json_encode(["status" => "error", "message" => "Missing username"]);
            exit;
        }
        $username = trim((string)$_GET['username']);
        if ($username === 'admin' || (isset($_SESSION['admin_username']) && $username === $_SESSION['admin_username'])) {
            echo json_encode(["status" => "error", "message" => "Cannot delete primary admin or your own active account."]);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        if ($stmt->execute()) {
            $stmt->close();
            nwp_audit_log($conn, 'user_deleted', "Deleted user account: $username");
            echo json_encode(["status" => "success", "message" => "User deleted successfully"]);
        } else {
            error_log('manage_users DELETE error: ' . $stmt->error);
            $stmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting user."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
