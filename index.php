<?php
/*
 * index.php — Home page            (Ahmed — Main Website)
 * Title, theme, slogan, dates, venue, countdown, about preview,
 * highlights, team preview, venue preview.
 */
require_once __DIR__ . '/includes/init.php';

$conf = get_conference();
$remaining = remaining_places($conf);
$objectives = lines_to_array($conf['objectives']);
$topics = lines_to_array($conf['topics']);

// Real numbers from the database for the highlights strip
$sessionCount = (int) db()->query("SELECT COUNT(*) FROM programme WHERE session_type <> 'break'")->fetchColumn();
$speakerCount = (int) db()->query('SELECT COUNT(*) FROM intervenants')->fetchColumn();
$team = db()->query('SELECT * FROM organisateurs ORDER BY display_order, id LIMIT 4')->fetchAll();

$pageTitle = '';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
?>

<!-- ===================== HERO ===================== -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="keyword-strip">SCIENCE <span class="dot"></span> TECHNOLOGY <span class="dot"></span> INNOVATION</div>
                <h1><?= e($conf['title']) ?></h1>
                <p class="hero-slogan"><?= e(SITE_SLOGAN) ?></p>
                <p class="hero-text"><?= e($conf['description']) ?></p>

                <div class="hero-meta">
                    <span class="meta-chip"><i class="bi bi-calendar-event"></i><?= e(conference_dates_label($conf)) ?></span>
                    <span class="meta-chip"><i class="bi bi-geo-alt"></i><?= e($conf['venue_name']) ?></span>
                    <span class="meta-chip"><i class="bi bi-lightbulb"></i><?= e($conf['theme']) ?></span>
                </div>

                <div class="d-flex flex-wrap gap-3">
                    <a href="registration.php" class="btn btn-copper btn-lg">Register now <i class="bi bi-arrow-right ms-1"></i></a>
                    <a href="program.php" class="btn btn-outline-light btn-lg">View the program</a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="countdown-card" id="countdown" data-target="<?= e(countdown_target($conf)) ?>">
                    <h2><i class="bi bi-hourglass-split text-copper me-2"></i>Countdown to the conference</h2>

                    <?php if (countdown_target($conf)): ?>
                        <div class="countdown" aria-live="off">
                            <div class="unit"><span class="value" data-unit="days">00</span><span class="label">Days</span></div>
                            <div class="unit"><span class="value" data-unit="hours">00</span><span class="label">Hours</span></div>
                            <div class="unit"><span class="value" data-unit="minutes">00</span><span class="label">Minutes</span></div>
                            <div class="unit"><span class="value" data-unit="seconds">00</span><span class="label">Seconds</span></div>
                        </div>
                        <p class="countdown-message" id="countdownMessage" style="display:none"></p>
                    <?php else: ?>
                        <p class="countdown-message">The conference date will be announced soon. The countdown starts as soon as it is published.</p>
                    <?php endif; ?>

                    <div class="places-bar">
                        <?php if ($remaining === null): ?>
                            <small><i class="bi bi-people me-1"></i>Registration is open.</small>
                        <?php else: ?>
                            <?php $percent = $conf['capacity'] > 0 ? round(100 * ($conf['capacity'] - $remaining) / $conf['capacity']) : 100; ?>
                            <div class="d-flex justify-content-between mb-2">
                                <small><i class="bi bi-people me-1"></i>Remaining places</small>
                                <small><strong class="text-white"><?= $remaining ?></strong> / <?= (int) $conf['capacity'] ?></small>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Places taken" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?= $percent ?>%"></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===================== HIGHLIGHT NUMBERS ===================== -->
<div class="container">
    <div class="stat-strip row g-0">
        <div class="col-6 col-md-3 stat-item">
            <div class="stat-value"><?= conference_day_count($conf) ?></div>
            <div class="stat-label">Conference day<?= conference_day_count($conf) > 1 ? 's' : '' ?></div>
        </div>
        <div class="col-6 col-md-3 stat-item">
            <div class="stat-value"><?= $sessionCount ?></div>
            <div class="stat-label">Program sessions</div>
        </div>
        <div class="col-6 col-md-3 stat-item">
            <div class="stat-value"><?= $speakerCount ?: '<span class="tba">TBA</span>' ?></div>
            <div class="stat-label">Speakers</div>
        </div>
        <div class="col-6 col-md-3 stat-item">
            <div class="stat-value"><?= count($topics) ?></div>
            <div class="stat-label">Research topics</div>
        </div>
    </div>
</div>

<!-- ===================== ABOUT PREVIEW ===================== -->
<section class="section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 reveal">
                <div class="illustration-frame">
                    <img src="assets/images/gallery/audience.jpg" alt="Researchers and students attending a conference session" width="1200" height="900" loading="lazy">
                </div>
            </div>
            <div class="col-lg-6 reveal">
                <span class="eyebrow">About NEXUS</span>
                <h2 class="section-title">Where research meets technology</h2>
                <p class="section-lead mb-4"><?= e($conf['context'] ?: $conf['description']) ?></p>
                <?php if ($objectives): ?>
                    <ul class="check-list mb-4">
                        <?php foreach (array_slice($objectives, 0, 3) as $objective): ?>
                            <li><?= e($objective) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <a href="about.php" class="link-arrow">Discover the conference <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
