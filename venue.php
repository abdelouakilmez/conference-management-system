<?php
/*
 * venue.php — Venue                  (Ahmed — Main Website)
 * Venue name, full address, map (OpenStreetMap) and practical information.
 */
require_once __DIR__ . '/includes/init.php';

$conf = get_conference();
$hasCoordinates = $conf['latitude'] !== null && $conf['longitude'] !== null;

$pageTitle = 'Venue';
$activePage = 'venue';
require __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
    <div class="container">
        <span class="eyebrow">Venue</span>
        <h1>Find the conference</h1>
        <p>Everything you need to know to reach the NEXUS Conference venue.</p>
    </div>
</header>

<section class="section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="nexus-card">
                    <h2 class="h4 mb-3">Venue information</h2>
                    <div class="info-row">
                        <span class="icon-badge"><i class="bi bi-building"></i></span>
                        <div><h3>Venue name</h3><p><?= e($conf['venue_name']) ?></p></div>
                    </div>
                    <div class="info-row">
                        <span class="icon-badge copper"><i class="bi bi-geo-alt"></i></span>
                        <div><h3>Full address</h3><address class="mb-0 fw-medium" style="color:var(--forest)"><?= nl2br(e($conf['address'])) ?></address></div>
                    </div>
                    <div class="info-row">
                        <span class="icon-badge"><i class="bi bi-calendar-event"></i></span>
                        <div><h3>Dates</h3><p><?= e(conference_dates_label($conf)) ?></p></div>
                    </div>
                    <div class="info-row">
                        <span class="icon-badge"><i class="bi bi-crosshair"></i></span>
                        <div>
                            <h3>GPS coordinates</h3>
                            <p><?= $hasCoordinates ? e($conf['latitude'] . ', ' . $conf['longitude']) : TBA ?></p>
                        </div>
                    </div>
                    <?php if ($hasCoordinates): ?>
                        <a class="btn btn-primary w-100 mt-3" target="_blank" rel="noopener noreferrer"
                           href="https://www.openstreetmap.org/?mlat=<?= e($conf['latitude']) ?>&amp;mlon=<?= e($conf['longitude']) ?>#map=16/<?= e($conf['latitude']) ?>/<?= e($conf['longitude']) ?>">
                            <i class="bi bi-signpost-split me-1"></i>Open in OpenStreetMap
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-7">
                <?php $mapHeight = 460; require __DIR__ . '/includes/map.php'; ?>
            </div>
        </div>
    </div>
</section>

<section class="section section-white">
    <div class="container">
        <div class="text-center mb-5">
            <span class="eyebrow">Practical information</span>
            <h2 class="section-title">Before you come</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4 reveal">
                <div class="nexus-card">
                    <span class="icon-badge"><i class="bi bi-person-badge"></i></span>
                    <h3>Check-in</h3>
                    <p class="text-muted-nexus">Bring the e-mail address you registered with. Check-in details will be shared with confirmed participants.</p>
                </div>
            </div>
            <div class="col-md-4 reveal">
                <div class="nexus-card">
                    <span class="icon-badge copper"><i class="bi bi-bus-front"></i></span>
                    <h3>Getting there</h3>
                    <p class="text-muted-nexus">Transport and parking information: <span class="tba">To Be Announced</span>. It will be published with the final venue.</p>
                </div>
            </div>
            <div class="col-md-4 reveal">
                <div class="nexus-card">
                    <span class="icon-badge"><i class="bi bi-universal-access"></i></span>
                    <h3>Accessibility</h3>
                    <p class="text-muted-nexus">Need specific assistance? <a href="contact.php">Contact the organizers</a> before the event so we can help.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
