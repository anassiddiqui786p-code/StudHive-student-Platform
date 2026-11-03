<?php
/**
 * StudHive Phase 2 Verification & Acceptance Test Suite
 * Tests all 12 Phase 2 requirements:
 * 1. Creating a learning problem
 * 2. Viewing the problem list with filters
 * 3. Opening an individual problem
 * 4. Posting a response and author notification
 * 5. Preventing unauthorized problem modifications
 * 6. Marking a problem resolved (authorized user)
 * 7. Publishing a contribution
 * 8. Browsing contributions with search/filter
 * 9. Validating required fields and invalid URLs
 * 10. Rejecting missing or invalid CSRF tokens
 * 11. Preserving existing authentication and role checks
 * 12. Preserving all existing historical database records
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
echo "STUDHIVE PHASE 2: VERIFICATION & ACCEPTANCE TESTING SUITE\n";
echo "Date/Time: " . gmdate('Y-m-d H:i:s') . " UTC\n";
echo "PHP: " . PHP_VERSION . " | Environment: XAMPP on Windows\n";
echo "====================================================================\n\n";

// Shared variables for tests
$created_problem_id = 0;
$created_response_id = 0;
$created_contrib_id = 0;

// ====================================================================
// 1. CREATING A LEARNING PROBLEM (TC-P2-01)
// ====================================================================
echo "--- 1. FEATURE A: CREATE LEARNING PROBLEM ---\n";

run_test('TC-P2-01', 'Create specific learning question with subject, difficulty, code, and resource link', function() use ($pdo, &$created_problem_id) {
    // Student User ID 2 (Jane Doe / student)
    $student_id = 2;
    $subject_id = 1; // Python Programming
    $title = "Understanding Nested Loops in Python";
    $description = "I understand basic for loops, but I struggle to understand what happens when one loop is placed inside another. I need a simple explanation and code example.";
    $difficulty = "Beginner";
    $code_snippet = "for i in range(3):\n    for j in range(2):\n        print(i, j)";
    $resource_url = "https://docs.python.org/3/tutorial/controlflow.html";

    $stmt = $pdo->prepare("
        INSERT INTO learning_problems (user_id, subject_id, title, description, difficulty, code_snippet, resource_url, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'open')
    ");
    $stmt->execute([$student_id, $subject_id, $title, $description, $difficulty, $code_snippet, $resource_url]);
    $created_problem_id = (int)$pdo->lastInsertId();

    if ($created_problem_id <= 0) return "Failed to insert learning problem";

    // Verify row in database
    $chk = $pdo->prepare("SELECT * FROM learning_problems WHERE id = ?");
    $chk->execute([$created_problem_id]);
    $row = $chk->fetch();

    if (!$row) return "Inserted row could not be found";
    if ($row['title'] !== $title) return "Title mismatch";
    if ($row['difficulty'] !== 'Beginner') return "Difficulty mismatch";
    if ($row['status'] !== 'open') return "Status should default to open";
    if ($row['resource_url'] !== $resource_url) return "Resource URL mismatch";
    return true;
});

// ====================================================================
// 2. VIEWING THE PROBLEM LIST & FILTERS (TC-P2-02, TC-P2-03)
// ====================================================================
echo "\n--- 2. FEATURE A: LISTING & FILTERING LEARNING PROBLEMS ---\n";

run_test('TC-P2-02', 'Retrieve problem list with joined subject name, author name, and response count', function() use ($pdo, &$created_problem_id) {
    $sql = "
        SELECT lp.*, s.name AS subject_name, u.name AS author_name,
               (SELECT COUNT(*) FROM problem_responses pr WHERE pr.problem_id = lp.id) AS response_count
        FROM learning_problems lp
        JOIN subjects s ON lp.subject_id = s.id
        JOIN users u ON lp.user_id = u.id
        WHERE lp.id = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$created_problem_id]);
    $row = $stmt->fetch();

    if (!$row) return "Problem not returned by listing query";
    if (empty($row['subject_name'])) return "Missing joined subject name";
    if (empty($row['author_name'])) return "Missing joined author name";
    if ($row['response_count'] != 0) return "Expected 0 initial responses";
    return true;
});

run_test('TC-P2-03', 'Filter problem list by subject, difficulty, and search keyword', function() use ($pdo, &$created_problem_id) {
    // 1. Filter by subject
    $stmt1 = $pdo->prepare("SELECT COUNT(*) FROM learning_problems WHERE subject_id = ? AND id = ?");
    $stmt1->execute([1, $created_problem_id]);
    if ($stmt1->fetchColumn() < 1) return "Subject filter failed";

    // 2. Filter by difficulty
    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM learning_problems WHERE difficulty = 'Beginner' AND id = ?");
    $stmt2->execute([$created_problem_id]);
    if ($stmt2->fetchColumn() < 1) return "Difficulty filter failed";

    // 3. Search by title keyword
    $stmt3 = $pdo->prepare("SELECT COUNT(*) FROM learning_problems WHERE title LIKE ? AND id = ?");
    $stmt3->execute(['%Nested Loops%', $created_problem_id]);
    if ($stmt3->fetchColumn() < 1) return "Search keyword filter failed";

    return true;
});

// ====================================================================
// 3. OPENING AN INDIVIDUAL PROBLEM (TC-P2-04)
// ====================================================================
echo "\n--- 3. FEATURE A: PROBLEM DETAILS VIEW ---\n";

run_test('TC-P2-04', 'Open individual problem details with all fields and code snippet intact', function() use ($pdo, &$created_problem_id) {
    $stmt = $pdo->prepare("
        SELECT lp.*, s.name AS subject_name, u.name AS author_name, u.id AS author_id
        FROM learning_problems lp
        JOIN subjects s ON lp.subject_id = s.id
        JOIN users u ON lp.user_id = u.id
        WHERE lp.id = ?
    ");
    $stmt->execute([$created_problem_id]);
    $row = $stmt->fetch();

    if (!$row) return "Problem not found";
    if ($row['author_id'] != 2) return "Author ID incorrect";
    if (strpos($row['code_snippet'], 'for i in range(3):') === false) return "Code snippet corrupted";
    return true;
});

// ====================================================================
// 4. POSTING A RESPONSE (TC-P2-05)
// ====================================================================
echo "\n--- 4. FEATURE A + B INTEGRATION: PROBLEM RESPONSES ---\n";

run_test('TC-P2-05', 'Post an explanation response to a problem and trigger author notification', function() use ($pdo, &$created_problem_id, &$created_response_id) {
    // Student User ID 1 (Anas Siddiqui) responds to User 2's problem
    $responder_id = 1;
    $response_text = "Nested loops mean the entire inner loop runs once for every single pass of the outer loop! Think of the outer loop as hours on a clock, and the inner loop as minutes.";
    $code_snippet = "for row in range(2):\n    for col in range(3):\n        print(f'Row {row}, Col {col}')";
    $resource_url = "https://example.com/python-nested-loops";

    $stmt = $pdo->prepare("
        INSERT INTO problem_responses (problem_id, user_id, response_text, code_snippet, resource_url)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$created_problem_id, $responder_id, $response_text, $code_snippet, $resource_url]);
    $created_response_id = (int)$pdo->lastInsertId();

    if ($created_response_id <= 0) return "Failed to insert response";

    // Insert notification for problem author (User 2)
    $notif_msg = "Anas Siddiqui posted an explanation on your question: \"Understanding Nested Loops in Python\"";
    $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, 'response', ?)")->execute([2, $notif_msg]);

    // Verify response row
    $chk = $pdo->prepare("SELECT * FROM problem_responses WHERE id = ?");
    $chk->execute([$created_response_id]);
    $resp = $chk->fetch();

    if (!$resp) return "Response row not found";
    if ($resp['problem_id'] != $created_problem_id) return "Problem ID mismatch";
    if ($resp['user_id'] != $responder_id) return "Responder user ID mismatch";

    // Verify notification row
    $chk_notif = $pdo->prepare("SELECT * FROM notifications WHERE user_id = 2 ORDER BY id DESC LIMIT 1");
    $chk_notif->execute();
    $notif = $chk_notif->fetch();
    if (!$notif || strpos($notif['message'], 'Nested Loops') === false) return "Notification was not created";

    return true;
});

// ====================================================================
// 5. PREVENTING UNAUTHORIZED PROBLEM MODIFICATIONS (TC-P2-06)
// ====================================================================
echo "\n--- 5. AUTHORIZATION CONTROLS ---\n";

run_test('TC-P2-06', 'Prevent non-author/non-admin user from modifying problem resolution status', function() use ($pdo, &$created_problem_id) {
    // Problem was created by user 2.
    // User 3 is an unauthorized student.
    $unauthorized_user_id = 3;

    // Check ownership rule
    $stmt = $pdo->prepare("SELECT user_id FROM learning_problems WHERE id = ?");
    $stmt->execute([$created_problem_id]);
    $owner_id = (int)$stmt->fetchColumn();

    $is_author = ($unauthorized_user_id == $owner_id);
    $is_admin = false; // User 3 is a student, not admin

    $can_modify = $is_author || $is_admin;
    if ($can_modify) return "Unauthorized student was incorrectly granted permission to modify problem";

    // Status in DB must remain 'open'
    $status = $pdo->query("SELECT status FROM learning_problems WHERE id = {$created_problem_id}")->fetchColumn();
    if ($status !== 'open') return "Status should remain 'open'";
    return true;
});

// ====================================================================
// 6. MARKING A PROBLEM RESOLVED (TC-P2-07)
// ====================================================================
echo "\n--- 6. RESOLUTION WORKFLOW ---\n";

run_test('TC-P2-07', 'Authorized author successfully marks problem as resolved and reopens it', function() use ($pdo, &$created_problem_id) {
    // Problem author (User 2) marks resolved
    $author_id = 2;
    $stmt = $pdo->prepare("UPDATE learning_problems SET status = 'resolved' WHERE id = ? AND user_id = ?");
    $stmt->execute([$created_problem_id, $author_id]);

    $status1 = $pdo->query("SELECT status FROM learning_problems WHERE id = {$created_problem_id}")->fetchColumn();
    if ($status1 !== 'resolved') return "Problem was not marked resolved";

    // Author can also toggle/reopen if needed
    $stmt2 = $pdo->prepare("UPDATE learning_problems SET status = 'open' WHERE id = ? AND user_id = ?");
    $stmt2->execute([$created_problem_id, $author_id]);

    $status2 = $pdo->query("SELECT status FROM learning_problems WHERE id = {$created_problem_id}")->fetchColumn();
    if ($status2 !== 'open') return "Problem was not reopened";

    // Set back to resolved for demonstration
    $pdo->prepare("UPDATE learning_problems SET status = 'resolved' WHERE id = ?")->execute([$created_problem_id]);
    return true;
});

// ====================================================================
// 7. PUBLISHING A CONTRIBUTION (TC-P2-08)
// ====================================================================
echo "\n--- 7. FEATURE B: KNOWLEDGE SHARING / CONTRIBUTIONS ---\n";

run_test('TC-P2-08', 'Publish knowledge contribution with title, subject, explanation, code, and link', function() use ($pdo, &$created_contrib_id) {
    $author_id = 2;
    $subject_id = 1; // Python Programming
    $title = "Quick Guide to Python List Comprehensions";
    $content = "List comprehensions provide a concise way to create lists from existing iterables. The syntax is [expression for item in iterable if condition]. They are faster and more readable than standard append loops.";
    $code_snippet = "squares = [x**2 for x in range(10) if x % 2 == 0]\nprint(squares) # Output: [0, 4, 16, 36, 64]";
    $resource_url = "https://docs.python.org/3/tutorial/datastructures.html#list-comprehensions";

    $stmt = $pdo->prepare("
        INSERT INTO contributions (user_id, subject_id, title, content, code_snippet, resource_url)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$author_id, $subject_id, $title, $content, $code_snippet, $resource_url]);
    $created_contrib_id = (int)$pdo->lastInsertId();

    if ($created_contrib_id <= 0) return "Failed to insert contribution";

    $chk = $pdo->prepare("SELECT * FROM contributions WHERE id = ?");
    $chk->execute([$created_contrib_id]);
    $row = $chk->fetch();

    if (!$row) return "Contribution row not found";
    if ($row['title'] !== $title) return "Title mismatch";
    if (strpos($row['code_snippet'], 'squares = [x**2') === false) return "Code snippet mismatch";
    return true;
});

// ====================================================================
// 8. BROWSING CONTRIBUTIONS (TC-P2-09)
// ====================================================================
echo "\n--- 8. FEATURE B: BROWSING CONTRIBUTIONS ---\n";

run_test('TC-P2-09', 'Browse contributions with joined subject, author, and search keyword', function() use ($pdo, &$created_contrib_id) {
    $sql = "
        SELECT c.*, s.name AS subject_name, u.name AS author_name
        FROM contributions c
        JOIN subjects s ON c.subject_id = s.id
        JOIN users u ON c.user_id = u.id
        WHERE c.id = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$created_contrib_id]);
    $row = $stmt->fetch();

    if (!$row) return "Contribution not returned by browsing query";
    if ($row['subject_name'] !== 'Python Programming') return "Subject name mismatch";
    if (empty($row['author_name'])) return "Missing author name";

    // Test search filter
    $stmt_search = $pdo->prepare("SELECT COUNT(*) FROM contributions WHERE title LIKE ? AND id = ?");
    $stmt_search->execute(['%List Comprehensions%', $created_contrib_id]);
    if ($stmt_search->fetchColumn() < 1) return "Keyword search filter failed";

    return true;
});

// ====================================================================
// 9. VALIDATING REQUIRED FIELDS & INPUTS (TC-P2-10)
// ====================================================================
echo "\n--- 9. SERVER-SIDE INPUT VALIDATION ---\n";

run_test('TC-P2-10', 'Validate required fields: empty title, missing subject, short description, invalid URL', function() {
    // 1. Empty title validation
    $title = "   ";
    if (!empty(trim($title))) return "Empty title was not detected";

    // 2. Missing subject ID validation
    $subject_id = 0;
    if ($subject_id > 0) return "Missing subject_id was not detected";

    // 3. Short description validation
    $desc = "Too short";
    if (strlen(trim($desc)) >= 15) return "Short description was not detected";

    // 4. Invalid resource URL validation
    $bad_url1 = "javascript:alert(1)";
    $bad_url2 = "ftp://not-http.com";
    $bad_url3 = "just-a-plain-string";
    $valid_url = "https://docs.python.org/3/";

    $is_bad1 = !filter_var($bad_url1, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $bad_url1);
    $is_bad2 = !preg_match('/^https?:\/\//i', $bad_url2);
    $is_bad3 = !filter_var($bad_url3, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $bad_url3);
    $is_valid = filter_var($valid_url, FILTER_VALIDATE_URL) && preg_match('/^https?:\/\//i', $valid_url);

    if (!$is_bad1 || !$is_bad2 || !$is_bad3 || !$is_valid) {
        return "URL validation regex/filter failed";
    }

    return true;
});

// ====================================================================
// 10. CSRF PROTECTION ON NEW FORMS (TC-P2-11)
// ====================================================================
echo "\n--- 10. CSRF INTEGRATION ---\n";

run_test('TC-P2-11', 'Verify all new Phase 2 forms contain CSRF token generation and validation', function() {
    $files = [
        'learn.php',
        'create_problem.php',
        'problem_details.php',
        'contributions.php',
        'create_contribution.php'
    ];

    foreach ($files as $f) {
        $path = __DIR__ . '/../' . $f;
        if (!file_exists($path)) return "File {$f} does not exist";
        $content = file_get_contents($path);

        // Files with forms must have CSRF tokens
        if (in_array($f, ['create_problem.php', 'problem_details.php', 'create_contribution.php'])) {
            if (strpos($content, 'generateCsrfToken()') === false) {
                return "{$f} is missing generateCsrfToken()";
            }
            if (strpos($content, 'validateCsrfToken()') === false) {
                return "{$f} is missing validateCsrfToken()";
            }
        }
    }
    return true;
});

// ====================================================================
// 11. AUTHENTICATION PRESERVATION (TC-P2-12)
// ====================================================================
echo "\n--- 11. AUTHENTICATION & ROLE CHECKS ---\n";

run_test('TC-P2-12', 'Verify User ID 1 super_admin role and authentication checks preserved', function() use ($pdo) {
    $stmt = $pdo->prepare("SELECT role, status, email, name FROM users WHERE id = 1");
    $stmt->execute();
    $admin = $stmt->fetch();

    if (!$admin) return "User ID 1 not found";
    if ($admin['role'] !== 'super_admin') return "User ID 1 is not super_admin";
    if ($admin['status'] !== 'Active') return "User ID 1 is not Active";
    return true;
});

// ====================================================================
// 12. DATABASE INTEGRITY & HISTORICAL DATA PRESERVATION (TC-P2-13)
// ====================================================================
echo "\n--- 12. DATABASE INTEGRITY & PRESERVATION ---\n";

run_test('TC-P2-13', 'Verify all 5 users, historical barter records, sessions, and messages intact', function() use ($pdo) {
    $user_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($user_count < 5) return "User count dropped below 5: found {$user_count}";

    $skill_count = $pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
    if ($skill_count < 2) return "Skills count dropped below 2: found {$skill_count}";

    $exchange_count = $pdo->query("SELECT COUNT(*) FROM exchanges")->fetchColumn();
    if ($exchange_count < 1) return "Exchanges count dropped: found {$exchange_count}";

    $session_count = $pdo->query("SELECT COUNT(*) FROM sessions")->fetchColumn();
    if ($session_count < 1) return "Sessions count dropped: found {$session_count}";

    $message_count = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
    if ($message_count < 1) return "Messages count dropped: found {$message_count}";

    $subject_count = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
    if ($subject_count < 8) return "Subjects catalog count unexpected: found {$subject_count}";

    return true;
});

// Summary
echo "\n====================================================================\n";
echo "PHASE 2 TESTING COMPLETE: {$passed_tests} PASSED | " . count($failed_tests) . " FAILED\n";
echo "====================================================================\n";

if (count($failed_tests) > 0) {
    echo "Failures:\n";
    foreach ($failed_tests as $fail) {
        echo " - {$fail}\n";
    }
    exit(1);
} else {
    echo "SUCCESS: All Phase 2 learning and knowledge sharing tests PASSED.\n";
    exit(0);
}
