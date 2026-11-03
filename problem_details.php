<?php
/**
 * StudHive — Problem Details & Responses
 * Displays a specific learning question, community answers, resolution controls,
 * response submission form, and related subject contributions.
 */
require_once 'config.php';

$problem_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($problem_id <= 0) {
    header("Location: learn.php");
    exit;
}

// Fetch problem details with author and subject information
$stmt = $pdo->prepare("
    SELECT lp.*, s.name AS subject_name, u.name AS author_name, u.profile_image, u.id AS author_id
    FROM learning_problems lp
    JOIN subjects s ON lp.subject_id = s.id
    JOIN users u ON lp.user_id = u.id
    WHERE lp.id = ?
");
$stmt->execute([$problem_id]);
$problem = $stmt->fetch();

if (!$problem) {
    header("Location: learn.php");
    exit;
}

$current_user_id = getCurrentUserId();
$is_author = isLoggedIn() && ($current_user_id == $problem['author_id']);
$is_mod    = isAdmin();
$can_manage_status = $is_author || $is_mod;

$feedback_msg = '';
$feedback_type = '';

// Handle POST actions: Status Toggle or New Response
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection
    requireLogin();

    $action = $_POST['action'] ?? '';

    // Action 1: Toggle Problem Resolution Status (Author or Admin only)
    if ($action === 'toggle_status') {
        if (!$can_manage_status) {
            http_response_code(403);
            die('403 Forbidden: You do not have permission to modify this problem status.');
        }

        $new_status = ($problem['status'] === 'open') ? 'resolved' : 'open';
        $stmt_status = $pdo->prepare("UPDATE learning_problems SET status = ? WHERE id = ?");
        $stmt_status->execute([$new_status, $problem_id]);

        $feedback_msg = ($new_status === 'resolved') 
            ? "Problem marked as resolved! Great job learning together." 
            : "Problem reopened.";
        $feedback_type = "success";

        // Refresh problem data
        $problem['status'] = $new_status;
    }

    // Action 2: Post an Answer / Response
    elseif ($action === 'post_response') {
        $response_text = trim($_POST['response_text'] ?? '');
        $code_snippet  = trim($_POST['code_snippet'] ?? '');
        $resource_url  = trim($_POST['resource_url'] ?? '');

        if (empty($response_text)) {
            $feedback_msg = "Please write an explanation or answer.";
            $feedback_type = "error";
        } elseif (!empty($resource_url) && (!filter_var($resource_url, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $resource_url))) {
            $feedback_msg = "Resource URL must be a valid web link starting with http:// or https://";
            $feedback_type = "error";
        } else {
            $stmt_resp = $pdo->prepare("
                INSERT INTO problem_responses (problem_id, user_id, response_text, code_snippet, resource_url)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt_resp->execute([
                $problem_id,
                $current_user_id,
                $response_text,
                !empty($code_snippet) ? $code_snippet : null,
                !empty($resource_url) ? $resource_url : null
            ]);

            // Create notification for question author if responder is a different user
            if ($problem['author_id'] != $current_user_id) {
                $responder_name = getCurrentUserName();
                $notif_msg = "{$responder_name} posted an explanation on your question: \"{$problem['title']}\"";
                $pdo->prepare("
                    INSERT INTO notifications (user_id, type, message)
                    VALUES (?, 'response', ?)
                ")->execute([$problem['author_id'], $notif_msg]);
            }

            header("Location: problem_details.php?id=" . $problem_id . "&answered=1#responses");
            exit;
        }
    }
}

// Fetch all responses for this problem
$stmt_responses = $pdo->prepare("
    SELECT pr.*, u.name AS responder_name, u.profile_image
    FROM problem_responses pr
    JOIN users u ON pr.user_id = u.id
    WHERE pr.problem_id = ?
    ORDER BY pr.created_at ASC
");
$stmt_responses->execute([$problem_id]);
$responses = $stmt_responses->fetchAll();

// Fetch related knowledge contributions in the same subject (Feature B integration)
$stmt_related = $pdo->prepare("
    SELECT c.*, u.name AS author_name
    FROM contributions c
    JOIN users u ON c.user_id = u.id
    WHERE c.subject_id = ?
    ORDER BY c.created_at DESC
    LIMIT 3
");
$stmt_related->execute([$problem['subject_id']]);
$related_contributions = $stmt_related->fetchAll();

include 'includes/header.php';
?>

<div class="mb-4">
    <a href="learn.php" class="text-sm" style="display: inline-flex; align-items: center; gap: 4px;">
        ← Back to Learning Board
    </a>
</div>

<?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success mb-6">
        🎉 Your learning question was published successfully! Other students can now see it and share explanations.
    </div>
<?php endif; ?>

<?php if (isset($_GET['answered'])): ?>
    <div class="alert alert-success mb-6">
        🙌 Thank you! Your explanation was posted and the author has been notified.
    </div>
<?php endif; ?>

<?php if (!empty($feedback_msg)): ?>
    <div class="alert alert-<?= $feedback_type === 'success' ? 'success' : 'error' ?> mb-6">
        <?= htmlspecialchars($feedback_msg) ?>
    </div>
<?php endif; ?>

<!-- Main Problem Card -->
<div class="card mb-6">
    <div class="card-header pb-4 mb-4">
        <div class="space-between flex-wrap gap-2 mb-3">
            <div class="flex align-center gap-2 flex-wrap">
                <span class="badge badge-primary"><?= htmlspecialchars($problem['subject_name']) ?></span>
                <?php
                $diff_class = 'badge-beginner';
                if ($problem['difficulty'] === 'Intermediate') $diff_class = 'badge-intermediate';
                if ($problem['difficulty'] === 'Advanced') $diff_class = 'badge-advanced';
                ?>
                <span class="badge <?= $diff_class ?>"><?= htmlspecialchars($problem['difficulty']) ?></span>
                <span class="badge <?= $problem['status'] === 'resolved' ? 'badge-resolved' : 'badge-open' ?>">
                    <?= $problem['status'] === 'resolved' ? '✓ Resolved' : '● Open' ?>
                </span>
            </div>
            <span class="text-sm text-muted">
                Posted <?= htmlspecialchars(formatUserDate($problem['created_at'])) ?>
            </span>
        </div>

        <h1 style="font-size: 1.75rem; margin-bottom: var(--space-4);">
            <?= htmlspecialchars($problem['title']) ?>
        </h1>

        <div class="flex align-center gap-3">
            <?= renderUserAvatar($problem['profile_image'] ?? null, $problem['author_name'], 36) ?>
            <div>
                <span style="font-weight: 500;"><?= htmlspecialchars($problem['author_name']) ?></span>
                <?php if ($is_author): ?>
                    <span class="badge" style="font-size: 0.7rem; margin-left: 4px;">You</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Problem Description Body -->
    <div class="mb-6" style="font-size: 1.05rem; line-height: 1.7; white-space: pre-wrap;"><?= htmlspecialchars($problem['description']) ?></div>

    <!-- Code Snippet (if provided) -->
    <?php if (!empty($problem['code_snippet'])): ?>
        <div class="mb-6">
            <label style="font-weight: 600; color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase;">Code Example / Attempt:</label>
            <pre class="code-block"><code><?= htmlspecialchars($problem['code_snippet']) ?></code></pre>
        </div>
    <?php endif; ?>

    <!-- Reference URL (if provided) -->
    <?php if (!empty($problem['resource_url'])): ?>
        <div class="mb-6">
            <label style="font-weight: 600; color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase;">Reference Link:</label>
            <div>
                <a href="<?= htmlspecialchars($problem['resource_url']) ?>" target="_blank" rel="noopener noreferrer" style="word-break: break-all; display: inline-flex; align-items: center; gap: 4px;">
                    🔗 <?= htmlspecialchars($problem['resource_url']) ?>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Resolution Control Bar -->
    <div class="space-between flex-wrap gap-4 pt-4" style="border-top: 1px solid var(--border);">
        <div class="text-sm text-muted">
            Status: <strong><?= ucfirst(htmlspecialchars($problem['status'])) ?></strong>
        </div>

        <?php if ($can_manage_status): ?>
            <form method="POST" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="hidden" name="action" value="toggle_status">
                <?php if ($problem['status'] === 'open'): ?>
                    <button type="submit" class="btn btn-success" style="font-size: 0.85rem; padding: 6px 14px;">
                        ✓ Mark as Resolved
                    </button>
                <?php else: ?>
                    <button type="submit" class="btn btn-outline" style="font-size: 0.85rem; padding: 6px 14px;">
                        Reopen Question
                    </button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Responses Section -->
<div id="responses" class="mb-8">
    <div class="space-between align-center mb-4">
        <h2>Student Explanations (<?= count($responses) ?>)</h2>
        <?php if ($problem['status'] === 'resolved'): ?>
            <span class="badge badge-resolved">Problem Resolved</span>
        <?php endif; ?>
    </div>

    <?php if (empty($responses)): ?>
        <div class="empty-state mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
            <h3>No explanations yet</h3>
            <p>Be the first student to explain this concept and help <?= htmlspecialchars($problem['author_name']) ?>!</p>
        </div>
    <?php else: ?>
        <div class="flex-col gap-4 mb-6">
            <?php foreach ($responses as $r): ?>
                <div class="card" style="margin-bottom: 0; background: var(--surface);">
                    <div class="space-between align-center mb-3">
                        <div class="flex align-center gap-3">
                            <?= renderUserAvatar($r['profile_image'] ?? null, $r['responder_name'], 36) ?>
                            <div>
                                <strong style="color: var(--text-main);"><?= htmlspecialchars($r['responder_name']) ?></strong>
                                <?php if ($r['user_id'] == $problem['author_id']): ?>
                                    <span class="badge" style="font-size: 0.7rem; margin-left: 4px;">Author</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="text-sm text-muted">
                            <?= htmlspecialchars(formatUserDate($r['created_at'])) ?>
                        </span>
                    </div>

                    <div class="mb-3" style="line-height: 1.7; white-space: pre-wrap;"><?= htmlspecialchars($r['response_text']) ?></div>

                    <?php if (!empty($r['code_snippet'])): ?>
                        <div class="mb-3">
                            <pre class="code-block"><code><?= htmlspecialchars($r['code_snippet']) ?></code></pre>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($r['resource_url'])): ?>
                        <div>
                            <a href="<?= htmlspecialchars($r['resource_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-sm" style="display: inline-flex; align-items: center; gap: 4px;">
                                🔗 <?= htmlspecialchars($r['resource_url']) ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Post Response Form -->
    <div class="card">
        <h3 class="mb-4">Share Your Explanation</h3>
        <?php if (!isLoggedIn()): ?>
            <p class="text-muted">You must be logged in to answer this question.</p>
            <a href="login.php" class="btn">Login to Answer</a>
        <?php else: ?>
            <form method="POST" action="problem_details.php?id=<?= $problem['id'] ?>#responses">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="hidden" name="action" value="post_response">

                <div class="form-group mb-4">
                    <label for="response_text">Your Explanation <span style="color: var(--error);">*</span></label>
                    <textarea id="response_text" name="response_text" class="form-control" rows="5" placeholder="Write a clear, friendly explanation. Break down the concept into simple steps..." required></textarea>
                </div>

                <div class="form-group mb-4">
                    <label for="resp_code">Code Snippet or Example (Optional)</label>
                    <textarea id="resp_code" name="code_snippet" class="form-control" rows="4" style="font-family: Consolas, Monaco, monospace; font-size: 0.9rem;" placeholder="Provide working sample code to illustrate your explanation..."></textarea>
                </div>

                <div class="form-group mb-6">
                    <label for="resp_url">Helpful Documentation or Video Link (Optional)</label>
                    <input type="url" id="resp_url" name="resource_url" class="form-control" placeholder="https://...">
                </div>

                <button type="submit" class="btn">Post Explanation</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Related Community Contributions in this Subject (Feature B Connection) -->
<?php if (!empty($related_contributions)): ?>
    <div class="card mb-6" style="background: var(--bg); border-style: dashed;">
        <h3 class="mb-3" style="font-size: 1.1rem;">
            📚 Helpful Notes in <?= htmlspecialchars($problem['subject_name']) ?>
        </h3>
        <p class="text-muted text-sm mb-4">Check out community guides and shared notes for this topic:</p>
        <div class="flex-col gap-3">
            <?php foreach ($related_contributions as $rc): ?>
                <div class="card" style="margin-bottom: 0; padding: var(--space-3); background: var(--surface);">
                    <div class="space-between align-center">
                        <div>
                            <strong><?= htmlspecialchars($rc['title']) ?></strong>
                            <span class="text-muted text-sm">by <?= htmlspecialchars($rc['author_name']) ?></span>
                        </div>
                        <a href="contributions.php?subject_id=<?= $problem['subject_id'] ?>" class="text-sm" style="font-weight: 500;">Read Notes →</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
