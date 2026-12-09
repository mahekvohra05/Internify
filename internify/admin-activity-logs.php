<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';

require_admin($conn);

$adminF = get_str('admin');
$actionF = get_str('action');
$from = get_str('date_from');
$to = get_str('date_to');

$where = []; $types = ''; $params = [];
if ($adminF !== '')  { $where[] = 'admin_name = ?'; $types .= 's'; $params[] = $adminF; }
if ($actionF !== '') { $where[] = 'action = ?';     $types .= 's'; $params[] = $actionF; }
if ($from !== '' && valid_date($from)) { $where[] = 'created_at >= ?'; $types .= 's'; $params[] = $from . ' 00:00:00'; }
if ($to !== '' && valid_date($to))     { $where[] = 'created_at < ?';  $types .= 's'; $params[] = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)db_value($conn, "SELECT COUNT(*) FROM admin_activity_logs $whereSql", $types, $params);
list($page, $pages, $offset) = paginate($total, 20);
$rows = db_all($conn, "SELECT id, admin_name, action, entity_type, entity_id, description, ip_address, created_at
                       FROM admin_activity_logs $whereSql ORDER BY id DESC LIMIT ? OFFSET ?", $types . 'ii', array_merge($params, [20, $offset]));
$admins = array_column(db_all($conn, 'SELECT DISTINCT admin_name FROM admin_activity_logs ORDER BY admin_name'), 'admin_name');
$actions = array_column(db_all($conn, 'SELECT DISTINCT action FROM admin_activity_logs ORDER BY action'), 'action');

render_header('Admin Activity Logs', 'admin');
page_banner('Admin', 'Admin Activity Logs', 'Who added, edited, deleted or changed what - with date and time.');
main_open();
?>
    <div class="section-head"><h2><?= $total ?> log entr<?= $total === 1 ? 'y' : 'ies' ?></h2>
        <button class="btn outline" type="button" data-print>🖨 Print</button></div>
    <form class="filters" method="get" action="admin-activity-logs.php">
        <select name="admin"><option value="">All Admins</option>
            <?php foreach ($admins as $c): ?><option <?= $c === $adminF ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <select name="action"><option value="">All Actions</option>
            <?php foreach ($actions as $c): ?><option <?= $c === $actionF ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <label class="inline-label">From <input type="date" name="date_from" value="<?= e($from) ?>"></label>
        <label class="inline-label">To <input type="date" name="date_to" value="<?= e($to) ?>"></label>
        <button class="btn" type="submit">Filter</button>
        <a class="btn outline" href="admin-activity-logs.php">Reset</a>
    </form>
    <div class="table-wrap mid">
        <table><thead><tr><th>#</th><th>Date &amp; Time</th><th>Admin</th><th>Action</th><th>Record</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
            <tr><td><?= (int)$r['id'] ?></td><td><?= e(fmt_datetime($r['created_at'])) ?></td><td><b><?= e($r['admin_name']) ?></b></td>
                <td><span class="tag"><?= e($r['action']) ?></span></td>
                <td><?= e($r['entity_type']) ?><?= $r['entity_id'] !== null ? ' #' . (int)$r['entity_id'] : '' ?></td>
                <td><?= e($r['description']) ?></td><td><?= e($r['ip_address']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">No activity recorded yet. Add, edit or delete something and it will appear here.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
    <?= render_pagination($page, $pages) ?>
<?php main_close(); render_footer(); ?>
