<?php
/*
 * header.php — shared <head> and navigation bar of the public website.
 * Before including it, a page sets:
 *   $pageTitle   (string)  title shown in the browser tab
 *   $activePage  (string)  key of the current menu item
 *   $pageDescription (optional)
 */

$conf = get_conference();
$pageTitle = $pageTitle ?? '';
$activePage = $activePage ?? '';
$pageDescription = $pageDescription ?? ($conf['title'] . ' — ' . SITE_SLOGAN);

$menu = [
    'home'     => ['index.php', 'Home'],
    'about'    => ['about.php', 'About'],
    'program'  => ['program.php', 'Program'],
    'speakers' => ['speakers.php', 'Speakers'],
    'team'     => ['team.php', 'Team'],
    'venue'    => ['venue.php', 'Venue'],
    'gallery'  => ['gallery.php', 'Gallery'],
    'faq'      => ['faq.php', 'FAQ'],
    'contact'  => ['contact.php', 'Contact'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ? $pageTitle . ' | ' . $conf['title'] : $conf['title'] . ' — ' . SITE_SLOGAN) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#123C35">

    <link rel="icon" href="favicon.ico" sizes="any">
    <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="assets/images/apple-touch-icon.png">

    <!-- Fonts: Source Serif 4 (headings, numbers) + Inter (text, buttons) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700;1,8..60,400&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 + Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- NEXUS design system -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>

<nav class="navbar navbar-expand-xl navbar-dark nexus-navbar sticky-top" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img src="assets/images/logo-light.svg" alt="NEXUS Conference" width="150" height="45">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Open the menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto">
                <?php foreach ($menu as $key => [$href, $label]): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $key === $activePage ? ' active' : '' ?>" href="<?= $href ?>"
                           <?= $key === $activePage ? 'aria-current="page"' : '' ?>><?= $label ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex flex-wrap gap-2 py-3 py-xl-0">
                <a href="registration.php" class="btn btn-copper btn-sm<?= $activePage === 'registration' ? ' active' : '' ?>">
                    Register now
                </a>
                <?php if (is_logged_in()): ?>
                    <a href="admin/index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-light btn-sm<?= $activePage === 'login' ? ' active' : '' ?>">
                        <i class="bi bi-person-lock me-1"></i>Organizers
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main id="main">
