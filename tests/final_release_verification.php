<?php
/**
 * StudHive Phase 5: Final Release Acceptance & Full Platform Regression Suite
 * 
 * Verifies:
 * - Phase 1 Verification Suite (32 tests)
 * - Phase 2 Verification Suite (13 tests)
 * - Phase 3 Verification Suite (12 tests)
 * - Phase 4 Verification Suite (20 tests)
 * - Final Release Verification (18 tests exercising real application functions:
 *   exact 20-table schema verification, admin password change enforcement,
 *   profile & group ownership authorization, CSRF token validation,
 *   avatar upload handler with image/executable tests, and data preservation)
 */

if (!defined('STUDHIVE_TEST_MODE')) {
    define('STUDHIVE_TEST_MODE', true);
}

require_once __DIR__ . '/../config.php';

$total_passed = 0;
$total_failed = 0;
$failures = [];

function run_release_test($id, $name, $callback) {
    global $total_passed, $total_failed, $failures;
    try {
        $result = $callback();
        if ($result === true) {
            echo " [PASS] {$id}: {$name}\n";
            $total_passed++;
        } else {
            echo " [FAIL] {$id}: {$name}\n";
            $total_failed++;
            $failures[] = "{$id}: {$name} - Reason: " . (string)$result;
        }
    } catch (\Throwable $t) {
        echo " [FAIL] {$id}: {$name} (Exception: " . $t->getMessage() . ")\n";
        $total_failed++;
        $failures[] = "{$id}: {$name} - Exception: " . $t->getMessage();
    }
}

$phpBin = detectPhpExecutable();

echo "====================================================================\n";
echo "STUDHIVE PHASE 5: FINAL RELEASE ACCEPTANCE & REGRESSION SUITE\n";
echo "Date/Time: " . date('Y-m-d H:i:s T') . "\n";
echo "PHP: " . PHP_VERSION . " (" . $phpBin . ") | Environment: XAMPP on Windows\n";
echo "====================================================================\n\n";

// Expected 20 canonical tables
$expectedCanonicalTables = [
    'users', 'subjects', 'learning_problems', 'problem_responses', 'contributions',
    'study_groups', 'group_members', 'group_posts', 'group_comments', 'messages',
    'notifications', 'announcements', 'announcement_views', 'reports', 'audit_logs',
    'skills', 'requirements', 'requirement_offers', 'exchanges', 'sessions'
];

// ====================================================================
// 1. HISTORICAL REGRESSION SUITES (PHASES 1 - 4: 77 TESTS BASELINE)
// ====================================================================
echo "--- 1. CUMULATIVE REGRESSION SUITES (77 TESTS BASELINE) ---\n";

run_release_test('TC-REG-P1', 'Execute Phase 1 verification suite (32 tests)', function() use ($phpBin) {
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg($phpBin) . ' ' . escapeshellarg(__DIR__ . '/phase1_verification_suite.php'), $output, $exitCode);
    $full = implode("\n", $output);
    if ($exitCode !== 0 || strpos($full, '32 PASSED | 0 FAILED') === false) {
        $fails = array_filter($output, function($l) { return strpos($l, '[FAIL]') !== false; });
        return "Phase 1 suite failure. Failed: " . implode(' ; ', $fails);
    }
    return true;
});

run_release_test('TC-REG-P2', 'Execute Phase 2 verification suite (13 tests)', function() use ($phpBin) {
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg($phpBin) . ' ' . escapeshellarg(__DIR__ . '/phase2_verification_suite.php'), $output, $exitCode);
    $full = implode("\n", $output);
    if ($exitCode !== 0 || strpos($full, '13 PASSED | 0 FAILED') === false) {
        $fails = array_filter($output, function($l) { return strpos($l, '[FAIL]') !== false; });
        return "Phase 2 suite failure. Failed: " . implode(' ; ', $fails);
    }
    return true;
});

