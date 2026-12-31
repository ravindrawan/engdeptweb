<?php
if (!defined('NWP_SECURE_BOOT')) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/file_store.php';

/**
 * Hardened File Upload Firewall & Safe Deletion Utilities
 */

function nwp_handle_upload(array $file, $type = 'image', $prefix = 'file', $upload_dir = 'uploads/') {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed or no valid file received.'];
    }

    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }

    $maxSize = ($type === 'image') ? (10 * 1024 * 1024) : (25 * 1024 * 1024);
    if (!isset($file['size']) || $file['size'] <= 0 || $file['size'] > $maxSize) {
        $mb = ($type === 'image') ? '10 MB' : '25 MB';
        return ['ok' => false, 'error' => "File size exceeds allowed limit ($mb)."];
    }

    $origName = isset($file['name']) ? (string)$file['name'] : '';
    if (strpos($origName, "\0") !== false) {
        return ['ok' => false, 'error' => 'Invalid filename.'];
    }

    $baseName = basename($origName);
    $segments = explode('.', strtolower($baseName));
    if (count($segments) < 2) {
        return ['ok' => false, 'error' => 'File must have a valid extension.'];
    }

    $dangerousExts = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'cgi', 'pl', 'py', 'jsp', 'asp', 'aspx', 'sh', 'exe', 'bat',
        'cmd', 'htaccess', 'htpasswd', 'svg', 'html', 'htm', 'js', 'mjs'
    ];
    foreach ($segments as $idx => $seg) {
        if ($idx > 0 && in_array($seg, $dangerousExts, true)) {
            return ['ok' => false, 'error' => 'Blocked dangerous file extension.'];
        }
    }

    $ext = end($segments);

    $allowedImageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $allowedDocExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt', 'zip', 'jpg', 'jpeg', 'png', 'webp'];
    $allowedExts = ($type === 'image') ? $allowedImageExts : $allowedDocExts;

    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'File type not permitted.'];
    }

    $tmpPath = $file['tmp_name'];

    // Verify MIME type via fileinfo
    $imageMimes = [
        'image/jpeg', 'image/pjpeg', 'image/png', 'image/gif', 'image/webp'
    ];
    $docMimes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/csv', 'text/plain', 'application/csv',
        'application/zip', 'application/x-zip-compressed', 'application/octet-stream',
        'image/jpeg', 'image/pjpeg', 'image/png', 'image/webp'
    ];

    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedMime = strtolower((string)@finfo_file($finfo, $tmpPath));
            @finfo_close($finfo);
            $allowedMimes = ($type === 'image') ? $imageMimes : $docMimes;
            if ($detectedMime !== '' && !in_array($detectedMime, $allowedMimes, true)) {
                return ['ok' => false, 'error' => 'File content does not match allowed format (' . $detectedMime . ').'];
            }
        }
    }

    // Strict image verification
    if ($type === 'image') {
        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false) {
            return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
        }
        $allowedImgTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];
        if (!in_array($imgInfo[2], $allowedImgTypes, true)) {
            return ['ok' => false, 'error' => 'Unsupported image format.'];
        }
    }

    // Inspect header bytes for embedded PHP/script payloads
    $fh = @fopen($tmpPath, 'rb');
    if ($fh) {
        $head = @fread($fh, 8192);
        @fclose($fh);
        if ($head !== false) {
            if ($ext === 'pdf' && strpos($head, '%PDF') === false) {
                return ['ok' => false, 'error' => 'Invalid PDF file header.'];
            }
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'txt', 'csv', 'pdf'], true)) {
                if (preg_match('/<\?php|<\?=|<script\b/i', $head)) {
                    return ['ok' => false, 'error' => 'Malicious script signature detected in file.'];
                }
            }
        }
    }

    $upload_dir = rtrim($upload_dir, '/\\') . '/';
    if (!is_dir($upload_dir)) {
        if (!@mkdir($upload_dir, 0755, true)) {
            return ['ok' => false, 'error' => 'Uploads directory could not be initialized.'];
        }
    }
    if (!is_writable($upload_dir)) {
        return ['ok' => false, 'error' => 'Uploads directory is not writable.'];
    }

    $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '_', $prefix);
    $uniqueName = $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destPath = $upload_dir . $uniqueName;

    if (!@move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'error' => 'Failed to store uploaded file.'];
    }

    @chmod($destPath, 0644);

    // Persistent backup inside MySQL chunked file vault so files never disappear on ephemeral disks
    if (isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
        try {
            $relSavePath = 'uploads/' . $uniqueName;
            nwp_file_store_save($GLOBALS['conn'], $relSavePath, $destPath, $baseName, isset($detectedMime) ? $detectedMime : '');
        } catch (Throwable $e) {
            error_log('File vault backup warning: ' . $e->getMessage());
        }
    }

    return ['ok' => true, 'path' => $destPath, 'ext' => $ext];
}

function nwp_safe_delete_upload($path) {
    if (empty($path) || $path === '#') {
        return;
    }
    $path = str_replace('\\', '/', (string)$path);
    if (strpos($path, 'uploads/') !== 0 || strpos($path, '..') !== false) {
        return;
    }

    // Remove from persistent MySQL file vault even if already missing from disk
    if (isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
        try {
            nwp_file_store_delete($GLOBALS['conn'], $path);
        } catch (Throwable $e) {
            error_log('File vault delete warning: ' . $e->getMessage());
        }
    }

    $uploadsRoot = realpath(__DIR__ . '/../uploads');
    $targetReal = realpath(__DIR__ . '/../' . $path);
    if ($uploadsRoot === false || $targetReal === false) {
        return;
    }
    $uploadsRootNorm = rtrim(str_replace('\\', '/', $uploadsRoot), '/') . '/';
    $targetNorm = str_replace('\\', '/', $targetReal);
    if (strpos($targetNorm, $uploadsRootNorm) === 0 && is_file($targetReal)) {
        @unlink($targetReal);
    }
}
