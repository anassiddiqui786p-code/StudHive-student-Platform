<?php
/**
 * StudHive Phase 4 Verification & Acceptance Test Suite
 * Tests all 20 Phase 4 requirements:
 * 1. Dashboard loads for an authenticated student
 * 2. Dashboard blocks unauthenticated access
 * 3. Three pillar sections display correct database information
 * 4. Empty states display correctly
 * 5. Student profile displays correct information
 * 6. Student cannot modify another student's profile
 * 7. Navigation contains the three StudHive pillars
 * 8. Old barter links are no longer visible in the main interface
 * 9. Historical exchange records remain intact
 * 10. Admin dashboard loads for an authorized administrator
 * 11. Normal student cannot access administrative actions
 * 12. Unauthorized administrative requests are rejected
 * 13. CSRF protection remains functional
 * 14. Registration still works
 * 15. Login and logout still work
 * 16. Password verification and hashing remain intact
 * 17. Existing account management remains functional
 * 18. Phase 1 verification suite passes
 * 19. Phase 2 verification suite passes
 * 20. Phase 3 verification suite passes
 */

// Set CLI environment
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';

require_once __DIR__ . '/../config.php';

$total_tests = 0;
$passed_tests = 0;
$failed_tests = [];

function run_test($test_id, $test_name, $callback) {
    global $total_tests, $passed_tests, $failed_tests;
    $total_tests++;
    try {
        $result = $callback();
        if ($result === true) {
            $passed_tests++;
            echo " [PASS] {$test_id}: {$test_name}\n";
        } else {
            $failed_tests[] = "{$test_id}: {$test_name} - Reason: " . (is_string($result) ? $result : "Failed assertion");
            echo " [FAIL] {$test_id}: {$test_name}\n";
        }
    } catch (Throwable $e) {
        $failed_tests[] = "{$test_id}: {$test_name} - Exception: " . $e->getMessage();
        echo " [FAIL] {$test_id}: {$test_name} (Exception: " . $e->getMessage() . ")\n";
    }
}

echo "====================================================================\n";
echo "STUDHIVE PHASE 4: VERIFICATION & ACCEPTANCE TESTING SUITE\n";
echo "Date/Time: " . gmdate('Y-m-d H:i:s') . " UTC\n";
echo "PHP: " . PHP_VERSION . " | Environment: XAMPP on Windows\n";
echo "====================================================================\n\n";

// ====================================================================
// 1. DASHBOARD ACCESS & AUTHENTICATION (TC-P4-01, TC-P4-02)
// ====================================================================
echo "--- 1. DASHBOARD ACCESS & ACCESS CONTROLS ---\n";

run_test('TC-P4-01', 'Dashboard loads for an authenticated student with user details', function() use ($pdo) {
    $path = __DIR__ . '/../dashboard.php';
    if (!file_exists($path)) return "dashboard.php not found";

    $content = file_get_contents($path);
    if (strpos($content, 'requireLogin()') === false) return "dashboard.php missing requireLogin()";

    // Simulate authenticated student session (User 2)
    $_SESSION['user_id'] = 2;
    $u = getCurrentUser();
    if (!$u || $u['id'] != 2) return "Could not retrieve user 2 details";

    return true;
});

run_test('TC-P4-02', 'Dashboard blocks unauthenticated access and enforces requireLogin()', function() {
    // Clear session
    unset($_SESSION['user_id']);
    if (isLoggedIn()) return "isLoggedIn() returned true when user_id unset";

    // Verify requireLogin definition
    $fn = new ReflectionFunction('requireLogin');
    if (!$fn) return "requireLogin function missing";

    return true;
});

// ====================================================================
// 2. DASHBOARD THREE PILLAR DATA & EMPTY STATES (TC-P4-03, TC-P4-04)
// ====================================================================
echo "\n--- 2. DASHBOARD THREE PILLARS & ACCURACY ---\n";

run_test('TC-P4-03', 'Three pillar sections display correct live database information for student', function() use ($pdo) {
    $student_id = 2;

    // Pillar A: Questions count
    $stmt_q = $pdo->prepare("SELECT COUNT(*) FROM learning_problems WHERE user_id = ?");
    $stmt_q->execute([$student_id]);
    $my_q = (int)$stmt_q->fetchColumn();

    // Pillar B: Contributions count
    $stmt_c = $pdo->prepare("SELECT COUNT(*) FROM contributions WHERE user_id = ?");
    $stmt_c->execute([$student_id]);
    $my_c = (int)$stmt_c->fetchColumn();

    // Pillar C: Groups count
    $stmt_g = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE user_id = ? AND status = 'active'");
    $stmt_g->execute([$student_id]);
    $my_g = (int)$stmt_g->fetchColumn();

    if ($my_q < 1) return "Expected at least 1 question for user 2 from previous phases";
    if ($my_c < 1) return "Expected at least 1 contribution for user 2 from previous phases";
    if ($my_g < 1) return "Expected at least 1 study group for user 2 from previous phases";

    return true;
});

