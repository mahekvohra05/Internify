<?php
// Saves an application. The student id ALWAYS comes from the login session,
// never from the form - the form only sends the internship id.
require_once 'db_connect.php';
require_once 'includes/functions.php';
require_once 'includes/resume.php';

$student = require_student($conn);
if (!is_post()) {
    redirect('internships.php');
}

$internshipId = (int)post_str('internship_id');
$back = $internshipId > 0 ? 'details.php?id=' . $internshipId : 'internships.php';
require_csrf($back);

$job = $internshipId > 0 ? db_one($conn, 'SELECT id, title, company, deadline, status FROM internships WHERE id = ?', 'i', [$internshipId]) : null;
if (!$job) {
    flash_set('danger', 'Internship not found.');
    redirect('internships.php');
}
if (is_expired($job['deadline']) || $job['status'] !== 'Active') {
    flash_set('danger', 'Sorry, this internship is closed and no longer accepts applications.');
    redirect($back);
}
if (db_value($conn, 'SELECT id FROM applications WHERE student_id = ? AND internship_id = ?', 'ii', [(int)$student['id'], (int)$job['id']])) {
    flash_set('warning', 'You have already applied for this internship.');
    redirect('my-applications.php');
}

try {
    db_exec($conn, "INSERT INTO applications (student_id, internship_id, status) VALUES (?, ?, 'Pending')",
            'ii', [(int)$student['id'], (int)$job['id']]);
    notify_student($conn, (int)$student['id'], 'Application submitted',
                   'You applied for "' . $job['title'] . '" at ' . $job['company'] . '. Status: Pending.',
                   'application', 'my-applications.php');
    flash_set('success', 'Application submitted for "' . $job['title'] . '". Status: Pending.');
    if (!resume_get($conn, (int)$student['id'])) {
        flash_set('warning', 'Tip: you have not uploaded a resume yet. Upload one so recruiters can review your profile.');
    }
} catch (mysqli_sql_exception $ex) {
    if ((int)$ex->getCode() === 1062) {
        flash_set('warning', 'You have already applied for this internship.');
    } else {
        throw $ex;
    }
}
redirect('my-applications.php');