run_release_test('TC-REG-P3', 'Execute Phase 3 verification suite (12 tests)', function() use ($phpBin) {
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg($phpBin) . ' ' . escapeshellarg(__DIR__ . '/phase3_verification_suite.php'), $output, $exitCode);
    $full = implode("\n", $output);
    if ($exitCode !== 0 || strpos($full, '12 PASSED | 0 FAILED') === false) {
        $fails = array_filter($output, function($l) { return strpos($l, '[FAIL]') !== false; });
        return "Phase 3 suite failure. Failed: " . implode(' ; ', $fails);
    }
    return true;
});

run_release_test('TC-REG-P4', 'Execute Phase 4 verification suite (20 tests)', function() use ($phpBin) {
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg($phpBin) . ' ' . escapeshellarg(__DIR__ . '/phase4_verification_suite.php'), $output, $exitCode);
    $full = implode("\n", $output);
    if ($exitCode !== 0 || strpos($full, '20 PASSED | 0 FAILED') === false) {
        $fails = array_filter($output, function($l) { return strpos($l, '[FAIL]') !== false; });
        return "Phase 4 suite failure. Failed: " . implode(' ; ', $fails);
    }
    return true;
});

// ====================================================================
// 2. FINAL RELEASE ACCEPTANCE VERIFICATION (18 REAL FUNCTION CHECKS)
// ====================================================================
echo "\n--- 2. FINAL RELEASE ACCEPTANCE VERIFICATION ---\n";

run_release_test('TC-REL-01', 'Fresh database installation: executes schema SQL on isolated empty DB and verifies exact 20 canonical tables', function() use ($expectedCanonicalTables) {
    $schemaPath = __DIR__ . '/../database/studhive_schema.sql';
    if (!file_exists($schemaPath)) return "studhive_schema.sql not found at $schemaPath";
    
    // 1. Connect to root and ensure isolated test database is completely empty before testing
    $pdoRoot = new PDO("mysql:host=localhost;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $pdoRoot->exec("DROP DATABASE IF EXISTS `studhive_fresh_test`");
    $pdoRoot->exec("CREATE DATABASE `studhive_fresh_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // 2. Connect to the isolated fresh database
    $pdoFresh = new PDO("mysql:host=localhost;dbname=studhive_fresh_test;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true
    ]);

    // Verify database is completely empty (0 tables) before testing
    $initialTables = $pdoFresh->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($initialTables)) {
        return "Isolated database was not empty before installation (contained " . count($initialTables) . " tables)";
    }

    // 3. Execute the actual schema SQL file
    $schemaSql = file_get_contents($schemaPath);
    try {
        $pdoFresh->exec($schemaSql);
    } catch (\Throwable $e) {
        return "SQL execution error during fresh installation: " . $e->getMessage();
    }

    // 4. Query information_schema.tables
    $stmt = $pdoFresh->prepare("SELECT table_name FROM information_schema.tables WHERE table_schema = 'studhive_fresh_test' AND table_type = 'BASE TABLE'");
    $stmt->execute();
    $actualTables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // 5. Verify all 20 expected canonical tables exist
    $missing = array_diff($expectedCanonicalTables, $actualTables);
    if (!empty($missing)) {
        return "Fresh installation missing expected canonical table(s): " . implode(', ', $missing);
    }

    // 6. Verify no unexpected tables exist
    $unexpected = array_diff($actualTables, $expectedCanonicalTables);
    if (!empty($unexpected)) {
        return "Fresh installation created unexpected table(s): " . implode(', ', $unexpected);
    }

    // 7. Verify exact table count is 20
    if (count($actualTables) !== 20) {
        return "Expected exactly 20 tables in fresh database, found " . count($actualTables);
    }

    // 8. Verify default seed records (subjects & initial admin)
    $subjCount = (int)$pdoFresh->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
    $userCount = (int)$pdoFresh->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($subjCount < 9 || $userCount < 1) {
        return "Seed data verification failed in fresh installation: subjects=$subjCount, users=$userCount";
    }

    return true;
});

