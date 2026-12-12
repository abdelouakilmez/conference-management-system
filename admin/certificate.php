<?php
/*
 * admin/certificate.php — sends a student's enrollment certificate to a
 * logged-in organizer. The uploads/certificates folder is blocked for the
 * public by .htaccess, so this script is the only way to open the files.
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

$stmt = db()->prepare('SELECT certificate_path, last_name, first_name FROM inscriptions WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$row = $stmt->fetch();

$path = $row['certificate_path'] ?? '';
$fullPath = ROOT_PATH . '/' . $path;

if (!$row || !$path || !str_starts_with($path, 'uploads/certificates/') || str_contains($path, '..') || !is_file($fullPath)) {
    http_response_code(404);
    exit('Certificate not found.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($fullPath);
$allowed = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
if (!in_array($mime, $allowed, true)) {
    http_response_code(415);
    exit('Unsupported file type.');
}

$downloadName = preg_replace('/[^A-Za-z0-9_-]/', '_', $row['last_name'] . '_' . $row['first_name']) . '_certificate.' . pathinfo($fullPath, PATHINFO_EXTENSION);

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: inline; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($fullPath);