</section>

<!-- ===================== EXPLORE ===================== -->
<section class="section section-white">
    <div class="container">
        <div class="text-center mb-5">
            <span class="eyebrow">Explore</span>
            <h2 class="section-title">Everything about the conference</h2>
            <p class="section-lead">Keynotes, research talks and hands-on workshops connecting students, researchers and professionals.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3 reveal">
                <a href="program.php" class="text-decoration-none text-reset d-block h-100">
                    <div class="nexus-card hover-lift">
                        <span class="icon-badge"><i class="bi bi-calendar3"></i></span>
                        <h3>Program</h3>
                        <p class="text-muted-nexus">Sessions organized by day and time, with rooms and speakers.</p>
                        <span class="link-arrow">See the program <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3 reveal">
                <a href="speakers.php" class="text-decoration-none text-reset d-block h-100">
                    <div class="nexus-card hover-lift">
                        <span class="icon-badge copper"><i class="bi bi-mic"></i></span>
                        <h3>Speakers</h3>
                        <p class="text-muted-nexus">Experts sharing their research and experience.</p>
                        <span class="link-arrow">Meet the speakers <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3 reveal">
                <a href="team.php" class="text-decoration-none text-reset d-block h-100">
                    <div class="nexus-card hover-lift">
                        <span class="icon-badge"><i class="bi bi-people"></i></span>
                        <h3>Organizing team</h3>
                        <p class="text-muted-nexus">The people preparing NEXUS behind the scenes.</p>
                        <span class="link-arrow">Meet the team <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3 reveal">
                <a href="gallery.php" class="text-decoration-none text-reset d-block h-100">
                    <div class="nexus-card hover-lift">
                        <span class="icon-badge forest"><i class="bi bi-images"></i></span>
                        <h3>Gallery</h3>
                        <p class="text-muted-nexus">A look at the conference atmosphere.</p>
                        <span class="link-arrow">Open the gallery <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
        </div>

        <?php if ($topics): ?>
            <div class="text-center mt-5 pt-2">
                <h3 class="h5 mb-3">Topics covered</h3>
                <ul class="topic-list justify-content-center">
                    <?php foreach ($topics as $topic): ?>
                        <li class="topic-chip"><?= e($topic) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ===================== TEAM PREVIEW ===================== -->
<?php if ($team): ?>
<section class="section">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
            <div>
                <span class="eyebrow">Organizing team</span>
                <h2 class="section-title mb-0">The people behind NEXUS</h2>
            </div>
            <a href="team.php" class="btn btn-outline-forest">Full team</a>
        </div>
        <div class="row g-4 justify-content-center">
            <?php foreach ($team as $member): ?>
                <div class="col-sm-6 col-lg-3 reveal">
                    <article class="person-card">
                        <div class="person-photo">
                            <img src="<?= e(photo_url($member['photo'])) ?>" alt="<?= e($member['full_name']) ?>" loading="lazy">
                        </div>
                        <div class="person-body">
                            <h3><?= e($member['full_name']) ?></h3>
                            <p class="person-role"><?= e($member['role']) ?></p>
                            <p class="person-institution"><i class="bi bi-building"></i><?= e($member['institution']) ?></p>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===================== VENUE PREVIEW ===================== -->
<section class="section section-white">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5 reveal">
                <span class="eyebrow">Venue</span>
                <h2 class="section-title">Where it happens</h2>
                <div class="info-row">
                    <span class="icon-badge"><i class="bi bi-building"></i></span>
                    <div><h3>Venue</h3><p><?= e($conf['venue_name']) ?></p></div>
                </div>
                <div class="info-row">
                    <span class="icon-badge copper"><i class="bi bi-geo-alt"></i></span>
                    <div><h3>Address</h3><p><?= e($conf['address']) ?></p></div>
                </div>
                <div class="info-row">
                    <span class="icon-badge"><i class="bi bi-calendar-event"></i></span>
                    <div><h3>Dates</h3><p><?= e(conference_dates_label($conf)) ?></p></div>
                </div>
                <a href="venue.php" class="btn btn-primary mt-4">Venue &amp; map</a>
            </div>
            <div class="col-lg-7 reveal">
                <?php $mapHeight = 340; require __DIR__ . '/includes/map.php'; ?>
            </div>
        </div>
    </div>
</section>

<!-- ===================== CALL TO ACTION ===================== -->
<section class="section">
    <div class="container">
        <div class="cta-band">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="eyebrow on-dark">Join NEXUS</span>
                    <h2>Be part of the conversation shaping tomorrow</h2>
                    <p>Register now and choose the sessions you want to attend.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="registration.php" class="btn btn-copper btn-lg">Register for the conference</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
