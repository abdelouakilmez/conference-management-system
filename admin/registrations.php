<?php
/*
 * admin/registrations.php — Registrations list
 * Search / filter (text, status, category, session), quick status change,
 * deletion, link to the edit page and CSV export.
 * After a rejection or a deletion, the waiting list is promoted automatically.
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

/* -------------------- Actions (POST) -------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = 'registrations.php' . (!empty($_POST['return']) ? '?' . preg_replace('/[^\w=&%+\-.]/', '', $_POST['return']) : '');

    if (!verify_csrf()) {
        flash('danger', 'Session expired, please try again.');
        redirect($back);
    }
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $stmt = db()->prepare('SELECT * FROM inscriptions WHERE id = ?');
    $stmt->execute([$id]);
    $registration = $stmt->fetch();
    if (!$registration) {
        flash('warning', 'Registration not found.');
        redirect($back);
    }
    $name = $registration['first_name'] . ' ' . $registration['last_name'];

    if ($action === 'status') {
        $newStatus = (string) ($_POST['status'] ?? '');
        // Capacity and waiting-list rules (includes/conference.php)
        $statusError = status_change_error($registration['status'], $newStatus);
        if ($statusError) {
            flash('danger', $statusError);
            redirect($back);
        }

        db()->prepare('UPDATE inscriptions SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
        // A registration moved to the waiting list on purpose is not promoted back at once
        $movedToWaitlist = $newStatus === 'waitlist' && $registration['status'] !== 'waitlist';
        $promoted = promote_waitlist($movedToWaitlist ? $id : null);
        flash('success', $name . ' is now "' . STATUS_LABELS[$newStatus] . '".' . ($promoted ? " $promoted registration(s) promoted from the waiting list." : ''));
        redirect($back);
    }

    if ($action === 'delete') {
        db()->prepare('DELETE FROM inscriptions WHERE id = ?')->execute([$id]); // chosen sessions removed by CASCADE
        delete_upload($registration['certificate_path']);
        $promoted = promote_waitlist();
        flash('success', 'Registration of ' . $name . ' deleted.' . ($promoted ? " $promoted registration(s) promoted from the waiting list." : ''));
        redirect($back);
    }
}

/* -------------------- List with filters (GET) -------------------- */
$filters = [
    'q'        => trim((string) ($_GET['q'] ?? '')),
    'status'   => (string) ($_GET['status'] ?? ''),
    'category' => (string) ($_GET['category'] ?? ''),
    'session'  => (string) ($_GET['session'] ?? ''),
];
[$whereSql, $params] = registration_filters($filters);

$stmt = db()->prepare(
    "SELECT i.*, GROUP_CONCAT(p.title ORDER BY p.day_number, p.start_time SEPARATOR '||') AS sessions
     FROM inscriptions i
     LEFT JOIN inscription_sessions s ON s.inscription_id = i.id
     LEFT JOIN programme p ON p.id = s.programme_id
     $whereSql
     GROUP BY i.id
     ORDER BY i.created_at DESC, i.id DESC"
);
$stmt->execute($params);
$registrations = $stmt->fetchAll();

$sessions = db()->query("SELECT id, day_number, start_time, title FROM programme WHERE session_type <> 'break' ORDER BY day_number, start_time")->fetchAll();
$counts = registration_counts();
$remaining = remaining_places();
$queryString = http_build_query(array_filter($filters, 'strlen'));

$pageTitle = 'Registrations';
$pageSubtitle = $counts['total'] . ' registrations · ' . ($remaining === null ? 'no capacity limit' : $remaining . ' remaining places');
$activeAdmin = 'registrations';
$headerAction = '<a href="export.php' . ($queryString ? '?' . e($queryString) : '') . '" class="btn btn-outline-forest"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>';
require __DIR__ . '/../includes/admin_header.php';
?>

