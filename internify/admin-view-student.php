<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/resume.php';

require_admin($conn);

$id = (int)get_str('id');
// No password column is selected here - hashes are never shown.
$s = $id > 0 ? db_one($conn, 'SELECT id, full_name, email, mobile, gender, dob, college, course, semester, department,
                                     skills, pref_category, pref_location, created_at, updated_at, last_login
                              FROM students WHERE id = ?', 'i', [$id]) : null;
if (!$s) {
    flash_set('danger', 'Student not found.');
    redirect('admin-students.php');
}
$apps = db_all($conn, 'SELECT a.id, a.status, a.applied_at, i.title, i.company
                       FROM applications a JOIN internships i ON i.id = a.internship_id
                       WHERE a.student_id = ? ORDER BY a.applied_at DESC', 'i', [$id]);
$resume = resume_get($conn, $id);
$loginStats = db_one($conn, "SELECT COALESCE(SUM(status='success'),0) AS ok, COALESCE(SUM(status='failed'),0) AS bad
                             FROM login_logs WHERE student_id = ?", 'i', [$id]);
$logins = db_all($conn, 'SELECT status, ip_address, created_at FROM login_logs WHERE student_id = ? ORDER BY id DESC LIMIT 5', 'i', [$id]);
$completion = profile_completion($s, (bool)$resume);

render_header('Student Details', 'admin');
page_banner('Admin', 'Student Details', $s['full_name']);
main_open();
?>
    <div class="actions" style="margin-bottom:22px">
        <a class="btn outline" href="admin-students.php">← Back to students</a>
        <a class="btn" href="admin-edit-student.php?id=<?= (int)$s['id'] ?>">Edit Student</a>
        <button class="btn outline" type="button" data-print>🖨 Print</button>
    </div>
    <div class="profile-grid">
        <div class="card static"><h3>Personal Details</h3><ul class="info-list">
            <li><span>Student ID</span><b><?= e(student_code((int)$s['id'])) ?> (#<?= (int)$s['id'] ?>)</b></li>
            <li><span>Full Name</span><b><?= e($s['full_name']) ?></b></li>
            <li><span>Email</span><b><?= e($s['email']) ?></b></li>
            <li><span>Mobile</span><b><?= e($s['mobile']) ?></b></li>
            <li><span>Gender</span><b><?= e($s['gender']) ?></b></li>
            <li><span>Date of Birth</span><b><?= e(fmt_date($s['dob'])) ?></b></li>
            <li><span>Registered</span><b><?= e(fmt_datetime($s['created_at'])) ?></b></li>
            <li><span>Last Login</span><b><?= $s['last_login'] ? e(fmt_datetime($s['last_login'])) : 'Never' ?></b></li>
            <li><span>Profile Completion</span><b><?= (int)$completion['percent'] ?>%</b></li>
        </ul></div>
        <div class="card static"><h3>Academic &amp; Preferences</h3><ul class="info-list">
            <li><span>College</span><b><?= e($s['college']) ?></b></li>
            <li><span>Course</span><b><?= e($s['course']) ?></b></li>
            <li><span>Semester</span><b><?= (int)$s['semester'] ?></b></li>
            <li><span>Department</span><b><?= e($s['department']) ?></b></li>
            <li><span>Skills</span><b><?= e($s['skills']) ?></b></li>
            <li><span>Preferred Category</span><b><?= e($s['pref_category']) ?></b></li>
            <li><span>Preferred Location</span><b><?= e($s['pref_location']) ?></b></li>
        </ul></div>
        <div class="card static"><h3>Resume</h3>
<?php if ($resume): ?>
            <ul class="info-list">
                <li><span>Status</span><b><?= resume_status_badge(true) ?></b></li>
                <li><span>File</span><b><?= e($resume['original_name']) ?></b></li>
                <li><span>Type / Size</span><b><?= e(strtoupper($resume['file_ext'])) ?> · <?= e(human_size((int)$resume['file_size'])) ?></b></li>
                <li><span>Uploaded</span><b><?= e(fmt_datetime($resume['uploaded_at'])) ?></b></li>
            </ul>
            <div class="actions" style="margin-top:16px">
<?php if ($resume['file_ext'] === 'pdf'): ?>
                <a class="btn sm light" href="resume-download.php?student=<?= (int)$s['id'] ?>&amp;view=1" target="_blank" rel="noopener">View</a>
<?php endif; ?>
                <a class="btn sm" href="resume-download.php?student=<?= (int)$s['id'] ?>">Download</a>
            </div>
<?php else: ?>
            <p><?= resume_status_badge(false) ?></p><p class="muted">This student has not uploaded a resume.</p>
<?php endif; ?>
        </div>
        <div class="card static"><h3>Login Activity</h3><ul class="info-list">
            <li><span>Successful logins</span><b><?= (int)$loginStats['ok'] ?></b></li>
            <li><span>Failed attempts</span><b><?= (int)$loginStats['bad'] ?></b></li>
<?php foreach ($logins as $l): ?>
            <li><span><?= e(fmt_datetime($l['created_at'])) ?></span><b><?= $l['status'] === 'success' ? '<span class="badge badge-approved">Success</span>' : '<span class="badge badge-rejected">Failed</span>' ?> <?= e($l['ip_address']) ?></b></li>
<?php endforeach; ?>
        </ul></div>
    </div>
    <div class="section-head"><h2>Applications (<?= count($apps) ?>)</h2></div>
    <div class="table-wrap mid">
        <table><thead><tr><th>App ID</th><th>Internship</th><th>Company</th><th>Applied On</th><th>Status</th></tr></thead><tbody>
<?php foreach ($apps as $a): ?>
            <tr><td><a href="admin-view-application.php?id=<?= (int)$a['id'] ?>"><?= (int)$a['id'] ?></a></td><td><?= e($a['title']) ?></td><td><?= e($a['company']) ?></td>
                <td><?= e(fmt_datetime($a['applied_at'])) ?></td><td><?= status_badge($a['status']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$apps): ?><tr><td colspan="5" class="empty">This student has not applied for any internship.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
<?php main_close(); render_footer(); ?>
