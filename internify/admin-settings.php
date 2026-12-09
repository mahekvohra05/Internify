<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/forms.php';

$admin = require_admin($conn);
$aid = (int)$admin['id'];
$errors = ['profile' => [], 'password' => [], 'site' => []];

$siteKeys = ['site_name' => 100, 'site_tagline' => 150, 'contact_email' => 150, 'contact_phone' => 30, 'contact_address' => 200, 'footer_text' => 200];
$site = [];
foreach ($siteKeys as $k => $max) {
    $site[$k] = site_setting($k);
}
$profile = ['full_name' => $admin['full_name'], 'email' => $admin['email']];

if (is_post()) {
    $form = post_str('form');
    if (!csrf_check()) {
        flash_set('danger', 'Security check failed. Please try again.');
        redirect('admin-settings.php');
    }

    if ($form === 'profile') {
        $profile['full_name'] = post_str('full_name');
        $profile['email'] = strtolower(post_str('email'));
        if (mb_strlen($profile['full_name']) < 2 || mb_strlen($profile['full_name']) > 100) {
            $errors['profile'][] = 'Name must be 2-100 characters.';
        }
        if (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL) || strlen($profile['email']) > 150) {
            $errors['profile'][] = 'Please enter a valid email address.';
        } elseif (db_value($conn, 'SELECT id FROM admins WHERE email = ? AND id <> ?', 'si', [$profile['email'], $aid])) {
            $errors['profile'][] = 'Another admin already uses this email.';
        }
        if (!$errors['profile']) {
            db_exec($conn, 'UPDATE admins SET full_name = ?, email = ? WHERE id = ?', 'ssi', [$profile['full_name'], $profile['email'], $aid]);
            log_admin($conn, ['id' => $aid, 'full_name' => $profile['full_name']], 'admin_profile', 'admin', $aid, 'Updated admin profile');
            flash_set('success', 'Your admin profile was updated.');
            redirect('admin-settings.php');
        }
    } elseif ($form === 'password') {
        $cur = isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '';
        $new = isset($_POST['new_password']) && is_string($_POST['new_password']) ? $_POST['new_password'] : '';
        $cnf = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        $hash = db_value($conn, 'SELECT password FROM admins WHERE id = ?', 'i', [$aid]);
        if (!$hash || !password_verify($cur, $hash)) {
            $errors['password'][] = 'Your current password is incorrect.';
        }
        if (strlen($new) < 8 || strlen($new) > 72 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $errors['password'][] = 'New password must be 8-72 characters with at least one letter and one number.';
        } elseif ($new !== $cnf) {
            $errors['password'][] = 'New password and confirm password do not match.';
        }
        if (!$errors['password']) {
            db_exec($conn, 'UPDATE admins SET password = ? WHERE id = ?', 'si', [password_hash($new, PASSWORD_DEFAULT), $aid]);
            session_regenerate_id(true);
            log_admin($conn, $admin, 'admin_password', 'admin', $aid, 'Changed admin password');
            flash_set('success', 'Admin password changed successfully.');
            redirect('admin-settings.php');
        }
    } elseif ($form === 'site') {
        foreach ($siteKeys as $k => $max) {
            $site[$k] = post_str($k);
            if ($site[$k] === '' || mb_strlen($site[$k]) > $max) {
                $errors['site'][] = ucwords(str_replace('_', ' ', $k)) . ' is required (max ' . $max . ' characters).';
            }
        }
        if ($site['contact_email'] !== '' && !filter_var($site['contact_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['site'][] = 'Contact email must be a valid email address.';
        }
        if (!$errors['site']) {
            foreach ($site as $k => $val) {
                db_exec($conn, 'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', 'ss', [$k, $val]);
            }
            log_admin($conn, $admin, 'settings_update', 'settings', null, 'Updated website information');
            flash_set('success', 'Website information was saved.');
            redirect('admin-settings.php');
        }
    }
}

$history = db_all($conn, 'SELECT status, ip_address, created_at FROM admin_login_logs WHERE admin_id = ? OR email = ? ORDER BY id DESC LIMIT 8',
                  'is', [$aid, $admin['email']]);

render_header('Settings', 'admin');
page_banner('Admin', 'Settings', 'Your profile, password and website information.');
main_open();
?>
    <div class="profile-grid">
        <div class="card static">
            <h3>👤 Admin Profile</h3>
            <?php render_errors($errors['profile']); ?>
            <form method="post" action="admin-settings.php" class="form-grid" style="grid-template-columns:1fr">
                <?= csrf_field() ?><input type="hidden" name="form" value="profile">
                <?= f_input('Full name *', 'full_name', 'text', $profile, 'required maxlength="100"') ?>
                <?= f_input('Email *', 'email', 'email', $profile, 'required maxlength="150"') ?>
                <div class="fg form-actions"><button class="btn" type="submit">Save Profile</button></div>
            </form>
            <p class="muted" style="margin-top:12px;font-size:13px">Last login: <?= $admin['last_login'] ? e(fmt_datetime($admin['last_login'])) : '-' ?></p>
        </div>
        <div class="card static">
            <h3>🔒 Change Admin Password</h3>
            <?php render_errors($errors['password']); ?>
            <form method="post" action="admin-settings.php" class="form-grid" style="grid-template-columns:1fr" autocomplete="off">
                <?= csrf_field() ?><input type="hidden" name="form" value="password">
                <?= f_input('Current password *', 'current_password', 'password', [], 'required autocomplete="current-password"') ?>
                <?= f_input('New password *', 'new_password', 'password', [], 'required minlength="8" maxlength="72" autocomplete="new-password"', 'Min 8 characters, letters + numbers') ?>
                <?= f_input('Confirm new password *', 'confirm_password', 'password', [], 'required maxlength="72" autocomplete="new-password"') ?>
                <div class="fg form-actions"><button class="btn" type="submit">Change Password</button></div>
            </form>
        </div>
    </div>

    <div class="card static" style="margin-bottom:24px">
        <h3>🌐 Website Information</h3>
        <p class="muted">Shown in the footer of every page.</p>
        <?php render_errors($errors['site']); ?>
        <form method="post" action="admin-settings.php" class="form-grid">
            <?= csrf_field() ?><input type="hidden" name="form" value="site">
            <?= f_input('Site name *', 'site_name', 'text', $site, 'required maxlength="100"') ?>
            <?= f_input('Tagline *', 'site_tagline', 'text', $site, 'required maxlength="150"') ?>
            <?= f_input('Contact email *', 'contact_email', 'email', $site, 'required maxlength="150"') ?>
            <?= f_input('Contact phone *', 'contact_phone', 'text', $site, 'required maxlength="30"') ?>
            <?= f_input('Address *', 'contact_address', 'text', $site, 'required maxlength="200"') ?>
            <?= f_input('Footer text *', 'footer_text', 'text', $site, 'required maxlength="200"') ?>
            <div class="fg full form-actions"><button class="btn" type="submit">Save Website Information</button></div>
        </form>
    </div>

    <div class="section-head"><h2>Recent Admin Logins</h2></div>
    <div class="table-wrap">
        <table style="min-width:420px"><thead><tr><th>Date &amp; Time</th><th>Result</th><th>IP</th></tr></thead><tbody>
<?php foreach ($history as $h): ?>
            <tr><td><?= e(fmt_datetime($h['created_at'])) ?></td>
                <td><?= $h['status'] === 'success' ? '<span class="badge badge-approved">Success</span>' : '<span class="badge badge-rejected">Failed</span>' ?></td>
                <td><?= e($h['ip_address']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$history): ?><tr><td colspan="3" class="empty">No admin logins recorded yet.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
<?php main_close(); render_footer(); ?>
