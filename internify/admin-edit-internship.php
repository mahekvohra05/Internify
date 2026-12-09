<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

$admin = require_admin($conn);

$id = (int)get_str('id');   // the form action keeps ?id=.. in the URL, so GET and POST both work
$job = $id > 0 ? db_one($conn, 'SELECT * FROM internships WHERE id = ?', 'i', [$id]) : null;
if (!$job) {
    flash_set('danger', 'Internship not found.');
    redirect('admin-internships.php');
}

$values = $job;
$errors = [];
if (is_post()) {
    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        list($d, $errors) = validate_internship($_POST, false);
        $values = $d;
        if (!$errors) {
            db_exec($conn, 'UPDATE internships SET title=?, company=?, category=?, location=?, type=?, stipend=?, stipend_amount=?, duration=?,
                                   description=?, required_skills=?, deadline=?, status=? WHERE id=?', 'ssssssisssssi',
                    [$d['title'], $d['company'], $d['category'], $d['location'], $d['type'], $d['stipend'], $d['stipend_amount'],
                     $d['duration'], $d['description'], $d['required_skills'], $d['deadline'], $d['status'], $id]);
            log_admin($conn, $admin, 'internship_edit', 'internship', $id, 'Edited internship "' . $d['title'] . '" at ' . $d['company']);
            flash_set('success', 'Internship "' . $d['title'] . '" was updated successfully.');
            redirect('admin-internships.php');
        }
    }
}

render_header('Edit Internship', 'admin');
page_banner('Admin', 'Edit Internship', 'Internship ID #' . $id);
main_open();
?>
    <div class="form-wrap wide" style="margin-top:0">
        <?php render_errors($errors); ?>
        <?php render_internship_form(['action' => 'admin-edit-internship.php?id=' . $id, 'button' => 'Save Changes', 'values' => $values]); ?>
    </div>
<?php main_close(); render_footer(); ?>
