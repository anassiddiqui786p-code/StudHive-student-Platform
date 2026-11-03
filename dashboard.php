<?php
/**
 * StudHive — Simplified Student Dashboard
 * Provides an overview of the three core pillars:
 * 1. Learn Something (Questions, answers received, resolution status)
 * 2. Help Someone (Shared study notes and community guides)
 * 3. Study Together (Joined groups, owned groups, pending requests)
 */
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();
$current_u = getCurrentUser();

// Fetch Active Announcements
$stmt_ann = $pdo->query("SELECT * FROM announcements WHERE is_active = 1 ORDER BY created_at DESC LIMIT 3");
$active_announcements = $stmt_ann->fetchAll();
foreach ($active_announcements as $ann) {
    markAnnouncementSeen($pdo, $user_id, $ann['id']);
}

// -------------------------------------------------------------------
// 1. PILLAR A: LEARN SOMETHING METRICS & RECENT QUESTIONS
// -------------------------------------------------------------------
// Student's questions counts
$stmt_my_q = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_asked,
        SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_count,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count
    FROM learning_problems
    WHERE user_id = ?
");
$stmt_my_q->execute([$user_id]);
$my_q_stats = $stmt_my_q->fetch();
$total_my_questions = (int)($my_q_stats['total_asked'] ?? 0);
$open_my_questions  = (int)($my_q_stats['open_count'] ?? 0);
$resolved_my_questions = (int)($my_q_stats['resolved_count'] ?? 0);