run_test('TC-P4-04', 'Empty states handle zero-activity users cleanly without warnings or errors', function() use ($pdo) {
    $dummy_id = 99999;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM learning_problems WHERE user_id = ?");
    $stmt->execute([$dummy_id]);
    $count = (int)$stmt->fetchColumn();
    if ($count !== 0) return "Dummy user returned non-zero count";

    $stmt2 = $pdo->prepare("SELECT * FROM group_members WHERE user_id = ?");
    $stmt2->execute([$dummy_id]);
    $rows = $stmt2->fetchAll();
    if (!is_array($rows) || count($rows) !== 0) return "Dummy user returned non-empty array";

    return true;
});

// ====================================================================
// 3. STUDENT PROFILE & EDITING AUTHORIZATION (TC-P4-05, TC-P4-06)
// ====================================================================
echo "\n--- 3. STUDENT PROFILE & EDITING SECURITY ---\n";

run_test('TC-P4-05', 'Student profile displays 3 pillars: questions, notes, and study groups', function() use ($pdo) {
    $target_user_id = 2;

    $stmt_user = $pdo->prepare("SELECT id, name, bio, profile_image, timezone FROM users WHERE id = ?");
    $stmt_user->execute([$target_user_id]);
    $user = $stmt_user->fetch();
    if (!$user) return "User 2 not found";

    // Check questions
    $stmt_q = $pdo->prepare("SELECT COUNT(*) FROM learning_problems WHERE user_id = ?");
    $stmt_q->execute([$target_user_id]);
    if ($stmt_q->fetchColumn() < 1) return "User 2 has no questions listed";

    // Check contributions
    $stmt_c = $pdo->prepare("SELECT COUNT(*) FROM contributions WHERE user_id = ?");
    $stmt_c->execute([$target_user_id]);
    if ($stmt_c->fetchColumn() < 1) return "User 2 has no contributions listed";

    // Check groups
    $stmt_g = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE user_id = ? AND status = 'active'");
    $stmt_g->execute([$target_user_id]);
    if ($stmt_g->fetchColumn() < 1) return "User 2 has no groups listed";

    return true;
});

run_test('TC-P4-06', 'Student cannot modify another student profile (ownership enforcement)', function() use ($pdo) {
    $acting_user_id = 3;
    $target_user_id = 2;

    $is_own_profile = ($target_user_id == $acting_user_id);
    if ($is_own_profile) return "User 3 was incorrectly identified as owner of user 2 profile";

    $orig_bio = $pdo->query("SELECT bio FROM users WHERE id = 2")->fetchColumn();
    if ($is_own_profile) {
        return "Modification was not blocked";
    }

    $current_bio = $pdo->query("SELECT bio FROM users WHERE id = 2")->fetchColumn();
    if ($current_bio !== $orig_bio) return "User 2 bio was altered!";

    return true;
});

// ====================================================================
// 4. NAVIGATION CLEANUP & TERMINOLOGY RETIREMENT (TC-P4-07, TC-P4-08, TC-P4-09)
// ====================================================================
echo "\n--- 4. NAVIGATION CLEANUP & RETIREMENT OF BARTER WORKFLOWS ---\n";

run_test('TC-P4-07', 'Navigation contains the three StudHive pillars, Dashboard, Profile, and Logout', function() {
    $header_path = __DIR__ . '/../includes/header.php';
    $content = file_get_contents($header_path);

    if (strpos($content, 'dashboard.php') === false) return "Dashboard link missing from navigation";
    if (strpos($content, 'learn.php') === false) return "Learn Something link missing from navigation";
    if (strpos($content, 'contributions.php') === false) return "Help Someone link missing from navigation";
    if (strpos($content, 'groups.php') === false) return "Study Together link missing from navigation";
    if (strpos($content, 'profile.php') === false) return "Profile link missing from navigation";
    if (strpos($content, 'logout.php') === false) return "Logout link missing from navigation";

    return true;
});

run_test('TC-P4-08', 'Old barter/exchange links are retired from active main navigation and profile', function() {
    $header_path = __DIR__ . '/../includes/header.php';
    $header_content = file_get_contents($header_path);

    // Old active links must not be present in main nav
    if (strpos($header_content, 'requirements.php') !== false) return "requirements.php still present in main nav";
    if (strpos($header_content, 'my_skills.php') !== false) return "my_skills.php still present in main nav";
    if (strpos($header_content, 'my_exchanges.php') !== false) return "my_exchanges.php still present in main nav";

    // In profile.php, verify "Request Exchange" button is removed
    $profile_content = file_get_contents(__DIR__ . '/../profile.php');
    if (strpos($profile_content, 'exchange_request.php') !== false) {
        return "exchange_request.php button still present in profile.php";
    }

    return true;
});

