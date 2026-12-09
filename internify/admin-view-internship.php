<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/resume.php';

require_admin($conn);

$id = (int)get_str('id');
$job = $id > 0 ? db_one($conn, 'SELECT * FROM internships WHERE id = ?', 'i', [$id]) : null;
if (!$job) {
    flash_set('danger', 'Internship not found.');
    redirect('admin-internships.php');
}
$apps = db_all($conn, 'SELECT a.id, a.status, a.applied_at, s.id AS student_id, s.full_name, s.email, s.college, r.id AS resume_id
                       FROM applications a
                       JOIN students s ON s.id = a.student_id
                       LEFT JOIN student_resumes r ON r.student_id = s.id
                       WHERE a.internship_id = ? ORDER BY a.applied_at DESC', 'i', [$id]);

render_header('Internship Details', 'admin');
page_banner('Admin', 'Internship Details', $job['title'] . ' · ' . $job['company']);
main_open();
?>
    <div class="actions" style="margin-bottom:22px">
        <a class="btn outline" href="admin-internships.php">← Back to internships</a>
        <a class="btn" href="admin-edit-internship.php?id=<?= (int)$job['id'] ?>">Edit</a>
        <form class="inline-form" method="post" action="admin-toggle-internship.php">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$job['id'] ?>">
            <button class="btn <?= $job['status'] === 'Active' ? 'warn' : 'success' ?>" type="submit"><?= $job['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button>
        </form>
    </div>
    <div class="profile-grid">
        <div class="card static"><h3>Internship</h3><ul class="info-list">
            <li><span>ID</span><b><?= (int)$job['id'] ?></b></li>
            <li><span>Title</span><b><?= e($job['title']) ?></b></li>
            <li><span>Company</span><b><?= e($job['company']) ?></b></li>
            <li><span>Category</span><b><?= e($job['category']) ?></b></li>
            <li><span>Location</span><b><?= e($job['location']) ?></b></li>
            <li><span>Type</span><b><?= e($job['type']) ?></b></li>
            <li><span>Stipend</span><b><?= e($job['stipend']) ?></b></li>
            <li><span>Duration</span><b><?= e($job['duration']) ?></b></li>
            <li><span>Deadline</span><b><?= e(fmt_date($job['deadline'])) ?> <?= deadline_note($job['deadline']) ?></b></li>
            <li><span>Status</span><b><?= active_badge($job['status']) ?></b></li>
            <li><span>Created</span><b><?= e(fmt_datetime($job['created_at'])) ?></b></li>
        </ul></div>
        <div class="card static"><h3>Description</h3><p class="muted"><?= nl2br(e($job['description'])) ?></p>
            <h3>Required skills</h3><p class="muted"><?= e($job['required_skills']) ?></p></div>
    </div>
    <div class="section-head"><h2>Applicants (<?= count($apps) ?>)</h2></div>
    <div class="table-wrap mid">
        <table><thead><tr><th>App ID</th><th>Student</th><th>Email</th><th>College</th><th>Applied</th><th>Resume</th><th>Status</th></tr></thead><tbody>
<?php foreach ($apps as $a): ?>
            <tr><td><a href="admin-view-application.php?id=<?= (int)$a['id'] ?>"><?= (int)$a['id'] ?></a></td>
                <td><a href="admin-view-student.php?id=<?= (int)$a['student_id'] ?>"><?= e($a['full_name']) ?></a></td>
                <td><?= e($a['email']) ?></td><td><?= e($a['college']) ?></td><td><?= e(fmt_datetime($a['applied_at'])) ?></td>
                <td><?= resume_status_badge($a['resume_id'] !== null) ?></td><td><?= status_badge($a['status']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$apps): ?><tr><td colspan="7" class="empty">No one has applied yet.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
<?php main_close(); render_footer(); ?>
