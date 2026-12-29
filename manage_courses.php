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

function nwp_is_valid_course_date($dateStr) {
    if (!is_string($dateStr) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    return ($dt && $dt->format('Y-m-d') === $dateStr);
}

function nwp_ensure_courses_expiry_schema($conn) {
    $chkExp = $conn->query("SHOW COLUMNS FROM courses_events LIKE 'expiry_date'");
    if ($chkExp && $chkExp->num_rows == 0) {
        $conn->query("ALTER TABLE courses_events ADD COLUMN expiry_date DATE DEFAULT NULL AFTER event_date");
    }
    $chkStatus = $conn->query("SHOW COLUMNS FROM courses_events LIKE 'status'");
    if ($chkStatus && $chkStatus->num_rows == 0) {
        $conn->query("ALTER TABLE courses_events ADD COLUMN status ENUM('active', 'expired') DEFAULT 'active' AFTER url");
    }
    $conn->query("UPDATE courses_events SET status = 'expired' WHERE expiry_date IS NOT NULL AND expiry_date < CURDATE() AND (status IS NULL OR status <> 'expired')");
    $conn->query("UPDATE courses_events SET status = 'active' WHERE (expiry_date IS NULL OR expiry_date >= CURDATE()) AND status IS NULL");
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        nwp_ensure_courses_expiry_schema($conn);
        $includeExpired = (isset($_GET['include_expired']) && $_GET['include_expired'] === '1');
        $whereSql = $includeExpired
            ? ""
            : " WHERE (status = 'active' OR status IS NULL) AND (expiry_date IS NULL OR expiry_date >= CURDATE())";
        $sql = "SELECT id, category, title, title_si, title_ta, event_date, expiry_date, location, location_si, location_ta, icon_class, url, status FROM courses_events" . $whereSql . " ORDER BY (status = 'active') DESC, event_date DESC, id DESC";
        $result = $conn->query($sql);
        $courses = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $courses[] = $row;
            }
        }
        echo json_encode(["status" => "success", "courses" => $courses], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        foreach (['title_si' => 'VARCHAR(255)', 'title_ta' => 'VARCHAR(255)', 'location_si' => 'VARCHAR(255)', 'location_ta' => 'VARCHAR(255)'] as $col => $ctype) {
            $chk = $conn->query("SHOW COLUMNS FROM courses_events LIKE '$col'");
            if ($chk && $chk->num_rows == 0) {
                $conn->query("ALTER TABLE courses_events ADD COLUMN $col $ctype DEFAULT NULL");
            }
        }
        nwp_ensure_courses_expiry_schema($conn);

        if (!isset($_POST['category']) || !isset($_POST['title']) || !isset($_POST['location'])) {
            echo json_encode(["status" => "error", "message" => "Missing required fields (category, title, location)"], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $category = ($_POST['category'] === 'completed') ? 'completed' : 'upcoming';
        $title = (string)$_POST['title'];
        $title_si = !empty($_POST['title_si']) ? (string)$_POST['title_si'] : $title;
        $title_ta = !empty($_POST['title_ta']) ? (string)$_POST['title_ta'] : $title;
        $location = (string)$_POST['location'];
        $location_si = !empty($_POST['location_si']) ? (string)$_POST['location_si'] : $location;
        $location_ta = !empty($_POST['location_ta']) ? (string)$_POST['location_ta'] : $location;
        $rawEventDate = isset($_POST['event_date']) ? trim((string)$_POST['event_date']) : '';
        $event_date = nwp_is_valid_course_date($rawEventDate) ? $rawEventDate : date('Y-m-d');

        $expiry_date = null;
        if (isset($_POST['expiry_date']) && trim((string)$_POST['expiry_date']) !== '') {
            $rawExpiry = trim((string)$_POST['expiry_date']);
            if (!nwp_is_valid_course_date($rawExpiry)) {
                echo json_encode(["status" => "error", "message" => "Invalid expiry date format (YYYY-MM-DD)."], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $expiry_date = $rawExpiry;
        }

        $status = ($expiry_date !== null && $expiry_date < date('Y-m-d')) ? 'expired' : 'active';
        $icon_class = isset($_POST['icon_class']) && !empty($_POST['icon_class']) ? (string)$_POST['icon_class'] : 'fa-graduation-cap';
        $url = isset($_POST['url']) && !empty($_POST['url']) ? (string)$_POST['url'] : '#';

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE courses_events SET category = ?, title = ?, title_si = ?, title_ta = ?, location = ?, location_si = ?, location_ta = ?, event_date = ?, expiry_date = ?, icon_class = ?, url = ?, status = ? WHERE id = ?");
            $stmt->bind_param('ssssssssssssi', $category, $title, $title_si, $title_ta, $location, $location_si, $location_ta, $event_date, $expiry_date, $icon_class, $url, $status, $id);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Course/Event updated successfully", "id" => $id, "expiry_date" => $expiry_date, "effective_status" => $status], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_courses update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating course/event."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO courses_events (category, title, title_si, title_ta, event_date, expiry_date, location, location_si, location_ta, icon_class, url, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssssssssss', $category, $title, $title_si, $title_ta, $event_date, $expiry_date, $location, $location_si, $location_ta, $icon_class, $url, $status);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Course/Event added successfully", "id" => $newId, "expiry_date" => $expiry_date, "effective_status" => $status], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_courses insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error adding course/event."], JSON_UNESCAPED_UNICODE);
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
        $stmt = $conn->prepare("DELETE FROM courses_events WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(["status" => "success", "message" => "Course/Event deleted successfully"], JSON_UNESCAPED_UNICODE);
        } else {
            error_log('manage_courses delete error: ' . $stmt->error);
            $stmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting course/event."], JSON_UNESCAPED_UNICODE);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"], JSON_UNESCAPED_UNICODE);
        break;
}

if ($conn) $conn->close();
