<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = '127.0.0.1';
$DB_USER = 'hoteluser';
$DB_PASS = 'pass123!';
$DB_NAME = 'hotel_management';
$DB_PORT = 3306;

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, '', $DB_PORT);
$mysqli->set_charset('utf8mb4');

/** Create DB if missing */
$mysqli->query("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
$mysqli->select_db($DB_NAME);

/**
 * If one or more required tables are missing, run db.sql to create everything and seed sample data.
 * This is idempotent because db.sql uses IF NOT EXISTS / INSERT IGNORE / ON DUPLICATE KEY UPDATE.
 */
$required = ['users','rooms','bookings','payments','feedback'];
$placeholders = implode(',', array_fill(0, count($required), '?'));
$sql = "SELECT table_name FROM information_schema.tables WHERE table_schema=? AND table_name IN ($placeholders)";
$stmt = $mysqli->prepare($sql);
$params = array_merge([$DB_NAME], $required);
$types = str_repeat('s', count($params));
$stmt->bind_param($types, ...$params);
$stmt->execute();
$have = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'table_name');
$missing = array_diff($required, $have);

if (!empty($missing)) {
    $sqlFile = __DIR__ . '/../db.sql';
    if (file_exists($sqlFile)) {
        $commands = file_get_contents($sqlFile);
        try {
            // Run SQL file; some statements may generate warnings (enum truncation, etc.) on certain MySQL setups.
            // We catch and log exceptions so the app can continue rather than fatally aborting on a warning.
            $mysqli->multi_query($commands);
            while ($mysqli->more_results() && $mysqli->next_result()) { /* flush */ }
        } catch (mysqli_sql_exception $e) {
            // Log the warning to error log and continue. The DB should be usable even if some rows produced warnings.
            error_log("DB import warning: " . $e->getMessage());
            while ($mysqli->more_results()) {
                // attempt to flush remaining results
                @$mysqli->next_result();
            }
        }
    }
}

/** Ready to use: $mysqli */
