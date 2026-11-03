<?php
require_once '../config.php';
requireAdmin();

$stmt = $pdo->query("
    SELECT e.*, 
           u_sender.name as sender_name, 
           u_receiver.name as receiver_name,
           s.skill_name as offered_skill
    FROM exchanges e
    JOIN users u_sender ON e.sender_id = u_sender.id
    JOIN users u_receiver ON e.receiver_id = u_receiver.id
    JOIN skills s ON e.offer_skill_id = s.id
    ORDER BY e.created_at DESC
    LIMIT 100
");
$exchanges = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8">
    <h1>Exchanges Management</h1>
    <p>Monitor platform skill exchanges.</p>
</div>

<div class="card" style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border);">
                <th style="padding: var(--space-3);">ID</th>
                <th style="padding: var(--space-3);">Sender</th>
                <th style="padding: var(--space-3);">Receiver</th>
                <th style="padding: var(--space-3);">Exchange Details</th>
                <th style="padding: var(--space-3);">Status</th>
                <th style="padding: var(--space-3);">Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($exchanges as $e): ?>
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: var(--space-3);"><?= $e['id'] ?></td>
                    <td style="padding: var(--space-3);"><a href="../profile.php?id=<?= $e['sender_id'] ?>"><?= htmlspecialchars($e['sender_name']) ?></a></td>
                    <td style="padding: var(--space-3);"><a href="../profile.php?id=<?= $e['receiver_id'] ?>"><?= htmlspecialchars($e['receiver_name']) ?></a></td>
                    <td style="padding: var(--space-3);">
                        <small><strong>Offered:</strong> <?= htmlspecialchars($e['offered_skill']) ?></small><br>
                        <small><strong>Wanted:</strong> <?= htmlspecialchars($e['learn_skill_name']) ?></small>
                    </td>
                    <td style="padding: var(--space-3);">
                        <?php 
                            $status_class = 'badge';
                            if ($e['status'] == 'Active') $status_class .= ' badge-success';
                            elseif ($e['status'] == 'Pending') $status_class .= ' badge-warning';
                            elseif ($e['status'] == 'Rejected') $status_class .= ' badge-danger';
                        ?>
                        <span class="<?= $status_class ?>"><?= $e['status'] ?></span>
                    </td>
                    <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars(formatUserDate($e['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($exchanges)): ?>
                <tr>
                    <td colspan="6" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No exchanges found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/admin_footer.php'; ?>