<?php
// db_connect.php - MySQL connection (default XAMPP settings)
// Change these only if your MySQL username/password is different.
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'internship_finder';

// Make mysqli throw exceptions so errors are never silently ignored.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+05:30'");   // keep MySQL time = India time = PHP time
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    die('<h2>Database connection failed</h2>'
      . '<p>1) Start <b>MySQL</b> in the XAMPP Control Panel.<br>'
      . '2) Import <code>database/internship_finder.sql</code> in phpMyAdmin.</p>'
      . '<small>' . htmlspecialchars($ex->getMessage()) . '</small>');
}
unset($db_host, $db_user, $db_pass, $db_name);

// Housekeeping: internships whose deadline has passed are switched to Inactive automatically.
try {
    $conn->query("UPDATE internships SET status = 'Inactive' WHERE status = 'Active' AND deadline < CURDATE()");
} catch (mysqli_sql_exception $ex) {
    // Table not upgraded yet - the pages will show the "import the SQL file" hint.
}
