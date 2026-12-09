<?php
// One-time page to create the FIRST admin account with a hashed password.
// It stops working as soon as one admin exists (so nobody else can use it).
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

$adminCount = (int)db_value($conn, 'SELECT COUNT(*) FROM admins');
$errors = [];
$vals = ['full_name' => '', 'email' => ''];

if ($adminCount === 0 && is_post()) {
    $vals['full_name'] = post_str('full_name');
    $vals['email'] = strtolower(post_str('email'));
    $pw  = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $cpw = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        if (mb_strlen($vals['full_name']) < 2 || mb_strlen($vals['full_name']) > 100) {
            $errors[] = 'Name must be 2-100 characters.';
        }
        if (!filter_var($vals['email'], FILTER_VALIDATE_EMAIL) || strlen($vals['email']) > 150) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($pw) < 8 || strlen($pw) > 72 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
            $errors[] = 'Password must be 8-72 characters with at least one letter and one number.';
        } elseif ($pw !== $cpw) {
            $errors[] = 'Password and confirm password do not match.';
        }
        if (!$errors) {
            db_exec($conn, 'INSERT INTO admins (full_name, email, password) VALUES (?, ?, ?)', 'sss',
                    [$vals['full_name'], $vals['email'], password_hash($pw, PASSWORD_DEFAULT)]);
            flash_set('success', 'Admin account created. You can login now. For safety, delete admin-setup.php after the demo.');
            redirect('admin-login.php');
        }
    }
}

render_header('Admin Setup');
main_open();
?>
<div class="form-wrap">
<?php if ($adminCount > 0): ?>
    <span class="eyebrow">✅ Already done</span>
    <h1>Admin exists</h1>
    <p class="muted">An admin account is already created, so this page is locked. You can delete <code>admin-setup.php</code> from the project folder.</p>
    <a class="btn" href="admin-login.php">Go to Admin Login →</a>
<?php else: ?>
    <span class="eyebrow">🔐 First-time setup</span>
    <h1>Create Admin Account</h1>
    <p class="muted">This can be done only once. The password is stored as a secure hash.</p>
    <?php render_errors($errors); ?>
    <form method="post" action="admin-setup.php" autocomplete="off">
        <?= csrf_field() ?>
        <label for="full_name">Admin Name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($vals['full_name']) ?>" required maxlength="100">
        <label for="email">Admin Email</label>
        <input type="email" id="email" name="email" value="<?= e($vals['email']) ?>" required maxlength="150">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Min 8 characters, letters + numbers">
        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required maxlength="72" autocomplete="new-password">
        <button class="btn" type="submit">Create Admin →</button>
    </form>
<?php endif; ?>
</div>
<?php main_close(); render_footer(); ?>
