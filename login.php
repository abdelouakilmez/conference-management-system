<?php
/*
 * login.php — Organizer login          (Abdallah — Registration & Administration)
 * E-mail + password checked with password_verify(); on success the
 * organizer id is stored in the PHP session.
 * After 5 wrong attempts, the form is blocked for 5 minutes.
 */
require_once __DIR__ . '/includes/init.php';

if (is_logged_in()) {
    redirect('admin/index.php');
}

const MAX_ATTEMPTS = 5;
const LOCK_SECONDS = 300;

$error = '';
$email = '';
$lockedUntil = $_SESSION['login_locked_until'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(post('email', 150));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf()) {
        $error = 'Your session has expired. Please try again.';
    } elseif ($lockedUntil > time()) {
        $error = 'Too many failed attempts. Please wait a few minutes before trying again.';
    } elseif (!is_valid_email($email) || $password === '') {
        $error = 'Please enter your e-mail address and your password.';
    } else {
        $stmt = db()->prepare('SELECT id, full_name, password_hash FROM organisateurs WHERE email = ? AND password_hash IS NOT NULL');
        $stmt->execute([$email]);
        $organizer = $stmt->fetch();

        if ($organizer && password_verify($password, $organizer['password_hash'])) {
            // Success: new session id (protects against session fixation)
            session_regenerate_id(true);
            $_SESSION['organizer_id'] = (int) $organizer['id'];
            $_SESSION['organizer_name'] = $organizer['full_name'];
            unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);

            db()->prepare('UPDATE organisateurs SET last_login = NOW() WHERE id = ?')->execute([$organizer['id']]);

            flash('success', 'Welcome back, ' . $organizer['full_name'] . '!');
            redirect('admin/index.php');
        }

        // Same message whether the e-mail or the password is wrong
        $error = 'Incorrect e-mail address or password.';
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        if ($_SESSION['login_attempts'] >= MAX_ATTEMPTS) {
            $_SESSION['login_locked_until'] = time() + LOCK_SECONDS;
            $_SESSION['login_attempts'] = 0;
        }
    }
}

// Has an organizer account been created yet?
$hasAccount = (int) db()->query('SELECT COUNT(*) FROM organisateurs WHERE password_hash IS NOT NULL')->fetchColumn() > 0;

$pageTitle = 'Organizer login';
$activePage = 'login';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-wrap">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10">
                <div class="row g-0 shadow-sm" style="border-radius:20px">
                    <div class="col-lg-5">
                        <div class="auth-side">
                            <img src="assets/images/logo-icon-light.svg" alt="" width="56" height="56" class="mb-4">
                            <span class="eyebrow">Organizer area</span>
                            <h2 class="h3 mb-4">Manage the conference</h2>
                            <ul class="check-list mb-0">
                                <li>Edit the conference information</li>
                                <li>Manage the team, program and speakers</li>
                                <li>Confirm or reject registrations</li>
                                <li>Follow live statistics</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="form-card auth-form h-100 border-0">
                            <h1 class="h3 mb-1">Organizer login</h1>
                            <p class="text-muted-nexus mb-4">Reserved for members of the organizing team.</p>

                            <?= show_flash() ?>
                            <?php if ($error): ?>
                                <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-triangle me-1"></i><?= e($error) ?></div>
                            <?php endif; ?>
                            <?php if (!$hasAccount): ?>
                                <div class="alert alert-warning">
                                    No organizer account exists yet. <a href="setup.php" class="alert-link">Create the first account</a>.
                                </div>
                            <?php endif; ?>

                            <form action="login.php" method="post" id="loginForm" novalidate>
                                <?= csrf_field() ?>
                                <div class="mb-3 field">
                                    <label for="email" class="form-label">E-mail</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus>
                                    <div class="invalid-feedback">Please enter a valid e-mail address.</div>
                                </div>
                                <div class="mb-4 field">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                                        <button class="btn btn-outline-forest" type="button" id="togglePassword" aria-label="Show the password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-box-arrow-in-right me-1"></i>Log in</button>
                            </form>
                            <p class="text-muted-nexus small mt-4 mb-0"><i class="bi bi-shield-lock me-1"></i>Passwords are stored encrypted (bcrypt) and never in plain text.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    // Show / hide the password (runs after jQuery is loaded by the footer)
    document.addEventListener('DOMContentLoaded', function () {
        $('#togglePassword').on('click', function () {
            var $input = $('#password');
            var show = $input.attr('type') === 'password';
            $input.attr('type', show ? 'text' : 'password');
            $(this).find('i').toggleClass('bi-eye bi-eye-slash');
        });
        $('#loginForm').on('submit', function (event) {
            var $email = $('#email');
            if (!NexusValidation.isEmail($.trim($email.val())) || $('#password').val() === '') {
                event.preventDefault();
                $email.toggleClass('is-invalid', !NexusValidation.isEmail($.trim($email.val())));
                $('#password').toggleClass('is-invalid', $('#password').val() === '');
            }
        });
    });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
