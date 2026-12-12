<?php
/*
 * admin/messages.php — Bonus: messages received with the contact form
 * Mark as read / unread, delete, reply by e-mail.
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Session expired, please try again.');
        redirect('messages.php');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle') {
        db()->prepare('UPDATE messages_contact SET is_read = 1 - is_read WHERE id = ?')->execute([$id]);
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM messages_contact WHERE id = ?')->execute([$id]);
        flash('success', 'Message deleted.');
    }
    redirect('messages.php' . (isset($_GET['filter']) ? '?filter=' . urlencode($_GET['filter']) : ''));
}

$filter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : 'all';
$sql = 'SELECT * FROM messages_contact' . ($filter === 'unread' ? ' WHERE is_read = 0' : '') . ' ORDER BY created_at DESC, id DESC';
$messages = db()->query($sql)->fetchAll();
$unread = (int) db()->query('SELECT COUNT(*) FROM messages_contact WHERE is_read = 0')->fetchColumn();

$pageTitle = 'Messages';
$pageSubtitle = 'Messages sent with the public contact form · ' . $unread . ' unread';
$activeAdmin = 'messages';
require __DIR__ . '/../includes/admin_header.php';
?>

<ul class="nav nav-pills mb-4">
    <li class="nav-item"><a class="nav-link<?= $filter === 'all' ? ' active' : '' ?>" href="messages.php">All</a></li>
    <li class="nav-item"><a class="nav-link<?= $filter === 'unread' ? ' active' : '' ?>" href="messages.php?filter=unread">Unread (<?= $unread ?>)</a></li>
</ul>

<?php foreach ($messages as $message): ?>
    <article class="panel message-card<?= $message['is_read'] ? '' : ' unread' ?>">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
            <div>
                <h2 class="h6 mb-1"><?= $message['is_read'] ? '' : '<span class="status-badge status-pending me-2">New</span>' ?><?= e($message['subject']) ?></h2>
                <small class="text-muted-nexus"><?= e($message['name']) ?> · <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a> · <?= e(date('d/m/Y H:i', strtotime($message['created_at']))) ?></small>
            </div>
            <div class="d-flex gap-2 align-items-start">
                <a class="btn btn-sm btn-primary" href="mailto:<?= e($message['email']) ?>?subject=<?= rawurlencode('Re: ' . $message['subject']) ?>"><i class="bi bi-reply me-1"></i>Reply</a>
                <form method="post" action="messages.php?filter=<?= $filter ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                    <button class="btn btn-sm btn-outline-forest"><?= $message['is_read'] ? 'Mark unread' : 'Mark read' ?></button>
                </form>
                <form method="post" action="messages.php?filter=<?= $filter ?>" class="js-confirm" data-confirm="Delete this message from <?= e($message['name']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger btn-icon" aria-label="Delete"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </div>
        <p class="mb-0" style="white-space: pre-line"><?= e($message['message']) ?></p>
    </article>
<?php endforeach; ?>

<?php if (!$messages): ?>
    <div class="panel"><div class="empty-state"><i class="bi bi-envelope-open"></i><h3>No messages</h3></div></div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
