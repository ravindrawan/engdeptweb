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
        $sql = "SELECT id, category, title, title_si, title_ta, url, image_url FROM important_links ORDER BY id DESC";
        $result = $conn->query($sql);
        $links = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $links[] = $row;
            }
        }
        echo json_encode(["status" => "success", "links" => $links], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        foreach (['title_si' => 'VARCHAR(255)', 'title_ta' => 'VARCHAR(255)'] as $col => $ctype) {
            $chk = $conn->query("SHOW COLUMNS FROM important_links LIKE '$col'");
            if ($chk && $chk->num_rows == 0) {
                $conn->query("ALTER TABLE important_links ADD COLUMN $col $ctype DEFAULT NULL");
            }
        }

        if (!isset($_POST['category']) || !isset($_POST['title']) || !isset($_POST['url'])) {
            echo json_encode(["status" => "error", "message" => "Missing required fields (category, title, url)"]);
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $category = (string)$_POST['category'];
        $title = (string)$_POST['title'];
        $title_si = !empty($_POST['title_si']) ? (string)$_POST['title_si'] : $title;
        $title_ta = !empty($_POST['title_ta']) ? (string)$_POST['title_ta'] : $title;
        $url = (string)$_POST['url'];
        $image_url = null;

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = nwp_handle_upload($_FILES['image'], 'image', 'link', 'uploads/');
            if (!$upload['ok']) {
                echo json_encode(["status" => "error", "message" => $upload['error']], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $image_url = $upload['path'];

            if ($id > 0) {
                $oldStmt = $conn->prepare("SELECT image_url FROM important_links WHERE id = ?");
                $oldStmt->bind_param('i', $id);
                $oldStmt->execute();
                $oldRes = $oldStmt->get_result();
                if ($oldRes && $oldRow = $oldRes->fetch_assoc()) {
                    nwp_safe_delete_upload($oldRow['image_url']);
                }
                $oldStmt->close();
            }
        }

        if ($id > 0) {
            if ($image_url !== null) {
                $stmt = $conn->prepare("UPDATE important_links SET category = ?, title = ?, title_si = ?, title_ta = ?, url = ?, image_url = ? WHERE id = ?");
                $stmt->bind_param('ssssssi', $category, $title, $title_si, $title_ta, $url, $image_url, $id);
            } else {
                $stmt = $conn->prepare("UPDATE important_links SET category = ?, title = ?, title_si = ?, title_ta = ?, url = ? WHERE id = ?");
                $stmt->bind_param('sssssi', $category, $title, $title_si, $title_ta, $url, $id);
            }
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Link updated successfully", "id" => $id], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_links update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating link."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO important_links (category, title, title_si, title_ta, url, image_url) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssss', $category, $title, $title_si, $title_ta, $url, $image_url);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Link added successfully", "id" => $newId], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_links insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error adding link."], JSON_UNESCAPED_UNICODE);
            }
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('staff', true);
        if (!isset($_GET['id'])) {
            echo json_encode(["status" => "error", "message" => "Missing ID"]);
            exit;
        }
        $id = intval($_GET['id']);

        $selStmt = $conn->prepare("SELECT image_url FROM important_links WHERE id = ?");
        $selStmt->bind_param('i', $id);
        $selStmt->execute();
        $res = $selStmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            nwp_safe_delete_upload($row['image_url']);
        }
        $selStmt->close();

        $delStmt = $conn->prepare("DELETE FROM important_links WHERE id = ?");
        $delStmt->bind_param('i', $id);
        if ($delStmt->execute()) {
            $delStmt->close();
            echo json_encode(["status" => "success", "message" => "Link deleted successfully"]);
        } else {
            error_log('manage_links delete error: ' . $delStmt->error);
            $delStmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting link."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
