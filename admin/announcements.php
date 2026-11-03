<?php
require_once '../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection
    
    if (isset($_POST['create'])) {
        $title = trim($_POST['title']);
        $desc = trim($_POST['description']);
        $cta = trim($_POST['cta_text']);
        $link = trim($_POST['cta_link']);
        
        // Ensure link uses safe http/https scheme if provided
        if (!empty($link)) {
            $scheme = parse_url($link, PHP_URL_SCHEME);
            if (!in_array(strtolower($scheme ?? ''), ['http', 'https'])) {
                $link = '';
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO announcements (title, description, cta_text, cta_link, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $desc, $cta, $link, getCurrentUserId()]);
        $announcement_id = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_type, target_id) VALUES (?, 'Created Announcement', 'announcement', ?)")->execute([getCurrentUserId(), $announcement_id]);
        
        // Notify all verified users with direct link to announcement
        $ann_link = "explore.php?announcement_id=" . $announcement_id;
        $stmt_users = $pdo->query("SELECT id FROM users WHERE status = 'Active'");
        while ($u = $stmt_users->fetch()) {
            addNotification($pdo, $u['id'], "Announcement: $title", $ann_link, 'announcement');
        }
        
    } elseif (isset($_POST['toggle'])) {
        $id = $_POST['id'];
        $active = $_POST['is_active'] ? 0 : 1;
        $pdo->prepare("UPDATE announcements SET is_active = ? WHERE id = ?")->execute([$active, $id]);
    }
    header("Location: announcements.php");
    exit;
}

$stmt = $pdo->query("SELECT a.*, u.name as creator_name FROM announcements a JOIN users u ON a.created_by = u.id ORDER BY a.created_at DESC");
$announcements = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8 space-between align-center">
    <div>
        <h1>Announcements</h1>
        <p>Broadcast messages to all users.</p>
    </div>
</div>

<div class="profile-grid" style="display: grid; grid-template-columns: 1fr 2fr; gap: var(--space-6);">
    <div class="card">
        <h3 class="mb-4">Create Announcement</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3" required></textarea>
            </div>
            <div class="form-group">
                <label>CTA Text (Optional)</label>
                <input type="text" name="cta_text" class="form-control" placeholder="e.g. Read More">
            </div>
            <div class="form-group">
                <label>CTA Link (Optional)</label>
                <input type="url" name="cta_link" class="form-control" placeholder="https://...">
            </div>
            <button type="submit" name="create" class="btn w-full">Broadcast Announcement</button>
            <small class="text-muted mt-2 block" style="display: block;">This will notify all active verified users immediately.</small>
        </form>
    </div>
    
    <div class="card" style="overflow-x: auto;">
        <h3 class="mb-4">History</h3>
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid var(--border);">
                    <th style="padding: var(--space-3);">Title</th>
                    <th style="padding: var(--space-3);">Creator</th>
                    <th style="padding: var(--space-3);">Status</th>
                    <th style="padding: var(--space-3);">Date</th>
                    <th style="padding: var(--space-3);">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($announcements as $a): ?>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: var(--space-3); font-weight: 500;"><?= htmlspecialchars($a['title']) ?></td>
                        <td style="padding: var(--space-3);"><?= htmlspecialchars($a['creator_name']) ?></td>
                        <td style="padding: var(--space-3);">
                            <?= $a['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge">Inactive</span>' ?>
                        </td>
                        <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= formatUserDateTime($a['created_at']) ?></td>
                        <td style="padding: var(--space-3);">
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                <input type="hidden" name="is_active" value="<?= $a['is_active'] ?>">
                                <button type="submit" name="toggle" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem;">
                                    <?= $a['is_active'] ? 'Deactivate' : 'Activate' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($announcements)): ?>
                    <tr>
                        <td colspan="5" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No announcements yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>
