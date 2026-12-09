<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

if (admin_logged_in()) {
    redirect('admin-dashboard.php');
}

$errors = [];
$email = '';
$noAdmin = ((int)db_value($conn, 'SELECT COUNT(*) FROM admins') === 0);

if (is_post()) {
    $email    = strtolower(post_str('email'));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } elseif (login_throttled($conn, 'admin_login_logs', $email)) {
        $errors[] = 'Too many failed attempts for this email. Please wait 15 minutes and try again.';
    } else {
        $admin = db_one($conn, 'SELECT id, password FROM admins WHERE email = ?', 's', [$email]);
        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            log_admin_login($conn, (int)$admin['id'], $email, true);        // separate from student login_logs
            redirect('admin-dashboard.php');
        }
        log_admin_login($conn, $admin ? (int)$admin['id'] : null, $email, false);
        $errors[] = 'Invalid email or password.';
    }
}

render_header('Admin Login');
main_open();
?>
<div class="form-wrap">
    <span class="eyebrow">🔐 Admin access</span>
    <h1>Admin Login</h1>
    <p class="muted">Manage your internship platform.</p>
<?php if ($noAdmin): ?>
    <div class="alert alert-warning">No admin account exists yet. <a href="admin-setup.php"><b>Create the first admin →</b></a></div>
<?php endif; ?>
    <?php render_errors($errors); ?>
    <form method="post" action="admin-login.php">
        <?= csrf_field() ?>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required placeholder="admin email">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required placeholder="Enter admin password">
        <button class="btn" type="submit">Access Dashboard →</button>
    </form>
</div>
<?php main_close(); render_footer(); ?>
