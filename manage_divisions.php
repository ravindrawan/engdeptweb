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
        if (isset($_GET['id'])) {
            $slug = (string)$_GET['id'];
            $stmt = $conn->prepare("SELECT * FROM division_info WHERE slug = ?");
            $stmt->bind_param('s', $slug);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $division = $result->fetch_assoc();
                $stmt->close();

                $div_name = $division['name_en'];
                $div_slug = $division['slug'];

                $staffStmt = $conn->prepare("SELECT id, name, name_si, name_ta, title, title_si, title_ta, phone, email, photo_url FROM officers WHERE division = ? OR division = ? OR (division = 'Head Office' AND ? = 'head-office') ORDER BY id ASC");
                $staffStmt->bind_param('sss', $div_name, $div_slug, $div_slug);
                $staffStmt->execute();
                $staff_res = $staffStmt->get_result();
                $staff = [];
                if ($staff_res) {
                    while ($s_row = $staff_res->fetch_assoc()) {
                        $s_row['name_obj'] = [
                            'en' => $s_row['name'],
                            'si' => !empty($s_row['name_si']) ? $s_row['name_si'] : $s_row['name'],
                            'ta' => !empty($s_row['name_ta']) ? $s_row['name_ta'] : $s_row['name']
                        ];
                        $s_row['title'] = [
                            'en' => $s_row['title'],
                            'si' => !empty($s_row['title_si']) ? $s_row['title_si'] : $s_row['title'],
                            'ta' => !empty($s_row['title_ta']) ? $s_row['title_ta'] : $s_row['title']
                        ];
                        $staff[] = $s_row;
                    }
                }
                $staffStmt->close();

                $response = [
                    "name" => [
                        "en" => $division['name_en'],
                        "si" => $division['name_si'],
                        "ta" => $division['name_ta']
                    ],
                    "location" => [
                        "en" => $division['location_en'],
                        "si" => $division['location_si'],
                        "ta" => $division['location_ta']
                    ],
                    "address" => [
                        "en" => $division['address_en'],
                        "si" => $division['address_si'],
                        "ta" => $division['address_ta']
                    ],
                    "key_staff" => [
                        "en" => $division['key_staff_en'] ?? '',
                        "si" => $division['key_staff_si'] ?? '',
                        "ta" => $division['key_staff_ta'] ?? ''
                    ],
                    "phone" => $division['phone'],
                    "fax" => $division['fax'],
                    "email" => $division['email'],
                    "banner_url" => $division['banner_url'],
                    "logo_url" => $division['logo_url'],
                    "staff" => $staff
                ];

                echo json_encode(["status" => "success", "division" => $response], JSON_UNESCAPED_UNICODE);
            } else {
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Division not found"]);
            }
        } else {
            $sql = "SELECT * FROM division_info ORDER BY id ASC";
            $result = $conn->query($sql);
            $divisions = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $divisions[] = $row;
                }
            }
            echo json_encode(["status" => "success", "divisions" => $divisions], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        $res = $conn->query("SHOW COLUMNS FROM division_info LIKE 'banner_url'");
        if ($res && $res->num_rows == 0) {
            $conn->query("ALTER TABLE division_info ADD COLUMN banner_url VARCHAR(255) DEFAULT NULL");
        }
        foreach (['key_staff_en', 'key_staff_si', 'key_staff_ta'] as $col) {
            $chk = $conn->query("SHOW COLUMNS FROM division_info LIKE '$col'");
            if ($chk && $chk->num_rows == 0) {
                $conn->query("ALTER TABLE division_info ADD COLUMN $col TEXT DEFAULT NULL");
            }
        }

        if (!isset($_POST['slug'])) {
            echo json_encode(["status" => "error", "message" => "Missing division slug"]);
            exit;
        }

        $slug = (string)$_POST['slug'];
        $name_en = (string)$_POST['name_en'];
        $name_si = (string)$_POST['name_si'];
        $name_ta = (string)$_POST['name_ta'];
        $location_en = (string)$_POST['location_en'];
        $location_si = (string)$_POST['location_si'];
        $location_ta = (string)$_POST['location_ta'];
        $address_en = (string)$_POST['address_en'];
        $address_si = (string)$_POST['address_si'];
        $address_ta = (string)$_POST['address_ta'];
        $phone = (string)$_POST['phone'];
        $fax = (string)$_POST['fax'];
        $email = (string)$_POST['email'];
        $key_staff_en = isset($_POST['key_staff_en']) ? (string)$_POST['key_staff_en'] : '';
        $key_staff_si = isset($_POST['key_staff_si']) ? (string)$_POST['key_staff_si'] : '';
        $key_staff_ta = isset($_POST['key_staff_ta']) ? (string)$_POST['key_staff_ta'] : '';

        // Fetch existing banner/logo paths
        $curStmt = $conn->prepare("SELECT banner_url, logo_url FROM division_info WHERE slug = ?");
        $curStmt->bind_param('s', $slug);
        $curStmt->execute();
        $curRes = $curStmt->get_result();
        $curRow = $curRes ? $curRes->fetch_assoc() : null;
        $curStmt->close();

        $banner_url = $curRow ? $curRow['banner_url'] : null;
        $logo_url = $curRow ? $curRow['logo_url'] : null;

        $remove_banner = isset($_POST['remove_banner']) && $_POST['remove_banner'] === '1';
        if ($remove_banner) {
            nwp_safe_delete_upload($banner_url);
            $banner_url = null;
        } elseif (isset($_FILES['banner']) && $_FILES['banner']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = nwp_handle_upload($_FILES['banner'], 'image', 'banner_' . $slug, 'uploads/');
            if (!$upload['ok']) {
                echo json_encode(["status" => "error", "message" => $upload['error']]);
                exit;
            }
            nwp_safe_delete_upload($banner_url);
            $banner_url = $upload['path'];
        }

        $remove_logo = isset($_POST['remove_logo']) && $_POST['remove_logo'] === '1';
        if ($remove_logo) {
            nwp_safe_delete_upload($logo_url);
            $logo_url = null;
        } elseif (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = nwp_handle_upload($_FILES['logo'], 'image', 'logo_' . $slug, 'uploads/');
            if (!$upload['ok']) {
                echo json_encode(["status" => "error", "message" => $upload['error']]);
                exit;
            }
            nwp_safe_delete_upload($logo_url);
            $logo_url = $upload['path'];
        }

        $stmt = $conn->prepare("UPDATE division_info SET name_en = ?, name_si = ?, name_ta = ?, location_en = ?, location_si = ?, location_ta = ?, address_en = ?, address_si = ?, address_ta = ?, key_staff_en = ?, key_staff_si = ?, key_staff_ta = ?, phone = ?, fax = ?, email = ?, banner_url = ?, logo_url = ? WHERE slug = ?");
        $stmt->bind_param(
            'ssssssssssssssssss',
            $name_en, $name_si, $name_ta,
            $location_en, $location_si, $location_ta,
            $address_en, $address_si, $address_ta,
            $key_staff_en, $key_staff_si, $key_staff_ta,
            $phone, $fax, $email, $banner_url, $logo_url, $slug
        );

        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(["status" => "success", "message" => "Division details updated successfully"]);
        } else {
            error_log('manage_divisions update error: ' . $stmt->error);
            $stmt->close();
            echo json_encode(["status" => "error", "message" => "Error updating division."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
