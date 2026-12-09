<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';

$admin = require_admin($conn);

// All numbers below are live counts straight from MySQL.
$m = db_one($conn, "SELECT
        (SELECT COUNT(*) FROM students)                                   AS students,
        (SELECT COUNT(*) FROM students WHERE created_at >= CURDATE())     AS reg_today,
        (SELECT COUNT(*) FROM internships)                                AS internships,
        (SELECT COUNT(*) FROM internships WHERE status = 'Active')        AS active_internships,
        (SELECT COUNT(*) FROM applications)                               AS applications,
        (SELECT COUNT(*) FROM applications WHERE status = 'Pending')      AS pending,
        (SELECT COUNT(*) FROM applications WHERE status = 'Approved')     AS approved,
        (SELECT COUNT(*) FROM applications WHERE status = 'Rejected')     AS rejected,
        (SELECT COUNT(*) FROM student_resumes)                            AS resumes,
        (SELECT COUNT(*) FROM login_logs WHERE status = 'success' AND created_at >= CURDATE()) AS logins_today,
        (SELECT COUNT(*) FROM feedback WHERE status = 'New')              AS new_feedback");
$missingResumes = max(0, (int)$m['students'] - (int)$m['resumes']);

// Recent activity
$recentStudents = db_all($conn, 'SELECT id, full_name, college, course, created_at FROM students ORDER BY id DESC LIMIT 5');
$recentApps = db_all($conn, 'SELECT a.id, a.status, a.applied_at, s.full_name, i.title, i.company
                             FROM applications a
                             JOIN students s ON s.id = a.student_id
                             JOIN internships i ON i.id = a.internship_id
                             ORDER BY a.applied_at DESC, a.id DESC LIMIT 5');
$recentJobs = db_all($conn, 'SELECT id, title, company, status, created_at FROM internships ORDER BY id DESC LIMIT 5');
$recentChanges = db_all($conn, "SELECT admin_name, description, created_at FROM admin_activity_logs
                                WHERE action = 'application_status' ORDER BY id DESC LIMIT 5");
$closing = db_all($conn, "SELECT id, title, company, deadline FROM internships
                          WHERE status = 'Active' AND deadline >= CURDATE() AND deadline <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                          ORDER BY deadline ASC LIMIT 5");

render_header('Admin Dashboard', 'admin');
page_banner('Control center', 'Admin Dashboard', 'Welcome, ' . $admin['full_name'] . '. Everything you need to manage the platform.');
main_open();
?>
    <div class="dashboard six">
        <a class="metric" href="admin-students.php"><small>👥 Total Registered Students</small><b><?= (int)$m['students'] ?></b></a>
        <a class="metric" href="admin-students.php"><small>🆕 Today's Registrations</small><b><?= (int)$m['reg_today'] ?></b></a>
        <a class="metric" href="admin-internships.php"><small>💼 Total Internships</small><b><?= (int)$m['internships'] ?></b></a>
        <a class="metric m-approved" href="admin-internships.php?status=Active"><small>🟢 Active Internships</small><b><?= (int)$m['active_internships'] ?></b></a>
        <a class="metric" href="admin-applications.php"><small>📋 Total Applications</small><b><?= (int)$m['applications'] ?></b></a>
        <a class="metric m-pending" href="admin-applications.php?status=Pending"><small>⏳ Pending Applications</small><b><?= (int)$m['pending'] ?></b></a>
        <a class="metric m-approved" href="admin-applications.php?status=Approved"><small>✅ Approved Applications</small><b><?= (int)$m['approved'] ?></b></a>
        <a class="metric m-rejected" href="admin-applications.php?status=Rejected"><small>❌ Rejected Applications</small><b><?= (int)$m['rejected'] ?></b></a>
        <a class="metric" href="admin-resumes.php?resume=Uploaded"><small>📄 Uploaded Resumes</small><b><?= (int)$m['resumes'] ?></b></a>
        <a class="metric m-rejected" href="admin-resumes.php?resume=Missing"><small>📭 Missing Resumes</small><b><?= $missingResumes ?></b></a>
        <a class="metric" href="admin-reports.php"><small>🔑 Today's Student Logins</small><b><?= (int)$m['logins_today'] ?></b></a>
        <a class="metric m-pending" href="admin-feedback.php?status=New"><small>💬 New Feedback</small><b><?= (int)$m['new_feedback'] ?></b></a>
    </div>

    <div class="section-head" style="margin-top:40px"><h2>Quick Actions</h2></div>
    <div class="grid">
        <a class="card" href="admin-students.php"><h2>👥</h2><h3>Manage Students →</h3><p class="muted">Add, view, edit, export and delete registered students.</p></a>
        <a class="card" href="admin-internships.php"><h2>💼</h2><h3>Manage Internships →</h3><p class="muted">Post openings, activate or deactivate listings.</p></a>
        <a class="card" href="admin-applications.php"><h2>📋</h2><h3>Manage Applications →</h3><p class="muted">Approve or reject student applications.</p></a>
        <a class="card" href="admin-resumes.php"><h2>📄</h2><h3>Resume Management →</h3><p class="muted">See who uploaded a resume and download it securely.</p></a>
        <a class="card" href="admin-reports.php"><h2>📈</h2><h3>Reports &amp; Analytics →</h3><p class="muted">Live statistics, charts and date filters.</p></a>
        <a class="card" href="admin-feedback.php"><h2>💬</h2><h3>Student Feedback →</h3><p class="muted">Read and manage feedback about the platform.</p></a>
    </div>

    <div class="section-head" style="margin-top:40px"><h2>Recent Activity</h2></div>
    <div class="profile-grid">
        <div class="card static">
            <h3>🆕 Recent Student Registrations</h3>
            <ul class="info-list">
<?php foreach ($recentStudents as $s): ?>
                <li><span><a href="admin-view-student.php?id=<?= (int)$s['id'] ?>"><?= e($s['full_name']) ?></a></span><b><?= e($s['course']) ?> · <?= e(fmt_datetime($s['created_at'])) ?></b></li>
<?php endforeach; ?>
<?php if (!$recentStudents): ?><li><span>No students yet.</span></li><?php endif; ?>
            </ul>
        </div>
        <div class="card static">
            <h3>📋 Recent Applications</h3>
            <ul class="info-list">
<?php foreach ($recentApps as $r): ?>
                <li><span><a href="admin-view-application.php?id=<?= (int)$r['id'] ?>"><?= e($r['full_name']) ?></a> → <?= e($r['title']) ?></span><b><?= status_badge($r['status']) ?></b></li>
<?php endforeach; ?>
<?php if (!$recentApps): ?><li><span>No applications yet.</span></li><?php endif; ?>
            </ul>
        </div>
        <div class="card static">
            <h3>💼 Recently Added Internships</h3>
            <ul class="info-list">
<?php foreach ($recentJobs as $j): ?>
                <li><span><a href="admin-view-internship.php?id=<?= (int)$j['id'] ?>"><?= e($j['title']) ?></a> · <?= e($j['company']) ?></span><b><?= active_badge($j['status']) ?></b></li>
<?php endforeach; ?>
<?php if (!$recentJobs): ?><li><span>No internships yet.</span></li><?php endif; ?>
            </ul>
        </div>
        <div class="card static">
            <h3>🔄 Recent Application Status Changes</h3>
            <ul class="info-list">
<?php foreach ($recentChanges as $c): ?>
                <li><span><?= e($c['description']) ?></span><b><?= e(fmt_datetime($c['created_at'])) ?></b></li>
<?php endforeach; ?>
<?php if (!$recentChanges): ?><li><span>No status changes recorded yet.</span></li><?php endif; ?>
            </ul>
        </div>
    </div>

    <div class="card static" style="margin-top:6px">
        <h3>⏰ Internships Closing Within 7 Days</h3>
        <ul class="info-list">
<?php foreach ($closing as $c): ?>
            <li><span><a href="admin-view-internship.php?id=<?= (int)$c['id'] ?>"><?= e($c['title']) ?></a> · <?= e($c['company']) ?></span><b><?= deadline_note($c['deadline']) ?> <?= e(fmt_date($c['deadline'])) ?></b></li>
<?php endforeach; ?>
<?php if (!$closing): ?><li><span>No active internship closes in the next 7 days.</span></li><?php endif; ?>
        </ul>
        <p class="muted" style="margin:12px 0 0;font-size:13px">Internships are switched to <b>Inactive</b> automatically after their deadline passes.</p>
    </div>
<?php main_close(); render_footer(); ?>
