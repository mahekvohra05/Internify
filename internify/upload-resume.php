<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/resume.php';

$student = require_student($conn);
$sid = (int)$student['id'];
$errors = [];

if (is_post()) {
    // If the file is bigger than PHP's post_max_size, PHP drops the whole form (including the CSRF token).
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = 'The file is too large. Maximum size is ' . human_size(RESUME_MAX_BYTES) . '.';
    } elseif (!csrf_check()) {
        $errors[] = 'Security check failed. Please reload the page and try again.';
    } else {
        $err = resume_save_upload($conn, $sid, $_FILES['resume'] ?? []);
        if ($err === null) {
            flash_set('success', 'Your resume was uploaded successfully.');
            redirect('upload-resume.php');
        }
        $errors[] = $err;
    }
}

$resume = resume_get($conn, $sid);

render_header('My Resume');
page_banner('Student portal', 'My Resume', 'Upload a PDF, DOC or DOCX resume (max ' . human_size(RESUME_MAX_BYTES) . ').');
main_open();
?>
    <div class="profile-grid">
        <div class="card static">
            <h3>Current Resume</h3>
<?php if ($resume): ?>
            <ul class="info-list">
                <li><span>Status</span><b><?= resume_status_badge(true) ?></b></li>
                <li><span>File name</span><b><?= e($resume['original_name']) ?></b></li>
                <li><span>Type</span><b><?= e(strtoupper($resume['file_ext'])) ?></b></li>
                <li><span>Size</span><b><?= e(human_size((int)$resume['file_size'])) ?></b></li>
                <li><span>Uploaded on</span><b><?= e(fmt_datetime($resume['uploaded_at'])) ?></b></li>
            </ul>
            <div class="actions" style="margin-top:18px">
<?php if ($resume['file_ext'] === 'pdf'): ?>
                <a class="btn sm light" href="resume-download.php?view=1" target="_blank" rel="noopener">View</a>
<?php endif; ?>
                <a class="btn sm" href="resume-download.php">Download</a>
            </div>
<?php else: ?>
            <p><?= resume_status_badge(false) ?></p>
            <p class="muted">No resume uploaded yet.</p>
<?php endif; ?>
        </div>
        <div class="card static">
            <h3><?= $resume ? 'Replace Resume' : 'Upload Resume' ?></h3>
            <?php render_errors($errors); ?>
            <form method="post" action="upload-resume.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int)RESUME_MAX_BYTES ?>">
                <div class="fg"><label for="resume" style="font-weight:700;font-size:13px">Choose file (PDF, DOC, DOCX)</label>
                    <input type="file" id="resume" name="resume" accept=".pdf,.doc,.docx" required style="width:100%;margin-top:7px"></div>
                <button class="btn" style="margin-top:18px" type="submit"><?= $resume ? 'Replace Resume' : 'Upload Resume' ?></button>
            </form>
            <p class="hint-box">🔒 Your resume is private. Only you and the platform administrator can open it.</p>
        </div>
    </div>
<?php main_close(); render_footer(); ?>
