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
        $sql = "SELECT id, role_type, name_en, name_si, name_ta, designation_en, designation_si, designation_ta, phone, email, address_en, address_si, address_ta FROM rti_officers ORDER BY role_type ASC, id ASC";
        $result = $conn->query($sql);
        $officers = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $officers[] = $row;
            }
            echo json_encode(["status" => "success", "officers" => $officers], JSON_UNESCAPED_UNICODE);
        } else {
            error_log('manage_rti_officers GET error: ' . $conn->error);
            echo json_encode(["status" => "error", "message" => "Database query failed."]);
        }
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        if (!isset($_POST['role_type']) || !isset($_POST['name_en']) || !isset($_POST['designation_en']) || !isset($_POST['phone']) || !isset($_POST['email'])) {
            echo json_encode(["status" => "error", "message" => "Missing required fields (role_type, name_en, designation_en, phone, email)"]);
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $role_type = (string)$_POST['role_type'];
        $name_en = (string)$_POST['name_en'];
        $name_si = isset($_POST['name_si']) && !empty($_POST['name_si']) ? (string)$_POST['name_si'] : null;
        $name_ta = isset($_POST['name_ta']) && !empty($_POST['name_ta']) ? (string)$_POST['name_ta'] : null;
        $designation_en = (string)$_POST['designation_en'];
        $designation_si = isset($_POST['designation_si']) && !empty($_POST['designation_si']) ? (string)$_POST['designation_si'] : null;
        $designation_ta = isset($_POST['designation_ta']) && !empty($_POST['designation_ta']) ? (string)$_POST['designation_ta'] : null;
        $phone = (string)$_POST['phone'];
        $email = (string)$_POST['email'];
        $address_en = isset($_POST['address_en']) && !empty($_POST['address_en']) ? (string)$_POST['address_en'] : null;
        $address_si = isset($_POST['address_si']) && !empty($_POST['address_si']) ? (string)$_POST['address_si'] : null;
        $address_ta = isset($_POST['address_ta']) && !empty($_POST['address_ta']) ? (string)$_POST['address_ta'] : null;

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE rti_officers SET role_type = ?, name_en = ?, name_si = ?, name_ta = ?, designation_en = ?, designation_si = ?, designation_ta = ?, phone = ?, email = ?, address_en = ?, address_si = ?, address_ta = ? WHERE id = ?");
            $stmt->bind_param('ssssssssssssi', $role_type, $name_en, $name_si, $name_ta, $designation_en, $designation_si, $designation_ta, $phone, $email, $address_en, $address_si, $address_ta, $id);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "RTI Officer updated successfully", "id" => $id], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_rti_officers update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating RTI officer."]);
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO rti_officers (role_type, name_en, name_si, name_ta, designation_en, designation_si, designation_ta, phone, email, address_en, address_si, address_ta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssssssssss', $role_type, $name_en, $name_si, $name_ta, $designation_en, $designation_si, $designation_ta, $phone, $email, $address_en, $address_si, $address_ta);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "RTI Officer added successfully", "id" => $newId], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_rti_officers insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error adding RTI officer."]);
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
        $stmt = $conn->prepare("DELETE FROM rti_officers WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(["status" => "success", "message" => "RTI Officer deleted successfully"]);
        } else {
            error_log('manage_rti_officers delete error: ' . $stmt->error);
            $stmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting RTI officer."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
