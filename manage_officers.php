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

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $sql = "SELECT id, name, name_si, name_ta, title, title_si, title_ta, phone, category, division, email, photo_url FROM officers ORDER BY id DESC";
        $result = $conn->query($sql);
        $officers = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $officers[] = $row;
            }
            echo json_encode(["status" => "success", "officers" => $officers], JSON_UNESCAPED_UNICODE);
        } else {
            error_log('manage_officers GET error: ' . $conn->error);
            echo json_encode(["status" => "error", "message" => "Database query failed."], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        foreach (['name_si' => 'VARCHAR(150)', 'name_ta' => 'VARCHAR(150)', 'title_si' => 'VARCHAR(150)', 'title_ta' => 'VARCHAR(150)'] as $col => $ctype) {
            $chk = $conn->query("SHOW COLUMNS FROM officers LIKE '$col'");
            if ($chk && $chk->num_rows == 0) {
                $conn->query("ALTER TABLE officers ADD COLUMN $col $ctype DEFAULT NULL");
            }
        }

        if (!isset($_POST['name']) || !isset($_POST['title']) || !isset($_POST['phone']) || !isset($_POST['category'])) {
            echo json_encode(["status" => "error", "message" => "Missing required fields (name, title, phone, category)"]);
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $name = (string)$_POST['name'];
        $name_si = !empty($_POST['name_si']) ? (string)$_POST['name_si'] : $name;
        $name_ta = !empty($_POST['name_ta']) ? (string)$_POST['name_ta'] : $name;
        $title = (string)$_POST['title'];
        $title_si = !empty($_POST['title_si']) ? (string)$_POST['title_si'] : $title;
        $title_ta = !empty($_POST['title_ta']) ? (string)$_POST['title_ta'] : $title;
        $phone = (string)$_POST['phone'];
        $category = (string)$_POST['category'];
        $division = isset($_POST['division']) ? (string)$_POST['division'] : ($category === 'div' ? 'Division Office' : 'Head Office');
        $email = isset($_POST['email']) && $_POST['email'] !== '' ? (string)$_POST['email'] : null;
        $photo_url = null;

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = nwp_handle_upload($_FILES['photo'], 'image', 'officer', 'uploads/');
            if (!$upload['ok']) {
                echo json_encode(["status" => "error", "message" => $upload['error']], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $photo_url = $upload['path'];

            if ($id > 0) {
                $oldStmt = $conn->prepare("SELECT photo_url FROM officers WHERE id = ?");
                $oldStmt->bind_param('i', $id);
                $oldStmt->execute();
                $oldRes = $oldStmt->get_result();
                if ($oldRes && $oldRow = $oldRes->fetch_assoc()) {
                    nwp_safe_delete_upload($oldRow['photo_url']);
                }
                $oldStmt->close();
            }
        }

        if ($id > 0) {
            if ($photo_url !== null) {
                $stmt = $conn->prepare("UPDATE officers SET name = ?, name_si = ?, name_ta = ?, title = ?, title_si = ?, title_ta = ?, phone = ?, category = ?, division = ?, email = ?, photo_url = ? WHERE id = ?");
                $stmt->bind_param('sssssssssssi', $name, $name_si, $name_ta, $title, $title_si, $title_ta, $phone, $category, $division, $email, $photo_url, $id);
            } else {
                $stmt = $conn->prepare("UPDATE officers SET name = ?, name_si = ?, name_ta = ?, title = ?, title_si = ?, title_ta = ?, phone = ?, category = ?, division = ?, email = ? WHERE id = ?");
                $stmt->bind_param('ssssssssssi', $name, $name_si, $name_ta, $title, $title_si, $title_ta, $phone, $category, $division, $email, $id);
            }
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Officer updated successfully", "id" => $id], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_officers update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating officer."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO officers (name, name_si, name_ta, title, title_si, title_ta, phone, category, division, email, photo_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('sssssssssss', $name, $name_si, $name_ta, $title, $title_si, $title_ta, $phone, $category, $division, $email, $photo_url);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Officer added successfully", "id" => $newId], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_officers insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error adding officer."], JSON_UNESCAPED_UNICODE);
            }
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('staff', true);
        if (!isset($_GET['id'])) {
            echo json_encode(["status" => "error", "message" => "Missing officer ID"]);
            exit;
        }
        $id = intval($_GET['id']);

        $selStmt = $conn->prepare("SELECT photo_url FROM officers WHERE id = ?");
        $selStmt->bind_param('i', $id);
        $selStmt->execute();
        $res = $selStmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            nwp_safe_delete_upload($row['photo_url']);
        }
        $selStmt->close();

        $delStmt = $conn->prepare("DELETE FROM officers WHERE id = ?");
        $delStmt->bind_param('i', $id);
        if ($delStmt->execute()) {
            $delStmt->close();
            echo json_encode(["status" => "success", "message" => "Officer deleted successfully"]);
        } else {
            error_log('manage_officers delete error: ' . $delStmt->error);
            $delStmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting officer."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
