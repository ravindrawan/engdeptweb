<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/secure_core/security.php';
require_once __DIR__ . '/secure_core/upload_guard.php';

nwp_send_security_headers('api');

if (isset($db_connection_error) && $db_connection_error !== null) {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Database unavailable."], JSON_UNESCAPED_UNICODE);
    exit;
}

function nwp_is_valid_iso_date($dateStr) {
    if (!is_string($dateStr) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    return ($dt && $dt->format('Y-m-d') === $dateStr);
}

function nwp_add_one_month($dateStr) {
    if (!nwp_is_valid_iso_date($dateStr)) {
        $dateStr = date('Y-m-d');
    }
    list($y, $m, $d) = array_map('intval', explode('-', $dateStr));
    $m += 1;
    if ($m > 12) {
        $m = 1;
        $y += 1;
    }
    $daysInTargetMonth = (int)date('t', mktime(0, 0, 0, $m, 1, $y));
    $targetDay = min($d, $daysInTargetMonth);
    return sprintf('%04d-%02d-%02d', $y, $m, $targetDay);
}

function nwp_ensure_procurements_expiry_schema($conn) {
    $chk = $conn->query("SHOW COLUMNS FROM procurements LIKE 'expiry_date'");
    if ($chk && $chk->num_rows == 0) {
        $conn->query("ALTER TABLE procurements ADD COLUMN expiry_date DATE DEFAULT NULL AFTER publish_date");
    }
    $conn->query("UPDATE procurements SET expiry_date = DATE_ADD(publish_date, INTERVAL 1 MONTH) WHERE expiry_date IS NULL");
    $conn->query("UPDATE procurements SET status = 'expired' WHERE status = 'active' AND COALESCE(expiry_date, DATE_ADD(publish_date, INTERVAL 1 MONTH)) < CURDATE()");
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        nwp_ensure_procurements_expiry_schema($conn);
        $activeOnly = (isset($_GET['active_only']) && $_GET['active_only'] === '1');
        $whereSql = $activeOnly ? " WHERE status = 'active'" : "";
        $sql = "SELECT id, title, title_si, title_ta, publish_date, expiry_date, file_url, status FROM procurements" . $whereSql . " ORDER BY (status = 'active') DESC, publish_date DESC, id DESC";
        $result = $conn->query($sql);
        $procurements = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                if (empty($row['expiry_date'])) {
                    $row['expiry_date'] = nwp_add_one_month($row['publish_date']);
                }
                $procurements[] = $row;
            }
        }
        echo json_encode(["status" => "success", "procurements" => $procurements], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        foreach (['title_si' => 'VARCHAR(255)', 'title_ta' => 'VARCHAR(255)'] as $col => $ctype) {
            $chk = $conn->query("SHOW COLUMNS FROM procurements LIKE '$col'");
            if ($chk && $chk->num_rows == 0) {
                $conn->query("ALTER TABLE procurements ADD COLUMN $col $ctype DEFAULT NULL");
            }
        }
        nwp_ensure_procurements_expiry_schema($conn);

        if (!isset($_POST['title'])) {
            echo json_encode(["status" => "error", "message" => "Missing title"]);
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $title = (string)$_POST['title'];
        $title_si = !empty($_POST['title_si']) ? (string)$_POST['title_si'] : $title;
        $title_ta = !empty($_POST['title_ta']) ? (string)$_POST['title_ta'] : $title;
        $status = (isset($_POST['status']) && $_POST['status'] === 'expired') ? 'expired' : 'active';
        $file_url = null;

        $publish_date = null;
        if (isset($_POST['publish_date']) && nwp_is_valid_iso_date(trim((string)$_POST['publish_date']))) {
            $publish_date = trim((string)$_POST['publish_date']);
        } elseif ($id > 0) {
            $pdStmt = $conn->prepare("SELECT publish_date FROM procurements WHERE id = ?");
            $pdStmt->bind_param('i', $id);
            $pdStmt->execute();
            $pdRes = $pdStmt->get_result();
            if ($pdRes && $pdRow = $pdRes->fetch_assoc()) {
                $publish_date = $pdRow['publish_date'];
            }
            $pdStmt->close();
        }
        if (!$publish_date || !nwp_is_valid_iso_date($publish_date)) {
            $publish_date = date('Y-m-d');
        }

        $expiry_date = null;
        if (isset($_POST['expiry_date']) && nwp_is_valid_iso_date(trim((string)$_POST['expiry_date']))) {
            $expiry_date = trim((string)$_POST['expiry_date']);
        } else {
            $expiry_date = nwp_add_one_month($publish_date);
        }

        if ($expiry_date < date('Y-m-d')) {
            $status = 'expired';
        }

        if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = nwp_handle_upload($_FILES['file'], 'document', 'tender', 'uploads/');
            if (!$upload['ok']) {
                echo json_encode(["status" => "error", "message" => $upload['error']], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $file_url = $upload['path'];

            if ($id > 0) {
                $oldStmt = $conn->prepare("SELECT file_url FROM procurements WHERE id = ?");
                $oldStmt->bind_param('i', $id);
                $oldStmt->execute();
                $oldRes = $oldStmt->get_result();
                if ($oldRes && $oldRow = $oldRes->fetch_assoc()) {
                    nwp_safe_delete_upload($oldRow['file_url']);
                }
                $oldStmt->close();
            }
        }

        if ($id > 0) {
            if ($file_url !== null) {
                $stmt = $conn->prepare("UPDATE procurements SET title = ?, title_si = ?, title_ta = ?, publish_date = ?, expiry_date = ?, status = ?, file_url = ? WHERE id = ?");
                $stmt->bind_param('sssssssi', $title, $title_si, $title_ta, $publish_date, $expiry_date, $status, $file_url, $id);
            } else {
                $stmt = $conn->prepare("UPDATE procurements SET title = ?, title_si = ?, title_ta = ?, publish_date = ?, expiry_date = ?, status = ? WHERE id = ?");
                $stmt->bind_param('ssssssi', $title, $title_si, $title_ta, $publish_date, $expiry_date, $status, $id);
            }
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Procurement notice updated successfully", "id" => $id, "publish_date" => $publish_date, "expiry_date" => $expiry_date, "effective_status" => $status], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_procurements update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating notice."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            $final_file_url = ($file_url !== null) ? $file_url : '#';
            $stmt = $conn->prepare("INSERT INTO procurements (title, title_si, title_ta, publish_date, expiry_date, file_url, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('sssssss', $title, $title_si, $title_ta, $publish_date, $expiry_date, $final_file_url, $status);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Procurement notice added successfully", "id" => $newId, "publish_date" => $publish_date, "expiry_date" => $expiry_date, "effective_status" => $status], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_procurements insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error adding notice."], JSON_UNESCAPED_UNICODE);
            }
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('staff', true);
        if (!isset($_GET['id'])) {
            echo json_encode(["status" => "error", "message" => "Missing notice ID"]);
            exit;
        }
        $id = intval($_GET['id']);

        $selStmt = $conn->prepare("SELECT file_url FROM procurements WHERE id = ?");
        $selStmt->bind_param('i', $id);
        $selStmt->execute();
        $res = $selStmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            nwp_safe_delete_upload($row['file_url']);
        }
        $selStmt->close();

        $delStmt = $conn->prepare("DELETE FROM procurements WHERE id = ?");
        $delStmt->bind_param('i', $id);
        if ($delStmt->execute()) {
            $delStmt->close();
            echo json_encode(["status" => "success", "message" => "Procurement notice deleted successfully"]);
        } else {
            error_log('manage_procurements delete error: ' . $delStmt->error);
            $delStmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting notice."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
