<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

$student = require_student($conn);
$sid = (int)$student['id'];
$errors = [];
$v = ['subject' => '', 'rating' => '5', 'message' => ''];

if (is_post()) {
    $v['subject'] = post_str('subject');
    $v['rating']  = post_str('rating');
    $v['message'] = post_str('message');
    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        if (mb_strlen($v['subject']) < 3 || mb_strlen($v['subject']) > 150) {
            $errors[] = 'Subject must be 3-150 characters.';
        }
        if (!ctype_digit($v['rating']) || (int)$v['rating'] < 1 || (int)$v['rating'] > 5) {
            $errors[] = 'Please choose a rating from 1 to 5.';
        }
        if (mb_strlen($v['message']) < 10 || mb_strlen($v['message']) > 2000) {
            $errors[] = 'Message must be 10-2000 characters.';
        }
        if (!$errors) {
            db_exec($conn, 'INSERT INTO feedback (student_id, subject, message, rating) VALUES (?,?,?,?)',
                    'issi', [$sid, $v['subject'], $v['message'], (int)$v['rating']]);
            flash_set('success', 'Thank you! Your feedback was sent to the admin team.');
            redirect('feedback.php');
        }
    }
}

$mine = db_all($conn, 'SELECT id, subject, message, rating, status, created_at FROM feedback
                       WHERE student_id = ? ORDER BY created_at DESC, id DESC LIMIT 20', 'i', [$sid]);

render_header('Feedback');
page_banner('Student portal', 'Platform Feedback', 'Tell us what works well and what we can improve.');
main_open();
?>
    <div class="profile-grid">
        <div class="card static">
            <h3>Send Feedback</h3>
            <?php render_errors($errors); ?>
            <form method="post" action="feedback.php" class="form-grid" style="grid-template-columns:1fr">
                <?= csrf_field() ?>
                <?= f_input('Subject *', 'subject', 'text', $v, 'required maxlength="150" placeholder="e.g. Search filters are great"') ?>
                <div class="fg"><label for="rating">Rating *</label>
                    <select id="rating" name="rating" required>
<?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>" <?= (string)$i === $v['rating'] ? 'selected' : '' ?>><?= str_repeat('★', $i) . str_repeat('☆', 5 - $i) ?> (<?= $i ?>)</option>
<?php endfor; ?>
                    </select></div>
                <div class="fg"><label for="message">Your feedback *</label>
                    <textarea id="message" name="message" rows="5" required maxlength="2000" placeholder="Write your feedback here (min 10 characters)"><?= e($v['message']) ?></textarea></div>
                <div class="fg form-actions"><button class="btn" type="submit">Submit Feedback</button></div>
            </form>
        </div>
        <div class="card static">
            <h3>My Previous Feedback</h3>
<?php foreach ($mine as $f): ?>
            <div class="note">
                <b><?= e($f['subject']) ?></b> <?= feedback_badge($f['status']) ?><br>
                <span style="color:#e8a317"><?= str_repeat('★', (int)$f['rating']) . str_repeat('☆', 5 - (int)$f['rating']) ?></span>
                <small class="muted"> <?= e(fmt_datetime($f['created_at'])) ?></small>
                <div class="muted"><?= e(short_text($f['message'], 120)) ?></div>
            </div>
<?php endforeach; ?>
<?php if (!$mine): ?><p class="muted">You have not sent any feedback yet.</p><?php endif; ?>
        </div>
    </div>
<?php main_close(); render_footer(); ?>
