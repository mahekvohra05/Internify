<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/queries.php';

require_admin($conn);

$q = get_str('q');
$category = get_str('category');
$location = get_str('location');
$type = get_str('type');
$stipend = get_str('stipend');
$status = get_str('status');

list($whereSql, $types, $params) = internship_filter($_GET, false);

$perPage = 10;
$total = (int)db_value($conn, "SELECT COUNT(*) FROM internships i $whereSql", $types, $params);
list($page, $pages, $offset) = paginate($total, $perPage);
$rows = db_all($conn, "SELECT i.*, (SELECT COUNT(*) FROM applications a WHERE a.internship_id = i.id) AS app_count
                       FROM internships i $whereSql ORDER BY i.id DESC LIMIT ? OFFSET ?",
               $types . 'ii', array_merge($params, [$perPage, $offset]));
// NOTE: the "type" query key is used by admin-export.php to choose the export, so the internship
// type filter is passed as "job_type" below.
$exportParams = array_filter(['q' => $q, 'category' => $category, 'location' => $location, 'job_type' => $type, 'stipend' => $stipend, 'status' => $status],
                             function ($v) { return $v !== ''; });
$exportQs = http_build_query(array_merge(['type' => 'internships'], $exportParams));

render_header('Manage Internships', 'admin');
page_banner('Admin', 'Manage Internships', 'Changes are saved in MySQL and appear on the student website immediately.');
main_open();
?>
    <div class="section-head"><h2><?= $total ?> internship(s)</h2>
        <div class="actions">
            <a class="btn outline" href="admin-export.php?<?= e($exportQs) ?>">⬇ Export CSV</a>
            <button class="btn outline" type="button" data-print>🖨 Print</button>
            <a class="btn" href="admin-add-internship.php">+ Add New Internship</a>
        </div></div>

    <form class="filters" method="get" action="admin-internships.php">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="🔍 Search title, company or skill...">
        <select name="category"><option value="">All Categories</option>
            <?php foreach (CATEGORIES as $c): ?><option <?= $c === $category ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="location"><option value="">All Locations</option>
            <?php foreach (LOCATIONS as $c): ?><option <?= $c === $location ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="type"><option value="">All Types</option>
            <?php foreach (JOB_TYPES as $c): ?><option <?= $c === $type ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="stipend"><option value="">Any Stipend</option>
            <?php foreach (STIPEND_FILTERS as $k => $label): ?><option value="<?= e($k) ?>" <?= (string)$k === $stipend ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
        <select name="status"><option value="">Any Status</option>
            <?php foreach (INTERNSHIP_STATUSES as $c): ?><option <?= $c === $status ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <button class="btn" type="submit">Filter</button>
        <a class="btn outline" href="admin-internships.php">Reset</a>
    </form>

    <div class="table-wrap wide">
        <table>
            <thead><tr><th>ID</th><th>Title</th><th>Company</th><th>Category</th><th>Location</th><th>Type</th><th>Stipend</th>
                <th>Duration</th><th>Required Skills</th><th>Deadline</th><th>Status</th><th>Created</th><th>Applicants</th><th>Actions</th></tr></thead>
            <tbody>
<?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <td><b><?= e($r['title']) ?></b></td>
                    <td><?= e($r['company']) ?></td>
                    <td><?= e($r['category']) ?></td>
                    <td><?= e($r['location']) ?></td>
                    <td><?= e($r['type']) ?></td>
                    <td><?= e($r['stipend']) ?></td>
                    <td><?= e($r['duration']) ?></td>
                    <td><?= e($r['required_skills']) ?></td>
                    <td><?= e(fmt_date($r['deadline'])) ?><br><?= is_expired($r['deadline']) ? '<span class="badge badge-rejected">Expired</span>' : (is_closing_soon($r['deadline']) ? deadline_note($r['deadline']) : '') ?></td>
                    <td><?= active_badge($r['status']) ?></td>
                    <td><?= e(fmt_date($r['created_at'])) ?></td>
                    <td><?= (int)$r['app_count'] ?></td>
                    <td><div class="actions">
                        <a class="btn sm light" href="admin-view-internship.php?id=<?= (int)$r['id'] ?>">View</a>
                        <a class="btn sm" href="admin-edit-internship.php?id=<?= (int)$r['id'] ?>">Edit</a>
                        <form class="inline-form" method="post" action="admin-toggle-internship.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn sm <?= $r['status'] === 'Active' ? 'warn' : 'success' ?>" type="submit"><?= $r['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                        <form class="inline-form" method="post" action="admin-delete-internship.php"
                              data-confirm="Delete internship &quot;<?= e($r['title']) ?>&quot;? This also deletes its <?= (int)$r['app_count'] ?> application(s) and cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn sm danger" type="submit">Delete</button>
                        </form>
                    </div></td>
                </tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="14" class="empty">No internships found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= render_pagination($page, $pages) ?>
<?php main_close(); render_footer(); ?>
