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

function nwp_proj_delete_stored_files($val) {
    if (!$val) return;
    if (strpos($val, '[') === 0) {
        $paths = json_decode($val, true) ?: [];
    } else {
        $paths = array_filter(explode(',', $val));
    }
    foreach ($paths as $p) {
        nwp_safe_delete_upload($p);
    }
}

function nwp_proj_upload_multiple($file_input, $prefix, $id, $conn, $column_name) {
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
            $oldStmt = $conn->prepare("SELECT $column_name FROM projects WHERE id = ?");
            $oldStmt->bind_param('i', $id);
            $oldStmt->execute();
            $oldRes = $oldStmt->get_result();
            if ($oldRes && $oldRow = $oldRes->fetch_assoc()) {
                nwp_proj_delete_stored_files($oldRow[$column_name]);
            }
            $oldStmt->close();
        }
    }

    return ['provided' => true, 'json' => json_encode($paths)];
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $sql = "SELECT id, category, title_en, title_si, title_ta, description_en, description_si, description_ta, image_url, image_before, image_after, financial_details, gallery_type FROM projects ORDER BY id DESC";
        $result = $conn->query($sql);
        $projects = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $projects[] = $row;
            }
        }
        echo json_encode(["status" => "success", "projects" => $projects], JSON_UNESCAPED_UNICODE);
        break;

    case 'POST':
        nwp_require_admin_api('staff', true);
        if (!isset($_POST['category']) || !isset($_POST['title_en']) || !isset($_POST['description_en'])) {
            echo json_encode(["status" => "error", "message" => "Missing required fields (category, title_en, description_en)"]);
            exit;
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;
        $category = (string)$_POST['category'];
        $title_en = (string)$_POST['title_en'];
        $title_si = isset($_POST['title_si']) ? (string)$_POST['title_si'] : '';
        $title_ta = isset($_POST['title_ta']) ? (string)$_POST['title_ta'] : '';
        $description_en = (string)$_POST['description_en'];
        $description_si = isset($_POST['description_si']) ? (string)$_POST['description_si'] : '';
        $description_ta = isset($_POST['description_ta']) ? (string)$_POST['description_ta'] : '';
        $financial_details = isset($_POST['financial_details']) ? (string)$_POST['financial_details'] : '';
        $gallery_type = isset($_POST['gallery_type']) && !empty($_POST['gallery_type']) ? (string)$_POST['gallery_type'] : 'none';

        $existing_images = [];
        $curBefore = null;
        $curAfter = null;
        if ($id > 0) {
            $oldStmt = $conn->prepare("SELECT image_url, image_before, image_after FROM projects WHERE id = ?");
            $oldStmt->bind_param('i', $id);
            $oldStmt->execute();
            $oldRes = $oldStmt->get_result();
            if ($oldRes && $oldRow = $oldRes->fetch_assoc()) {
                $curBefore = $oldRow['image_before'];
                $curAfter = $oldRow['image_after'];
                $old_img_url = $oldRow['image_url'];
                if ($old_img_url) {
                    if (strpos($old_img_url, '[') === 0) {
                        $existing_images = json_decode($old_img_url, true) ?: [];
                    } else {
                        $existing_images = array_filter(explode(',', $old_img_url));
                    }
                }
            }
            $oldStmt->close();
        }

        if (isset($_FILES['images']) && is_array($_FILES['images']['error'])) {
            $new_images = [];
            $hasAny = false;
            $file_count = count($_FILES['images']['error']);
            for ($i = 0; $i < $file_count; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                $hasAny = true;
                $single = [
                    'name' => $_FILES['images']['name'][$i],
                    'type' => $_FILES['images']['type'][$i],
                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                    'error' => $_FILES['images']['error'][$i],
                    'size' => $_FILES['images']['size'][$i]
                ];
                $up = nwp_handle_upload($single, 'image', 'project', 'uploads/');
                if (!$up['ok']) {
                    foreach ($new_images as $p) nwp_safe_delete_upload($p);
                    echo json_encode(["status" => "error", "message" => $up['error']], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $new_images[] = $up['path'];
            }
            if ($hasAny && !empty($new_images)) {
                foreach ($existing_images as $old_img) {
                    nwp_safe_delete_upload($old_img);
                }
                $existing_images = $new_images;
            }
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = nwp_handle_upload($_FILES['image'], 'image', 'project', 'uploads/');
            if (!$up['ok']) {
                echo json_encode(["status" => "error", "message" => $up['error']], JSON_UNESCAPED_UNICODE);
                exit;
            }
            foreach ($existing_images as $old_img) {
                nwp_safe_delete_upload($old_img);
            }
            $existing_images = [$up['path']];
        }

        $image_url_str = !empty($existing_images) ? json_encode($existing_images) : null;

        $resBefore = nwp_proj_upload_multiple('image_before', 'proj_before', $id, $conn, 'image_before');
        if (isset($resBefore['error'])) {
            echo json_encode(["status" => "error", "message" => $resBefore['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $resAfter = nwp_proj_upload_multiple('image_after', 'proj_after', $id, $conn, 'image_after');
        if (isset($resAfter['error'])) {
            echo json_encode(["status" => "error", "message" => $resAfter['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $image_before = $resBefore['json'];
        $image_after = $resAfter['json'];

        if ($id > 0) {
            $finalBefore = ($image_before !== null) ? $image_before : $curBefore;
            $finalAfter = ($image_after !== null) ? $image_after : $curAfter;

            if ($gallery_type === 'event') {
                nwp_proj_delete_stored_files($finalAfter);
                $finalAfter = null;
            } elseif ($gallery_type === 'none') {
                nwp_proj_delete_stored_files($finalBefore);
                nwp_proj_delete_stored_files($finalAfter);
                $finalBefore = null;
                $finalAfter = null;
            }

            $stmt = $conn->prepare("UPDATE projects SET category = ?, title_en = ?, title_si = ?, title_ta = ?, description_en = ?, description_si = ?, description_ta = ?, financial_details = ?, gallery_type = ?, image_url = ?, image_before = ?, image_after = ? WHERE id = ?");
            $stmt->bind_param('ssssssssssssi', $category, $title_en, $title_si, $title_ta, $description_en, $description_si, $description_ta, $financial_details, $gallery_type, $image_url_str, $finalBefore, $finalAfter, $id);
            if ($stmt->execute()) {
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Project updated successfully", "id" => $id], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_projects update error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error updating project."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            $insBefore = ($gallery_type !== 'none') ? $image_before : null;
            $insAfter = ($gallery_type === 'renovation') ? $image_after : null;
            $stmt = $conn->prepare("INSERT INTO projects (category, title_en, title_si, title_ta, description_en, description_si, description_ta, image_url, financial_details, image_before, image_after, gallery_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssssssssss', $category, $title_en, $title_si, $title_ta, $description_en, $description_si, $description_ta, $image_url_str, $financial_details, $insBefore, $insAfter, $gallery_type);
            if ($stmt->execute()) {
                $newId = $stmt->insert_id;
                $stmt->close();
                echo json_encode(["status" => "success", "message" => "Project added successfully", "id" => $newId], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('manage_projects insert error: ' . $stmt->error);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Error adding project."], JSON_UNESCAPED_UNICODE);
            }
        }
        break;

    case 'DELETE':
        nwp_require_admin_api('staff', true);
        if (!isset($_GET['id'])) {
            echo json_encode(["status" => "error", "message" => "Missing project ID"]);
            exit;
        }
        $id = intval($_GET['id']);

        $selStmt = $conn->prepare("SELECT image_url, image_before, image_after FROM projects WHERE id = ?");
        $selStmt->bind_param('i', $id);
        $selStmt->execute();
        $res = $selStmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            nwp_proj_delete_stored_files($row['image_url']);
            nwp_proj_delete_stored_files($row['image_before']);
            nwp_proj_delete_stored_files($row['image_after']);
        }
        $selStmt->close();

        $delStmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
        $delStmt->bind_param('i', $id);
        if ($delStmt->execute()) {
            $delStmt->close();
            echo json_encode(["status" => "success", "message" => "Project deleted successfully"]);
        } else {
            error_log('manage_projects delete error: ' . $delStmt->error);
            $delStmt->close();
            echo json_encode(["status" => "error", "message" => "Error deleting project."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

if ($conn) $conn->close();
