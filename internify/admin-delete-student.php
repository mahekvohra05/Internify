<?php
// POST only. Applications, resume record, notifications and feedback of the student are removed by the
// database (ON DELETE CASCADE); the resume FILE is deleted from disk here.
require_once 'db_connect.php';
require_once 'includes/functions.php';
require_once 'includes/resume.php';

$admin = require_admin($conn);
if (!is_post()) {
    redirect('admin-students.php');
}
require_csrf('admin-students.php');

$id = (int)post_str('id');
$student = $id > 0 ? db_one($conn, 'SELECT id, full_name FROM students WHERE id = ?', 'i', [$id]) : null;
if (!$student) {
    flash_set('danger', 'Student not found.');
} else {
    $resume = resume_get($conn, $id);
    db_exec($conn, 'DELETE FROM students WHERE id = ?', 'i', [$id]);
    if ($resume && is_file(resume_path($resume['stored_name']))) {
        @unlink(resume_path($resume['stored_name']));
    }
    log_admin($conn, $admin, 'student_delete', 'student', $id, 'Deleted student ' . $student['full_name'] . ' (' . student_code($id) . ')');
    flash_set('success', 'Student "' . $student['full_name'] . '" and their applications were deleted.');
}
redirect('admin-students.php');
