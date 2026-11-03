<?php
/**
 * StudHive — Exchange Request (Legacy Retained)
 * In StudHive, direct 1-on-1 skill barter has been replaced by
 * the three core peer-learning pillars.
 */
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();
$receiver_id = isset($_GET['receiver_id']) ? (int)$_GET['receiver_id'] : 0;
$requirement_id = isset($_GET['requirement_id']) ? (int)$_GET['requirement_id'] : null;

if (!$receiver_id || $receiver_id == $user_id) {
    header("Location: dashboard.php");
    exit;
}

// Fetch receiver info
$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$receiver_id]);
$receiver = $stmt->fetch();

if (!$receiver) {
    header("Location: dashboard.php");
    exit;
}

$want_to_learn = "";
if ($requirement_id) {
    $stmt = $pdo->prepare("SELECT want_to_learn FROM requirements WHERE id = ? AND user_id = ?");
    $stmt->execute([$requirement_id, $receiver_id]);
    $req = $stmt->fetch();
    if ($req) {
        $want_to_learn = $req['want_to_learn'];
    }
}

// Fetch my skills
$stmt = $pdo->prepare("SELECT * FROM skills WHERE user_id = ?");
$stmt->execute([$user_id]);
$my_skills = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection
    
    // Redirect to peer learning board
    header("Location: learn.php");
    exit;
}

include 'includes/header.php';
?>

<div class="alert alert-success mb-6" style="background: var(--primary-light); border-color: var(--primary-outline); color: var(--primary); max-width: 650px; margin: 0 auto var(--space-6);">
    <div class="space-between align-center w-full flex-wrap gap-2">
        <div>
            <strong>📢 StudHive has upgraded to Peer Learning!</strong>
            <span style="display:block; font-size: 0.9rem; color: var(--text-secondary); margin-top: 2px;">
                You no longer need to propose 1-on-1 skill trades. Ask and answer questions directly on our peer learning board!
            </span>
        </div>
        <a href="learn.php" class="btn" style="padding: 6px 14px; font-size: 0.85rem;">Learn Something →</a>
    </div>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <h3 class="mb-4">Propose a skill exchange with <?= htmlspecialchars($receiver['name']) ?></h3>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
        
        <div class="form-group mb-4">
            <label>You offer:</label>
            <select name="offer_skill_id" class="form-control" required>
                <?php if (empty($my_skills)): ?>
                    <option value="">No skills listed</option>
                <?php else: ?>
                    <?php foreach ($my_skills as $skill): ?>
                        <option value="<?= $skill['id'] ?>"><?= htmlspecialchars($skill['skill_name']) ?> (<?= $skill['level'] ?>)</option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group mb-4">
            <label>You want to learn:</label>
            <input type="text" name="learn_skill_name" class="form-control" value="<?= htmlspecialchars($want_to_learn) ?>" placeholder="Skill name" required>
        </div>

        <div class="form-group mb-6">
            <label>Message:</label>
            <textarea name="message" class="form-control" rows="3" placeholder="Explain your learning goals..."></textarea>
        </div>

        <div class="flex space-between align-center">
            <a href="dashboard.php" class="btn btn-outline">Back to Dashboard</a>
            <button type="submit" class="btn">Submit Proposal</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
