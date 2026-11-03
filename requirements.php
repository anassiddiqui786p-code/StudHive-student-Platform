<?php
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();

// Fetch all active requirements
$query = "
    SELECT r.*, u.name 
    FROM requirements r
    JOIN users u ON r.user_id = u.id
    WHERE r.status = 'Active' AND r.user_id != ?
    ORDER BY r.created_at DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$requirements = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="alert alert-success mb-6" style="background: var(--primary-light); border-color: var(--primary-outline); color: var(--primary);">
    <div class="space-between align-center w-full flex-wrap gap-2">
        <div>
            <strong>🚀 StudHive Peer Learning Board is Live!</strong>
            <span style="display:block; font-size: 0.9rem; color: var(--text-secondary); margin-top: 2px;">
                Ask specific coding and academic questions on the new <strong>Learn Something</strong> board without requiring skill trades.
            </span>
        </div>
        <a href="learn.php" class="btn" style="padding: 6px 14px; font-size: 0.85rem;">Go to Learn Board →</a>
    </div>
</div>

<div class="page-header space-between mb-8">
    <div>
        <h1>Legacy Skill Requirement Board</h1>
        <p>Historical skill barter requirements board.</p>
    </div>
    <a href="create_problem.php" class="btn">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        Ask a Question (New)
    </a>
</div>

<?php if (empty($requirements)): ?>
    <div class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
        <h3>No active requirements</h3>
        <p>Skill requirements have migrated to the StudHive peer learning system.</p>
        <a href="learn.php" class="btn mt-4">Visit Learn Something</a>
    </div>
<?php else: ?>
    <div class="flex-col gap-4">
        <?php foreach ($requirements as $req): ?>
            <?php
                // Fetch offered skills for this requirement
                $stmt_off = $pdo->prepare("SELECT s.skill_name FROM requirement_offers ro JOIN skills s ON ro.skill_id = s.id WHERE ro.requirement_id = ?");
                $stmt_off->execute([$req['id']]);
                $offers = $stmt_off->fetchAll(PDO::FETCH_COLUMN);
            ?>
            <div class="card" style="margin-bottom: 0;">
                <div class="flex gap-4">
                    <div class="profile-avatar" style="width: 48px; height: 48px; font-size: 1.2rem; flex-shrink: 0;">
                        <?= strtoupper(substr(htmlspecialchars($req['name']), 0, 1)) ?>
                    </div>
                    <div style="flex-grow: 1; min-width: 0;">
                        <div class="space-between flex-wrap mb-2">
                            <h4 style="margin:0; font-size: 1.1rem;"><?= htmlspecialchars($req['name']) ?></h4>
                            <span class="text-sm text-muted">Posted <?= date('M j, Y g:i A', strtotime($req['created_at'])) ?></span>
                        </div>
                        
                        <div class="mb-4" style="background: var(--bg); padding: var(--space-4); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                            <div class="mb-3">
                                <span class="text-muted text-sm" style="display:block; margin-bottom:4px; font-weight:500;">WANTS TO LEARN</span>
                                <span class="skill-tag" style="margin:0; background: #FEF2F2; color: #DC2626; border-color: #FCA5A5;">
                                    🎯 <?= htmlspecialchars($req['want_to_learn']) ?>
                                </span>
                            </div>
                            <div>
                                <span class="text-muted text-sm" style="display:block; margin-bottom:4px; font-weight:500;">CAN TEACH</span>
                                <div class="flex-wrap">
                                    <?php foreach($offers as $offer): ?>
                                        <span class="skill-tag" style="margin:0; margin-right:4px; margin-bottom: 4px; background: var(--primary-light); color: var(--primary); border:none;">
                                            <?= htmlspecialchars($offer) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <p class="mb-4 text-main">"<?= htmlspecialchars($req['description']) ?>"</p>
                        
                        <div class="flex stack-mobile">
                            <a href="learn.php" class="btn">Go to Learn Board</a>
                            <a href="profile.php?id=<?= $req['user_id'] ?>" class="btn btn-outline">View Profile</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
