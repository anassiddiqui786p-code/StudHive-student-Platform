<?php
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection
    
    if (isset($_POST['add_skill'])) {
        $skill_name = trim($_POST['skill_name']);
        $description = trim($_POST['description']);
        $level = $_POST['level'];
        
        $stmt = $pdo->prepare("INSERT INTO skills (user_id, skill_name, description, level) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $skill_name, $description, $level]);
        header("Location: my_skills.php");
        exit;
    } elseif (isset($_POST['delete_skill'])) {
        $skill_id = $_POST['skill_id'];
        $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ? AND user_id = ?");
        $stmt->execute([$skill_id, $user_id]);
        header("Location: my_skills.php");
        exit;
    }
}

$stmt = $pdo->prepare("SELECT * FROM skills WHERE user_id = ?");
$stmt->execute([$user_id]);
$skills = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="alert alert-success mb-6" style="background: var(--primary-light); border-color: var(--primary-outline); color: var(--primary);">
    <div class="space-between align-center w-full flex-wrap gap-2">
        <div>
            <strong>📢 StudHive has upgraded to Academic Subjects!</strong>
            <span style="display:block; font-size: 0.9rem; color: var(--text-secondary); margin-top: 2px;">
                You no longer need to register barter skills. Ask questions in <strong>Learn Something</strong> and share notes in <strong>Help Someone</strong> directly!
            </span>
        </div>
        <div class="flex gap-2">
            <a href="learn.php" class="btn" style="padding: 6px 12px; font-size: 0.85rem;">Learn Something</a>
            <a href="dashboard.php" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.85rem;">Dashboard</a>
        </div>
    </div>
</div>

<div class="page-header space-between align-center mb-8">
    <div>
        <h1>My Skills (Historical Catalog)</h1>
        <p>Your previously listed skill specialties for reference.</p>
    </div>
</div>

<div class="flex gap-6 stack-mobile" style="align-items: flex-start;">
    <!-- Add Skill Form -->
    <div class="card" style="flex: 1; width: 100%; position: sticky; top: 90px;">
        <h3 class="mb-4">Add a Skill</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
            <input type="hidden" name="add_skill" value="1">
            <div class="form-group">
                <label>Skill Name</label>
                <input type="text" name="skill_name" class="form-control" placeholder="e.g. Python, Figma, Marketing" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" placeholder="Briefly describe what you can teach..." rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Proficiency Level</label>
                <select name="level" class="form-control" required>
                    <option value="Basic">Basic - I know the fundamentals</option>
                    <option value="Intermediate">Intermediate - I can build projects</option>
                    <option value="Pro">Pro - I use this professionally</option>
                </select>
            </div>
            <button type="submit" class="btn w-full mt-2">Add to My Skills</button>
        </form>
    </div>

    <!-- Skills List -->
    <div style="flex: 2; min-width: 0;">
        <?php if (empty($skills)): ?>
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                <h3>No skills added</h3>
                <p>Add your first skill to start participating in exchanges.</p>
            </div>
        <?php else: ?>
            <div class="flex-col gap-4">
            <?php foreach ($skills as $skill): ?>
                <div class="card" style="margin-bottom: 0;">
                    <div class="space-between flex-wrap mb-2" style="gap: var(--space-2);">
                        <div class="flex align-center gap-3">
                            <h4 style="margin: 0; font-size: 1.1rem;"><?= htmlspecialchars($skill['skill_name']) ?></h4>
                            <span class="skill-tag" style="margin:0; background: var(--primary-light); color: var(--primary); border: none;">
                                <?= $skill['level'] ?>
                            </span>
                        </div>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <input type="hidden" name="delete_skill" value="1">
                            <input type="hidden" name="skill_id" value="<?= $skill['id'] ?>">
                            <button class="btn btn-outline" style="color: var(--error); border-color: var(--error-bg); padding: 4px 8px; font-size: 0.8rem;" onclick="return confirm('Are you sure you want to remove this skill?');">
                                Remove
                            </button>
                        </form>
                    </div>
                    <p class="text-main" style="margin-bottom: 0;">"<?= htmlspecialchars($skill['description']) ?>"</p>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
