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

function nwp_news_delete_stored_files($val) {
    if (!$val) return;
    $paths = json_decode($val, true);
    if (is_array($paths)) {
        foreach ($paths as $p) {
            nwp_safe_delete_upload($p);
        }
    } else {
        nwp_safe_delete_upload($val);
    }
}

function nwp_news_upload_multiple($file_input, $prefix, $id, $conn, $column_name) {
    if (!isset($_FILES[$file_input])) {
        return ['provided' => false, 'json' => null];
    }

    $paths = [];
    $errors = $_FILES[$file_input]['error'];

    if (is_array($errors)) {
        $hasFile = false;
        foreach ($errors as $idx => $err) {
            if ($err === UPLOAD_ERR_NO_FILE) continue;
            $hasFile = true;
            $single = [
                'name' => $_FILES[$file_input]['name'][$idx],
                'type' => $_FILES[$file_input]['type'][$idx],
                'tmp_name' => $_FILES[$file_input]['tmp_name'][$idx],
                'error' => $_FILES[$file_input]['error'][$idx],
                'size' => $_FILES[$file_input]['size'][$idx]
            ];
            $up = nwp_handle_upload($single, 'image', $prefix, 'uploads/');
            if (!$up['ok']) {
                foreach ($paths as $p) nwp_safe_delete_upload($p);
                return ['error' => $up['error']];
            }
            $paths[] = $up['path'];
        }
        if (!$hasFile) {
            return ['provided' => false, 'json' => null];
        }
    } else {
        if ($errors === UPLOAD_ERR_NO_FILE) {
            return ['provided' => false, 'json' => null];
        }
        $up = nwp_handle_upload($_FILES[$file_input], 'image', $prefix, 'uploads/');
        if (!$up['ok']) {
            return ['error' => $up['error']];
        }
        $paths[] = $up['path'];
    }

    if (empty($paths)) {
        return ['provided' => false, 'json' => null];
    }

    if ($id > 0 && $conn) {
        $allowedCols = ['image_before', 'image_after'];
        if (in_array($column_name, $allowedCols, true)) {
            $oldStmt = $conn->prepare("SELECT $column_name FROM news WHERE id = ?");
            $oldStmt->bind_param('i', $id);
            $oldStmt->execute();
            $oldRes = $oldStmt->get_result();
            if ($oldRes && $oldRow = $oldRes->fetch_assoc()) {
                nwp_news_delete_stored_files($oldRow[$column_name]);
            }
            $oldStmt->close();
        }
    }

    return ['provided' => true, 'json' => json_encode($paths)];
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $sql = "SELECT id, category, title, title_si, title_ta, news_date, content, content_si, content_ta, image_url, image_before, image_after, url, gallery_type FROM news ORDER BY news_date DESC, id DESC";
        $result = $conn->query($sql);
        $news = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $news[] = $row;
            }
        }
        echo json_encode(["status" => "success", "news" => $news], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        foreach (['title_si' => 'VARCHAR(255)', 'title_ta' => 'VARCHAR(255)', 'content_si' => 'TEXT', 'content_ta' => 'TEXT'] as $col => $ctype) {
            $chk = $conn->query("SHOW COLUMNS FROM news LIKE '$col'");
            if ($chk && $chk->num_rows == 0) {
                $conn->query("ALTER TABLE news ADD COLUMN $col $ctype DEFAULT NULL");
            }
        }

        if (!isset($_POST['category']) || !isset($_POST['title']) || !isset($_POST['content'])) {
            echo json_encode(["status" => "error", "message" => "Missing required fields (category, title, content)"]);
            exit;
        }

        $category = (string)$_POST['category'];
        $title = (string)$_POST['title'];
        $title_si = !empty($_POST['title_si']) ? (string)$_POST['title_si'] : $title;
        $title_ta = !empty($_POST['title_ta']) ? (string)$_POST['title_ta'] : $title;
        $content = (string)$_POST['content'];
        $content_si = !empty($_POST['content_si']) ? (string)$_POST['content_si'] : $content;
        $content_ta = !empty($_POST['content_ta']) ? (string)$_POST['content_ta'] : $content;
        $news_date = isset($_POST['news_date']) && !empty($_POST['news_date']) ? (string)$_POST['news_date'] : date('Y-m-d');
        $url = isset($_POST['url']) && !empty($_POST['url']) ? (string)$_POST['url'] : '#';
        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $gallery_type = isset($_POST['gallery_type']) && !empty($_POST['gallery_type']) ? (string)$_POST['gallery_type'] : 'none';

        $image_url = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = nwp_handle_upload($_FILES['image'], 'image', 'news', 'uploads/');
            if (!$up['ok']) {
                echo json_encode(["status" => "error", "message" => $up['error']], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $image_url = $up['path'];
            if ($id > 0) {
                $oldStmt = $conn->prepare("SELECT image_url FROM news WHERE id = ?");
                $oldStmt->bind_param('i', $id);
                $oldStmt->execute();
                $oldRes = $oldStmt->get_result();
                if ($oldRes && $oldRow = $oldRes->fetch_assoc()) {
                    nwp_safe_delete_upload($oldRow['image_url']);
                }
                $oldStmt->close();
            }
        }

        $resBefore = nwp_news_upload_multiple('image_before', 'news_before', $id, $conn, 'image_before');
        if (isset($resBefore['error'])) {
            echo json_encode(["status" => "error", "message" => $resBefore['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $resAfter = nwp_news_upload_multiple('image_after', 'news_after', $id, $conn, 'image_after');
        if (isset($resAfter['error'])) {
            echo json_encode(["status" => "error", "message" => $resAfter['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $image_before = $resBefore['json'];
        $image_after = $resAfter['json'];

        if ($id > 0) {
            $curStmt = $conn->prepare("SELECT image_url, image_before, image_after FROM news WHERE id = ?");
            $curStmt->bind_param('i', $id);
            $curStmt->execute();
            $curRes = $curStmt->get_result();
            $curRow = $curRes ? $curRes->fetch_assoc() : ['image_url' => null, 'image_before' => null, 'image_after' => null];
            $curStmt->close();

            $finalImg = ($image_url !== null) ? $image_url : $curRow['image_url'];
            $finalBefore = ($image_before !== null) ? $image_before : $curRow['image_before'];
            $finalAfter = ($image_after !== null) ? $image_after : $curRow['image_after'];

            if ($gallery_type === 'event') {
                nwp_news_delete_stored_files($finalAfter);
                $finalAfter = null;
            } elseif ($gallery_type === 'none') {
                nwp_news_delete_stored_files($finalBefore);
                nwp_news_delete_stored_files($finalAfter);
                $finalBefore = null;
                $finalAfter = null;
            }

            $stmt = $conn->prepare("UPDATE news SET category = ?, title = ?, title_si = ?, title_ta = ?, news_date = ?, content = ?, content_si = ?, content_ta = ?, url = ?, gallery_type = ?, image_url = ?, image_before = ?, image_after = ? WHERE id = ?");
            $stmt->bind_param('sssssssssssssi', $category, $title, $title_si, $title_ta, $news_date, $content, $content_si, $content_ta, $url, $gallery_type, $finalImg, $finalBefore, $finalAfter, $id);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "News article updated successfully", "id" => $id], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_news update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating news article."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            $insBefore = ($gallery_type !== 'none') ? $image_before : null;
            $insAfter = ($gallery_type === 'renovation') ? $image_after : null;
            $stmt = $conn->prepare("INSERT INTO news (category, title, title_si, title_ta, news_date, content, content_si, content_ta, image_url, image_before, image_after, url, gallery_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('sssssssssssss', $category, $title, $title_si, $title_ta, $news_date, $content, $content_si, $content_ta, $image_url, $insBefore, $insAfter, $url, $gallery_type);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "News article added successfully", "id" => $newId], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_news insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error adding news article."], JSON_UNESCAPED_UNICODE);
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

        $selStmt = $conn->prepare("SELECT image_url, image_before, image_after FROM news WHERE id = ?");
        $selStmt->bind_param('i', $id);
        $selStmt->execute();
        $res = $selStmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            nwp_news_delete_stored_files($row['image_url']);
            nwp_news_delete_stored_files($row['image_before']);
            nwp_news_delete_stored_files($row['image_after']);
        }
        $selStmt->close();

        $delStmt = $conn->prepare("DELETE FROM news WHERE id = ?");
        $delStmt->bind_param('i', $id);
        if ($delStmt->execute()) {
            $delStmt->close();
            echo json_encode(["status" => "success", "message" => "News article deleted successfully"]);
        } else {
            error_log('manage_news delete error: ' . $delStmt->error);
            $delStmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting news article."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
