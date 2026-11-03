<?php
/**
 * StudHive — Feature B: Help Someone (Knowledge Sharing)
 * Allows students to browse community notes, explanations, code snippets,
 * and filter by subject or search by keyword.
 */
require_once 'config.php';

$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$search     = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query safely with prepared statements
$sql = "
    SELECT c.*, s.name AS subject_name, u.name AS author_name, u.profile_image
    FROM contributions c
    JOIN subjects s ON c.subject_id = s.id
    JOIN users u ON c.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($subject_id > 0) {
    $sql .= " AND c.subject_id = ?";
    $params[] = $subject_id;
}
if (!empty($search)) {
    $sql .= " AND (c.title LIKE ? OR c.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY c.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$contributions = $stmt->fetchAll();

// Fetch subjects for filter dropdown
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header space-between align-center mb-8 flex-wrap">
    <div>
        <h1>Help Someone</h1>
        <p>Browse student notes, code explanations, and useful resources — or share your own knowledge!</p>
    </div>
    <div>
        <?php if (isLoggedIn()): ?>
            <a href="create_contribution.php" class="btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Share Knowledge
            </a>
        <?php else: ?>
            <a href="login.php" class="btn">Login to Share</a>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success mb-6">
        🌟 Thank you for contributing! Your explanation has been added to the community knowledge base.
    </div>
<?php endif; ?>

<!-- Search & Filter Card -->
<div class="card mb-6" style="padding: var(--space-4);">
    <form method="GET" action="contributions.php" class="flex flex-wrap gap-4 align-center">
        <div style="flex: 2; min-width: 220px;">
            <input type="text" name="search" class="form-control" placeholder="Search notes or concepts..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div style="flex: 1; min-width: 180px;">
            <select name="subject_id" class="form-control">
                <option value="0">All Subjects</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $subject_id == $s['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <button type="submit" class="btn">Filter</button>
            <?php if (!empty($search) || $subject_id > 0): ?>
                <a href="contributions.php" class="btn btn-outline" style="margin-left: 4px;">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Contributions Feed -->
<?php if (empty($contributions)): ?>
    <div class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
        <h3>No contributions found</h3>
        <p>No knowledge notes match your search. Have an explanation or helpful tip? Share it with your peers!</p>
        <?php if (isLoggedIn()): ?>
            <a href="create_contribution.php" class="btn btn-outline mt-4">Share Knowledge</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="flex-col gap-6">
        <?php foreach ($contributions as $c): ?>
            <div class="card" style="margin-bottom: 0;">
                <div class="card-header pb-3 mb-3">
                    <div class="space-between flex-wrap gap-2 mb-2">
                        <span class="badge badge-primary"><?= htmlspecialchars($c['subject_name']) ?></span>
                        <span class="text-sm text-muted"><?= htmlspecialchars(formatUserDate($c['created_at'])) ?></span>
                    </div>

                    <h2 style="font-size: 1.35rem; margin-bottom: var(--space-2);">
                        <?= htmlspecialchars($c['title']) ?>
                    </h2>

                    <div class="flex align-center gap-2">
                        <?= renderUserAvatar($c['profile_image'] ?? null, $c['author_name'], 28) ?>
                        <span class="text-sm text-muted">Shared by <strong><?= htmlspecialchars($c['author_name']) ?></strong></span>
                    </div>
                </div>

                <!-- Content Explanation -->
                <div class="mb-4" style="line-height: 1.7; white-space: pre-wrap; font-size: 0.95rem;"><?= htmlspecialchars($c['content']) ?></div>

                <!-- Code Snippet (if any) -->
                <?php if (!empty($c['code_snippet'])): ?>
                    <div class="mb-4">
                        <pre class="code-block"><code><?= htmlspecialchars($c['code_snippet']) ?></code></pre>
                    </div>
                <?php endif; ?>

                <!-- Helpful Resource Link (if any) -->
                <?php if (!empty($c['resource_url'])): ?>
                    <div class="pt-2" style="border-top: 1px solid var(--border);">
                        <a href="<?= htmlspecialchars($c['resource_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-sm" style="display: inline-flex; align-items: center; gap: 4px; word-break: break-all;">
                            🔗 <?= htmlspecialchars($c['resource_url']) ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
