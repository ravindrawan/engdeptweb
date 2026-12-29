<?php
// Direct access guard
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

// Prefer environment variables on production, fall back to local XAMPP settings
$db_host = getenv('NWP_DB_HOST') ?: 'localhost';
$db_user = getenv('NWP_DB_USER') ?: 'root';
$db_name = getenv('NWP_DB_NAME') ?: 'nwp_engineering_portal';
$env_pass = getenv('NWP_DB_PASS');

$passwords_to_try = ($env_pass !== false) ? [$env_pass] : ['', 'Ravi@2025', 'root'];
$conn = null;
$db_connection_error = null;

if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

foreach ($passwords_to_try as $test_pass) {
    try {
        $conn = @new mysqli($db_host, $db_user, $test_pass, $db_name);
        if ($conn && !$conn->connect_error) {
            $db_connection_error = null;
            break;
        } else {
            $db_connection_error = $conn ? $conn->connect_error : 'Database connection error';
            $conn = null;
        }
    } catch (Throwable $e) {
        $db_connection_error = $e->getMessage();
        $conn = null;
    }
}

if ($conn && !$conn->connect_error) {
    $conn->set_charset("utf8mb4");
} else {
    if ($db_connection_error) {
        error_log('NWP DB Connection Error: ' . $db_connection_error);
        $db_connection_error = 'Database connection unavailable.';
    }
}

// Prevent browser and proxy caching for all API endpoints
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
}
