<?php
/**
 * StudHive — Student Profile Page
 * Displays a student's public profile and activity across the 3 StudHive pillars:
 * 1. Learning Problems Asked
 * 2. Knowledge Notes Contributed
 * 3. Study Circles Joined / Created
 * Removes visible legacy barter workflows while preserving account security.
 */
require_once 'config.php';
requireLogin();

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : getCurrentUserId();
$current_user_id = getCurrentUserId();
$is_own_profile = canEditProfile($user_id, $current_user_id);

$error = '';
$success = '';

if (isset($_GET['warning']) && $_GET['warning'] === 'admin_password_change_required') {
    $error = "Security Policy: You must change your default administrator password before accessing administrative features.";
}

// Handle Profile Updates & Password Changes (Owner only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_own_profile) {
        header("HTTP/1.1 403 Forbidden");
        die("403 Forbidden: You are not authorized to modify another student's profile.");
    }
    validateCsrfToken(); // Enforce CSRF protection

    // 1. Handle Profile Details & Avatar Update
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name'] ?? '');
        $bio  = trim($_POST['bio'] ?? '');
        $remove_avatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] == '1';

        if (empty($name)) {
            $error = "Name cannot be empty.";
        } elseif (strlen($name) < 2 || strlen($name) > 100) {
            $error = "Name must be between 2 and 100 characters.";
        } else {
            // Fetch current user image
            $cur_stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
            $cur_stmt->execute([$user_id]);
            $current_image = $cur_stmt->fetchColumn();
            $final_image = $current_image;

            // Check if user requested to remove picture
            if ($remove_avatar) {
                deleteAvatarFile($current_image);
                $final_image = null;
            }

            // Check if new avatar uploaded
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $avatar_error = null;
                $uploaded = handleAvatarUpload($_FILES['profile_image'], $avatar_error, $final_image);
                if ($uploaded === false) {
                    $error = $avatar_error;
                } else {
                    $final_image = $uploaded;
                }
            }

            $timezone = trim($_POST['timezone'] ?? '');
            if (!isValidTimezone($timezone)) {
                $timezone = null;
            }

            if (!$error) {
                $up_stmt = $pdo->prepare("UPDATE users SET name = ?, bio = ?, profile_image = ?, timezone = ? WHERE id = ?");
                $up_stmt->execute([$name, $bio, $final_image, $timezone, $user_id]);
                $success = "Your profile has been updated successfully!";
            }
        }
    }

    // 2. Handle Password Change
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password     = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $u_stmt = $pdo->prepare("SELECT password, role FROM users WHERE id = ?");
        $u_stmt->execute([$user_id]);
        $u_row = $u_stmt->fetch();

        $predictable = getPredictablePasswords();

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "All password fields are required.";
        } elseif (!$u_row || !password_verify($current_password, $u_row['password'])) {
            $error = "Current password is incorrect.";
        } elseif (strlen($new_password) < 8) {
            $error = "New password must be at least 8 characters long.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New password and confirmation password do not match.";
        } elseif ($new_password === $current_password) {
            $error = "New password must be different from your current password.";
        } elseif (in_array($new_password, $predictable, true)) {
            $error = "Security Policy: You cannot choose a predictable or default initial password. Please choose a strong personal passphrase.";
        } else {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $up_pwd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $up_pwd->execute([$new_hash, $user_id]);
            $success = "Your password has been changed successfully! You may now access administrative features.";
        }
    }
}

// Fetch User Info
$stmt = $pdo->prepare("SELECT id, name, bio, profile_image, timezone, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: dashboard.php");
    exit;
}

