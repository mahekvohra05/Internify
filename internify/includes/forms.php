<?php
// includes/forms.php - reusable form builders (student form and internship form)
require_once __DIR__ . '/functions.php';

function f_input(string $label, string $name, string $type, array $v, string $attrs = '', string $hint = ''): string
{
    return '<div class="fg"><label for="' . e($name) . '">' . e($label) . '</label>'
        . '<input type="' . e($type) . '" id="' . e($name) . '" name="' . e($name) . '" value="' . e($v[$name] ?? '') . '" ' . $attrs . '>'
        . ($hint !== '' ? '<small class="muted">' . e($hint) . '</small>' : '') . '</div>';
}

function f_select(string $label, string $name, array $options, array $v, string $placeholder = 'Select'): string
{
    $html = '<div class="fg"><label for="' . e($name) . '">' . e($label) . '</label><select id="' . e($name) . '" name="' . e($name) . '" required>'
          . '<option value="">' . e($placeholder) . '</option>';
    foreach ($options as $o) {
        $sel = ((string)($v[$name] ?? '') === (string)$o) ? ' selected' : '';
        $html .= '<option value="' . e($o) . '"' . $sel . '>' . e($o) . '</option>';
    }
    return $html . '</select></div>';
}

function render_errors(array $errors): void
{
    if (!$errors) {
        return;
    }
    echo '<div class="alert alert-danger"><b>Please fix the following:</b><ul>';
    foreach ($errors as $er) {
        echo '<li>' . e($er) . '</li>';
    }
    echo '</ul></div>';
}

/*
 * $o keys: action, button, values, password ('required' | 'optional' | 'none'), cancel (optional url)
 */
function render_student_form(array $o): void
{
    $v = $o['values'] ?? [];
    $pwMode = $o['password'] ?? 'required';
    $today = date('Y-m-d');
    ?>
<form method="post" action="<?= e($o['action']) ?>" class="form-grid" autocomplete="off">
    <?= csrf_field() ?>
    <?= f_input('Full Name *', 'full_name', 'text', $v, 'required maxlength="100" placeholder="Your full name"') ?>
    <?= f_input('Email Address *', 'email', 'email', $v, 'required maxlength="150" placeholder="you@example.com"') ?>
    <?= f_input('Mobile Number *', 'mobile', 'tel', $v, 'required maxlength="10" pattern="[6-9][0-9]{9}" placeholder="10-digit mobile number"') ?>
    <?= f_select('Gender *', 'gender', GENDERS, $v) ?>
    <?= f_input('Date of Birth *', 'dob', 'date', $v, 'required max="' . $today . '"') ?>
    <?= f_input('College Name *', 'college', 'text', $v, 'required maxlength="150" placeholder="Your college name"') ?>
    <?= f_select('Course / Degree *', 'course', COURSES, $v) ?>
    <?= f_select('Current Semester *', 'semester', range(1, 8), $v) ?>
    <?= f_input('Branch / Department *', 'department', 'text', $v, 'required maxlength="100" placeholder="e.g. Computer Applications"') ?>
    <?= f_input('Skills *', 'skills', 'text', $v, 'required maxlength="255" placeholder="e.g. PHP, MySQL, HTML, CSS"', 'Separate skills with commas') ?>
    <?= f_select('Preferred Internship Category *', 'pref_category', CATEGORIES, $v) ?>
    <?= f_select('Preferred Location *', 'pref_location', LOCATIONS, $v) ?>
<?php if ($pwMode !== 'none'): $req = $pwMode === 'required' ? 'required' : ''; ?>
    <?= f_input($pwMode === 'required' ? 'Password *' : 'New Password (optional)', 'password', 'password', [], $req . ' minlength="8" maxlength="72" autocomplete="new-password" placeholder="Min 8 characters, letters + numbers"', $pwMode === 'optional' ? 'Leave blank to keep the current password' : '') ?>
    <?= f_input($pwMode === 'required' ? 'Confirm Password *' : 'Confirm New Password', 'confirm_password', 'password', [], $req . ' maxlength="72" autocomplete="new-password" placeholder="Re-enter password"') ?>
<?php endif; ?>
    <div class="fg full form-actions">
        <button class="btn" type="submit"><?= e($o['button']) ?></button>
<?php if (!empty($o['cancel'])): ?>
        <a class="btn outline" href="<?= e($o['cancel']) ?>">Cancel</a>
<?php endif; ?>
    </div>
</form>
<?php
}

function render_internship_form(array $o): void
{
    $v = $o['values'] ?? [];
    ?>
<form method="post" action="<?= e($o['action']) ?>" class="form-grid" autocomplete="off">
    <?= csrf_field() ?>
    <?= f_input('Internship Title *', 'title', 'text', $v, 'required maxlength="150" placeholder="e.g. PHP Developer Intern"') ?>
    <?= f_input('Company Name *', 'company', 'text', $v, 'required maxlength="150" placeholder="Company name"') ?>
    <?= f_select('Category *', 'category', CATEGORIES, $v) ?>
    <?= f_select('Location *', 'location', LOCATIONS, $v) ?>
    <?= f_select('Internship Type *', 'type', JOB_TYPES, $v) ?>
    <?= f_input('Stipend *', 'stipend', 'text', $v, 'required maxlength="60" placeholder="e.g. ₹8,000/month or Unpaid"') ?>
    <?= f_input('Duration *', 'duration', 'text', $v, 'required maxlength="60" placeholder="e.g. 3 Months"') ?>
    <?= f_input('Application Deadline *', 'deadline', 'date', $v, 'required') ?>
    <?= f_input('Required Skills *', 'required_skills', 'text', $v, 'required maxlength="255" placeholder="e.g. PHP, MySQL, Git"') ?>
    <?= f_select('Status *', 'status', INTERNSHIP_STATUSES, $v + ['status' => 'Active'], 'Select status') ?>
    <div class="fg full"><label for="description">Description *</label>
        <textarea id="description" name="description" rows="5" required maxlength="3000" placeholder="Describe the role, tasks and learning outcomes"><?= e($v['description'] ?? '') ?></textarea></div>
    <div class="fg full form-actions">
        <button class="btn" type="submit"><?= e($o['button']) ?></button>
        <a class="btn outline" href="admin-internships.php">Cancel</a>
    </div>
</form>
<?php
}
