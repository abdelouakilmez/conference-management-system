<?php
/*
 * team.php — Organizing team         (Ahmed — Main Website)
 * Cards loaded from the "organisateurs" table (editable in the dashboard).
 */
require_once __DIR__ . '/includes/init.php';

$team = db()->query('SELECT full_name, role, institution, photo FROM organisateurs ORDER BY display_order, id')->fetchAll();

$pageTitle = 'Organizing Team';
$activePage = 'team';
require __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
    <div class="container">
        <span class="eyebrow">Organizing team</span>
        <h1>The people behind NEXUS</h1>
        <p>Meet the team working together to prepare a useful and inspiring conference for every participant.</p>
    </div>
</header>

<section class="section">
    <div class="container">
        <?php if ($team): ?>
            <div class="row g-4 justify-content-center">
                <?php foreach ($team as $member): ?>
                    <div class="col-sm-6 col-lg-4 col-xl-3 reveal">
                        <article class="person-card">
                            <div class="person-photo">
                                <img src="<?= e(photo_url($member['photo'])) ?>" alt="Photo of <?= e($member['full_name']) ?>" loading="lazy">
                            </div>
                            <div class="person-body">
                                <h2 class="h5 mb-1"><?= e($member['full_name']) ?></h2>
                                <p class="person-role"><?= e($member['role']) ?></p>
                                <p class="person-institution"><i class="bi bi-building"></i><?= e($member['institution']) ?></p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <h2>The organizing team will be announced soon</h2>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="cta-band">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2>Have a question for the organizers?</h2>
                    <p>Our team will be happy to answer you.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="contact.php" class="btn btn-copper btn-lg">Contact us</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
