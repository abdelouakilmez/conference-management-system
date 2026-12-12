<?php
/*
 * setup.php — creates the FIRST organizer account.
 *
 * It only works while no organizer has a password. As soon as one account
 * exists, this page refuses to do anything (so nobody can use it later to
 * create an account). Other accounts are then created from the dashboard
 * (Team page).
 */
require_once __DIR__ . '/includes/init.php';

$accountExists = (int) db()->query('SELECT COUNT(*) FROM organisateurs WHERE password_hash IS NOT NULL')->fetchColumn() > 0;
$errors = [];
$old = ['full_name' => '', 'role' => 'Conference Chair', 'email' => ''];

if (!$accountExists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'full_name' => post('full_name', 120),
        'role'      => post('role', 120),
        'email'     => mb_strtolower(post('email', 150)),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (!verify_csrf()) {
        $errors[] = 'Your session has expired. Please try again.';
    }
    if (mb_strlen($old['full_name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if ($old['role'] === '') {
        $errors[] = 'Please enter your role.';
    }
    if (!is_valid_email($old['email'])) {
        $errors[] = 'Please enter a valid e-mail address.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'The password must contain at least 8 characters, with letters and numbers.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords are different.';
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO organisateurs (full_name, role, institution, email, password_hash, display_order)
                               VALUES (?, ?, ?, ?, ?, 0)');
        $stmt->execute([$old['full_name'], $old['role'], TBA, $old['email'], password_hash($password, PASSWORD_DEFAULT)]);

        flash('success', 'The organizer account has been created. You can now log in.');
        redirect('login.php');
    }
}

$pageTitle = 'First setup';
$activePage = '';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-wrap">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7 col-xl-6">
                <div class="form-card">
                    <img src="assets/images/logo.svg" alt="NEXUS Conference" width="170" height="51" class="mb-4">

                    <?php if ($accountExists): ?>
                        <h1 class="h3">Setup already completed</h1>
                        <p class="text-muted-nexus">An organizer account already exists. For security, this page is now disabled.
                            New accounts are created from the dashboard (Team page).</p>
                        <a href="login.php" class="btn btn-primary">Go to the login page</a>
                    <?php else: ?>
                        <h1 class="h3">Create the first organizer account</h1>
                        <p class="text-muted-nexus">This page works only once. Choose a strong password: it will be stored encrypted with <code>password_hash()</code>.</p>

                        <?php if ($errors): ?>
                            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
                        <?php endif; ?>

                        <form method="post" action="setup.php">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="full_name">Full name</label>
                                <input class="form-control" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required maxlength="120">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="role">Role in the team</label>
                                <input class="form-control" id="role" name="role" value="<?= e($old['role']) ?>" required maxlength="120">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="email">E-mail (used to log in)</label>
                                <input class="form-control" type="email" id="email" name="email" value="<?= e($old['email']) ?>" required maxlength="150" autocomplete="username">
                            </div>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label" for="password">Password</label>
                                    <input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                                    <div class="form-text">8+ characters, letters and numbers.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="password_confirm">Confirm password</label>
                                    <input class="form-control" type="password" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password">
                                </div>
                            </div>
                            <button class="btn btn-primary btn-lg w-100" type="submit">Create the account</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
