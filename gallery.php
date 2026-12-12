<?php
/*
 * gallery.php — Photo gallery        (Member 1)
 * Static images (allowed by the specification): free photos from Unsplash
 * (unsplash.com, Unsplash License). To add a photo, put the
 * file in assets/images/gallery/ and add one line to the $photos array.
 */
require_once __DIR__ . '/includes/init.php';

$photos = [
    ['file' => 'keynote.jpg',      'caption' => 'Keynote sessions in the main hall'],
    ['file' => 'audience.jpg',     'caption' => 'Researchers and students in the audience'],
    ['file' => 'panel.jpg',        'caption' => 'Panel discussions with experts'],
    ['file' => 'workshop.jpg',     'caption' => 'Hands-on technical workshops'],
    ['file' => 'hackathon.jpg',    'caption' => 'Coding challenge and hackathon area'],
    ['file' => 'presentation.jpg', 'caption' => 'Research project presentations'],
    ['file' => 'sessions.jpg',     'caption' => 'Parallel sessions in the conference rooms'],
    ['file' => 'networking.jpg',   'caption' => 'Networking between participants'],
    ['file' => 'exhibition.jpg',   'caption' => 'Science and innovation exhibition'],
];

$pageTitle = 'Gallery';
$activePage = 'gallery';
require __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
    <div class="container">
        <span class="eyebrow">Gallery</span>
        <h1>Photo gallery</h1>
        <p>A look at the atmosphere of the conference. Click a picture to enlarge it.</p>
    </div>
</header>

<section class="section">
    <div class="container">
        <div class="alert alert-light border d-flex gap-2 align-items-start mb-4" role="note">
            <i class="bi bi-info-circle text-emerald mt-1"></i>
            <span>Illustrative photos of the activities planned at NEXUS (free images from <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a>). Photos of the event will be added after the conference.</span>
        </div>

        <div class="row g-4">
            <?php foreach ($photos as $photo): ?>
                <?php $src = 'assets/images/gallery/' . $photo['file']; ?>
                <div class="col-sm-6 col-lg-4 reveal">
                    <figure class="gallery-item">
                        <button type="button" class="gallery-open" data-src="<?= e($src) ?>" data-caption="<?= e($photo['caption']) ?>"
                                aria-label="Enlarge: <?= e($photo['caption']) ?>">
                            <img src="<?= e($src) ?>" alt="<?= e($photo['caption']) ?>" loading="lazy" width="1200" height="900">
                        </button>
                        <!-- figcaption must be a direct child of figure (valid HTML) -->
                        <figcaption><?= e($photo['caption']) ?></figcaption>
                    </figure>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Lightbox -->
<div class="modal fade" id="galleryModal" tabindex="-1" aria-label="Enlarged photo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
            <img id="galleryModalImage" src="" alt="">
            <p class="modal-caption mb-0" id="galleryModalCaption"></p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