<!-- Filters -->
<form method="get" action="registrations.php" class="panel filter-bar">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small" for="q">Search</label>
            <input class="form-control" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, e-mail, institution, NX-00001…">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All (<?= $counts['total'] ?>)</option>
                <?php foreach (STATUS_LABELS as $value => $label): ?>
                    <option value="<?= $value ?>"<?= $filters['status'] === $value ? ' selected' : '' ?>><?= $label ?> (<?= $counts[$value] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="category">Category</label>
            <select class="form-select" id="category" name="category">
                <option value="">All</option>
                <?php foreach (CATEGORY_LABELS as $value => $label): ?>
                    <option value="<?= $value ?>"<?= $filters['category'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small" for="session">Session</label>
            <select class="form-select" id="session" name="session">
                <option value="">All</option>
                <?php foreach ($sessions as $session): ?>
                    <option value="<?= (int) $session['id'] ?>"<?= $filters['session'] === (string) $session['id'] ? ' selected' : '' ?>>D<?= (int) $session['day_number'] ?> <?= e(format_time($session['start_time'])) ?> · <?= e(mb_strimwidth($session['title'], 0, 40, '…')) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Filter</button>
            <?php if ($queryString): ?><a class="btn btn-outline-forest" href="registrations.php" title="Reset filters" aria-label="Reset filters"><i class="bi bi-x-lg"></i></a><?php endif; ?>
        </div>
    </div>
</form>

<div class="panel">
    <h2 class="panel-title"><?= count($registrations) ?> result<?= count($registrations) === 1 ? '' : 's' ?></h2>
    <?php if ($registrations): ?>
        <div class="table-responsive">
            <table class="table admin-table">
                <thead>
                    <tr><th>Ref.</th><th>Participant</th><th>Category</th><th>Desired sessions</th><th>Registered</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($registrations as $row): ?>
                    <?php $chosen = $row['sessions'] ? explode('||', $row['sessions']) : []; ?>
                    <tr>
                        <td class="text-nowrap"><?= sprintf('NX-%05d', $row['id']) ?></td>
                        <td>
                            <strong><?= e($row['first_name'] . ' ' . $row['last_name']) ?></strong><br>
                            <small class="text-muted-nexus"><?= e($row['email']) ?> · <?= e($row['phone']) ?></small><br>
                            <small class="text-muted-nexus"><i class="bi bi-building"></i> <?= e($row['organization']) ?></small>
                        </td>
                        <td>
                            <?= e(CATEGORY_LABELS[$row['category']]) ?>
                            <?php if ($row['certificate_path']): ?>
                                <br><a class="small" href="certificate.php?id=<?= (int) $row['id'] ?>" target="_blank"><i class="bi bi-paperclip"></i>Certificate</a>
                            <?php endif; ?>
                        </td>
                        <td style="min-width:200px">
                            <?php if ($chosen): ?>
                                <small><?= e(implode(', ', array_slice($chosen, 0, 2))) ?><?= count($chosen) > 2 ? ' <span class="text-muted-nexus">+' . (count($chosen) - 2) . ' more</span>' : '' ?></small>
                            <?php else: ?><small class="text-muted-nexus">—</small><?php endif; ?>
                        </td>
                        <td class="text-nowrap"><small><?= e(date('d/m/Y H:i', strtotime($row['created_at']))) ?></small></td>
                        <td>
                            <form method="post" action="registrations.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <input type="hidden" name="return" value="<?= e($queryString) ?>">
                                <label class="visually-hidden" for="status<?= (int) $row['id'] ?>">Status</label>
                                <select class="form-select status-select js-status-select status-<?= e($row['status']) ?>" id="status<?= (int) $row['id'] ?>" name="status">
                                    <?php foreach (STATUS_LABELS as $value => $label): ?>
                                        <option value="<?= $value ?>"<?= $row['status'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <noscript><button class="btn btn-sm btn-primary mt-1">Save</button></noscript>
                            </form>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-forest btn-icon" href="registration-edit.php?id=<?= (int) $row['id'] ?>" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="registrations.php" class="d-inline js-confirm" data-confirm="Delete the registration of <?= e($row['first_name'] . ' ' . $row['last_name']) ?>? This cannot be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <input type="hidden" name="return" value="<?= e($queryString) ?>">
                                <button class="btn btn-sm btn-outline-danger btn-icon" title="Delete" aria-label="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state"><i class="bi bi-search"></i><h3>No registrations found</h3><p class="mb-0"><?= $queryString ? 'Try other filters.' : 'Registrations will appear here.' ?></p></div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
