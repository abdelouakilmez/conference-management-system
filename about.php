<?php
/*
 * about.php — About the conference   (Ahmed — Main Website)
 * Introduction, context, objectives, target audience, topics.
 * All texts come from conference_info (editable in the dashboard).
 */
require_once __DIR__ . '/includes/init.php';

$conf = get_conference();
$objectives = lines_to_array($conf['objectives']);
$audience = lines_to_array($conf['target_audience']);
$topics = lines_to_array($conf['topics']);
$audienceIcons = ['bi-mortarboard', 'bi-journal-text', 'bi-briefcase', 'bi-stars', 'bi-people', 'bi-lightbulb'];

$pageTitle = 'About';
$activePage = 'about';
require __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
    <div class="container">
        <span class="eyebrow">About the conference</span>
        <h1><?= e($conf['title']) ?></h1>
        <p><?= e($conf['theme']) ?> — <?= e(SITE_SLOGAN) ?></p>
    </div>
</header>

<!-- Introduction & context -->
<section class="section">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6 reveal">
                <span class="eyebrow">Introduction</span>
                <h2 class="section-title">A meeting point for science and technology</h2>
                <p class="lead text-muted-nexus"><?= e($conf['description']) ?></p>
                <?php if (!empty($conf['context'])): ?>
                    <h3 class="h5 mt-4">Context</h3>
                    <p class="text-muted-nexus mb-0"><?= nl2br(e($conf['context'])) ?></p>
                <?php endif; ?>
            </div>
            <div class="col-lg-6 reveal">
                <div class="illustration-frame">
                    <img src="assets/images/gallery/sessions.jpg" alt="Participants in a conference room" width="1200" height="900" loading="lazy">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Objectives -->
<?php if ($objectives): ?>
<section class="section section-white">
    <div class="container">
        <div class="text-center mb-5">
            <span class="eyebrow">Objectives</span>
            <h2 class="section-title">Scientific and educational objectives</h2>
        </div>
        <div class="row g-4">
            <?php foreach ($objectives as $index => $objective): ?>
                <div class="col-md-6 col-lg-3 reveal">
                    <div class="nexus-card">
                        <span class="icon-badge <?= $index % 2 ? 'copper' : '' ?>"><span class="font-heading fw-bold"><?= sprintf('%02d', $index + 1) ?></span></span>
                        <p class="mb-0 fw-medium"><?= e($objective) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Target audience & topics -->
<section class="section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-6 reveal">
                <span class="eyebrow">Target audience</span>
                <h2 class="section-title">Who should attend?</h2>
                <div class="row g-3 mt-2">
                    <?php foreach ($audience as $index => $group): ?>
                        <div class="col-sm-6">
                            <div class="nexus-card d-flex align-items-center gap-3 p-3">
                                <span class="icon-badge m-0"><i class="bi <?= $audienceIcons[$index % count($audienceIcons)] ?>"></i></span>
                                <span class="fw-semibold"><?= e($group) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$audience): ?><p class="text-muted-nexus"><?= TBA ?></p><?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 reveal">
                <span class="eyebrow">Topics</span>
                <h2 class="section-title">Topics covered</h2>
                <p class="text-muted-nexus">Talks, workshops and discussions are organized around the following research areas:</p>
                <ul class="topic-list mt-3">
                    <?php foreach ($topics as $topic): ?>
                        <li class="topic-chip"><?= e($topic) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if (!$topics): ?><p class="text-muted-nexus"><?= TBA ?></p><?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Call to action -->
<section class="section pt-0">
    <div class="container">
        <div class="cta-band">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="eyebrow on-dark">Registration</span>
                    <h2>Take part in NEXUS</h2>
                    <p>Dates: <?= e(conference_dates_label($conf)) ?> · Venue: <?= e($conf['venue_name']) ?></p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="registration.php" class="btn btn-copper btn-lg">Register now</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
