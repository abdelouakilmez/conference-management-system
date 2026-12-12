<?php
/*
 * admin/team.php — Organizing team management
 * Add / edit / delete members (name, role, institution, photo, order).
 * A member can optionally receive an organizer-area account
 * (login e-mail + password stored with password_hash()).
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

$errors = [];
$myId = (int) $_SESSION['organizer_id'];

/* -------------------- Actions (POST) -------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_too_large()) {
        flash('danger', 'The photo is too large (3 MB maximum). Nothing was saved.');
        redirect('team.php');
    }
    if (!verify_csrf()) {
        flash('danger', 'Session expired, please try again.');
        redirect('team.php');
    }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    // ---- Delete ----
    if ($action === 'delete') {
        if ($id === $myId) {
            flash('danger', 'You cannot delete your own account while you are logged in.');
        } else {
            $stmt = db()->prepare('SELECT photo FROM organisateurs WHERE id = ?');
            $stmt->execute([$id]);
            $member = $stmt->fetch();
            if ($member) {
                db()->prepare('DELETE FROM organisateurs WHERE id = ?')->execute([$id]);
                delete_upload($member['photo']);
                flash('success', 'Team member deleted.');
            }
        }
        redirect('team.php');
    }

    // ---- Add or update ----
    if ($action === 'save') {
        $data = [
            'full_name'     => post('full_name', 120),
            'role'          => post('role', 120),
            'institution'   => post('institution', 150),
            'display_order' => (int) ($_POST['display_order'] ?? 0),
            'email'         => mb_strtolower(post('email', 150)),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $removeAccess = isset($_POST['remove_access']);

        $existing = null;
        if ($id) {
            $stmt = db()->prepare('SELECT * FROM organisateurs WHERE id = ?');
            $stmt->execute([$id]);
            $existing = $stmt->fetch();
            if (!$existing) {
                flash('danger', 'This team member does not exist any more.');
                redirect('team.php');
            }
        }

        if (mb_strlen($data['full_name']) < 2) {
            $errors['full_name'] = 'Please enter the name (or "To Be Announced").';
        }
        if ($data['role'] === '') {
            $errors['role'] = 'Please enter the role.';
        }
        if ($data['institution'] === '') {
            $errors['institution'] = 'Please enter the institution (or "To Be Announced").';
        }
        if ($data['display_order'] < 0 || $data['display_order'] > 999) {
            $errors['display_order'] = 'The order must be a number between 0 and 999.';
        }
        if ($data['email'] !== '') {
            if (!is_valid_email($data['email'])) {
                $errors['email'] = 'Invalid e-mail address.';
            } else {
                $check = db()->prepare('SELECT COUNT(*) FROM organisateurs WHERE email = ? AND id <> ?');
                $check->execute([$data['email'], $id]);
                if ($check->fetchColumn() > 0) {
                    $errors['email'] = 'This e-mail is already used by another member.';
                }
            }
        }
        if ($password !== '') {
            if ($data['email'] === '') {
                $errors['email'] = 'A login e-mail is required to give dashboard access.';
            }
            if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
                $errors['password'] = 'The password must contain at least 8 characters, with letters and numbers.';
            }
        }
        if ($id === $myId && ($removeAccess || $data['email'] === '')) {
            $errors['email'] = 'You cannot remove your own login access.';
        }

        // Photo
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

            // Password: keep the old one, set a new one, or remove access
            $passwordHash = $existing['password_hash'] ?? null;
            if ($password !== '') {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            } elseif ($removeAccess || $data['email'] === '') {
                $passwordHash = null;
            }

            $params = [
                $data['full_name'], $data['role'], $data['institution'], $photo,
                $data['display_order'], $data['email'] ?: null, $passwordHash,
            ];
            if ($id) {
                $params[] = $id;
                db()->prepare('UPDATE organisateurs SET full_name = ?, role = ?, institution = ?, photo = ?, display_order = ?, email = ?, password_hash = ? WHERE id = ?')
                    ->execute($params);
                if ($id === $myId) {
                    $_SESSION['organizer_name'] = $data['full_name'];
                }
                flash('success', 'Team member updated.');
            } else {
                db()->prepare('INSERT INTO organisateurs (full_name, role, institution, photo, display_order, email, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute($params);
                flash('success', 'Team member added.');
            }
            redirect('team.php');
        }
        // On error: keep typed values in the form
        $editing = array_merge($existing ?? [], $data, ['id' => $id]);
    }
}

/* -------------------- Data for the page -------------------- */
$members = db()->query('SELECT * FROM organisateurs ORDER BY display_order, id')->fetchAll();

if (!isset($editing)) {
    $editing = null;
    if (isset($_GET['edit'])) {
        $stmt = db()->prepare('SELECT * FROM organisateurs WHERE id = ?');
        $stmt->execute([(int) $_GET['edit']]);
        $editing = $stmt->fetch() ?: null;
    }
}
$showForm = $editing !== null || isset($_GET['add']) || $errors;

