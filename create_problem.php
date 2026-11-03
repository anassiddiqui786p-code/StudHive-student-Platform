<?php
/**
 * StudHive — Feature A: Create a Learning Problem
 * Allows authenticated students to post a specific, focused learning question.
 */
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();
$errors = [];
$title = '';
$subject_id = 0;
$difficulty = 'Beginner';
$description = '';
$code_snippet = '';
$resource_url = '';

// Fetch all available academic subjects
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection

    $title        = trim($_POST['title'] ?? '');
    $subject_id   = (int)($_POST['subject_id'] ?? 0);
    $difficulty   = trim($_POST['difficulty'] ?? 'Beginner');
    $description  = trim($_POST['description'] ?? '');
    $code_snippet = trim($_POST['code_snippet'] ?? '');
    $resource_url = trim($_POST['resource_url'] ?? '');

    // Server-side validation
    if (empty($title)) {
        $errors[] = "Please provide a descriptive title for your question.";
    } elseif (strlen($title) < 5 || strlen($title) > 255) {
        $errors[] = "Title must be between 5 and 255 characters.";
    }

    if ($subject_id <= 0) {
        $errors[] = "Please select a relevant subject.";
    }

    if (!in_array($difficulty, ['Beginner', 'Intermediate', 'Advanced'])) {
        $difficulty = 'Beginner';
    }

    if (empty($description)) {
        $errors[] = "Please describe the specific problem or concept you need help with.";
    } elseif (strlen($description) < 15) {
        $errors[] = "Description is too brief. Explain what you understand and where you are stuck.";
    }

    if (!empty($resource_url)) {
        if (!filter_var($resource_url, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $resource_url)) {
            $errors[] = "Resource URL must be a valid web address starting with http:// or https://";
        }
    }

    // Insert record if validation passes
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO learning_problems (user_id, subject_id, title, description, difficulty, code_snippet, resource_url, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'open')
        ");
        $stmt->execute([
            $user_id,
            $subject_id,
            $title,
            $description,
            $difficulty,
            !empty($code_snippet) ? $code_snippet : null,
            !empty($resource_url) ? $resource_url : null
        ]);

        $new_problem_id = $pdo->lastInsertId();
        header("Location: problem_details.php?id=" . $new_problem_id . "&created=1");
        exit;
    }
}

include 'includes/header.php';
?>

<div class="page-header text-center mb-8">
    <h1>Ask a Learning Question</h1>
    <p>Post a small, specific question so a fellow student can clearly explain it.</p>
</div>

<div class="card" style="max-width: 700px; margin: 0 auto;">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error mb-4">
            <ul style="margin: 0; padding-left: var(--space-4);">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="alert alert-warning mb-6" style="background: var(--warning-bg); border-color: #FDE68A; color: var(--warning);">
        <p style="margin: 0; font-size: 0.9rem;">
            💡 <strong>Tip for great answers:</strong> Keep questions focused (e.g. <em>"How do Python nested loops work?"</em> rather than <em>"Teach me Python from scratch"</em>). Include your attempt or a code example!
        </p>
    </div>

    <form method="POST" action="create_problem.php">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

        <div class="form-group mb-4">
            <label for="title">Question Title <span style="color: var(--error);">*</span></label>
            <input type="text" id="title" name="title" class="form-control" placeholder="e.g., Understanding Nested Loops in Python" value="<?= htmlspecialchars($title) ?>" required>
        </div>

        <div class="flex gap-4 stack-mobile mb-4">
            <div class="form-group" style="flex: 1;">
                <label for="subject_id">Subject / Topic <span style="color: var(--error);">*</span></label>
                <select id="subject_id" name="subject_id" class="form-control" required>
                    <option value="">-- Choose Subject --</option>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $subject_id == $s['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="difficulty">Difficulty Level <span style="color: var(--error);">*</span></label>
                <select id="difficulty" name="difficulty" class="form-control" required>
                    <option value="Beginner" <?= $difficulty === 'Beginner' ? 'selected' : '' ?>>Beginner</option>
                    <option value="Intermediate" <?= $difficulty === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
                    <option value="Advanced" <?= $difficulty === 'Advanced' ? 'selected' : '' ?>>Advanced</option>
                </select>
            </div>
        </div>

        <div class="form-group mb-4">
            <label for="description">Detailed Description <span style="color: var(--error);">*</span></label>
            <textarea id="description" name="description" class="form-control" rows="5" placeholder="Explain what concept you're learning, what you currently understand, and where you're getting stuck..." required><?= htmlspecialchars($description) ?></textarea>
        </div>

        <div class="form-group mb-4">
            <label for="code_snippet">Code Snippet (Optional)</label>
            <textarea id="code_snippet" name="code_snippet" class="form-control" rows="5" style="font-family: Consolas, Monaco, monospace; font-size: 0.9rem;" placeholder="Paste relevant code here if applicable..."><?= htmlspecialchars($code_snippet) ?></textarea>
        </div>

        <div class="form-group mb-6">
            <label for="resource_url">Helpful Link or Reference (Optional)</label>
            <input type="url" id="resource_url" name="resource_url" class="form-control" placeholder="https://docs.python.org/... or tutorial link" value="<?= htmlspecialchars($resource_url) ?>">
        </div>

        <div class="flex space-between align-center">
            <a href="learn.php" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn">Publish Question</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
