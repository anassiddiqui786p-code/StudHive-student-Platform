<?php
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();

// Fetch notifications BEFORE marking as read so we can style them
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// Mark all as read
$stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE");
$stmt->execute([$user_id]);

include 'includes/header.php';
?>

<div class="page-header mb-8">
    <h1>Notifications</h1>
    <p>Stay updated on your exchanges and sessions.</p>
</div>

<?php if (empty($notifications)): ?>
    <div class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
        <h3>All caught up</h3>
        <p>You have no new notifications right now.</p>
    </div>
<?php else: ?>
    <div class="flex-col gap-4">
        <?php foreach ($notifications as $n): ?>
            <div class="card" style="margin-bottom: 0; padding: var(--space-4); <?= !$n['is_read'] ? 'background: var(--primary-light); border-color: var(--primary-outline);' : '' ?>">
                <div class="flex align-center gap-4">
                    <div style="color: <?= !$n['is_read'] ? 'var(--primary)' : 'var(--text-muted)' ?>;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    </div>
                        <?php 
                        $link = $n['link'];
                        if (empty($link) && $n['type'] === 'announcement') {
                            $link = 'explore.php';
                        }
                        ?>
                        <?php if ($link): ?>
                            <a href="<?= htmlspecialchars($link) ?>" style="text-decoration: none; color: var(--text-main); font-weight: 500; display: block; margin-bottom: 4px;">
                                <?= htmlspecialchars($n['message']) ?>
                            </a>
                        <?php else: ?>
                            <span style="color: var(--text-main); font-weight: 500; display: block; margin-bottom: 4px;">
                                <?= htmlspecialchars($n['message']) ?>
                            </span>
                        <?php endif; ?>
                        <small class="text-muted"><?= htmlspecialchars(formatUserDateTime($n['created_at'])) ?></small>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>