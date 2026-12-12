<?php
/*
 * speakers.php — Speakers            (Aymen — Conference Information)
 * Photo, name, affiliation, talk topic and short biography
 * from the "intervenants" table (managed in the dashboard).
 */
require_once __DIR__ . '/includes/init.php';

$speakers = db()->query('SELECT * FROM intervenants ORDER BY display_order, full_name')->fetchAll();

$pageTitle = 'Speakers';
$activePage = 'speakers';
require __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
    <div class="container">
        <span class="eyebrow">Speakers</span>
        <h1>Meet the speakers</h1>
        <p>Researchers and professionals sharing their knowledge, experience and vision of tomorrow.</p>
    </div>
</header>

<section class="section">
    <div class="container">
        <?php if ($speakers): ?>
            <div class="row g-4">
                <?php foreach ($speakers as $speaker): ?>
                    <div class="col-md-6 col-lg-4 reveal">
                        <article class="person-card">
                            <div class="person-photo">
                                <img src="<?= e(photo_url($speaker['photo'])) ?>" alt="Photo of <?= e($speaker['full_name']) ?>" loading="lazy">
                            </div>
                            <div class="person-body">
                                <h2 class="h5 mb-1"><?= e($speaker['full_name']) ?></h2>
                                <?php if (!empty($speaker['affiliation'])): ?>
                                    <p class="person-institution"><i class="bi bi-building"></i><?= e($speaker['affiliation']) ?></p>
                                <?php endif; ?>
                                <div class="speaker-topic"><i class="bi bi-mic me-1"></i><?= e($speaker['talk_topic']) ?></div>
                                <p class="speaker-bio"><?= nl2br(e($speaker['bio'])) ?></p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-mic"></i>
                <h2>Speakers will be announced soon</h2>
                <p class="mb-3">The list of speakers is being finalized by the organizing team.</p>
                <a href="program.php" class="btn btn-outline-forest">See the program</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
