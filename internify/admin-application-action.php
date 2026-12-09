<?php
// POST only. Changes an application's status (Approve / Reject / Pending) or deletes it.
// Approve / Reject also sends a notification to the student, and every action is written to the admin activity log.
require_once 'db_connect.php';
require_once 'includes/functions.php';

$admin = require_admin($conn);
if (!is_post()) {
    redirect('admin-applications.php');
}

$id = (int)post_str('id');
$action = post_str('action');
$status = post_str('status');
$qs = safe_query(post_str('return_qs'), ['q', 'status', 'internship', 'date_from', 'date_to', 'page']);
$listUrl = 'admin-applications.php' . ($qs !== '' ? '?' . $qs : '');
$backUrl = (post_str('back') === 'view' && $id > 0) ? 'admin-view-application.php?id=' . $id : $listUrl;

require_csrf($backUrl);

$app = $id > 0 ? db_one($conn, 'SELECT a.id, a.status, a.student_id, s.full_name, i.title, i.company
                                FROM applications a
                                JOIN students s ON s.id = a.student_id
                                JOIN internships i ON i.id = a.internship_id
                                WHERE a.id = ?', 'i', [$id]) : null;
if (!$app) {
    flash_set('danger', 'Application not found.');
    redirect($listUrl);
}

if ($action === 'status' && in_array($status, STATUSES, true)) {
    if ($app['status'] === $status) {
        flash_set('info', 'Application #' . $id . ' is already ' . $status . '.');
        redirect($backUrl);
    }
    db_exec($conn, 'UPDATE applications SET status = ? WHERE id = ?', 'si', [$status, $id]);
    log_admin($conn, $admin, 'application_status', 'application', $id,
              'Application #' . $id . ' (' . $app['full_name'] . ' → ' . $app['title'] . ') changed ' . $app['status'] . ' → ' . $status);

    if ($status === 'Approved') {
        notify_student($conn, (int)$app['student_id'], 'Application approved 🎉',
                       'Congratulations! Your application for "' . $app['title'] . '" at ' . $app['company'] . ' was approved.',
                       'application', 'my-applications.php');
    } elseif ($status === 'Rejected') {
        notify_student($conn, (int)$app['student_id'], 'Application update',
                       'Your application for "' . $app['title'] . '" at ' . $app['company'] . ' was not selected this time. Keep applying!',
                       'application', 'my-applications.php');
    }
    flash_set('success', 'Application #' . $id . ' is now ' . $status . '.' . ($status !== 'Pending' ? ' The student was notified.' : ''));
    redirect($backUrl);
}
if ($action === 'delete') {
    db_exec($conn, 'DELETE FROM applications WHERE id = ?', 'i', [$id]);
    log_admin($conn, $admin, 'application_delete', 'application', $id,
              'Deleted application #' . $id . ' (' . $app['full_name'] . ' → ' . $app['title'] . ')');
    flash_set('success', 'Application #' . $id . ' was deleted.');
    redirect($listUrl);          // the view page no longer exists after deleting
}

flash_set('danger', 'Invalid action.');
redirect($backUrl);
