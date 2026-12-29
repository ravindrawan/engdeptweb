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

// Auto-create citizen_charter_services table
$conn->query("CREATE TABLE IF NOT EXISTS citizen_charter_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_no VARCHAR(10) NOT NULL,
    sub_code VARCHAR(15) DEFAULT '',
    display_order INT DEFAULT 0,
    service_title_en TEXT,
    service_title_si TEXT,
    service_title_ta TEXT,
    sub_name_en TEXT,
    sub_name_si TEXT,
    sub_name_ta TEXT,
    docs_en TEXT,
    docs_si TEXT,
    docs_ta TEXT,
    standard_en VARCHAR(255) DEFAULT '',
    standard_si VARCHAR(255) DEFAULT '',
    standard_ta VARCHAR(255) DEFAULT '',
    laws_en TEXT,
    laws_si TEXT,
    laws_ta TEXT,
    officers_en TEXT,
    officers_si TEXT,
    officers_ta TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// Ensure site_sections exists and supports MEDIUMTEXT for JSON configs
$conn->query("CREATE TABLE IF NOT EXISTS site_sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_key VARCHAR(50) UNIQUE NOT NULL,
    content_en MEDIUMTEXT,
    content_si MEDIUMTEXT,
    content_ta MEDIUMTEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$col_check = $conn->query("SHOW COLUMNS FROM site_sections LIKE 'content_en'");
if ($col_check && $col_row = $col_check->fetch_assoc()) {
    if (stripos($col_row['Type'], 'mediumtext') === false && stripos($col_row['Type'], 'longtext') === false) {
        $conn->query("ALTER TABLE site_sections MODIFY COLUMN content_en MEDIUMTEXT, MODIFY COLUMN content_si MEDIUMTEXT, MODIFY COLUMN content_ta MEDIUMTEXT");
    }
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $services = [];
        $res = $conn->query("SELECT * FROM citizen_charter_services ORDER BY display_order ASC, id ASC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $services[] = $row;
            }
        }

        $config = ["en" => null, "si" => null, "ta" => null];
        $cfg_res = $conn->query("SELECT content_en, content_si, content_ta FROM site_sections WHERE section_key = 'citizen_charter_config'");
        if ($cfg_res && $cfg_row = $cfg_res->fetch_assoc()) {
            $config['en'] = $cfg_row['content_en'] ? json_decode($cfg_row['content_en'], true) : null;
            $config['si'] = $cfg_row['content_si'] ? json_decode($cfg_row['content_si'], true) : null;
            $config['ta'] = $cfg_row['content_ta'] ? json_decode($cfg_row['content_ta'], true) : null;
        }

        echo json_encode(["status" => "success", "services" => $services, "config" => $config], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        $action = $_POST['action'] ?? 'save_service';

        if ($action === 'save_config') {
            $cfg_en = $_POST['config_en'] ?? '';
            $cfg_si = $_POST['config_si'] ?? '';
            $cfg_ta = $_POST['config_ta'] ?? '';

            $stmt = $conn->prepare("INSERT INTO site_sections (section_key, content_en, content_si, content_ta) VALUES ('citizen_charter_config', ?, ?, ?) ON DUPLICATE KEY UPDATE content_en = VALUES(content_en), content_si = VALUES(content_si), content_ta = VALUES(content_ta)");
            $stmt->bind_param("sss", $cfg_en, $cfg_si, $cfg_ta);
            if ($stmt->execute()) {
                echo json_encode(["status" => "success", "message" => "Citizens' Charter settings saved successfully"], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(["status" => "error", "message" => "Error saving settings: " . $stmt->error], JSON_UNESCAPED_UNICODE);
            }
            $stmt->close();
            break;
        }

        if ($action === 'seed_defaults') {
            $force = isset($_POST['force']) && $_POST['force'] === '1';
            $services_json = $_POST['services'] ?? '[]';
            $services_arr = json_decode($services_json, true);
            $cfg_en = $_POST['config_en'] ?? '';
            $cfg_si = $_POST['config_si'] ?? '';
            $cfg_ta = $_POST['config_ta'] ?? '';

            if (!is_array($services_arr)) {
                echo json_encode(["status" => "error", "message" => "Invalid services payload"], JSON_UNESCAPED_UNICODE);
                exit;
            }

            if ($force) {
                $conn->query("TRUNCATE TABLE citizen_charter_services");
            }

            $count_res = $conn->query("SELECT COUNT(*) as cnt FROM citizen_charter_services");
            $cnt_row = $count_res ? $count_res->fetch_assoc() : ['cnt' => 0];
            $inserted = 0;

            if ($cnt_row['cnt'] == 0) {
                $stmt = $conn->prepare("INSERT INTO citizen_charter_services (service_no, sub_code, display_order, service_title_en, service_title_si, service_title_ta, sub_name_en, sub_name_si, sub_name_ta, docs_en, docs_si, docs_ta, standard_en, standard_si, standard_ta, laws_en, laws_si, laws_ta, officers_en, officers_si, officers_ta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                foreach ($services_arr as $idx => $s) {
                    $service_no = strval($s['service_no'] ?? '');
                    $sub_code = strval($s['sub_code'] ?? '');
                    $display_order = intval($s['display_order'] ?? ($idx + 1));
                    $st_en = strval($s['service_title_en'] ?? '');
                    $st_si = strval($s['service_title_si'] ?? $st_en);
                    $st_ta = strval($s['service_title_ta'] ?? $st_en);
                    $sn_en = strval($s['sub_name_en'] ?? '');
                    $sn_si = strval($s['sub_name_si'] ?? $sn_en);
                    $sn_ta = strval($s['sub_name_ta'] ?? $sn_en);
                    $dc_en = strval($s['docs_en'] ?? '');
                    $dc_si = strval($s['docs_si'] ?? $dc_en);
                    $dc_ta = strval($s['docs_ta'] ?? $dc_en);
                    $sd_en = strval($s['standard_en'] ?? '');
                    $sd_si = strval($s['standard_si'] ?? $sd_en);
                    $sd_ta = strval($s['standard_ta'] ?? $sd_en);
                    $lw_en = strval($s['laws_en'] ?? '-');
                    $lw_si = strval($s['laws_si'] ?? $lw_en);
                    $lw_ta = strval($s['laws_ta'] ?? $lw_en);
                    $of_en = strval($s['officers_en'] ?? '');
                    $of_si = strval($s['officers_si'] ?? $of_en);
                    $of_ta = strval($s['officers_ta'] ?? $of_en);

                    $stmt->bind_param(
                        "ssissssssssssssssssss",
                        $service_no, $sub_code, $display_order,
                        $st_en, $st_si, $st_ta,
                        $sn_en, $sn_si, $sn_ta,
                        $dc_en, $dc_si, $dc_ta,
                        $sd_en, $sd_si, $sd_ta,
                        $lw_en, $lw_si, $lw_ta,
                        $of_en, $of_si, $of_ta
                    );
                    if ($stmt->execute()) {
                        $inserted++;
                    }
                }
                $stmt->close();
            }

            if ($cfg_en !== '') {
                $stmt2 = $conn->prepare("INSERT INTO site_sections (section_key, content_en, content_si, content_ta) VALUES ('citizen_charter_config', ?, ?, ?) ON DUPLICATE KEY UPDATE content_en = VALUES(content_en), content_si = VALUES(content_si), content_ta = VALUES(content_ta)");
                $stmt2->bind_param("sss", $cfg_en, $cfg_si, $cfg_ta);
                $stmt2->execute();
                $stmt2->close();
            }

            echo json_encode(["status" => "success", "message" => "Official Citizens' Charter imported ($inserted rows)", "inserted" => $inserted], JSON_UNESCAPED_UNICODE);
            break;
        }

        // Default: save_service
        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $service_no = trim($_POST['service_no'] ?? '');
        $sub_code = trim($_POST['sub_code'] ?? '');
        $display_order = intval($_POST['display_order'] ?? 0);

        $st_en = trim($_POST['service_title_en'] ?? '');
        $st_si = trim($_POST['service_title_si'] ?? '') ?: $st_en;
        $st_ta = trim($_POST['service_title_ta'] ?? '') ?: $st_en;

        $sn_en = trim($_POST['sub_name_en'] ?? '');
        $sn_si = trim($_POST['sub_name_si'] ?? '') ?: $sn_en;
        $sn_ta = trim($_POST['sub_name_ta'] ?? '') ?: $sn_en;

        $dc_en = trim($_POST['docs_en'] ?? '');
        $dc_si = trim($_POST['docs_si'] ?? '') ?: $dc_en;
        $dc_ta = trim($_POST['docs_ta'] ?? '') ?: $dc_en;

        $sd_en = trim($_POST['standard_en'] ?? '');
        $sd_si = trim($_POST['standard_si'] ?? '') ?: $sd_en;
        $sd_ta = trim($_POST['standard_ta'] ?? '') ?: $sd_en;

        $lw_en = trim($_POST['laws_en'] ?? '') ?: '-';
        $lw_si = trim($_POST['laws_si'] ?? '') ?: $lw_en;
        $lw_ta = trim($_POST['laws_ta'] ?? '') ?: $lw_en;

        $of_en = trim($_POST['officers_en'] ?? '');
        $of_si = trim($_POST['officers_si'] ?? '') ?: $of_en;
        $of_ta = trim($_POST['officers_ta'] ?? '') ?: $of_en;

        if ($service_no === '' || $st_en === '') {
            echo json_encode(["status" => "error", "message" => "Service Number and Service Title (English) are required"], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE citizen_charter_services SET service_no=?, sub_code=?, display_order=?, service_title_en=?, service_title_si=?, service_title_ta=?, sub_name_en=?, sub_name_si=?, sub_name_ta=?, docs_en=?, docs_si=?, docs_ta=?, standard_en=?, standard_si=?, standard_ta=?, laws_en=?, laws_si=?, laws_ta=?, officers_en=?, officers_si=?, officers_ta=? WHERE id=?");
            $stmt->bind_param(
                "ssissssssssssssssssssi",
                $service_no, $sub_code, $display_order,
                $st_en, $st_si, $st_ta,
                $sn_en, $sn_si, $sn_ta,
                $dc_en, $dc_si, $dc_ta,
                $sd_en, $sd_si, $sd_ta,
                $lw_en, $lw_si, $lw_ta,
                $of_en, $of_si, $of_ta,
                $id
            );
            if ($stmt->execute()) {
                echo json_encode(["status" => "success", "message" => "Charter service updated successfully", "id" => $id], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(["status" => "error", "message" => "Error updating service: " . $stmt->error], JSON_UNESCAPED_UNICODE);
            }
            $stmt->close();
        } else {
            $stmt = $conn->prepare("INSERT INTO citizen_charter_services (service_no, sub_code, display_order, service_title_en, service_title_si, service_title_ta, sub_name_en, sub_name_si, sub_name_ta, docs_en, docs_si, docs_ta, standard_en, standard_si, standard_ta, laws_en, laws_si, laws_ta, officers_en, officers_si, officers_ta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param(
                "ssissssssssssssssssss",
                $service_no, $sub_code, $display_order,
                $st_en, $st_si, $st_ta,
                $sn_en, $sn_si, $sn_ta,
                $dc_en, $dc_si, $dc_ta,
                $sd_en, $sd_si, $sd_ta,
                $lw_en, $lw_si, $lw_ta,
                $of_en, $of_si, $of_ta
            );
            if ($stmt->execute()) {
                echo json_encode(["status" => "success", "message" => "Charter service added successfully", "id" => $stmt->insert_id], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(["status" => "error", "message" => "Error adding service: " . $stmt->error], JSON_UNESCAPED_UNICODE);
            }
            $stmt->close();
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('staff', true);
        if (!isset($_GET['id'])) {
            echo json_encode(["status" => "error", "message" => "Missing service ID"], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("DELETE FROM citizen_charter_services WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "message" => "Charter service deleted successfully"], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(["status" => "error", "message" => "Error deleting service: " . $stmt->error], JSON_UNESCAPED_UNICODE);
        }
        $stmt->close();
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Method not allowed"], JSON_UNESCAPED_UNICODE);
        break;
}

if ($conn) $conn->close();
?>
