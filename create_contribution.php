<?php
/**
 * StudHive — Feature B: Publish Knowledge Contribution
 * Allows authenticated students to share helpful explanations, notes,
 * code snippets, and study resources without expecting anything in return.
 */
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();
$errors = [];
$title = '';
$subject_id = 0;
$content = '';
$code_snippet = '';
$resource_url = '';

// Fetch all available academic subjects
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection

    $title        = trim($_POST['title'] ?? '');
    $subject_id   = (int)($_POST['subject_id'] ?? 0);
    $content      = trim($_POST['content'] ?? '');
    $code_snippet = trim($_POST['code_snippet'] ?? '');
    $resource_url = trim($_POST['resource_url'] ?? '');

    // Server-side validation
    if (empty($title)) {
        $errors[] = "Please provide a clear title for your contribution.";
    } elseif (strlen($title) < 5 || strlen($title) > 255) {
        $errors[] = "Title must be between 5 and 255 characters.";
    }

    if ($subject_id <= 0) {
        $errors[] = "Please select a relevant subject.";
    }

    if (empty($content)) {
        $errors[] = "Please write your explanation or notes.";
    } elseif (strlen($content) < 20) {
        $errors[] = "Your explanation is too brief. Provide enough detail to help a fellow student.";
    }

    if (!empty($resource_url)) {
        if (!filter_var($resource_url, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $resource_url)) {
            $errors[] = "Resource URL must be a valid link starting with http:// or https://";
        }
    }

    // Insert record if validation passes
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO contributions (user_id, subject_id, title, content, code_snippet, resource_url)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            $subject_id,
            $title,
            $content,
            !empty($code_snippet) ? $code_snippet : null,
            !empty($resource_url) ? $resource_url : null
        ]);

        header("Location: contributions.php?created=1");
        exit;
    }
}

include 'includes/header.php';
?>

<div class="page-header text-center mb-8">
    <h1>Share Your Knowledge</h1>
    <p>Help other students by posting a clear explanation, cheat sheet, code example, or learning notes.</p>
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

    <div class="alert alert-success mb-6" style="background: var(--primary-light); border-color: var(--primary-outline); color: var(--primary);">
        <p style="margin: 0; font-size: 0.9rem;">
            🤝 <strong>Peer Learning:</strong> You are sharing knowledge freely without needing a barter or skill trade in return. Thank you for making StudHive better for everyone!
        </p>
    </div>

    <form method="POST" action="create_contribution.php">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

        <div class="form-group mb-4">
            <label for="title">Contribution Title <span style="color: var(--error);">*</span></label>
            <input type="text" id="title" name="title" class="form-control" placeholder="e.g., Quick Guide to Python List Comprehensions" value="<?= htmlspecialchars($title) ?>" required>
        </div>

        <div class="form-group mb-4">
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

        <div class="form-group mb-4">
            <label for="content">Explanation / Notes <span style="color: var(--error);">*</span></label>
            <textarea id="content" name="content" class="form-control" rows="6" placeholder="Write your explanation, notes, or tips clearly. Use simple language that beginners can understand..." required><?= htmlspecialchars($content) ?></textarea>
        </div>

        <div class="form-group mb-4">
            <label for="code_snippet">Code Example (Optional)</label>
            <textarea id="code_snippet" name="code_snippet" class="form-control" rows="5" style="font-family: Consolas, Monaco, monospace; font-size: 0.9rem;" placeholder="Paste relevant code snippet or syntax example here..."><?= htmlspecialchars($code_snippet) ?></textarea>
        </div>

        <div class="form-group mb-6">
            <label for="resource_url">Helpful External Link or Video (Optional)</label>
            <input type="url" id="resource_url" name="resource_url" class="form-control" placeholder="https://docs.python.org/... or tutorial video" value="<?= htmlspecialchars($resource_url) ?>">
        </div>

        <div class="flex space-between align-center">
            <a href="contributions.php" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn">Publish Contribution</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
