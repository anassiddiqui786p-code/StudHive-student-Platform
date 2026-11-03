<?php
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrfToken(); // Enforce CSRF protection
    
    $exchange_id = $_POST['exchange_id'];
    $action = $_POST['action']; // 'accept', 'reject'
    
    // verify ownership
    $stmt = $pdo->prepare("SELECT sender_id, receiver_id FROM exchanges WHERE id = ?");
    $stmt->execute([$exchange_id]);
    $exc = $stmt->fetch();
    
    if ($exc && $exc['receiver_id'] == $user_id && $action == 'accept') {
        $stmt = $pdo->prepare("UPDATE exchanges SET status = 'Active' WHERE id = ?");
        $stmt->execute([$exchange_id]);
        addNotification($pdo, $exc['sender_id'], "Your exchange request was accepted!", "messages.php?exchange_id=$exchange_id");
    } elseif ($exc && $exc['receiver_id'] == $user_id && $action == 'reject') {
        $stmt = $pdo->prepare("UPDATE exchanges SET status = 'Rejected' WHERE id = ?");
        $stmt->execute([$exchange_id]);
    }
    header("Location: my_exchanges.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT e.*, 
           u_sender.name as sender_name, 
           u_sender.profile_image as sender_image,
           u_receiver.name as receiver_name,
           u_receiver.profile_image as receiver_image,
           s.skill_name as offered_skill
    FROM exchanges e
    JOIN users u_sender ON e.sender_id = u_sender.id
    JOIN users u_receiver ON e.receiver_id = u_receiver.id
    JOIN skills s ON e.offer_skill_id = s.id
    WHERE e.sender_id = ? OR e.receiver_id = ?
    ORDER BY e.created_at DESC
");
$stmt->execute([$user_id, $user_id]);
$exchanges = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="alert alert-success mb-6" style="background: var(--primary-light); border-color: var(--primary-outline); color: var(--primary);">
    <div class="space-between align-center w-full flex-wrap gap-2">
        <div>
            <strong>📁 Historical Exchange Archive</strong>
            <span style="display:block; font-size: 0.9rem; color: var(--text-secondary); margin-top: 2px;">
                StudHive has transitioned to peer-learning. Past 1-on-1 skill exchanges are archived here for historical reference.
            </span>
        </div>
        <div class="flex gap-2">
            <a href="learn.php" class="btn" style="padding: 6px 12px; font-size: 0.85rem;">Learn Something</a>
            <a href="dashboard.php" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.85rem;">Dashboard</a>
        </div>
    </div>
</div>

<div class="page-header space-between mb-8">
    <div>
        <h1>Exchange Archive</h1>
        <p>Historical record of past skill barter exchanges.</p>
    </div>
</div>

<?php if (empty($exchanges)): ?>
    <div class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
        <h3>No exchanges yet</h3>
        <p>You haven't sent or received any exchange requests.</p>
        <a href="explore.php" class="btn btn-outline mt-4">Find Skills</a>
    </div>
<?php else: ?>
    <div class="flex-col gap-4">
        <?php foreach ($exchanges as $exc): ?>
            <div class="card" style="margin-bottom: 0;">
                <?php 
                    $is_sender = ($exc['sender_id'] == $user_id); 
                    $other_name = $is_sender ? $exc['receiver_name'] : $exc['sender_name'];
                    $other_image = $is_sender ? $exc['receiver_image'] : $exc['sender_image'];
                ?>
                <div class="space-between flex-wrap mb-4" style="gap: var(--space-2); align-items: flex-start;">
                    <div class="flex align-center gap-4">
                        <div style="flex-shrink: 0;">
                            <?= renderUserAvatar($other_image, $other_name, 48) ?>
                        </div>
                        <div>
                            <h4 style="margin: 0; font-size: 1.1rem;"><?= $is_sender ? "Sent to: " . htmlspecialchars($exc['receiver_name']) : "From: " . htmlspecialchars($exc['sender_name']) ?></h4>
                            <span class="text-sm text-muted"><?= htmlspecialchars(formatUserDateTime($exc['created_at'])) ?></span>
                        </div>
                    </div>
                    <?php 
                        $status_class = 'badge';
                        if ($exc['status'] == 'Active') $status_class .= ' badge-success';
                        elseif ($exc['status'] == 'Pending') $status_class .= ' badge-warning';
                        elseif ($exc['status'] == 'Rejected') $status_class .= ' badge-danger';
                    ?>
                    <span class="<?= $status_class ?>" style="font-size: 0.85rem; padding: 4px 12px; margin-top: 4px;"><?= $exc['status'] ?></span>
                </div>

                <div class="flex exchange-roles gap-4 mb-4">
                    <div style="flex: 1; background: var(--bg); padding: var(--space-4); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                        <span class="text-muted text-sm" style="display:block; margin-bottom:4px; font-weight:500;">THEY LEARN</span>
                        <span class="skill-tag" style="margin:0; background: #FEF2F2; color: #DC2626; border-color: #FCA5A5;">
                            🎯 <?= htmlspecialchars($is_sender ? $exc['offered_skill'] : $exc['learn_skill_name']) ?>
                        </span>
                    </div>
                    <div style="flex: 1; background: var(--bg); padding: var(--space-4); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                        <span class="text-muted text-sm" style="display:block; margin-bottom:4px; font-weight:500;">YOU LEARN</span>
                        <span class="skill-tag" style="margin:0; background: var(--primary-light); color: var(--primary); border:none;">
                            📚 <?= htmlspecialchars($is_sender ? $exc['learn_skill_name'] : $exc['offered_skill']) ?>
                        </span>
                    </div>
                </div>

                <div class="mb-4">
                    <p class="text-sm text-muted mb-1">Message:</p>
                    <p class="text-main" style="background: var(--surface); padding: var(--space-3); border-radius: var(--radius-sm); border: 1px dashed var(--border-hover);">"<?= htmlspecialchars($exc['message']) ?>"</p>
                </div>

                <div class="space-between stack-mobile border-t pt-4" style="border-top: 1px solid var(--border); padding-top: var(--space-4);">
                    <div class="w-full">
                        <?php if (!$is_sender && $exc['status'] == 'Pending'): ?>
                            <form method="POST" class="flex stack-mobile">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                <input type="hidden" name="exchange_id" value="<?= $exc['id'] ?>">
                                <button type="submit" name="action" value="accept" class="btn btn-success">Accept Request</button>
                                <button type="submit" name="action" value="reject" class="btn btn-danger">Reject</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($exc['status'] == 'Active' || $exc['status'] == 'Completed'): ?>
                        <a href="messages.php?exchange_id=<?= $exc['id'] ?>" class="btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            Open Conversation
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
