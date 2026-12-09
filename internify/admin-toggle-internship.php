<?php
// POST only. Switches an internship between Active and Inactive.
require_once 'db_connect.php';
require_once 'includes/functions.php';

$admin = require_admin($conn);
if (!is_post()) {
    redirect('admin-internships.php');
}
require_csrf('admin-internships.php');

$id = (int)post_str('id');
$job = $id > 0 ? db_one($conn, 'SELECT id, title, status, deadline FROM internships WHERE id = ?', 'i', [$id]) : null;
if (!$job) {
    flash_set('danger', 'Internship not found.');
    redirect('admin-internships.php');
}

if ($job['status'] === 'Active') {
    db_exec($conn, "UPDATE internships SET status = 'Inactive' WHERE id = ?", 'i', [$id]);
    log_admin($conn, $admin, 'internship_deactivate', 'internship', $id, 'Deactivated internship "' . $job['title'] . '"');
    flash_set('success', '"' . $job['title'] . '" is now Inactive and hidden from students.');
} elseif (is_expired($job['deadline'])) {
    flash_set('warning', 'The deadline of "' . $job['title'] . '" has passed. Edit the internship and extend the deadline before activating it.');
} else {
    db_exec($conn, "UPDATE internships SET status = 'Active' WHERE id = ?", 'i', [$id]);
    log_admin($conn, $admin, 'internship_activate', 'internship', $id, 'Activated internship "' . $job['title'] . '"');
    flash_set('success', '"' . $job['title'] . '" is now Active and visible to students.');
}
redirect('admin-internships.php');