// -------------------------------------------------------------------
// 1. FETCH PILLAR A: LEARNING PROBLEMS CREATED BY THIS USER
// -------------------------------------------------------------------
$stmt_lp = $pdo->prepare("
    SELECT lp.*, s.name AS subject_name,
           (SELECT COUNT(*) FROM problem_responses pr WHERE pr.problem_id = lp.id) AS resp_count
    FROM learning_problems lp
    JOIN subjects s ON lp.subject_id = s.id
    WHERE lp.user_id = ?
    ORDER BY lp.created_at DESC
");
$stmt_lp->execute([$user_id]);
$user_problems = $stmt_lp->fetchAll();

// -------------------------------------------------------------------
// 2. FETCH PILLAR B: KNOWLEDGE CONTRIBUTIONS SHARED BY THIS USER
// -------------------------------------------------------------------
$stmt_contrib = $pdo->prepare("
    SELECT c.*, s.name AS subject_name
    FROM contributions c
    JOIN subjects s ON c.subject_id = s.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt_contrib->execute([$user_id]);
$user_contributions = $stmt_contrib->fetchAll();

// -------------------------------------------------------------------
// 3. FETCH PILLAR C: STUDY GROUPS JOINED OR CREATED BY THIS USER
// -------------------------------------------------------------------
$stmt_groups = $pdo->prepare("
    SELECT sg.*, s.name AS subject_name, gm.role AS member_role,
           (SELECT COUNT(*) FROM group_members gm2 WHERE gm2.group_id = sg.id AND gm2.status = 'active') AS member_count
    FROM group_members gm
    JOIN study_groups sg ON gm.group_id = sg.id
    JOIN subjects s ON sg.subject_id = s.id
    WHERE gm.user_id = ? AND gm.status = 'active'
    ORDER BY (gm.role = 'owner') DESC, sg.created_at DESC
");
$stmt_groups->execute([$user_id]);
$user_groups = $stmt_groups->fetchAll();

include 'includes/header.php';
?>

<?php if ($error) echo "<div class='alert alert-error mb-6'>" . htmlspecialchars($error) . "</div>"; ?>
<?php if ($success) echo "<div class='alert alert-success mb-6'>" . htmlspecialchars($success) . "</div>"; ?>

<!-- Profile Header Card -->
<div class="card mb-6" style="padding: var(--space-8);">
    <div class="flex gap-6 stack-mobile align-center mb-6 border-b pb-6" style="border-bottom: 1px solid var(--border); padding-bottom: var(--space-6);">
        <div style="flex-shrink: 0;">
            <?= renderUserAvatar($user['profile_image'] ?? null, $user['name'], 90) ?>
        </div>
        <div style="flex-grow: 1; text-align: left;" class="w-full">
            <div class="space-between stack-mobile align-center mb-2">
                <h1 style="margin: 0; font-size: 1.85rem;"><?= htmlspecialchars($user['name']) ?></h1>
                <div>
                    <?php if ($is_own_profile): ?>
                        <div class="flex gap-2">
                            <button type="button" class="btn btn-outline" id="toggleEditBtn" onclick="toggleEditProfile()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px; vertical-align: text-bottom;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                Edit Profile
                            </button>
                            <button type="button" class="btn btn-outline" id="togglePasswordBtn" onclick="togglePasswordSection()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px; vertical-align: text-bottom;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                Change Password
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <p class="mt-2 text-muted" style="font-size: 1.05rem; line-height: 1.6;">
                <?= htmlspecialchars($user['bio'] ?: 'No bio provided.') ?>
            </p>

            <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 8px; display: flex; gap: 16px; flex-wrap: wrap;">
                <span>📅 Member since <?= htmlspecialchars(formatUserDate($user['created_at'])) ?></span>
                <span>🌐 Timezone: <strong><?= htmlspecialchars(!empty($user['timezone']) ? $user['timezone'] : 'Auto-detected (' . getUserTimezone() . ')') ?></strong></span>
            </div>
        </div>
    </div>

    <!-- Edit Profile Form (Collapsible, Own profile only) -->
    <?php if ($is_own_profile): ?>
        <div id="editProfileSection" style="display: <?= ($error && isset($_POST['update_profile'])) ? 'block' : 'none' ?>; background: var(--bg); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-6); margin-bottom: var(--space-6);">
            <div class="space-between align-center mb-4">
                <h3 style="margin: 0;">Edit Your Profile</h3>
                <button type="button" class="btn btn-outline" style="padding: 2px 8px; font-size: 0.8rem;" onclick="toggleEditProfile()">Cancel</button>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="hidden" name="update_profile" value="1">
                
                <!-- Avatar Editing -->
                <div class="flex align-center gap-6 stack-mobile mb-6" style="background: var(--surface); padding: var(--space-4); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                    <div id="profileAvatarPreviewContainer" style="flex-shrink: 0; text-align: center;">
                        <div id="profileAvatarPreviewWrapper" style="width: 80px; height: 80px; border-radius: 50%; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; border: 2px dashed var(--border-hover);">
                            <?php if ($user['profile_image'] && getUserAvatarUrl($user['profile_image'])): ?>
                                <img id="profileAvatarImg" src="<?= htmlspecialchars(getUserAvatarUrl($user['profile_image'])) ?>" alt="Current Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <div id="profileAvatarPlaceholder" class="avatar-fallback" style="width: 80px; height: 80px; font-size: 2rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: var(--primary); color: white;">
                                    <?= strtoupper(substr(htmlspecialchars($user['name']), 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div style="flex-grow: 1;">
                        <label style="display: block; font-weight: 500; margin-bottom: 6px;">Profile Picture</label>
                        <input type="file" name="profile_image" id="editProfileImageInput" accept="image/jpeg,image/png,image/webp,image/jpg" style="display: none;">
                        <div class="flex gap-2 stack-mobile align-center mb-2">
                            <button type="button" class="btn btn-outline" style="font-size: 0.85rem; padding: 6px 14px;" onclick="document.getElementById('editProfileImageInput').click();">
                                Choose New Picture
                            </button>
                            <?php if ($user['profile_image']): ?>
                                <label style="font-size: 0.85rem; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; color: var(--error);">
                                    <input type="checkbox" name="remove_avatar" value="1" id="removeAvatarCheck" onchange="toggleRemoveAvatar(this)">
                                    Remove current picture
                                </label>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted" style="display: block; font-size: 0.75rem;">Supported: JPG, PNG, WEBP &bull; Max 3MB</small>
                    </div>
                </div>

                <div class="form-group mb-4">
                    <label>Full Name</label>
                    <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($user['name']) ?>">
                </div>

                <div class="form-group mb-4">
                    <label>Bio</label>
                    <textarea name="bio" class="form-control" rows="3" placeholder="Tell other students what you're passionate about..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                </div>

                <div class="form-group mb-6">
                    <label>Timezone Preference</label>
                    <select name="timezone" class="form-control">
                        <option value="">Auto-detect from browser (Current: <?= htmlspecialchars(getUserTimezone()) ?>)</option>
                        <?php foreach (getCommonTimezones() as $region => $tzList): ?>
                            <optgroup label="<?= htmlspecialchars($region) ?>">
                                <?php foreach ($tzList as $tzVal => $tzLabel): ?>
                                    <option value="<?= htmlspecialchars($tzVal) ?>" <?= (!empty($user['timezone']) && $user['timezone'] === $tzVal) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tzLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="btn">Save Changes</button>
                    <button type="button" class="btn btn-outline" onclick="toggleEditProfile()">Cancel</button>
                </div>
            </form>
        </div>

        <!-- Change Password Form (Collapsible, Own profile only) -->
        <div id="changePasswordSection" style="display: <?= ($error && isset($_POST['change_password'])) || (isset($_GET['warning']) && $_GET['warning'] === 'admin_password_change_required') ? 'block' : 'none' ?>; background: var(--bg); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-6); margin-bottom: var(--space-6);">
            <div class="space-between align-center mb-4">
                <div>
                    <h3 style="margin: 0;">Change Account Password</h3>
                    <p class="text-muted text-sm" style="margin: 4px 0 0 0;">Ensure your account uses a strong, non-predictable passphrase.</p>
                </div>
                <button type="button" class="btn btn-outline" style="padding: 2px 8px; font-size: 0.8rem;" onclick="togglePasswordSection()">Cancel</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="hidden" name="change_password" value="1">
                
                <div class="form-group mb-4">
                    <label>Current Password</label>
                    <input type="password" name="current_password" class="form-control" required placeholder="Enter your existing password">
                </div>

                <div class="form-group mb-4">
                    <label>New Password (min. 8 characters)</label>
                    <input type="password" name="new_password" class="form-control" required minlength="8" placeholder="Choose a strong, unpredictable password">
                    <small class="text-muted" style="font-size: 0.75rem;">Cannot be default seed passwords (e.g. Admin@123, admin123).</small>
                </div>

                <div class="form-group mb-6">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="8" placeholder="Re-type new password">
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="btn">Update Password</button>
                    <button type="button" class="btn btn-outline" onclick="togglePasswordSection()">Cancel</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- StudHive Activity Strip -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: var(--space-4); text-align: center;" class="stack-mobile">
        <div style="background: var(--bg); padding: var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
            <strong style="font-size: 1.5rem; color: var(--primary); display: block;"><?= count($user_problems) ?></strong>
            <span class="text-muted text-sm">Questions Asked</span>
        </div>
        <div style="background: var(--bg); padding: var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
            <strong style="font-size: 1.5rem; color: var(--success); display: block;"><?= count($user_contributions) ?></strong>
            <span class="text-muted text-sm">Notes Shared</span>
        </div>
        <div style="background: var(--bg); padding: var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
            <strong style="font-size: 1.5rem; color: #8B5CF6; display: block;"><?= count($user_groups) ?></strong>
            <span class="text-muted text-sm">Study Groups</span>
        </div>
    </div>
</div>

<!-- Three Pillars Activity Tabs / Sections -->
<div class="flex-col gap-6">

    <!-- Section 1: Learning Problems -->
    <div class="card mb-6">
        <div class="space-between align-center mb-4">
            <h2 style="font-size: 1.25rem; margin: 0; display: flex; align-items: center; gap: 6px;">
                <span>🎯</span> Questions Asked (<?= count($user_problems) ?>)
            </h2>
            <?php if ($is_own_profile): ?>
                <a href="create_problem.php" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem;">+ Ask Question</a>
            <?php endif; ?>
        </div>

        <?php if (empty($user_problems)): ?>
            <p class="text-muted text-sm" style="margin: 0;">No learning questions posted yet.</p>
        <?php else: ?>
            <div class="flex-col gap-3">
                <?php foreach ($user_problems as $prob): ?>
                    <div style="background: var(--bg); padding: var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                        <div class="space-between align-center flex-wrap gap-2 mb-1">
                            <div class="flex align-center gap-2">
                                <span class="badge badge-primary"><?= htmlspecialchars($prob['subject_name']) ?></span>
                                <span class="badge <?= $prob['status'] === 'resolved' ? 'badge-resolved' : 'badge-open' ?>">
                                    <?= $prob['status'] === 'resolved' ? '✓ Resolved' : '● Open' ?>
                                </span>
                            </div>
                            <span class="text-muted text-sm" style="font-size: 0.75rem;">
                                <?= htmlspecialchars(formatUserDate($prob['created_at'])) ?>
                            </span>
                        </div>
                        <h3 style="font-size: 1rem; margin: 0 0 4px 0;">
                            <a href="problem_details.php?id=<?= $prob['id'] ?>" style="color: var(--text-main); text-decoration: none;">
                                <?= htmlspecialchars($prob['title']) ?>
                            </a>
                        </h3>
                        <div class="text-sm text-muted">
                            <span>💬 <?= (int)$prob['resp_count'] ?> <?= $prob['resp_count'] == 1 ? 'answer' : 'answers' ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Section 2: Shared Knowledge & Contributions -->
    <div class="card mb-6">
        <div class="space-between align-center mb-4">
            <h2 style="font-size: 1.25rem; margin: 0; display: flex; align-items: center; gap: 6px;">
                <span>💡</span> Shared Notes & Guides (<?= count($user_contributions) ?>)
            </h2>
            <?php if ($is_own_profile): ?>
                <a href="create_contribution.php" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem;">+ Share Notes</a>
            <?php endif; ?>
        </div>

        <?php if (empty($user_contributions)): ?>
            <p class="text-muted text-sm" style="margin: 0;">No study notes shared yet.</p>
        <?php else: ?>
            <div class="flex-col gap-3">
                <?php foreach ($user_contributions as $cntr): ?>
                    <div style="background: var(--bg); padding: var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                        <div class="space-between align-center flex-wrap gap-2 mb-1">
                            <span class="badge badge-primary"><?= htmlspecialchars($cntr['subject_name']) ?></span>
                            <span class="text-muted text-sm" style="font-size: 0.75rem;">
                                <?= htmlspecialchars(formatUserDate($cntr['created_at'])) ?>
                            </span>
                        </div>
                        <h3 style="font-size: 1rem; margin: 0 0 4px 0;">
                            <?= htmlspecialchars($cntr['title']) ?>
                        </h3>
                        <p class="text-muted text-sm" style="margin: 0; line-height: 1.5;">
                            <?php
                            $preview = htmlspecialchars($cntr['content']);
                            echo strlen($preview) > 140 ? substr($preview, 0, 140) . '...' : $preview;
                            ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Section 3: Study Groups -->
    <div class="card mb-6">
        <div class="space-between align-center mb-4">
            <h2 style="font-size: 1.25rem; margin: 0; display: flex; align-items: center; gap: 6px;">
                <span>👥</span> Study Groups (<?= count($user_groups) ?>)
            </h2>
            <?php if ($is_own_profile): ?>
                <a href="create_group.php" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem;">+ Start Group</a>
            <?php endif; ?>
        </div>

        <?php if (empty($user_groups)): ?>
            <p class="text-muted text-sm" style="margin: 0;">Not part of any study groups yet.</p>
        <?php else: ?>
            <div class="flex-col gap-3">
                <?php foreach ($user_groups as $grp): ?>
                    <div style="background: var(--bg); padding: var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                        <div class="space-between align-center flex-wrap gap-2 mb-1">
                            <div class="flex align-center gap-2">
                                <span class="badge badge-primary"><?= htmlspecialchars($grp['subject_name']) ?></span>
                                <span class="badge <?= $grp['visibility'] === 'public' ? 'badge-success' : 'badge-warning' ?>">
                                    <?= $grp['visibility'] === 'public' ? 'Public' : 'Private' ?>
                                </span>
                                <?php if ($grp['member_role'] === 'owner'): ?>
                                    <span class="badge" style="background: var(--primary-light); color: var(--primary);">★ Owner</span>
                                <?php endif; ?>
                            </div>
                            <span class="text-muted text-sm" style="font-size: 0.75rem;">
                                👥 <?= (int)$grp['member_count'] ?> members
                            </span>
                        </div>
                        <h3 style="font-size: 1rem; margin: 0 0 4px 0;">
                            <a href="group_details.php?id=<?= $grp['id'] ?>" style="color: var(--text-main); text-decoration: none;">
                                <?= htmlspecialchars($grp['name']) ?>
                            </a>
                        </h3>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
function toggleEditProfile() {
    var section = document.getElementById('editProfileSection');
    var pwdSection = document.getElementById('changePasswordSection');
    if (pwdSection) pwdSection.style.display = 'none';
    if (section.style.display === 'none' || section.style.display === '') {
        section.style.display = 'block';
    } else {
        section.style.display = 'none';
    }
}

function togglePasswordSection() {
    var section = document.getElementById('changePasswordSection');
    var editSection = document.getElementById('editProfileSection');
    if (editSection) editSection.style.display = 'none';
    if (section.style.display === 'none' || section.style.display === '') {
        section.style.display = 'block';
    } else {
        section.style.display = 'none';
    }
}

function toggleRemoveAvatar(checkbox) {
    var preview = document.getElementById('profileAvatarImg');
    var placeholder = document.getElementById('profileAvatarPlaceholder');
    if (checkbox.checked) {
        if (preview) preview.style.opacity = '0.3';
    } else {
        if (preview) preview.style.opacity = '1';
    }
}
</script>

<?php include 'includes/footer.php'; ?>
