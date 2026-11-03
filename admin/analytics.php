<?php
require_once '../config.php';
requireAdmin();

$stats = [];

// New users in last 30 days
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stats['new_users'] = $stmt->fetchColumn();

// Most popular skills (offered)
$stmt = $pdo->query("SELECT skill_name, COUNT(*) as count FROM skills GROUP BY skill_name ORDER BY count DESC LIMIT 5");
$stats['popular_skills'] = $stmt->fetchAll();

// Most requested skills
$stmt = $pdo->query("SELECT want_to_learn, COUNT(*) as count FROM requirements WHERE status = 'Active' GROUP BY want_to_learn ORDER BY count DESC LIMIT 5");
$stats['requested_skills'] = $stmt->fetchAll();

// Exchange Success Rate
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM exchanges GROUP BY status");
$exchange_status = [];
$total_exchanges = 0;
while ($row = $stmt->fetch()) {
    $exchange_status[$row['status']] = $row['count'];
    $total_exchanges += $row['count'];
}

include 'includes/admin_header.php';
?>

<div class="page-header mb-8">
    <h1>Analytics</h1>
    <p>Platform performance and engagement metrics.</p>
</div>

<div class="profile-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
    <div class="card">
        <h3 class="mb-4">Most Offered Skills</h3>
        <ul style="list-style: none; padding: 0;">
            <?php foreach ($stats['popular_skills'] as $s): ?>
                <li class="space-between mb-2" style="padding: var(--space-2) 0; border-bottom: 1px solid var(--border);">
                    <span><?= htmlspecialchars($s['skill_name']) ?></span>
                    <span class="badge"><?= $s['count'] ?> users</span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="card">
        <h3 class="mb-4">Most Requested Skills</h3>
        <ul style="list-style: none; padding: 0;">
            <?php foreach ($stats['requested_skills'] as $s): ?>
                <li class="space-between mb-2" style="padding: var(--space-2) 0; border-bottom: 1px solid var(--border);">
                    <span><?= htmlspecialchars($s['want_to_learn']) ?></span>
                    <span class="badge" style="background: var(--warning-bg); color: var(--warning);"><?= $s['count'] ?> requests</span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    
    <div class="card">
        <h3 class="mb-4">Exchange Lifecycle</h3>
        <ul style="list-style: none; padding: 0;">
            <li class="space-between mb-2" style="padding: var(--space-2) 0; border-bottom: 1px solid var(--border);">
                <span>Total Exchanges Initiated</span>
                <strong><?= $total_exchanges ?></strong>
            </li>
            <li class="space-between mb-2" style="padding: var(--space-2) 0; border-bottom: 1px solid var(--border);">
                <span>Completed</span>
                <strong style="color: var(--success);"><?= $exchange_status['Completed'] ?? 0 ?></strong>
            </li>
            <li class="space-between mb-2" style="padding: var(--space-2) 0; border-bottom: 1px solid var(--border);">
                <span>Active</span>
                <strong style="color: var(--info, #2563EB);"><?= $exchange_status['Active'] ?? 0 ?></strong>
            </li>
            <li class="space-between mb-2" style="padding: var(--space-2) 0; border-bottom: 1px solid var(--border);">
                <span>Pending</span>
                <strong style="color: var(--warning);"><?= $exchange_status['Pending'] ?? 0 ?></strong>
            </li>
            <li class="space-between mb-2" style="padding: var(--space-2) 0; border-bottom: 1px solid var(--border);">
                <span>Rejected</span>
                <strong style="color: var(--error);"><?= $exchange_status['Rejected'] ?? 0 ?></strong>
            </li>
        </ul>
    </div>
    
    <div class="card">
        <h3 class="mb-4">Growth (Last 30 Days)</h3>
        <div style="text-align: center; padding: var(--space-6);">
            <h2 style="font-size: 3rem; color: var(--primary); margin: 0;"><?= $stats['new_users'] ?></h2>
            <p class="text-muted">New Users Joined</p>
        </div>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>