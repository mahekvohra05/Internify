<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

$admin = require_admin($conn);
$errors = [];
$v = ['target' => '', 'title' => '', 'message' => ''];

if (is_post()) {
    $v['target']  = strtolower(post_str('target'));
    $v['title']   = post_str('title');
    $v['message'] = post_str('message');
    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        if (mb_strlen($v['title']) < 3 || mb_strlen($v['title']) > 150) {
            $errors[] = 'Title must be 3-150 characters.';
        }
        if (mb_strlen($v['message']) < 5 || mb_strlen($v['message']) > 500) {
            $errors[] = 'Message must be 5-500 characters.';
        }
        $target = null;
        if ($v['target'] !== '') {
            $target = db_one($conn, 'SELECT id, full_name FROM students WHERE email = ?', 's', [$v['target']]);
            if (!$target) {
                $errors[] = 'No student found with that email. Leave the box empty to notify all students.';
            }
        }
        if (!$errors) {
            if ($target) {
                notify_student($conn, (int)$target['id'], $v['title'], $v['message'], 'announcement');
                log_admin($conn, $admin, 'notification_send', 'notification', (int)$target['id'], 'Sent notification "' . $v['title'] . '" to ' . $target['full_name']);
                flash_set('success', 'Notification sent to ' . $target['full_name'] . '.');
            } else {
                $n = notify_all_students($conn, $v['title'], $v['message'], 'announcement');
                log_admin($conn, $admin, 'notification_send', 'notification', null, 'Sent notification "' . $v['title'] . '" to all students (' . $n . ')');
                flash_set('success', 'Notification sent to ' . $n . ' student(s).');
            }
            redirect('admin-notifications.php');
        }
    }
}

$a = db_one($conn, "SELECT
    (SELECT COUNT(*) FROM applications WHERE status = 'Pending')   AS pending,
    (SELECT COUNT(*) FROM feedback WHERE status = 'New')           AS feedback,
    (SELECT COUNT(*) FROM students WHERE created_at >= CURDATE())  AS reg_today,
    (SELECT COUNT(*) FROM internships WHERE status = 'Active' AND deadline >= CURDATE()
        AND deadline <= DATE_ADD(CURDATE(), INTERVAL " . (int)CLOSING_SOON_DAYS . " DAY)) AS closing,
    (SELECT COUNT(*) FROM students s WHERE NOT EXISTS (SELECT 1 FROM student_resumes r WHERE r.student_id = s.id)) AS no_resume");
$sent = db_all($conn, 'SELECT n.title, n.message, n.type, n.is_read, n.created_at, s.full_name
                       FROM notifications n JOIN students s ON s.id = n.student_id
                       ORDER BY n.id DESC LIMIT 20');

render_header('Notifications', 'admin');
page_banner('Admin', 'Notifications', 'Alerts that need your attention, and messages you can send to students.');
main_open();
?>
    <div class="profile-grid">
        <div class="card static">
            <h3>🚨 Admin Alerts</h3>
            <ul class="info-list">
                <li><span><a href="admin-applications.php?status=Pending">Pending applications to review</a></span><b><?= (int)$a['pending'] ?></b></li>
                <li><span><a href="admin-feedback.php?status=New">New student feedback</a></span><b><?= (int)$a['feedback'] ?></b></li>
                <li><span><a href="admin-students.php">Students registered today</a></span><b><?= (int)$a['reg_today'] ?></b></li>
                <li><span><a href="admin-internships.php?status=Active">Internships closing within <?= (int)CLOSING_SOON_DAYS ?> days</a></span><b><?= (int)$a['closing'] ?></b></li>
                <li><span><a href="admin-resumes.php?resume=Missing">Students without a resume</a></span><b><?= (int)$a['no_resume'] ?></b></li>
            </ul>
            <div class="actions" style="margin-top:16px"><a class="btn sm" href="admin-feedback.php">Open Feedback Inbox →</a></div>
        </div>
        <div class="card static">
            <h3>📢 Send a Notification</h3>
            <?php render_errors($errors); ?>
            <form method="post" action="admin-notifications.php" class="form-grid" style="grid-template-columns:1fr">
                <?= csrf_field() ?>
                <?= f_input('Student email (optional)', 'target', 'email', $v, 'maxlength="150" placeholder="Leave empty to notify ALL students"') ?>
                <?= f_input('Title *', 'title', 'text', $v, 'required maxlength="150" placeholder="e.g. Campus drive next week"') ?>
                <div class="fg"><label for="message">Message *</label>
                    <textarea id="message" name="message" rows="4" required maxlength="500"><?= e($v['message']) ?></textarea></div>
                <div class="fg form-actions"><button class="btn" type="submit">Send Notification</button></div>
            </form>
            <p class="hint-box">Students are also notified automatically when you add an internship or approve / reject an application.</p>
        </div>
    </div>

    <div class="section-head"><h2>Recently Sent to Students</h2></div>
    <div class="table-wrap mid">
        <table><thead><tr><th>Date</th><th>Student</th><th>Type</th><th>Title</th><th>Message</th><th>Read?</th></tr></thead><tbody>
<?php foreach ($sent as $n): ?>
            <tr><td><?= e(fmt_datetime($n['created_at'])) ?></td><td><?= e($n['full_name']) ?></td>
                <td><?= e(notification_icon($n['type'])) ?> <?= e($n['type']) ?></td><td><b><?= e($n['title']) ?></b></td>
                <td><?= e(short_text($n['message'], 90)) ?></td><td><?= $n['is_read'] ? 'Read' : '<span class="badge badge-pending">Unread</span>' ?></td></tr>
<?php endforeach; ?>
<?php if (!$sent): ?><tr><td colspan="6" class="empty">No notifications have been sent yet.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
<?php main_close(); render_footer(); ?>