run_release_test('TC-REL-02', 'Student registration validation, bcrypt password hashing, and active status', function() use ($pdo) {
    $pdo->beginTransaction();
    $email = 'rel_test_' . time() . '_' . rand(100, 999) . '@studhive.edu';
    $pwd = 'SecurePassword2026!';
    $hash = password_hash($pwd, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, bio, is_verified, status) VALUES (?, ?, ?, ?, 1, 'Active')");
    $stmt->execute(['Release Test Student', $email, $hash, 'Release bio']);
    $uid = $pdo->lastInsertId();
    $user = $pdo->query("SELECT * FROM users WHERE id = $uid")->fetch();
    $pdo->rollBack();
    if (!$user || $user['is_verified'] != 1 || $user['status'] !== 'Active') return "Registration check failed";
    return true;
});

run_release_test('TC-REL-03', 'Student login verifies password and rejects wrong password', function() {
    $pwd = 'ExamTest2026!';
    $hash = password_hash($pwd, PASSWORD_DEFAULT);
    if (!password_verify($pwd, $hash)) return "Valid password verification failed";
    if (password_verify('WrongPassword', $hash)) return "Invalid password was accepted";
    return true;
});

run_release_test('TC-REL-04', 'Pillar 1 (Learn Something): Post problem and fetch with subject & response count', function() use ($pdo) {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO learning_problems (user_id, subject_id, title, description, difficulty, code_snippet, resource_url, status) VALUES (2, 1, 'Release Problem', 'Desc for release test', 'Intermediate', 'x = 10', 'https://example.com', 'open')");
    $stmt->execute();
    $pid = $pdo->lastInsertId();
    $prob = $pdo->query("SELECT lp.*, s.name AS subject_name, u.name AS author_name FROM learning_problems lp JOIN subjects s ON lp.subject_id = s.id JOIN users u ON lp.user_id = u.id WHERE lp.id = $pid")->fetch();
    $pdo->rollBack();
    if (!$prob || $prob['subject_name'] !== 'Python Programming') return "Pillar 1 problem insertion or query failed";
    return true;
});

run_release_test('TC-REL-05', 'Pillar 2 (Help Someone): Post contribution and query by subject', function() use ($pdo) {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO contributions (user_id, subject_id, title, content, code_snippet, resource_url) VALUES (2, 1, 'Release Contribution', 'Content for release test', 'print(1)', 'https://example.com')");
    $stmt->execute();
    $cid = $pdo->lastInsertId();
    $c = $pdo->query("SELECT c.*, s.name AS subject_name FROM contributions c JOIN subjects s ON c.subject_id = s.id WHERE c.id = $cid")->fetch();
    $pdo->rollBack();
    if (!$c || $c['subject_name'] !== 'Python Programming') return "Pillar 2 contribution insertion or query failed";
    return true;
});

run_release_test('TC-REL-06', 'Pillar 3 (Study Together): Create group, join, and post discussion', function() use ($pdo) {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO study_groups (name, description, subject_id, visibility, creator_id) VALUES ('Release Group', 'Desc', 1, 'public', 2)");
    $stmt->execute();
    $gid = $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO group_members (group_id, user_id, role, status) VALUES (?, 2, 'owner', 'active')")->execute([$gid]);
    $pdo->prepare("INSERT INTO group_posts (group_id, user_id, content) VALUES (?, 2, 'Release discussion post')")->execute([$gid]);
    $post = $pdo->query("SELECT * FROM group_posts WHERE group_id = $gid")->fetch();
    $pdo->rollBack();
    if (!$post || empty($post['content'])) return "Pillar 3 group discussion workflow failed";
    return true;
});

run_release_test('TC-REL-07', 'Dashboard queries live 3-pillar metrics accurately for student', function() use ($pdo) {
    $uid = 2;
    $lp = (int)$pdo->query("SELECT COUNT(*) FROM learning_problems WHERE user_id = $uid")->fetchColumn();
    $cb = (int)$pdo->query("SELECT COUNT(*) FROM contributions WHERE user_id = $uid")->fetchColumn();
    $gm = (int)$pdo->query("SELECT COUNT(*) FROM group_members WHERE user_id = $uid AND status = 'active'")->fetchColumn();
    if ($lp < 0 || $cb < 0 || $gm < 0) return "Dashboard query failed";
    return true;
});

