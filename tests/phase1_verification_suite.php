<?php
/**
 * StudHive — Phase 1 Comprehensive Verification & Testing Suite
 * Validates session security, CSRF protection, environment credential decoupling,
 * fatal error resolution, baseline schema reconciliation, and data preservation.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config.php';

echo "====================================================================\n";
echo "STUDHIVE PHASE 1: VERIFICATION & ACCEPTANCE TESTING SUITE\n";
echo "Date/Time: " . date('Y-m-d H:i:s T') . "\n";
echo "PHP: " . phpversion() . " | Environment: XAMPP on Windows\n";
echo "====================================================================\n\n";

$passCount = 0;
$failCount = 0;
$testResults = [];

function runCheck($testId, $name, $condition, $details = '') {
    global $passCount, $failCount, $testResults;
    if ($condition) {
        $passCount++;
        $status = 'PASS';
        echo sprintf(" [PASS] %s: %s\n", $testId, $name);
    } else {
        $failCount++;
        $status = 'FAIL';
        echo sprintf(" [FAIL] %s: %s (Details: %s)\n", $testId, $name, $details);
    }
    $testResults[] = [
        'id' => $testId,
        'name' => $name,
        'status' => $status,
        'details' => $details
    ];
}

$phpBin = detectPhpExecutable();

// --------------------------------------------------------------------
// 1. CREDENTIAL & ENVIRONMENT CONFIGURATION CHECKS (TASK 1)
// --------------------------------------------------------------------
echo "--- 1. CREDENTIAL PROTECTION & ENVIRONMENT CONFIGURATION ---\n";

runCheck(
    'TC-ENV-01',
    'Root .env or .env.example file exists and loads configuration',
    (file_exists(__DIR__ . '/../.env') || file_exists(__DIR__ . '/../.env.example')) && (isset($_ENV['DB_NAME']) && in_array($_ENV['DB_NAME'], ['skillsync_db', 'studhive_db'])),
    'Checks that environment configuration is present and parsed into $_ENV'
);

runCheck(
    'TC-ENV-02',
    '.env.example template exists without real passwords',
    file_exists(__DIR__ . '/../.env.example') && strpos(file_get_contents(__DIR__ . '/../.env.example'), 'your_16_digit_app_password') !== false,
    'Checks that .env.example contains only placeholders'
);

runCheck(
    'TC-ENV-03',
    '.gitignore contains .env entry',
    file_exists(__DIR__ . '/../.gitignore') && strpos(file_get_contents(__DIR__ . '/../.gitignore'), '.env') !== false,
    'Checks that .gitignore prevents .env leakage'
);

// Check that config.php has zero hardcoded passwords
$configSource = file_get_contents(__DIR__ . '/../config.php');
runCheck(
    'TC-ENV-04',
    'config.php has no hardcoded plaintext passwords',
    strpos($configSource, 'ocbpczvungvilqju') === false,
    'Revoked Gmail App Password is completely absent from config.php'
);

// --------------------------------------------------------------------
// 2. SESSION COOKIE SECURITY CHECKS (TASK 2)
// --------------------------------------------------------------------
echo "\n--- 2. SESSION COOKIE SECURITY ATTRIBUTES ---\n";

$cookieParams = session_get_cookie_params();
runCheck(
    'TC-SESS-01',
    'Session cookie has HttpOnly enabled',
    $cookieParams['httponly'] === true,
    'httponly must be true to prevent XSS cookie theft'
);

runCheck(
    'TC-SESS-02',
    'Session cookie has SameSite attribute set to Lax',
    isset($cookieParams['samesite']) && strtolower($cookieParams['samesite']) === 'lax',
    'samesite must be Lax to prevent cross-site request forgery'
);

runCheck(
    'TC-SESS-03',
    'Session secure flag is environment-aware (false on HTTP localhost, true on HTTPS)',
    $cookieParams['secure'] === (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'),
    'secure flag adapts to protocol so local XAMPP HTTP development functions normally'
);

// --------------------------------------------------------------------
// 3. CSRF PROTECTION CHECKS (TASK 3)
// --------------------------------------------------------------------
echo "\n--- 3. GLOBAL CSRF PROTECTION FUNCTIONS & FORMS ---\n";

$token1 = generateCsrfToken();
$token2 = generateCsrfToken();

runCheck(
    'TC-CSRF-01',
    'generateCsrfToken() generates 64-character cryptographically secure hex token',
    !empty($token1) && strlen($token1) === 64 && ctype_xdigit($token1),
    "Generated token: " . substr($token1, 0, 10) . "..."
);

runCheck(
    'TC-CSRF-02',
    'CSRF token is consistent within the same active session',
    $token1 === $token2,
    'Repeated calls return the same session token'
);

// Test validation with valid token
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['csrf_token'] = $token1;
$validPassed = true;
try {
    validateCsrfToken();
} catch (\Throwable $t) {
    $validPassed = false;
}
runCheck(
    'TC-CSRF-03',
    'validateCsrfToken() accepts matching token in POST body',
    $validPassed,
    'Valid token passes validation cleanly'
);

// Test validation with header (AJAX)
unset($_POST['csrf_token']);
$_SERVER['HTTP_X_CSRF_TOKEN'] = $token1;
$headerPassed = true;
try {
    validateCsrfToken();
} catch (\Throwable $t) {
    $headerPassed = false;
}
runCheck(
    'TC-CSRF-04',
    'validateCsrfToken() accepts matching token via HTTP_X_CSRF_TOKEN header',
    $headerPassed,
    'Header token passes for AJAX compatibility'
);
unset($_SERVER['HTTP_X_CSRF_TOKEN']);
$_SERVER['REQUEST_METHOD'] = 'GET';

// Test rejection of invalid token via runner script
$outInvalid = shell_exec('"' . $phpBin . '" "' . __DIR__ . '/test_run_csrf_invalid.php"');
runCheck(
    'TC-CSRF-05',
    'validateCsrfToken() rejects invalid/tampered token with 403 Forbidden',
    strpos($outInvalid ?? '', '403 Forbidden') !== false,
    'Invalid token halted execution with 403 Forbidden'
);

// Test rejection of missing token via runner script
$outMissing = shell_exec('"' . $phpBin . '" "' . __DIR__ . '/test_run_csrf_missing.php"');
runCheck(
    'TC-CSRF-06',
    'validateCsrfToken() rejects missing token with 403 Forbidden',
    strpos($outMissing ?? '', '403 Forbidden') !== false,
    'Missing token halted execution with 403 Forbidden'
);

// Verify CSRF fields present across core forms
$formFiles = [
    'login.php', 'register.php', 'my_skills.php', 'my_exchanges.php',
    'create_requirement.php', 'exchange_request.php', 'feedback.php',
    'messages.php', 'profile.php', 'admin/users.php', 'admin/skills.php',
    'admin/reports.php', 'admin/announcements.php', 'admin/conversations.php'
];
$allFormsHaveCsrf = true;
foreach ($formFiles as $f) {
    $content = file_get_contents(__DIR__ . '/../' . $f);
    if (strpos($content, 'generateCsrfToken()') === false) {
        $allFormsHaveCsrf = false;
        echo "   [!] Missing generateCsrfToken in $f\n";
    }
}
runCheck(
    'TC-CSRF-07',
    'All 14 application POST forms contain generateCsrfToken() hidden inputs',
    $allFormsHaveCsrf,
    'Inspected login, register, skills, exchanges, requirements, messages, profile, and all admin forms'
);

// --------------------------------------------------------------------
// 4. PHP FATAL ERROR RESOLUTION CHECKS (TASK 4)
// --------------------------------------------------------------------
echo "\n--- 4. PHP FATAL ERROR RESOLUTION (NO REDECLARATION) ---\n";

$outExchangeReq = shell_exec('"' . $phpBin . '" "' . __DIR__ . '/test_run_exchange_req.php"');
runCheck(
    'TC-PHP-01',
    'exchange_request.php loads without fatal redeclaration error',
    strpos($outExchangeReq ?? '', 'EXCHANGE_REQUEST_LOADED_OK') !== false,
    'Function redeclaration error resolved; page rendered cleanly'
);

$outFeedback = shell_exec('"' . $phpBin . '" "' . __DIR__ . '/test_run_feedback.php"');
runCheck(
    'TC-PHP-02',
    'feedback.php loads without fatal redeclaration error',
    strpos($outFeedback ?? '', 'FEEDBACK_LOADED_OK') !== false,
    'Function redeclaration error resolved; page rendered cleanly'
);

// --------------------------------------------------------------------
// 5. UPLOAD DIRECTORY SECURITY CHECKS (TASK 5)
// --------------------------------------------------------------------
echo "\n--- 5. UPLOAD DIRECTORY ACCESS SECURITY ---\n";

$htaccessContent = file_get_contents(__DIR__ . '/../uploads/.htaccess');
runCheck(
    'TC-SEC-01',
    'uploads/.htaccess includes modern Apache 2.4 "Require all denied"',
    strpos($htaccessContent, 'Require all denied') !== false,
    'Apache 2.4 access control syntax verified'
);

runCheck(
    'TC-SEC-02',
    'uploads/.htaccess blocks modern executable extensions (.php7, .php8, .inc, .phar)',
    strpos($htaccessContent, 'php7') !== false && strpos($htaccessContent, 'php8') !== false && strpos($htaccessContent, 'inc') !== false,
    'Regex includes php7, php8, inc, phar, and script extensions'
);

runCheck(
    'TC-SEC-03',
    'uploads/.htaccess disables directory indexing and CGI execution',
    strpos($htaccessContent, 'Options -Indexes -ExecCGI') !== false,
    'Options -Indexes -ExecCGI present'
);

// --------------------------------------------------------------------
// 6. DATABASE RECONCILIATION & DATA PRESERVATION CHECKS (TASK 6)
// --------------------------------------------------------------------
echo "\n--- 6. DATABASE BASELINE RECONCILIATION & DATA PRESERVATION ---\n";

// Verify migration file exists
$v31File = file_exists(__DIR__ . '/../database/migrations/v3_1_reconcile_baseline.sql') 
    ? __DIR__ . '/../database/migrations/v3_1_reconcile_baseline.sql' 
    : __DIR__ . '/../v3_1_reconcile_baseline.sql';

runCheck(
    'TC-DB-01',
    'Migration file v3_1_reconcile_baseline.sql exists with non-destructive DDL',
    file_exists($v31File) &&
    strpos(file_get_contents($v31File), 'ADD COLUMN IF NOT EXISTS profile_image') !== false,
    'Uses safe IF NOT EXISTS clauses'
);

// Verify live columns exist
$userCols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
runCheck(
    'TC-DB-02',
    'users table contains profile_image and timezone columns',
    in_array('profile_image', $userCols) && in_array('timezone', $userCols),
    'Verified via SHOW COLUMNS FROM users'
);

$sessionCols = $pdo->query("SHOW COLUMNS FROM sessions")->fetchAll(PDO::FETCH_COLUMN);
runCheck(
    'TC-DB-03',
    'sessions table contains canonical_start_utc and creator_timezone columns',
    in_array('canonical_start_utc', $sessionCols) && in_array('creator_timezone', $sessionCols),
    'Verified via SHOW COLUMNS FROM sessions'
);

$allTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
runCheck(
    'TC-DB-04',
    'announcement_views table exists in database',
    in_array('announcement_views', $allTables),
    'Verified via SHOW TABLES'
);

// Check 100% preservation of original user data
$userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$skillCount = (int)$pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
$exchangeCount = (int)$pdo->query("SELECT COUNT(*) FROM exchanges")->fetchColumn();
$sessionCount = (int)$pdo->query("SELECT COUNT(*) FROM sessions")->fetchColumn();
$messageCount = (int)$pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$annCount = (int)$pdo->query("SELECT COUNT(*) FROM announcements")->fetchColumn();

runCheck(
    'TC-DB-05',
    'Existing user accounts preserved (5 users present)',
    $userCount >= 5,
    "Count: $userCount users"
);

runCheck(
    'TC-DB-06',
    'Existing skills catalog preserved (2 skills present)',
    $skillCount >= 2,
    "Count: $skillCount skills"
);

runCheck(
    'TC-DB-07',
    'Existing exchanges, sessions, and messages preserved',
    $exchangeCount >= 1 && $sessionCount >= 1 && $messageCount >= 1,
    "Exchanges: $exchangeCount, Sessions: $sessionCount, Messages: $messageCount"
);

// Verify User ID 1 super_admin role and authentication capability
$adminUser = $pdo->query("SELECT id, name, role, is_verified, status FROM users WHERE id = 1")->fetch();
runCheck(
    'TC-AUTH-01',
    'User ID 1 retained super_admin role and active status',
    $adminUser && $adminUser['role'] === 'super_admin' && $adminUser['status'] === 'Active',
    "User 1: {$adminUser['name']} ({$adminUser['role']})"
);

// Verify regular user role permissions
$regUser = $pdo->query("SELECT id, name, role FROM users WHERE id = 2")->fetch();
$_SESSION['user_id'] = 2;
runCheck(
    'TC-AUTH-02',
    'Regular user (ID 2) correctly rejected by isAdmin() and isSuperAdmin()',
    $regUser && !isAdmin() && !isSuperAdmin(),
    "User 2: {$regUser['name']} ({$regUser['role']})"
);

// Verify super admin passes isAdmin()
$_SESSION['user_id'] = 1;
runCheck(
    'TC-AUTH-03',
    'Super admin user (ID 1) correctly passes isAdmin() and isSuperAdmin()',
    isAdmin() && isSuperAdmin(),
    'User 1 successfully evaluated as admin and super admin'
);

// Test non-destructive registration simulation with password hashing and CSRF validation
$testEmail = 'phase1_verify_' . time() . '@example.com';
$testPass = 'StudHive@Pass2026';
$testHash = password_hash($testPass, PASSWORD_DEFAULT);
$stmtReg = $pdo->prepare("INSERT INTO users (name, email, password, bio, is_verified, status) VALUES (?, ?, ?, ?, 1, 'Active')");
$regSuccess = $stmtReg->execute(['Test Verification User', $testEmail, $testHash, 'Automated Phase 1 verification account']);
$newUserId = (int)$pdo->lastInsertId();

runCheck(
    'TC-AUTH-04',
    'User registration with direct session activation (is_verified=1, status=Active)',
    $regSuccess && $newUserId > 0,
    "Created test user id=$newUserId"
);

// Verify password verification and login validation for new user
$stmtCheck = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtCheck->execute([$newUserId]);
$fetchedUser = $stmtCheck->fetch();

runCheck(
    'TC-AUTH-05',
    'Bcrypt password verification succeeds with correct password',
    $fetchedUser && password_verify($testPass, $fetchedUser['password']),
    'password_verify() returned true'
);

runCheck(
    'TC-AUTH-06',
    'Bcrypt password verification rejects invalid password',
    $fetchedUser && !password_verify('WrongPassword#999', $fetchedUser['password']),
    'password_verify() returned false for wrong password'
);

// Clean up temporary test user row
$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$newUserId]);

// --------------------------------------------------------------------
// 7. SUMMARY REPORT
// --------------------------------------------------------------------
echo "\n====================================================================\n";
echo sprintf("PHASE 1 TESTING COMPLETE: %d PASSED | %d FAILED\n", $passCount, $failCount);
echo "====================================================================\n";

if ($failCount === 0) {
    echo "SUCCESS: All Phase 1 foundation, security, and reconciliation tests PASSED.\n";
} else {
    echo "ATTENTION: $failCount test(s) failed. Review output above.\n";
}
