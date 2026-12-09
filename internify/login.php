<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

if (student_logged_in()) {
    redirect('student-dashboard.php');
}

$errors = [];
$email  = '';
if (is_post()) {
    $email    = strtolower(post_str('email'));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } elseif ($email === '' || $password === '') {
        $errors[] = 'Please enter your email and password.';
    } elseif (login_throttled($conn, 'login_logs', $email)) {
        $errors[] = 'Too many failed attempts for this email. Please wait 15 minutes and try again.';
    } else {
        $student = db_one($conn, 'SELECT id, password FROM students WHERE email = ?', 's', [$email]);
        if ($student && password_verify($password, $student['password'])) {
            session_regenerate_id(true);
            $_SESSION['student_id'] = (int)$student['id'];
            log_student_login($conn, (int)$student['id'], $email, true);     // one row per real login
            flash_set('success', 'Login successful. Welcome back!');
            redirect('student-dashboard.php');
        }
        log_student_login($conn, $student ? (int)$student['id'] : null, $email, false);   // failed attempt
        $errors[] = 'Invalid email or password.';
    }
}

render_header('Student Login');
main_open();
?>
<div class="form-wrap">
    <span class="eyebrow">Welcome back 👋</span>
    <h1>Student Login</h1>
    <p class="muted">Sign in to continue your journey.</p>
    <?php render_errors($errors); ?>
    <form method="post" action="login.php">
        <?= csrf_field() ?>
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter your password" required>
        <button class="btn" type="submit">Login →</button>
    </form>
    <p class="center muted">New here? <a class="gradient" href="register.php"><b>Create an account</b></a></p>
</div>
<?php main_close(); render_footer(); ?>
