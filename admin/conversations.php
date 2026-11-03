<?php
require_once '../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrfToken(); // Enforce CSRF protection
    requireSuperAdmin(); // Extra protection for privacy
    $target_id = $_POST['exchange_id'];
    $action = $_POST['action'];
    
    if ($action === 'close') {
        $stmt = $pdo->prepare("UPDATE exchanges SET status = 'Rejected' WHERE id = ?");
        $stmt->execute([$target_id]);
        $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_type, target_id) VALUES (?, 'Closed Conversation', 'exchange', ?)")->execute([getCurrentUserId(), $target_id]);
    }
    header("Location: conversations.php");
    exit;
}

$stmt = $pdo->query("
    SELECT e.id, e.status, e.created_at, 
           u_sender.name as sender_name, 
           u_receiver.name as receiver_name,
           (SELECT COUNT(*) FROM messages WHERE exchange_id = e.id) as message_count
    FROM exchanges e
    JOIN users u_sender ON e.sender_id = u_sender.id
    JOIN users u_receiver ON e.receiver_id = u_receiver.id
    WHERE (SELECT COUNT(*) FROM messages WHERE exchange_id = e.id) > 0
    ORDER BY e.created_at DESC
    LIMIT 100
");
$conversations = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8">
    <h1>Conversation Moderation</h1>
    <p>Monitor platform messaging activity. For privacy, message contents are hidden by default.</p>
</div>

<div class="card" style="overflow-x: auto;">
    <div class="alert alert-warning mb-4">
        <strong>Privacy Notice:</strong> Message contents are encrypted/hidden by default. Admins should only intervene or close conversations if they violate platform policies.
    </div>
    
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border);">
                <th style="padding: var(--space-3);">Exchange ID</th>
                <th style="padding: var(--space-3);">Participants</th>
                <th style="padding: var(--space-3);">Message Count</th>
                <th style="padding: var(--space-3);">Status</th>
                <th style="padding: var(--space-3);">Last Updated</th>
                <th style="padding: var(--space-3);">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($conversations as $c): ?>
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: var(--space-3);"><?= $c['id'] ?></td>
                    <td style="padding: var(--space-3);">
                        <strong><?= htmlspecialchars($c['sender_name']) ?></strong> & 
                        <strong><?= htmlspecialchars($c['receiver_name']) ?></strong>
                    </td>
                    <td style="padding: var(--space-3);"><span class="badge"><?= $c['message_count'] ?></span></td>
                    <td style="padding: var(--space-3);">
                        <?= $c['status'] === 'Active' ? '<span class="badge badge-success">Active</span>' : '<span class="badge">'.$c['status'].'</span>' ?>
                    </td>
                    <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars(formatUserDate($c['created_at'])) ?></td>
                    <td style="padding: var(--space-3);">
                        <?php if (isSuperAdmin() && $c['status'] !== 'Rejected' && $c['status'] !== 'Completed'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                <input type="hidden" name="exchange_id" value="<?= $c['id'] ?>">
                                <button type="submit" name="action" value="close" class="btn" style="padding: 4px 8px; font-size: 0.8rem; background: var(--error); border-color: var(--error);" onclick="return confirm('Force close this conversation? This will set the exchange to Rejected.');">Force Close</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($conversations)): ?>
                <tr>
                    <td colspan="6" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No active conversations found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/admin_footer.php'; ?>
