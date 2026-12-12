<?php
/*
 * functions.php — small helper functions shared by every page:
 * output escaping, input cleaning, CSRF protection, flash messages,
 * authentication and secure file uploads.
 */

/* ------------------------------------------------------------------
 * Output & input
 * ------------------------------------------------------------------ */

/** Escape a value before printing it in HTML (XSS protection). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Clean a free-text field received from a form: trim and remove HTML tags. */
function clean_text($value, int $maxLength = 255): string
{
    $value = trim(strip_tags((string) $value));
    // collapse repeated spaces/tabs (keep line breaks for long texts)
    $value = preg_replace('/[ \t]+/', ' ', $value);
    return mb_substr($value, 0, $maxLength);
}

/** Read a POST value as cleaned text. */
function post(string $key, int $maxLength = 255): string
{
    return clean_text($_POST[$key] ?? '', $maxLength);
}

/**
 * True when a POST request was bigger than PHP's post_max_size.
 * In that case PHP throws away the whole form ($_POST and $_FILES are empty),
 * so the page must not answer "session expired": the real problem is the size.
 */
function post_too_large(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && empty($_POST) && empty($_FILES)
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 150;
}

/** Phone: digits, spaces, dashes, parentheses and an optional leading +, 8 to 20 characters. */
function is_valid_phone(string $phone): bool
{
    return (bool) preg_match('/^\+?[0-9 ()\-]{8,20}$/', $phone);
}

/** Only http(s) links are accepted (blocks "javascript:" links). */
function is_valid_url(string $url): bool
{
    return filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url);
}

/**
 * Read a date written in one of the given formats, or return null.
 * The date is formatted back and compared with the input, so impossible
 * dates (2027-02-31, 25:00) are refused instead of being "corrected".
 */
function strict_date(string $value, array $formats): ?DateTime
{
    foreach ($formats as $format) {
        $date = DateTime::createFromFormat('!' . $format, $value);
        if ($date && $date->format($format) === $value) {
            return $date;
        }
    }
    return null;
}

/** Split a multi-line text (one item per line) into an array. */
function lines_to_array(?string $text): array
{
    $lines = preg_split('/\r\n|\r|\n/', (string) $text);
    return array_values(array_filter(array_map('trim', $lines), 'strlen'));
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ------------------------------------------------------------------
 * Flash messages (shown once on the next page)
 * ------------------------------------------------------------------ */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function show_flash(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $item) {
        $type = in_array($item['type'], ['success', 'danger', 'warning', 'info'], true) ? $item['type'] : 'info';
        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
               . e($item['message'])
               . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ------------------------------------------------------------------
 * CSRF protection: every POST form contains a secret token that
 * is also stored in the session. A forged request from another
 * website cannot know this token.
 * ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}

/* ------------------------------------------------------------------
 * Authentication (organizer area)
 * ------------------------------------------------------------------ */

function is_logged_in(): bool
{
    return !empty($_SESSION['organizer_id']);
}

/**
 * Put this at the top of every admin page.
 * The session only proves that the organizer logged in earlier, so the
 * database is checked again on every request: an account that was deleted
 * or whose dashboard access was removed is logged out immediately.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Please log in to access the organizer area.');
        redirect(url('login.php'));
    }

    $stmt = db()->prepare('SELECT full_name FROM organisateurs WHERE id = ? AND password_hash IS NOT NULL');
    $stmt->execute([(int) $_SESSION['organizer_id']]);
    $name = $stmt->fetchColumn();

    if ($name === false) {
        unset($_SESSION['organizer_id'], $_SESSION['organizer_name']);
        flash('warning', 'Your organizer access is no longer valid. Please log in again.');
        redirect(url('login.php'));
    }
    $_SESSION['organizer_name'] = $name; // keeps the name in the sidebar up to date
}

function current_organizer_name(): string
{
    return $_SESSION['organizer_name'] ?? 'Organizer';
}

/* ------------------------------------------------------------------
 * URLs — pages in /admin need "../" to reach the public files.
 * ------------------------------------------------------------------ */

function base_path(): string
{
    return defined('IN_ADMIN') ? '../' : '';
}

function url(string $path): string
{
    return base_path() . ltrim($path, '/');
}

/** URL of an uploaded photo, or a default image when there is none. */
function photo_url(?string $path): string
{
    if ($path && is_file(ROOT_PATH . '/' . $path)) {
        return url($path);
    }
    return url('assets/images/avatar-placeholder.svg');
}

/* ------------------------------------------------------------------
 * Secure file uploads
 * ------------------------------------------------------------------ */

/**
 * Validate and store an uploaded file.
 *
 * @param array  $file         one entry of $_FILES
 * @param array  $allowedMimes real MIME type => file extension to use
 * @param int    $maxSize      maximum size in bytes
 * @param string $folder       destination folder, relative to the project root
 * @param string $error        receives an error message when the upload is refused
 * @return string|null         stored path relative to the project root, or null
 */
function store_upload(array $file, array $allowedMimes, int $maxSize, string $folder, ?string &$error): ?string
{
    $error = null;

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = ($file['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($file['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE
            ? 'The file is too large.'
            : 'The file could not be uploaded.';
        return null;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        $error = 'Invalid upload.';
        return null;
    }
    if ($file['size'] > $maxSize) {
        $error = 'The file is too large (maximum ' . round($maxSize / 1024 / 1024) . ' MB).';
        return null;
    }

    // Check the REAL type of the file from its content, not its name
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        $error = 'File type not allowed.';
        return null;
    }
    // Images must really be images
    if (str_starts_with($mime, 'image/') && @getimagesize($file['tmp_name']) === false) {
        $error = 'The image file is damaged or invalid.';
        return null;
    }

    // Random file name: the visitor never chooses the name on our server
    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
    $relative = trim($folder, '/') . '/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], ROOT_PATH . '/' . $relative)) {
        $error = 'The file could not be saved on the server.';
        return null;
    }
    return $relative;
}

/** Upload helper for profile photos (team members and speakers). */
function store_photo(array $file, ?string &$error): ?string
{
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    return store_upload($file, $allowed, MAX_PHOTO_SIZE, 'uploads/photos', $error);
}

/** True when the form contains a file for this input. */
function has_upload(string $name): bool
{
    return isset($_FILES[$name]) && ($_FILES[$name]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

/** Delete a previously uploaded file (only inside /uploads). */
function delete_upload(?string $relative): void
{
    if ($relative && str_starts_with($relative, 'uploads/') && !str_contains($relative, '..')) {
        $full = ROOT_PATH . '/' . $relative;
        if (is_file($full)) {
            unlink($full);
        }
    }
}
