<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

$admin = require_admin($conn);

$id = (int)get_str('id');   // the form action keeps ?id=.. in the URL, so GET and POST both work
$student = $id > 0 ? db_one($conn, 'SELECT id, full_name, email, mobile, gender, dob, college, course, semester, department,
                                            skills, pref_category, pref_location FROM students WHERE id = ?', 'i', [$id]) : null;
if (!$student) {
    flash_set('danger', 'Student not found.');
    redirect('admin-students.php');
}

$values = $student;
$errors = [];
if (is_post()) {
    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        // password is optional here: filled = admin resets it, blank = keep current
        list($data, $errors) = validate_student($conn, $_POST, false, $id);
        $values = $data;
        if (!$errors) {
            try {
                student_update($conn, $id, $data);
                log_admin($conn, $admin, 'student_edit', 'student', $id, 'Edited student ' . $data['full_name'] . ' (' . student_code($id) . ')'
                          . (!empty($data['password']) ? ' and reset the password' : ''));
                flash_set('success', 'Student "' . $data['full_name'] . '" was updated successfully.');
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
unset($values['password']);

render_header('Edit Student', 'admin');
page_banner('Admin', 'Edit Student', 'Student ID #' . $id);
main_open();
?>
    <div class="form-wrap wide" style="margin-top:0">
        <?php render_errors($errors); ?>
        <?php
        render_student_form(['action' => 'admin-edit-student.php?id=' . $id, 'button' => 'Save Changes', 'values' => $values, 'password' => 'optional', 'cancel' => 'admin-students.php']);
        ?>
    </div>
<?php main_close(); render_footer(); ?>
