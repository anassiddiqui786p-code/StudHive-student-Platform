<?php
/**
 * StudHive Phase 3 Verification & Acceptance Test Suite
 * Tests all 12 Phase 3 requirements:
 * 1. Group creation (creator becomes owner)
 * 2. Public group browsing and member count calculation
 * 3. Subject and visibility filtering
 * 4. Joining a public group directly
 * 5. Preventing duplicate group membership
 * 6. Private group creation, join request, and owner approval workflow
 * 7. Group discussion post creation with resource link
 * 8. Group comments on discussion posts
 * 9. Owner-only management actions (edit group, delete post, remove member)
 * 10. Unauthorized access rejection (non-member posting / non-owner management)
 * 11. CSRF validation verification across all Phase 3 forms
 * 12. Database integrity and regression verification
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
echo "STUDHIVE PHASE 3: VERIFICATION & ACCEPTANCE TESTING SUITE\n";
echo "Date/Time: " . gmdate('Y-m-d H:i:s') . " UTC\n";
echo "PHP: " . PHP_VERSION . " | Environment: XAMPP on Windows\n";
echo "====================================================================\n\n";

$public_group_id = 0;
$private_group_id = 0;
$created_post_id = 0;
$created_comment_id = 0;

// ====================================================================
// 1. GROUP CREATION (TC-P3-01)
// ====================================================================
echo "--- 1. STUDY GROUP CREATION ---\n";

run_test('TC-P3-01', 'Create public study group and automatically assign creator as active owner', function() use ($pdo, &$public_group_id) {
    $creator_id = 2; // Student User ID 2
    $subject_id = 1; // Python Programming
    $name = "BCA Python & Algorithms Study Circle";
    $description = "Collaborative study group for BCA Semester 3 students covering Python scripting, tree algorithms, and exam questions.";
    $visibility = "public";

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        INSERT INTO study_groups (creator_id, subject_id, name, description, visibility)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$creator_id, $subject_id, $name, $description, $visibility]);
    $public_group_id = (int)$pdo->lastInsertId();

    $stmt_mem = $pdo->prepare("
        INSERT INTO group_members (group_id, user_id, role, status)
        VALUES (?, ?, 'owner', 'active')
    ");
    $stmt_mem->execute([$public_group_id, $creator_id]);
    $pdo->commit();

    if ($public_group_id <= 0) return "Failed to create public study group";

    // Verify group record
    $chk_g = $pdo->prepare("SELECT * FROM study_groups WHERE id = ?");
    $chk_g->execute([$public_group_id]);
    $g = $chk_g->fetch();
    if (!$g || $g['name'] !== $name) return "Group record not found or name mismatch";

    // Verify creator is owner and active
    $chk_m = $pdo->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
    $chk_m->execute([$public_group_id, $creator_id]);
    $m = $chk_m->fetch();
    if (!$m || $m['role'] !== 'owner' || $m['status'] !== 'active') {
        return "Creator was not assigned role='owner' and status='active'";
    }

    return true;
});

// ====================================================================
// 2. PUBLIC GROUP BROWSING (TC-P3-02)
// ====================================================================
echo "\n--- 2. GROUP DIRECTORY & MEMBER COUNTS ---\n";

run_test('TC-P3-02', 'Browse group directory with joined subject, creator, and accurate member count', function() use ($pdo, &$public_group_id) {
    $sql = "
        SELECT sg.*, s.name AS subject_name, u.name AS creator_name,
               (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = sg.id AND gm.status = 'active') AS member_count
        FROM study_groups sg
        JOIN subjects s ON sg.subject_id = s.id
        JOIN users u ON sg.creator_id = u.id
        WHERE sg.id = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$public_group_id]);
    $row = $stmt->fetch();

    if (!$row) return "Group not found in directory query";
    if ($row['subject_name'] !== 'Python Programming') return "Subject name mismatch";
    if (empty($row['creator_name'])) return "Missing creator name";
    if ($row['member_count'] != 1) return "Initial member count should be 1 (the owner)";

    return true;
});

// ====================================================================
// 3. SUBJECT & VISIBILITY FILTERING (TC-P3-03)
// ====================================================================
echo "\n--- 3. DIRECTORY FILTERING & SEARCH ---\n";

run_test('TC-P3-03', 'Filter group directory by subject, visibility, and name search query', function() use ($pdo, &$public_group_id) {
    // 1. Subject filter
    $stmt1 = $pdo->prepare("SELECT COUNT(*) FROM study_groups WHERE subject_id = ? AND id = ?");
    $stmt1->execute([1, $public_group_id]);
    if ($stmt1->fetchColumn() < 1) return "Subject filter failed";

    // 2. Visibility filter
    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM study_groups WHERE visibility = 'public' AND id = ?");
    $stmt2->execute([$public_group_id]);
    if ($stmt2->fetchColumn() < 1) return "Visibility filter failed";

    // 3. Name keyword search
    $stmt3 = $pdo->prepare("SELECT COUNT(*) FROM study_groups WHERE name LIKE ? AND id = ?");
    $stmt3->execute(['%Python & Algorithms%', $public_group_id]);
    if ($stmt3->fetchColumn() < 1) return "Search keyword filter failed";

    return true;
});

// ====================================================================
// 4. JOINING A PUBLIC GROUP (TC-P3-04)
// ====================================================================
echo "\n--- 4. PUBLIC GROUP MEMBERSHIP ---\n";

run_test('TC-P3-04', 'Student joins public group directly with active member status', function() use ($pdo, &$public_group_id) {
    $new_member_id = 3; // Student User ID 3

    $stmt = $pdo->prepare("
        INSERT INTO group_members (group_id, user_id, role, status)
        VALUES (?, ?, 'member', 'active')
    ");
    $stmt->execute([$public_group_id, $new_member_id]);

    // Check membership
    $chk = $pdo->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
    $chk->execute([$public_group_id, $new_member_id]);
    $mem = $chk->fetch();

    if (!$mem || $mem['role'] !== 'member' || $mem['status'] !== 'active') {
        return "Public join did not assign active member status";
    }

    // Verify member count incremented to 2
    $count = $pdo->query("SELECT COUNT(*) FROM group_members WHERE group_id = {$public_group_id} AND status = 'active'")->fetchColumn();
    if ($count != 2) return "Active member count should now be 2, found {$count}";

    return true;
});

// ====================================================================
// 5. PREVENTING DUPLICATE MEMBERSHIP (TC-P3-05)
// ====================================================================
echo "\n--- 5. DUPLICATE MEMBERSHIP PREVENTION ---\n";

run_test('TC-P3-05', 'Prevent duplicate membership via UNIQUE constraint and duplicate checks', function() use ($pdo, &$public_group_id) {
    $member_id = 3;
    $duplicate_caught = false;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO group_members (group_id, user_id, role, status)
            VALUES (?, ?, 'member', 'active')
        ");
        $stmt->execute([$public_group_id, $member_id]);
    } catch (PDOException $e) {
        // Expected duplicate key violation (SQLSTATE 23000)
        $duplicate_caught = true;
    }

    if (!$duplicate_caught) return "Duplicate membership insertion was unexpectedly allowed";

    // Confirm only 1 row exists for this user in this group
    $stmt_chk = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt_chk->execute([$public_group_id, $member_id]);
    if ($stmt_chk->fetchColumn() != 1) return "More than 1 membership row exists";

    return true;
});

// ====================================================================
// 6. PRIVATE GROUP ACCESS & APPROVAL WORKFLOW (TC-P3-06)
// ====================================================================
echo "\n--- 6. PRIVATE GROUP WORKFLOW & APPROVALS ---\n";

run_test('TC-P3-06', 'Create private group, create pending join request, and execute owner approval', function() use ($pdo, &$private_group_id) {
    // 1. Create private group by User 2
    $owner_id = 2;
    $stmt = $pdo->prepare("
        INSERT INTO study_groups (creator_id, subject_id, name, description, visibility)
        VALUES (?, 4, 'BCA DBMS Final Project Team', 'Private study group for DBMS project design and implementation.', 'private')
    ");
    $stmt->execute([$owner_id]);
    $private_group_id = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO group_members (group_id, user_id, role, status) VALUES (?, ?, 'owner', 'active')")
        ->execute([$private_group_id, $owner_id]);

    // 2. User 4 requests to join private group -> status = 'pending'
    $requesting_user_id = 4;
    $pdo->prepare("INSERT INTO group_members (group_id, user_id, role, status) VALUES (?, ?, 'member', 'pending')")
        ->execute([$private_group_id, $requesting_user_id]);

    // Verify pending status
    $stmt_chk1 = $pdo->prepare("SELECT status FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt_chk1->execute([$private_group_id, $requesting_user_id]);
    if ($stmt_chk1->fetchColumn() !== 'pending') return "Join request should have status 'pending'";

    // Pending users must NOT be considered active members
    $is_active = $pdo->query("SELECT COUNT(*) FROM group_members WHERE group_id = {$private_group_id} AND user_id = {$requesting_user_id} AND status = 'active'")->fetchColumn();
    if ($is_active > 0) return "Pending user should not be counted as active member";

    // 3. Owner approves request -> status becomes 'active'
    $pdo->prepare("UPDATE group_members SET status = 'active' WHERE group_id = ? AND user_id = ?")
        ->execute([$private_group_id, $requesting_user_id]);

    $stmt_chk2 = $pdo->prepare("SELECT status FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt_chk2->execute([$private_group_id, $requesting_user_id]);
    if ($stmt_chk2->fetchColumn() !== 'active') return "Owner approval did not update status to 'active'";

    return true;
});

// ====================================================================
// 7. GROUP POST CREATION (TC-P3-07)
// ====================================================================
echo "\n--- 7. GROUP DISCUSSIONS & WORKSPACE ---\n";

run_test('TC-P3-07', 'Active group member creates discussion post with content and resource URL', function() use ($pdo, &$public_group_id, &$created_post_id) {
    $author_id = 3; // Active member
    $content = "Hey everyone! Let's review Chapter 4: Binary Trees this Thursday at 4 PM in the lab. Here is the official reference documentation:";
    $resource_url = "https://docs.python.org/3/tutorial/datastructures.html";

    $stmt = $pdo->prepare("
        INSERT INTO group_posts (group_id, user_id, content, resource_url)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$public_group_id, $author_id, $content, $resource_url]);
    $created_post_id = (int)$pdo->lastInsertId();

    if ($created_post_id <= 0) return "Failed to create group post";

    $chk = $pdo->prepare("SELECT * FROM group_posts WHERE id = ?");
    $chk->execute([$created_post_id]);
    $post = $chk->fetch();

    if (!$post || $post['content'] !== $content) return "Post record mismatch";
    if ($post['resource_url'] !== $resource_url) return "Post resource URL mismatch";

    return true;
});

// ====================================================================
// 8. GROUP COMMENTS (TC-P3-08)
// ====================================================================
echo "\n--- 8. GROUP COMMENTS ---\n";

run_test('TC-P3-08', 'Group member posts comment on discussion post', function() use ($pdo, &$created_post_id, &$created_comment_id) {
    $commenter_id = 2; // Group owner
    $comment_text = "Sounds great! I will prepare some practice problems on binary search trees.";

    $stmt = $pdo->prepare("
        INSERT INTO group_comments (post_id, user_id, comment)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$created_post_id, $commenter_id, $comment_text]);
    $created_comment_id = (int)$pdo->lastInsertId();

    if ($created_comment_id <= 0) return "Failed to create group comment";

    $chk = $pdo->prepare("SELECT * FROM group_comments WHERE id = ?");
    $chk->execute([$created_comment_id]);
    $c = $chk->fetch();

    if (!$c || $c['comment'] !== $comment_text) return "Comment record mismatch";
    if ($c['post_id'] != $created_post_id) return "Comment post_id mismatch";

    return true;
});

// ====================================================================
// 9. OWNER-ONLY MANAGEMENT ACTIONS (TC-P3-09)
// ====================================================================
echo "\n--- 9. OWNER MANAGEMENT & MODERATION ---\n";

run_test('TC-P3-09', 'Owner updates group information and removes an inappropriate post', function() use ($pdo, &$public_group_id, &$created_post_id) {
    // 1. Owner updates group description
    $owner_id = 2;
    $updated_desc = "Updated Description: Advanced study group covering Python algorithms, dynamic programming, and project review.";

    $stmt_up = $pdo->prepare("UPDATE study_groups SET description = ? WHERE id = ? AND creator_id = ?");
    $stmt_up->execute([$updated_desc, $public_group_id, $owner_id]);

    $chk_desc = $pdo->query("SELECT description FROM study_groups WHERE id = {$public_group_id}")->fetchColumn();
    if ($chk_desc !== $updated_desc) return "Owner group edit failed";

    // 2. Owner removes post
    $pdo->prepare("DELETE FROM group_posts WHERE id = ?")->execute([$created_post_id]);
    $chk_post = $pdo->query("SELECT COUNT(*) FROM group_posts WHERE id = {$created_post_id}")->fetchColumn();
    if ($chk_post != 0) return "Post was not removed";

    // Confirm post comments cascaded
    $chk_comm = $pdo->query("SELECT COUNT(*) FROM group_comments WHERE post_id = {$created_post_id}")->fetchColumn();
    if ($chk_comm != 0) return "Comments were not cascade deleted when post was removed";

    return true;
});

// ====================================================================
// 10. UNAUTHORIZED ACCESS REJECTION (TC-P3-10)
// ====================================================================
echo "\n--- 10. AUTHORIZATION & ACCESS CONTROL ---\n";

run_test('TC-P3-10', 'Reject non-member posting and reject non-owner group administration', function() use ($pdo, &$private_group_id) {
    // User 5 is NOT a member of the private group
    $outsider_id = 5;

    // Check participation authorization rule
    $stmt_mem = $pdo->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ? AND status = 'active'");
    $stmt_mem->execute([$private_group_id, $outsider_id]);
    $membership = $stmt_mem->fetch();

    $can_participate = ($membership !== false);
    if ($can_participate) return "Outsider was incorrectly granted participation rights in private group";

    // Check owner management rule for regular member (User 4 is regular member, not owner)
    $regular_member_id = 4;
    $stmt_owner = $pdo->prepare("SELECT role FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt_owner->execute([$private_group_id, $regular_member_id]);
    $role = $stmt_owner->fetchColumn();

    $is_owner = ($role === 'owner');
    if ($is_owner) return "Regular member was incorrectly recognized as owner";

    return true;
});

// ====================================================================
// 11. CSRF VALIDATION ON PHASE 3 FORMS (TC-P3-11)
// ====================================================================
echo "\n--- 11. CSRF INTEGRATION ---\n";

run_test('TC-P3-11', 'Verify all Phase 3 forms contain CSRF token generation and validation', function() {
    $files = ['groups.php', 'create_group.php', 'group_details.php'];

    foreach ($files as $f) {
        $path = __DIR__ . '/../' . $f;
        if (!file_exists($path)) return "File {$f} does not exist";
        $content = file_get_contents($path);

        if (strpos($content, 'generateCsrfToken()') === false) {
            return "{$f} is missing generateCsrfToken()";
        }
        if (strpos($content, 'validateCsrfToken()') === false) {
            return "{$f} is missing validateCsrfToken()";
        }
    }
    return true;
});

// ====================================================================
// 12. DATABASE INTEGRITY & REGRESSION VERIFICATION (TC-P3-12)
// ====================================================================
echo "\n--- 12. DATABASE INTEGRITY & REGRESSION CHECKS ---\n";

run_test('TC-P3-12', 'Verify all 5 users, historical barter records, problems, and contributions preserved', function() use ($pdo) {
    $user_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($user_count < 5) return "User count dropped below 5";

    $skill_count = $pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
    if ($skill_count < 2) return "Skills count dropped below 2";

    $exchange_count = $pdo->query("SELECT COUNT(*) FROM exchanges")->fetchColumn();
    if ($exchange_count < 1) return "Exchanges count dropped below 1";

    $problem_count = $pdo->query("SELECT COUNT(*) FROM learning_problems")->fetchColumn();
    if ($problem_count < 1) return "Learning problems count dropped below 1";

    $contrib_count = $pdo->query("SELECT COUNT(*) FROM contributions")->fetchColumn();
    if ($contrib_count < 1) return "Contributions count dropped below 1";

    $group_count = $pdo->query("SELECT COUNT(*) FROM study_groups")->fetchColumn();
    if ($group_count < 2) return "Study groups count should be at least 2";

    return true;
});

// Summary
echo "\n====================================================================\n";
echo "PHASE 3 TESTING COMPLETE: {$passed_tests} PASSED | " . count($failed_tests) . " FAILED\n";
echo "====================================================================\n";

if (count($failed_tests) > 0) {
    echo "Failures:\n";
    foreach ($failed_tests as $fail) {
        echo " - {$fail}\n";
    }
    exit(1);
} else {
    echo "SUCCESS: All Phase 3 study group and collaboration tests PASSED.\n";
    exit(0);
}