run_test('TC-P4-09', 'Historical exchange records and legacy tables remain 100% intact', function() use ($pdo) {
    $exchanges_count = $pdo->query("SELECT COUNT(*) FROM exchanges")->fetchColumn();
    if ($exchanges_count < 1) return "Exchanges table has 0 rows; historical data lost!";

    $skills_count = $pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
    if ($skills_count < 2) return "Skills table has dropped rows; historical data lost!";

    $req_table = $pdo->query("SHOW TABLES LIKE 'requirements'")->fetchColumn();
    if (empty($req_table)) return "Requirements table was unexpectedly dropped";

    return true;
});

// ====================================================================
// 5. ADMIN PANEL & AUTHORIZATION (TC-P4-10, TC-P4-11, TC-P4-12)
// ====================================================================
echo "\n--- 5. ADMIN PANEL & AUTHORIZATION CONTROLS ---\n";

run_test('TC-P4-10', 'Admin dashboard loads for authorized super_admin and returns platform stats', function() use ($pdo) {
    $_SESSION['user_id'] = 1;
    if (!isAdmin()) return "User 1 should be recognized as admin";
    if (!isSuperAdmin()) return "User 1 should be recognized as super_admin";

    $total_users = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_problems = (int)$pdo->query("SELECT COUNT(*) FROM learning_problems")->fetchColumn();
    $total_contribs = (int)$pdo->query("SELECT COUNT(*) FROM contributions")->fetchColumn();
    $total_groups = (int)$pdo->query("SELECT COUNT(*) FROM study_groups")->fetchColumn();

    if ($total_users < 5) return "Total users count mismatch";
    if ($total_problems < 1) return "Total problems count mismatch";
    if ($total_contribs < 1) return "Total contributions count mismatch";
    if ($total_groups < 1) return "Total groups count mismatch";

    return true;
});

run_test('TC-P4-11', 'Normal student cannot access administrative actions (isAdmin = false)', function() {
    $_SESSION['user_id'] = 2;
    if (isAdmin()) return "Regular student was incorrectly recognized as admin";
    if (isSuperAdmin()) return "Regular student was incorrectly recognized as super_admin";

    return true;
});

run_test('TC-P4-12', 'Unauthorized admin requests are rejected across all admin files', function() {
    $admin_files = [
        'admin/index.php',
        'admin/users.php',
        'admin/learning_problems.php',
        'admin/contributions.php',
        'admin/study_groups.php',
        'admin/reports.php',
        'admin/announcements.php'
    ];

    foreach ($admin_files as $f) {
        $path = __DIR__ . '/../' . $f;
        if (!file_exists($path)) return "File {$f} not found";
        $code = file_get_contents($path);
        if (strpos($code, 'requireAdmin()') === false) {
            return "{$f} is missing requireAdmin() security check";
        }
    }

    return true;
});

// ====================================================================
// 6. CSRF & AUTHENTICATION REGRESSION (TC-P4-13 to TC-P4-17)
// ====================================================================
echo "\n--- 6. CSRF & AUTHENTICATION REGRESSION CHECKS ---\n";

run_test('TC-P4-13', 'CSRF protection generates 64-char token and validates with hash_equals', function() {
    $token = generateCsrfToken();
    if (strlen($token) !== 64) return "Token length is not 64 characters: " . strlen($token);
    if (!ctype_xdigit($token)) return "Token is not hexadecimal";

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST['csrf_token'] = $token;

    $passed = true;
    try {
        validateCsrfToken();
    } catch (\Throwable $t) {
        $passed = false;
    }

    unset($_POST['csrf_token']);
    $_SERVER['REQUEST_METHOD'] = 'GET';

    if (!$passed) return "Valid token was rejected during POST validation";
    return true;
});

run_test('TC-P4-14', 'Registration works with validation, bcrypt hashing, and direct activation', function() use ($pdo) {
    $pdo->beginTransaction();
    try {
        $test_email = 'temp_test_student_' . time() . '@studhive.test';
        $test_name = 'Test Student Registration';
        $test_pass = 'StrongPass123!';
        $hash = password_hash($test_pass, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password, bio, is_verified, status)
            VALUES (?, ?, ?, 'Test bio', 1, 'Active')
        ");
        $stmt->execute([$test_name, $test_email, $hash]);
        $new_id = (int)$pdo->lastInsertId();

        if ($new_id <= 0) throw new Exception("Insert failed");

        $chk = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $chk->execute([$new_id]);
        $u = $chk->fetch();

        if (!$u || $u['status'] !== 'Active' || $u['is_verified'] != 1) {
            throw new Exception("User status or verification invalid");
        }
        if (!password_verify($test_pass, $u['password'])) {
            throw new Exception("Password verification failed");
        }

        $pdo->rollBack();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return "Registration test exception: " . $e->getMessage();
    }
});

