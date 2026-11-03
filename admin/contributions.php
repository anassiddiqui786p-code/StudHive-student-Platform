<?php
/**
 * StudHive Admin — Knowledge Contributions Moderation
 * Allows administrators to review and remove inappropriate study guides or notes.
 */
require_once '../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrfToken(); // Enforce CSRF protection
    
    $target_id = (int)($_POST['contribution_id'] ?? 0);
    $action    = $_POST['action'] ?? '';
    
    if ($action === 'delete' && $target_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM contributions WHERE id = ?");
        $stmt->execute([$target_id]);
        
        $pdo->prepare("
            INSERT INTO audit_logs (admin_id, action, target_type, target_id)
            VALUES (?, 'Deleted Contribution', 'contribution', ?)
        ")->execute([getCurrentUserId(), $target_id]);
        
        header("Location: contributions.php?deleted=1");
        exit;
    }
}

// Fetch contributions with subject and author info
$stmt = $pdo->query("
    SELECT c.*, s.name AS subject_name, u.name AS author_name
    FROM contributions c
    JOIN subjects s ON c.subject_id = s.id
    JOIN users u ON c.user_id = u.id
    ORDER BY c.created_at DESC
");
$contributions = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8 space-between align-center flex-wrap">
    <div>
        <h1>Knowledge Contributions</h1>
        <p>Review and moderate community notes, guides, and study resources.</p>
    </div>
    <div>
        <span class="badge" style="font-size: 0.9rem; padding: 4px 12px;">Total Notes: <?= count($contributions) ?></span>
    </div>
</div>

<?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success mb-6">
        Contribution successfully removed and action logged in audit trail.
    </div>
<?php endif; ?>

<div class="card" style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border);">
                <th style="padding: var(--space-3);">ID</th>
                <th style="padding: var(--space-3);">Title</th>
                <th style="padding: var(--space-3);">Subject</th>
                <th style="padding: var(--space-3);">Author</th>
                <th style="padding: var(--space-3);">Shared On</th>
                <th style="padding: var(--space-3);">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contributions as $c): ?>
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: var(--space-3);"><?= $c['id'] ?></td>
                    <td style="padding: var(--space-3); font-weight: 500;">
                        <a href="../contributions.php?subject_id=<?= $c['subject_id'] ?>" target="_blank" style="color: var(--primary);">
                            <?= htmlspecialchars($c['title']) ?>
                        </a>
                    </td>
                    <td style="padding: var(--space-3);"><span class="badge badge-primary"><?= htmlspecialchars($c['subject_name']) ?></span></td>
                    <td style="padding: var(--space-3);"><?= htmlspecialchars($c['author_name']) ?></td>
                    <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars(formatUserDate($c['created_at'])) ?></td>
                    <td style="padding: var(--space-3);">
                        <form method="POST" onsubmit="return confirm('Delete this contribution?');" style="margin: 0; display: inline;">
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="contribution_id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn btn-danger" style="padding: 3px 8px; font-size: 0.75rem;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($contributions)): ?>
                <tr>
                    <td colspan="6" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No contributions found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/admin_footer.php'; ?>
