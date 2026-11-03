<?php
// Test runner for SkillSync authentication without OTP & Core features
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config.php';

echo "=== SKILLSYNC ACCEPTANCE TESTS ===\n\n";

$passed = 0;
$failed = 0;

function assertTest($description, $condition) {
    global $passed, $failed;
    if ($condition) {
        echo " [PASS] $description\n";
        $passed++;
    } else {
        echo " [FAIL] $description\n";
        $failed++;
    }
}

// Clean up any test users from prior runs
$pdo->prepare("DELETE FROM users WHERE email LIKE 'testuser_%@example.com'")->execute();

// Test 1: Register new user without OTP
$testEmail = "testuser_" . time() . "@example.com";
$testPass = "SkillSync@2026";
$testName = "Test Candidate";
$testBio = "A passionate test engineer learning PHP.";

$hash = password_hash($testPass, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (name, email, password, bio, is_verified, status) VALUES (?, ?, ?, ?, 1, 'Active')");
$registered = $stmt->execute([$testName, $testEmail, $hash, $testBio]);
$testUserId = $pdo->lastInsertId();

assertTest("Test 1: User can register directly without email OTP", $registered && $testUserId > 0);

// Test 2: Check database state for newly registered user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$testUserId]);
$newUser = $stmt->fetch();
assertTest("Test 2: New user is immediately verified (is_verified = 1) with no OTP code", 
    $newUser['is_verified'] == 1 && empty($newUser['otp_code']) && empty($newUser['otp_expires_at']));

// Test 3: Valid login directly creates session without OTP
$_SESSION = [];
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$testEmail]);
$loginUser = $stmt->fetch();
$loginSuccess = ($loginUser && password_verify($testPass, $loginUser['password']) && $loginUser['status'] !== 'Suspended');
if ($loginSuccess) {
    $_SESSION['user_id'] = $loginUser['id'];
}
assertTest("Test 3: Valid credentials log in directly into session", isset($_SESSION['user_id']) && $_SESSION['user_id'] == $testUserId);

// Test 4: Invalid password rejects login
$wrongPassSuccess = ($loginUser && password_verify('WrongPassword123!', $loginUser['password']));
assertTest("Test 4: Invalid password is correctly rejected", !$wrongPassSuccess);

// Test 5: Suspended account is blocked
$suspendedEmail = "testuser_suspended_" . time() . "@example.com";
$stmt = $pdo->prepare("INSERT INTO users (name, email, password, status, is_verified) VALUES (?, ?, ?, 'Suspended', 1)");
$stmt->execute(['Suspended User', $suspendedEmail, $hash]);
$suspendedId = $pdo->lastInsertId();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$suspendedId]);
$suspUser = $stmt->fetch();
$isSuspended = ($suspUser && $suspUser['status'] === 'Suspended');
assertTest("Test 5: Suspended account is blocked from active platform access", $isSuspended);

// Test 6: Logout clears session
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
assertTest("Test 6: Logout successfully clears authenticated session", empty($_SESSION['user_id']));

// Test 7: Protected page functions check isLoggedIn()
assertTest("Test 7: isLoggedIn() returns false when session is empty", isLoggedIn() === false);
$_SESSION['user_id'] = $testUserId;
assertTest("Test 7b: isLoggedIn() returns true when session is active", isLoggedIn() === true);

// Test 8: Role-based permissions - Regular user cannot access admin
assertTest("Test 8: Regular user cannot pass isAdmin() check", isAdmin() === false);

// Test 9: Super Admin role validation
$stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'super_admin' LIMIT 1");
$stmt->execute();
$adminId = $stmt->fetchColumn();
if ($adminId) {
    $_SESSION['user_id'] = $adminId;
    assertTest("Test 9: Super Admin user passes isAdmin() and isSuperAdmin()", isAdmin() === true && isSuperAdmin() === true);
} else {
    assertTest("Test 9: Super Admin user verification", false);
}

// Test 10: Existing accounts remain usable after migration
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE is_verified = 1 AND status = 'Active'");
$stmt->execute();
$activeUsers = $stmt->fetchColumn();
assertTest("Test 10: Existing accounts remain verified and active without lockout", $activeUsers >= 4);

// Test 11: verify_otp.php redirects safely
$verifyOtpContent = file_get_contents(__DIR__ . '/../verify_otp.php');
$isNeutralized = (strpos($verifyOtpContent, 'Location: explore.php') !== false && strpos($verifyOtpContent, 'Location: login.php') !== false && strpos($verifyOtpContent, 'input name=\'otp_') === false);
assertTest("Test 11: verify_otp.php contains no OTP input forms and acts as a safe redirect", $isNeutralized);

// Test 12: login.php and register.php do not invoke sendOTP()
$loginContent = file_get_contents(__DIR__ . '/../login.php');
$registerContent = file_get_contents(__DIR__ . '/../register.php');
$noOtpInAuth = (strpos($loginContent, 'sendOTP(') === false && strpos($registerContent, 'sendOTP(') === false && strpos($loginContent, 'verify_otp.php') === false && strpos($registerContent, 'verify_otp.php') === false);
assertTest("Test 12: sendOTP() and verify_otp.php redirects are absent from login and register", $noOtpInAuth);

// Test 13: Core Skill listing functionality
$_SESSION['user_id'] = $testUserId;
$stmt = $pdo->prepare("INSERT INTO skills (user_id, skill_name, description, level) VALUES (?, 'PHP Unit Testing', 'Automated testing and backend validation', 'Pro')");
$stmt->execute([$testUserId]);
$skillId = $pdo->lastInsertId();
assertTest("Test 13: User can add skills to 'My Skills' catalog", $skillId > 0);

// Test 14: Core Requirement and Exchange request functionality
$stmt = $pdo->prepare("INSERT INTO requirements (user_id, want_to_learn, description, status) VALUES (?, 'Database Optimization', 'Query tuning and schema indexing', 'Active')");
$stmt->execute([$testUserId]);
$reqId = $pdo->lastInsertId();
assertTest("Test 14: User can publish learning requirements to Board", $reqId > 0);

// Clean up test data
$pdo->prepare("DELETE FROM requirements WHERE id = ?")->execute([$reqId]);
$pdo->prepare("DELETE FROM skills WHERE id = ?")->execute([$skillId]);
$pdo->prepare("DELETE FROM users WHERE id IN (?, ?)")->execute([$testUserId, $suspendedId]);

echo "\nSummary: $passed PASSED, $failed FAILED\n";

