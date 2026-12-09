<?php
// POST only. Applications for the internship are removed by the database (ON DELETE CASCADE).
require_once 'db_connect.php';
require_once 'includes/functions.php';

$admin = require_admin($conn);
if (!is_post()) {
    redirect('admin-internships.php');
}
require_csrf('admin-internships.php');

$id = (int)post_str('id');
$job = $id > 0 ? db_one($conn, 'SELECT id, title, company FROM internships WHERE id = ?', 'i', [$id]) : null;
if (!$job) {
    flash_set('danger', 'Internship not found.');
} else {
    db_exec($conn, 'DELETE FROM internships WHERE id = ?', 'i', [$id]);
    log_admin($conn, $admin, 'internship_delete', 'internship', $id, 'Deleted internship "' . $job['title'] . '" at ' . $job['company']);
    flash_set('success', 'Internship "' . $job['title'] . '" and its applications were deleted.');
}
redirect('admin-internships.php');
