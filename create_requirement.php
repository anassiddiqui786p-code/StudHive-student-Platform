<?php
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection
    
    $want_to_learn = trim($_POST['want_to_learn']);
    $description = trim($_POST['description']);
    $offer_skills = $_POST['offer_skills'] ?? []; // Array of skill IDs

    if (empty($offer_skills)) {
        $error = "You must select at least one skill you can teach.";
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO requirements (user_id, want_to_learn, description) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $want_to_learn, $description]);
            $req_id = $pdo->lastInsertId();

            $stmt_offer = $pdo->prepare("INSERT INTO requirement_offers (requirement_id, skill_id) VALUES (?, ?)");
            foreach ($offer_skills as $skill_id) {
                $stmt_offer->execute([$req_id, $skill_id]);
            }
            $pdo->commit();
            header("Location: requirements.php");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to create requirement.";
        }
    }
}

// Fetch user's skills to offer
$stmt = $pdo->prepare("SELECT * FROM skills WHERE user_id = ?");
$stmt->execute([$user_id]);
$my_skills = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="alert alert-success mb-6" style="background: var(--primary-light); border-color: var(--primary-outline); color: var(--primary); max-width: 650px; margin: 0 auto var(--space-6);">
    <div class="space-between align-center w-full flex-wrap gap-2">
        <div>
            <strong>💡 Want to learn without offering skills in return?</strong>
            <span style="display:block; font-size: 0.9rem; color: var(--text-secondary); margin-top: 2px;">
                Ask a specific question on our new peer learning board!
            </span>
        </div>
        <a href="create_problem.php" class="btn" style="padding: 6px 14px; font-size: 0.85rem;">Ask a Question →</a>
    </div>
</div>

<div class="page-header text-center mb-8">
    <h1>Create Skill Requirement (Legacy)</h1>
    <p>Tell the community what you want to learn and what you can teach in return.</p>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <?php if (isset($error)) echo "<div class='alert alert-error'>$error</div>"; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
        <h3 class="mb-4 pb-2 border-b" style="border-bottom: 1px solid var(--border);">1. What do you want to learn?</h3>
        <div class="form-group mb-6">
            <label>Target Skill</label>
            <input type="text" name="want_to_learn" class="form-control" placeholder="e.g. UI/UX Design, React, Spanish" required>
        </div>
        
        <h3 class="mb-4 pb-2 border-b" style="border-bottom: 1px solid var(--border);">2. What can you teach?</h3>
        <div class="form-group mb-6">
            <label class="mb-3">Select one or more of your existing skills</label>
            <?php if (empty($my_skills)): ?>
                <div class="alert alert-warning" style="background: var(--warning-bg); color: var(--warning); border: 1px solid #FDE68A; padding: var(--space-4); border-radius: var(--radius-sm);">
                    <p style="margin: 0;">You have no skills to offer! <a href="my_skills.php" style="color: var(--warning); text-decoration: underline; font-weight: 600;">Add some here</a> first, or <a href="create_problem.php" style="color: var(--primary); font-weight: 600;">ask a question directly</a>.</p>
                </div>
            <?php else: ?>
                <div class="flex-col gap-2">
                <?php foreach ($my_skills as $skill): ?>
                    <label class="flex align-center p-3" style="padding: var(--space-3); border: 1px solid var(--border); border-radius: var(--radius-sm); cursor: pointer; transition: all 0.2s ease;">
                        <input type="checkbox" name="offer_skills[]" value="<?= $skill['id'] ?>" style="width: 18px; height: 18px; margin-right: var(--space-3); accent-color: var(--primary);"> 
                        <span style="font-weight: 500;"><?= htmlspecialchars($skill['skill_name']) ?></span>
                        <span class="skill-tag" style="margin: 0 0 0 auto; background: var(--bg); border: none; font-size: 0.75rem;"><?= $skill['level'] ?></span>
                    </label>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <h3 class="mb-4 pb-2 border-b" style="border-bottom: 1px solid var(--border);">3. Provide details</h3>
        <div class="form-group mb-6">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="4" placeholder="I'm looking for a mentor to learn UI/UX and I can help someone get started with Python or Java..." required></textarea>
        </div>

        <button type="submit" class="btn w-full" style="font-size: 1.1rem; padding: var(--space-4);" <?= empty($my_skills) ? 'disabled' : '' ?>>
            Publish Requirement
        </button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
