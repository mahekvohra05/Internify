<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';

$student = require_student($conn);
$sid = (int)$student['id'];

if (is_post()) {
    require_csrf('notifications.php');
    $action = post_str('action');
    if ($action === 'read_all') {
        $n = db_exec($conn, 'UPDATE notifications SET is_read = 1 WHERE student_id = ? AND is_read = 0', 'i', [$sid]);
        flash_set('success', $n > 0 ? 'All notifications marked as read.' : 'You have no unread notifications.');
    } elseif ($action === 'read') {
        $id = (int)post_str('id');
        // student_id is in the WHERE clause, so a student can only change their OWN notifications
        db_exec($conn, 'UPDATE notifications SET is_read = 1 WHERE id = ? AND student_id = ?', 'ii', [$id, $sid]);
        flash_set('success', 'Notification marked as read.');
    }
    $p = post_str('page');
    redirect('notifications.php' . (ctype_digit($p) && (int)$p > 1 ? '?page=' . (int)$p : ''));
}

$total = (int)db_value($conn, 'SELECT COUNT(*) FROM notifications WHERE student_id = ?', 'i', [$sid]);
list($page, $pages, $offset) = paginate($total, 15);
$rows = db_all($conn, 'SELECT id, title, message, type, link, is_read, created_at FROM notifications
                       WHERE student_id = ? ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?', 'iii', [$sid, 15, $offset]);
$unread = unread_notification_count($conn, $sid);

render_header('Notifications');
page_banner('Student portal', 'Notifications', 'Updates about your applications and new internships.');
main_open();
?>
    <div class="section-head">
        <h2><?= $total ?> notification(s) · <?= $unread ?> unread</h2>
<?php if ($unread > 0): ?>
        <form class="inline-form" method="post" action="notifications.php">
            <?= csrf_field() ?><input type="hidden" name="action" value="read_all">
            <button class="btn" type="submit">✔ Mark all as read</button>
        </form>
<?php endif; ?>
    </div>
<?php foreach ($rows as $n): ?>
    <div class="card static note-card <?= $n['is_read'] ? '' : 'unread' ?>">
        <div class="note-top">
            <b><?= e(notification_icon($n['type'])) ?> <?= e($n['title']) ?></b>
            <?= $n['is_read'] ? '' : '<span class="badge badge-pending">New</span>' ?>
        </div>
        <p class="muted" style="margin:8px 0"><?= e($n['message']) ?></p>
        <div class="actions" style="align-items:center">
            <small class="muted"><?= e(fmt_datetime($n['created_at'])) ?></small>
<?php if ($n['link'] !== ''): ?>
            <a class="btn sm light" href="<?= e($n['link']) ?>">Open</a>
<?php endif; ?>
<?php if (!$n['is_read']): ?>
            <form class="inline-form" method="post" action="notifications.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                <input type="hidden" name="page" value="<?= (int)$page ?>">
                <button class="btn sm" type="submit">Mark as read</button>
            </form>
<?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="empty">No notifications yet. You will be notified when your applications are reviewed or new internships are posted.</p><?php endif; ?>
    <?= render_pagination($page, $pages) ?>
<?php main_close(); render_footer(); ?>
