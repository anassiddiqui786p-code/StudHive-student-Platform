<?php
require_once '../config.php';
requireAdmin();

$health = [];
$health['db'] = true; // since config.php connects

$stmt = $pdo->query("SELECT COUNT(*) FROM email_logs WHERE status = 'Failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
$failed_emails = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT * FROM email_logs ORDER BY created_at DESC LIMIT 10");
$email_logs = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8">
    <h1>System Health</h1>
    <p>Monitor platform infrastructure and email delivery.</p>
</div>

<div class="profile-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
    <div class="card">
        <h3 class="mb-4">Core Services</h3>
        <ul style="list-style: none; padding: 0;">
            <li class="space-between mb-4 pb-4 border-b" style="border-bottom: 1px solid var(--border);">
                <div>
                    <strong>Database</strong><br>
                    <span class="text-sm text-muted">MySQL Connection</span>
                </div>
                <span class="badge badge-success">Operational</span>
            </li>
            <li class="space-between mb-4 pb-4 border-b" style="border-bottom: 1px solid var(--border);">
                <div>
                    <strong>System Email Service</strong><br>
                    <span class="text-sm text-muted"><?= $failed_emails ?> failures in last 24h</span>
                </div>
                <?= $failed_emails > 0 ? '<span class="badge badge-warning">Degraded</span>' : '<span class="badge badge-success">Operational</span>' ?>
            </li>
        </ul>
    </div>
    
    <div class="card" style="overflow-x: auto;">
        <h3 class="mb-4">Recent Email Logs</h3>
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid var(--border);">
                    <th style="padding: var(--space-3);">Recipient</th>
                    <th style="padding: var(--space-3);">Status</th>
                    <th style="padding: var(--space-3);">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($email_logs as $e): ?>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: var(--space-3);"><?= htmlspecialchars($e['recipient']) ?></td>
                        <td style="padding: var(--space-3);">
                            <?= $e['status'] === 'Sent' ? '<span class="badge badge-success">Sent</span>' : '<span class="badge badge-error">Failed</span>' ?>
                        </td>
                        <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars(formatUserDateTime($e['created_at'], 'M j, g:i A')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($email_logs)): ?>
                    <tr>
                        <td colspan="3" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No email logs found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>
