<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/secure_core/security.php';

nwp_send_security_headers('api');

if (isset($db_connection_error) && $db_connection_error !== null) {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Database unavailable."], JSON_UNESCAPED_UNICODE);
    exit;
}

nwp_ensure_security_schema($conn);

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

// === CREATE TABLE IF NOT EXISTS ===
$conn->query("CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(200) DEFAULT '',
    rating TINYINT DEFAULT 0,
    message TEXT NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// === ADD FEEDBACK (Public POST, rate-limited & sanitized) ===
if ($action === 'add') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $ip = nwp_client_ip();
    $windowStart = date('Y-m-d H:i:s', time() - NWP_FEEDBACK_WINDOW_SECONDS);
    $rStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM feedback_rate_limits WHERE ip_address = ? AND submitted_at >= ?");
    if ($rStmt) {
        $rStmt->bind_param('ss', $ip, $windowStart);
        $rStmt->execute();
        $rRes = $rStmt->get_result();
        $rRow = $rRes ? $rRes->fetch_assoc() : null;
        $rStmt->close();
        if ($rRow && (int)$rRow['cnt'] >= NWP_FEEDBACK_MAX_PER_WINDOW) {
            http_response_code(429);
            echo json_encode(['status' => 'error', 'message' => 'Too many submissions. Please try again in a few minutes.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $emailRaw = trim((string)($_POST['email'] ?? ''));
    $rating = intval($_POST['rating'] ?? 0);
    $message = trim((string)($_POST['message'] ?? ''));

    // Strip CR/LF from header-sensitive fields to prevent Email Header Injection
    $name = str_replace(["\r", "\n"], ' ', $name);
    $emailClean = str_replace(["\r", "\n"], '', $emailRaw);

    if ($name === '' || $message === '') {
        echo json_encode(['status' => 'error', 'message' => 'Name and message are required.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (strlen($name) > 150 || strlen($emailClean) > 200 || strlen($message) > 5000) {
        echo json_encode(['status' => 'error', 'message' => 'Input exceeds allowed character length.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $validEmail = ($emailClean !== '' && filter_var($emailClean, FILTER_VALIDATE_EMAIL)) ? $emailClean : '';
    if ($emailClean !== '' && $validEmail === '') {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($rating < 0 || $rating > 5) {
        $rating = 0;
    }

    $stmt = $conn->prepare("INSERT INTO feedback (name, email, rating, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssis", $name, $validEmail, $rating, $message);
    if ($stmt->execute()) {
        $stmt->close();

        // Record rate-limit entry & prune older entries
        $insLimit = $conn->prepare("INSERT INTO feedback_rate_limits (ip_address) VALUES (?)");
        if ($insLimit) {
            $insLimit->bind_param('s', $ip);
            @$insLimit->execute();
            $insLimit->close();
        }
        $pruneAt = date('Y-m-d H:i:s', time() - 3600);
        $pStmt = $conn->prepare("DELETE FROM feedback_rate_limits WHERE submitted_at < ?");
        if ($pStmt) {
            $pStmt->bind_param('s', $pruneAt);
            @$pStmt->execute();
            $pStmt->close();
        }

        // === SEND EMAIL NOTIFICATION ===
        $to = 'info@engdept.nw.gov.lk';
        $subject = 'New Feedback Received - NWP Engineering Website';
        $stars = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);

        $body  = "=== New Feedback / Suggestion ===\n\n";
        $body .= "Name    : $name\n";
        $body .= "Email   : " . ($validEmail ?: 'Not provided') . "\n";
        $body .= "Rating  : $stars ($rating/5)\n";
        $body .= "Date    : " . date('Y-m-d H:i:s') . "\n\n";
        $body .= "--- Message ---\n";
        $body .= "$message\n\n";
        $body .= "-------------------------------\n";
        $body .= "Sent from NWP Engineering Department Website\n";

        $replyTo = $validEmail !== '' ? $validEmail : 'noreply@engdept.nw.gov.lk';
        $headers  = "From: NWP Website <noreply@engdept.nw.gov.lk>\r\n";
        $headers .= "Reply-To: " . $replyTo . "\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

        @mail($to, $subject, $body, $headers);

        echo json_encode(['status' => 'success', 'message' => 'Feedback saved.'], JSON_UNESCAPED_UNICODE);
    } else {
        error_log('manage_feedback add error: ' . $stmt->error);
        $stmt->close();
        echo json_encode(['status' => 'error', 'message' => 'Database error.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// === LIST FEEDBACK (admin use only) ===
if ($action === 'list') {
    nwp_require_admin_api('staff', false);
    $result = $conn->query("SELECT id, name, email, rating, message, submitted_at FROM feedback ORDER BY submitted_at DESC");
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    echo json_encode(['status' => 'success', 'feedback' => $rows], JSON_UNESCAPED_UNICODE);
    exit;
}

// === DELETE FEEDBACK (admin POST + CSRF only) ===
if ($action === 'delete') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    nwp_require_admin_api('staff', true);
    $id = intval($_POST['id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM feedback WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    nwp_audit_log($conn, 'feedback_deleted', "Deleted feedback ID #$id");
    echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Unknown action.'], JSON_UNESCAPED_UNICODE);
