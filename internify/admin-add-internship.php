<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

$admin = require_admin($conn);

$values = ['deadline' => date('Y-m-d', strtotime('+30 days')), 'status' => 'Active'];
$errors = [];
if (is_post()) {
    if (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        list($d, $errors) = validate_internship($_POST, true);
        $values = $d;
        if (!$errors) {
            $newId = db_insert($conn, 'INSERT INTO internships (title, company, category, location, type, stipend, stipend_amount, duration,
                                                                description, required_skills, deadline, status)
                                       VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', 'ssssssisssss',
                    [$d['title'], $d['company'], $d['category'], $d['location'], $d['type'], $d['stipend'], $d['stipend_amount'],
                     $d['duration'], $d['description'], $d['required_skills'], $d['deadline'], $d['status']]);
            log_admin($conn, $admin, 'internship_add', 'internship', $newId, 'Added internship "' . $d['title'] . '" at ' . $d['company']);
            $msg = 'Internship "' . $d['title'] . '" was added.';
            if ($d['status'] === 'Active') {
                // tell every student about the new opportunity
                $n = notify_all_students($conn, 'New internship: ' . $d['title'],
                                         $d['company'] . ' · ' . $d['location'] . ' · ' . $d['stipend'] . '. Apply before ' . fmt_date($d['deadline']) . '.',
                                         'internship', 'details.php?id=' . $newId);
                $msg .= ' It is now visible to students and ' . $n . ' student(s) were notified.';
            } else {
                $msg .= ' It is Inactive, so students cannot see it yet.';
            }
            flash_set('success', $msg);
            redirect('admin-internships.php');
        }
    }
}

render_header('Add Internship', 'admin');
page_banner('Admin', 'Add New Internship', 'Fill in the details of the new opportunity.');
main_open();
?>
    <div class="form-wrap wide" style="margin-top:0">
        <?php render_errors($errors); ?>
        <?php render_internship_form(['action' => 'admin-add-internship.php', 'button' => 'Add Internship', 'values' => $values]); ?>
    </div>
<?php main_close(); render_footer(); ?>
