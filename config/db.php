<?php
// Fill these in from your hosting panel. Do NOT reuse credentials from the old system.
define('DB_HOST', 'sql312.infinityfree.com');
define('DB_USER', 'if0_42310084');
define('DB_PASS', 'Twk8nKSkSh3b5mv');
define('DB_NAME', 'if0_42310084_pwd_jobconnect');
define('BASE_URL', '/');   // e.g. '/jobconnect/' if deployed in a subfolder

// Google Maps (carried over from the old system). One key serves the Maps JavaScript API
// (address autocomplete + draggable pin) and the Maps Embed API (route preview when endorsing).
// In Google Cloud Console, restrict it by HTTP referrer to this site's domain so it can't be reused elsewhere.
define('GOOGLE_MAPS_API_KEY', 'AIzaSyAGTUqLMMryDOd038jGy1oU9POs9_SLDX4');

date_default_timezone_set('Asia/Manila');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+08:00'");
} catch (mysqli_sql_exception $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('We are having trouble connecting right now. Please try again in a few minutes.');
}
require_once __DIR__ . '/encryption.php';
require_once dirname(__DIR__) . '/classes/Crypto.php';
