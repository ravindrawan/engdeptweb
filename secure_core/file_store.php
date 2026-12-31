<?php
if (!defined('NWP_SECURE_BOOT')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Persistent Chunked MySQL File Vault & Self-Healing Upload Storage
 * Protects uploaded PDFs, documents, and images from disappearing on disk
 * (e.g., ephemeral hosts, redeploys, temp cleaners, accidental deletion).
 */

define('NWP_FILE_CHUNK_BYTES', 393216); // 384 KB chunks — safely below 1 MB max_allowed_packet

function nwp_allowed_vault_extensions() {
    return [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'csv', 'txt', 'zip',
        'jpg', 'jpeg', 'png', 'gif', 'webp'
    ];
}

function nwp_detect_safe_mime($filePath, $ext = '') {
    $ext = strtolower(trim((string)$ext));
    if ($ext === '') {
        $ext = strtolower(pathinfo((string)$filePath, PATHINFO_EXTENSION));
    }
    $map = [
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt'  => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'csv'  => 'text/csv; charset=utf-8',
        'txt'  => 'text/plain; charset=utf-8',
        'zip'  => 'application/zip',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp'
    ];
    return isset($map[$ext]) ? $map[$ext] : 'application/octet-stream';
}

function nwp_normalize_upload_relpath($path) {
    if (!is_string($path)) {
        return null;
    }
    $clean = trim(str_replace('\\', '/', $path));
    if ($clean === '' || strpos($clean, "\0") !== false) {
        return null;
    }
    $clean = ltrim($clean, '/');
    if (strpos($clean, 'uploads/') !== 0) {
        return null;
    }
    if (strpos($clean, '..') !== false) {
        return null;
    }
    $filename = substr($clean, strlen('uploads/'));
    if ($filename === '' || strpos($filename, '/') !== false || $filename[0] === '.') {
        return null;
    }
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($ext, nwp_allowed_vault_extensions(), true)) {
        return null;
    }
    return 'uploads/' . $filename;
}

function nwp_ensure_file_store_schema($conn) {
    if (!($conn instanceof mysqli)) {
        return false;
    }
    $sqlMeta = "CREATE TABLE IF NOT EXISTS uploaded_files_meta (
        file_path VARCHAR(255) PRIMARY KEY,
        original_name VARCHAR(255) DEFAULT NULL,
        mime_type VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream',
        file_size BIGINT NOT NULL DEFAULT 0,
        sha256 CHAR(64) DEFAULT NULL,
        chunk_count INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

    $sqlChunks = "CREATE TABLE IF NOT EXISTS uploaded_file_chunks (
        file_path VARCHAR(255) NOT NULL,
        chunk_index INT NOT NULL,
        chunk_data MEDIUMBLOB NOT NULL,
        PRIMARY KEY (file_path, chunk_index)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

    return (@$conn->query($sqlMeta) !== false) && (@$conn->query($sqlChunks) !== false);
}

