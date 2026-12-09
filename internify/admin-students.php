<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/queries.php';
require_once 'includes/resume.php';

require_admin($conn);

$q = get_str('q');
$semester = get_str('semester');
$course = get_str('course');
$department = get_str('department');
$college = get_str('college');
$resumeF = get_str('resume');

list($whereSql, $types, $params) = student_filter($_GET);

$perPage = 10;
$total = (int)db_value($conn, 'SELECT COUNT(*) ' . STUDENT_FROM . " $whereSql", $types, $params);
list($page, $pages, $offset) = paginate($total, $perPage);

// The password column is deliberately NOT selected anywhere in the admin panel.
$students = db_all($conn, 'SELECT s.id, s.full_name, s.email, s.mobile, s.gender, s.dob, s.college, s.course, s.semester,
                                  s.department, s.skills, s.pref_category, s.pref_location, s.created_at, s.last_login,
                                  r.id AS resume_id,
                                  (SELECT COUNT(*) FROM applications a WHERE a.student_id = s.id) AS app_count '
                           . STUDENT_FROM . " $whereSql ORDER BY s.id DESC LIMIT ? OFFSET ?",
                   $types . 'ii', array_merge($params, [$perPage, $offset]));

$courses = array_column(db_all($conn, 'SELECT DISTINCT course FROM students ORDER BY course'), 'course');
$departments = array_column(db_all($conn, 'SELECT DISTINCT department FROM students ORDER BY department'), 'department');
$colleges = array_column(db_all($conn, 'SELECT DISTINCT college FROM students ORDER BY college'), 'college');
$exportQs = http_build_query(array_merge(['type' => 'students'], array_filter(
    ['q' => $q, 'semester' => $semester, 'course' => $course, 'department' => $department, 'college' => $college, 'resume' => $resumeF],
    function ($v) { return $v !== ''; })));

render_header('Manage Students', 'admin');
page_banner('Admin', 'Manage Students', 'All registered students stored in the MySQL database.');
main_open();
?>
    <div class="section-head"><h2><?= $total ?> student(s)</h2>
        <div class="actions">
            <a class="btn outline" href="admin-export.php?<?= e($exportQs) ?>">⬇ Export CSV</a>
            <button class="btn outline" type="button" data-print>🖨 Print</button>
            <a class="btn" href="admin-add-student.php">+ Add New Student</a>
        </div></div>

    <form class="filters" method="get" action="admin-students.php">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="🔍 Search by name, email or mobile...">
        <select name="college"><option value="">All Colleges</option>
            <?php foreach ($colleges as $c): ?><option <?= $c === $college ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="course"><option value="">All Courses</option>
            <?php foreach ($courses as $c): ?><option <?= $c === $course ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="semester"><option value="">All Semesters</option>
            <?php for ($i = 1; $i <= 8; $i++): ?><option value="<?= $i ?>" <?= (string)$i === $semester ? 'selected' : '' ?>>Semester <?= $i ?></option><?php endfor; ?></select>
        <select name="department"><option value="">All Departments</option>
            <?php foreach ($departments as $c): ?><option <?= $c === $department ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="resume"><option value="">Resume: Any</option>
            <option <?= $resumeF === 'Uploaded' ? 'selected' : '' ?>>Uploaded</option>
            <option <?= $resumeF === 'Missing' ? 'selected' : '' ?>>Missing</option></select>
        <button class="btn" type="submit">Filter</button>
        <a class="btn outline" href="admin-students.php">Reset</a>
    </form>

    <div class="table-wrap wide">
        <table>
            <thead><tr><th>ID</th><th>Full Name</th><th>Email</th><th>Mobile</th><th>Gender</th><th>Date of Birth</th><th>College</th>
                <th>Course</th><th>Sem</th><th>Department</th><th>Skills</th><th>Pref. Category</th><th>Pref. Location</th>
                <th>Registered</th><th>Last Login</th><th>Resume</th><th>Actions</th></tr></thead>
            <tbody>
<?php foreach ($students as $s): ?>
                <tr>
                    <td><?= e(student_code((int)$s['id'])) ?></td>
                    <td><b><?= e($s['full_name']) ?></b></td>
                    <td><?= e($s['email']) ?></td>
                    <td><?= e($s['mobile']) ?></td>
                    <td><?= e($s['gender']) ?></td>
                    <td><?= e(fmt_date($s['dob'])) ?></td>
                    <td><?= e($s['college']) ?></td>
                    <td><?= e($s['course']) ?></td>
                    <td><?= (int)$s['semester'] ?></td>
                    <td><?= e($s['department']) ?></td>
                    <td><?= e($s['skills']) ?></td>
                    <td><?= e($s['pref_category']) ?></td>
                    <td><?= e($s['pref_location']) ?></td>
                    <td><?= e(fmt_date($s['created_at'])) ?></td>
                    <td><?= $s['last_login'] ? e(fmt_datetime($s['last_login'])) : '<span class="muted">Never</span>' ?></td>
                    <td><?= resume_status_badge($s['resume_id'] !== null) ?></td>
                    <td><div class="actions">
                        <a class="btn sm light" href="admin-view-student.php?id=<?= (int)$s['id'] ?>">View</a>
                        <a class="btn sm" href="admin-edit-student.php?id=<?= (int)$s['id'] ?>">Edit</a>
                        <form class="inline-form" method="post" action="admin-delete-student.php"
                              data-confirm="Delete student &quot;<?= e($s['full_name']) ?>&quot;? This also deletes their <?= (int)$s['app_count'] ?> application(s) and resume, and cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button class="btn sm danger" type="submit">Delete</button>
                        </form>
                    </div></td>
                </tr>
<?php endforeach; ?>
<?php if (!$students): ?><tr><td colspan="17" class="empty">No students found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= render_pagination($page, $pages) ?>
<?php main_close(); render_footer(); ?>
