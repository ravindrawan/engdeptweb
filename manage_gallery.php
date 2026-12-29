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

function nwp_is_valid_gallery_date($str) {
    if (!is_string($str) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $str);
    return ($dt && $dt->format('Y-m-d') === $str);
}

function nwp_ensure_gallery_album_schema($conn) {
    $cols = [
        'title_si' => 'VARCHAR(150) DEFAULT NULL',
        'title_ta' => 'VARCHAR(150) DEFAULT NULL',
        'description_si' => 'TEXT DEFAULT NULL',
        'description_ta' => 'TEXT DEFAULT NULL',
        'event_date' => 'DATE DEFAULT NULL',
        'images' => 'LONGTEXT DEFAULT NULL'
    ];
    foreach ($cols as $col => $def) {
        $chk = $conn->query("SHOW COLUMNS FROM gallery LIKE '$col'");
        if ($chk && $chk->num_rows == 0) {
            $conn->query("ALTER TABLE gallery ADD COLUMN $col $def");
        }
    }
}

function nwp_parse_gallery_photos(array $row) {
    $photos = [];
    if (!empty($row['images'])) {
        $decoded = json_decode((string)$row['images'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $p) {
                if (is_string($p) && trim($p) !== '') {
                    $photos[] = trim($p);
                }
            }
        }
    }
    if (empty($photos) && !empty($row['image_url'])) {
        $photos[] = trim((string)$row['image_url']);
    }
    return array_values(array_unique($photos));
}

