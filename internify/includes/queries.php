<?php
// includes/queries.php - filter builders shared by the admin list pages and the CSV exports.
// Every builder returns [whereSql, bindTypes, bindParams] and only uses prepared-statement placeholders.
require_once __DIR__ . '/functions.php';

const STUDENT_FROM = 'FROM students s LEFT JOIN student_resumes r ON r.student_id = s.id';
const APPLICATION_FROM = 'FROM applications a
                          JOIN students s ON s.id = a.student_id
                          JOIN internships i ON i.id = a.internship_id
                          LEFT JOIN student_resumes r ON r.student_id = s.id';

// Filters for students. $g is normally $_GET.
function student_filter(array $g): array
{
    $where = []; $types = ''; $params = [];
    $q = arr_str($g, 'q');
    if ($q !== '') {
        $like = '%' . like_escape($q) . '%';
        $where[] = '(s.full_name LIKE ? OR s.email LIKE ? OR s.mobile LIKE ?)';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
    $semester = arr_str($g, 'semester');
    if ($semester !== '' && ctype_digit($semester)) {
        $where[] = 's.semester = ?'; $types .= 'i'; $params[] = (int)$semester;
    }
    foreach (['college', 'course', 'department'] as $col) {
        $v = arr_str($g, $col);
        if ($v !== '') {
            $where[] = "s.$col = ?"; $types .= 's'; $params[] = $v;
        }
    }
    $resume = arr_str($g, 'resume');
    if ($resume === 'Uploaded') {
        $where[] = 'r.id IS NOT NULL';
    } elseif ($resume === 'Missing') {
        $where[] = 'r.id IS NULL';
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $types, $params];
}

// Filters for internships. $publicOnly = only what students may see (Active and not expired).
function internship_filter(array $g, bool $publicOnly): array
{
    $where = []; $types = ''; $params = [];
    if ($publicOnly) {
        $where[] = "i.status = 'Active' AND i.deadline >= CURDATE()";
    }
    $q = arr_str($g, 'q');
    if ($q !== '') {
        $like = '%' . like_escape($q) . '%';
        $where[] = '(i.title LIKE ? OR i.company LIKE ? OR i.required_skills LIKE ?)';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
    $category = arr_str($g, 'category');
    if (in_array($category, CATEGORIES, true)) { $where[] = 'i.category = ?'; $types .= 's'; $params[] = $category; }
    $location = arr_str($g, 'location');
    if (in_array($location, LOCATIONS, true))  { $where[] = 'i.location = ?'; $types .= 's'; $params[] = $location; }
    $type = arr_str($g, 'type');
    if (in_array($type, JOB_TYPES, true))      { $where[] = 'i.type = ?';     $types .= 's'; $params[] = $type; }
    $stipend = arr_str($g, 'stipend');
    if ($stipend === 'unpaid') {
        $where[] = 'i.stipend_amount = 0';
    } elseif (isset(STIPEND_FILTERS[$stipend])) {
        $where[] = 'i.stipend_amount >= ?'; $types .= 'i'; $params[] = (int)$stipend;
    }
    if (!$publicOnly) {
        $status = arr_str($g, 'status');
        if (in_array($status, INTERNSHIP_STATUSES, true)) { $where[] = 'i.status = ?'; $types .= 's'; $params[] = $status; }
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $types, $params];
}

// Filters for applications (search, status, internship, applied-date range).
function application_filter(array $g): array
{
    $where = []; $types = ''; $params = [];
    $q = arr_str($g, 'q');
    if ($q !== '') {
        $like = '%' . like_escape($q) . '%';
        $where[] = '(s.full_name LIKE ? OR s.email LIKE ? OR i.title LIKE ? OR i.company LIKE ?)';
        $types .= 'ssss';
        array_push($params, $like, $like, $like, $like);
    }
    $status = arr_str($g, 'status');
    if (in_array($status, STATUSES, true)) { $where[] = 'a.status = ?'; $types .= 's'; $params[] = $status; }
    $internship = arr_str($g, 'internship');
    if ($internship !== '' && ctype_digit($internship)) { $where[] = 'a.internship_id = ?'; $types .= 'i'; $params[] = (int)$internship; }
    $from = arr_str($g, 'date_from');
    if ($from !== '' && valid_date($from)) { $where[] = 'a.applied_at >= ?'; $types .= 's'; $params[] = $from . ' 00:00:00'; }
    $to = arr_str($g, 'date_to');
    if ($to !== '' && valid_date($to)) {
        $where[] = 'a.applied_at < ?'; $types .= 's';
        $params[] = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $types, $params];
}
