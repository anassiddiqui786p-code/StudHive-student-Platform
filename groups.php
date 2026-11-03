<?php
/**
 * StudHive — Feature C: Study Together (Group Directory)
 * Allows students to browse, search, filter, and join collaborative study groups.
 */
require_once 'config.php';

$current_user_id = getCurrentUserId();
$search     = isset($_GET['search']) ? trim($_GET['search']) : '';
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$visibility = isset($_GET['visibility']) ? trim($_GET['visibility']) : '';

// Handle quick join / request actions directly from directory
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrfToken(); // Enforce CSRF protection
    requireLogin();

    $group_id = (int)($_POST['group_id'] ?? 0);
    $action   = $_POST['action'] ?? '';

    // Fetch target group
    $stmt_g = $pdo->prepare("SELECT * FROM study_groups WHERE id = ?");
    $stmt_g->execute([$group_id]);
    $target_group = $stmt_g->fetch();

    if ($target_group) {
        // Check existing membership
        $stmt_mem = $pdo->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt_mem->execute([$group_id, $current_user_id]);
        $existing = $stmt_mem->fetch();

        if ($existing) {
            $msg = ($existing['status'] === 'pending') 
                ? "Your join request is already pending owner approval." 
                : "You are already a member of this study group.";
            $msg_type = "warning";
        } elseif ($action === 'join_public' && $target_group['visibility'] === 'public') {
            $pdo->prepare("
                INSERT INTO group_members (group_id, user_id, role, status)
                VALUES (?, ?, 'member', 'active')
            ")->execute([$group_id, $current_user_id]);

            header("Location: group_details.php?id=" . $group_id . "&joined=1");
            exit;
        } elseif ($action === 'request_private' && $target_group['visibility'] === 'private') {
            $pdo->prepare("
                INSERT INTO group_members (group_id, user_id, role, status)
                VALUES (?, ?, 'member', 'pending')
            ")->execute([$group_id, $current_user_id]);

            // Notify group owner
            $sender_name = getCurrentUserName();
            $notif_text = "{$sender_name} requested to join your private study group \"{$target_group['name']}\".";
            $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, 'group_request', ?)")
                ->execute([$target_group['creator_id'], $notif_text]);

            $msg = "Join request submitted! The group owner will review your request.";
            $msg_type = "success";
        }
    }
}

// Build query safely with prepared statements
$sql = "
    SELECT sg.*, s.name AS subject_name, u.name AS creator_name, u.profile_image,
           (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = sg.id AND gm.status = 'active') AS member_count,
           (SELECT gm2.status FROM group_members gm2 WHERE gm2.group_id = sg.id AND gm2.user_id = ?) AS user_membership_status
    FROM study_groups sg
    JOIN subjects s ON sg.subject_id = s.id
    JOIN users u ON sg.creator_id = u.id
    WHERE 1=1
";
$params = [$current_user_id];

if ($subject_id > 0) {
    $sql .= " AND sg.subject_id = ?";
    $params[] = $subject_id;
}
if (!empty($visibility) && in_array($visibility, ['public', 'private'])) {
    $sql .= " AND sg.visibility = ?";
    $params[] = $visibility;
}
if (!empty($search)) {
    $sql .= " AND (sg.name LIKE ? OR sg.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY sg.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$groups = $stmt->fetchAll();

// Fetch subjects for filter dropdown
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header space-between align-center mb-8 flex-wrap">
    <div>
        <h1>Study Together</h1>
        <p>Join collaborative peer study groups, discuss coursework, and share project resources.</p>
    </div>
    <div>
        <?php if (isLoggedIn()): ?>
            <a href="create_group.php" class="btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Create Study Group
            </a>
        <?php else: ?>
            <a href="login.php" class="btn">Login to Create Group</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($msg)): ?>
    <div class="alert alert-<?= $msg_type === 'success' ? 'success' : 'error' ?> mb-6">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<!-- Search & Filter Card -->
