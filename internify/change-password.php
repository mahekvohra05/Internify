<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

$student = require_student($conn);
$sid = (int)$student['id'];
$errors = [];

if (is_post()) {
    $current = isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '';
    $new     = isset($_POST['new_password']) && is_string($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        $hash = db_value($conn, 'SELECT password FROM students WHERE id = ?', 'i', [$sid]);
        if (!$hash || !password_verify($current, $hash)) {
            $errors[] = 'Your current password is incorrect.';
        }
        if (strlen($new) < 8 || strlen($new) > 72 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $errors[] = 'New password must be 8-72 characters and contain at least one letter and one number.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New password and confirm password do not match.';
        }
        if (!$errors) {
            db_exec($conn, 'UPDATE students SET password = ? WHERE id = ?', 'si', [password_hash($new, PASSWORD_DEFAULT), $sid]);
            session_regenerate_id(true);
            flash_set('success', 'Password changed successfully.');
            redirect('student-dashboard.php');
        }
    }
}

render_header('Change Password');
main_open();
?>
<div class="form-wrap">
    <span class="eyebrow">🔒 Account security</span>
    <h1>Change Password</h1>
    <?php render_errors($errors); ?>
    <form method="post" action="change-password.php" autocomplete="off">
        <?= csrf_field() ?>
        <label for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Min 8 characters, letters + numbers">
        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required maxlength="72" autocomplete="new-password">
        <button class="btn" type="submit">Update Password</button>
    </form>
    <p class="center muted"><a href="student-dashboard.php">← Back to dashboard</a></p>
</div>
<?php main_close(); render_footer(); ?>
