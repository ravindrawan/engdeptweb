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
        $sql = "SELECT id, title, title_si, title_ta, description, description_si, description_ta, category, file_url, icon_class FROM downloads ORDER BY id DESC";
        $result = $conn->query($sql);
        $downloads = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $row['desc'] = $row['description'];
                $row['icon'] = $row['icon_class'];
                $downloads[] = $row;
            }
        }
        echo json_encode(["status" => "success", "downloads" => $downloads], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        foreach (['title_si' => 'VARCHAR(150)', 'title_ta' => 'VARCHAR(150)', 'description_si' => 'TEXT', 'description_ta' => 'TEXT'] as $col => $ctype) {
            $chk = $conn->query("SHOW COLUMNS FROM downloads LIKE '$col'");
            if ($chk && $chk->num_rows == 0) {
                $conn->query("ALTER TABLE downloads ADD COLUMN $col $ctype DEFAULT NULL");
            }
        }

        if (!isset($_POST['title']) || !isset($_POST['description']) || !isset($_POST['category'])) {
            echo json_encode(["status" => "error", "message" => "Missing required fields (title, description, category)"]);
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $title = (string)$_POST['title'];
        $title_si = !empty($_POST['title_si']) ? (string)$_POST['title_si'] : $title;
        $title_ta = !empty($_POST['title_ta']) ? (string)$_POST['title_ta'] : $title;
        $description = (string)$_POST['description'];
        $description_si = !empty($_POST['description_si']) ? (string)$_POST['description_si'] : $description;
        $description_ta = !empty($_POST['description_ta']) ? (string)$_POST['description_ta'] : $description;
        $category = (string)$_POST['category'];

        $file_url = null;
        $icon_class = null;

        if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = nwp_handle_upload($_FILES['file'], 'document', 'doc', 'uploads/');
            if (!$upload['ok']) {
                echo json_encode(["status" => "error", "message" => $upload['error']], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $file_url = $upload['path'];
            $ext = $upload['ext'];
            $icon_class = 'fa-file-alt';
            if ($ext === 'pdf') {
                $icon_class = 'fa-file-pdf';
            } elseif (in_array($ext, ['doc', 'docx'], true)) {
                $icon_class = 'fa-file-word';
            } elseif (in_array($ext, ['xls', 'xlsx'], true)) {
                $icon_class = 'fa-file-excel';
            } elseif (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
                $icon_class = 'fa-file-image';
            }

            if ($id > 0) {
                $oldStmt = $conn->prepare("SELECT file_url FROM downloads WHERE id = ?");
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
                $stmt = $conn->prepare("UPDATE downloads SET title = ?, title_si = ?, title_ta = ?, description = ?, description_si = ?, description_ta = ?, category = ?, file_url = ?, icon_class = ? WHERE id = ?");
                $stmt->bind_param('sssssssssi', $title, $title_si, $title_ta, $description, $description_si, $description_ta, $category, $file_url, $icon_class, $id);
            } else {
                $stmt = $conn->prepare("UPDATE downloads SET title = ?, title_si = ?, title_ta = ?, description = ?, description_si = ?, description_ta = ?, category = ? WHERE id = ?");
                $stmt->bind_param('sssssssi', $title, $title_si, $title_ta, $description, $description_si, $description_ta, $category, $id);
            }
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode([
                    "status" => "success",
                    "message" => "Document updated successfully",
                    "id" => $id,
                    "file_url" => ($file_url !== null) ? $file_url : ''
                ], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_downloads update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating document."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            $final_file_url = ($file_url !== null) ? $file_url : '#';
            $final_icon_class = ($icon_class !== null) ? $icon_class : 'fa-file-alt';
            $stmt = $conn->prepare("INSERT INTO downloads (title, title_si, title_ta, description, description_si, description_ta, category, file_url, icon_class) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('sssssssss', $title, $title_si, $title_ta, $description, $description_si, $description_ta, $category, $final_file_url, $final_icon_class);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode([
                    "status" => "success",
                    "message" => "Document uploaded successfully",
                    "id" => $newId,
                    "file_url" => $final_file_url
                ], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_downloads insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error saving download."], JSON_UNESCAPED_UNICODE);
            }
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('staff', true);
        if (!isset($_GET['id'])) {
            echo json_encode(["status" => "error", "message" => "Missing download ID"]);
            exit;
        }
        $id = intval($_GET['id']);

        $selStmt = $conn->prepare("SELECT file_url FROM downloads WHERE id = ?");
        $selStmt->bind_param('i', $id);
        $selStmt->execute();
        $res = $selStmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            nwp_safe_delete_upload($row['file_url']);
        }
        $selStmt->close();

        $delStmt = $conn->prepare("DELETE FROM downloads WHERE id = ?");
        $delStmt->bind_param('i', $id);
        if ($delStmt->execute()) {
            $delStmt->close();
            echo json_encode(["status" => "success", "message" => "Document deleted successfully"]);
        } else {
            error_log('manage_downloads delete error: ' . $delStmt->error);
            $delStmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting document."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
