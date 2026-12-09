<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

$admin = require_admin($conn);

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
                               'An account was created for you by the administrator. Please complete your profile and upload your resume.', 'system', 'upload-resume.php');
                log_admin($conn, $admin, 'student_add', 'student', $newId, 'Added student ' . $data['full_name'] . ' (' . student_code($newId) . ')');
                flash_set('success', 'Student "' . $data['full_name'] . '" was added successfully.');
                redirect('admin-students.php');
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

render_header('Add Student', 'admin');
page_banner('Admin', 'Add New Student', 'Create a student account. The password is stored securely as a hash.');
main_open();
?>
    <div class="form-wrap wide" style="margin-top:0">
        <?php render_errors($errors); ?>
        <?php render_student_form(['action' => 'admin-add-student.php', 'button' => 'Add Student', 'values' => $values, 'password' => 'required', 'cancel' => 'admin-students.php']); ?>
    </div>
<?php main_close(); render_footer(); ?>
