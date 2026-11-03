<?php
require_once 'config.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection
    
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $bio = trim($_POST['bio'] ?? '');

    // Strong password validation
    $uppercase = preg_match('@[A-Z]@', $password);
    $lowercase = preg_match('@[a-z]@', $password);
    $number    = preg_match('@[0-9]@', $password);
    $specialChars = preg_match('@[^\w]@', $password);

    // Profile Image upload handling
    $profile_image = null;
    $avatar_error = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload_res = handleAvatarUpload($_FILES['profile_image'], $avatar_error);
        if ($upload_res === false) {
            $error = $avatar_error;
        } else {
            $profile_image = $upload_res;
        }
    }

    if ($error) {
        // error already set from avatar
    } elseif (empty($name) || empty($email)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please provide a valid email address.";
    } elseif (!$uppercase || !$lowercase || !$number || !$specialChars || strlen($password) < 8) {
        $error = 'Password should be at least 8 characters in length and should include at least one upper case letter, one number, and one special character.';
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $existingUser = $stmt->fetch();
        
        if ($existingUser) {
            $error = "Email already in use!";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, bio, profile_image, is_verified, status) VALUES (?, ?, ?, ?, ?, 1, 'Active')");
            if ($stmt->execute([$name, $email, $hash, $bio, $profile_image])) {
                $new_id = $pdo->lastInsertId();
                
                // Direct authentication without email OTP
                session_regenerate_id(true);
                $_SESSION['user_id'] = $new_id;
                
                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
include 'includes/header.php';
?>

<div class="card" style="max-width: 500px; margin: 40px auto; padding: var(--space-8);">
    <h1 class="mb-2 text-center">Create your account</h1>
    <p class="text-center text-muted mb-6">Join SkillSync and start exchanging skills.</p>
    
    <?php if ($error) echo "<div class='alert alert-error mb-4'>$error</div>"; ?>
    
    <form method="POST" id="registerForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
        <div class="form-group text-center mb-6" style="text-align: center;">
            <label style="display: block; margin-bottom: 8px;">Profile Picture (Optional)</label>
            <div style="display: inline-block; position: relative; margin-bottom: 8px;">
                <div id="avatarPreviewContainer" style="width: 90px; height: 90px; border-radius: 50%; background: var(--bg); border: 2px dashed var(--border-hover); display: flex; align-items: center; justify-content: center; overflow: hidden; margin: 0 auto; cursor: pointer;" onclick="document.getElementById('profileImageInput').click();">
                    <img id="avatarPreviewImg" src="" alt="Preview" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                    <span id="avatarPlaceholder" style="font-size: 2.2rem; color: var(--text-muted);">📷</span>
                </div>
            </div>
            <div>
                <input type="file" name="profile_image" id="profileImageInput" accept="image/jpeg,image/png,image/webp,image/jpg" style="display: none;">
                <button type="button" class="btn btn-outline" style="font-size: 0.85rem; padding: 4px 12px;" onclick="document.getElementById('profileImageInput').click();">Choose Photo</button>
                <button type="button" id="removePhotoBtn" class="btn" style="font-size: 0.85rem; padding: 4px 12px; background: var(--error); border-color: var(--error); display: none;" onclick="clearAvatarPreview();">Remove</button>
            </div>
            <small class="text-muted" style="display: block; margin-top: 4px; font-size: 0.75rem;">JPG, PNG, or WEBP &bull; Max 3MB</small>
        </div>

        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        
        <div class="form-group mb-2">
            <label>Password</label>
            <input type="password" name="password" id="reg-password" class="form-control" required>
        </div>
        
        <div class="mb-4" style="font-size: 0.85rem; color: var(--text-muted); background: var(--bg); padding: var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
            <div style="font-weight: 500; margin-bottom: 4px;">Password requirements:</div>
            <div id="req-length" style="color: var(--error);">✗ Minimum 8 characters</div>
            <div id="req-upper" style="color: var(--error);">✗ One uppercase letter</div>
            <div id="req-lower" style="color: var(--error);">✗ One lowercase letter</div>
            <div id="req-number" style="color: var(--error);">✗ One number</div>
            <div id="req-special" style="color: var(--error);">✗ One special character</div>
        </div>

        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" id="reg-confirm" class="form-control" required>
            <small id="match-text" style="display:none; margin-top: 4px;"></small>
        </div>
        
        <div class="form-group mb-6">
            <label>Basic Profile Information (Bio)</label>
            <textarea name="bio" class="form-control" rows="3" placeholder="I am a computer science student interested in..."><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
        </div>
        
        <button type="submit" id="submitBtn" class="btn w-full" style="padding: var(--space-4); font-size: 1.1rem;">Register</button>
    </form>
    <p class="text-center mt-6 pt-6 border-t" style="border-top: 1px solid var(--border);">
        Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 600;">Log in</a>
    </p>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const pwd = document.getElementById('reg-password');
    const confirm = document.getElementById('reg-confirm');
    const submitBtn = document.getElementById('submitBtn');
    
    function validatePassword() {
        const val = pwd.value;
        const length = val.length >= 8;
        const upper = /[A-Z]/.test(val);
        const lower = /[a-z]/.test(val);
        const number = /[0-9]/.test(val);
        const special = /[^\w]/.test(val);
        
        updateReq('req-length', length, 'Minimum 8 characters');
        updateReq('req-upper', upper, 'One uppercase letter');
        updateReq('req-lower', lower, 'One lowercase letter');
        updateReq('req-number', number, 'One number');
        updateReq('req-special', special, 'One special character');
        
        const match = val !== '' && val === confirm.value;
        const matchText = document.getElementById('match-text');
        if (confirm.value !== '') {
            matchText.style.display = 'block';
            if (match) {
                matchText.style.color = 'var(--success)';
                matchText.textContent = '✓ Passwords match';
            } else {
                matchText.style.color = 'var(--error)';
                matchText.textContent = '✗ Passwords do not match';
            }
        } else {
            matchText.style.display = 'none';
        }
        
        if (length && upper && lower && number && special && match) {
            submitBtn.disabled = false;
        } else {
            submitBtn.disabled = true;
        }
    }
    
    function updateReq(id, isValid, text) {
        const el = document.getElementById(id);
        if (isValid) {
            el.style.color = 'var(--success)';
            el.textContent = '✓ ' + text;
        } else {
            el.style.color = 'var(--error)';
            el.textContent = '✗ ' + text;
        }
    }

    pwd.addEventListener('input', validatePassword);
    confirm.addEventListener('input', validatePassword);
    
    // Initial state
    submitBtn.disabled = true;

    // Avatar Preview Logic
    const avatarInput = document.getElementById('profileImageInput');
    const avatarPreviewImg = document.getElementById('avatarPreviewImg');
    const avatarPlaceholder = document.getElementById('avatarPlaceholder');
    const removePhotoBtn = document.getElementById('removePhotoBtn');

    if (avatarInput) {
        avatarInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                if (file.size > 3 * 1024 * 1024) {
                    alert('Image must be under 3MB in size.');
                    this.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    avatarPreviewImg.src = e.target.result;
                    avatarPreviewImg.style.display = 'block';
                    avatarPlaceholder.style.display = 'none';
                    removePhotoBtn.style.display = 'inline-block';
                };
                reader.readAsDataURL(file);
            }
        });
    }

    window.clearAvatarPreview = function() {
        if (avatarInput) avatarInput.value = '';
        if (avatarPreviewImg) {
            avatarPreviewImg.src = '';
            avatarPreviewImg.style.display = 'none';
        }
        if (avatarPlaceholder) avatarPlaceholder.style.display = 'block';
        if (removePhotoBtn) removePhotoBtn.style.display = 'none';
    };
});
</script>

<?php include 'includes/footer.php'; ?>
