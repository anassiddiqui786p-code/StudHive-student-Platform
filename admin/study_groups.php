<?php
/**
 * StudHive Admin — Study Groups Moderation
 * Allows administrators to review, monitor, and remove study groups.
 */
require_once '../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrfToken(); // Enforce CSRF protection
    
    $target_id = (int)($_POST['group_id'] ?? 0);
    $action    = $_POST['action'] ?? '';
    
    if ($action === 'delete' && $target_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM study_groups WHERE id = ?");
        $stmt->execute([$target_id]);
        
        $pdo->prepare("
            INSERT INTO audit_logs (admin_id, action, target_type, target_id)
            VALUES (?, 'Deleted Study Group', 'study_group', ?)
        ")->execute([getCurrentUserId(), $target_id]);
        
        header("Location: study_groups.php?deleted=1");
        exit;
    }
}

// Fetch study groups with subject, creator, and active member counts
$stmt = $pdo->query("
    SELECT sg.*, s.name AS subject_name, u.name AS creator_name,
           (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = sg.id AND gm.status = 'active') AS member_count,
           (SELECT COUNT(*) FROM group_posts gp WHERE gp.group_id = sg.id) AS post_count
    FROM study_groups sg
    JOIN subjects s ON sg.subject_id = s.id
    JOIN users u ON sg.creator_id = u.id
    ORDER BY sg.created_at DESC
");
$groups = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8 space-between align-center flex-wrap">
    <div>
        <h1>Study Groups</h1>
        <p>Review, monitor, and moderate student study circles and project teams.</p>
    </div>
    <div>
        <span class="badge" style="font-size: 0.9rem; padding: 4px 12px;">Total Circles: <?= count($groups) ?></span>
    </div>
</div>

<?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success mb-6">
        Study group successfully removed and action logged in audit trail.
    </div>
<?php endif; ?>

<div class="card" style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border);">
                <th style="padding: var(--space-3);">ID</th>
                <th style="padding: var(--space-3);">Group Name</th>
                <th style="padding: var(--space-3);">Subject</th>
                <th style="padding: var(--space-3);">Creator</th>
                <th style="padding: var(--space-3);">Visibility</th>
                <th style="padding: var(--space-3);">Members</th>
                <th style="padding: var(--space-3);">Posts</th>
                <th style="padding: var(--space-3);">Created</th>
                <th style="padding: var(--space-3);">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($groups as $g): ?>
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: var(--space-3);"><?= $g['id'] ?></td>
                    <td style="padding: var(--space-3); font-weight: 500;">
                        <a href="../group_details.php?id=<?= $g['id'] ?>" target="_blank" style="color: var(--primary);">
                            <?= htmlspecialchars($g['name']) ?>
                        </a>
                    </td>
                    <td style="padding: var(--space-3);"><span class="badge badge-primary"><?= htmlspecialchars($g['subject_name']) ?></span></td>
                    <td style="padding: var(--space-3);"><?= htmlspecialchars($g['creator_name']) ?></td>
                    <td style="padding: var(--space-3);">
                        <span class="badge <?= $g['visibility'] === 'public' ? 'badge-success' : 'badge-warning' ?>">
                            <?= ucfirst($g['visibility']) ?>
                        </span>
                    </td>
                    <td style="padding: var(--space-3);"><?= (int)$g['member_count'] ?></td>
                    <td style="padding: var(--space-3);"><?= (int)$g['post_count'] ?></td>
                    <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars(formatUserDate($g['created_at'])) ?></td>
                    <td style="padding: var(--space-3);">
                        <form method="POST" onsubmit="return confirm('Delete this study group? All discussions and comments will be erased.');" style="margin: 0; display: inline;">
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="group_id" value="<?= $g['id'] ?>">
                            <button type="submit" class="btn btn-danger" style="padding: 3px 8px; font-size: 0.75rem;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($groups)): ?>
                <tr>
                    <td colspan="9" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No study groups found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/admin_footer.php'; ?>
