<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';

$student = require_student($conn);
$apps = db_all($conn, 'SELECT a.id, a.status, a.applied_at, a.updated_at, i.id AS internship_id, i.title, i.company, i.location, i.stipend
                       FROM applications a JOIN internships i ON i.id = a.internship_id
                       WHERE a.student_id = ? ORDER BY a.applied_at DESC, a.id DESC', 'i', [(int)$student['id']]);

render_header('My Applications');
page_banner('Student portal', 'My Applications', 'See the status of every internship you applied for.');
main_open();
?>
    <div class="section-head"><h2><?= count($apps) ?> application(s)</h2><a class="btn" href="internships.php">Browse Internships →</a></div>
    <div class="table-wrap mid">
        <table><thead><tr><th>#</th><th>Internship</th><th>Company</th><th>Location</th><th>Stipend</th><th>Applied On</th><th>Status</th><th>Last Update</th></tr></thead><tbody>
<?php foreach ($apps as $n => $a): ?>
            <tr><td><?= $n + 1 ?></td>
                <td><a href="details.php?id=<?= (int)$a['internship_id'] ?>"><b><?= e($a['title']) ?></b></a></td>
                <td><?= e($a['company']) ?></td><td><?= e($a['location']) ?></td><td><?= e($a['stipend']) ?></td>
                <td><?= e(fmt_date($a['applied_at'])) ?></td><td><?= status_badge($a['status']) ?></td>
                <td><?= e(fmt_datetime($a['updated_at'])) ?></td></tr>
<?php endforeach; ?>
<?php if (!$apps): ?><tr><td colspan="8" class="empty">No applications yet. <a href="internships.php"><b>Find an internship</b></a></td></tr><?php endif; ?>
        </tbody></table>
    </div>
<?php main_close(); render_footer(); ?>