<div class="card mb-6" style="padding: var(--space-4);">
    <form method="GET" action="groups.php" class="flex flex-wrap gap-4 align-center">
        <div style="flex: 2; min-width: 200px;">
            <input type="text" name="search" class="form-control" placeholder="Search study groups..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div style="flex: 1; min-width: 160px;">
            <select name="subject_id" class="form-control">
                <option value="0">All Subjects</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $subject_id == $s['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="flex: 1; min-width: 140px;">
            <select name="visibility" class="form-control">
                <option value="">All Visibility</option>
                <option value="public" <?= $visibility === 'public' ? 'selected' : '' ?>>Public</option>
                <option value="private" <?= $visibility === 'private' ? 'selected' : '' ?>>Private</option>
            </select>
        </div>
        <div>
            <button type="submit" class="btn">Filter</button>
            <?php if (!empty($search) || $subject_id > 0 || !empty($visibility)): ?>
                <a href="groups.php" class="btn btn-outline" style="margin-left: 4px;">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Study Groups Directory List -->
<?php if (empty($groups)): ?>
    <div class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
        <h3>No study groups found</h3>
        <p>No study groups match your filters. Be the first to start a group for your class or project!</p>
        <?php if (isLoggedIn()): ?>
            <a href="create_group.php" class="btn btn-outline mt-4">Create Study Group</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="flex-col gap-4">
        <?php foreach ($groups as $g): ?>
            <div class="card" style="margin-bottom: 0;">
                <div class="space-between flex-wrap gap-2 mb-2">
                    <div class="flex align-center gap-2 flex-wrap">
                        <span class="badge badge-primary"><?= htmlspecialchars($g['subject_name']) ?></span>
                        <span class="badge <?= $g['visibility'] === 'public' ? 'badge-success' : 'badge-warning' ?>">
                            <?= $g['visibility'] === 'public' ? '🌐 Public Group' : '🔒 Private Group' ?>
                        </span>
                        <span class="badge" style="font-size: 0.75rem;">
                            👥 <?= (int)$g['member_count'] ?> <?= $g['member_count'] == 1 ? 'member' : 'members' ?>
                        </span>
                    </div>
                    <span class="text-sm text-muted">Created <?= htmlspecialchars(formatUserDate($g['created_at'])) ?></span>
                </div>

                <h3 style="font-size: 1.25rem; margin-bottom: var(--space-2);">
                    <a href="group_details.php?id=<?= $g['id'] ?>" style="color: var(--text-main); text-decoration: none;">
                        <?= htmlspecialchars($g['name']) ?>
                    </a>
                </h3>

                <p class="text-muted text-sm mb-4" style="line-height: 1.6;">
                    <?= htmlspecialchars($g['description']) ?>
                </p>

                <div class="space-between align-center flex-wrap gap-2 pt-3" style="border-top: 1px solid var(--border);">
                    <div class="flex align-center gap-2">
                        <?= renderUserAvatar($g['profile_image'] ?? null, $g['creator_name'], 28) ?>
                        <span class="text-sm text-muted">Organized by <strong><?= htmlspecialchars($g['creator_name']) ?></strong></span>
                    </div>

                    <div class="flex align-center gap-2">
                        <?php if (!isLoggedIn()): ?>
                            <a href="group_details.php?id=<?= $g['id'] ?>" class="btn btn-outline" style="padding: 6px 14px; font-size: 0.85rem;">View Group</a>
                        <?php elseif ($g['user_membership_status'] === 'active'): ?>
                            <a href="group_details.php?id=<?= $g['id'] ?>" class="btn" style="padding: 6px 14px; font-size: 0.85rem;">
                                Enter Workspace →
                            </a>
                        <?php elseif ($g['user_membership_status'] === 'pending'): ?>
                            <button type="button" class="btn btn-outline" style="padding: 6px 14px; font-size: 0.85rem;" disabled>
                                ⏳ Request Pending
                            </button>
                            <a href="group_details.php?id=<?= $g['id'] ?>" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.85rem;">Details</a>
                        <?php else: ?>
                            <!-- Non-member join actions -->
                            <?php if ($g['visibility'] === 'public'): ?>
                                <form method="POST" action="groups.php" style="margin: 0; display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                    <input type="hidden" name="group_id" value="<?= $g['id'] ?>">
                                    <input type="hidden" name="action" value="join_public">
                                    <button type="submit" class="btn btn-success" style="padding: 6px 14px; font-size: 0.85rem;">
                                        + Join Group
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" action="groups.php" style="margin: 0; display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                    <input type="hidden" name="group_id" value="<?= $g['id'] ?>">
                                    <input type="hidden" name="action" value="request_private">
                                    <button type="submit" class="btn btn-outline" style="padding: 6px 14px; font-size: 0.85rem;">
                                        Request Access
                                    </button>
                                </form>
                            <?php endif; ?>
                            <a href="group_details.php?id=<?= $g['id'] ?>" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.85rem;">Details</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
