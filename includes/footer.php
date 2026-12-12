<?php
/*
 * footer.php — shared footer and JavaScript files of the public website.
 * A page can set $pageScripts = ['assets/js/registration.js'] before including it.
 */

$conf = get_conference();
$socials = [
    'facebook_url'  => ['bi-facebook', 'Facebook'],
    'instagram_url' => ['bi-instagram', 'Instagram'],
    'linkedin_url'  => ['bi-linkedin', 'LinkedIn'],
    'x_url'         => ['bi-twitter-x', 'X'],
];
?>
</main>

<footer class="nexus-footer">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <img src="assets/images/logo-light.svg" alt="NEXUS Conference" width="170" height="51" class="mb-3">
                <p class="footer-slogan"><?= e(SITE_SLOGAN) ?></p>
                <p class="footer-keywords">Science · Technology · Innovation</p>

                <?php $hasSocial = false; foreach ($socials as $field => $_) { if (!empty($conf[$field])) { $hasSocial = true; } } ?>
                <?php if ($hasSocial): ?>
                    <div class="footer-social" aria-label="Social media">
                        <?php foreach ($socials as $field => [$icon, $name]): ?>
                            <?php if (!empty($conf[$field])): ?>
                                <a href="<?= e($conf[$field]) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $name ?>">
                                    <i class="bi <?= $icon ?>"></i>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <h2 class="footer-title">Conference</h2>
                <ul class="footer-links">
                    <li><a href="about.php">About</a></li>
                    <li><a href="team.php">Organizing team</a></li>
                    <li><a href="venue.php">Venue</a></li>
                    <li><a href="gallery.php">Gallery</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <h2 class="footer-title">Participate</h2>
                <ul class="footer-links">
                    <li><a href="program.php">Program</a></li>
                    <li><a href="speakers.php">Speakers</a></li>
                    <li><a href="registration.php">Registration</a></li>
                    <li><a href="faq.php">FAQ</a></li>
                </ul>
            </div>

            <div class="col-md-4 col-lg-4">
                <h2 class="footer-title">Practical information</h2>
                <ul class="footer-info">
                    <li><i class="bi bi-calendar-event"></i><?= e(conference_dates_label($conf)) ?></li>
                    <li><i class="bi bi-geo-alt"></i><?= e($conf['venue_name']) ?><?= $conf['address'] !== TBA && $conf['address'] !== $conf['venue_name'] ? ', ' . e($conf['address']) : '' ?></li>
                    <?php if (!empty($conf['contact_email'])): ?>
                        <li><i class="bi bi-envelope"></i><a href="mailto:<?= e($conf['contact_email']) ?>"><?= e($conf['contact_email']) ?></a></li>
                    <?php endif; ?>
                    <?php if (!empty($conf['contact_phone'])): ?>
                        <li><i class="bi bi-telephone"></i><?= e($conf['contact_phone']) ?></li>
                    <?php endif; ?>
                    <li><i class="bi bi-chat-dots"></i><a href="contact.php">Send us a message</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e($conf['title']) ?>. All rights reserved.</span>
            <a href="<?= is_logged_in() ? 'admin/index.php' : 'login.php' ?>">Organizer area</a>
        </div>
    </div>
</footer>

<!-- jQuery 3.7.1 + Bootstrap 5.3.3 -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
<?php foreach ($pageScripts ?? [] as $script): ?>
    <script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
