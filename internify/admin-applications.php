<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/queries.php';
require_once 'includes/resume.php';

require_admin($conn);

$q = get_str('q');
$status = get_str('status');
$internshipId = get_str('internship');
$dateFrom = get_str('date_from');
$dateTo = get_str('date_to');

list($whereSql, $types, $params) = application_filter($_GET);

$perPage = 10;
$total = (int)db_value($conn, 'SELECT COUNT(*) ' . APPLICATION_FROM . " $whereSql", $types, $params);
list($page, $pages, $offset) = paginate($total, $perPage);
$rows = db_all($conn, 'SELECT a.id, a.status, a.applied_at, s.id AS student_id, s.full_name, s.email, s.mobile, s.college, s.course, s.semester,
                              i.title, i.company, r.id AS resume_id '
                       . APPLICATION_FROM . " $whereSql ORDER BY a.applied_at DESC, a.id DESC LIMIT ? OFFSET ?",
               $types . 'ii', array_merge($params, [$perPage, $offset]));
$internships = db_all($conn, 'SELECT id, title, company FROM internships ORDER BY title');
$returnQs = safe_query($_SERVER['QUERY_STRING'] ?? '', ['q', 'status', 'internship', 'date_from', 'date_to', 'page']);
$exportQs = http_build_query(array_merge(['type' => 'applications'], array_filter(
    ['q' => $q, 'status' => $status, 'internship' => $internshipId, 'date_from' => $dateFrom, 'date_to' => $dateTo],
    function ($v) { return $v !== ''; })));

// small helper to print one status/delete form button
function app_action_form(array $r, string $returnQs, string $action, string $label, string $cls, string $status = '', string $confirm = ''): void
{
    echo '<form class="inline-form" method="post" action="admin-application-action.php"'
       . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
       . csrf_field()
       . '<input type="hidden" name="id" value="' . (int)$r['id'] . '">'
       . '<input type="hidden" name="action" value="' . e($action) . '">'
       . '<input type="hidden" name="status" value="' . e($status) . '">'
       . '<input type="hidden" name="back" value="list">'
       . '<input type="hidden" name="return_qs" value="' . e($returnQs) . '">'
       . '<button class="btn sm ' . e($cls) . '" type="submit">' . e($label) . '</button></form>';
}

render_header('Manage Applications', 'admin');
page_banner('Admin', 'Manage Applications', 'Review applications submitted by registered students.');
main_open();
?>
    <div class="section-head"><h2><?= $total ?> application(s)</h2>
        <div class="actions">
            <a class="btn outline" href="admin-export.php?<?= e($exportQs) ?>">⬇ Export CSV</a>
            <button class="btn outline" type="button" data-print>🖨 Print</button>
        </div></div>

    <form class="filters" method="get" action="admin-applications.php">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="🔍 Search student, email, internship or company...">
        <select name="status"><option value="">All Statuses</option>
            <?php foreach (STATUSES as $c): ?><option <?= $c === $status ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="internship"><option value="">All Internships</option>
            <?php foreach ($internships as $in): ?><option value="<?= (int)$in['id'] ?>" <?= (string)$in['id'] === $internshipId ? 'selected' : '' ?>><?= e($in['title']) ?> (<?= e($in['company']) ?>)</option><?php endforeach; ?></select>
        <label class="inline-label">From <input type="date" name="date_from" value="<?= e($dateFrom) ?>"></label>
        <label class="inline-label">To <input type="date" name="date_to" value="<?= e($dateTo) ?>"></label>
        <button class="btn" type="submit">Filter</button>
        <a class="btn outline" href="admin-applications.php">Reset</a>
    </form>

    <div class="table-wrap wide">
        <table>
            <thead><tr><th>App ID</th><th>Student Name</th><th>Email</th><th>Mobile</th><th>College</th><th>Course</th><th>Sem</th>
                <th>Internship</th><th>Company</th><th>Applied Date</th><th>Resume</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
<?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <td><b><a href="admin-view-student.php?id=<?= (int)$r['student_id'] ?>"><?= e($r['full_name']) ?></a></b></td>
                    <td><?= e($r['email']) ?></td>
                    <td><?= e($r['mobile']) ?></td>
                    <td><?= e($r['college']) ?></td>
                    <td><?= e($r['course']) ?></td>
                    <td><?= (int)$r['semester'] ?></td>
                    <td><?= e($r['title']) ?></td>
                    <td><?= e($r['company']) ?></td>
                    <td><?= e(fmt_datetime($r['applied_at'])) ?></td>
                    <td><?php if ($r['resume_id'] !== null): ?><a class="btn sm light" href="resume-download.php?student=<?= (int)$r['student_id'] ?>">Download</a><?php else: ?><?= resume_status_badge(false) ?><?php endif; ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td><div class="actions">
                        <a class="btn sm light" href="admin-view-application.php?id=<?= (int)$r['id'] ?>">View</a>
<?php if ($r['status'] !== 'Approved') { app_action_form($r, $returnQs, 'status', 'Approve', 'success', 'Approved'); } ?>
<?php if ($r['status'] !== 'Rejected') { app_action_form($r, $returnQs, 'status', 'Reject', 'danger', 'Rejected'); } ?>
<?php if ($r['status'] !== 'Pending')  { app_action_form($r, $returnQs, 'status', 'Pending', 'warn', 'Pending'); } ?>
<?php app_action_form($r, $returnQs, 'delete', 'Delete', 'danger', '', 'Delete application #' . (int)$r['id'] . ' of ' . $r['full_name'] . '? This cannot be undone.'); ?>
                    </div></td>
                </tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="13" class="empty">No applications found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= render_pagination($page, $pages) ?>
<?php main_close(); render_footer(); ?>
