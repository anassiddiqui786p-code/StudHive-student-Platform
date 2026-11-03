<?php
/**
 * StudHive — Group Workspace & Management
 * Unified collaborative workspace for study group discussions,
 * resource sharing, comments, and membership management.
 */
require_once 'config.php';

$group_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($group_id <= 0) {
    header("Location: groups.php");
    exit;
}

// Fetch group details with creator info and subject
$stmt = $pdo->prepare("
    SELECT sg.*, s.name AS subject_name, u.name AS creator_name, u.profile_image AS creator_avatar
    FROM study_groups sg
    JOIN subjects s ON sg.subject_id = s.id
    JOIN users u ON sg.creator_id = u.id
    WHERE sg.id = ?
");
$stmt->execute([$group_id]);
$group = $stmt->fetch();

if (!$group) {
    header("Location: groups.php");
    exit;
}

$current_user_id = getCurrentUserId();
$is_admin = isAdmin();

// Fetch current user's membership in this group
$membership = null;
if (isLoggedIn()) {
    $stmt_mem = $pdo->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt_mem->execute([$group_id, $current_user_id]);
    $membership = $stmt_mem->fetch();
}

$is_member = $membership && ($membership['status'] === 'active');
$is_pending = $membership && ($membership['status'] === 'pending');
$is_owner = canManageGroup($pdo, $group_id, $current_user_id) || ($membership && $membership['role'] === 'owner');
$can_participate = $is_member || $is_owner;

$feedback = '';
$feedback_type = '';

// Handle POST actions: Post, Comment, Join, Leave, Manage (Edit, Delete, Approve, Remove)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection
    requireLogin();

    $action = $_POST['action'] ?? '';

    // Action 1: Join Public Group
    if ($action === 'join_public' && $group['visibility'] === 'public') {
        if (!$membership) {
            $pdo->prepare("
                INSERT INTO group_members (group_id, user_id, role, status)
                VALUES (?, ?, 'member', 'active')
            ")->execute([$group_id, $current_user_id]);
            header("Location: group_details.php?id=" . $group_id . "&joined=1");
            exit;
        }
    }

    // Action 2: Request to Join Private Group
    elseif ($action === 'request_private' && $group['visibility'] === 'private') {
        if (!$membership) {
            $pdo->prepare("
                INSERT INTO group_members (group_id, user_id, role, status)
                VALUES (?, ?, 'member', 'pending')
            ")->execute([$group_id, $current_user_id]);

            $sender_name = getCurrentUserName();
            $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, 'group_request', ?)")
                ->execute([$group['creator_id'], "{$sender_name} requested to join your private group \"{$group['name']}\"."]);

            header("Location: group_details.php?id=" . $group_id . "&requested=1");
            exit;
        }
    }

    // Action 3: Leave Group (Non-owners only)
    elseif ($action === 'leave_group') {
        if ($membership && $membership['role'] !== 'owner') {
            $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?")
                ->execute([$group_id, $current_user_id]);
            header("Location: groups.php?left=1");
            exit;
        }
    }

    // Action 4: Publish Discussion Post (Active members only)
    elseif ($action === 'create_post') {
        if (!$can_participate) {
            http_response_code(403);
            die('403 Forbidden: Only active members can post in this group.');
        }

        $content      = trim($_POST['content'] ?? '');
        $resource_url = trim($_POST['resource_url'] ?? '');

        if (empty($content)) {
            $feedback = "Post content cannot be empty.";
            $feedback_type = "error";
        } elseif (!empty($resource_url) && (!filter_var($resource_url, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $resource_url))) {
            $feedback = "Resource URL must be a valid link starting with http:// or https://";
            $feedback_type = "error";
        } else {
            $stmt_post = $pdo->prepare("
                INSERT INTO group_posts (group_id, user_id, content, resource_url)
                VALUES (?, ?, ?, ?)
            ");
            $stmt_post->execute([
                $group_id,
                $current_user_id,
                $content,
                !empty($resource_url) ? $resource_url : null
            ]);
            header("Location: group_details.php?id=" . $group_id . "#posts");
            exit;
        }
    }

    // Action 5: Add Comment on Post (Active members only)
    elseif ($action === 'add_comment') {
        if (!$can_participate) {
            http_response_code(403);
            die('403 Forbidden: Only active members can comment.');
        }

        $post_id = (int)($_POST['post_id'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');

        if ($post_id > 0 && !empty($comment)) {
            $stmt_comm = $pdo->prepare("
                INSERT INTO group_comments (post_id, user_id, comment)
                VALUES (?, ?, ?)
            ");
            $stmt_comm->execute([$post_id, $current_user_id, $comment]);
            header("Location: group_details.php?id=" . $group_id . "#post-" . $post_id);
            exit;
        }
    }

    // Action 6: Delete Discussion Post (Post author, Group owner, or Admin)
    elseif ($action === 'delete_post') {
        $post_id = (int)($_POST['post_id'] ?? 0);
        $stmt_chk = $pdo->prepare("SELECT user_id FROM group_posts WHERE id = ? AND group_id = ?");
        $stmt_chk->execute([$post_id, $group_id]);
        $post_author_id = $stmt_chk->fetchColumn();

        if ($post_author_id && ($post_author_id == $current_user_id || $is_owner)) {
            $pdo->prepare("DELETE FROM group_posts WHERE id = ?")->execute([$post_id]);
            $feedback = "Discussion post removed.";
            $feedback_type = "success";
        } else {
            http_response_code(403);
            die('403 Forbidden: Unauthorized to delete this post.');
        }
    }

    // Action 7: Owner Approve/Reject Join Request
    elseif ($action === 'handle_request' && $is_owner) {
        $target_user_id = (int)($_POST['user_id'] ?? 0);
        $decision       = $_POST['decision'] ?? '';

        if ($decision === 'approve') {
            $pdo->prepare("UPDATE group_members SET status = 'active' WHERE group_id = ? AND user_id = ?")
                ->execute([$group_id, $target_user_id]);

            $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, 'group_accept', ?)")
                ->execute([$target_user_id, "Your request to join \"{$group['name']}\" was approved!"]);

            $feedback = "Member approved!";
            $feedback_type = "success";
        } elseif ($decision === 'reject') {
            $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?")
                ->execute([$group_id, $target_user_id]);
            $feedback = "Request rejected.";
            $feedback_type = "success";
        }
    }

    // Action 8: Owner Remove Member
    elseif ($action === 'remove_member' && $is_owner) {
        $target_user_id = (int)($_POST['user_id'] ?? 0);
        if ($target_user_id != $group['creator_id']) {
            $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?")
                ->execute([$group_id, $target_user_id]);
            $feedback = "Member removed from group.";
            $feedback_type = "success";
        }
    }

    // Action 9: Owner Edit Group Information
    elseif ($action === 'edit_group' && $is_owner) {
        $new_name = trim($_POST['name'] ?? '');
        $new_desc = trim($_POST['description'] ?? '');
        $new_vis  = trim($_POST['visibility'] ?? 'public');

        if (empty($new_name) || empty($new_desc)) {
            $feedback = "Group name and description are required.";
            $feedback_type = "error";
        } else {
            $pdo->prepare("UPDATE study_groups SET name = ?, description = ?, visibility = ? WHERE id = ?")
                ->execute([$new_name, $new_desc, in_array($new_vis, ['public', 'private']) ? $new_vis : 'public', $group_id]);

            $group['name'] = $new_name;
            $group['description'] = $new_desc;
            $group['visibility'] = $new_vis;
            $feedback = "Group details updated successfully.";
            $feedback_type = "success";
        }
    }

    // Action 10: Owner Delete Group
    elseif ($action === 'delete_group' && $is_owner) {
        $pdo->prepare("DELETE FROM study_groups WHERE id = ?")->execute([$group_id]);
        header("Location: groups.php?deleted=1");
        exit;
    }
}

// Fetch active group members
$stmt_members = $pdo->prepare("
    SELECT gm.*, u.name, u.profile_image
    FROM group_members gm
    JOIN users u ON gm.user_id = u.id
    WHERE gm.group_id = ? AND gm.status = 'active'
    ORDER BY (gm.role = 'owner') DESC, gm.joined_at ASC
");
$stmt_members->execute([$group_id]);
$members = $stmt_members->fetchAll();

// Fetch pending requests (for owner view)
$pending_requests = [];
if ($is_owner) {
    $stmt_pending = $pdo->prepare("
        SELECT gm.*, u.name, u.profile_image
        FROM group_members gm
        JOIN users u ON gm.user_id = u.id
        WHERE gm.group_id = ? AND gm.status = 'pending'
        ORDER BY gm.joined_at ASC
    ");
    $stmt_pending->execute([$group_id]);
    $pending_requests = $stmt_pending->fetchAll();
}

// Fetch discussion posts with comment counts
$posts = [];
$can_view_posts = ($group['visibility'] === 'public') || $can_participate;

if ($can_view_posts) {
    $stmt_posts = $pdo->prepare("
        SELECT gp.*, u.name AS author_name, u.profile_image
        FROM group_posts gp
        JOIN users u ON gp.user_id = u.id
        WHERE gp.group_id = ?
        ORDER BY gp.created_at DESC
    ");
    $stmt_posts->execute([$group_id]);
    $posts = $stmt_posts->fetchAll();

    // Fetch comments for these posts
    $post_comments = [];
    if (!empty($posts)) {
        $post_ids = array_column($posts, 'id');
        $in_clause = implode(',', array_fill(0, count($post_ids), '?'));
        $stmt_comm = $pdo->prepare("
            SELECT gc.*, u.name AS author_name, u.profile_image
            FROM group_comments gc
            JOIN users u ON gc.user_id = u.id
            WHERE gc.post_id IN ($in_clause)
            ORDER BY gc.created_at ASC
        ");
        $stmt_comm->execute($post_ids);
        $all_comments = $stmt_comm->fetchAll();
        foreach ($all_comments as $c) {
            $post_comments[$c['post_id']][] = $c;
        }
    }
}

include 'includes/header.php';
?>

<div class="mb-4">
    <a href="groups.php" class="text-sm" style="display: inline-flex; align-items: center; gap: 4px;">
        ← Back to Study Groups
    </a>
</div>

<?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success mb-6">
        🎉 Study group created! You are the group owner. Start the first discussion or invite peers!
    </div>
<?php endif; ?>

<?php if (isset($_GET['joined'])): ?>
    <div class="alert alert-success mb-6">
        👋 Welcome to the group! You are now an active member and can participate in discussions.
    </div>
<?php endif; ?>

<?php if (isset($_GET['requested'])): ?>
    <div class="alert alert-success mb-6">
        ⏳ Your request to join has been sent to the group owner for approval.
    </div>
<?php endif; ?>

<?php if (!empty($feedback)): ?>
    <div class="alert alert-<?= $feedback_type === 'success' ? 'success' : 'error' ?> mb-6">
        <?= htmlspecialchars($feedback) ?>
    </div>
<?php endif; ?>

<!-- Group Banner & Workspace Header -->
<div class="card mb-6">
    <div class="space-between flex-wrap gap-4 align-center mb-3">
        <div class="flex align-center gap-2 flex-wrap">
            <span class="badge badge-primary"><?= htmlspecialchars($group['subject_name']) ?></span>
            <span class="badge <?= $group['visibility'] === 'public' ? 'badge-success' : 'badge-warning' ?>">
                <?= $group['visibility'] === 'public' ? '🌐 Public Group' : '🔒 Private Group' ?>
            </span>
            <span class="badge" style="font-size: 0.75rem;">
                👥 <?= count($members) ?> <?= count($members) == 1 ? 'member' : 'members' ?>
            </span>
            <?php if ($can_participate): ?>
                <span class="badge badge-success" style="font-size: 0.75rem;">✓ You are a member</span>
            <?php endif; ?>
        </div>

        <div class="flex align-center gap-2">
            <?php if (!isLoggedIn()): ?>
                <a href="login.php" class="btn">Login to Join</a>
            <?php elseif ($is_member && !$is_owner): ?>
                <form method="POST" onsubmit="return confirm('Leave this study group?');" style="margin: 0;">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="leave_group">
                    <button type="submit" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.85rem;">Leave Group</button>
                </form>
            <?php elseif ($is_pending): ?>
                <button type="button" class="btn btn-outline" style="padding: 6px 14px; font-size: 0.85rem;" disabled>
                    ⏳ Approval Pending
                </button>
            <?php elseif (!$can_participate): ?>
                <?php if ($group['visibility'] === 'public'): ?>
                    <form method="POST" style="margin: 0;">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="action" value="join_public">
                        <button type="submit" class="btn btn-success">+ Join Group</button>
                    </form>
                <?php else: ?>
                    <form method="POST" style="margin: 0;">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="action" value="request_private">
                        <button type="submit" class="btn">Request to Join</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <h1 style="font-size: 1.85rem; margin-bottom: var(--space-2);">
        <?= htmlspecialchars($group['name']) ?>
    </h1>

    <p style="color: var(--text-secondary); line-height: 1.6; margin-bottom: var(--space-4);">
        <?= htmlspecialchars($group['description']) ?>
    </p>

    <div class="space-between flex-wrap gap-2 pt-3" style="border-top: 1px solid var(--border); font-size: 0.85rem; color: var(--text-muted);">
        <div class="flex align-center gap-2">
            <?= renderUserAvatar($group['creator_avatar'] ?? null, $group['creator_name'], 24) ?>
            <span>Group Owner: <strong><?= htmlspecialchars($group['creator_name']) ?></strong></span>
        </div>
        <span>Created <?= htmlspecialchars(formatUserDate($group['created_at'])) ?></span>
    </div>
</div>

<!-- Two-Column Workspace Layout -->
<div class="flex gap-6 stack-mobile" style="align-items: flex-start;">

    <!-- Left Column: Discussions & Resource Feed (Flex 2) -->
    <div style="flex: 2; width: 100%;">

        <?php if (!$can_view_posts): ?>
            <!-- Private Group Restricted Message -->
            <div class="card text-center" style="padding: var(--space-8);">
                <div style="font-size: 2.5rem; margin-bottom: var(--space-3);">🔒</div>
                <h3>Private Study Group</h3>
                <p class="text-muted" style="max-width: 450px; margin: 0 auto var(--space-4);">
                    Discussions, study notes, and shared projects in this group are private to approved members.
                </p>
                <?php if (isLoggedIn()): ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="action" value="request_private">
                        <button type="submit" class="btn">Request Access to Join</button>
                    </form>
                <?php else: ?>
                    <a href="login.php" class="btn">Login to Request Access</a>
                <?php endif; ?>
            </div>
        <?php else: ?>

            <!-- Post Creation Card for Active Members -->
            <?php if ($can_participate): ?>
                <div class="card mb-6" style="border-top: 3px solid var(--primary);">
                    <h3 class="mb-3" style="font-size: 1.15rem;">Start a Discussion or Share Notes</h3>
                    <form method="POST" action="group_details.php?id=<?= $group['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="action" value="create_post">

                        <div class="form-group mb-3">
                            <textarea name="content" class="form-control" rows="3" placeholder="Share study notes, ask a group question, or propose a project topic..." required></textarea>
                        </div>

                        <div class="form-group mb-3">
                            <input type="url" name="resource_url" class="form-control" placeholder="Helpful link or resource URL (Optional)">
                        </div>

                        <div class="flex space-between align-center">
                            <span class="text-sm text-muted">Posting as <strong><?= htmlspecialchars(getCurrentUserName()) ?></strong></span>
                            <button type="submit" class="btn">Post to Group</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Discussion Feed -->
            <div id="posts" class="flex-col gap-4">
                <div class="space-between align-center mb-2">
                    <h2>Group Discussions (<?= count($posts) ?>)</h2>
                </div>

                <?php if (empty($posts)): ?>
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                        <h3>No posts yet</h3>
                        <p>Be the first member to share study notes or start a discussion topic!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($posts as $p): ?>
                        <div id="post-<?= $p['id'] ?>" class="card" style="margin-bottom: 0;">
                            <div class="space-between align-center mb-3">
                                <div class="flex align-center gap-3">
                                    <?= renderUserAvatar($p['profile_image'] ?? null, $p['author_name'], 36) ?>
                                    <div>
                                        <strong><?= htmlspecialchars($p['author_name']) ?></strong>
                                        <?php if ($p['user_id'] == $group['creator_id']): ?>
                                            <span class="badge" style="font-size: 0.7rem; margin-left: 4px; background: var(--primary-light); color: var(--primary);">Owner</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="flex align-center gap-2">
                                    <span class="text-sm text-muted"><?= htmlspecialchars(formatUserDate($p['created_at'])) ?></span>
                                    <?php if ($p['user_id'] == $current_user_id || $is_owner): ?>
                                        <form method="POST" onsubmit="return confirm('Delete this post?');" style="margin: 0;">
                                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                            <input type="hidden" name="action" value="delete_post">
                                            <input type="hidden" name="post_id" value="<?= $p['id'] ?>">
                                            <button type="submit" class="btn" style="background: transparent; color: var(--error); border: none; padding: 2px 6px; font-size: 0.75rem; cursor: pointer;">✕ Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="mb-3" style="line-height: 1.6; white-space: pre-wrap;"><?= htmlspecialchars($p['content']) ?></div>

                            <?php if (!empty($p['resource_url'])): ?>
                                <div class="mb-3">
                                    <a href="<?= htmlspecialchars($p['resource_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-sm" style="display: inline-flex; align-items: center; gap: 4px; word-break: break-all;">
                                        🔗 <?= htmlspecialchars($p['resource_url']) ?>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <!-- Comments Section -->
                            <div style="background: var(--bg); padding: var(--space-4); border-radius: var(--radius-sm); border-top: 1px solid var(--border); margin-top: var(--space-3);">
                                <h4 style="font-size: 0.9rem; margin-bottom: var(--space-3); color: var(--text-secondary);">
                                    Comments (<?= isset($post_comments[$p['id']]) ? count($post_comments[$p['id']]) : 0 ?>)
                                </h4>

                                <?php if (!empty($post_comments[$p['id']])): ?>
                                    <div class="flex-col gap-2 mb-3">
                                        <?php foreach ($post_comments[$p['id']] as $comm): ?>
                                            <div style="background: var(--surface); padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border); font-size: 0.875rem;">
                                                <div class="space-between align-center mb-1">
                                                    <span style="font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($comm['author_name']) ?></span>
                                                    <span class="text-muted text-sm" style="font-size: 0.75rem;"><?= htmlspecialchars(formatUserDate($comm['created_at'])) ?></span>
                                                </div>
                                                <div style="white-space: pre-wrap;"><?= htmlspecialchars($comm['comment']) ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Add Comment Form -->
                                <?php if ($can_participate): ?>
                                    <form method="POST" action="group_details.php?id=<?= $group['id'] ?>#post-<?= $p['id'] ?>" class="flex gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                        <input type="hidden" name="action" value="add_comment">
                                        <input type="hidden" name="post_id" value="<?= $p['id'] ?>">
                                        <input type="text" name="comment" class="form-control" placeholder="Write a comment..." style="font-size: 0.85rem; padding: 6px 10px;" required>
                                        <button type="submit" class="btn" style="padding: 6px 12px; font-size: 0.85rem;">Reply</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- Right Column: Members & Management (Flex 1) -->
    <div style="flex: 1; width: 100%;">

        <!-- Pending Approval Requests (Owner only) -->
        <?php if ($is_owner && !empty($pending_requests)): ?>
            <div class="card mb-6" style="border-left: 4px solid var(--warning); background: #FFFBEB;">
                <h3 class="mb-3" style="font-size: 1.05rem; color: #92400E;">
                    ⏳ Pending Join Requests (<?= count($pending_requests) ?>)
                </h3>
                <div class="flex-col gap-2">
                    <?php foreach ($pending_requests as $req): ?>
                        <div class="card" style="padding: var(--space-3); margin-bottom: 0; background: var(--surface);">
                            <div class="space-between align-center flex-wrap gap-2">
                                <div class="flex align-center gap-2">
                                    <?= renderUserAvatar($req['profile_image'] ?? null, $req['name'], 28) ?>
                                    <span style="font-weight: 500; font-size: 0.9rem;"><?= htmlspecialchars($req['name']) ?></span>
                                </div>
                                <form method="POST" style="margin: 0; display: inline-flex; gap: 4px;">
                                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                    <input type="hidden" name="action" value="handle_request">
                                    <input type="hidden" name="user_id" value="<?= $req['user_id'] ?>">
                                    <button type="submit" name="decision" value="approve" class="btn btn-success" style="padding: 3px 8px; font-size: 0.75rem;">Approve</button>
                                    <button type="submit" name="decision" value="reject" class="btn btn-outline" style="padding: 3px 8px; font-size: 0.75rem;">Reject</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Active Members List -->
        <div class="card mb-6">
            <h3 class="mb-3" style="font-size: 1.1rem;">Group Members (<?= count($members) ?>)</h3>
            <div class="flex-col gap-2">
                <?php foreach ($members as $m): ?>
                    <div class="space-between align-center py-2" style="border-bottom: 1px solid var(--border); padding-bottom: 6px;">
                        <div class="flex align-center gap-2">
                            <?= renderUserAvatar($m['profile_image'] ?? null, $m['name'], 28) ?>
                            <span style="font-size: 0.9rem;"><?= htmlspecialchars($m['name']) ?></span>
                            <?php if ($m['role'] === 'owner'): ?>
                                <span class="badge" style="font-size: 0.65rem; background: var(--primary-light); color: var(--primary);">Owner</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($is_owner && $m['user_id'] != $group['creator_id']): ?>
                            <form method="POST" onsubmit="return confirm('Remove <?= htmlspecialchars($m['name']) ?> from this group?');" style="margin: 0;">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                <input type="hidden" name="action" value="remove_member">
                                <input type="hidden" name="user_id" value="<?= $m['user_id'] ?>">
                                <button type="submit" class="btn" style="background: transparent; color: var(--error); border: none; padding: 2px 4px; font-size: 0.75rem; cursor: pointer;">Remove</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Owner Management Tools -->
        <?php if ($is_owner): ?>
            <div class="card mb-6" style="background: var(--bg); border: 1px dashed var(--border-hover);">
                <h3 class="mb-3" style="font-size: 1.05rem;">⚙️ Group Settings</h3>

                <form method="POST" action="group_details.php?id=<?= $group['id'] ?>" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="edit_group">

                    <div class="form-group mb-3">
                        <label style="font-size: 0.85rem;">Group Name</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($group['name']) ?>" required style="font-size: 0.9rem;">
                    </div>

                    <div class="form-group mb-3">
                        <label style="font-size: 0.85rem;">Visibility</label>
                        <select name="visibility" class="form-control" style="font-size: 0.9rem;">
                            <option value="public" <?= $group['visibility'] === 'public' ? 'selected' : '' ?>>Public</option>
                            <option value="private" <?= $group['visibility'] === 'private' ? 'selected' : '' ?>>Private</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label style="font-size: 0.85rem;">Description</label>
                        <textarea name="description" class="form-control" rows="3" style="font-size: 0.9rem;" required><?= htmlspecialchars($group['description']) ?></textarea>
                    </div>

                    <button type="submit" class="btn w-full" style="padding: 6px; font-size: 0.85rem;">Update Settings</button>
                </form>

                <div class="pt-3" style="border-top: 1px solid var(--border);">
                    <form method="POST" onsubmit="return confirm('WARNING: Are you sure you want to permanently delete this study group? All discussions and comments will be erased.');">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="action" value="delete_group">
                        <button type="submit" class="btn btn-danger w-full" style="padding: 6px; font-size: 0.85rem;">
                            Delete Study Group
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
