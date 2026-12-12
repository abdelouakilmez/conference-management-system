<?php
/*
 * registration.php — Registration form    (Abdallah — Registration & Administration)
 *
 * GET  : shows the form (sessions from the program, remaining places).
 * POST : validates every field on the server, checks the capacity,
 *        stores the certificate (students) and saves the registration
 *        with PDO prepared statements, then redirects (Post/Redirect/Get)
 *        to a confirmation message.
 */
require_once __DIR__ . '/includes/init.php';

$conf = get_conference();
$errors = [];
$old = [];   // values typed by the visitor, to refill the form after an error

// Sessions that can be selected (breaks are not selectable)
$selectableSessions = [];
foreach (get_program_by_day() as $day => $sessions) {
    foreach ($sessions as $session) {
        if ($session['session_type'] !== 'break') {
            $selectableSessions[$day][] = $session;
        }
    }
}
$validSessionIds = [];
foreach ($selectableSessions as $sessions) {
    foreach ($sessions as $session) {
        $validSessionIds[] = (int) $session['id'];
    }
}

/* =====================================================================
 * Form submission
 * ===================================================================== */
if (post_too_large()) {
    // PHP dropped the whole form because it was bigger than post_max_size (see .htaccess)
    $errors['form'] = 'The form could not be received because the file is too large. The certificate must be 5 MB maximum: please choose a smaller file and try again.';

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf()) {
        $errors['form'] = 'Your session has expired. Please submit the form again.';
    }

    // 1. Read and clean every field
    $old = [
        'last_name'    => post('last_name', 80),
        'first_name'   => post('first_name', 80),
        'email'        => mb_strtolower(post('email', 150)),
        'phone'        => post('phone', 30),
        'organization' => post('organization', 150),
        'category'     => post('category', 20),
        'sessions'     => array_map('intval', (array) ($_POST['sessions'] ?? [])),
        'terms'        => isset($_POST['terms']),
    ];
    $joinWaitlist = isset($_POST['join_waitlist']);

    // 2. Validate on the server (never trust JavaScript validation alone)
    $nameRule = "/^[\p{L}][\p{L} '\-]{1,79}$/u"; // letters, spaces, apostrophes, dashes
    if (!preg_match($nameRule, $old['last_name'])) {
        $errors['last_name'] = 'Please enter a valid last name (letters only, at least 2 characters).';
    }
    if (!preg_match($nameRule, $old['first_name'])) {
        $errors['first_name'] = 'Please enter a valid first name (letters only, at least 2 characters).';
    }
    if (!is_valid_email($old['email'])) {
        $errors['email'] = 'Please enter a valid e-mail address.';
    }
    if (!is_valid_phone($old['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number (8 to 20 digits, + allowed).';
    }
    if (mb_strlen($old['organization']) < 2) {
        $errors['organization'] = 'Please enter your organization or institution.';
    }
    if (!array_key_exists($old['category'], CATEGORY_LABELS)) {
        $errors['category'] = 'Please choose a participant category.';
    }
    $old['sessions'] = array_values(array_unique(array_intersect($old['sessions'], $validSessionIds)));
    if ($validSessionIds && !$old['sessions']) {
        $errors['sessions'] = 'Please select at least one session.';
    }
    if (!$old['terms']) {
        $errors['terms'] = 'You must accept the terms of use.';
    }
    if ($old['category'] === 'student' && !has_upload('certificate')) {
        $errors['certificate'] = 'Students must upload an enrollment certificate (PDF or image).';
    }

    // E-mail already used?
    if (empty($errors['email'])) {
        $check = db()->prepare('SELECT COUNT(*) FROM inscriptions WHERE email = ?');
        $check->execute([$old['email']]);
        if ($check->fetchColumn() > 0) {
            $errors['email'] = 'This e-mail address is already registered. Contact us if you need to change your registration.';
        }
    }

    // 3. Store the certificate only when everything else is valid
    $certificatePath = null;
    if (!$errors && $old['category'] === 'student') {
        $allowed = [
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
        ];
        $certificatePath = store_upload($_FILES['certificate'], $allowed, MAX_CERTIFICATE_SIZE, 'uploads/certificates', $uploadError);
        if ($certificatePath === null) {
            $errors['certificate'] = $uploadError . ' Accepted: PDF, JPG, PNG or WebP, 5 MB maximum.';
        }
    }

    // 4. Save in the database (transaction + row lock so two visitors cannot take the last place)
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $capacity = $pdo->query('SELECT capacity FROM conference_info WHERE id = 1 FOR UPDATE')->fetchColumn();
            $status = 'pending';
            if ($capacity !== null) {
                $taken = (int) $pdo->query("SELECT COUNT(*) FROM inscriptions WHERE status IN ('confirmed','pending')")->fetchColumn();
                if ($taken >= (int) $capacity) {
                    if ($joinWaitlist) {
                        $status = 'waitlist';
                    } else {
                        throw new RuntimeException('full');
                    }
                }
            }

            $insert = $pdo->prepare(
                'INSERT INTO inscriptions (last_name, first_name, email, phone, organization, category, certificate_path, status, terms_accepted)
                 VALUES (:last_name, :first_name, :email, :phone, :organization, :category, :certificate, :status, 1)'
            );
            $insert->execute([
                ':last_name'    => $old['last_name'],
                ':first_name'   => $old['first_name'],
                ':email'        => $old['email'],
                ':phone'        => $old['phone'],
                ':organization' => $old['organization'],
                ':category'     => $old['category'],
                ':certificate'  => $certificatePath,
                ':status'       => $status,
            ]);
            $registrationId = (int) $pdo->lastInsertId();

            $insertSession = $pdo->prepare('INSERT INTO inscription_sessions (inscription_id, programme_id) VALUES (?, ?)');
            foreach ($old['sessions'] as $sessionId) {
                $insertSession->execute([$registrationId, $sessionId]);
            }

            $pdo->commit();

            $_SESSION['registration_done'] = [
                'reference'  => sprintf('NX-%05d', $registrationId),
                'first_name' => $old['first_name'],
                'email'      => $old['email'],
                'status'     => $status,
                'sessions'   => count($old['sessions']),
            ];
            redirect('registration.php?done=1');

        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            delete_upload($certificatePath);

            if ($exception->getMessage() === 'full') {
                $errors['form'] = 'Sorry, the conference has just become full. You can join the waiting list below.';
            } elseif ($exception instanceof PDOException && $exception->getCode() === '23000') {
                $errors['email'] = 'This e-mail address is already registered.';
            } else {
                error_log('Registration failed: ' . $exception->getMessage());
                $errors['form'] = 'Your registration could not be saved. Please try again later.';
            }
        }
    }
}

