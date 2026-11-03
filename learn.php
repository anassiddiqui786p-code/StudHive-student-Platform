<?php
/**
 * StudHive — Feature A: Learn Something
 * Displays the student learning problems board with subject, difficulty,
 * status filtering, and search functionality.
 */
require_once 'config.php';

// Retrieve filter parameters from GET request
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$difficulty = isset($_GET['difficulty']) ? trim($_GET['difficulty']) : '';
$status     = isset($_GET['status']) ? trim($_GET['status']) : '';
$search     = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build dynamic SQL query safely with prepared parameters
$sql = "
    SELECT lp.*, s.name AS subject_name, u.name AS author_name, u.profile_image,
           (SELECT COUNT(*) FROM problem_responses pr WHERE pr.problem_id = lp.id) AS response_count
    FROM learning_problems lp
    JOIN subjects s ON lp.subject_id = s.id
    JOIN users u ON lp.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($subject_id > 0) {
    $sql .= " AND lp.subject_id = ?";
    $params[] = $subject_id;
}
if (!empty($difficulty) && in_array($difficulty, ['Beginner', 'Intermediate', 'Advanced'])) {
    $sql .= " AND lp.difficulty = ?";
    $params[] = $difficulty;
}
if (!empty($status) && in_array($status, ['open', 'resolved'])) {
    $sql .= " AND lp.status = ?";
    $params[] = $status;
}
if (!empty($search)) {
    $sql .= " AND (lp.title LIKE ? OR lp.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY (lp.status = 'open') DESC, lp.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$problems = $stmt->fetchAll();

// Fetch subjects for filter dropdown
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header space-between align-center mb-8 flex-wrap">
    <div>
        <h1>Learn Something</h1>
        <p>Browse specific questions posted by students or ask for help with a concept.</p>
    </div>
    <div>
        <?php if (isLoggedIn()): ?>
            <a href="create_problem.php" class="btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Ask a Question
            </a>
        <?php else: ?>
            <a href="login.php" class="btn">Login to Ask a Question</a>
        <?php endif; ?>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card mb-6" style="padding: var(--space-4);">
    <form method="GET" action="learn.php" class="flex flex-wrap gap-4 align-center">
        <div style="flex: 2; min-width: 200px;">
            <input type="text" name="search" class="form-control" placeholder="Search problems by keyword..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div style="flex: 1; min-width: 150px;">
            <select name="subject_id" class="form-control">
                <option value="0">All Subjects</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $subject_id == $s['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="flex: 1; min-width: 140px;">
            <select name="difficulty" class="form-control">
                <option value="">All Difficulties</option>
                <option value="Beginner" <?= $difficulty === 'Beginner' ? 'selected' : '' ?>>Beginner</option>
                <option value="Intermediate" <?= $difficulty === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
                <option value="Advanced" <?= $difficulty === 'Advanced' ? 'selected' : '' ?>>Advanced</option>
            </select>
        </div>
        <div style="flex: 1; min-width: 120px;">
            <select name="status" class="form-control">
                <option value="">All Statuses</option>
                <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="resolved" <?= $status === 'resolved' ? 'selected' : '' ?>>Resolved</option>
            </select>
        </div>
        <div>
            <button type="submit" class="btn">Filter</button>
            <?php if (!empty($search) || $subject_id > 0 || !empty($difficulty) || !empty($status)): ?>
                <a href="learn.php" class="btn btn-outline" style="margin-left: 4px;">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Learning Problems List -->
<?php if (empty($problems)): ?>
    <div class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" /></svg>
        <h3>No learning problems found</h3>
        <p>No questions match your current filters. Try adjusting your search or be the first to ask!</p>
        <?php if (isLoggedIn()): ?>
            <a href="create_problem.php" class="btn btn-outline mt-4">Ask a Question</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="flex-col gap-4">
        <?php foreach ($problems as $p): ?>
            <?php
            $diff_class = 'badge-beginner';
            if ($p['difficulty'] === 'Intermediate') $diff_class = 'badge-intermediate';
            if ($p['difficulty'] === 'Advanced') $diff_class = 'badge-advanced';
            $status_class = ($p['status'] === 'resolved') ? 'badge-resolved' : 'badge-open';
            ?>
            <div class="card" style="margin-bottom: 0;">
                <div class="flex gap-4 stack-mobile">
                    <div style="flex-shrink: 0;">
                        <?= renderUserAvatar($p['profile_image'] ?? null, $p['author_name'], 48) ?>
                    </div>
                    <div style="flex-grow: 1; min-width: 0;">
                        <div class="space-between flex-wrap gap-2 mb-2">
                            <div class="flex align-center gap-2 flex-wrap">
                                <span class="badge badge-primary"><?= htmlspecialchars($p['subject_name']) ?></span>
                                <span class="badge <?= $diff_class ?>"><?= htmlspecialchars($p['difficulty']) ?></span>
                                <span class="badge <?= $status_class ?>"><?= ucfirst(htmlspecialchars($p['status'])) ?></span>
                            </div>
                            <span class="text-sm text-muted">
                                <?= htmlspecialchars(formatUserDate($p['created_at'])) ?>
                            </span>
                        </div>

                        <h3 style="margin-bottom: var(--space-2); font-size: 1.15rem;">
                            <a href="problem_details.php?id=<?= $p['id'] ?>" style="color: var(--text-main); text-decoration: none;">
                                <?= htmlspecialchars($p['title']) ?>
                            </a>
                        </h3>

                        <p class="text-muted text-sm mb-4" style="line-height: 1.6;">
                            <?php
                            $desc_preview = htmlspecialchars($p['description']);
                            if (strlen($desc_preview) > 180) {
                                $desc_preview = substr($desc_preview, 0, 180) . '...';
                            }
                            echo $desc_preview;
                            ?>
                        </p>

                        <div class="space-between align-center flex-wrap gap-2 pt-2" style="border-top: 1px solid var(--border);">
                            <div class="text-sm text-muted flex align-center gap-2">
                                <span>Asked by <strong><?= htmlspecialchars($p['author_name']) ?></strong></span>
                                <span>•</span>
                                <span>💬 <?= (int)$p['response_count'] ?> <?= $p['response_count'] == 1 ? 'response' : 'responses' ?></span>
                            </div>
                            <div>
                                <a href="problem_details.php?id=<?= $p['id'] ?>" class="btn btn-outline" style="padding: 6px 14px; font-size: 0.85rem;">
                                    View & Answer
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
