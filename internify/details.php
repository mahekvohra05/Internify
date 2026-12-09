<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';

$id = (int)get_str('id');
$job = $id > 0 ? db_one($conn, 'SELECT * FROM internships WHERE id = ?', 'i', [$id]) : null;
if (!$job) {
    flash_set('danger', 'Internship not found.');
    redirect('internships.php');
}

$myApplication = null;
if (student_logged_in()) {
    $myApplication = db_one($conn, 'SELECT status, applied_at FROM applications WHERE student_id = ? AND internship_id = ?',
                            'ii', [(int)$_SESSION['student_id'], $id]);
}
$closed = is_expired($job['deadline']) || $job['status'] !== 'Active';

render_header($job['title']);
?>
<section class="page-title"><div class="container"><a href="internships.php">← Back to internships</a><h1 style="margin-top:15px">Internship Details</h1></div></section>
<?php main_open(); ?>
<div class="detail-layout">
    <div>
        <div class="card static">
            <div class="company"><div class="logo"><?= category_icon($job['category']) ?></div>
                <div><h3><?= e($job['title']) ?></h3><small><?= e($job['company']) ?> · 📍 <?= e($job['location']) ?></small></div></div>
            <div class="tags"><span class="tag"><?= e($job['category']) ?></span><span class="tag"><?= e($job['type']) ?></span><span class="tag"><?= e($job['duration']) ?></span></div>
            <h3>About the internship</h3>
            <p><?= nl2br(e($job['description'])) ?></p>
            <h3>Required skills</h3>
            <p><?= e($job['required_skills']) ?></p>
        </div>
    </div>
    <div>
        <div class="card static">
            <ul class="info-list">
                <li><span>Stipend</span><b><?= e($job['stipend']) ?></b></li>
                <li><span>Duration</span><b><?= e($job['duration']) ?></b></li>
                <li><span>Type</span><b><?= e($job['type']) ?></b></li>
                <li><span>Location</span><b><?= e($job['location']) ?></b></li>
                <li><span>Apply before</span><b><?= e(fmt_date($job['deadline'])) ?></b></li>
                <li><span>Deadline alert</span><b><?= $closed ? '<span class="badge badge-rejected">Closed</span>' : (is_closing_soon($job['deadline']) ? deadline_note($job['deadline']) : '<span class="badge badge-approved">Open</span>') ?></b></li>
            </ul>
            <div style="margin-top:20px">
<?php if ($myApplication): ?>
                <p class="alert alert-info">You already applied on <?= e(fmt_date($myApplication['applied_at'])) ?>.<br>Status: <?= status_badge($myApplication['status']) ?></p>
                <a class="btn outline" style="width:100%;text-align:center" href="my-applications.php">View My Applications</a>
<?php elseif ($closed): ?>
                <p class="alert alert-danger">This internship is closed and no longer accepts applications.</p>
<?php elseif (student_logged_in()): ?>
                <form method="post" action="apply_internship.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="internship_id" value="<?= (int)$job['id'] ?>">
                    <button class="btn" style="width:100%" type="submit">Apply Now →</button>
                </form>
<?php else: ?>
                <a class="btn" style="width:100%;text-align:center" href="login.php">Login to Apply →</a>
                <p class="muted center" style="font-size:13px">New? <a href="register.php"><b>Create a free account</b></a></p>
<?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php main_close(); render_footer(); ?>
