<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/queries.php';

$q = get_str('q');
$category = get_str('category');
$location = get_str('location');
$type = get_str('type');
$stipend = get_str('stipend');

// Students only see Active internships whose deadline has not passed.
list($whereSql, $types, $params) = internship_filter($_GET, true);

$perPage = 9;
$total = (int)db_value($conn, "SELECT COUNT(*) FROM internships i $whereSql", $types, $params);
list($page, $pages, $offset) = paginate($total, $perPage);
$jobs = db_all($conn, "SELECT i.* FROM internships i $whereSql ORDER BY i.id DESC LIMIT ? OFFSET ?",
               $types . 'ii', array_merge($params, [$perPage, $offset]));
$applied = applied_ids($conn);

render_header('Explore Internships');
page_banner('Discover your path', 'Explore Internships', 'Find opportunities that match your passion and skills.');
main_open();
?>
    <form class="filters" method="get" action="internships.php">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="🔍 Search title, company or skill...">
        <select name="category"><option value="">All Categories</option>
            <?php foreach (CATEGORIES as $c): ?><option <?= $c === $category ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="location"><option value="">All Locations</option>
            <?php foreach (LOCATIONS as $c): ?><option <?= $c === $location ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="type"><option value="">All Types</option>
            <?php foreach (JOB_TYPES as $c): ?><option <?= $c === $type ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="stipend"><option value="">Any Stipend</option>
            <?php foreach (STIPEND_FILTERS as $k => $label): ?><option value="<?= e($k) ?>" <?= (string)$k === $stipend ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
        <button class="btn" type="submit">Search</button>
        <a class="btn outline" href="internships.php">Reset</a>
    </form>
    <p class="result-info"><?= $total ?> internship(s) found</p>
    <div class="grid">
<?php foreach ($jobs as $job): echo internship_card($job, $applied); endforeach; ?>
    </div>
<?php if (!$jobs): ?><p class="empty">No internships found. Try another search.</p><?php endif; ?>
    <?= render_pagination($page, $pages) ?>
<?php main_close(); render_footer(); ?>
