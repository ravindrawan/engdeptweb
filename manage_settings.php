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
        if (isset($_GET['increment']) && $_GET['increment'] === '1') {
            $conn->query("INSERT IGNORE INTO site_sections (section_key, content_en, content_si, content_ta) VALUES ('visitor_count', '1458', '1458', '1458')");
            if (empty($_COOKIE['nwp_vcounted'])) {
                $conn->query("UPDATE site_sections SET content_en = content_en + 1, content_si = content_si + 1, content_ta = content_ta + 1 WHERE section_key = 'visitor_count'");
                @setcookie('nwp_vcounted', '1', [
                    'expires' => time() + 3600,
                    'path' => '/',
                    'secure' => nwp_is_https(),
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            }
        }
        $sql = "SELECT section_key, content_en, content_si, content_ta FROM site_sections";
        $result = $conn->query($sql);
        $settings = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $settings[$row['section_key']] = [
                    'en' => $row['content_en'],
                    'si' => $row['content_si'],
                    'ta' => $row['content_ta']
                ];
            }
        }
        echo json_encode(["status" => "success", "settings" => $settings], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        if (!isset($_POST['section_key'])) {
            echo json_encode(["status" => "error", "message" => "Missing section_key"]);
            exit;
        }

        $section_key = (string)$_POST['section_key'];

        if ($section_key === 'rti_application_form') {
            $res = $conn->query("SELECT content_en, content_si, content_ta FROM site_sections WHERE section_key = 'rti_application_form'");
            $current = $res ? $res->fetch_assoc() : null;

            $file_en = $current ? $current['content_en'] : '#';
            $file_si = $current ? $current['content_si'] : '#';
            $file_ta = $current ? $current['content_ta'] : '#';

            $upload_rti = function ($file_key, $prefix) {
                if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] !== UPLOAD_ERR_NO_FILE) {
                    $res = nwp_handle_upload($_FILES[$file_key], 'document', $prefix, 'uploads/');
                    if (!$res['ok']) {
                        return ['error' => $res['error']];
                    }
                    return ['path' => $res['path']];
                }
                return null;
            };

            $new_en = $upload_rti('rti_file_en', 'rti_en');
            if ($new_en !== null) {
                if (isset($new_en['error'])) {
                    echo json_encode(["status" => "error", "message" => $new_en['error']]);
                    exit;
                }
                nwp_safe_delete_upload($file_en);
                $file_en = $new_en['path'];
            }

            $new_si = $upload_rti('rti_file_si', 'rti_si');
            if ($new_si !== null) {
                if (isset($new_si['error'])) {
                    echo json_encode(["status" => "error", "message" => $new_si['error']]);
                    exit;
                }
                nwp_safe_delete_upload($file_si);
                $file_si = $new_si['path'];
            }

            $new_ta = $upload_rti('rti_file_ta', 'rti_ta');
            if ($new_ta !== null) {
                if (isset($new_ta['error'])) {
                    echo json_encode(["status" => "error", "message" => $new_ta['error']]);
                    exit;
                }
                nwp_safe_delete_upload($file_ta);
                $file_ta = $new_ta['path'];
            }

            if (isset($_POST['remove_rti_en']) && $_POST['remove_rti_en'] === '1') {
                nwp_safe_delete_upload($file_en);
                $file_en = '#';
            }
            if (isset($_POST['remove_rti_si']) && $_POST['remove_rti_si'] === '1') {
                nwp_safe_delete_upload($file_si);
                $file_si = '#';
            }
            if (isset($_POST['remove_rti_ta']) && $_POST['remove_rti_ta'] === '1') {
                nwp_safe_delete_upload($file_ta);
                $file_ta = '#';
            }

            $stmt = $conn->prepare("INSERT INTO site_sections (section_key, content_en, content_si, content_ta) VALUES ('rti_application_form', ?, ?, ?) ON DUPLICATE KEY UPDATE content_en = VALUES(content_en), content_si = VALUES(content_si), content_ta = VALUES(content_ta)");
            $stmt->bind_param('sss', $file_en, $file_si, $file_ta);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode([
                    "status" => "success",
                    "message" => "RTI application files updated successfully",
                    "rti_application_form" => [
                        "en" => $file_en,
                        "si" => $file_si,
                        "ta" => $file_ta
                    ]
                ]);
            } else {
                error_log('manage_settings rti error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error saving RTI files."]);
            }
            exit;
        }

        if ($section_key === 'org_chart_url') {
            $oldStmt = $conn->prepare("SELECT content_en, content_si, content_ta FROM site_sections WHERE section_key = 'org_chart_url'");
            $oldStmt->execute();
            $oldRes = $oldStmt->get_result();
            $current = $oldRes ? $oldRes->fetch_assoc() : null;
            $oldStmt->close();

            $url_en = $current ? (string)$current['content_en'] : '';
            $url_si = $current ? (string)$current['content_si'] : '';
            $url_ta = $current ? (string)$current['content_ta'] : '';

            $upload_chart = function ($file_key, $prefix) {
                if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] !== UPLOAD_ERR_NO_FILE) {
                    $res = nwp_handle_upload($_FILES[$file_key], 'image', $prefix, 'uploads/');
                    if (!$res['ok']) {
                        return ['error' => $res['error']];
                    }
                    return ['path' => $res['path']];
                }
                return null;
            };

            if (isset($_POST['reset_all']) && $_POST['reset_all'] === '1') {
                nwp_safe_delete_upload($url_en);
                nwp_safe_delete_upload($url_si);
                nwp_safe_delete_upload($url_ta);
                $url_en = '';
                $url_si = '';
                $url_ta = '';
            } else {
                if (isset($_POST['remove_org_en']) && $_POST['remove_org_en'] === '1') {
                    nwp_safe_delete_upload($url_en);
                    $url_en = '';
                }
                if (isset($_POST['remove_org_si']) && $_POST['remove_org_si'] === '1') {
                    nwp_safe_delete_upload($url_si);
                    $url_si = '';
                }
                if (isset($_POST['remove_org_ta']) && $_POST['remove_org_ta'] === '1') {
                    nwp_safe_delete_upload($url_ta);
                    $url_ta = '';
                }

                $new_en = $upload_chart('org_chart_en', 'org_chart_en');
                if ($new_en !== null) {
                    if (isset($new_en['error'])) {
                        echo json_encode(["status" => "error", "message" => $new_en['error']], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    nwp_safe_delete_upload($url_en);
                    $url_en = $new_en['path'];
                }

                $new_si = $upload_chart('org_chart_si', 'org_chart_si');
                if ($new_si !== null) {
                    if (isset($new_si['error'])) {
                        echo json_encode(["status" => "error", "message" => $new_si['error']], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    nwp_safe_delete_upload($url_si);
                    $url_si = $new_si['path'];
                }

                $new_ta = $upload_chart('org_chart_ta', 'org_chart_ta');
                if ($new_ta !== null) {
                    if (isset($new_ta['error'])) {
                        echo json_encode(["status" => "error", "message" => $new_ta['error']], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    nwp_safe_delete_upload($url_ta);
                    $url_ta = $new_ta['path'];
                }
            }

            $stmt = $conn->prepare("INSERT INTO site_sections (section_key, content_en, content_si, content_ta) VALUES ('org_chart_url', ?, ?, ?) ON DUPLICATE KEY UPDATE content_en = VALUES(content_en), content_si = VALUES(content_si), content_ta = VALUES(content_ta)");
            $stmt->bind_param('sss', $url_en, $url_si, $url_ta);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode([
                    "status" => "success",
                    "message" => "Organization Chart updated successfully",
                    "org_chart_url" => [
                        "en" => $url_en,
                        "si" => $url_si,
                        "ta" => $url_ta
                    ]
                ], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_settings org_chart error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error saving Organization Chart."], JSON_UNESCAPED_UNICODE);
            }
            exit;
        }

        if ($section_key === 'home_banner_url' || $section_key === 'divisions_map_url') {
            $is_map = ($section_key === 'divisions_map_url');
            $file_prefix = $is_map ? 'divisions_map' : 'home_banner';
            $banner_url = '';

            $oldStmt = $conn->prepare("SELECT content_en FROM site_sections WHERE section_key = ?");
            $oldStmt->bind_param('s', $section_key);
            $oldStmt->execute();
            $oldRes = $oldStmt->get_result();
            $oldRow = $oldRes ? $oldRes->fetch_assoc() : null;
            $oldStmt->close();
            $old_banner = $oldRow ? $oldRow['content_en'] : '';

            if (isset($_POST['remove_banner']) && $_POST['remove_banner'] === '1') {
                nwp_safe_delete_upload($old_banner);
                $banner_url = '';
            } elseif (isset($_FILES['banner']) && $_FILES['banner']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = nwp_handle_upload($_FILES['banner'], 'image', $file_prefix, 'uploads/');
                if (!$upload['ok']) {
                    echo json_encode(["status" => "error", "message" => $upload['error']], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                nwp_safe_delete_upload($old_banner);
                $banner_url = $upload['path'];
            } else {
                $banner_url = $old_banner;
            }

            $stmt = $conn->prepare("INSERT INTO site_sections (section_key, content_en, content_si, content_ta) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE content_en = VALUES(content_en), content_si = VALUES(content_si), content_ta = VALUES(content_ta)");
            $stmt->bind_param('ssss', $section_key, $banner_url, $banner_url, $banner_url);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode([
                    "status" => "success",
                    "message" => ($is_map ? "Divisions map updated successfully" : "Home banner updated successfully"),
                    "banner_url" => $banner_url
                ], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_settings banner error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error saving image."], JSON_UNESCAPED_UNICODE);
            }
            break;
        }

        $content_en = isset($_POST['content_en']) ? (string)$_POST['content_en'] : '';
        $content_si = isset($_POST['content_si']) ? (string)$_POST['content_si'] : '';
        $content_ta = isset($_POST['content_ta']) ? (string)$_POST['content_ta'] : '';

        $stmt = $conn->prepare("INSERT INTO site_sections (section_key, content_en, content_si, content_ta) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE content_en = VALUES(content_en), content_si = VALUES(content_si), content_ta = VALUES(content_ta)");
        $stmt->bind_param('ssss', $section_key, $content_en, $content_si, $content_ta);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(["status" => "success", "message" => "Setting updated successfully"]);
        } else {
            error_log('manage_settings save error: ' . $stmt->error);
            $stmt->close();
            echo json_encode(["status" => "error", "message" => "Error updating setting."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