$pageTitle = 'Organizing team';
$pageSubtitle = 'Members displayed on the "Team" page. Members with a password can log in to this area.';
$activeAdmin = 'team';
$headerAction = '<a href="team.php?add=1#memberForm" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add a member</a>';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
    <div class="<?= $showForm ? 'col-xl-7' : 'col-12' ?>">
        <div class="panel">
            <h2 class="panel-title">Members (<?= count($members) ?>)</h2>
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead><tr><th>Member</th><th>Institution</th><th>Order</th><th>Access</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td>
                                <div class="person">
                                    <img class="thumb" src="<?= e(photo_url($member['photo'])) ?>" alt="">
                                    <div><strong><?= e($member['full_name']) ?></strong><br><small class="text-muted-nexus"><?= e($member['role']) ?></small></div>
                                </div>
                            </td>
                            <td><?= e($member['institution']) ?></td>
                            <td><?= (int) $member['display_order'] ?></td>
                            <td>
                                <?php if ($member['password_hash']): ?>
                                    <span class="status-badge status-confirmed" title="<?= e($member['email']) ?>">Can log in</span>
                                <?php else: ?>
                                    <span class="text-muted-nexus small">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-forest btn-icon" href="team.php?edit=<?= (int) $member['id'] ?>#memberForm" title="Edit" aria-label="Edit <?= e($member['full_name']) ?>"><i class="bi bi-pencil"></i></a>
                                <?php if ((int) $member['id'] !== $myId): ?>
                                    <form method="post" action="team.php" class="d-inline js-confirm" data-confirm="Delete <?= e($member['full_name']) ?> (<?= e($member['role']) ?>) from the team?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger btn-icon" title="Delete" aria-label="Delete <?= e($member['full_name']) ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$members): ?>
                        <tr><td colspan="5" class="text-center text-muted-nexus py-4">No team members yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($showForm): ?>
    <div class="col-xl-5">
        <div class="panel" id="memberForm">
            <h2 class="panel-title"><?= !empty($editing['id']) ? 'Edit member' : 'New member' ?> <a href="team.php" class="btn btn-sm btn-link">Cancel</a></h2>
            <?php if ($errors): ?><div class="alert alert-danger">Please correct the highlighted fields.</div><?php endif; ?>

            <form method="post" action="team.php" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

                <div class="d-flex gap-3 align-items-center mb-3">
                    <img id="photoPreview" class="photo-preview" src="<?= e(photo_url($editing['photo'] ?? null)) ?>" alt="Photo preview">
                    <div class="flex-grow-1">
                        <label class="form-label" for="photo">Photo</label>
                        <input class="form-control<?= isset($errors['photo']) ? ' is-invalid' : '' ?>" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="#photoPreview">
                        <div class="form-text">JPG, PNG or WebP, 3 MB max. Square photos look best.</div>
                        <?php if (isset($errors['photo'])): ?><div class="invalid-feedback"><?= e($errors['photo']) ?></div><?php endif; ?>
                        <?php if (!empty($editing['photo'])): ?>
                            <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo"><label class="form-check-label small" for="remove_photo">Remove the current photo</label></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="full_name">Full name</label>
                    <input class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($editing['full_name'] ?? '') ?>" required maxlength="120">
                    <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-8">
                        <label class="form-label" for="role">Role</label>
                        <input class="form-control<?= isset($errors['role']) ? ' is-invalid' : '' ?>" id="role" name="role" value="<?= e($editing['role'] ?? '') ?>" required maxlength="120" placeholder="e.g. Program Coordinator">
                        <?php if (isset($errors['role'])): ?><div class="invalid-feedback"><?= e($errors['role']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="display_order">Order</label>
                        <input class="form-control<?= isset($errors['display_order']) ? ' is-invalid' : '' ?>" type="number" id="display_order" name="display_order" value="<?= (int) ($editing['display_order'] ?? count($members) + 1) ?>" min="0" max="999">
                        <?php if (isset($errors['display_order'])): ?><div class="invalid-feedback"><?= e($errors['display_order']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="institution">Institution / university</label>
                    <input class="form-control<?= isset($errors['institution']) ? ' is-invalid' : '' ?>" id="institution" name="institution" value="<?= e($editing['institution'] ?? TBA) ?>" required maxlength="150">
                    <?php if (isset($errors['institution'])): ?><div class="invalid-feedback"><?= e($errors['institution']) ?></div><?php endif; ?>
                </div>

                <fieldset class="border rounded-3 p-3 mb-4">
                    <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">Dashboard access (optional)</legend>
                    <div class="mb-3">
                        <label class="form-label" for="email">Login e-mail</label>
                        <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($editing['email'] ?? '') ?>" maxlength="150" autocomplete="off">
                        <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="password"><?= !empty($editing['password_hash']) ? 'New password (leave empty to keep the current one)' : 'Password' ?></label>
                        <input class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" minlength="8" autocomplete="new-password">
                        <div class="form-text">At least 8 characters with letters and numbers.</div>
                        <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
                    </div>
                    <?php if (!empty($editing['password_hash']) && (int) $editing['id'] !== $myId): ?>
                        <div class="form-check"><input class="form-check-input" type="checkbox" id="remove_access" name="remove_access"><label class="form-check-label small" for="remove_access">Remove dashboard access</label></div>
                    <?php endif; ?>
                </fieldset>

                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i><?= !empty($editing['id']) ? 'Save changes' : 'Add the member' ?></button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
