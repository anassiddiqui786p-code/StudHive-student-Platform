<?php
require_once '../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrfToken(); // Enforce CSRF protection
    
    $report_id = $_POST['report_id'];
    $action = $_POST['action'];
    
    if (in_array($action, ['Under Review', 'Resolved', 'Dismissed'])) {
        $stmt = $pdo->prepare("UPDATE reports SET status = ? WHERE id = ?");
        $stmt->execute([$action, $report_id]);
        $pdo->prepare("INSERT INTO audit_logs (admin_id, action, target_type, target_id) VALUES (?, ?, 'report', ?)")->execute([getCurrentUserId(), "Changed report status to $action", $report_id]);
    }
    header("Location: reports.php");
    exit;
}

$stmt = $pdo->query("
    SELECT r.*, 
           u_reporter.name as reporter_name, 
           u_reported.name as reported_name
    FROM reports r 
    JOIN users u_reporter ON r.reported_by = u_reporter.id
    LEFT JOIN users u_reported ON r.reported_user_id = u_reported.id
    ORDER BY r.created_at DESC 
    LIMIT 100
");
$reports = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8">
    <h1>Reports & Moderation</h1>
    <p>Review and act on user reports.</p>
</div>

<div class="card" style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border);">
                <th style="padding: var(--space-3);">ID</th>
                <th style="padding: var(--space-3);">Type / Target</th>
                <th style="padding: var(--space-3);">Reporter</th>
                <th style="padding: var(--space-3);">Reason</th>
                <th style="padding: var(--space-3);">Status</th>
                <th style="padding: var(--space-3);">Date</th>
                <th style="padding: var(--space-3);">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reports as $r): ?>
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: var(--space-3);"><?= $r['id'] ?></td>
                    <td style="padding: var(--space-3);">
                        <span class="badge" style="background: var(--surface); margin-bottom: 4px; display: inline-block;"><?= strtoupper($r['target_type']) ?></span><br>
                        <small>ID: <?= $r['target_id'] ?></small>
                        <?php if ($r['reported_name']): ?>
                            <br><small>User: <?= htmlspecialchars($r['reported_name']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td style="padding: var(--space-3);"><a href="../profile.php?id=<?= $r['reported_by'] ?>"><?= htmlspecialchars($r['reporter_name']) ?></a></td>
                    <td style="padding: var(--space-3); max-width: 250px;"><?= htmlspecialchars($r['reason']) ?></td>
                    <td style="padding: var(--space-3);">
                        <?php 
                            $bg = 'var(--surface)';
                            $col = 'var(--text-main)';
                            if ($r['status'] == 'Pending') { $bg = 'var(--warning-bg)'; $col = 'var(--warning)'; }
                            if ($r['status'] == 'Under Review') { $bg = 'var(--info-bg, #DBEAFE)'; $col = 'var(--info, #2563EB)'; }
                            if ($r['status'] == 'Resolved') { $bg = 'var(--success-bg)'; $col = 'var(--success)'; }
                            if ($r['status'] == 'Dismissed') { $bg = 'var(--bg)'; $col = 'var(--text-muted)'; }
                        ?>
                        <span class="badge" style="background: <?= $bg ?>; color: <?= $col ?>; border-color: <?= $col ?>;"><?= $r['status'] ?></span>
                    </td>
                    <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars(formatUserDateTime($r['created_at'])) ?></td>
                    <td style="padding: var(--space-3);">
                        <form method="POST" style="display:flex; flex-direction: column; gap: 4px;">
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                            <select name="action" class="form-control" style="padding: 2px 4px; font-size: 0.8rem; height: auto;" onchange="this.form.submit()">
                                <option value="">Change Status...</option>
                                <option value="Pending" disabled>Pending</option>
                                <option value="Under Review">Under Review</option>
                                <option value="Resolved">Resolved</option>
                                <option value="Dismissed">Dismissed</option>
                            </select>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($reports)): ?>
                <tr>
                    <td colspan="7" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No reports found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/admin_footer.php'; ?>
