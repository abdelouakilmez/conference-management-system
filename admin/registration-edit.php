<?php
/*
 * admin/registration-edit.php — Edit one registration
 * Authorized information: names, e-mail, phone, organization, category,
 * desired sessions and status. The uploaded certificate cannot be replaced
 * here (it belongs to the participant), it can only be viewed.
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM inscriptions WHERE id = ?');
$stmt->execute([$id]);
$registration = $stmt->fetch();
if (!$registration) {
    flash('warning', 'Registration not found.');
    redirect('registrations.php');
}

$stmt = db()->prepare('SELECT programme_id FROM inscription_sessions WHERE inscription_id = ?');
$stmt->execute([$id]);
$form = $registration;
$form['sessions'] = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
$errors = [];

$program = get_program_by_day();
$validSessionIds = [];
foreach ($program as $sessions) {
    foreach ($sessions as $session) {
        if ($session['session_type'] !== 'break') {
            $validSessionIds[] = (int) $session['id'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Session expired, please try again.');
        redirect('registration-edit.php?id=' . $id);
    }

    $form = array_merge($form, [
        'last_name'    => post('last_name', 80),
        'first_name'   => post('first_name', 80),
        'email'        => mb_strtolower(post('email', 150)),
        'phone'        => post('phone', 30),
        'organization' => post('organization', 150),
        'category'     => post('category', 20),
        'status'       => post('status', 20),
        'sessions'     => array_values(array_intersect(array_map('intval', (array) ($_POST['sessions'] ?? [])), $validSessionIds)),
    ]);

    $nameRule = "/^[\p{L}][\p{L} '\-]{1,79}$/u";
    if (!preg_match($nameRule, $form['last_name'])) {
        $errors['last_name'] = 'Invalid last name.';
    }
    if (!preg_match($nameRule, $form['first_name'])) {
        $errors['first_name'] = 'Invalid first name.';
    }
    if (!is_valid_email($form['email'])) {
        $errors['email'] = 'Invalid e-mail address.';
    } else {
        $check = db()->prepare('SELECT COUNT(*) FROM inscriptions WHERE email = ? AND id <> ?');
        $check->execute([$form['email'], $id]);
        if ($check->fetchColumn() > 0) {
            $errors['email'] = 'Another registration already uses this e-mail.';
        }
    }
    if (!is_valid_phone($form['phone'])) {
        $errors['phone'] = 'Invalid phone number.';
    }
    if (mb_strlen($form['organization']) < 2) {
        $errors['organization'] = 'Please enter the organization.';
    }
    if (!array_key_exists($form['category'], CATEGORY_LABELS)) {
        $errors['category'] = 'Invalid category.';
    }
    // Capacity and waiting-list rules (includes/conference.php)
    $statusError = status_change_error($registration['status'], $form['status']);
    if ($statusError) {
        $errors['status'] = $statusError;
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE inscriptions SET last_name = ?, first_name = ?, email = ?, phone = ?, organization = ?, category = ?, status = ? WHERE id = ?')
                ->execute([$form['last_name'], $form['first_name'], $form['email'], $form['phone'], $form['organization'], $form['category'], $form['status'], $id]);

            // Replace the chosen sessions
            $pdo->prepare('DELETE FROM inscription_sessions WHERE inscription_id = ?')->execute([$id]);
            $insert = $pdo->prepare('INSERT INTO inscription_sessions (inscription_id, programme_id) VALUES (?, ?)');
            foreach ($form['sessions'] as $sessionId) {
                $insert->execute([$id, $sessionId]);
            }
            $pdo->commit();
        } catch (PDOException $exception) {
            // Nothing is half-saved: the transaction is cancelled
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception->getCode() === '23000') {
                $errors['email'] = 'Another registration already uses this e-mail.';
            } else {
                error_log('Registration update failed: ' . $exception->getMessage());
                flash('danger', 'The registration could not be saved. Please try again.');
                redirect('registration-edit.php?id=' . $id);
            }
        }
    }

    if (!$errors) {
        // A registration moved to the waiting list on purpose is not promoted back at once
        $movedToWaitlist = $form['status'] === 'waitlist' && $registration['status'] !== 'waitlist';
        $promoted = promote_waitlist($movedToWaitlist ? $id : null);
        flash('success', 'Registration updated.' . ($promoted ? " $promoted registration(s) promoted from the waiting list." : ''));
        redirect('registration-edit.php?id=' . $id);
    }
}

$conf = get_conference();

function edit_input(array $form, array $errors, string $name, string $label, string $type = 'text', string $attributes = ''): void
{
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    echo '<label class="form-label" for="' . $name . '">' . e($label) . '</label>';
    echo '<input class="form-control' . $invalid . '" type="' . $type . '" id="' . $name . '" name="' . $name . '" value="' . e($form[$name]) . '" ' . $attributes . '>';
    if ($invalid) {
        echo '<div class="invalid-feedback">' . e($errors[$name]) . '</div>';
    }
}

$pageTitle = 'Registration ' . sprintf('NX-%05d', $id);
$pageSubtitle = 'Registered on ' . date('d/m/Y \a\t H:i', strtotime($registration['created_at'])) . ' · last update ' . date('d/m/Y H:i', strtotime($registration['updated_at']));
$activeAdmin = 'registrations';
$headerAction = '<a href="registrations.php" class="btn btn-outline-forest"><i class="bi bi-arrow-left me-1"></i>Back to the list</a>';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($errors): ?><div class="alert alert-danger">Please correct the highlighted fields.</div><?php endif; ?>

<form method="post" action="registration-edit.php?id=<?= $id ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="row g-4">
        <div class="col-xl-7">
            <div class="panel">
                <h2 class="panel-title">Participant <?= status_badge($registration['status']) ?></h2>
                <div class="row g-3">
                    <div class="col-md-6"><?php edit_input($form, $errors, 'last_name', 'Last name', 'text', 'required maxlength="80"'); ?></div>
                    <div class="col-md-6"><?php edit_input($form, $errors, 'first_name', 'First name', 'text', 'required maxlength="80"'); ?></div>
                    <div class="col-md-6"><?php edit_input($form, $errors, 'email', 'E-mail', 'email', 'required maxlength="150"'); ?></div>
                    <div class="col-md-6"><?php edit_input($form, $errors, 'phone', 'Phone', 'tel', 'required maxlength="20"'); ?></div>
                    <div class="col-12"><?php edit_input($form, $errors, 'organization', 'Organization / institution', 'text', 'required maxlength="150"'); ?></div>
                    <div class="col-md-6">
                        <label class="form-label" for="category">Category</label>
                        <select class="form-select<?= isset($errors['category']) ? ' is-invalid' : '' ?>" id="category" name="category">
                            <?php foreach (CATEGORY_LABELS as $value => $label): ?>
                                <option value="<?= $value ?>"<?= $form['category'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="status">Status</label>
                        <select class="form-select<?= isset($errors['status']) ? ' is-invalid' : '' ?>" id="status" name="status">
                            <?php foreach (STATUS_LABELS as $value => $label): ?>
                                <option value="<?= $value ?>"<?= $form['status'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['status'])): ?><div class="invalid-feedback"><?= e($errors['status']) ?></div><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="panel">
                <h2 class="panel-title">Enrollment certificate</h2>
                <?php if ($registration['certificate_path']): ?>
                    <a class="btn btn-outline-forest" href="certificate.php?id=<?= $id ?>" target="_blank"><i class="bi bi-file-earmark-text me-1"></i>Open the certificate</a>
                    <p class="form-text mb-0 mt-2">The file is stored in a protected folder and can only be opened by logged-in organizers.</p>
                <?php else: ?>
                    <p class="text-muted-nexus mb-0"><?= $registration['category'] === 'student' ? 'No certificate uploaded.' : 'Not required for this category.' ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="panel">
                <h2 class="panel-title">Desired sessions</h2>
                <div class="session-picker" style="max-height:480px">
                    <?php foreach ($program as $day => $sessions): ?>
                        <div class="session-day-label"><?= e(day_label($day, $conf, false)) ?></div>
                        <?php foreach ($sessions as $session): ?>
                            <?php if ($session['session_type'] === 'break') { continue; } ?>
                            <label class="session-option" for="s<?= (int) $session['id'] ?>">
                                <input class="form-check-input" type="checkbox" name="sessions[]" id="s<?= (int) $session['id'] ?>" value="<?= (int) $session['id'] ?>"<?= in_array((int) $session['id'], $form['sessions'], true) ? ' checked' : '' ?>>
                                <span><strong><?= e($session['title']) ?></strong><small><?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?> · <?= e($session['room']) ?></small></span>
                            </label>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-check2 me-1"></i>Save changes</button>
        </div>
    </div>
</form>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
