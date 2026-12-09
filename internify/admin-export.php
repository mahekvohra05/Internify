<?php
// CSV exports (admin only). Usage: admin-export.php?type=students|internships|applications|logins|resumes
// The list pages pass their current filters, so the CSV matches what is on screen.
// Password columns are never selected, so they can never leak into a file.
require_once 'db_connect.php';
require_once 'includes/functions.php';
require_once 'includes/queries.php';

$admin = require_admin($conn);
$type = get_str('type');
$stamp = date('Y-m-d_His');

if ($type === 'students') {
    list($where, $t, $p) = student_filter($_GET);
    $rows = db_all($conn, 'SELECT s.id, s.full_name, s.email, s.mobile, s.gender, s.dob, s.college, s.course, s.department, s.semester,
                                  s.skills, s.pref_category, s.pref_location, s.created_at, s.last_login,
                                  IF(r.id IS NULL, \'Missing\', \'Uploaded\') AS resume_status '
                           . STUDENT_FROM . " $where ORDER BY s.id DESC", $t, $p);
    $out = [];
    foreach ($rows as $r) {
        $out[] = [student_code((int)$r['id']), $r['full_name'], $r['email'], $r['mobile'], $r['gender'], $r['dob'], $r['college'],
                  $r['course'], $r['department'], $r['semester'], $r['skills'], $r['pref_category'], $r['pref_location'],
                  $r['created_at'], $r['last_login'] ?? 'Never', $r['resume_status']];
    }
    log_admin($conn, $admin, 'export', 'student', null, 'Exported students CSV (' . count($out) . ' rows)');
    csv_download("students_$stamp.csv",
        ['Student ID', 'Full Name', 'Email', 'Mobile', 'Gender', 'Date of Birth', 'College', 'Course', 'Department', 'Semester',
         'Skills', 'Preferred Category', 'Preferred Location', 'Registration Date', 'Last Login', 'Resume Status'], $out);
}

if ($type === 'internships') {
    $g = $_GET;
    $g['type'] = isset($_GET['job_type']) && is_string($_GET['job_type']) ? $_GET['job_type'] : '';   // "type" is taken by the export name
    list($where, $t, $p) = internship_filter($g, false);
    $rows = db_all($conn, "SELECT i.id, i.title, i.company, i.category, i.location, i.type, i.stipend, i.duration, i.required_skills,
                                  i.deadline, i.status, i.created_at,
                                  (SELECT COUNT(*) FROM applications a WHERE a.internship_id = i.id) AS applicants
                           FROM internships i $where ORDER BY i.id DESC", $t, $p);
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['id'], $r['title'], $r['company'], $r['category'], $r['location'], $r['type'], $r['stipend'], $r['duration'],
                  $r['required_skills'], $r['deadline'], $r['status'], $r['created_at'], $r['applicants']];
    }
    log_admin($conn, $admin, 'export', 'internship', null, 'Exported internships CSV (' . count($out) . ' rows)');
    csv_download("internships_$stamp.csv",
        ['ID', 'Title', 'Company', 'Category', 'Location', 'Type', 'Stipend', 'Duration', 'Required Skills', 'Deadline', 'Status', 'Created Date', 'Applicants'], $out);
}

if ($type === 'applications') {
    list($where, $t, $p) = application_filter($_GET);
    $rows = db_all($conn, 'SELECT a.id, s.id AS student_id, s.full_name, s.email, s.mobile, s.college, s.course, s.semester,
                                  i.title, i.company, a.applied_at, a.status, IF(r.id IS NULL, \'Missing\', \'Uploaded\') AS resume_status '
                           . APPLICATION_FROM . " $where ORDER BY a.applied_at DESC, a.id DESC", $t, $p);
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['id'], student_code((int)$r['student_id']), $r['full_name'], $r['email'], $r['mobile'], $r['college'], $r['course'],
                  $r['semester'], $r['title'], $r['company'], $r['applied_at'], $r['status'], $r['resume_status']];
    }
    log_admin($conn, $admin, 'export', 'application', null, 'Exported applications CSV (' . count($out) . ' rows)');
    csv_download("applications_$stamp.csv",
        ['Application ID', 'Student ID', 'Student Name', 'Email', 'Mobile', 'College', 'Course', 'Semester', 'Internship', 'Company',
         'Applied Date', 'Status', 'Resume'], $out);
}

if ($type === 'logins') {
    $where = []; $t = ''; $p = [];
    $from = get_str('from');
    $to = get_str('to');
    if ($from !== '' && valid_date($from)) { $where[] = 'l.created_at >= ?'; $t .= 's'; $p[] = $from . ' 00:00:00'; }
    if ($to !== '' && valid_date($to)) {
        $where[] = 'l.created_at < ?'; $t .= 's'; $p[] = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $rows = db_all($conn, "SELECT l.id, l.student_id, s.full_name, l.email, l.status, l.ip_address, l.created_at
                           FROM login_logs l LEFT JOIN students s ON s.id = l.student_id
                           $whereSql ORDER BY l.id DESC", $t, $p);
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['id'], $r['student_id'] !== null ? student_code((int)$r['student_id']) : '', $r['full_name'] ?? '(unknown)',
                  $r['email'], $r['status'], $r['ip_address'], $r['created_at']];
    }
    log_admin($conn, $admin, 'export', 'login', null, 'Exported student login records CSV (' . count($out) . ' rows)');
    csv_download("login_records_$stamp.csv", ['Log ID', 'Student ID', 'Student Name', 'Email', 'Result', 'IP Address', 'Date & Time'], $out);
}

if ($type === 'resumes') {
    list($where, $t, $p) = student_filter($_GET);
    $rows = db_all($conn, 'SELECT s.id, s.full_name, s.email, s.college, s.course, s.semester,
                                  r.id AS resume_id, r.original_name, r.file_ext, r.file_size, r.uploaded_at '
                           . STUDENT_FROM . " $where ORDER BY s.id DESC", $t, $p);
    $out = [];
    foreach ($rows as $r) {
        $has = $r['resume_id'] !== null;
        $out[] = [student_code((int)$r['id']), $r['full_name'], $r['email'], $r['college'], $r['course'], $r['semester'],
                  $has ? 'Uploaded' : 'Missing', $has ? $r['original_name'] : '', $has ? strtoupper($r['file_ext']) : '',
                  $has ? human_size((int)$r['file_size']) : '', $has ? $r['uploaded_at'] : ''];
    }
    log_admin($conn, $admin, 'export', 'resume', null, 'Exported resume records CSV (' . count($out) . ' rows)');
    csv_download("resumes_$stamp.csv",
        ['Student ID', 'Student Name', 'Email', 'College', 'Course', 'Semester', 'Resume Status', 'File Name', 'File Type', 'File Size', 'Upload Date'], $out);
}

flash_set('danger', 'Unknown export type.');
redirect('admin-dashboard.php');
