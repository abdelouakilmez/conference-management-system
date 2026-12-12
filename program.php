<?php
/*
 * program.php — Conference program   (Aymen — Conference Information)
 * Sessions grouped by day (Bootstrap tabs), with time, title, speaker and room.
 * Data: "programme" table joined with "intervenants".
 */
require_once __DIR__ . '/includes/init.php';

$conf = get_conference();
$program = get_program_by_day();

$pageTitle = 'Program';
$activePage = 'program';
require __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
    <div class="container">
        <span class="eyebrow">Program</span>
        <h1>Conference program</h1>
        <p>Keynotes, research talks, panels and hands-on workshops, organized by day and time.</p>
    </div>
</header>

<section class="section">
    <div class="container">
        <?php if (!$program): ?>
            <div class="empty-state">
                <i class="bi bi-calendar3"></i>
                <h2>The program will be published soon</h2>
                <p class="mb-0">Come back later to discover the sessions.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <ul class="nav day-tabs" role="tablist">
                    <?php $first = true; foreach ($program as $day => $sessions): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link<?= $first ? ' active' : '' ?>" id="day<?= $day ?>-tab" data-bs-toggle="tab"
                                    data-bs-target="#day<?= $day ?>" type="button" role="tab" aria-controls="day<?= $day ?>"
                                    aria-selected="<?= $first ? 'true' : 'false' ?>">
                                Day <?= $day ?>
                                <small><?= e(day_date($day, $conf, 'D j M Y') ?: count($sessions) . ' sessions') ?></small>
                            </button>
                        </li>
                    <?php $first = false; endforeach; ?>
                </ul>
                <a href="registration.php" class="btn btn-primary"><i class="bi bi-check2-square me-1"></i>Choose your sessions</a>
            </div>

            <div class="tab-content">
                <?php $first = true; foreach ($program as $day => $sessions): ?>
                    <div class="tab-pane fade<?= $first ? ' show active' : '' ?>" id="day<?= $day ?>" role="tabpanel" aria-labelledby="day<?= $day ?>-tab" tabindex="0">
                        <h2 class="h4 mb-4"><?= e(day_label($day, $conf)) ?></h2>
                        <ol class="session-list">
                            <?php foreach ($sessions as $session): ?>
                                <li class="session-item type-<?= e($session['session_type']) ?>">
                                    <div class="session-time">
                                        <?= e(format_time($session['start_time'])) ?>
                                        <small>to <?= e(format_time($session['end_time'])) ?></small>
                                    </div>
                                    <div>
                                        <span class="type-badge <?= e($session['session_type']) ?>"><?= e(SESSION_TYPES[$session['session_type']] ?? 'Session') ?></span>
                                        <h3><?= e($session['title']) ?></h3>
                                        <?php if (!empty($session['description'])): ?>
                                            <p class="text-muted-nexus mb-2"><?= e($session['description']) ?></p>
                                        <?php endif; ?>
                                        <div class="session-meta">
                                            <?php // No speaker line for breaks, nor for general sessions (opening, posters...) without a speaker
                                            if ($session['session_type'] !== 'break' && ($session['speaker_name'] !== null || $session['session_type'] !== 'other')): ?>
                                                <span><i class="bi bi-person"></i><?= e($session['speaker_name'] ?? TBA) ?><?= !empty($session['speaker_affiliation']) ? ' · ' . e($session['speaker_affiliation']) : '' ?></span>
                                            <?php endif; ?>
                                            <span><i class="bi bi-door-open"></i><?= e($session['room']) ?></span>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php $first = false; endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
