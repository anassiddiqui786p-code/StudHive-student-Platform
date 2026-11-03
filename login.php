<?php
require_once 'config.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] === 'Suspended') {
            $error = "Your account has been suspended.";
        } else {
            // Direct session authentication without email OTP
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            
            // Update last active timestamp
            $update = $pdo->prepare("UPDATE users SET last_active_at = NOW(), otp_code = NULL, otp_expires_at = NULL WHERE id = ?");
            $update->execute([$user['id']]);
            
            header("Location: dashboard.php");
            exit;
        }
    } else {
        $error = "Invalid email or password";
    }
}
include 'includes/header.php';
?>

<div class="card" style="max-width: 400px; margin: 40px auto; padding: var(--space-8);">
    <h1 class="mb-2 text-center">Welcome back</h1>
    <p class="text-center text-muted mb-6">Log in to your StudHive account.</p>
    
    <?php if ($error) echo "<div class='alert alert-error mb-4'>$error</div>"; ?>
    
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group mb-6">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn w-full" style="padding: var(--space-4); font-size: 1.1rem;">Login</button>
    </form>
    <p class="text-center mt-6 pt-6 border-t" style="border-top: 1px solid var(--border);">
        Need an account? <a href="register.php" style="color: var(--primary); font-weight: 600;">Register here</a>
    </p>
</div>

<?php include 'includes/footer.php'; ?>
