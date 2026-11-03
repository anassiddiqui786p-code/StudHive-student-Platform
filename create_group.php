<?php
/**
 * StudHive — Feature C: Create a Study Group
 * Allows authenticated students to create a public or private study group.
 * The creator automatically becomes the group owner.
 */
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();
$errors = [];
$name = '';
$subject_id = 0;
$visibility = 'public';
$description = '';

// Fetch all available academic subjects
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection

    $name        = trim($_POST['name'] ?? '');
    $subject_id  = (int)($_POST['subject_id'] ?? 0);
    $visibility  = trim($_POST['visibility'] ?? 'public');
    $description = trim($_POST['description'] ?? '');

    // Server-side validation
    if (empty($name)) {
        $errors[] = "Please provide a name for your study group.";
    } elseif (strlen($name) < 3 || strlen($name) > 150) {
        $errors[] = "Group name must be between 3 and 150 characters.";
    }

    if ($subject_id <= 0) {
        $errors[] = "Please select a relevant subject.";
    }

    if (!in_array($visibility, ['public', 'private'])) {
        $visibility = 'public';
    }

    if (empty($description)) {
        $errors[] = "Please provide a short description of the group's learning goals.";
    } elseif (strlen($description) < 10) {
        $errors[] = "Description is too short. Describe what the group will study together.";
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // 1. Insert study group
            $stmt = $pdo->prepare("
                INSERT INTO study_groups (creator_id, subject_id, name, description, visibility)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $subject_id, $name, $description, $visibility]);
            $group_id = (int)$pdo->lastInsertId();

            // 2. Add creator as owner with active status
            $stmt_mem = $pdo->prepare("
                INSERT INTO group_members (group_id, user_id, role, status)
                VALUES (?, ?, 'owner', 'active')
            ");
            $stmt_mem->execute([$group_id, $user_id]);

            $pdo->commit();
            header("Location: group_details.php?id=" . $group_id . "&created=1");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to create study group: " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<div class="page-header text-center mb-8">
    <h1>Create a Study Group</h1>
    <p>Form a peer learning circle with classmates to study subjects and collaborate on projects.</p>
</div>

<div class="card" style="max-width: 650px; margin: 0 auto;">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error mb-4">
            <ul style="margin: 0; padding-left: var(--space-4);">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="create_group.php">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

        <div class="form-group mb-4">
            <label for="name">Group Name <span style="color: var(--error);">*</span></label>
            <input type="text" id="name" name="name" class="form-control" placeholder="e.g., BCA Python & Data Structures Circle" value="<?= htmlspecialchars($name) ?>" required>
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
                <label for="visibility">Visibility <span style="color: var(--error);">*</span></label>
                <select id="visibility" name="visibility" class="form-control" required>
                    <option value="public" <?= $visibility === 'public' ? 'selected' : '' ?>>Public (Anyone can join)</option>
                    <option value="private" <?= $visibility === 'private' ? 'selected' : '' ?>>Private (Requires owner approval)</option>
                </select>
            </div>
        </div>

        <div class="form-group mb-6">
            <label for="description">Group Description & Study Goals <span style="color: var(--error);">*</span></label>
            <textarea id="description" name="description" class="form-control" rows="4" placeholder="Describe the topics you will cover, exam preparation, or project details..." required><?= htmlspecialchars($description) ?></textarea>
        </div>

        <div class="flex space-between align-center">
            <a href="groups.php" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn">Create Group</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
