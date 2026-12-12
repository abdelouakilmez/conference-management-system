<?php
/*
 * admin/export.php — Bonus: export registrations as a CSV file
 * (opens in Excel / LibreOffice). Uses the same filters as the list.
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

[$whereSql, $params] = registration_filters($_GET);

$stmt = db()->prepare(
    "SELECT i.*, GROUP_CONCAT(p.title ORDER BY p.day_number, p.start_time SEPARATOR ' | ') AS sessions
     FROM inscriptions i
     LEFT JOIN inscription_sessions s ON s.inscription_id = i.id
     LEFT JOIN programme p ON p.id = s.programme_id
     $whereSql
     GROUP BY i.id
     ORDER BY i.created_at"
);
$stmt->execute($params);

/** Prevent "CSV injection": a cell starting with = + - @ could run a formula in Excel. */
function csv_safe(?string $value): string
{
    $value = (string) $value;
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="nexus-registrations-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accents correctly

fputcsv($out, ['Reference', 'Last name', 'First name', 'E-mail', 'Phone', 'Organization', 'Category', 'Status', 'Certificate', 'Desired sessions', 'Registered at'], ';');
while ($row = $stmt->fetch()) {
    fputcsv($out, [
        sprintf('NX-%05d', $row['id']),
        csv_safe($row['last_name']),
        csv_safe($row['first_name']),
        csv_safe($row['email']),
        csv_safe($row['phone']),
        csv_safe($row['organization']),
        CATEGORY_LABELS[$row['category']],
        STATUS_LABELS[$row['status']],
        $row['certificate_path'] ? 'Yes' : 'No',
        csv_safe($row['sessions']),
        $row['created_at'],
    ], ';');
}
fclose($out);