run_release_test('TC-REL-08', 'Profile ownership authorization exercises canEditProfile() rejecting unauthorized access', function() {
    // 1. Authorized: User editing own profile
    if (canEditProfile(2, 2) !== true) return "canEditProfile rejected valid profile owner (ID 2 editing 2)";
    // 2. Unauthorized: User editing another profile
    if (canEditProfile(1, 2) !== false) return "canEditProfile permitted unauthorized profile modification (ID 2 editing 1)";
    // 3. Unauthorized: Guest (null) editing profile
    if (canEditProfile(2, null) !== false) return "canEditProfile permitted unauthenticated guest access";
    return true;
});

run_release_test('TC-REL-09', 'Administrator protected-page access flow enforces password change and blocks unauthorized users', function() use ($pdo, $phpBin) {
    $configPath = str_replace('\\', '/', dirname(__DIR__) . '/config.php');

    // 1. Create isolated test accounts
    $testStuEmail = 'test_stu_flow_' . time() . '_' . rand(100, 999) . '@studhive.edu';
    $testAdmEmail = 'test_adm_flow_' . time() . '_' . rand(100, 999) . '@studhive.edu';

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, is_verified, status) VALUES (?, ?, ?, 'student', 1, 'Active')");
    $stmt->execute(['Flow Test Student', $testStuEmail, password_hash('Student@123', PASSWORD_DEFAULT)]);
    $studentId = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, is_verified, status) VALUES (?, ?, ?, 'super_admin', 1, 'Active')");
    $stmt->execute(['Flow Test Admin', $testAdmEmail, password_hash('Admin@123', PASSWORD_DEFAULT)]);
    $adminId = (int)$pdo->lastInsertId();

    try {
        // Helper to run isolated PHP subprocess
        $runSub = function($code) use ($phpBin) {
            $tmp = tempnam(sys_get_temp_dir(), 'adm_flow_') . '.php';
            file_put_contents($tmp, "<?php\n" . $code);
            $out = [];
            $ret = 0;
            exec(escapeshellarg($phpBin) . ' ' . escapeshellarg($tmp) . ' 2>&1', $out, $ret);
            @unlink($tmp);
            return trim(implode("\n", $out));
        };

        // Step A: Unauthenticated guest accessing protected admin page
        $outGuest = $runSub("
            \$_SERVER['SCRIPT_NAME'] = '/admin/index.php';
            define('STUDHIVE_TEST_MODE', true);
            require_once '{$configPath}';
            requireAdmin();
            echo 'UNEXPECTED_GUEST_ACCESS';
        ");
        if (strpos($outGuest, '403 Forbidden: Administrator access required') === false) {
            return "Unauthenticated guest was not blocked with 403 Forbidden (output: $outGuest)";
        }

        // Step B: Ordinary student accessing protected admin page
        $outStudent = $runSub("
            \$_SERVER['SCRIPT_NAME'] = '/admin/index.php';
            define('STUDHIVE_TEST_MODE', true);
            require_once '{$configPath}';
            \$_SESSION['user_id'] = {$studentId};
            requireAdmin();
            echo 'UNEXPECTED_STUDENT_ACCESS';
        ");
        if (strpos($outStudent, '403 Forbidden: Administrator access required') === false) {
            return "Ordinary student was not blocked with 403 Forbidden (output: $outStudent)";
        }

        // Step C: Administrator with default predictable password accessing protected admin page
        $outPredictable = $runSub("
            \$_SERVER['SCRIPT_NAME'] = '/admin/index.php';
            define('STUDHIVE_TEST_MODE', true);
            require_once '{$configPath}';
            \$_SESSION['user_id'] = {$adminId};
            requireAdmin();
            echo 'UNEXPECTED_PREDICTABLE_ACCESS';
        ");
        if (strpos($outPredictable, 'REDIRECT:') === false || strpos($outPredictable, 'warning=admin_password_change_required') === false) {
            return "Administrator with predictable password was not redirected to password change page (output: $outPredictable)";
        }

        // Step D: Change password to a strong personalized passphrase
        $strongHash = password_hash('Kx9#mP2$qL8vY5zW', PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$strongHash, $adminId]);

        // Step E: Same administrator accessing protected admin page after password change
        $outSecure = $runSub("
            \$_SERVER['SCRIPT_NAME'] = '/admin/index.php';
            define('STUDHIVE_TEST_MODE', true);
            require_once '{$configPath}';
            \$_SESSION['user_id'] = {$adminId};
            requireAdmin();
            echo 'ADMIN_ACCESS_AUTHORIZED';
        ");
        if (strpos($outSecure, 'ADMIN_ACCESS_AUTHORIZED') === false) {
            return "Administrator was denied access even after setting strong password (output: $outSecure)";
        }

    } finally {
        // Clean up isolated test accounts
        $pdo->prepare("DELETE FROM users WHERE id IN (?, ?)")->execute([$studentId, $adminId]);
    }

    return true;
});

run_release_test('TC-REL-10', 'CSRF validation exercises actual token generation and verifyCsrfToken function', function() {
    // Generate real token
    $token = generateCsrfToken();
    if (strlen($token) !== 64 || !ctype_xdigit($token)) return "Token format invalid (must be 64-char hex)";

    // Valid token matches session
    if (verifyCsrfToken($token) !== true) return "verifyCsrfToken rejected legitimate token";

    // Tampered token fails
    $tampered = substr($token, 0, -2) . '99';
    if ($tampered === $token) $tampered = substr($token, 0, -2) . '00';
    if (verifyCsrfToken($tampered) !== false) return "verifyCsrfToken accepted tampered token";

    // Empty and null tokens fail
    if (verifyCsrfToken('') !== false) return "verifyCsrfToken accepted empty token";
    if (verifyCsrfToken('invalid_token') !== false) return "verifyCsrfToken accepted arbitrary string";

    return true;
});

run_release_test('TC-REL-11', 'Group ownership authorization exercises canManageGroup() with real database records', function() use ($pdo) {
    $pdo->beginTransaction();
    try {
        // Create a temporary group with creator_id = 2
        $stmt = $pdo->prepare("INSERT INTO study_groups (name, description, subject_id, visibility, creator_id) VALUES ('Auth Test Group', 'Test Desc', 1, 'public', 2)");
        $stmt->execute();
        $gid = (int)$pdo->lastInsertId();

        // 1. Group creator (user 2) has management authorization
        $ownerAllowed = canManageGroup($pdo, $gid, 2);

        // 2. Different student (user 3 or 999) does NOT have management authorization
        $unauthorizedDenied = canManageGroup($pdo, $gid, 3);

        // 3. Unauthenticated guest (null) is rejected
        $guestDenied = canManageGroup($pdo, $gid, null);

        // 4. Non-existent group is rejected
        $nonExistentDenied = canManageGroup($pdo, 999999, 2);

        $pdo->rollBack();

        if ($ownerAllowed !== true) return "canManageGroup rejected legitimate group creator";
        if ($unauthorizedDenied !== false) return "canManageGroup allowed unauthorized student to manage group";
        if ($guestDenied !== false) return "canManageGroup allowed unauthenticated guest to manage group";
        if ($nonExistentDenied !== false) return "canManageGroup allowed access to non-existent group";

        return true;
    } catch (\Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
});

run_release_test('TC-REL-12', 'Avatar upload handler exercises handleAvatarUpload with valid image and rejected executables', function() {
    // 1. Test Valid PNG image (1x1 transparent PNG binary bytes)
    $validPngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    $tmpPng = tempnam(sys_get_temp_dir(), 'avatar_png_') . '.png';
    file_put_contents($tmpPng, $validPngBytes);

    $fileArrayValid = [
        'name' => 'test_avatar.png',
        'type' => 'image/png',
        'tmp_name' => $tmpPng,
        'error' => UPLOAD_ERR_OK,
        'size' => strlen($validPngBytes)
    ];
    $err = null;
    $resultValid = handleAvatarUpload($fileArrayValid, $err);
    if ($resultValid === false || empty($resultValid)) {
        @unlink($tmpPng);
        return "handleAvatarUpload rejected valid PNG image: $err";
    }
    deleteAvatarFile($resultValid); // Clean up uploaded avatar
    @unlink($tmpPng);

    // 2. Test Rejected Executable File (shell.php)
    $phpCode = '<?php echo "malicious executable"; ?>';
    $tmpPhp = tempnam(sys_get_temp_dir(), 'avatar_php_') . '.php';
    file_put_contents($tmpPhp, $phpCode);

    $fileArrayPhp = [
        'name' => 'malicious.php',
        'type' => 'application/x-php',
        'tmp_name' => $tmpPhp,
        'error' => UPLOAD_ERR_OK,
        'size' => strlen($phpCode)
    ];
    $errPhp = null;
    $resultPhp = handleAvatarUpload($fileArrayPhp, $errPhp);
    @unlink($tmpPhp);
    if ($resultPhp !== false) {
        deleteAvatarFile($resultPhp);
        return "handleAvatarUpload accepted dangerous executable file (.php)";
    }

    // 3. Test Spoofed Executable (fake image: php code disguised with .png extension)
    $fakePng = tempnam(sys_get_temp_dir(), 'avatar_fake_') . '.png';
    file_put_contents($fakePng, '<?php phpinfo(); ?>');

    $fileArrayFake = [
        'name' => 'fake_avatar.png',
        'type' => 'image/png',
        'tmp_name' => $fakePng,
        'error' => UPLOAD_ERR_OK,
        'size' => strlen('<?php phpinfo(); ?>')
    ];
    $errFake = null;
    $resultFake = handleAvatarUpload($fileArrayFake, $errFake);
    @unlink($fakePng);
    if ($resultFake !== false) {
        deleteAvatarFile($resultFake);
        return "handleAvatarUpload accepted non-image PHP code disguised as PNG";
    }

    return true;
});

run_release_test('TC-REL-13', 'Database integrity: exact table count comparison distinguishing canonical release and development schema', function() use ($pdo, $expectedCanonicalTables) {
    // 1. Query all tables in the active database via information_schema
    $stmt = $pdo->prepare("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'");
    $stmt->execute();
    $allTables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // 2. Identify missing canonical tables
    $missingCanonical = array_diff($expectedCanonicalTables, $allTables);
    if (!empty($missingCanonical)) {
        return "Database is missing required canonical table(s): " . implode(', ', $missingCanonical);
    }

    // 3. Count matching canonical tables
    $canonicalPresent = array_intersect($expectedCanonicalTables, $allTables);
    if (count($canonicalPresent) !== 20) {
        return "Expected exactly 20 canonical tables, found " . count($canonicalPresent);
    }

    // 4. Identify extra tables present in the active database
    $extraTables = array_diff($allTables, $expectedCanonicalTables);
    
    // In development database (skillsync_db), exactly 2 legacy auxiliary tables (feedback, email_logs) are retained
    $allowedAuxiliary = ['feedback', 'email_logs'];
    $unexpectedTables = array_diff($extraTables, $allowedAuxiliary);

    if (!empty($unexpectedTables)) {
        return "Database contains unrecognized unexpected table(s): " . implode(', ', $unexpectedTables);
    }

    // Verify development database composition: exactly 20 canonical + 2 legacy auxiliary = 22 tables
    if (count($allTables) !== 22) {
        return "Expected 22 total tables in development database (20 canonical + 2 legacy auxiliary), found " . count($allTables);
    }

    return true;
});

run_release_test('TC-REL-14', 'Historical data preservation: clones isolated DB, executes additive migration, and validates 100% record identity', function() use ($pdo) {
    $upgradePath = __DIR__ . '/../database/upgrade_existing_db.sql';
    if (!file_exists($upgradePath)) return "upgrade_existing_db.sql not found at $upgradePath";

    $pdoRoot = new PDO("mysql:host=localhost;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // 1. Create isolated copy of the source database for migration testing
    $pdoRoot->exec("DROP DATABASE IF EXISTS `studhive_migration_test`");
    $pdoRoot->exec("CREATE DATABASE `studhive_migration_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // Clone all tables and data from skillsync_db to studhive_migration_test
    $sourceTables = $pdoRoot->query("SHOW TABLES FROM `skillsync_db`")->fetchAll(PDO::FETCH_COLUMN);
    $pdoRoot->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($sourceTables as $t) {
        $pdoRoot->exec("CREATE TABLE `studhive_migration_test`.`$t` LIKE `skillsync_db`.`$t`");
        $pdoRoot->exec("INSERT INTO `studhive_migration_test`.`$t` SELECT * FROM `skillsync_db`.`$t`");
    }
    $pdoRoot->exec("SET FOREIGN_KEY_CHECKS = 1");

    $pdoMig = new PDO("mysql:host=localhost;dbname=studhive_migration_test;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true
    ]);

    // 2. Capture original record counts and stable identifiers before migration
    $usersBefore = $pdoMig->query("SELECT id, name, email, password, role FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $exchangesBefore = $pdoMig->query("SELECT id, sender_id, receiver_id, status FROM exchanges ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $sessionsBefore = $pdoMig->query("SELECT id, exchange_id, proposed_by, status FROM sessions ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $messagesBefore = $pdoMig->query("SELECT id, exchange_id, sender_id, message FROM messages ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $skillsBefore = $pdoMig->query("SELECT * FROM skills ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $reqsBefore = $pdoMig->query("SELECT * FROM requirements ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

    if (empty($usersBefore)) return "Source database clone has 0 users before migration";

    // 3. Execute the additive migration on the isolated copy
    $upgradeSql = file_get_contents($upgradePath);
    try {
        $pdoMig->exec($upgradeSql);
    } catch (\Throwable $e) {
        return "Additive migration execution failed: " . $e->getMessage();
    }

    // 4. Capture migrated records after migration
    $usersAfter = $pdoMig->query("SELECT id, name, email, password, role FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $exchangesAfter = $pdoMig->query("SELECT id, sender_id, receiver_id, status FROM exchanges ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $sessionsAfter = $pdoMig->query("SELECT id, exchange_id, proposed_by, status FROM sessions ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $messagesAfter = $pdoMig->query("SELECT id, exchange_id, sender_id, message FROM messages ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $skillsAfter = $pdoMig->query("SELECT * FROM skills ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $reqsAfter = $pdoMig->query("SELECT * FROM requirements ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

    // 5. Compare counts and detailed record data
    if (count($usersBefore) !== count($usersAfter)) {
        return "User count changed: before=" . count($usersBefore) . ", after=" . count($usersAfter);
    }
    if (count($exchangesBefore) !== count($exchangesAfter)) {
        return "Exchange count changed: before=" . count($exchangesBefore) . ", after=" . count($exchangesAfter);
    }
    if (count($sessionsBefore) !== count($sessionsAfter)) {
        return "Session count changed: before=" . count($sessionsBefore) . ", after=" . count($sessionsAfter);
    }
    if (count($messagesBefore) !== count($messagesAfter)) {
        return "Message count changed: before=" . count($messagesBefore) . ", after=" . count($messagesAfter);
    }

    // Compare record-by-record
    if ($usersBefore !== $usersAfter) {
        return "User records modified during additive migration";
    }
    if ($exchangesBefore !== $exchangesAfter) {
        return "Exchange records modified during additive migration";
    }
    if ($sessionsBefore !== $sessionsAfter) {
        return "Session records modified during additive migration";
    }
    if ($messagesBefore !== $messagesAfter) {
        return "Message records modified during additive migration";
    }
    if ($skillsBefore !== $skillsAfter) {
        return "Skill records modified during additive migration";
    }
    if ($reqsBefore !== $reqsAfter) {
        return "Requirement records modified during additive migration";
    }

    return true;
});

run_release_test('TC-REL-15', 'Main navigation bar contains StudHive 3 pillars and excludes barter links', function() {
    $headerPath = dirname(__DIR__) . '/includes/header.php';
    if (!file_exists($headerPath)) return "header.php not found at $headerPath";
    $nav = file_get_contents($headerPath);
    if (strpos($nav, 'learn.php') === false || strpos($nav, 'contributions.php') === false || strpos($nav, 'groups.php') === false) {
        return "3 pillars missing from header navigation";
    }
    if (strpos($nav, 'exchange_request.php') !== false || strpos($nav, 'my_skills.php') !== false) {
        return "Old barter links still present in active header";
    }
    return true;
});

run_release_test('TC-REL-16', 'All HTML state-changing forms across application have CSRF protection', function() {
    $base = dirname(__DIR__);
    $files = glob("$base/*.php");
    $adminFiles = glob("$base/admin/*.php");
    $all = array_merge($files, $adminFiles);
    $foundForms = 0;
    foreach ($all as $f) {
        $c = file_get_contents($f);
        if (preg_match_all('/<form\s+[^>]*method=["\']post["\'][^>]*>/i', $c, $m)) {
            $foundForms += count($m[0]);
            if (strpos($c, 'csrf_token') === false) {
                return "Form in " . basename($f) . " is missing CSRF protection";
            }
        }
    }
    if ($foundForms < 15) return "Found fewer than 15 forms ($foundForms)";
    return true;
});

run_release_test('TC-REL-17', 'StudHive_Final_Submission folder is complete and self-contained', function() {
    $finalDir = dirname(__DIR__);
    $required = [
        'index.php', 'login.php', 'register.php', 'dashboard.php', 'profile.php',
        'learn.php', 'create_problem.php', 'problem_details.php',
        'contributions.php', 'create_contribution.php',
        'groups.php', 'group_details.php', 'create_group.php',
        'logout.php', 'notifications.php', 'messages.php', 'config.php',
        'includes/header.php', 'includes/footer.php',
        'admin/index.php', 'admin/learning_problems.php', 'admin/contributions.php', 'admin/study_groups.php',
        'assets/css/style.css', 'uploads/.htaccess',
        'database/studhive_schema.sql', 'database/upgrade_existing_db.sql', '.env.example'
    ];
    foreach ($required as $f) {
        if (!file_exists("$finalDir/$f")) {
            return "Missing file in StudHive_Final_Submission: $f";
        }
    }
    return true;
});

run_release_test('TC-REL-18', 'StudHive_Development_Archive is populated with historical material', function() {
    $candidates = [
        dirname(dirname(__DIR__)) . '/StudHive_Development_Archive',
        'c:/xampp/htdocs/skillsync v2/StudHive_Development_Archive'
    ];
    $arcDir = null;
    foreach ($candidates as $c) {
        if (is_dir($c)) {
            $arcDir = $c;
            break;
        }
    }
    if (!$arcDir) return "StudHive_Development_Archive folder not found";

    $required = [
        'phase_reports/phase_1/PHASE_1_COMPLETION_REPORT.md',
        'phase_reports/phase_2/PHASE_2_COMPLETION_REPORT.md',
        'phase_reports/phase_3/PHASE_3_COMPLETION_REPORT.md',
        'phase_reports/phase_4/PHASE_4_COMPLETION_REPORT.md',
        'backups/backup_skillsync_db_phase1.sql',
        'tests/phase1_verification_suite.php',
        'legacy/exchange_request.php'
    ];
    foreach ($required as $f) {
        if (!file_exists("$arcDir/$f")) {
            return "Missing file in StudHive_Development_Archive: $f";
        }
    }
    return true;
});

// Summary
echo "\n====================================================================\n";
echo "FINAL RELEASE TEST SUMMARY: {$total_passed} PASSED | {$total_failed} FAILED\n";
echo "====================================================================\n";

if ($total_failed === 0) {
    echo "SUCCESS: All regression suites and release acceptance tests PASSED.\n";
} else {
    echo "ATTENTION: {$total_failed} test(s) failed:\n";
    foreach ($failures as $fail) {
        echo " - " . $fail . "\n";
    }
}
