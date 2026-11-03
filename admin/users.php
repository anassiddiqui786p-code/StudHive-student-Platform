<?php
require_once '../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrfToken(); // Enforce CSRF protection
    requireSuperAdmin(); // Only super admin can change status and role
    
    $target_id = $_POST['user_id'];
    $action = $_POST['action'];
    
    if ($action === 'suspend') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'Suspended' WHERE id = ?");
        $stmt->execute([$target_id]);
        $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_type, target_id) VALUES (?, 'Suspended User', 'user', ?)")->execute([getCurrentUserId(), $target_id]);
    } elseif ($action === 'restore') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'Active' WHERE id = ?");
        $stmt->execute([$target_id]);
        $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_type, target_id) VALUES (?, 'Restored User', 'user', ?)")->execute([getCurrentUserId(), $target_id]);
    }
    header("Location: users.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8 space-between align-center">
    <div>
        <h1>Users</h1>
        <p>Manage platform users.</p>
    </div>
</div>

<div class="card" style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border);">
                <th style="padding: var(--space-3);">ID</th>
                <th style="padding: var(--space-3);">Name</th>
                <th style="padding: var(--space-3);">Email</th>
                <th style="padding: var(--space-3);">Role</th>
                <th style="padding: var(--space-3);">Verified</th>
                <th style="padding: var(--space-3);">Status</th>
                <th style="padding: var(--space-3);">Joined</th>
                <th style="padding: var(--space-3);">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: var(--space-3);"><?= $u['id'] ?></td>
                    <td style="padding: var(--space-3); font-weight: 500;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <?= renderUserAvatar($u['profile_image'], $u['name'], 32, true) ?>
                            <span><?= htmlspecialchars($u['name']) ?></span>
                        </div>
                    </td>
                    <td style="padding: var(--space-3);"><?= htmlspecialchars($u['email']) ?></td>
                    <td style="padding: var(--space-3);"><span class="badge" style="background: var(--surface);"><?= $u['role'] ?></span></td>
                    <td style="padding: var(--space-3);">
                        <?= $u['is_verified'] ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-warning">No</span>' ?>
                    </td>
                    <td style="padding: var(--space-3);">
                        <?= $u['status'] === 'Active' ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-error">Suspended</span>' ?>
                    </td>
                    <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars(formatUserDate($u['created_at'])) ?></td>
                    <td style="padding: var(--space-3);">
                        <a href="../profile.php?id=<?= $u['id'] ?>" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem;" target="_blank">View</a>
                        <?php if (isSuperAdmin() && $u['id'] != getCurrentUserId()): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <?php if ($u['status'] === 'Active'): ?>
                                    <button type="submit" name="action" value="suspend" class="btn" style="padding: 4px 8px; font-size: 0.8rem; background: var(--error); border-color: var(--error);" onclick="return confirm('Suspend user?');">Suspend</button>
                                <?php else: ?>
                                    <button type="submit" name="action" value="restore" class="btn btn-success" style="padding: 4px 8px; font-size: 0.8rem;" onclick="return confirm('Restore user?');">Restore</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/admin_footer.php'; ?>
