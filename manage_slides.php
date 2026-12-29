<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/secure_core/security.php';
require_once __DIR__ . '/secure_core/upload_guard.php';

nwp_send_security_headers('api');

if (isset($db_connection_error) && $db_connection_error !== null) {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Database unavailable."]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $sql = "SELECT id, image_url, display_order FROM slider_photos ORDER BY display_order ASC, id ASC";
        $result = $conn->query($sql);
        $slides = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $slides[] = $row;
            }
        }
        echo json_encode(["status" => "success", "slides" => $slides], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        $count_res = $conn->query("SELECT COUNT(*) as count FROM slider_photos");
        if ($count_res) {
            $count_row = $count_res->fetch_assoc();
            if (intval($count_row['count']) >= 6) {
                echo json_encode(["status" => "error", "message" => "Maximum of 6 slideshow photos allowed. Please delete an existing photo first."]);
                exit;
            }
        }

        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(["status" => "error", "message" => "Please select a valid image file to upload."]);
            exit;
        }

        $upload = nwp_handle_upload($_FILES['image'], 'image', 'slide', 'uploads/');
        if (!$upload['ok']) {
            echo json_encode(["status" => "error", "message" => $upload['error']]);
            exit;
        }
        $dest_path = $upload['path'];

        $order_res = $conn->query("SELECT MAX(display_order) as max_order FROM slider_photos");
        $max_order = 0;
        if ($order_res && $row = $order_res->fetch_assoc()) {
            $max_order = intval($row['max_order']);
        }
        $display_order = $max_order + 1;

        $stmt = $conn->prepare("INSERT INTO slider_photos (image_url, display_order) VALUES (?, ?)");
        $stmt->bind_param('si', $dest_path, $display_order);
        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            $stmt->close();
            echo json_encode([
                "status" => "success",
                "message" => "Slide uploaded successfully.",
                "slide" => [
                    "id" => $newId,
                    "image_url" => $dest_path,
                    "display_order" => $display_order
                ]
            ]);
        } else {
            error_log('manage_slides insert error: ' . $stmt->error);
            $stmt->close();
            nwp_safe_delete_upload($dest_path);
            echo json_encode(["status" => "error", "message" => "Database save failed."]);
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('staff', true);
        if (!isset($_GET['id'])) {
            echo json_encode(["status" => "error", "message" => "Missing slide ID."]);
            exit;
        }
        $id = intval($_GET['id']);

        $selStmt = $conn->prepare("SELECT image_url FROM slider_photos WHERE id = ?");
        $selStmt->bind_param('i', $id);
        $selStmt->execute();
        $res = $selStmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            nwp_safe_delete_upload($row['image_url']);
        }
        $selStmt->close();

        $delStmt = $conn->prepare("DELETE FROM slider_photos WHERE id = ?");
        $delStmt->bind_param('i', $id);
        if ($delStmt->execute()) {
            $delStmt->close();
            echo json_encode(["status" => "success", "message" => "Slide deleted successfully."]);
        } else {
            error_log('manage_slides delete error: ' . $delStmt->error);
            $delStmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting slide."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed."]);
        break;
}

if ($conn) $conn->close();
