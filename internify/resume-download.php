<?php
// Private resume download / view.
//   Student : resume-download.php            -> their OWN resume only
//   Admin   : resume-download.php?student=ID -> any student's resume (admin login required)
// Files live in uploads/resumes (blocked from direct web access by .htaccess) and are only
// ever sent through this script after the login checks below.
require_once 'db_connect.php';
require_once 'includes/functions.php';
require_once 'includes/resume.php';

no_cache();
$asAdmin = false;
$admin = null;
if (get_str('student') !== '') {
    $admin = require_admin($conn);                 // redirects to admin-login.php when not an admin
    $asAdmin = true;
    $sid = ctype_digit(get_str('student')) ? (int)get_str('student') : 0;
} else {
    $student = require_student($conn);
    $sid = (int)$student['id'];
}

$failUrl = $asAdmin ? 'admin-resumes.php' : 'upload-resume.php';
$r = $sid > 0 ? resume_get($conn, $sid) : null;
if (!$r) {
    flash_set('warning', 'No resume found.');
    redirect($failUrl);
}
$path = resume_path($r['stored_name']);
if (!is_file($path) || !is_readable($path)) {
    flash_set('danger', 'The resume file is missing on the server. Please upload it again.');
    redirect($failUrl);
}

$ext = $r['file_ext'];
$mime = RESUME_DOWNLOAD_MIME[$ext] ?? 'application/octet-stream';
$inline = (get_str('view') === '1' && $ext === 'pdf');   // only PDFs may open in the browser tab
$name = preg_replace('/[^A-Za-z0-9._ -]/', '_', $r['original_name']);
if ($name === '' || $name === null) {
    $name = 'resume.' . $ext;
}

if ($asAdmin) {
    log_admin($conn, $admin, $inline ? 'resume_view' : 'resume_download', 'resume', (int)$r['id'],
              ($inline ? 'Viewed' : 'Downloaded') . ' resume of student #' . $sid . ' (' . $name . ')');
}

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
