<?php
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/secure_core/security.php';
require_once __DIR__ . '/secure_core/file_store.php';

@ini_set('display_errors', '0');

$rawFile = isset($_GET['file']) ? (string)$_GET['file'] : '';
$relPath = nwp_normalize_upload_relpath($rawFile);

if ($relPath === null) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo 'Forbidden or invalid file path.';
    exit;
}

$uploadsRoot = realpath(__DIR__ . '/uploads');
$filename = basename($relPath);
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
$diskPath = ($uploadsRoot !== false ? $uploadsRoot : (__DIR__ . DIRECTORY_SEPARATOR . 'uploads')) . DIRECTORY_SEPARATOR . $filename;

$restoredMeta = null;
if (!is_file($diskPath) || filesize($diskPath) <= 0) {
    if (isset($conn) && $conn instanceof mysqli && (!isset($db_connection_error) || $db_connection_error === null)) {
        $restoredMeta = nwp_file_store_restore($conn, $relPath);
    }
}

if (!is_file($diskPath) || filesize($diskPath) <= 0) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo 'File not found.';
    exit;
}

// Re-verify real path stays strictly inside uploads/
$realRoot = realpath(__DIR__ . '/uploads');
$realFile = realpath($diskPath);
if ($realRoot === false || $realFile === false) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'File not found.';
    exit;
}
$rootNorm = rtrim(str_replace('\\', '/', $realRoot), '/') . '/';
$fileNorm = str_replace('\\', '/', $realFile);
if (strpos($fileNorm, $rootNorm) !== 0) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden.';
    exit;
}

$safeMime = nwp_detect_safe_mime($relPath, $ext);
$fileSize = (int)filesize($realFile);
$forceDownload = (isset($_GET['download']) && $_GET['download'] === '1');

// Build safe download filename
$customName = isset($_GET['name']) ? trim((string)$_GET['name']) : '';
if ($customName !== '') {
    $asciiBase = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $customName);
    $asciiBase = trim((string)$asciiBase, '._-');
    if ($asciiBase === '') {
        $asciiBase = pathinfo($filename, PATHINFO_FILENAME);
    }
    $asciiDownloadName = substr($asciiBase, 0, 120) . '.' . $ext;
    $utf8Base = preg_replace('/[\\\\\/:*?"<>|\r\n]+/u', '_', $customName);
    $utf8Base = trim((string)$utf8Base, ' .');
    $utf8DownloadName = ($utf8Base !== '' ? $utf8Base : $asciiBase) . '.' . $ext;
} else {
    $asciiDownloadName = $filename;
    $utf8DownloadName = $filename;
}

while (ob_get_level() > 0) {
    @ob_end_clean();
}

$disposition = $forceDownload ? 'attachment' : 'inline';
header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $safeMime);
header('Content-Length: ' . $fileSize);
header('Accept-Ranges: bytes');
header('Cache-Control: public, max-age=86400');
header('Content-Disposition: ' . $disposition . '; filename="' . $asciiDownloadName . '"; filename*=UTF-8\'\'' . rawurlencode($utf8DownloadName));

readfile($realFile);
exit;
