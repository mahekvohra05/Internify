<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

if (student_logged_in()) {
    redirect('student-dashboard.php');
}

$values = [];
$errors = [];
if (is_post()) {
    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        list($data, $errors) = validate_student($conn, $_POST, true, 0);
        $values = $data;
        if (!$errors) {
            try {
                $newId = student_insert($conn, $data);
                notify_student($conn, $newId, 'Welcome to Internify! 🎉',
                               'Complete your profile and upload your resume to get noticed by recruiters.', 'system', 'upload-resume.php');
                flash_set('success', 'Registration successful! You can now login with your email and password.');
                redirect('login.php');
            } catch (mysqli_sql_exception $ex) {
                if ((int)$ex->getCode() === 1062) {
                    $errors[] = 'This email address is already registered.';
                } else {
                    throw $ex;
                }
            }
        }
    }
}

render_header('Create Account');
main_open();
?>
<div class="form-wrap wide">
    <span class="eyebrow">Let's get started ✨</span>
    <h1>Create Student Account</h1>
    <p class="muted">Fields marked * are required. Your next opportunity is one step away.</p>
    <?php render_errors($errors); ?>
    <?php render_student_form(['action' => 'register.php', 'button' => 'Create Account →', 'values' => $values, 'password' => 'required']); ?>
    <p class="center muted">Already have an account? <a class="gradient" href="login.php"><b>Login</b></a></p>
</div>
<?php main_close(); render_footer(); ?>
