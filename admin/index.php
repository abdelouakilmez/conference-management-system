<?php
/*
 * admin/index.php — Statistics dashboard   (Abdallah — Registration & Administration)
 * Every number is calculated from the database.
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

$conf = get_conference();
$counts = registration_counts();
$remaining = remaining_places($conf);

$latest = db()->query('SELECT id, first_name, last_name, email, category, status, created_at
                       FROM inscriptions ORDER BY created_at DESC, id DESC LIMIT 6')->fetchAll();

$byCategory = ['student' => 0, 'professional' => 0, 'academic' => 0];
foreach (db()->query('SELECT category, COUNT(*) AS total FROM inscriptions GROUP BY category') as $row) {
    $byCategory[$row['category']] = (int) $row['total'];
}

$popularSessions = db()->query(
    "SELECT p.title, p.day_number, p.start_time, COUNT(i.id) AS total
     FROM programme p
     LEFT JOIN inscription_sessions s ON s.programme_id = p.id
     LEFT JOIN inscriptions i ON i.id = s.inscription_id AND i.status <> 'rejected'
     WHERE p.session_type <> 'break'
     GROUP BY p.id
     ORDER BY total DESC, p.day_number, p.start_time
     LIMIT 5"
)->fetchAll();

$unread = (int) db()->query('SELECT COUNT(*) FROM messages_contact WHERE is_read = 0')->fetchColumn();
$speakerCount = (int) db()->query('SELECT COUNT(*) FROM intervenants')->fetchColumn();
$sessionCount = (int) db()->query('SELECT COUNT(*) FROM programme')->fetchColumn();

function percent(int $part, int $total): float
{
    return $total > 0 ? round(100 * $part / $total, 1) : 0;
}

$pageTitle = 'Dashboard';
$pageSubtitle = 'Overview of ' . $conf['title'] . ' — ' . conference_dates_label($conf);
$activeAdmin = 'dashboard';
$headerAction = '<a href="export.php" class="btn btn-outline-forest"><i class="bi bi-download me-1"></i>Export CSV</a>';
require __DIR__ . '/../includes/admin_header.php';
?>

<!-- KPIs -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-2">
        <div class="kpi kpi-dark">
            <span class="kpi-icon"><i class="bi bi-people"></i></span>
            <div class="kpi-value"><?= $counts['total'] ?></div>
            <div class="kpi-label">Total registrations</div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="kpi">
            <span class="kpi-icon"><i class="bi bi-check2-circle"></i></span>
            <div class="kpi-value"><?= $counts['confirmed'] ?></div>
            <div class="kpi-label">Confirmed</div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="kpi kpi-pending">
            <span class="kpi-icon"><i class="bi bi-hourglass-split"></i></span>
            <div class="kpi-value"><?= $counts['pending'] ?></div>
            <div class="kpi-label">Pending</div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="kpi kpi-rejected">
            <span class="kpi-icon"><i class="bi bi-x-circle"></i></span>
            <div class="kpi-value"><?= $counts['rejected'] ?></div>
            <div class="kpi-label">Rejected</div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="kpi">
            <span class="kpi-icon"><i class="bi bi-door-open"></i></span>
            <div class="kpi-value"><?= $remaining === null ? '∞' : $remaining ?></div>
            <div class="kpi-label">Remaining places<?= $remaining === null ? ' (no limit set)' : ' / ' . (int) $conf['capacity'] ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="kpi">
            <span class="kpi-icon"><i class="bi bi-list-ol"></i></span>
            <div class="kpi-value"><?= $counts['waitlist'] ?></div>
            <div class="kpi-label">Waiting list</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <!-- Latest registrations -->
        <div class="panel">
            <h2 class="panel-title">Latest registrations <a href="registrations.php" class="btn btn-sm btn-outline-forest">See all</a></h2>
            <?php if ($latest): ?>
                <div class="table-responsive">
                    <table class="table admin-table">
                        <thead><tr><th>Ref.</th><th>Participant</th><th>Category</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php foreach ($latest as $row): ?>
                            <tr>
                                <td><a href="registration-edit.php?id=<?= (int) $row['id'] ?>"><?= sprintf('NX-%05d', $row['id']) ?></a></td>
                                <td><strong><?= e($row['first_name'] . ' ' . $row['last_name']) ?></strong><br><small class="text-muted-nexus"><?= e($row['email']) ?></small></td>
                                <td><?= e(CATEGORY_LABELS[$row['category']]) ?></td>
                                <td><?= status_badge($row['status']) ?></td>
                                <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($row['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted-nexus mb-0">No registrations yet. They will appear here as soon as visitors register.</p>
            <?php endif; ?>
        </div>

        <!-- Popular sessions -->
        <div class="panel">
            <h2 class="panel-title">Most requested sessions</h2>
            <?php $maxSession = 1; foreach ($popularSessions as $s) { $maxSession = max($maxSession, (int) $s['total']); } ?>
            <?php foreach ($popularSessions as $session): ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span><strong>Day <?= (int) $session['day_number'] ?> · <?= e(format_time($session['start_time'])) ?></strong> — <?= e($session['title']) ?></span>
                        <span class="text-muted-nexus"><?= (int) $session['total'] ?></span>
                    </div>
                    <div class="progress" style="height:8px">
                        <div class="progress-bar" style="width: <?= percent((int) $session['total'], $maxSession) ?>%; background: var(--emerald)"></div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$popularSessions): ?><p class="text-muted-nexus mb-0">No sessions in the program yet.</p><?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <!-- Status distribution -->
        <div class="panel">
            <h2 class="panel-title">Registration status</h2>
            <div class="status-bar" role="img" aria-label="Distribution of registration statuses">
                <?php foreach (['confirmed', 'pending', 'rejected', 'waitlist'] as $status): ?>
                    <span class="s-<?= $status ?>" style="width: <?= percent($counts[$status], $counts['total']) ?>%"></span>
                <?php endforeach; ?>
            </div>
            <div class="legend">
                <span><i style="background:var(--emerald)"></i>Confirmed <?= percent($counts['confirmed'], $counts['total']) ?>%</span>
                <span><i style="background:var(--copper)"></i>Pending <?= percent($counts['pending'], $counts['total']) ?>%</span>
                <span><i style="background:#D07359"></i>Rejected <?= percent($counts['rejected'], $counts['total']) ?>%</span>
                <span><i style="background:#8CA3AD"></i>Waiting <?= percent($counts['waitlist'], $counts['total']) ?>%</span>
            </div>
            <?php if ($remaining !== null): ?>
                <hr>
                <p class="small text-muted-nexus mb-1">Capacity used (confirmed + pending)</p>
                <?php $used = (int) $conf['capacity'] - $remaining; ?>
                <div class="progress" style="height:10px"><div class="progress-bar" style="width: <?= percent($used, (int) $conf['capacity']) ?>%; background: var(--forest)"></div></div>
                <p class="small mt-1 mb-0"><strong><?= $used ?></strong> / <?= (int) $conf['capacity'] ?> places</p>
            <?php endif; ?>
        </div>

        <!-- Categories -->
        <div class="panel">
            <h2 class="panel-title">By category</h2>
            <?php foreach ($byCategory as $category => $total): ?>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span><?= e(CATEGORY_LABELS[$category]) ?></span>
                    <strong><?= $total ?></strong>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Shortcuts -->
        <div class="panel">
            <h2 class="panel-title">Content</h2>
            <div class="d-grid gap-2">
                <a href="messages.php" class="btn btn-outline-forest text-start"><i class="bi bi-envelope me-2"></i><?= $unread ?> unread message<?= $unread === 1 ? '' : 's' ?></a>
                <a href="program.php" class="btn btn-outline-forest text-start"><i class="bi bi-calendar3 me-2"></i><?= $sessionCount ?> program sessions</a>
                <a href="speakers.php" class="btn btn-outline-forest text-start"><i class="bi bi-mic me-2"></i><?= $speakerCount ?> speakers</a>
                <a href="conference.php" class="btn btn-outline-forest text-start"><i class="bi bi-pencil-square me-2"></i>Edit conference information</a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
