<?php
/*
 * contact.php — Contact form           (Abdallah — Registration & Administration)
 * Name, e-mail, subject, message. Validated in jQuery and again in PHP,
 * then saved in the "messages_contact" table (read in the dashboard).
 */
require_once __DIR__ . '/includes/init.php';

$conf = get_conference();
$errors = [];
$old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'name'    => post('name', 120),
        'email'   => mb_strtolower(post('email', 150)),
        'subject' => post('subject', 200),
        'message' => post('message', 3000),
    ];

    if (!verify_csrf()) {
        $errors['form'] = 'Your session has expired. Please send the form again.';
    }
    if (mb_strlen($old['name']) < 2) {
        $errors['name'] = 'Please enter your name.';
    }
    if (!is_valid_email($old['email'])) {
        $errors['email'] = 'Please enter a valid e-mail address.';
    }
    if (mb_strlen($old['subject']) < 3) {
        $errors['subject'] = 'Please enter a subject (at least 3 characters).';
    }
    if (mb_strlen($old['message']) < 10) {
        $errors['message'] = 'Your message must contain at least 10 characters.';
    }
    // Hidden "website" field: humans leave it empty, spam robots fill it
    if (!empty($_POST['website'])) {
        $errors['form'] = 'Your message could not be sent.';
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO messages_contact (name, email, subject, message) VALUES (?, ?, ?, ?)');
        $stmt->execute([$old['name'], $old['email'], $old['subject'], $old['message']]);

        flash('success', 'Thank you ' . $old['name'] . '! Your message has been sent to the organizing team.');
        redirect('contact.php?sent=1');
    }
}

$socials = [
    'facebook_url'  => ['bi-facebook', 'Facebook'],
    'instagram_url' => ['bi-instagram', 'Instagram'],
    'linkedin_url'  => ['bi-linkedin', 'LinkedIn'],
    'x_url'         => ['bi-twitter-x', 'X'],
];

function contact_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '<div class="invalid-feedback"></div>';
}

$pageTitle = 'Contact';
$activePage = 'contact';
$pageScripts = ['assets/js/contact.js'];
require __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
    <div class="container">
        <span class="eyebrow">Contact</span>
        <h1>Get in touch</h1>
        <p>A question about registration, the program or the venue? Send a message to the organizing team.</p>
    </div>
</header>

<section class="section">
    <div class="container">
        <div class="row g-4 g-xl-5">
            <div class="col-lg-4">
                <div class="nexus-card">
                    <h2 class="h4 mb-3">Contact information</h2>
                    <div class="info-row">
                        <span class="icon-badge"><i class="bi bi-envelope"></i></span>
                        <div><h3>E-mail</h3>
                            <p><?php if (!empty($conf['contact_email'])): ?><a href="mailto:<?= e($conf['contact_email']) ?>"><?= e($conf['contact_email']) ?></a><?php else: ?><?= TBA ?><?php endif; ?></p>
                        </div>
                    </div>
                    <div class="info-row">
                        <span class="icon-badge copper"><i class="bi bi-telephone"></i></span>
                        <div><h3>Phone</h3><p><?= e($conf['contact_phone'] ?: TBA) ?></p></div>
                    </div>
                    <div class="info-row">
                        <span class="icon-badge"><i class="bi bi-geo-alt"></i></span>
                        <div><h3>Venue</h3><p><?= e($conf['venue_name']) ?></p></div>
                    </div>

                    <h3 class="h6 mt-4 mb-3">Official social media</h3>
                    <?php $hasSocial = false; ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($socials as $field => [$icon, $name]): ?>
                            <?php if (!empty($conf[$field])): $hasSocial = true; ?>
                                <a class="btn btn-outline-forest btn-sm" href="<?= e($conf[$field]) ?>" target="_blank" rel="noopener noreferrer">
                                    <i class="bi <?= $icon ?> me-1"></i><?= $name ?>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!$hasSocial): ?>
                        <p class="text-muted-nexus small mb-0">The official social media accounts will be announced soon.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="form-card">
                    <h2 class="h3 mb-1">Send us a message</h2>
                    <p class="text-muted-nexus mb-4">All fields are required. We usually answer within a few days.</p>

                    <?= show_flash() ?>
                    <?php if (!empty($errors['form'])): ?>
                        <div class="alert alert-danger"><?= e($errors['form']) ?></div>
                    <?php endif; ?>

                    <form id="contactForm" action="contact.php" method="post" novalidate>
                        <?= csrf_field() ?>
                        <!-- anti-spam field, hidden from humans -->
                        <div class="d-none" aria-hidden="true">
                            <label for="website">Website</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6 field">
                                <label for="name" class="form-label">Full name <span class="req">*</span></label>
                                <input type="text" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name"
                                       value="<?= e($old['name']) ?>" required minlength="2" maxlength="120" autocomplete="name">
                                <?= contact_error($errors, 'name') ?>
                            </div>
                            <div class="col-md-6 field">
                                <label for="email" class="form-label">E-mail <span class="req">*</span></label>
                                <input type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email"
                                       value="<?= e($old['email']) ?>" required maxlength="150" autocomplete="email">
                                <?= contact_error($errors, 'email') ?>
                            </div>
                            <div class="col-12 field">
                                <label for="subject" class="form-label">Subject <span class="req">*</span></label>
                                <input type="text" class="form-control<?= isset($errors['subject']) ? ' is-invalid' : '' ?>" id="subject" name="subject"
                                       value="<?= e($old['subject']) ?>" required minlength="3" maxlength="200">
                                <?= contact_error($errors, 'subject') ?>
                            </div>
                            <div class="col-12 field">
                                <label for="message" class="form-label">Message <span class="req">*</span></label>
                                <textarea class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>" id="message" name="message"
                                          rows="6" required minlength="10" maxlength="3000"><?= e($old['message']) ?></textarea>
                                <div class="d-flex justify-content-between">
                                    <?= contact_error($errors, 'message') ?>
                                    <small class="form-text ms-auto"><span id="messageCount">0</span> / 3000</small>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg mt-4" id="contactButton">
                            <i class="bi bi-send me-1"></i>Send message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