function nwp_collect_uploaded_gallery_photos(&$errorsOut) {
    $paths = [];
    if (!isset($_FILES['image'])) {
        return $paths;
    }
    $rawErrors = $_FILES['image']['error'];
    if (is_array($rawErrors)) {
        $count = min(20, count($rawErrors));
        for ($i = 0; $i < $count; $i++) {
            if ($rawErrors[$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $file = [
                'name' => $_FILES['image']['name'][$i],
                'type' => $_FILES['image']['type'][$i],
                'tmp_name' => $_FILES['image']['tmp_name'][$i],
                'error' => $_FILES['image']['error'][$i],
                'size' => $_FILES['image']['size'][$i]
            ];
            $up = nwp_handle_upload($file, 'image', 'gallery', 'uploads/');
            if (!$up['ok']) {
                $errorsOut[] = $up['error'];
                continue;
            }
            $paths[] = $up['path'];
        }
    } else {
        if ($rawErrors !== UPLOAD_ERR_NO_FILE) {
            $up = nwp_handle_upload($_FILES['image'], 'image', 'gallery', 'uploads/');
            if (!$up['ok']) {
                $errorsOut[] = $up['error'];
            } else {
                $paths[] = $up['path'];
            }
        }
    }
    return $paths;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        nwp_ensure_gallery_album_schema($conn);
        $sql = "SELECT id, title, title_si, title_ta, event_date, image_url, images, description, description_si, description_ta FROM gallery ORDER BY COALESCE(event_date, '1970-01-01') DESC, id DESC";
        $result = $conn->query($sql);
        $gallery = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $photos = nwp_parse_gallery_photos($row);
                $row['photos'] = $photos;
                $row['photo_count'] = count($photos);
                if (!empty($photos)) {
                    $row['image_url'] = $photos[0];
                }
                unset($row['images']);
                $gallery[] = $row;
            }
        }
        echo json_encode(["status" => "success", "gallery" => $gallery], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        nwp_ensure_gallery_album_schema($conn);

        // Action: remove an individual photo from an Event Album
        if (isset($_POST['action']) && $_POST['action'] === 'remove_photo') {
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $photoUrl = isset($_POST['photo_url']) ? trim((string)$_POST['photo_url']) : '';
            if ($id <= 0 || $photoUrl === '') {
                echo json_encode(["status" => "error", "message" => "Missing event ID or photo URL."], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $sel = $conn->prepare("SELECT image_url, images FROM gallery WHERE id = ?");
            $sel->bind_param('i', $id);
            $sel->execute();
            $res = $sel->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $sel->close();

            if (!$row) {
                echo json_encode(["status" => "error", "message" => "Event album not found."], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $photos = nwp_parse_gallery_photos($row);
            $remaining = array_values(array_filter($photos, function ($p) use ($photoUrl) {
                return $p !== $photoUrl;
            }));

            if (count($remaining) === count($photos)) {
                echo json_encode(["status" => "error", "message" => "Photo not found in this event."], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if (count($remaining) === 0) {
                echo json_encode(["status" => "error", "message" => "An event must have at least 1 photo. Delete the event instead."], JSON_UNESCAPED_UNICODE);
                exit;
            }

            nwp_safe_delete_upload($photoUrl);
            $coverUrl = $remaining[0];
            $imagesJson = json_encode($remaining, JSON_UNESCAPED_UNICODE);

            $upd = $conn->prepare("UPDATE gallery SET image_url = ?, images = ? WHERE id = ?");
            $upd->bind_param('ssi', $coverUrl, $imagesJson, $id);
            if ($upd->execute()) {
                $upd->close();
                echo json_encode([
                    "status" => "success",
                    "message" => "Photo removed from event",
                    "photos" => $remaining,
                    "photo_count" => count($remaining),
                    "image_url" => $coverUrl
                ], JSON_UNESCAPED_UNICODE);
            } else {
                $upd->close();
                echo json_encode(["status" => "error", "message" => "Failed to update event photos."], JSON_UNESCAPED_UNICODE);
            }
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $title = isset($_POST['title']) ? trim((string)$_POST['title']) : '';
        if ($title === '') {
            echo json_encode(["status" => "error", "message" => "Missing event / topic title."], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $title_si = !empty($_POST['title_si']) ? trim((string)$_POST['title_si']) : $title;
        $title_ta = !empty($_POST['title_ta']) ? trim((string)$_POST['title_ta']) : $title;
        $description = isset($_POST['description']) ? trim((string)$_POST['description']) : '';
        $description_si = !empty($_POST['description_si']) ? trim((string)$_POST['description_si']) : $description;
        $description_ta = !empty($_POST['description_ta']) ? trim((string)$_POST['description_ta']) : $description;

        $event_date = null;
        if (isset($_POST['event_date']) && trim((string)$_POST['event_date']) !== '') {
            $rawDate = trim((string)$_POST['event_date']);
            if (!nwp_is_valid_gallery_date($rawDate)) {
                echo json_encode(["status" => "error", "message" => "Invalid event date format (YYYY-MM-DD)."], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $event_date = $rawDate;
        }

        $uploadErrors = [];
        $newUploaded = nwp_collect_uploaded_gallery_photos($uploadErrors);

        if ($id > 0) {
            if (empty($newUploaded) && !empty($uploadErrors)) {
                echo json_encode(["status" => "error", "message" => $uploadErrors[0]], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $oldStmt = $conn->prepare("SELECT image_url, images FROM gallery WHERE id = ?");
            $oldStmt->bind_param('i', $id);
            $oldStmt->execute();
            $oldRes = $oldStmt->get_result();
            $oldRow = $oldRes ? $oldRes->fetch_assoc() : null;
            $oldStmt->close();

            if (!$oldRow) {
                foreach ($newUploaded as $p) nwp_safe_delete_upload($p);
                echo json_encode(["status" => "error", "message" => "Event album not found."], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $existingPhotos = nwp_parse_gallery_photos($oldRow);
            $mergedPhotos = array_values(array_unique(array_merge($existingPhotos, $newUploaded)));
            $coverUrl = !empty($mergedPhotos) ? $mergedPhotos[0] : (string)$oldRow['image_url'];
            $imagesJson = json_encode($mergedPhotos, JSON_UNESCAPED_UNICODE);

            $stmt = $conn->prepare("UPDATE gallery SET title = ?, title_si = ?, title_ta = ?, event_date = ?, description = ?, description_si = ?, description_ta = ?, image_url = ?, images = ? WHERE id = ?");
            $stmt->bind_param('sssssssssi', $title, $title_si, $title_ta, $event_date, $description, $description_si, $description_ta, $coverUrl, $imagesJson, $id);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode([
                    "status" => "success",
                    "message" => count($newUploaded) > 0
                        ? ("Event updated and " . count($newUploaded) . " photo(s) added!")
                        : "Event album updated successfully!",
                    "id" => $id,
                    "photos" => $mergedPhotos,
                    "photo_count" => count($mergedPhotos)
                ], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_gallery update error: ' . $stmt->error);
                $stmt->close();
                foreach ($newUploaded as $p) nwp_safe_delete_upload($p);
                echo json_encode(["status" => "error", "message" => "Error updating event album."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            if (empty($newUploaded)) {
                echo json_encode(["status" => "error", "message" => !empty($uploadErrors) ? $uploadErrors[0] : "Please select at least one photo for the event."], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $coverUrl = $newUploaded[0];
            $imagesJson = json_encode($newUploaded, JSON_UNESCAPED_UNICODE);

            $stmt = $conn->prepare("INSERT INTO gallery (title, title_si, title_ta, event_date, image_url, images, description, description_si, description_ta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('sssssssss', $title, $title_si, $title_ta, $event_date, $coverUrl, $imagesJson, $description, $description_si, $description_ta);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode([
                    "status" => "success",
                    "message" => "Event album created with " . count($newUploaded) . " photo(s)!",
                    "id" => $newId,
                    "photos" => $newUploaded,
                    "photo_count" => count($newUploaded)
                ], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_gallery insert error: ' . $stmt->error);
                $stmt->close();
                foreach ($newUploaded as $p) nwp_safe_delete_upload($p);
                echo json_encode(["status" => "error", "message" => "Error creating event album."], JSON_UNESCAPED_UNICODE);
            }
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('staff', true);
        nwp_ensure_gallery_album_schema($conn);
        if (!isset($_GET['id'])) {
            echo json_encode(["status" => "error", "message" => "Missing event ID"]);
            exit;
        }
        $id = intval($_GET['id']);

        $selStmt = $conn->prepare("SELECT image_url, images FROM gallery WHERE id = ?");
        $selStmt->bind_param('i', $id);
        $selStmt->execute();
        $res = $selStmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $allPhotos = nwp_parse_gallery_photos($row);
            foreach ($allPhotos as $p) {
                nwp_safe_delete_upload($p);
            }
        }
        $selStmt->close();

        $delStmt = $conn->prepare("DELETE FROM gallery WHERE id = ?");
        $delStmt->bind_param('i', $id);
        if ($delStmt->execute()) {
            $delStmt->close();
            echo json_encode(["status" => "success", "message" => "Event album deleted successfully"]);
        } else {
            error_log('manage_gallery delete error: ' . $delStmt->error);
            $delStmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting event album."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
