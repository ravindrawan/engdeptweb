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

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $sql = "SELECT id, title_en, title_si, title_ta, description_en, description_si, description_ta, icon_class FROM achievements ORDER BY id DESC";
        $result = $conn->query($sql);
        $achievements = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $achievements[] = $row;
            }
        }
        echo json_encode(["status" => "success", "achievements" => $achievements], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        if (!isset($_POST['title_en']) || !isset($_POST['description_en'])) {
            echo json_encode(["status" => "error", "message" => "Missing required fields (title_en, description_en)"]);
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $title_en = (string)$_POST['title_en'];
        $title_si = isset($_POST['title_si']) ? (string)$_POST['title_si'] : '';
        $title_ta = isset($_POST['title_ta']) ? (string)$_POST['title_ta'] : '';
        $description_en = (string)$_POST['description_en'];
        $description_si = isset($_POST['description_si']) ? (string)$_POST['description_si'] : '';
        $description_ta = isset($_POST['description_ta']) ? (string)$_POST['description_ta'] : '';
        $icon_class = isset($_POST['icon_class']) && !empty($_POST['icon_class']) ? (string)$_POST['icon_class'] : 'fa-trophy';

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE achievements SET title_en = ?, title_si = ?, title_ta = ?, description_en = ?, description_si = ?, description_ta = ?, icon_class = ? WHERE id = ?");
            $stmt->bind_param('sssssssi', $title_en, $title_si, $title_ta, $description_en, $description_si, $description_ta, $icon_class, $id);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Achievement updated successfully", "id" => $id], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_achievements update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating achievement."]);
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO achievements (title_en, title_si, title_ta, description_en, description_si, description_ta, icon_class) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('sssssss', $title_en, $title_si, $title_ta, $description_en, $description_si, $description_ta, $icon_class);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Achievement added successfully", "id" => $newId], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_achievements insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error adding achievement."]);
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
        $stmt = $conn->prepare("DELETE FROM achievements WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(["status" => "success", "message" => "Achievement deleted successfully"]);
        } else {
            error_log('manage_achievements delete error: ' . $stmt->error);
            $stmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting achievement."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