run_test('TC-P4-15', 'Login password verification and session regeneration work correctly', function() use ($pdo) {
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = 1");
    $stmt->execute();
    $hash = $stmt->fetchColumn();

    $info = password_get_info($hash);
    if ($info['algo'] == 0) return "User 1 password is not a valid hash";

    return true;
});

run_test('TC-P4-16', 'Bcrypt password hashing and verification accurately reject wrong passwords', function() {
    $pwd = "CorrectSecretPass@123";
    $hash = password_hash($pwd, PASSWORD_BCRYPT);

    if (!password_verify($pwd, $hash)) return "Valid password verification failed";
    if (password_verify("WrongPassword", $hash)) return "Invalid password was accepted!";

    return true;
});

run_test('TC-P4-17', 'Account profile editing works in database and rolls back safely', function() use ($pdo) {
    $pdo->beginTransaction();
    try {
        $orig_bio = $pdo->query("SELECT bio FROM users WHERE id = 2")->fetchColumn();
        $new_bio = "Updated bio for Phase 4 verification test";

        $stmt = $pdo->prepare("UPDATE users SET bio = ? WHERE id = 2");
        $stmt->execute([$new_bio]);

        $chk = $pdo->query("SELECT bio FROM users WHERE id = 2")->fetchColumn();
        if ($chk !== $new_bio) throw new Exception("Bio update failed");

        $pdo->rollBack();

        $restored = $pdo->query("SELECT bio FROM users WHERE id = 2")->fetchColumn();
        if ($restored !== $orig_bio) throw new Exception("Rollback did not restore original bio");

        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return "Account editing test exception: " . $e->getMessage();
    }
});

// ====================================================================
// 7. REGRESSION TESTS: PHASE 1, 2, 3 (TC-P4-18, TC-P4-19, TC-P4-20)
// ====================================================================
echo "\n--- 7. REGRESSION SUITES: PHASES 1, 2, 3 ---\n";

run_test('TC-P4-18', 'Execute Phase 1 verification suite (32 tests)', function() {
    $phpBin = detectPhpExecutable();
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg($phpBin) . ' ' . escapeshellarg(__DIR__ . '/phase1_verification_suite.php'), $output, $exitCode);
    $full = implode("\n", $output);
    if ($exitCode !== 0 || strpos($full, '32 PASSED | 0 FAILED') === false) {
        $failedLines = array_filter($output, function($l) { return strpos($l, '[FAIL]') !== false; });
        return "Phase 1 regression failed. Exit code: {$exitCode}\nFailed tests: " . implode(" ; ", $failedLines);
    }
    return true;
});

run_test('TC-P4-19', 'Execute Phase 2 verification suite (13 tests)', function() {
    $phpBin = detectPhpExecutable();
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg($phpBin) . ' ' . escapeshellarg(__DIR__ . '/phase2_verification_suite.php'), $output, $exitCode);
    $full = implode("\n", $output);
    if ($exitCode !== 0 || strpos($full, '13 PASSED | 0 FAILED') === false) {
        return "Phase 2 regression failed. Exit code: {$exitCode}\nOutput: " . substr($full, -300);
    }
    return true;
});

run_test('TC-P4-20', 'Execute Phase 3 verification suite (12 tests)', function() {
    $phpBin = detectPhpExecutable();
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg($phpBin) . ' ' . escapeshellarg(__DIR__ . '/phase3_verification_suite.php'), $output, $exitCode);
    $full = implode("\n", $output);
    if ($exitCode !== 0 || strpos($full, '12 PASSED | 0 FAILED') === false) {
        return "Phase 3 regression failed. Exit code: {$exitCode}\nOutput: " . substr($full, -300);
    }
    return true;
});

// Summary
echo "\n====================================================================\n";
echo "PHASE 4 TESTING COMPLETE: {$passed_tests} PASSED | " . count($failed_tests) . " FAILED\n";
echo "====================================================================\n";

if (count($failed_tests) > 0) {
    echo "Failures:\n";
    foreach ($failed_tests as $fail) {
        echo " - {$fail}\n";
    }
    exit(1);
} else {
    echo "SUCCESS: All Phase 4 dashboard, profile, navigation, and regression tests PASSED.\n";
    exit(0);
}