// Total responses received on student's questions
$stmt_resp_recv = $pdo->prepare("
    SELECT COUNT(*) 
    FROM problem_responses pr
    JOIN learning_problems lp ON pr.problem_id = lp.id
    WHERE lp.user_id = ? AND pr.user_id != ?
");
$stmt_resp_recv->execute([$user_id, $user_id]);
$responses_received = (int)$stmt_resp_recv->fetchColumn();

// Recent questions (Student's questions if any, otherwise recent community questions)
$stmt_recent_q = $pdo->prepare("
    SELECT lp.*, s.name AS subject_name,
           (SELECT COUNT(*) FROM problem_responses pr WHERE pr.problem_id = lp.id) AS resp_count
    FROM learning_problems lp
    JOIN subjects s ON lp.subject_id = s.id
    WHERE lp.user_id = ?
    ORDER BY lp.created_at DESC
    LIMIT 3
");
$stmt_recent_q->execute([$user_id]);
$my_recent_questions = $stmt_recent_q->fetchAll();

// If user hasn't posted any questions yet, fetch recent community questions for inspiration
$community_questions = [];
if (empty($my_recent_questions)) {
    $stmt_comm_q = $pdo->query("
        SELECT lp.*, s.name AS subject_name, u.name AS author_name,
               (SELECT COUNT(*) FROM problem_responses pr WHERE pr.problem_id = lp.id) AS resp_count
        FROM learning_problems lp
        JOIN subjects s ON lp.subject_id = s.id
        JOIN users u ON lp.user_id = u.id
        ORDER BY lp.created_at DESC
        LIMIT 3
    ");
    $community_questions = $stmt_comm_q->fetchAll();
}

// -------------------------------------------------------------------
// 2. PILLAR B: HELP SOMEONE METRICS & RECENT CONTRIBUTIONS
// -------------------------------------------------------------------
$stmt_my_contrib = $pdo->prepare("SELECT COUNT(*) FROM contributions WHERE user_id = ?");
$stmt_my_contrib->execute([$user_id]);
$total_my_contributions = (int)$stmt_my_contrib->fetchColumn();

// Recent community contributions
$stmt_recent_contrib = $pdo->query("
    SELECT c.*, s.name AS subject_name, u.name AS author_name
    FROM contributions c
    JOIN subjects s ON c.subject_id = s.id
    JOIN users u ON c.user_id = u.id
    ORDER BY c.created_at DESC
    LIMIT 3
");
$recent_contributions = $stmt_recent_contrib->fetchAll();

// -------------------------------------------------------------------
// 3. PILLAR C: STUDY TOGETHER METRICS & GROUPS
// -------------------------------------------------------------------
// Count groups joined
$stmt_my_groups_count = $pdo->prepare("
    SELECT COUNT(*) FROM group_members 
    WHERE user_id = ? AND status = 'active'
");
$stmt_my_groups_count->execute([$user_id]);
$joined_groups_count = (int)$stmt_my_groups_count->fetchColumn();

// Count groups owned
$stmt_owned_groups = $pdo->prepare("SELECT COUNT(*) FROM study_groups WHERE creator_id = ?");
$stmt_owned_groups->execute([$user_id]);
$owned_groups_count = (int)$stmt_owned_groups->fetchColumn();

// Check for pending requests on groups owned by this student
$stmt_pending_req = $pdo->prepare("
    SELECT COUNT(*) 
    FROM group_members gm
    JOIN study_groups sg ON gm.group_id = sg.id
    WHERE sg.creator_id = ? AND gm.status = 'pending'
");
$stmt_pending_req->execute([$user_id]);
$pending_group_requests = (int)$stmt_pending_req->fetchColumn();

// Student's active groups
$stmt_my_groups = $pdo->prepare("
    SELECT sg.*, s.name AS subject_name, gm.role AS my_role,
           (SELECT COUNT(*) FROM group_members gm2 WHERE gm2.group_id = sg.id AND gm2.status = 'active') AS member_count
    FROM group_members gm
    JOIN study_groups sg ON gm.group_id = sg.id
    JOIN subjects s ON sg.subject_id = s.id
    WHERE gm.user_id = ? AND gm.status = 'active'
    ORDER BY (gm.role = 'owner') DESC, sg.created_at DESC
    LIMIT 3
");
$stmt_my_groups->execute([$user_id]);
$my_groups = $stmt_my_groups->fetchAll();

// Global platform counts for summary
$global_problems = (int)$pdo->query("SELECT COUNT(*) FROM learning_problems")->fetchColumn();
$global_contribs = (int)$pdo->query("SELECT COUNT(*) FROM contributions")->fetchColumn();
$global_groups   = (int)$pdo->query("SELECT COUNT(*) FROM study_groups")->fetchColumn();

include 'includes/header.php';
?>

<!-- Welcome Banner -->
<div class="card mb-6" style="padding: var(--space-6); border-left: 4px solid var(--primary); background: var(--surface);">
    <div class="space-between align-center flex-wrap gap-4">
        <div class="flex align-center gap-4">
            <?= renderUserAvatar($current_u['profile_image'] ?? null, $current_u['name'] ?? 'Student', 56) ?>
            <div>
                <h1 style="font-size: 1.65rem; margin-bottom: var(--space-1);">
                    Welcome back, <?= htmlspecialchars($current_u['name']) ?>!
                </h1>
                <p class="text-muted text-sm" style="margin: 0;">
                    Your student dashboard for peer questions, shared study notes, and study groups.
                </p>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <a href="create_problem.php" class="btn" style="padding: 8px 16px; font-size: 0.9rem;">+ Ask a Question</a>
            <a href="create_contribution.php" class="btn btn-outline" style="padding: 8px 16px; font-size: 0.9rem;">+ Share Notes</a>
            <a href="create_group.php" class="btn btn-outline" style="padding: 8px 16px; font-size: 0.9rem;">+ Start Group</a>
        </div>
    </div>
</div>

<!-- Active Announcements (if any) -->
<?php if (!empty($active_announcements)): ?>
    <div class="mb-6">
        <?php foreach ($active_announcements as $ann): ?>
            <div class="card mb-3" style="border-left: 4px solid #F59E0B; padding: var(--space-4); background: #FFFBEB;">
                <div class="space-between align-center mb-1">
                    <strong style="color: #92400E; font-size: 0.95rem;">📢 <?= htmlspecialchars($ann['title']) ?></strong>
                    <span class="text-muted text-sm" style="font-size: 0.75rem;"><?= htmlspecialchars(formatUserDate($ann['created_at'])) ?></span>
                </div>
                <p style="margin: 0; font-size: 0.9rem; color: #78350F;"><?= htmlspecialchars($ann['description']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Quick Stat Badges Strip -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: var(--space-4); margin-bottom: var(--space-6);">
    <div class="card text-center" style="margin: 0; padding: var(--space-4);">
        <span style="font-size: 1.75rem; font-weight: 700; color: var(--primary);"><?= $total_my_questions ?></span>
        <span class="text-muted text-sm" style="display: block;">My Questions Asked</span>
    </div>
    <div class="card text-center" style="margin: 0; padding: var(--space-4);">
        <span style="font-size: 1.75rem; font-weight: 700; color: var(--success);"><?= $responses_received ?></span>
        <span class="text-muted text-sm" style="display: block;">Explanations Received</span>
    </div>
    <div class="card text-center" style="margin: 0; padding: var(--space-4);">
        <span style="font-size: 1.75rem; font-weight: 700; color: #8B5CF6;"><?= $total_my_contributions ?></span>
        <span class="text-muted text-sm" style="display: block;">Notes Contributed</span>
    </div>
    <div class="card text-center" style="margin: 0; padding: var(--space-4);">
        <span style="font-size: 1.75rem; font-weight: 700; color: #D97706;"><?= $joined_groups_count ?></span>
        <span class="text-muted text-sm" style="display: block;">Study Groups Joined</span>
    </div>
</div>

<!-- Three Core Pillars Grid -->
<div class="profile-grid" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: var(--space-6); margin-bottom: var(--space-8);">

    <!-- Pillar 1: Learn Something -->
    <div class="card" style="margin: 0; display: flex; flex-direction: column; border-top: 4px solid var(--primary);">
        <div class="space-between align-center mb-3">
            <h2 style="font-size: 1.25rem; margin: 0; display: flex; align-items: center; gap: 6px;">
                <span>🎯</span> Learn Something
            </h2>
            <a href="learn.php" class="text-sm" style="font-weight: 500;">View All →</a>
        </div>

        <p class="text-muted text-sm mb-4">
            Stuck on a concept? Post a specific problem and receive working code answers.
        </p>

        <!-- Status counters -->
        <div class="flex gap-2 mb-4" style="font-size: 0.8rem;">
            <span class="badge badge-open">● <?= $open_my_questions ?> Open</span>
            <span class="badge badge-resolved">✓ <?= $resolved_my_questions ?> Resolved</span>
        </div>

        <!-- Recent questions list -->
        <div style="flex-grow: 1;" class="mb-4">
            <label style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 6px;">
                <?= !empty($my_recent_questions) ? 'Your Recent Questions' : 'Community Questions' ?>
            </label>

            <?php $display_q = !empty($my_recent_questions) ? $my_recent_questions : $community_questions; ?>
            <?php if (empty($display_q)): ?>
                <div class="empty-state" style="padding: var(--space-4);">
                    <p class="text-muted text-sm" style="margin: 0;">No questions yet. Be the first to ask!</p>
                </div>
            <?php else: ?>
                <div class="flex-col gap-2">
                    <?php foreach ($display_q as $q): ?>
                        <div style="background: var(--bg); padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                            <a href="problem_details.php?id=<?= $q['id'] ?>" style="font-weight: 500; font-size: 0.875rem; color: var(--text-main); display: block; text-decoration: none; line-height: 1.4;">
                                <?= htmlspecialchars($q['title']) ?>
                            </a>
                            <div class="space-between align-center mt-1 text-sm text-muted" style="font-size: 0.75rem;">
                                <span><?= htmlspecialchars($q['subject_name']) ?></span>
                                <span>💬 <?= (int)$q['resp_count'] ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <a href="create_problem.php" class="btn btn-outline w-full" style="padding: 6px; font-size: 0.85rem; text-align: center;">
            + Ask a Question
        </a>
    </div>

    <!-- Pillar 2: Help Someone -->
    <div class="card" style="margin: 0; display: flex; flex-direction: column; border-top: 4px solid var(--success);">
        <div class="space-between align-center mb-3">
            <h2 style="font-size: 1.25rem; margin: 0; display: flex; align-items: center; gap: 6px;">
                <span>💡</span> Help Someone
            </h2>
            <a href="contributions.php" class="text-sm" style="font-weight: 500;">View All →</a>
        </div>

        <p class="text-muted text-sm mb-4">
            Share cheat sheets, notes, and code snippets freely to help fellow students.
        </p>

        <div class="mb-4" style="font-size: 0.8rem;">
            <span class="badge badge-success">🌟 <?= $total_my_contributions ?> Notes Shared by You</span>
        </div>

        <!-- Recent contributions -->
        <div style="flex-grow: 1;" class="mb-4">
            <label style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 6px;">
                Latest Community Notes
            </label>

            <?php if (empty($recent_contributions)): ?>
                <div class="empty-state" style="padding: var(--space-4);">
                    <p class="text-muted text-sm" style="margin: 0;">No shared notes yet. Share your knowledge!</p>
                </div>
            <?php else: ?>
                <div class="flex-col gap-2">
                    <?php foreach ($recent_contributions as $c): ?>
                        <div style="background: var(--bg); padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                            <a href="contributions.php?subject_id=<?= $c['subject_id'] ?>" style="font-weight: 500; font-size: 0.875rem; color: var(--text-main); display: block; text-decoration: none; line-height: 1.4;">
                                <?= htmlspecialchars($c['title']) ?>
                            </a>
                            <div class="space-between align-center mt-1 text-sm text-muted" style="font-size: 0.75rem;">
                                <span><?= htmlspecialchars($c['subject_name']) ?></span>
                                <span>by <?= htmlspecialchars($c['author_name']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <a href="create_contribution.php" class="btn btn-outline w-full" style="padding: 6px; font-size: 0.85rem; text-align: center;">
            + Share Knowledge
        </a>
    </div>

    <!-- Pillar 3: Study Together -->
    <div class="card" style="margin: 0; display: flex; flex-direction: column; border-top: 4px solid #8B5CF6;">
        <div class="space-between align-center mb-3">
            <h2 style="font-size: 1.25rem; margin: 0; display: flex; align-items: center; gap: 6px;">
                <span>👥</span> Study Together
            </h2>
            <a href="groups.php" class="text-sm" style="font-weight: 500;">View All →</a>
        </div>

        <p class="text-muted text-sm mb-4">
            Collaborate in student study groups, discuss topics, and share project resources.
        </p>

        <div class="flex gap-2 mb-4" style="font-size: 0.8rem;">
            <span class="badge" style="background: #EDE9FE; color: #5B21B6; border-color: #DDD6FE;">
                👥 <?= $joined_groups_count ?> Joined
            </span>
            <?php if ($pending_group_requests > 0): ?>
                <span class="badge badge-warning">⏳ <?= $pending_group_requests ?> Requests</span>
            <?php endif; ?>
        </div>

        <!-- Student's groups -->
        <div style="flex-grow: 1;" class="mb-4">
            <label style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 6px;">
                Your Study Circles
            </label>

            <?php if (empty($my_groups)): ?>
                <div class="empty-state" style="padding: var(--space-4);">
                    <p class="text-muted text-sm" style="margin: 0;">You have not joined any study groups yet.</p>
                </div>
            <?php else: ?>
                <div class="flex-col gap-2">
                    <?php foreach ($my_groups as $g): ?>
                        <div style="background: var(--bg); padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                            <a href="group_details.php?id=<?= $g['id'] ?>" style="font-weight: 500; font-size: 0.875rem; color: var(--text-main); display: block; text-decoration: none; line-height: 1.4;">
                                <?= htmlspecialchars($g['name']) ?>
                            </a>
                            <div class="space-between align-center mt-1 text-sm text-muted" style="font-size: 0.75rem;">
                                <span><?= htmlspecialchars($g['subject_name']) ?></span>
                                <span><?= $g['my_role'] === 'owner' ? '★ Owner' : 'Member' ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <a href="create_group.php" class="btn btn-outline w-full" style="padding: 6px; font-size: 0.85rem; text-align: center;">
            + Start Study Group
        </a>
    </div>

</div>

<!-- Platform Community Stats Bar -->
<div class="card text-center" style="padding: var(--space-4); background: var(--surface);">
    <div class="space-between align-center flex-wrap gap-4" style="justify-content: space-around;">
        <div>
            <span class="text-muted text-sm">Community Questions:</span>
            <strong style="color: var(--primary); margin-left: 4px;"><?= $global_problems ?></strong>
        </div>
        <div>
            <span class="text-muted text-sm">Shared Notes:</span>
            <strong style="color: var(--success); margin-left: 4px;"><?= $global_contribs ?></strong>
        </div>
        <div>
            <span class="text-muted text-sm">Study Circles:</span>
            <strong style="color: #8B5CF6; margin-left: 4px;"><?= $global_groups ?></strong>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