function nwp_file_store_save($conn, $relPath, $diskFullPath, $originalName = '', $mimeType = '') {
    if (!($conn instanceof mysqli)) {
        return false;
    }
    $normPath = nwp_normalize_upload_relpath($relPath);
    if ($normPath === null) {
        return false;
    }
    if (!is_file($diskFullPath) || !is_readable($diskFullPath)) {
        return false;
    }
    if (!nwp_ensure_file_store_schema($conn)) {
        return false;
    }

    $ext = strtolower(pathinfo($normPath, PATHINFO_EXTENSION));
    $safeMime = nwp_detect_safe_mime($normPath, $ext);
    if ($mimeType !== '' && $ext !== 'txt' && $ext !== 'csv' && $safeMime === 'application/octet-stream') {
        $safeMime = $mimeType;
    }
    $fileSize = (int)filesize($diskFullPath);
    if ($fileSize <= 0) {
        return false;
    }
    $sha256 = (string)@hash_file('sha256', $diskFullPath);
    $origClean = $originalName !== '' ? basename(str_replace('\\', '/', $originalName)) : basename($normPath);
    $origClean = substr($origClean, 0, 250);

    $fh = @fopen($diskFullPath, 'rb');
    if (!$fh) {
        return false;
    }

    // Remove previous chunks for this path first
    $delStmt = $conn->prepare("DELETE FROM uploaded_file_chunks WHERE file_path = ?");
    if ($delStmt) {
        $delStmt->bind_param('s', $normPath);
        @$delStmt->execute();
        $delStmt->close();
    }

    $chunkIdx = 0;
    $insChunk = $conn->prepare("INSERT INTO uploaded_file_chunks (file_path, chunk_index, chunk_data) VALUES (?, ?, ?)");
    if (!$insChunk) {
        @fclose($fh);
        return false;
    }

    $nullBlob = null;
    while (!feof($fh)) {
        $data = fread($fh, NWP_FILE_CHUNK_BYTES);
        if ($data === false || $data === '') {
            if (feof($fh)) {
                break;
            }
            $insChunk->close();
            @fclose($fh);
            return false;
        }
        $insChunk->bind_param('sib', $normPath, $chunkIdx, $nullBlob);
        $insChunk->send_long_data(2, $data);
        if (!@$insChunk->execute()) {
            error_log('nwp_file_store_save chunk error: ' . $insChunk->error);
            $insChunk->close();
            @fclose($fh);
            return false;
        }
        $chunkIdx++;
    }
    $insChunk->close();
    @fclose($fh);

    if ($chunkIdx === 0) {
        return false;
    }

    $metaStmt = $conn->prepare("INSERT INTO uploaded_files_meta (file_path, original_name, mime_type, file_size, sha256, chunk_count)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            original_name = VALUES(original_name),
            mime_type = VALUES(mime_type),
            file_size = VALUES(file_size),
            sha256 = VALUES(sha256),
            chunk_count = VALUES(chunk_count)");
    if (!$metaStmt) {
        return false;
    }
    $metaStmt->bind_param('sssisi', $normPath, $origClean, $safeMime, $fileSize, $sha256, $chunkIdx);
    $ok = @$metaStmt->execute();
    if (!$ok) {
        error_log('nwp_file_store_save meta error: ' . $metaStmt->error);
    }
    $metaStmt->close();
    return $ok;
}

function nwp_file_store_restore($conn, $relPath) {
    if (!($conn instanceof mysqli)) {
        return null;
    }
    $normPath = nwp_normalize_upload_relpath($relPath);
    if ($normPath === null) {
        return null;
    }
    if (!nwp_ensure_file_store_schema($conn)) {
        return null;
    }

    $metaStmt = $conn->prepare("SELECT file_path, original_name, mime_type, file_size, sha256, chunk_count FROM uploaded_files_meta WHERE file_path = ? LIMIT 1");
    if (!$metaStmt) {
        return null;
    }
    $metaStmt->bind_param('s', $normPath);
    $metaStmt->execute();
    $res = $metaStmt->get_result();
    $meta = $res ? $res->fetch_assoc() : null;
    $metaStmt->close();

    if (!$meta || (int)$meta['chunk_count'] <= 0) {
        return null;
    }

    $projectRoot = realpath(__DIR__ . '/..');
    if ($projectRoot === false) {
        return null;
    }
    $uploadsDir = $projectRoot . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadsDir)) {
        if (!@mkdir($uploadsDir, 0755, true)) {
            return null;
        }
    }

    $filename = basename($normPath);
    $finalPath = $uploadsDir . DIRECTORY_SEPARATOR . $filename;
    $tmpPath = $uploadsDir . DIRECTORY_SEPARATOR . '.restore_' . bin2hex(random_bytes(6)) . '_' . $filename;

    $out = @fopen($tmpPath, 'wb');
    if (!$out) {
        return null;
    }

    $chunkStmt = $conn->prepare("SELECT chunk_data FROM uploaded_file_chunks WHERE file_path = ? ORDER BY chunk_index ASC");
    if (!$chunkStmt) {
        @fclose($out);
        @unlink($tmpPath);
        return null;
    }
    $chunkStmt->bind_param('s', $normPath);
    $chunkStmt->execute();
    $chunkStmt->store_result();
    $chunkStmt->bind_result($chunkData);

    $written = 0;
    $chunkCount = 0;
    while ($chunkStmt->fetch()) {
        if ($chunkData !== null && $chunkData !== '') {
            $bytes = fwrite($out, $chunkData);
            if ($bytes === false) {
                $chunkStmt->close();
                @fclose($out);
                @unlink($tmpPath);
                return null;
            }
            $written += $bytes;
            $chunkCount++;
        }
    }
    $chunkStmt->close();
    @fclose($out);

    if ($chunkCount === 0 || $written <= 0) {
        @unlink($tmpPath);
        return null;
    }

    if (!empty($meta['sha256'])) {
        $restoredHash = (string)@hash_file('sha256', $tmpPath);
        if ($restoredHash !== '' && !hash_equals((string)$meta['sha256'], $restoredHash)) {
            error_log("nwp_file_store_restore SHA256 mismatch for $normPath");
            @unlink($tmpPath);
            return null;
        }
    }

    if (!@rename($tmpPath, $finalPath)) {
        if (!@copy($tmpPath, $finalPath)) {
            @unlink($tmpPath);
            return null;
        }
        @unlink($tmpPath);
    }
    @chmod($finalPath, 0644);

    return $meta;
}

