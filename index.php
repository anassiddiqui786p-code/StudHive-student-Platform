<?php
/**
 * StudHive — Welcome & Overview
 * Student peer-learning, knowledge sharing, and collaborative study groups.
 */
require_once 'config.php';
include 'includes/header.php';
?>

<div style="text-align: center; padding: var(--space-12) 0; margin-bottom: var(--space-8);">
    <h1 style="font-size: 3.25rem; margin-bottom: var(--space-4); letter-spacing: -1px;">
        Learn, share, and study.<br><span style="color: var(--primary);">All in one student hive.</span>
    </h1>
    <p style="font-size: 1.25rem; color: var(--text-muted); max-width: 680px; margin: 0 auto var(--space-8);">
        StudHive connects students to solve specific learning problems, freely share study notes, and collaborate in peer study groups.
    </p>
    <div class="flex gap-4" style="justify-content: center; flex-wrap: wrap;">
        <?php if (isLoggedIn()): ?>
            <a href="learn.php" class="btn" style="font-size: 1.05rem; padding: var(--space-4) var(--space-6);">
                Learn Something
            </a>
            <a href="contributions.php" class="btn btn-outline" style="font-size: 1.05rem; padding: var(--space-4) var(--space-6);">
                Help Someone
            </a>
            <a href="groups.php" class="btn btn-outline" style="font-size: 1.05rem; padding: var(--space-4) var(--space-6);">
                Study Together
            </a>
        <?php else: ?>
            <a href="register.php" class="btn" style="font-size: 1.05rem; padding: var(--space-4) var(--space-6);">
                Join StudHive
            </a>
            <a href="learn.php" class="btn btn-outline" style="font-size: 1.05rem; padding: var(--space-4) var(--space-6);">
                Browse Questions
            </a>
            <a href="groups.php" class="btn btn-outline" style="font-size: 1.05rem; padding: var(--space-4) var(--space-6);">
                Explore Groups
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Three Core Pillars Grid -->
<div class="profile-grid" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: var(--space-6); margin-bottom: var(--space-12);">
    <!-- Feature A Card -->
    <div class="card" style="padding: var(--space-6); border-top: 4px solid var(--primary); display: flex; flex-direction: column;">
        <div style="font-size: 2.25rem; margin-bottom: var(--space-3);">🎯</div>
        <h2 style="font-size: 1.35rem; margin-bottom: var(--space-2);">Learn Something</h2>
        <p class="text-muted mb-4" style="line-height: 1.6; font-size: 0.95rem; flex-grow: 1;">
            Stuck on a tricky concept like nested loops or SQL joins? Post a focused question and receive explanations with code examples from peers.
        </p>
        <a href="learn.php" class="btn btn-outline" style="width: 100%; text-align: center;">Ask & Learn →</a>
    </div>

    <!-- Feature B Card -->
    <div class="card" style="padding: var(--space-6); border-top: 4px solid var(--success); display: flex; flex-direction: column;">
        <div style="font-size: 2.25rem; margin-bottom: var(--space-3);">💡</div>
        <h2 style="font-size: 1.35rem; margin-bottom: var(--space-2);">Help Someone</h2>
        <p class="text-muted mb-4" style="line-height: 1.6; font-size: 0.95rem; flex-grow: 1;">
            Share cheat sheets, notes, code snippets, or useful documentation links. Contribute freely without barter or trade requirements.
        </p>
        <a href="contributions.php" class="btn btn-outline" style="width: 100%; text-align: center;">Share Notes →</a>
    </div>

    <!-- Feature C Card -->
    <div class="card" style="padding: var(--space-6); border-top: 4px solid #8B5CF6; display: flex; flex-direction: column;">
        <div style="font-size: 2.25rem; margin-bottom: var(--space-3);">👥</div>
        <h2 style="font-size: 1.35rem; margin-bottom: var(--space-2);">Study Together</h2>
        <p class="text-muted mb-4" style="line-height: 1.6; font-size: 0.95rem; flex-grow: 1;">
            Form or join collaborative study circles. Discuss coursework, ask questions, share project links, and learn as a team.
        </p>
        <a href="groups.php" class="btn btn-outline" style="width: 100%; text-align: center;">Join Groups →</a>
    </div>
</div>

<div class="card mb-8 text-center" style="padding: var(--space-8); background: var(--surface);">
    <h2 class="mb-4">Why StudHive?</h2>
    <p style="max-width: 750px; margin: 0 auto; font-size: 1.05rem; color: var(--text-main); line-height: 1.7;">
        StudHive is built for student-to-student collaboration. Instead of high-friction skill barter or generic chat rooms, students learn through focused questions, shared study notes, and organized academic study groups.
    </p>
</div>

<?php include 'includes/footer.php'; ?>
