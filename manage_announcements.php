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

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $sql = "SELECT id, category, title, title_si, title_ta, url, badge, badge_si, badge_ta FROM announcements ORDER BY id DESC";
        $result = $conn->query($sql);
        $announcements = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $announcements[] = $row;
            }
        }
        echo json_encode(["status" => "success", "announcements" => $announcements], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        foreach (['title_si' => 'VARCHAR(255)', 'title_ta' => 'VARCHAR(255)', 'badge_si' => 'VARCHAR(50)', 'badge_ta' => 'VARCHAR(50)'] as $col => $ctype) {
            $chk = $conn->query("SHOW COLUMNS FROM announcements LIKE '$col'");
            if ($chk && $chk->num_rows == 0) {
                $conn->query("ALTER TABLE announcements ADD COLUMN $col $ctype DEFAULT NULL");
            }
        }

        if (!isset($_POST['category']) || !isset($_POST['title'])) {
            echo json_encode(["status" => "error", "message" => "Missing required fields (category, title)"], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $category = (string)$_POST['category'];
        $title = (string)$_POST['title'];
        $title_si = !empty($_POST['title_si']) ? (string)$_POST['title_si'] : $title;
        $title_ta = !empty($_POST['title_ta']) ? (string)$_POST['title_ta'] : $title;
        $url = isset($_POST['url']) && !empty($_POST['url']) ? (string)$_POST['url'] : '#';
        $badge = isset($_POST['badge']) && !empty($_POST['badge']) ? (string)$_POST['badge'] : null;
        $badge_si = isset($_POST['badge_si']) && !empty($_POST['badge_si']) ? (string)$_POST['badge_si'] : $badge;
        $badge_ta = isset($_POST['badge_ta']) && !empty($_POST['badge_ta']) ? (string)$_POST['badge_ta'] : $badge;

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE announcements SET category = ?, title = ?, title_si = ?, title_ta = ?, url = ?, badge = ?, badge_si = ?, badge_ta = ? WHERE id = ?");
            $stmt->bind_param('ssssssssi', $category, $title, $title_si, $title_ta, $url, $badge, $badge_si, $badge_ta, $id);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Announcement updated successfully", "id" => $id], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_announcements update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating announcement."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO announcements (category, title, title_si, title_ta, url, badge, badge_si, badge_ta) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssssss', $category, $title, $title_si, $title_ta, $url, $badge, $badge_si, $badge_ta);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Announcement added successfully", "id" => $newId], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_announcements insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error adding announcement."], JSON_UNESCAPED_UNICODE);
            }
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('staff', true);
        if (!isset($_GET['id'])) {
            echo json_encode(["status" => "error", "message" => "Missing ID"], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(["status" => "success", "message" => "Announcement deleted successfully"], JSON_UNESCAPED_UNICODE);
        } else {
            error_log('manage_announcements delete error: ' . $stmt->error);
            $stmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting announcement."], JSON_UNESCAPED_UNICODE);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"], JSON_UNESCAPED_UNICODE);
        break;
}

if ($conn) $conn->close();
