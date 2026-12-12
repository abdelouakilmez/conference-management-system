<?php
/*
 * admin/speakers.php — Speakers management
 * Add / edit / delete speakers: name, affiliation, photo, biography, talk topic.
 * Deleting a speaker keeps their sessions (speaker becomes "To Be Announced").
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_too_large()) {
        flash('danger', 'The photo is too large (3 MB maximum). Nothing was saved.');
        redirect('speakers.php');
    }
    if (!verify_csrf()) {
        flash('danger', 'Session expired, please try again.');
        redirect('speakers.php');
    }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    // ---- Delete ----
    if ($action === 'delete') {
        $stmt = db()->prepare('SELECT photo FROM intervenants WHERE id = ?');
        $stmt->execute([$id]);
        $speaker = $stmt->fetch();
        if ($speaker) {
            db()->prepare('DELETE FROM intervenants WHERE id = ?')->execute([$id]); // FK sets programme.speaker_id to NULL
            delete_upload($speaker['photo']);
            flash('success', 'Speaker deleted. Their sessions are kept with the speaker "To Be Announced".');
        }
        redirect('speakers.php');
    }

    // ---- Add or update ----
    if ($action === 'save') {
        $data = [
            'full_name'     => post('full_name', 120),
            'affiliation'   => post('affiliation', 150),
            'talk_topic'    => post('talk_topic', 200),
            'bio'           => post('bio', 2000),
            'display_order' => (int) ($_POST['display_order'] ?? 0),
        ];

        $existing = null;
        if ($id) {
            $stmt = db()->prepare('SELECT * FROM intervenants WHERE id = ?');
            $stmt->execute([$id]);
            $existing = $stmt->fetch();
            if (!$existing) {
                flash('danger', 'This speaker does not exist any more.');
                redirect('speakers.php');
            }
        }

        if (mb_strlen($data['full_name']) < 2) {
            $errors['full_name'] = 'Please enter the speaker name.';
        }
        if (mb_strlen($data['talk_topic']) < 3) {
            $errors['talk_topic'] = 'Please enter the topic of the talk.';
        }
        if (mb_strlen($data['bio']) < 10) {
            $errors['bio'] = 'Please write a short biography (at least 10 characters).';
        }
        if ($data['display_order'] < 0 || $data['display_order'] > 999) {
            $errors['display_order'] = 'The order must be a number between 0 and 999.';
        }

        $photo = $existing['photo'] ?? null;
        $newPhoto = null;
        if (!$errors && has_upload('photo')) {
            $newPhoto = store_photo($_FILES['photo'], $uploadError);
            if ($newPhoto === null) {
                $errors['photo'] = $uploadError . ' (JPG, PNG or WebP, 3 MB max)';
            }
        }

        if (!$errors) {
            if ($newPhoto) {
                delete_upload($photo);
                $photo = $newPhoto;
            } elseif (isset($_POST['remove_photo'])) {
                delete_upload($photo);
                $photo = null;
            }

            $params = [$data['full_name'], $data['affiliation'] ?: null, $data['talk_topic'], $data['bio'], $photo, $data['display_order']];
            if ($id) {
                $params[] = $id;
                db()->prepare('UPDATE intervenants SET full_name = ?, affiliation = ?, talk_topic = ?, bio = ?, photo = ?, display_order = ? WHERE id = ?')
                    ->execute($params);
                flash('success', 'Speaker updated.');
            } else {
                db()->prepare('INSERT INTO intervenants (full_name, affiliation, talk_topic, bio, photo, display_order) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute($params);
                flash('success', 'Speaker added.');
            }
            redirect('speakers.php');
        }
        $editing = array_merge($existing ?? [], $data, ['id' => $id]);
    }
}

$speakers = db()->query(
    'SELECT i.*, COUNT(p.id) AS session_count
     FROM intervenants i LEFT JOIN programme p ON p.speaker_id = i.id
     GROUP BY i.id ORDER BY i.display_order, i.full_name'
)->fetchAll();

if (!isset($editing)) {
    $editing = null;
    if (isset($_GET['edit'])) {
        $stmt = db()->prepare('SELECT * FROM intervenants WHERE id = ?');
        $stmt->execute([(int) $_GET['edit']]);
        $editing = $stmt->fetch() ?: null;
    }
}
$showForm = $editing !== null || isset($_GET['add']) || $errors;

$pageTitle = 'Speakers';
$pageSubtitle = 'Speakers displayed on the "Speakers" page and linked to program sessions.';
$activeAdmin = 'speakers';
$headerAction = '<a href="speakers.php?add=1#speakerForm" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add a speaker</a>';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
    <div class="<?= $showForm ? 'col-xl-7' : 'col-12' ?>">
        <div class="panel">
            <h2 class="panel-title">Speakers (<?= count($speakers) ?>)</h2>
            <?php if ($speakers): ?>
                <div class="table-responsive">
                    <table class="table admin-table">
                        <thead><tr><th>Speaker</th><th>Talk topic</th><th>Sessions</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($speakers as $speaker): ?>
                            <tr>
                                <td>
                                    <div class="person">
                                        <img class="thumb" src="<?= e(photo_url($speaker['photo'])) ?>" alt="">
                                        <div><strong><?= e($speaker['full_name']) ?></strong><br><small class="text-muted-nexus"><?= e($speaker['affiliation'] ?? '') ?></small></div>
                                    </div>
                                </td>
                                <td><?= e($speaker['talk_topic']) ?></td>
                                <td><?= (int) $speaker['session_count'] ?></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-forest btn-icon" href="speakers.php?edit=<?= (int) $speaker['id'] ?>#speakerForm" title="Edit" aria-label="Edit <?= e($speaker['full_name']) ?>"><i class="bi bi-pencil"></i></a>
                                    <form method="post" action="speakers.php" class="d-inline js-confirm" data-confirm="Delete the speaker <?= e($speaker['full_name']) ?>? Their sessions will be kept.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $speaker['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger btn-icon" title="Delete" aria-label="Delete <?= e($speaker['full_name']) ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><i class="bi bi-mic"></i><h3>No speakers yet</h3><p class="mb-3">Add the first confirmed speaker.</p>
                    <a href="speakers.php?add=1#speakerForm" class="btn btn-primary">Add a speaker</a></div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($showForm): ?>
    <div class="col-xl-5">
        <div class="panel" id="speakerForm">
            <h2 class="panel-title"><?= !empty($editing['id']) ? 'Edit speaker' : 'New speaker' ?> <a href="speakers.php" class="btn btn-sm btn-link">Cancel</a></h2>
            <?php if ($errors): ?><div class="alert alert-danger">Please correct the highlighted fields.</div><?php endif; ?>

            <form method="post" action="speakers.php" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

                <div class="d-flex gap-3 align-items-center mb-3">
                    <img id="photoPreview" class="photo-preview" src="<?= e(photo_url($editing['photo'] ?? null)) ?>" alt="Photo preview">
                    <div class="flex-grow-1">
                        <label class="form-label" for="photo">Photo</label>
                        <input class="form-control<?= isset($errors['photo']) ? ' is-invalid' : '' ?>" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="#photoPreview">
                        <div class="form-text">JPG, PNG or WebP, 3 MB max.</div>
                        <?php if (isset($errors['photo'])): ?><div class="invalid-feedback"><?= e($errors['photo']) ?></div><?php endif; ?>
                        <?php if (!empty($editing['photo'])): ?>
                            <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo"><label class="form-check-label small" for="remove_photo">Remove the current photo</label></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-8">
                        <label class="form-label" for="full_name">Full name</label>
                        <input class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($editing['full_name'] ?? '') ?>" required maxlength="120">
                        <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="display_order">Order</label>
                        <input class="form-control<?= isset($errors['display_order']) ? ' is-invalid' : '' ?>" type="number" id="display_order" name="display_order" value="<?= (int) ($editing['display_order'] ?? count($speakers) + 1) ?>" min="0" max="999">
                        <?php if (isset($errors['display_order'])): ?><div class="invalid-feedback"><?= e($errors['display_order']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="affiliation">Affiliation (optional)</label>
                    <input class="form-control" id="affiliation" name="affiliation" value="<?= e($editing['affiliation'] ?? '') ?>" maxlength="150" placeholder="University, company, laboratory…">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="talk_topic">Talk topic</label>
                    <input class="form-control<?= isset($errors['talk_topic']) ? ' is-invalid' : '' ?>" id="talk_topic" name="talk_topic" value="<?= e($editing['talk_topic'] ?? '') ?>" required maxlength="200">
                    <?php if (isset($errors['talk_topic'])): ?><div class="invalid-feedback"><?= e($errors['talk_topic']) ?></div><?php endif; ?>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="bio">Short biography</label>
                    <textarea class="form-control<?= isset($errors['bio']) ? ' is-invalid' : '' ?>" id="bio" name="bio" rows="5" required maxlength="2000"><?= e($editing['bio'] ?? '') ?></textarea>
                    <?php if (isset($errors['bio'])): ?><div class="invalid-feedback"><?= e($errors['bio']) ?></div><?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i><?= !empty($editing['id']) ? 'Save changes' : 'Add the speaker' ?></button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
