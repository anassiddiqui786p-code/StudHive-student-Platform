<?php
require_once '../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrfToken(); // Enforce CSRF protection
    requireSuperAdmin();
    
    $target_id = $_POST['skill_id'];
    $action = $_POST['action'];
    
    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ?");
        $stmt->execute([$target_id]);
        $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_type, target_id) VALUES (?, 'Deleted Skill', 'skill', ?)")->execute([getCurrentUserId(), $target_id]);
    }
    header("Location: skills.php");
    exit;
}

$stmt = $pdo->query("SELECT s.*, u.name as user_name FROM skills s JOIN users u ON s.user_id = u.id ORDER BY s.created_at DESC LIMIT 100");
$skills = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8">
    <h1>Skills Management</h1>
    <p>View and moderate listed skills.</p>
</div>

<div class="card" style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border);">
                <th style="padding: var(--space-3);">ID</th>
                <th style="padding: var(--space-3);">Skill Name</th>
                <th style="padding: var(--space-3);">Level</th>
                <th style="padding: var(--space-3);">User</th>
                <th style="padding: var(--space-3);">Added</th>
                <th style="padding: var(--space-3);">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($skills as $s): ?>
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: var(--space-3);"><?= $s['id'] ?></td>
                    <td style="padding: var(--space-3); font-weight: 500;"><?= htmlspecialchars($s['skill_name']) ?></td>
                    <td style="padding: var(--space-3);"><span class="badge" style="background: var(--primary-light); color: var(--primary);"><?= $s['level'] ?></span></td>
                    <td style="padding: var(--space-3);"><a href="../profile.php?id=<?= $s['user_id'] ?>" style="color: var(--primary); text-decoration: none;"><?= htmlspecialchars($s['user_name']) ?></a></td>
                    <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars(formatUserDate($s['created_at'])) ?></td>
                    <td style="padding: var(--space-3);">
                        <?php if (isSuperAdmin()): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                <input type="hidden" name="skill_id" value="<?= $s['id'] ?>">
                                <button type="submit" name="action" value="delete" class="btn" style="padding: 4px 8px; font-size: 0.8rem; background: var(--error); border-color: var(--error);" onclick="return confirm('Delete this skill?');">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($skills)): ?>
                <tr>
                    <td colspan="6" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No skills found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/admin_footer.php'; ?>
