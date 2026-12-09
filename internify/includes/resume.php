<?php
// includes/resume.php - secure resume upload / lookup helpers
require_once __DIR__ . '/functions.php';

// Allowed types: extension => [display name, MIME types that PHP's fileinfo may report]
const RESUME_TYPES = [
    'pdf'  => ['PDF',  ['application/pdf']],
    'doc'  => ['DOC',  ['application/msword', 'application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2']],
    'docx' => ['DOCX', ['application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/zip', 'application/x-zip-compressed', 'application/octet-stream']],
];

// MIME type we send when the file is downloaded (chosen by extension, never taken from the user).
const RESUME_DOWNLOAD_MIME = [
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];

function resume_dir(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'resumes';
}

// Full path of a stored file. basename() makes path tricks like ../../ impossible.
function resume_path(string $storedName): string
{
    return resume_dir() . DIRECTORY_SEPARATOR . basename($storedName);
}

function resume_get(mysqli $conn, int $studentId): ?array
{
    return db_one($conn, 'SELECT id, student_id, original_name, stored_name, file_ext, mime_type, file_size, uploaded_at, updated_at
                          FROM student_resumes WHERE student_id = ?', 'i', [$studentId]);
}

// Checks the first bytes of the file ("magic bytes") against the claimed extension.
function resume_magic_ok(string $ext, string $head): bool
{
    switch ($ext) {
        case 'pdf':
            return strncmp($head, '%PDF', 4) === 0;
        case 'doc':
            return strncmp($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", 8) === 0;
        case 'docx':
            return strncmp($head, 'PK', 2) === 0;
    }
    return false;
}

/*
 * Validates and stores an uploaded resume for a student (replaces the old one).
 * Returns NULL on success or an error message (string) on failure.
 */
function resume_save_upload(mysqli $conn, int $studentId, array $file): ?string
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return 'Invalid upload. Please try again.';
    }
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return 'Please choose a resume file to upload.';
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'The file is too large. Maximum size is ' . human_size(RESUME_MAX_BYTES) . '.';
        default:
            return 'The upload failed. Please try again.';
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return 'Invalid upload. Please try again.';
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0) {
        return 'The file is empty.';
    }
    if ($size > RESUME_MAX_BYTES) {
        return 'The file is too large. Maximum size is ' . human_size(RESUME_MAX_BYTES) . '.';
    }

    // 1) extension whitelist (executables such as .php .exe .js are simply not on the list)
    $original = (string)($file['name'] ?? '');
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!isset(RESUME_TYPES[$ext])) {
        return 'Only PDF, DOC and DOCX files are allowed.';
    }

    // 2) magic bytes must match the extension
    $head = (string)file_get_contents($tmp, false, null, 0, 8);
    if (!resume_magic_ok($ext, $head)) {
        return 'This file does not look like a real ' . RESUME_TYPES[$ext][0] . ' document.';
    }

    // 3) MIME type reported by PHP must be one of the expected types for that extension
    $mime = '';
    if (class_exists('finfo')) {
        $fi = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$fi->file($tmp);
        if (!in_array($mime, RESUME_TYPES[$ext][1], true)) {
            return 'The file type (' . $mime . ') does not match a ' . RESUME_TYPES[$ext][0] . ' document.';
        }
    }
    if ($mime === '') {
        $mime = RESUME_DOWNLOAD_MIME[$ext];
    }

    // 4) a DOCX must really be a zip that contains word/document.xml
    if ($ext === 'docx' && class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($tmp) !== true || $zip->locateName('word/document.xml') === false) {
            return 'This file does not look like a real DOCX document.';
        }
        $zip->close();
    }

    // 5) store under a random name that we choose (the user's file name is never used on disk)
    $dir = resume_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return 'Server error: the upload folder could not be created.';
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($tmp, resume_path($stored))) {
        return 'Server error: the file could not be saved. Check folder permissions on uploads/resumes.';
    }

    // clean display name (shown on screen and used for the download file name)
    $display = preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($original));
    $display = mb_substr((string)$display, 0, 200);

    $old = resume_get($conn, $studentId);
    db_exec($conn, 'INSERT INTO student_resumes (student_id, original_name, stored_name, file_ext, mime_type, file_size)
                    VALUES (?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE original_name = VALUES(original_name), stored_name = VALUES(stored_name),
                        file_ext = VALUES(file_ext), mime_type = VALUES(mime_type), file_size = VALUES(file_size),
                        uploaded_at = CURRENT_TIMESTAMP',
            'issssi', [$studentId, $display, $stored, $ext, $mime, $size]);

    // remove the replaced file from disk
    if ($old && is_file(resume_path($old['stored_name']))) {
        @unlink(resume_path($old['stored_name']));
    }
    return null;
}

function resume_status_badge(bool $has): string
{
    return $has ? '<span class="badge badge-approved">Uploaded</span>' : '<span class="badge badge-rejected">Missing</span>';
}
