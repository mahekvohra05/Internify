<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/resume.php';

$student = require_student($conn);
$sid = (int)$student['id'];

$counts = db_one($conn, "SELECT COUNT(*) AS total,
                                COALESCE(SUM(status='Pending'),0)  AS pending,
                                COALESCE(SUM(status='Approved'),0) AS approved,
                                COALESCE(SUM(status='Rejected'),0) AS rejected
                         FROM applications WHERE student_id = ?", 'i', [$sid]);
$recent = db_all($conn, 'SELECT a.id, a.status, a.applied_at, i.id AS internship_id, i.title, i.company
                         FROM applications a JOIN internships i ON i.id = a.internship_id
                         WHERE a.student_id = ? ORDER BY a.applied_at DESC, a.id DESC LIMIT 5', 'i', [$sid]);
$latest = db_all($conn, "SELECT * FROM internships WHERE status = 'Active' AND deadline >= CURDATE() ORDER BY id DESC LIMIT 3");
$closing = db_all($conn, "SELECT id, title, company, deadline FROM internships
                          WHERE status = 'Active' AND deadline >= CURDATE() AND deadline <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                          ORDER BY deadline ASC LIMIT 5");
$notes = db_all($conn, 'SELECT id, title, message, type, link, is_read, created_at FROM notifications
                        WHERE student_id = ? ORDER BY created_at DESC, id DESC LIMIT 5', 'i', [$sid]);
$unread = unread_notification_count($conn, $sid);
$applied = applied_ids($conn);
$resume = resume_get($conn, $sid);
$completion = profile_completion($student, (bool)$resume);
$pct = $completion['percent'];

render_header('Student Dashboard');
page_banner('Student portal', 'Welcome, ' . $student['full_name'] . ' 👋', 'Track your applications and explore new opportunities.');
main_open();
?>
    <div class="dashboard">
        <div class="metric"><small>Total Applications</small><b><?= (int)$counts['total'] ?></b></div>
        <div class="metric m-pending"><small>Pending</small><b><?= (int)$counts['pending'] ?></b></div>
        <div class="metric m-approved"><small>Approved</small><b><?= (int)$counts['approved'] ?></b></div>
        <div class="metric m-rejected"><small>Rejected</small><b><?= (int)$counts['rejected'] ?></b></div>
    </div>

    <div class="profile-grid" style="margin-top:30px">
        <div class="card static">
            <h3>Profile Completion: <?= $pct ?>%</h3>
            <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
<?php if ($completion['missing']): ?>
            <p class="muted" style="margin:14px 0 6px">Complete these to reach 100%:</p>
            <ul class="todo">
<?php foreach ($completion['missing'] as $m): ?>
                <li><a href="<?= e($m['link']) ?>">➕ <?= e($m['label']) ?></a></li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="alert alert-success" style="margin-top:14px">🎉 Your profile is 100% complete. Great job!</p>
<?php endif; ?>
            <div class="actions" style="margin-top:14px">
                <a class="btn sm" href="student-profile.php">Edit Profile</a>
                <a class="btn sm light" href="change-password.php">Change Password</a>
            </div>
        </div>
        <div class="card static">
            <h3>My Resume</h3>
<?php if ($resume): ?>
            <ul class="info-list">
                <li><span>Status</span><b><?= resume_status_badge(true) ?></b></li>
                <li><span>File</span><b><?= e($resume['original_name']) ?></b></li>
                <li><span>Uploaded</span><b><?= e(fmt_datetime($resume['uploaded_at'])) ?></b></li>
            </ul>
            <div class="actions" style="margin-top:16px">
<?php if ($resume['file_ext'] === 'pdf'): ?>
                <a class="btn sm light" href="resume-download.php?view=1" target="_blank" rel="noopener">View</a>
<?php endif; ?>
                <a class="btn sm light" href="resume-download.php">Download</a>
                <a class="btn sm" href="upload-resume.php">Replace Resume</a>
            </div>
<?php else: ?>
            <p><?= resume_status_badge(false) ?></p>
            <p class="muted">You have not uploaded a resume yet. Applications with a resume are easier for recruiters to review.</p>
            <a class="btn sm" href="upload-resume.php">Upload Resume</a>
<?php endif; ?>
        </div>
    </div>

    <div class="profile-grid">
        <div class="card static">
            <div class="section-head" style="margin-bottom:10px"><h3 style="margin:0">🔔 Notifications <?= $unread > 0 ? '<span class="count-pill">' . (int)$unread . ' new</span>' : '' ?></h3>
                <a class="btn sm light" href="notifications.php">View all</a></div>
<?php foreach ($notes as $n): ?>
            <div class="note <?= $n['is_read'] ? '' : 'unread' ?>">
                <b><?= e(notification_icon($n['type'])) ?> <?= e($n['title']) ?></b>
                <small class="muted"><?= e(fmt_datetime($n['created_at'])) ?></small>
                <div class="muted"><?= e(short_text($n['message'], 90)) ?></div>
            </div>
<?php endforeach; ?>
<?php if (!$notes): ?><p class="muted">No notifications yet.</p><?php endif; ?>
        </div>
        <div class="card static">
            <h3>⏰ Deadline Alerts</h3>
<?php foreach ($closing as $c): ?>
            <div class="note <?= is_closing_soon($c['deadline']) ? 'unread' : '' ?>">
                <a href="details.php?id=<?= (int)$c['id'] ?>"><b><?= e($c['title']) ?></b></a> · <?= e($c['company']) ?><br>
                <?= deadline_note($c['deadline']) ?> <small class="muted">(<?= e(fmt_date($c['deadline'])) ?>)</small>
            </div>
<?php endforeach; ?>
<?php if (!$closing): ?><p class="muted">No internship is closing in the next 7 days.</p><?php endif; ?>
        </div>
    </div>

    <div class="card static" style="margin-bottom:30px">
        <h3>Find Internships</h3>
        <form class="filters" method="get" action="internships.php" style="margin-top:14px">
            <input type="text" name="q" placeholder="🔍 Search role, company or skill...">
            <select name="category"><option value="">All Categories</option>
                <?php foreach (CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select>
            <select name="location"><option value="">All Locations</option>
                <?php foreach (LOCATIONS as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select>
            <select name="stipend"><option value="">Any Stipend</option>
                <?php foreach (STIPEND_FILTERS as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
            <button class="btn" type="submit">Search</button>
        </form>
    </div>

    <div class="section-head"><h2>Recent Applications</h2><a class="btn light" href="my-applications.php">View All →</a></div>
    <div class="table-wrap">
        <table><thead><tr><th>Internship</th><th>Company</th><th>Applied On</th><th>Status</th></tr></thead><tbody>
<?php foreach ($recent as $r): ?>
            <tr><td><a href="details.php?id=<?= (int)$r['internship_id'] ?>"><b><?= e($r['title']) ?></b></a></td><td><?= e($r['company']) ?></td>
                <td><?= e(fmt_date($r['applied_at'])) ?></td><td><?= status_badge($r['status']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$recent): ?><tr><td colspan="4" class="empty">You haven't applied for any internship yet. <a href="internships.php"><b>Browse internships</b></a></td></tr><?php endif; ?>
        </tbody></table>
    </div>

    <div class="section-head" style="margin-top:40px"><h2>Available Internships</h2><a class="btn light" href="internships.php">Browse All →</a></div>
    <div class="grid">
<?php foreach ($latest as $job): echo internship_card($job, $applied); endforeach; ?>
    </div>
<?php main_close(); render_footer(); ?>
