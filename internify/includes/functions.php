<?php
// includes/functions.php - shared helpers used by every page
const APP_DEBUG = true;          // set to false before putting the site online
date_default_timezone_set('Asia/Kolkata');

// ---------- Basic security headers ----------
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

// ---------- Session (own cookie name so other localhost projects don't clash) ----------
if (session_status() === PHP_SESSION_NONE) {
    session_name('internify_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// ---------- Friendly error page for any uncaught error (e.g. table missing) ----------
set_exception_handler(function ($ex) {
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Error</title>'
       . '<div style="font-family:Arial;max-width:620px;margin:60px auto;padding:25px;border:1px solid #eee;border-radius:14px">'
       . '<h2>Something went wrong</h2>'
       . '<p>A database or server error occurred. Make sure you imported <code>database/internship_finder.sql</code>.</p>';
    if (APP_DEBUG) {
        echo '<pre style="white-space:pre-wrap;color:#b42318">' . htmlspecialchars($ex->getMessage()) . '</pre>';
    }
    echo '<a href="index.php">&larr; Back to home</a></div>';
});

// ---------- Fixed option lists (used by forms and validation) ----------
const GENDERS             = ['Male', 'Female', 'Other'];
const COURSES             = ['BCA', 'MCA', 'BBA', 'MBA', 'B.Com', 'B.Sc (IT)', 'M.Sc (IT)', 'B.E / B.Tech', 'M.E / M.Tech', 'Diploma', 'Other'];
const CATEGORIES          = ['Development', 'Design', 'Marketing', 'Writing', 'Analytics'];
const LOCATIONS           = ['Ahmedabad', 'Remote', 'Mumbai', 'Bengaluru', 'Surat', 'Vadodara', 'Pune', 'Delhi', 'Hyderabad'];
const JOB_TYPES           = ['Remote', 'Hybrid', 'On-site'];
const STATUSES            = ['Pending', 'Approved', 'Rejected'];
const INTERNSHIP_STATUSES = ['Active', 'Inactive'];
const FEEDBACK_STATUSES   = ['New', 'Reviewed', 'Resolved'];
const STIPEND_FILTERS     = ['unpaid' => 'Unpaid', '5000' => '₹5,000 and above', '10000' => '₹10,000 and above', '15000' => '₹15,000 and above'];
const CLOSING_SOON_DAYS   = 3;          // "closing soon" = deadline within this many days
const RESUME_MAX_BYTES    = 2097152;    // 2 MB

// ---------- Small helpers ----------
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function get_str(string $key): string
{
    return (isset($_GET[$key]) && is_string($_GET[$key])) ? trim($_GET[$key]) : '';
}

function post_str(string $key): string
{
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? trim($_POST[$key]) : '';
}

// Read a string from any array (returns '' if missing or not a string).
function arr_str(array $a, string $key): string
{
    return (isset($a[$key]) && is_string($a[$key])) ? trim($a[$key]) : '';
}

function like_escape(string $s): string
{
    return addcslashes($s, '%_\\');
}

function fmt_date($d): string
{
    return $d ? date('d M Y', strtotime((string)$d)) : '-';
}

function fmt_datetime($d): string
{
    return $d ? date('d M Y, h:i A', strtotime((string)$d)) : '-';
}

function short_text(string $s, int $len = 110): string
{
    return mb_strlen($s) > $len ? mb_substr($s, 0, $len - 1) . '…' : $s;
}

function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x !== false && $x->format('Y-m-d') === $d;
}

function human_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

function category_icon(string $cat): string
{
    $map = ['Development' => '💻', 'Design' => '🎨', 'Marketing' => '📈', 'Writing' => '✍️', 'Analytics' => '📊'];
    return $map[$cat] ?? '🚀';
}

function status_badge(string $status): string
{
    $cls = ['Pending' => 'pending', 'Approved' => 'approved', 'Rejected' => 'rejected'][$status] ?? 'pending';
    return '<span class="badge badge-' . $cls . '">' . e($status) . '</span>';
}

function active_badge(string $status): string
{
    return $status === 'Active'
        ? '<span class="badge badge-approved">Active</span>'
        : '<span class="badge badge-rejected">Inactive</span>';
}

function feedback_badge(string $status): string
{
    $cls = ['New' => 'pending', 'Reviewed' => 'info', 'Resolved' => 'approved'][$status] ?? 'pending';
    return '<span class="badge badge-' . $cls . '">' . e($status) . '</span>';
}

// Student ID shown to people, e.g. 12 -> STU0012 (the database id stays a plain number).
function student_code(int $id): string
{
    return 'STU' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

// ---------- Deadline helpers ----------
function is_expired($deadline): bool
{
    return $deadline !== null && $deadline < date('Y-m-d');
}

// Whole days from today until the deadline (negative = already passed).
function days_left($deadline): ?int
{
    if (!$deadline) {
        return null;
    }
    $d = new DateTime((string)$deadline);
    $t = new DateTime('today');
    return (int)$t->diff($d)->format('%r%a');
}

function is_closing_soon($deadline): bool
{
    $n = days_left($deadline);
    return $n !== null && $n >= 0 && $n <= CLOSING_SOON_DAYS;
}

function deadline_note($deadline): string
{
    $n = days_left($deadline);
    if ($n === null) {
        return '';
    }
    if ($n < 0) {
        return '<span class="badge badge-rejected">Closed</span>';
    }
    if ($n === 0) {
        return '<span class="badge badge-soon">⏰ Closes today</span>';
    }
    if ($n <= CLOSING_SOON_DAYS) {
        return '<span class="badge badge-soon">⏰ ' . $n . ' day' . ($n > 1 ? 's' : '') . ' left</span>';
    }
    return '<small class="muted">Apply by ' . e(fmt_date($deadline)) . '</small>';
}

// "₹8,000/month" -> 8000, "Unpaid" -> 0. Used for the stipend filter.
function parse_stipend_amount(string $s): int
{
    $s = str_replace([',', '₹'], '', $s);
    if (preg_match('/\d+/', $s, $m)) {
        return min((int)$m[0], 9999999);
    }
    return 0;
}

// ---------- Flash messages (shown once after a redirect) ----------
function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_render(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $out .= '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

// ---------- CSRF protection ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $t = $_POST['csrf_token'] ?? '';
    return is_string($t) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

function require_csrf(string $backUrl): void
{
    if (!csrf_check()) {
        flash_set('danger', 'Security check failed (expired or invalid form). Please try again.');
        redirect($backUrl);
    }
}

// ---------- Database helpers (always prepared statements) ----------
function db_query(mysqli $conn, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function db_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = db_query($conn, $sql, $types, $params);
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function db_one(mysqli $conn, string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_all($conn, $sql, $types, $params);
    return $rows[0] ?? null;
}

function db_value(mysqli $conn, string $sql, string $types = '', array $params = [])
{
    $row = db_one($conn, $sql, $types, $params);
    return $row ? array_values($row)[0] : null;
}

function db_exec(mysqli $conn, string $sql, string $types = '', array $params = []): int
{
    $stmt = db_query($conn, $sql, $types, $params);
    $n = $stmt->affected_rows;
    $stmt->close();
    return $n;
}

// INSERT and return the new auto-increment id.
function db_insert(mysqli $conn, string $sql, string $types = '', array $params = []): int
{
    $stmt = db_query($conn, $sql, $types, $params);
    $id = (int)$stmt->insert_id;
    $stmt->close();
    return $id;
}

// ---------- Website settings (Admin > Settings) ----------
function site_setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        global $conn;
        try {
            foreach (db_all($conn, 'SELECT setting_key, setting_value FROM settings') as $r) {
                $cache[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $t) {
            // settings table missing: fall back to defaults
        }
    }
    return $cache[$key] ?? $default;
}

// ---------- Client info ----------
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function client_agent(): string
{
    return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

// ---------- Authentication guards ----------
function no_cache(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function student_logged_in(): bool
{
    return !empty($_SESSION['student_id']);
}

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

// Returns the logged-in student's row (never includes the password).
function require_student(mysqli $conn): array
{
    no_cache();
    if (!student_logged_in()) {
        flash_set('warning', 'Please login to continue.');
        redirect('login.php');
    }
    $s = db_one($conn, 'SELECT id, full_name, email, mobile, gender, dob, college, course, semester, department,
                               skills, pref_category, pref_location, created_at, last_login
                        FROM students WHERE id = ?', 'i', [(int)$_SESSION['student_id']]);
    if (!$s) {                       // account was deleted by admin
        unset($_SESSION['student_id']);
        flash_set('danger', 'Your account no longer exists.');
        redirect('login.php');
    }
    return $s;
}

function require_admin(mysqli $conn): array
{
    no_cache();
    if (!admin_logged_in()) {
        flash_set('warning', 'Please login as admin to continue.');
        redirect('admin-login.php');
    }
    $a = db_one($conn, 'SELECT id, full_name, email, last_login FROM admins WHERE id = ?', 'i', [(int)$_SESSION['admin_id']]);
    if (!$a) {
        unset($_SESSION['admin_id']);
        redirect('admin-login.php');
    }
    return $a;
}

// ---------- Login tracking ----------
// One row per login ATTEMPT (called only when the login form is submitted, never on page refresh).
function log_student_login(mysqli $conn, ?int $studentId, string $email, bool $success): void
{
    db_exec($conn, 'INSERT INTO login_logs (student_id, email, status, ip_address, user_agent) VALUES (?,?,?,?,?)',
            'issss', [$studentId, mb_substr($email, 0, 150), $success ? 'success' : 'failed', client_ip(), client_agent()]);
    if ($success && $studentId) {
        db_exec($conn, 'UPDATE students SET last_login = NOW() WHERE id = ?', 'i', [$studentId]);
    }
}

function log_admin_login(mysqli $conn, ?int $adminId, string $email, bool $success): void
{
    db_exec($conn, 'INSERT INTO admin_login_logs (admin_id, email, status, ip_address) VALUES (?,?,?,?)',
            'isss', [$adminId, mb_substr($email, 0, 150), $success ? 'success' : 'failed', client_ip()]);
    if ($success && $adminId) {
        db_exec($conn, 'UPDATE admins SET last_login = NOW() WHERE id = ?', 'i', [$adminId]);
    }
}

// 5 failed attempts for the same email within 15 minutes = temporarily blocked.
function login_throttled(mysqli $conn, string $table, string $email): bool
{
    $table = $table === 'admin_login_logs' ? 'admin_login_logs' : 'login_logs';   // whitelist
    $n = (int)db_value($conn, "SELECT COUNT(*) FROM $table
                               WHERE email = ? AND status = 'failed' AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)",
                       's', [$email]);
    return $n >= 5;
}

// ---------- Admin activity log ----------
function log_admin(mysqli $conn, array $admin, string $action, string $entity, ?int $entityId, string $desc): void
{
    try {
        db_exec($conn, 'INSERT INTO admin_activity_logs (admin_id, admin_name, action, entity_type, entity_id, description, ip_address)
                        VALUES (?,?,?,?,?,?,?)',
                'isssiss', [(int)$admin['id'], $admin['full_name'], $action, $entity, $entityId, mb_substr($desc, 0, 500), client_ip()]);
    } catch (Throwable $t) {
        // never break the real action just because the log could not be written
    }
}

// ---------- Notifications ----------
function notify_student(mysqli $conn, int $studentId, string $title, string $message, string $type = 'info', string $link = ''): void
{
    db_exec($conn, 'INSERT INTO notifications (student_id, title, message, type, link) VALUES (?,?,?,?,?)',
            'issss', [$studentId, mb_substr($title, 0, 150), mb_substr($message, 0, 500), $type, $link]);
}

// Sends the same notification to every registered student. Returns how many students got it.
function notify_all_students(mysqli $conn, string $title, string $message, string $type = 'announcement', string $link = ''): int
{
    return db_exec($conn, 'INSERT INTO notifications (student_id, title, message, type, link)
                           SELECT id, ?, ?, ?, ? FROM students',
                   'ssss', [mb_substr($title, 0, 150), mb_substr($message, 0, 500), $type, $link]);
}

function unread_notification_count(mysqli $conn, int $studentId): int
{
    return (int)db_value($conn, 'SELECT COUNT(*) FROM notifications WHERE student_id = ? AND is_read = 0', 'i', [$studentId]);
}

function notification_icon(string $type): string
{
    return ['application' => '📋', 'internship' => '💼', 'announcement' => '📢', 'system' => '⚙️'][$type] ?? '🔔';
}

// ---------- Profile completion ----------
// 12 profile fields share 70 points, the resume is worth 30 points.
function profile_completion(array $s, bool $hasResume): array
{
    $fields = [
        'full_name' => 'Full name', 'email' => 'Email', 'mobile' => 'Mobile number', 'gender' => 'Gender',
        'dob' => 'Date of birth', 'college' => 'College name', 'course' => 'Course', 'semester' => 'Semester',
        'department' => 'Department', 'skills' => 'Skills', 'pref_category' => 'Preferred category',
        'pref_location' => 'Preferred location',
    ];
    $points = 0.0;
    $missing = [];
    $each = 70 / count($fields);
    foreach ($fields as $key => $label) {
        $val = trim((string)($s[$key] ?? ''));
        if ($val !== '' && $val !== '0') {
            $points += $each;
        } else {
            $missing[] = ['label' => $label, 'link' => 'student-profile.php'];
        }
    }
    if ($hasResume) {
        $points += 30;
    } else {
        $missing[] = ['label' => 'Upload your resume', 'link' => 'upload-resume.php'];
    }
    return ['percent' => (int)round($points), 'missing' => $missing];
}

// ---------- Pagination ----------
// returns [current page, total pages, offset]
function paginate(int $total, int $perPage): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = isset($_GET['page']) && is_string($_GET['page']) ? (int)$_GET['page'] : 1;
    $page  = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $perPage];
}

function render_pagination(int $page, int $pages): string
{
    if ($pages <= 1) {
        return '';
    }
    $base = basename($_SERVER['SCRIPT_NAME']);
    $link = function (int $p, string $label, string $cls = '') use ($base) {
        $qs = http_build_query(array_merge($_GET, ['page' => $p]));
        return '<a class="' . $cls . '" href="' . e($base . '?' . $qs) . '">' . $label . '</a>';
    };
    $out = '<nav class="pagination">';
    if ($page > 1) {
        $out .= $link($page - 1, '‹ Prev');
    }
    for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++) {
        $out .= $link($p, (string)$p, $p === $page ? 'active' : '');
    }
    if ($page < $pages) {
        $out .= $link($page + 1, 'Next ›');
    }
    return $out . '</nav>';
}

// Keep only whitelisted keys of a query string (used to return to the same filtered list).
function safe_query(string $qs, array $keys): string
{
    parse_str($qs, $arr);
    $keep = [];
    foreach ($keys as $k) {
        if (isset($arr[$k]) && is_string($arr[$k]) && $arr[$k] !== '') {
            $keep[$k] = $arr[$k];
        }
    }
    return http_build_query($keep);
}

// ---------- CSV export ----------
// Stops formulas such as =CMD() from running when the CSV is opened in Excel.
function csv_safe($v): string
{
    $s = (string)($v ?? '');
    if ($s !== '' && strpbrk($s[0], "=+-@\t\r") !== false) {
        $s = "'" . $s;
    }
    return $s;
}

function csv_download(string $filename, array $header, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");                      // UTF-8 BOM so Excel shows ₹ correctly
    fputcsv($out, $header, ',', '"', '\\');
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_safe', array_values($r)), ',', '"', '\\');
    }
    fclose($out);
    exit;
}

// ---------- Validation: student ----------
function validate_student(mysqli $conn, array $in, bool $requirePassword, int $excludeId = 0): array
{
    $errors = [];
    $d = [];
    foreach (['full_name', 'email', 'mobile', 'gender', 'dob', 'college', 'course', 'semester',
              'department', 'skills', 'pref_category', 'pref_location'] as $k) {
        $d[$k] = (isset($in[$k]) && is_string($in[$k])) ? trim($in[$k]) : '';
    }
    $d['email'] = strtolower($d['email']);

    if (!preg_match("/^[\\p{L}][\\p{L} .'-]{1,99}$/u", $d['full_name'])) {
        $errors[] = 'Full name must be 2-100 characters (letters and spaces only).';
    }
    if ($d['email'] === '' || strlen($d['email']) > 150 || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (db_value($conn, 'SELECT id FROM students WHERE email = ? AND id <> ?', 'si', [$d['email'], $excludeId])) {
        $errors[] = 'This email address is already registered.';
    }
    if (!preg_match('/^[6-9][0-9]{9}$/', $d['mobile'])) {
        $errors[] = 'Mobile number must be a valid 10-digit Indian number (starts with 6-9).';
    }
    if (!in_array($d['gender'], GENDERS, true)) {
        $errors[] = 'Please select a gender.';
    }

    $dob = DateTime::createFromFormat('Y-m-d', $d['dob']);
    if (!$dob || $dob->format('Y-m-d') !== $d['dob']) {
        $errors[] = 'Please enter a valid date of birth.';
    } else {
        $today = new DateTime('today');
        if ($dob > $today) {
            $errors[] = 'Date of birth cannot be in the future.';
        } else {
            $age = $dob->diff($today)->y;
            if ($age < 15 || $age > 60) {
                $errors[] = 'Age must be between 15 and 60 years.';
            }
        }
    }

    if (mb_strlen($d['college']) < 2 || mb_strlen($d['college']) > 150) {
        $errors[] = 'College name is required (max 150 characters).';
    }
    if (!in_array($d['course'], COURSES, true)) {
        $errors[] = 'Please select a course / degree.';
    }
    if (!ctype_digit($d['semester']) || (int)$d['semester'] < 1 || (int)$d['semester'] > 8) {
        $errors[] = 'Please select the current semester (1-8).';
    }
    if (mb_strlen($d['department']) < 2 || mb_strlen($d['department']) > 100) {
        $errors[] = 'Branch / department is required (max 100 characters).';
    }
    if (mb_strlen($d['skills']) < 2 || mb_strlen($d['skills']) > 255) {
        $errors[] = 'Please enter your skills (max 255 characters).';
    }
    if (!in_array($d['pref_category'], CATEGORIES, true)) {
        $errors[] = 'Please select a preferred internship category.';
    }
    if (!in_array($d['pref_location'], LOCATIONS, true)) {
        $errors[] = 'Please select a preferred location.';
    }

    $pw  = (isset($in['password']) && is_string($in['password'])) ? $in['password'] : '';
    $cpw = (isset($in['confirm_password']) && is_string($in['confirm_password'])) ? $in['confirm_password'] : '';
    if ($requirePassword || $pw !== '') {
        if (strlen($pw) < 8 || strlen($pw) > 72 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
            $errors[] = 'Password must be 8-72 characters and contain at least one letter and one number.';
        } elseif ($pw !== $cpw) {
            $errors[] = 'Password and confirm password do not match.';
        }
        $d['password'] = $pw;
    }
    return [$d, $errors];
}

function student_insert(mysqli $conn, array $d): int
{
    return db_insert(
        $conn,
        'INSERT INTO students (full_name, email, mobile, gender, dob, college, course, semester, department,
                               skills, pref_category, pref_location, password)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
        'sssssssisssss',
        [$d['full_name'], $d['email'], $d['mobile'], $d['gender'], $d['dob'], $d['college'], $d['course'],
         (int)$d['semester'], $d['department'], $d['skills'], $d['pref_category'], $d['pref_location'],
         password_hash($d['password'], PASSWORD_DEFAULT)]
    );
}

// Updates profile fields; changes the password only when a new one is provided.
function student_update(mysqli $conn, int $id, array $d): void
{
    db_exec(
        $conn,
        'UPDATE students SET full_name=?, email=?, mobile=?, gender=?, dob=?, college=?, course=?, semester=?,
                department=?, skills=?, pref_category=?, pref_location=? WHERE id=?',
        'sssssssissssi',
        [$d['full_name'], $d['email'], $d['mobile'], $d['gender'], $d['dob'], $d['college'], $d['course'],
         (int)$d['semester'], $d['department'], $d['skills'], $d['pref_category'], $d['pref_location'], $id]
    );
    if (!empty($d['password'])) {
        db_exec($conn, 'UPDATE students SET password=? WHERE id=?', 'si', [password_hash($d['password'], PASSWORD_DEFAULT), $id]);
    }
}

// ---------- Validation: internship ----------
function validate_internship(array $in, bool $isNew): array
{
    $errors = [];
    $d = [];
    foreach (['title', 'company', 'category', 'location', 'type', 'stipend', 'duration',
              'description', 'required_skills', 'deadline', 'status'] as $k) {
        $d[$k] = (isset($in[$k]) && is_string($in[$k])) ? trim($in[$k]) : '';
    }
    if ($d['status'] === '') {
        $d['status'] = 'Active';
    }
    if (mb_strlen($d['title']) < 3 || mb_strlen($d['title']) > 150) {
        $errors[] = 'Internship title must be 3-150 characters.';
    }
    if (mb_strlen($d['company']) < 2 || mb_strlen($d['company']) > 150) {
        $errors[] = 'Company name must be 2-150 characters.';
    }
    if (!in_array($d['category'], CATEGORIES, true)) {
        $errors[] = 'Please select a valid category.';
    }
    if (!in_array($d['location'], LOCATIONS, true)) {
        $errors[] = 'Please select a valid location.';
    }
    if (!in_array($d['type'], JOB_TYPES, true)) {
        $errors[] = 'Please select an internship type.';
    }
    if ($d['stipend'] === '' || mb_strlen($d['stipend']) > 60) {
        $errors[] = 'Stipend is required (e.g. ₹8,000/month or Unpaid).';
    }
    if ($d['duration'] === '' || mb_strlen($d['duration']) > 60) {
        $errors[] = 'Duration is required (e.g. 3 Months).';
    }
    if (mb_strlen($d['description']) < 10 || mb_strlen($d['description']) > 3000) {
        $errors[] = 'Description must be 10-3000 characters.';
    }
    if (mb_strlen($d['required_skills']) < 2 || mb_strlen($d['required_skills']) > 255) {
        $errors[] = 'Required skills are needed (max 255 characters).';
    }
    if (!in_array($d['status'], INTERNSHIP_STATUSES, true)) {
        $errors[] = 'Please select a valid status.';
    }
    if (!valid_date($d['deadline'])) {
        $errors[] = 'Please enter a valid application deadline.';
    } elseif ($d['deadline'] < date('Y-m-d')) {
        if ($isNew) {
            $errors[] = 'Application deadline cannot be in the past.';
        } elseif ($d['status'] === 'Active') {
            $errors[] = 'This deadline has already passed. Extend the deadline or set the status to Inactive.';
        }
    }
    $d['stipend_amount'] = parse_stipend_amount($d['stipend']);
    return [$d, $errors];
}
