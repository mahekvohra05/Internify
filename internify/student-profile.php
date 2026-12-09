<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';
require_once 'includes/resume.php';

$student = require_student($conn);
$sid = (int)$student['id'];
$values = $student;
$errors = [];

if (is_post()) {
    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        // password is not editable here (use Change Password); the id comes from the session
        list($data, $errors) = validate_student($conn, $_POST, false, $sid);
        unset($data['password']);
        $values = $data;
        if (!$errors) {
            try {
                student_update($conn, $sid, $data);
                flash_set('success', 'Your profile was updated successfully.');
                redirect('student-profile.php');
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

render_header('My Profile');
page_banner('Student portal', 'My Profile', 'View and edit your personal and academic details.');
main_open();
?>
    <div class="form-wrap wide" style="margin-top:0">
        <h2>Edit Profile</h2>
        <p class="muted">Student ID: <b><?= e(student_code($sid)) ?></b> · Registered on <?= e(fmt_date($student['created_at'])) ?></p>
        <?php $pc = profile_completion($student, (bool)resume_get($conn, $sid)); ?>
        <div class="progress" title="Profile completion"><span style="width:<?= (int)$pc['percent'] ?>%"></span></div>
        <p class="muted" style="margin-top:8px">Profile completion: <b><?= (int)$pc['percent'] ?>%</b>
            <?= $pc['missing'] ? ' · Missing: ' . e(implode(', ', array_column($pc['missing'], 'label'))) : ' · All done 🎉' ?></p>
        <?php render_errors($errors); ?>
        <?php render_student_form(['action' => 'student-profile.php', 'button' => 'Save Changes', 'values' => $values, 'password' => 'none', 'cancel' => 'student-dashboard.php']); ?>
        <p class="hint-box">Want to change your password? <a href="change-password.php"><b>Change Password</b></a></p>
    </div>
<?php main_close(); render_footer(); ?>
