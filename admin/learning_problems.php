<?php
/**
 * StudHive Admin — Learning Problems Moderation
 * Allows administrators to review and remove inappropriate learning questions.
 */
require_once '../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrfToken(); // Enforce CSRF protection
    
    $target_id = (int)($_POST['problem_id'] ?? 0);
    $action    = $_POST['action'] ?? '';
    
    if ($action === 'delete' && $target_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM learning_problems WHERE id = ?");
        $stmt->execute([$target_id]);
        
        $pdo->prepare("
            INSERT INTO audit_logs (admin_id, action, target_type, target_id)
            VALUES (?, 'Deleted Learning Problem', 'learning_problem', ?)
        ")->execute([getCurrentUserId(), $target_id]);
        
        header("Location: learning_problems.php?deleted=1");
        exit;
    }
}

// Fetch problems with subject and author info
$stmt = $pdo->query("
    SELECT lp.*, s.name AS subject_name, u.name AS author_name,
           (SELECT COUNT(*) FROM problem_responses pr WHERE pr.problem_id = lp.id) AS resp_count
    FROM learning_problems lp
    JOIN subjects s ON lp.subject_id = s.id
    JOIN users u ON lp.user_id = u.id
    ORDER BY lp.created_at DESC
");
$problems = $stmt->fetchAll();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8 space-between align-center flex-wrap">
    <div>
        <h1>Learning Problems</h1>
        <p>Review and moderate student questions posted on the Learn Something board.</p>
    </div>
    <div>
        <span class="badge" style="font-size: 0.9rem; padding: 4px 12px;">Total Questions: <?= count($problems) ?></span>
    </div>
</div>

<?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success mb-6">
        Question successfully removed and action recorded in audit log.
    </div>
<?php endif; ?>

<div class="card" style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border);">
                <th style="padding: var(--space-3);">ID</th>
                <th style="padding: var(--space-3);">Title</th>
                <th style="padding: var(--space-3);">Subject</th>
                <th style="padding: var(--space-3);">Author</th>
                <th style="padding: var(--space-3);">Difficulty</th>
                <th style="padding: var(--space-3);">Status</th>
                <th style="padding: var(--space-3);">Answers</th>
                <th style="padding: var(--space-3);">Posted</th>
                <th style="padding: var(--space-3);">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($problems as $p): ?>
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: var(--space-3);"><?= $p['id'] ?></td>
                    <td style="padding: var(--space-3); font-weight: 500;">
                        <a href="../problem_details.php?id=<?= $p['id'] ?>" target="_blank" style="color: var(--primary);">
                            <?= htmlspecialchars($p['title']) ?>
                        </a>
                    </td>
                    <td style="padding: var(--space-3);"><span class="badge badge-primary"><?= htmlspecialchars($p['subject_name']) ?></span></td>
                    <td style="padding: var(--space-3);"><?= htmlspecialchars($p['author_name']) ?></td>
                    <td style="padding: var(--space-3);"><span class="badge"><?= htmlspecialchars($p['difficulty']) ?></span></td>
                    <td style="padding: var(--space-3);">
                        <span class="badge <?= $p['status'] === 'resolved' ? 'badge-resolved' : 'badge-open' ?>">
                            <?= ucfirst($p['status']) ?>
                        </span>
                    </td>
                    <td style="padding: var(--space-3);"><?= (int)$p['resp_count'] ?></td>
                    <td style="padding: var(--space-3); font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars(formatUserDate($p['created_at'])) ?></td>
                    <td style="padding: var(--space-3);">
                        <form method="POST" onsubmit="return confirm('Delete this learning question?');" style="margin: 0; display: inline;">
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="problem_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-danger" style="padding: 3px 8px; font-size: 0.75rem;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($problems)): ?>
                <tr>
                    <td colspan="9" style="padding: var(--space-6); text-align: center; color: var(--text-muted);">No questions found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/admin_footer.php'; ?>
