<?php
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();
$exchange_id = $_GET['exchange_id'] ?? null;
$reviewee_id = $_GET['reviewee_id'] ?? null;

if (!$exchange_id || !$reviewee_id) die("Invalid parameters.");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection
    
    $rating = (int)$_POST['rating'];
    $text = trim($_POST['review_text']);
    
    // Check if already reviewed
    $stmt = $pdo->prepare("SELECT id FROM feedback WHERE exchange_id = ? AND reviewer_id = ?");
    $stmt->execute([$exchange_id, $user_id]);
    if ($stmt->fetch()) {
        $error = "You already submitted feedback for this session.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO feedback (exchange_id, reviewer_id, reviewee_id, rating, review_text) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$exchange_id, $user_id, $reviewee_id, $rating, $text]);
        addNotification($pdo, $reviewee_id, "You received new feedback from " . getCurrentUserName(), "profile.php?id=$reviewee_id");
        header("Location: profile.php?id=$reviewee_id");
        exit;
    }
}

$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$reviewee_id]);
$reviewee_name = $stmt->fetchColumn();

include 'includes/header.php';
?>

<h2>Leave Feedback for <?= htmlspecialchars($reviewee_name) ?></h2>

<div class="card" style="max-width: 500px;">
    <?php if (isset($error)) echo "<div class='alert alert-error'>$error</div>"; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
        <div class="form-group">
            <label>Rate your experience</label>
            <select name="rating" class="form-control" required>
                <option value="5">★★★★★ 5/5</option>
                <option value="4">★★★★☆ 4/5</option>
                <option value="3">★★★☆☆ 3/5</option>
                <option value="2">★★☆☆☆ 2/5</option>
                <option value="1">★☆☆☆☆ 1/5</option>
            </select>
        </div>
        <div class="form-group">
            <label>What did you think?</label>
            <textarea name="review_text" class="form-control" rows="4" placeholder="Very helpful session..."></textarea>
        </div>
        <button type="submit" class="btn">Submit Feedback</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
