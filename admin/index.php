<?php
/**
 * StudHive Admin Dashboard
 * High-level administrative overview of users, questions, contributions,
 * study groups, and moderation reports.
 */
require_once '../config.php';
requireAdmin();

$stats = [];

// Users
$stats['total_users']  = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['active_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Active'")->fetchColumn();

// Pillar A: Learn Something
$stats['total_problems']    = (int)$pdo->query("SELECT COUNT(*) FROM learning_problems")->fetchColumn();
$stats['open_problems']     = (int)$pdo->query("SELECT COUNT(*) FROM learning_problems WHERE status = 'open'")->fetchColumn();
$stats['total_responses']   = (int)$pdo->query("SELECT COUNT(*) FROM problem_responses")->fetchColumn();

// Pillar B: Help Someone
$stats['total_contributions'] = (int)$pdo->query("SELECT COUNT(*) FROM contributions")->fetchColumn();

// Pillar C: Study Together
$stats['total_groups']      = (int)$pdo->query("SELECT COUNT(*) FROM study_groups")->fetchColumn();
$stats['total_memberships'] = (int)$pdo->query("SELECT COUNT(*) FROM group_members WHERE status = 'active'")->fetchColumn();

// Moderation
$stats['pending_reports']   = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Pending'")->fetchColumn();

// Recent Audit Logs
$stmt_audit = $pdo->query("
    SELECT al.*, u.name AS admin_name
    FROM audit_logs al
    JOIN users u ON al.admin_id = u.id
    ORDER BY al.created_at DESC
    LIMIT 5
");
$recent_audits = $stmt_audit->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8 space-between align-center flex-wrap">
    <div>
        <h1>StudHive Admin Dashboard</h1>
        <p>Platform overview across all three peer-learning pillars.</p>
    </div>
    <div class="flex gap-2">
        <a href="users.php" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.85rem;">Manage Users</a>
        <a href="announcements.php" class="btn" style="padding: 6px 12px; font-size: 0.85rem;">+ New Announcement</a>
    </div>
</div>

<!-- Primary Stats Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: var(--space-6); margin-bottom: var(--space-8);">
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center;">
        <h2 style="margin: 0; font-size: 2.25rem; color: var(--primary);"><?= $stats['total_users'] ?></h2>
        <span class="text-muted text-sm">Total Students (<?= $stats['active_users'] ?> Active)</span>
    </div>
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center; border-top: 3px solid var(--primary);">
        <h2 style="margin: 0; font-size: 2.25rem; color: var(--primary);"><?= $stats['total_problems'] ?></h2>
        <span class="text-muted text-sm">Learning Questions (<?= $stats['open_problems'] ?> Open)</span>
    </div>
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center; border-top: 3px solid var(--success);">
        <h2 style="margin: 0; font-size: 2.25rem; color: var(--success);"><?= $stats['total_contributions'] ?></h2>
        <span class="text-muted text-sm">Knowledge Contributions</span>
    </div>
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center; border-top: 3px solid #8B5CF6;">
        <h2 style="margin: 0; font-size: 2.25rem; color: #8B5CF6;"><?= $stats['total_groups'] ?></h2>
        <span class="text-muted text-sm">Study Circles (<?= $stats['total_memberships'] ?> Members)</span>
    </div>
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center;">
        <h2 style="margin: 0; font-size: 2.25rem; color: var(--warning);"><?= $stats['pending_reports'] ?></h2>
        <span class="text-muted text-sm">Pending Reports</span>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);" class="profile-grid">
    <!-- Recent Admin Audit Activity -->
    <div class="card" style="margin: 0;">
        <h3 class="mb-4">Recent Audit Actions</h3>
        <?php if (empty($recent_audits)): ?>
            <p class="text-muted text-sm">No recent administrative actions recorded.</p>
        <?php else: ?>
            <div class="flex-col gap-2">
                <?php foreach ($recent_audits as $al): ?>
                    <div style="background: var(--bg); padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border); font-size: 0.85rem;">
                        <div class="space-between align-center">
                            <strong><?= htmlspecialchars($al['action']) ?></strong>
                            <span class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars(formatUserDate($al['created_at'])) ?></span>
                        </div>
                        <span class="text-muted">by <?= htmlspecialchars($al['admin_name']) ?> (<?= htmlspecialchars($al['target_type']) ?> #<?= (int)$al['target_id'] ?>)</span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-3">
                <a href="audit_logs.php" class="text-sm">View all audit logs →</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Moderation & System Status -->
    <div class="card" style="margin: 0;">
        <h3 class="mb-4">Moderation & Platform Health</h3>
        <?php if ($stats['pending_reports'] > 0): ?>
            <div class="alert alert-warning mb-4">
                ⚠️ You have <?= $stats['pending_reports'] ?> pending user reports requiring review.
                <a href="reports.php" style="color: inherit; text-decoration: underline; margin-left: 6px;">Review Reports</a>
            </div>
        <?php else: ?>
            <div class="alert alert-success mb-4" style="background: var(--success-bg); color: var(--success); border-color: #A7F3D0;">
                ✓ All clear. No pending content reports.
            </div>
        <?php endif; ?>

        <div style="background: var(--bg); padding: var(--space-4); border-radius: var(--radius-sm); font-size: 0.9rem;">
            <div class="space-between py-1" style="border-bottom: 1px solid var(--border);">
                <span class="text-muted">Database Connection:</span>
                <strong style="color: var(--success);">Connected (PDO MariaDB/MySQL)</strong>
            </div>
            <div class="space-between py-1" style="border-bottom: 1px solid var(--border);">
                <span class="text-muted">Total Explanations Posted:</span>
                <strong><?= $stats['total_responses'] ?></strong>
            </div>
            <div class="space-between py-1">
                <span class="text-muted">CSRF Protection:</span>
                <strong style="color: var(--success);">Enabled Global</strong>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>
