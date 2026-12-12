<?php
/*
 * admin/program.php — Program management
 * Add / edit / delete sessions: day, start and end time, title, type,
 * room, speaker (from the speakers list) and an optional description.
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

$conf = get_conference();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Session expired, please try again.');
        redirect('program.php');
    }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    // ---- Delete ----
    if ($action === 'delete') {
        $stmt = db()->prepare('DELETE FROM programme WHERE id = ?'); // participants' choices are removed by the FK (CASCADE)
        $stmt->execute([$id]);
        flash($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Session deleted.' : 'Session not found.');
        redirect('program.php');
    }

    // ---- Add or update ----
    if ($action === 'save') {
        $data = [
            'day_number'   => (int) ($_POST['day_number'] ?? 0),
            'start_time'   => post('start_time', 5),
            'end_time'     => post('end_time', 5),
            'title'        => post('title', 200),
            'description'  => post('description', 1000),
            'session_type' => post('session_type', 20),
            'room'         => post('room', 100),
            'speaker_id'   => (int) ($_POST['speaker_id'] ?? 0),
        ];

        if ($data['day_number'] < 1 || $data['day_number'] > 14) {
            $errors['day_number'] = 'The day must be between 1 and 14.';
        }
        $timeRule = '/^([01][0-9]|2[0-3]):[0-5][0-9]$/';
        if (!preg_match($timeRule, $data['start_time'])) {
            $errors['start_time'] = 'Invalid start time (HH:MM).';
        }
        if (!preg_match($timeRule, $data['end_time'])) {
            $errors['end_time'] = 'Invalid end time (HH:MM).';
        } elseif (!isset($errors['start_time']) && $data['end_time'] <= $data['start_time']) {
            $errors['end_time'] = 'The session must end after it starts.';
        }
        if (mb_strlen($data['title']) < 3) {
            $errors['title'] = 'Please enter the session title.';
        }
        if (!array_key_exists($data['session_type'], SESSION_TYPES)) {
            $errors['session_type'] = 'Please choose a session type.';
        }
        if ($data['room'] === '') {
            $data['room'] = TBA;
        }
        if ($data['speaker_id']) {
            $check = db()->prepare('SELECT COUNT(*) FROM intervenants WHERE id = ?');
            $check->execute([$data['speaker_id']]);
            if (!$check->fetchColumn()) {
                $errors['speaker_id'] = 'This speaker does not exist.';
            }
        }

        if (!$errors) {
            $params = [
                $data['day_number'], $data['start_time'] . ':00', $data['end_time'] . ':00', $data['title'],
                $data['description'] ?: null, $data['session_type'], $data['room'], $data['speaker_id'] ?: null,
            ];
            if ($id) {
                $params[] = $id;
                db()->prepare('UPDATE programme SET day_number = ?, start_time = ?, end_time = ?, title = ?, description = ?, session_type = ?, room = ?, speaker_id = ? WHERE id = ?')
                    ->execute($params);
                flash('success', 'Session updated.');
            } else {
                db()->prepare('INSERT INTO programme (day_number, start_time, end_time, title, description, session_type, room, speaker_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute($params);
                flash('success', 'Session added.');
            }
            redirect('program.php');
        }
        $editing = $data + ['id' => $id];
    }
}

$program = get_program_by_day();
$speakers = db()->query('SELECT id, full_name FROM intervenants ORDER BY full_name')->fetchAll();

// Number of participants who selected each session
$interest = [];
foreach (db()->query("SELECT s.programme_id, COUNT(*) AS total FROM inscription_sessions s
                      JOIN inscriptions i ON i.id = s.inscription_id AND i.status <> 'rejected'
                      GROUP BY s.programme_id") as $row) {
    $interest[$row['programme_id']] = (int) $row['total'];
}

if (!isset($editing)) {
    $editing = null;
    if (isset($_GET['edit'])) {
        $stmt = db()->prepare('SELECT * FROM programme WHERE id = ?');
        $stmt->execute([(int) $_GET['edit']]);
        $editing = $stmt->fetch() ?: null;
        if ($editing) {
            $editing['start_time'] = format_time($editing['start_time']);
            $editing['end_time'] = format_time($editing['end_time']);
        }
    }
}
$showForm = $editing !== null || isset($_GET['add']) || $errors;

$pageTitle = 'Program';
$pageSubtitle = 'Sessions shown on the "Program" page and offered in the registration form.';
$activeAdmin = 'program';
$headerAction = '<a href="program.php?add=1#sessionForm" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add a session</a>';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
    <div class="<?= $showForm ? 'col-xl-7' : 'col-12' ?>">
        <?php if (!$program): ?>
            <div class="panel"><div class="empty-state"><i class="bi bi-calendar3"></i><h3>No sessions yet</h3>
                <a href="program.php?add=1#sessionForm" class="btn btn-primary mt-2">Add the first session</a></div></div>
        <?php endif; ?>

        <?php foreach ($program as $day => $sessions): ?>
            <div class="panel">
                <h2 class="panel-title"><?= e(day_label($day, $conf)) ?> <small class="text-muted-nexus fw-normal fs-6"><?= count($sessions) ?> sessions</small></h2>
                <div class="table-responsive">
                    <table class="table admin-table">
                        <thead><tr><th>Time</th><th>Session</th><th>Speaker</th><th>Room</th><th title="Participants interested">Interest</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($sessions as $session): ?>
                            <tr>
                                <td class="text-nowrap fw-semibold"><?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?></td>
                                <td><span class="type-badge <?= e($session['session_type']) ?> mb-1"><?= e(SESSION_TYPES[$session['session_type']]) ?></span><br><?= e($session['title']) ?></td>
                                <td><?= $session['session_type'] === 'break' ? '—' : e($session['speaker_name'] ?? TBA) ?></td>
                                <td><?= e($session['room']) ?></td>
                                <td><?= $interest[$session['id']] ?? 0 ?></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-forest btn-icon" href="program.php?edit=<?= (int) $session['id'] ?>#sessionForm" title="Edit" aria-label="Edit <?= e($session['title']) ?>"><i class="bi bi-pencil"></i></a>
                                    <form method="post" action="program.php" class="d-inline js-confirm" data-confirm="Delete the session &quot;<?= e($session['title']) ?>&quot;? Participants who chose it will lose this choice.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $session['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger btn-icon" title="Delete" aria-label="Delete <?= e($session['title']) ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($showForm): ?>
    <div class="col-xl-5">
        <div class="panel" id="sessionForm">
            <h2 class="panel-title"><?= !empty($editing['id']) ? 'Edit session' : 'New session' ?> <a href="program.php" class="btn btn-sm btn-link">Cancel</a></h2>
            <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

            <form method="post" action="program.php" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

                <div class="mb-3">
                    <label class="form-label" for="title">Session title</label>
                    <input class="form-control" id="title" name="title" value="<?= e($editing['title'] ?? '') ?>" required minlength="3" maxlength="200">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-4">
                        <label class="form-label" for="day_number">Day</label>
                        <input class="form-control" type="number" id="day_number" name="day_number" value="<?= (int) ($editing['day_number'] ?? 1) ?>" min="1" max="14" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label" for="start_time">Start</label>
                        <input class="form-control" type="time" id="start_time" name="start_time" value="<?= e($editing['start_time'] ?? '09:00') ?>" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label" for="end_time">End</label>
                        <input class="form-control" type="time" id="end_time" name="end_time" value="<?= e($editing['end_time'] ?? '10:00') ?>" required>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="session_type">Type</label>
                        <select class="form-select" id="session_type" name="session_type" required>
                            <?php foreach (SESSION_TYPES as $value => $label): ?>
                                <option value="<?= $value ?>"<?= ($editing['session_type'] ?? 'talk') === $value ? ' selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="room">Room</label>
                        <input class="form-control" id="room" name="room" value="<?= e($editing['room'] ?? TBA) ?>" maxlength="100">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="speaker_id">Speaker</label>
                    <select class="form-select" id="speaker_id" name="speaker_id">
                        <option value="0">To Be Announced</option>
                        <?php foreach ($speakers as $speaker): ?>
                            <option value="<?= (int) $speaker['id'] ?>"<?= (int) ($editing['speaker_id'] ?? 0) === (int) $speaker['id'] ? ' selected' : '' ?>><?= e($speaker['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Speakers are managed on the <a href="speakers.php">Speakers</a> page.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="description">Description (optional)</label>
                    <textarea class="form-control" id="description" name="description" rows="3" maxlength="1000"><?= e($editing['description'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i><?= !empty($editing['id']) ? 'Save changes' : 'Add the session' ?></button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
