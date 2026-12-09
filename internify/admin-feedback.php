<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';

$admin = require_admin($conn);
$status = get_str('status');
if (!in_array($status, FEEDBACK_STATUSES, true)) {
    $status = '';
}
$listUrl = 'admin-feedback.php' . ($status !== '' ? '?status=' . urlencode($status) : '');

if (is_post()) {
    require_csrf($listUrl);
    $id = (int)post_str('id');
    $action = post_str('action');
    $fb = $id > 0 ? db_one($conn, 'SELECT f.id, f.subject, s.full_name FROM feedback f JOIN students s ON s.id = f.student_id WHERE f.id = ?', 'i', [$id]) : null;
    if (!$fb) {
        flash_set('danger', 'Feedback not found.');
    } elseif ($action === 'status' && in_array(post_str('new_status'), FEEDBACK_STATUSES, true)) {
        $ns = post_str('new_status');
        db_exec($conn, 'UPDATE feedback SET status = ? WHERE id = ?', 'si', [$ns, $id]);
        log_admin($conn, $admin, 'feedback_status', 'feedback', $id, 'Marked feedback "' . $fb['subject'] . '" from ' . $fb['full_name'] . ' as ' . $ns);
        flash_set('success', 'Feedback marked as ' . $ns . '.');
    } elseif ($action === 'delete') {
        db_exec($conn, 'DELETE FROM feedback WHERE id = ?', 'i', [$id]);
        log_admin($conn, $admin, 'feedback_delete', 'feedback', $id, 'Deleted feedback "' . $fb['subject'] . '" from ' . $fb['full_name']);
        flash_set('success', 'Feedback deleted.');
    } else {
        flash_set('danger', 'Invalid action.');
    }
    redirect($listUrl);
}

$where = $status !== '' ? 'WHERE f.status = ?' : '';
$types = $status !== '' ? 's' : '';
$params = $status !== '' ? [$status] : [];
$total = (int)db_value($conn, "SELECT COUNT(*) FROM feedback f $where", $types, $params);
list($page, $pages, $offset) = paginate($total, 10);
$rows = db_all($conn, "SELECT f.id, f.subject, f.message, f.rating, f.status, f.created_at, s.id AS student_id, s.full_name, s.email
                       FROM feedback f JOIN students s ON s.id = f.student_id
                       $where ORDER BY f.id DESC LIMIT ? OFFSET ?", $types . 'ii', array_merge($params, [10, $offset]));
$avg = db_value($conn, 'SELECT AVG(rating) FROM feedback');

render_header('Student Feedback', 'admin');
page_banner('Admin', 'Student Feedback', 'Read and manage feedback about the platform.');
main_open();
?>
    <div class="section-head"><h2><?= $total ?> feedback message(s)<?= $avg !== null ? ' · average rating ' . number_format((float)$avg, 1) . ' / 5' : '' ?></h2>
        <a class="btn outline" href="admin-notifications.php">← Notifications</a></div>
    <form class="filters" method="get" action="admin-feedback.php">
        <select name="status"><option value="">All Statuses</option>
            <?php foreach (FEEDBACK_STATUSES as $c): ?><option <?= $c === $status ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
        <button class="btn" type="submit">Filter</button>
        <a class="btn outline" href="admin-feedback.php">Reset</a>
    </form>
<?php foreach ($rows as $f): ?>
    <div class="card static note-card <?= $f['status'] === 'New' ? 'unread' : '' ?>">
        <div class="note-top"><b><?= e($f['subject']) ?></b> <?= feedback_badge($f['status']) ?></div>
        <div style="color:#e8a317;margin:6px 0"><?= str_repeat('★', (int)$f['rating']) . str_repeat('☆', 5 - (int)$f['rating']) ?></div>
        <p style="margin:6px 0"><?= nl2br(e($f['message'])) ?></p>
        <small class="muted">From <a href="admin-view-student.php?id=<?= (int)$f['student_id'] ?>"><?= e($f['full_name']) ?></a> (<?= e($f['email']) ?>) · <?= e(fmt_datetime($f['created_at'])) ?></small>
        <div class="actions" style="margin-top:12px">
<?php foreach (FEEDBACK_STATUSES as $ns): if ($ns === $f['status']) { continue; } ?>
            <form class="inline-form" method="post" action="<?= e($listUrl) ?>">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                <input type="hidden" name="action" value="status"><input type="hidden" name="new_status" value="<?= e($ns) ?>">
                <button class="btn sm light" type="submit">Mark <?= e($ns) ?></button>
            </form>
<?php endforeach; ?>
            <form class="inline-form" method="post" action="<?= e($listUrl) ?>" data-confirm="Delete this feedback? This cannot be undone.">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="action" value="delete">
                <button class="btn sm danger" type="submit">Delete</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="empty">No feedback found.</p><?php endif; ?>
    <?= render_pagination($page, $pages) ?>
<?php main_close(); render_footer(); ?>
