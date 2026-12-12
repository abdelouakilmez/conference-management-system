<?php
/*
 * admin_header.php — layout of the organizer area (sidebar + top bar).
 * Before including it, an admin page sets $pageTitle and $activeAdmin.
 */

$unreadMessages = (int) db()->query('SELECT COUNT(*) FROM messages_contact WHERE is_read = 0')->fetchColumn();
$pendingCount = (int) db()->query("SELECT COUNT(*) FROM inscriptions WHERE status = 'pending'")->fetchColumn();

$adminMenu = [
    'dashboard'     => ['index.php', 'bi-speedometer2', 'Dashboard', 0],
    'conference'    => ['conference.php', 'bi-info-circle', 'Conference info', 0],
    'team'          => ['team.php', 'bi-people', 'Organizing team', 0],
    'program'       => ['program.php', 'bi-calendar3', 'Program', 0],
    'speakers'      => ['speakers.php', 'bi-mic', 'Speakers', 0],
    'registrations' => ['registrations.php', 'bi-person-vcard', 'Registrations', $pendingCount],
    'messages'      => ['messages.php', 'bi-envelope', 'Messages', $unreadMessages],
];
$activeAdmin = $activeAdmin ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle ?? 'Dashboard') ?> | NEXUS Organizer Area</title>

    <link rel="icon" href="../favicon.ico" sizes="any">
    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700;1,8..60,400&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
</head>
<body class="admin-body">

<!-- Top bar (mobile) -->
<header class="admin-topbar d-lg-none">
    <a href="index.php"><img src="../assets/images/logo-light.svg" alt="NEXUS Conference" height="36" width="120"></a>
    <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar">
        <i class="bi bi-list fs-5"></i><span class="visually-hidden">Menu</span>
    </button>
</header>

<div class="admin-layout">
    <!-- Sidebar -->
    <aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-label="Organizer menu">
        <div class="offcanvas-header d-lg-none">
            <span class="text-white fw-semibold">Menu</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close"></button>
        </div>
        <div class="admin-sidebar-inner">
            <a href="index.php" class="admin-logo d-none d-lg-block">
                <img src="../assets/images/logo-light.svg" alt="NEXUS Conference" width="150" height="45">
            </a>
            <p class="admin-section-label">Organizer area</p>
            <nav class="admin-nav">
                <?php foreach ($adminMenu as $key => [$href, $icon, $label, $badge]): ?>
                    <a href="<?= $href ?>" class="<?= $key === $activeAdmin ? 'active' : '' ?>"<?= $key === $activeAdmin ? ' aria-current="page"' : '' ?>>
                        <i class="bi <?= $icon ?>"></i><span><?= $label ?></span>
                        <?php if ($badge > 0): ?><span class="admin-badge"><?= $badge ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="admin-sidebar-footer">
                <a href="../index.php" target="_blank" class="admin-view-site"><i class="bi bi-box-arrow-up-right"></i>View website</a>
                <div class="admin-user">
                    <span class="admin-avatar"><?= e(mb_strtoupper(mb_substr(current_organizer_name(), 0, 1))) ?></span>
                    <div class="flex-grow-1 text-truncate">
                        <strong class="d-block text-truncate"><?= e(current_organizer_name()) ?></strong>
                        <small>Organizer</small>
                    </div>
                    <form action="../logout.php" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-logout" title="Log out" aria-label="Log out"><i class="bi bi-box-arrow-right"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <!-- Page content -->
    <main class="admin-main" id="main">
        <div class="admin-page-header">
            <div>
                <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
                <?php if (!empty($pageSubtitle)): ?><p><?= e($pageSubtitle) ?></p><?php endif; ?>
            </div>
            <?php if (!empty($headerAction)): ?><div><?= $headerAction ?></div><?php endif; ?>
        </div>
        <?= show_flash() ?>