// Confirmation shown once after a successful registration
$done = null;
if (isset($_GET['done']) && !empty($_SESSION['registration_done'])) {
    $done = $_SESSION['registration_done'];
    unset($_SESSION['registration_done']);
}

$remaining = remaining_places(get_conference(true));
$isFull = $remaining !== null && $remaining <= 0;

/** Small helper to print "is-invalid" and the error message of a field. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '<div class="invalid-feedback"></div>';
}
function invalid_class(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

$pageTitle = 'Registration';
$activePage = 'registration';
$pageScripts = ['assets/js/registration.js'];
require __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
    <div class="container">
        <span class="eyebrow">Registration</span>
        <h1>Register for NEXUS</h1>
        <p>Secure your place and choose the sessions you want to attend.</p>
    </div>
</header>

<section class="section">
    <div class="container">
        <div class="row g-4 g-xl-5">

            <!-- Side information -->
            <aside class="col-lg-4 order-lg-2">
                <div class="capacity-box mb-4">
                    <?php if ($remaining === null): ?>
                        <div class="d-flex align-items-center gap-3">
                            <span class="icon-badge m-0 forest" style="background:rgba(255,255,255,.1)"><i class="bi bi-door-open"></i></span>
                            <div><strong class="d-block">Registration is open</strong><small>Places are available.</small></div>
                        </div>
                    <?php else: ?>
                        <small class="text-uppercase" style="letter-spacing:.12em">Remaining places</small>
                        <div class="stat-value my-1" id="remainingPlaces"><?= $remaining ?> <span class="fs-6 fw-normal" style="color:rgba(255,255,255,.7)">/ <?= (int) $conf['capacity'] ?></span></div>
                        <?php $percent = $conf['capacity'] > 0 ? round(100 * ($conf['capacity'] - $remaining) / $conf['capacity']) : 100; ?>
                        <div class="places-bar">
                            <div class="progress" role="progressbar" aria-label="Places taken" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?= $percent ?>%"></div>
                            </div>
                        </div>
                        <?php if ($isFull): ?>
                            <p class="mt-3 mb-0"><i class="bi bi-exclamation-circle text-copper me-1"></i>The conference is full. You can still join the waiting list.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="nexus-card">
                    <h2 class="h5">Good to know</h2>
                    <ul class="check-list mt-3 mb-0">
                        <li>Dates: <strong><?= e(conference_dates_label($conf)) ?></strong></li>
                        <li>Venue: <strong><?= e($conf['venue_name']) ?></strong></li>
                        <li>Registrations are reviewed by the organizers: you start with the status <em>pending</em>.</li>
                        <li>Students: prepare your enrollment certificate (PDF or image, 5 MB max).</li>
                    </ul>
                </div>
            </aside>

            <!-- Form or confirmation -->
            <div class="col-lg-8 order-lg-1">
                <div class="form-card">

                <?php if ($done): ?>
                    <div class="success-panel" role="status">
                        <div class="success-icon"><i class="bi bi-check-lg"></i></div>
                        <?php if ($done['status'] === 'waitlist'): ?>
                            <h2>You are on the waiting list, <?= e($done['first_name']) ?>!</h2>
                            <p class="text-muted-nexus">The conference is currently full. You will automatically get a place as soon as one becomes available.</p>
                        <?php else: ?>
                            <h2>Thank you, <?= e($done['first_name']) ?>! Your registration is recorded.</h2>
                            <p class="text-muted-nexus">Its status is <strong>pending</strong> until the organizing team confirms it.</p>
                        <?php endif; ?>
                        <p class="mb-2">Your reference number:</p>
                        <p><span class="reference-code"><?= e($done['reference']) ?></span></p>
                        <p class="text-muted-nexus small">E-mail: <?= e($done['email']) ?> · Sessions selected: <?= (int) $done['sessions'] ?></p>
                        <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                            <a href="program.php" class="btn btn-primary">View the program</a>
                            <a href="index.php" class="btn btn-outline-forest">Back to home</a>
                        </div>
                    </div>

                <?php else: ?>
                    <h2 class="h3 mb-1"><?= $isFull ? 'Join the waiting list' : 'Registration form' ?></h2>
                    <p class="text-muted-nexus mb-4">Fields marked with <span class="text-danger">*</span> are required.</p>

                    <?php if (!empty($errors['form'])): ?>
                        <div class="alert alert-danger"><?= e($errors['form']) ?></div>
                    <?php elseif ($errors): ?>
                        <div class="alert alert-danger">Please correct the highlighted fields.</div>
                    <?php endif; ?>

                    <form id="registrationForm" action="registration.php" method="post" enctype="multipart/form-data" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_CERTIFICATE_SIZE ?>">
                        <?php if ($isFull): ?><input type="hidden" name="join_waitlist" value="1"><?php endif; ?>

                        <h3 class="form-section-title"><span class="step">1</span>Personal information</h3>
                        <div class="row g-3">
                            <div class="col-md-6 field">
                                <label for="last_name" class="form-label">Last name <span class="req">*</span></label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'last_name') ?>" id="last_name" name="last_name"
                                       value="<?= e($old['last_name'] ?? '') ?>" required minlength="2" maxlength="80" autocomplete="family-name">
                                <?= field_error($errors, 'last_name') ?>
                            </div>
                            <div class="col-md-6 field">
                                <label for="first_name" class="form-label">First name <span class="req">*</span></label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'first_name') ?>" id="first_name" name="first_name"
                                       value="<?= e($old['first_name'] ?? '') ?>" required minlength="2" maxlength="80" autocomplete="given-name">
                                <?= field_error($errors, 'first_name') ?>
                            </div>
                            <div class="col-md-6 field">
                                <label for="email" class="form-label">E-mail <span class="req">*</span></label>
                                <input type="email" class="form-control<?= invalid_class($errors, 'email') ?>" id="email" name="email"
                                       value="<?= e($old['email'] ?? '') ?>" required maxlength="150" autocomplete="email">
                                <?= field_error($errors, 'email') ?>
                            </div>
                            <div class="col-md-6 field">
                                <label for="phone" class="form-label">Phone <span class="req">*</span></label>
                                <input type="tel" class="form-control<?= invalid_class($errors, 'phone') ?>" id="phone" name="phone"
                                       value="<?= e($old['phone'] ?? '') ?>" required pattern="\+?[0-9 \(\)\-]{8,20}" maxlength="20" autocomplete="tel"
                                       placeholder="+213 ...">
                                <?= field_error($errors, 'phone') ?>
                            </div>
                            <div class="col-12 field">
                                <label for="organization" class="form-label">Organization / institution <span class="req">*</span></label>
                                <input type="text" class="form-control<?= invalid_class($errors, 'organization') ?>" id="organization" name="organization"
                                       value="<?= e($old['organization'] ?? '') ?>" required minlength="2" maxlength="150" autocomplete="organization">
                                <?= field_error($errors, 'organization') ?>
                            </div>
                        </div>

                        <h3 class="form-section-title"><span class="step">2</span>Participant category</h3>
                        <div class="row g-3">
                            <div class="col-md-6 field">
                                <label for="category" class="form-label">Category <span class="req">*</span></label>
                                <select class="form-select<?= invalid_class($errors, 'category') ?>" id="category" name="category" required>
                                    <option value="">Choose…</option>
                                    <?php foreach (CATEGORY_LABELS as $value => $label): ?>
                                        <option value="<?= $value ?>"<?= ($old['category'] ?? '') === $value ? ' selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= field_error($errors, 'category') ?>
                            </div>

                            <!-- Shown only for students (jQuery in registration.js) -->
                            <div class="col-12 field" id="certificateGroup"<?= ($old['category'] ?? '') === 'student' ? '' : ' style="display:none"' ?>>
                                <div class="certificate-box">
                                    <label for="certificate" class="form-label"><i class="bi bi-file-earmark-arrow-up me-1"></i>Enrollment certificate <span class="req">*</span></label>
                                    <input type="file" class="form-control<?= invalid_class($errors, 'certificate') ?>" id="certificate" name="certificate"
                                           accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
                                    <div class="form-text">PDF, JPG, PNG or WebP — 5 MB maximum.</div>
                                    <?= field_error($errors, 'certificate') ?>
                                </div>
                            </div>
                        </div>

                        <h3 class="form-section-title"><span class="step">3</span>Desired sessions</h3>
                        <div class="field">
                            <?php if ($selectableSessions): ?>
                                <p class="form-text mt-0 mb-2">Select one or more sessions <span class="req text-danger">*</span> — <span id="sessionCount">0</span> selected.</p>
                                <div class="session-picker<?= isset($errors['sessions']) ? ' border-danger' : '' ?>" id="sessionPicker">
                                    <?php foreach ($selectableSessions as $day => $sessions): ?>
                                        <div class="session-day-label"><?= e(day_label($day, $conf, false)) ?></div>
                                        <?php foreach ($sessions as $session): ?>
                                            <label class="session-option" for="session<?= (int) $session['id'] ?>">
                                                <input class="form-check-input" type="checkbox" name="sessions[]" value="<?= (int) $session['id'] ?>"
                                                       id="session<?= (int) $session['id'] ?>"<?= in_array((int) $session['id'], $old['sessions'] ?? [], true) ? ' checked' : '' ?>>
                                                <span>
                                                    <strong><?= e($session['title']) ?></strong>
                                                    <small><?= e(format_time($session['start_time'])) ?>–<?= e(format_time($session['end_time'])) ?>
                                                        · <?= e(SESSION_TYPES[$session['session_type']]) ?> · Room: <?= e($session['room']) ?>
                                                        <?= $session['speaker_name'] ? ' · ' . e($session['speaker_name']) : '' ?></small>
                                                </span>
                                            </label>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </div>
                                <?= field_error($errors, 'sessions') ?>
                            <?php else: ?>
                                <p class="text-muted-nexus">The program has not been published yet — you can register now and choose sessions later with the organizers.</p>
                            <?php endif; ?>
                        </div>

                        <h3 class="form-section-title"><span class="step">4</span>Confirmation</h3>
                        <div class="form-check field">
                            <input class="form-check-input<?= invalid_class($errors, 'terms') ?>" type="checkbox" id="terms" name="terms" value="1" required<?= !empty($old['terms']) ? ' checked' : '' ?>>
                            <label class="form-check-label" for="terms">
                                I accept the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">terms of use</a> and agree that my data is used to manage my registration. <span class="text-danger">*</span>
                            </label>
                            <?= field_error($errors, 'terms') ?>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 mt-4" id="registerButton">
                            <i class="bi bi-<?= $isFull ? 'hourglass-split' : 'send' ?> me-1"></i>
                            <?= $isFull ? 'Join the waiting list' : 'Submit my registration' ?>
                        </button>
                    </form>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Terms of use -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="termsModalLabel">Terms of use</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ol class="mb-0">
                    <li>The information you provide is used only to manage your participation in the NEXUS Conference.</li>
                    <li>Your registration is reviewed by the organizing team, who may confirm or reject it.</li>
                    <li>Students must provide a valid proof of enrollment.</li>
                    <li>If you cannot attend, please inform the organizers so your place can be given to someone on the waiting list.</li>
                    <li>You can ask the organizers to correct or delete your data at any time through the contact page.</li>
                </ol>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I understand</button>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
