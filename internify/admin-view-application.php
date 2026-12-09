<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/resume.php';

require_admin($conn);

$id = (int)get_str('id');
$a = $id > 0 ? db_one($conn, 'SELECT a.id, a.status, a.applied_at, a.updated_at,
                                     s.id AS student_id, s.full_name, s.email, s.mobile, s.gender, s.dob, s.college, s.course,
                                     s.semester, s.department, s.skills, s.pref_category, s.pref_location,
                                     i.id AS internship_id, i.title, i.company, i.category, i.location, i.type, i.stipend,
                                     i.duration, i.required_skills, i.deadline, i.description
                              FROM applications a
                              JOIN students s ON s.id = a.student_id
                              JOIN internships i ON i.id = a.internship_id
                              WHERE a.id = ?', 'i', [$id]) : null;
if (!$a) {
    flash_set('danger', 'Application not found.');
    redirect('admin-applications.php');
}
$resume = resume_get($conn, (int)$a['student_id']);

function view_action_form(array $a, string $action, string $label, string $cls, string $status = '', string $confirm = ''): void
{
    echo '<form class="inline-form" method="post" action="admin-application-action.php"'
       . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
       . csrf_field()
       . '<input type="hidden" name="id" value="' . (int)$a['id'] . '">'
       . '<input type="hidden" name="action" value="' . e($action) . '">'
       . '<input type="hidden" name="status" value="' . e($status) . '">'
       . '<input type="hidden" name="back" value="view">'
       . '<button class="btn ' . e($cls) . '" type="submit">' . e($label) . '</button></form>';
}

render_header('Application Details', 'admin');
page_banner('Admin', 'Application #' . (int)$a['id'], $a['full_name'] . ' → ' . $a['title']);
main_open();
?>
    <div class="actions" style="margin-bottom:22px">
        <a class="btn outline" href="admin-applications.php">← Back to applications</a>
        <?php if ($a['status'] !== 'Approved') { view_action_form($a, 'status', 'Approve', 'success', 'Approved'); } ?>
        <?php if ($a['status'] !== 'Rejected') { view_action_form($a, 'status', 'Reject', 'danger', 'Rejected'); } ?>
        <?php if ($a['status'] !== 'Pending')  { view_action_form($a, 'status', 'Set to Pending', 'warn', 'Pending'); } ?>
        <?php view_action_form($a, 'delete', 'Delete', 'danger', '', 'Delete this application? This cannot be undone.'); ?>
    </div>
    <div class="profile-grid">
        <div class="card static"><h3>Application</h3><ul class="info-list">
            <li><span>Application ID</span><b><?= (int)$a['id'] ?></b></li>
            <li><span>Status</span><b><?= status_badge($a['status']) ?></b></li>
            <li><span>Applied On</span><b><?= e(fmt_datetime($a['applied_at'])) ?></b></li>
            <li><span>Last Updated</span><b><?= e(fmt_datetime($a['updated_at'])) ?></b></li>
        </ul>
        <h3 style="margin-top:22px">Internship</h3><ul class="info-list">
            <li><span>Title</span><b><?= e($a['title']) ?></b></li>
            <li><span>Company</span><b><?= e($a['company']) ?></b></li>
            <li><span>Category</span><b><?= e($a['category']) ?></b></li>
            <li><span>Location / Type</span><b><?= e($a['location']) ?> · <?= e($a['type']) ?></b></li>
            <li><span>Stipend</span><b><?= e($a['stipend']) ?></b></li>
            <li><span>Duration</span><b><?= e($a['duration']) ?></b></li>
            <li><span>Required Skills</span><b><?= e($a['required_skills']) ?></b></li>
            <li><span>Deadline</span><b><?= e(fmt_date($a['deadline'])) ?></b></li>
        </ul></div>
        <div class="card static"><h3>Student</h3><ul class="info-list">
            <li><span>Name</span><b><a href="admin-view-student.php?id=<?= (int)$a['student_id'] ?>"><?= e($a['full_name']) ?></a></b></li>
            <li><span>Email</span><b><?= e($a['email']) ?></b></li>
            <li><span>Mobile</span><b><?= e($a['mobile']) ?></b></li>
            <li><span>Gender</span><b><?= e($a['gender']) ?></b></li>
            <li><span>Date of Birth</span><b><?= e(fmt_date($a['dob'])) ?></b></li>
            <li><span>College</span><b><?= e($a['college']) ?></b></li>
            <li><span>Course / Semester</span><b><?= e($a['course']) ?> · Sem <?= (int)$a['semester'] ?></b></li>
            <li><span>Department</span><b><?= e($a['department']) ?></b></li>
            <li><span>Skills</span><b><?= e($a['skills']) ?></b></li>
            <li><span>Preferred</span><b><?= e($a['pref_category']) ?> · <?= e($a['pref_location']) ?></b></li>
            <li><span>Resume</span><b>
<?php if ($resume): ?>
                <?= e($resume['original_name']) ?> (<?= e(strtoupper($resume['file_ext'])) ?>, <?= e(human_size((int)$resume['file_size'])) ?>)<br>
<?php if ($resume['file_ext'] === 'pdf'): ?>
                <a class="btn sm light" href="resume-download.php?student=<?= (int)$a['student_id'] ?>&amp;view=1" target="_blank" rel="noopener">View</a>
<?php endif; ?>
                <a class="btn sm" href="resume-download.php?student=<?= (int)$a['student_id'] ?>">Download</a>
<?php else: ?>
                <?= resume_status_badge(false) ?>
<?php endif; ?>
            </b></li>
        </ul></div>
    </div>
<?php main_close(); render_footer(); ?>