function nwp_file_store_delete($conn, $relPath) {
    if (!($conn instanceof mysqli)) {
        return;
    }
    $normPath = nwp_normalize_upload_relpath($relPath);
    if ($normPath === null) {
        return;
    }
    if (!nwp_ensure_file_store_schema($conn)) {
        return;
    }

    $cStmt = $conn->prepare("DELETE FROM uploaded_file_chunks WHERE file_path = ?");
    if ($cStmt) {
        $cStmt->bind_param('s', $normPath);
        @$cStmt->execute();
        $cStmt->close();
    }
    $mStmt = $conn->prepare("DELETE FROM uploaded_files_meta WHERE file_path = ?");
    if ($mStmt) {
        $mStmt->bind_param('s', $normPath);
        @$mStmt->execute();
        $mStmt->close();
    }
}

function nwp_file_store_stats($conn) {
    $stats = [
        'total_in_vault' => 0,
        'on_disk' => 0,
        'missing_on_disk' => 0,
        'vault_bytes' => 0
    ];
    if (!($conn instanceof mysqli) || !nwp_ensure_file_store_schema($conn)) {
        return $stats;
    }
    $projectRoot = realpath(__DIR__ . '/..');
    if ($projectRoot === false) {
        return $stats;
    }
    $res = $conn->query("SELECT file_path, file_size FROM uploaded_files_meta");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $stats['total_in_vault']++;
            $stats['vault_bytes'] += (int)$row['file_size'];
            $diskPath = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $row['file_path']);
            if (is_file($diskPath) && filesize($diskPath) > 0) {
                $stats['on_disk']++;
            } else {
                $stats['missing_on_disk']++;
            }
        }
    }
    return $stats;
}

function nwp_file_store_sync_disk($conn) {
    $result = [
        'total_in_vault' => 0,
        'on_disk' => 0,
        'backed_up_now' => 0,
        'restored_now' => 0
    ];
    if (!($conn instanceof mysqli) || !nwp_ensure_file_store_schema($conn)) {
        return $result;
    }
    $projectRoot = realpath(__DIR__ . '/..');
    if ($projectRoot === false) {
        return $result;
    }
    $uploadsDir = $projectRoot . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadsDir)) {
        @mkdir($uploadsDir, 0755, true);
    }

    // Load current vault index
    $vaultMap = [];
    $res = $conn->query("SELECT file_path, file_size FROM uploaded_files_meta");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $vaultMap[$row['file_path']] = (int)$row['file_size'];
        }
    }

    // 1. Back up any files present on disk that are not yet backed up (or changed size)
    if (is_dir($uploadsDir)) {
        $entries = @scandir($uploadsDir);
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..' || $entry[0] === '.') {
                    continue;
                }
                $relPath = nwp_normalize_upload_relpath('uploads/' . $entry);
                if ($relPath === null) {
                    continue;
                }
                $fullPath = $uploadsDir . DIRECTORY_SEPARATOR . $entry;
                if (!is_file($fullPath)) {
                    continue;
                }
                $diskSize = (int)filesize($fullPath);
                if ($diskSize <= 0) {
                    continue;
                }
                if (!isset($vaultMap[$relPath]) || $vaultMap[$relPath] !== $diskSize) {
                    if (nwp_file_store_save($conn, $relPath, $fullPath, $entry)) {
                        $vaultMap[$relPath] = $diskSize;
                        $result['backed_up_now']++;
                    }
                }
            }
        }
    }

    // 2. Restore any vaulted files missing on disk (or 0 bytes)
    foreach ($vaultMap as $relPath => $expectedSize) {
        $fullPath = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
        if (!is_file($fullPath) || filesize($fullPath) <= 0) {
            $restored = nwp_file_store_restore($conn, $relPath);
            if ($restored !== null) {
                $result['restored_now']++;
            }
        }
    }

    $stats = nwp_file_store_stats($conn);
    $result['total_in_vault'] = $stats['total_in_vault'];
    $result['on_disk'] = $stats['on_disk'];
    $result['missing_on_disk'] = $stats['missing_on_disk'];
    $result['vault_bytes'] = $stats['vault_bytes'];
    return $result;
}
