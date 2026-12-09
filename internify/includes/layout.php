<?php
// includes/layout.php - page header, navigation, footer and reusable cards
require_once __DIR__ . '/functions.php';

function render_header(string $title, string $area = 'public'): void
{
    global $conn;
    $cur = basename($_SERVER['SCRIPT_NAME']);
    $is  = function (array $files) use ($cur) { return in_array($cur, $files, true) ? ' class="active"' : ''; };

    $unread = 0;
    if ($area !== 'admin' && student_logged_in() && isset($conn)) {
        try {
            $unread = unread_notification_count($conn, (int)$_SESSION['student_id']);
        } catch (Throwable $t) {
            $unread = 0;
        }
    }
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> | Internify</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="nav">
<?php if ($area === 'admin'): ?>
    <a class="brand" href="admin-dashboard.php">✦ Intern<span>ify</span> <small style="font-size:12px;color:#8590ab">ADMIN</small></a>
    <button class="menu btn light" type="button" onclick="document.querySelector('.links').classList.toggle('open')">☰ Menu</button>
    <nav class="links">
        <a href="index.php" target="_blank" rel="noopener">View Site</a>
    </nav>
<?php else: ?>
    <a class="brand" href="index.php">✦ Intern<span>ify</span></a>
    <button class="menu btn light" type="button" onclick="document.querySelector('.links').classList.toggle('open')">☰ Menu</button>
    <nav class="links">
<?php if (student_logged_in()): ?>
        <a<?= $is(['internships.php', 'details.php']) ?> href="internships.php">Explore Internships</a>
        <a<?= $is(['student-dashboard.php']) ?> href="student-dashboard.php">Dashboard</a>
        <a<?= $is(['my-applications.php']) ?> href="my-applications.php">My Applications</a>
        <a<?= $is(['upload-resume.php']) ?> href="upload-resume.php">My Resume</a>
        <a<?= $is(['notifications.php']) ?> href="notifications.php">🔔 Notifications<?= $unread > 0 ? ' <span class="count-pill">' . (int)$unread . '</span>' : '' ?></a>
        <a<?= $is(['student-profile.php', 'change-password.php']) ?> href="student-profile.php">My Profile</a>
        <a<?= $is(['feedback.php']) ?> href="feedback.php">Feedback</a>
        <a class="btn light" href="logout.php">Logout</a>
<?php else: ?>
        <a<?= $is(['index.php']) ?> href="index.php">Home</a>
        <a<?= $is(['internships.php', 'details.php']) ?> href="internships.php">Explore Internships</a>
        <a href="admin-login.php">Admin</a>
        <a class="btn light" href="login.php">Login</a>
        <a class="btn" href="register.php">Get Started</a>
<?php endif; ?>
    </nav>
<?php endif; ?>
</header>
<?php if ($area === 'admin'): ?>
<nav class="subnav" aria-label="Admin navigation">
    <a<?= $is(['admin-dashboard.php']) ?> href="admin-dashboard.php">📊 Dashboard</a>
    <a<?= $is(['admin-students.php', 'admin-add-student.php', 'admin-edit-student.php', 'admin-view-student.php']) ?> href="admin-students.php">👥 Manage Students</a>
    <a<?= $is(['admin-internships.php', 'admin-add-internship.php', 'admin-edit-internship.php', 'admin-view-internship.php']) ?> href="admin-internships.php">💼 Manage Internships</a>
    <a<?= $is(['admin-applications.php', 'admin-view-application.php']) ?> href="admin-applications.php">📋 Manage Applications</a>
    <a<?= $is(['admin-resumes.php']) ?> href="admin-resumes.php">📄 Resume Management</a>
    <a<?= $is(['admin-reports.php']) ?> href="admin-reports.php">📈 Reports &amp; Analytics</a>
    <a<?= $is(['admin-notifications.php', 'admin-feedback.php']) ?> href="admin-notifications.php">🔔 Notifications</a>
    <a<?= $is(['admin-activity-logs.php']) ?> href="admin-activity-logs.php">🕘 Admin Activity Logs</a>
    <a<?= $is(['admin-settings.php']) ?> href="admin-settings.php">⚙️ Settings</a>
    <a class="logout" href="admin-logout.php">Logout</a>
</nav>
<?php endif; ?>
<?php
}

function page_banner(string $eyebrow, string $h1, string $lead = ''): void
{
    echo '<section class="page-title"><div class="container">';
    if ($eyebrow !== '') {
        echo '<span class="eyebrow">' . e($eyebrow) . '</span>';
    }
    echo '<h1>' . e($h1) . '</h1>';
    if ($lead !== '') {
        echo '<p class="lead">' . e($lead) . '</p>';
    }
    echo '</div></section>';
}

function main_open(): void
{
    echo '<main class="container">' . flash_render();
}

function main_close(): void
{
    echo '</main>';
}

// $extraScripts = raw <script> tags that must load after the page content (e.g. Chart.js).
function render_footer(string $extraScripts = ''): void
{
    ?>
<footer>
    <b class="brand">✦ Intern<span>ify</span></b>
    <p><?= e(site_setting('site_tagline', 'Connecting talent with opportunity')) ?> · <?= e(site_setting('footer_text', 'Internship Finder System')) ?></p>
    <small>📧 <?= e(site_setting('contact_email')) ?> &nbsp;·&nbsp; 📞 <?= e(site_setting('contact_phone')) ?> &nbsp;·&nbsp; 📍 <?= e(site_setting('contact_address')) ?></small>
    <br><small>© <?= date('Y') ?> <?= e(site_setting('site_name', 'Internify')) ?>. Made for aspiring professionals.</small>
</footer>
<script src="assets/js/app.js"></script>
<?= $extraScripts ?>
</body>
</html>
<?php
}

// ---------- Internship card (home page, internships page, student dashboard) ----------
function internship_card(array $job, array $appliedIds = []): string
{
    $closed  = is_expired($job['deadline']) || (($job['status'] ?? 'Active') !== 'Active');
    $applied = in_array((int)$job['id'], $appliedIds, true);
    $note    = $closed ? '<span class="badge badge-rejected">Closed</span>'
             : ($applied ? '<span class="badge badge-approved">Applied</span> ' . deadline_note($job['deadline'])
             : deadline_note($job['deadline']));
    return '<article class="card">'
        . '<div class="company"><div class="logo">' . category_icon($job['category']) . '</div>'
        . '<div><h3>' . e($job['company']) . '</h3><small>📍 ' . e($job['location']) . '</small></div></div>'
        . '<h3>' . e($job['title']) . '</h3>'
        . '<p class="muted">' . e(short_text($job['description'])) . '</p>'
        . '<div class="tags"><span class="tag">' . e($job['category']) . '</span><span class="tag">' . e($job['type'])
        . '</span><span class="tag">' . e($job['duration']) . '</span></div>'
        . '<div class="card-foot"><b>' . e($job['stipend']) . '</b>'
        . '<a class="btn light" href="details.php?id=' . (int)$job['id'] . '">View Details →</a></div>'
        . '<div style="margin-top:12px">' . $note . '</div>'
        . '</article>';
}

// Internship ids the logged-in student has already applied for.
function applied_ids(mysqli $conn): array
{
    if (!student_logged_in()) {
        return [];
    }
    $rows = db_all($conn, 'SELECT internship_id FROM applications WHERE student_id = ?', 'i', [(int)$_SESSION['student_id']]);
    return array_map('intval', array_column($rows, 'internship_id'));
}
