<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/queries.php';
require_once 'includes/resume.php';

require_admin($conn);

$q = get_str('q');
$resumeF = get_str('resume');
$college = get_str('college');
$course = get_str('course');

list($whereSql, $types, $params) = student_filter($_GET);

$sum = db_one($conn, 'SELECT (SELECT COUNT(*) FROM students) AS students, (SELECT COUNT(*) FROM student_resumes) AS uploaded');
$missing = max(0, (int)$sum['students'] - (int)$sum['uploaded']);

$perPage = 12;
$total = (int)db_value($conn, 'SELECT COUNT(*) ' . STUDENT_FROM . " $whereSql", $types, $params);
list($page, $pages, $offset) = paginate($total, $perPage);
$rows = db_all($conn, 'SELECT s.id, s.full_name, s.email, s.college, s.course, s.semester,
                              r.id AS resume_id, r.original_name, r.file_ext, r.file_size, r.uploaded_at '
                       . STUDENT_FROM . " $whereSql ORDER BY (r.id IS NULL) ASC, r.uploaded_at DESC, s.id DESC LIMIT ? OFFSET ?",
               $types . 'ii', array_merge($params, [$perPage, $offset]));
$colleges = array_column(db_all($conn, 'SELECT DISTINCT college FROM students ORDER BY college'), 'college');
$courses = array_column(db_all($conn, 'SELECT DISTINCT course FROM students ORDER BY course'), 'course');
$exportQs = http_build_query(array_merge(['type' => 'resumes'], array_filter(
    ['q' => $q, 'resume' => $resumeF, 'college' => $college, 'course' => $course], function ($v) { return $v !== ''; })));

render_header('Resume Management', 'admin');
page_banner('Admin', 'Resume Management', 'See which students uploaded a resume and download it securely.');
main_open();
?>
    <div class="dashboard six" style="grid-template-columns:repeat(3,1fr)">
        <div class="metric"><small>👥 Total Students</small><b><?= (int)$sum['students'] ?></b></div>
        <div class="metric m-approved"><small>📄 Resumes Uploaded</small><b><?= (int)$sum['uploaded'] ?></b></div>
        <div class="metric m-rejected"><small>📭 Resumes Missing</small><b><?= $missing ?></b></div>
    </div>
    <div class="section-head" style="margin-top:30px"><h2><?= $total ?> record(s)</h2>
        <div class="actions">
            <a class="btn outline" href="admin-export.php?<?= e($exportQs) ?>">⬇ Export CSV</a>
            <button class="btn outline" type="button" data-print>🖨 Print</button>
        </div></div>
    <form class="filters" method="get" action="admin-resumes.php">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="🔍 Search by name, email or mobile...">
        <select name="resume"><option value="">Resume: Any</option>
            <option <?= $resumeF === 'Uploaded' ? 'selected' : '' ?>>Uploaded</option>
            <option <?= $resumeF === 'Missing' ? 'selected' : '' ?>>Missing</option></select>
        <select name="college"><option value="">All Colleges</option>
            <?php foreach ($colleges as $c): ?><option <?= $c === $college ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="course"><option value="">All Courses</option>
            <?php foreach ($courses as $c): ?><option <?= $c === $course ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <button class="btn" type="submit">Filter</button>
        <a class="btn outline" href="admin-resumes.php">Reset</a>
    </form>
    <div class="table-wrap mid">
        <table>
            <thead><tr><th>Student ID</th><th>Student</th><th>Email</th><th>College</th><th>Course</th><th>Resume</th><th>File</th><th>Type</th><th>Size</th><th>Uploaded</th><th>Actions</th></tr></thead>
            <tbody>
<?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(student_code((int)$r['id'])) ?></td>
                    <td><b><a href="admin-view-student.php?id=<?= (int)$r['id'] ?>"><?= e($r['full_name']) ?></a></b></td>
                    <td><?= e($r['email']) ?></td>
                    <td><?= e($r['college']) ?></td>
                    <td><?= e($r['course']) ?> · Sem <?= (int)$r['semester'] ?></td>
                    <td><?= resume_status_badge($r['resume_id'] !== null) ?></td>
                    <td><?= $r['resume_id'] !== null ? e($r['original_name']) : '-' ?></td>
                    <td><?= $r['resume_id'] !== null ? e(strtoupper($r['file_ext'])) : '-' ?></td>
                    <td><?= $r['resume_id'] !== null ? e(human_size((int)$r['file_size'])) : '-' ?></td>
                    <td><?= $r['resume_id'] !== null ? e(fmt_datetime($r['uploaded_at'])) : '-' ?></td>
                    <td><div class="actions">
<?php if ($r['resume_id'] !== null): ?>
<?php if ($r['file_ext'] === 'pdf'): ?>
                        <a class="btn sm light" href="resume-download.php?student=<?= (int)$r['id'] ?>&amp;view=1" target="_blank" rel="noopener">View</a>
<?php endif; ?>
                        <a class="btn sm" href="resume-download.php?student=<?= (int)$r['id'] ?>">Download</a>
<?php else: ?>
                        <span class="muted">—</span>
<?php endif; ?>
                    </div></td>
                </tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="11" class="empty">No records found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= render_pagination($page, $pages) ?>
<?php main_close(); render_footer(); ?>
