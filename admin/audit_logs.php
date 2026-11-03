<?php
require_once '../config.php';
requireSuperAdmin(); // Only super admins should view audit logs

$stmt = $pdo->query("
    SELECT a.*, u.name as admin_name 
    FROM audit_logs a 
    JOIN users u ON a.admin_id = u.id 
    ORDER BY a.created_at DESC 
    LIMIT 200
");
$logs = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8">
    <h1>Audit Logs</h1>
    <p>Permanent record of administrative actions.</p>
</div>

<div class="card" style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border);">
                <th style="padding: var(--space-3);">Timestamp</th>
                <th style="padding: var(--space-3);">Admin</th>
                <th style="padding: var(--space-3);">Action</th>
                <th style="padding: var(--space-3);">Target Type</th>
                <th style="padding: var(--space-3);">Target ID</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $l): ?>
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: var(--space-3); font-size: 0.825rem; color: var(--text-main);">
                        <strong><?= htmlspecialchars(formatUserDateTimeWithTz($l['created_at'])) ?></strong><br>
                        <small class="text-muted" style="font-size: 0.75rem;">UTC: <?= htmlspecialchars(formatUserDateTime($l['created_at'], 'Y-m-d H:i:s', 'UTC')) ?></small>
                    </td>
                    <td style="padding: var(--space-3); font-weight: 500;"><?= htmlspecialchars($l['admin_name']) ?></td>
                    <td style="padding: var(--space-3);"><?= htmlspecialchars($l['action']) ?></td>
                    <td style="padding: var(--space-3);"><?= htmlspecialchars($l['target_type']) ?></td>
                    <td style="padding: var(--space-3);"><?= $l['target_id'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($logs)): ?>
                <tr>
                    <td colspan="5" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No logs found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/admin_footer.php'; ?>