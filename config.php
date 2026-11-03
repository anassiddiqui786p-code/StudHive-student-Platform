<?php
/**
 * StudHive — Central Configuration & Bootstrapper
 * Handles environment loading, secure sessions, database connectivity,
 * authentication helpers, and global security utilities (CSRF, file uploads).
 */

// 1. Simple Native Environment (.env) Loader with .env.example fallback
function loadEnv($file = null) {
    if ($file === null) {
        $file = file_exists(__DIR__ . '/.env') ? (__DIR__ . '/.env') : (__DIR__ . '/.env.example');
    }
    if (!file_exists($file)) {
        return;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        // Ignore comments and blank lines
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        list($key, $val) = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val);
        // Remove surrounding quotes if present
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        putenv("$key=$val");
        $_ENV[$key] = $val;
        $_SERVER[$key] = $val;
    }
}
loadEnv();

// 2. Secure PHP Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    // Detect if running over HTTPS to avoid breaking local HTTP in XAMPP
    $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
            || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

    session_set_cookie_params([
        'lifetime' => 0,          // Session cookie expires when browser is closed
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,   // Secure flag active only over HTTPS
        'httponly' => true,       // JavaScript cannot access session cookie (XSS protection)
        'samesite' => 'Lax'       // Browser will not send cookie on cross-site requests (CSRF mitigation)
    ]);
    session_start();
}

// 3. Database Credentials (from .env with fallback defaults for local XAMPP)
$host    = $_ENV['DB_HOST'] ?? 'localhost';
$db      = $_ENV['DB_NAME'] ?? 'skillsync_db';
$user    = $_ENV['DB_USER'] ?? 'root';
$pass    = $_ENV['DB_PASS'] ?? '';
$charset = 'utf8mb4';

// 4. SMTP Email Configuration (loaded from .env, zero plaintext secrets in code)
define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com');
define('SMTP_USER', $_ENV['SMTP_USER'] ?? '');
define('SMTP_PASS', $_ENV['SMTP_PASS'] ?? '');
define('SMTP_PORT', (int)($_ENV['SMTP_PORT'] ?? 587));

// 5. Database Connection via PDO
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $pdo->exec("SET time_zone = '+00:00'");
} catch (\PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("Database connection failed. Please ensure MySQL is running in XAMPP and check your configuration.");
}

// 6. Cross-Site Request Forgery (CSRF) Protection
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token = null) {
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($token) && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
        }
    }
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (empty($token) || empty($sessionToken)) {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function validateCsrfToken() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken()) {
            header("HTTP/1.1 403 Forbidden");
            die("403 Forbidden: Invalid or missing CSRF token. Please refresh the page and try again.");
        }
    }
}

// 7. Authentication & Authorization Helpers
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUser() {
    global $pdo;
    $id = getCurrentUserId();
    if (!$id) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
    $user = getCurrentUser();
    if ($user && $user['status'] === 'Suspended') {
        session_destroy();
        die("Your account has been suspended.");
    }
}

function requireVerified() {
    requireLogin();
    // Direct authentication active; verification gate neutralized.
}

function isAdmin($user = null) {
    if ($user === null) {
        $user = getCurrentUser();
    }
    return $user && in_array($user['role'] ?? '', ['super_admin', 'moderator', 'support_admin', 'analytics_admin', 'admin']);
}

function isSuperAdmin($user = null) {
    if ($user === null) {
        $user = getCurrentUser();
    }
    return $user && ($user['role'] ?? '') === 'super_admin';
}

function getPredictablePasswords() {
    return ['Admin@123', 'admin', 'admin123', 'Admin123', 'password', 'StudHive@123', 'StudHive2026!', 'root', '12345678'];
}

function adminMustChangePassword($user = null) {
    if ($user === null) {
        $user = getCurrentUser();
    }
    if (!$user || !isAdmin($user)) {
        return false;
    }
    // Check against list of predictable initial seed passwords
    $predictable = getPredictablePasswords();
    foreach ($predictable as $p) {
        if (!empty($user['password']) && password_verify($p, $user['password'])) {
            return true;
        }
    }
    return false;
}

function requireAdmin() {
    if (!isAdmin()) {
        header("HTTP/1.1 403 Forbidden");
        die("403 Forbidden: Administrator access required.");
    }
    $user = getCurrentUser();
    if (adminMustChangePassword($user)) {
        // Enforce password change in application logic before normal admin functionality
        $inAdminSubdir = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false);
        $redirectUrl = $inAdminSubdir ? '../profile.php' : 'profile.php';
        $location = $redirectUrl . "?warning=admin_password_change_required";
        header("Location: " . $location);
        if (PHP_SAPI === 'cli' && defined('STUDHIVE_TEST_MODE') && STUDHIVE_TEST_MODE) {
            echo "REDIRECT:" . $location;
        }
        exit;
    }
}

function requireSuperAdmin() {
    requireAdmin();
    if (!isSuperAdmin()) {
        header("HTTP/1.1 403 Forbidden");
        die("403 Forbidden: Super Administrator access required.");
    }
}

function canEditProfile($profileUserId, $sessionUserId = null) {
    if ($sessionUserId === null) {
        $sessionUserId = getCurrentUserId();
    }
    return ($sessionUserId !== null && (int)$sessionUserId === (int)$profileUserId);
}

function canManageGroup($pdo, $groupId, $userId = null) {
    if ($userId === null) {
        $userId = getCurrentUserId();
    }
    if (!$userId || !$groupId) return false;
    $stmt = $pdo->prepare("SELECT creator_id FROM study_groups WHERE id = ?");
    $stmt->execute([(int)$groupId]);
    $creatorId = $stmt->fetchColumn();
    if ($creatorId === false) return false;
    
    // Check if user is the creator or an administrator
    $stmtUser = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmtUser->execute([(int)$userId]);
    $role = $stmtUser->fetchColumn();
    if (in_array($role, ['admin', 'super_admin'])) {
        return true;
    }
    return ((int)$creatorId === (int)$userId);
}

function getUnreadNotificationCount() {
    global $pdo;
    $id = getCurrentUserId();
    if (!$id) return 0;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
    $stmt->execute([$id]);
    return $stmt->fetchColumn();
}

function addNotification($pdo, $userId, $message, $link = null, $type = 'system') {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, link, type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $message, $link, $type]);
}

function getCurrentUserName() {
    $u = getCurrentUser();
    return $u ? $u['name'] : 'User';
}

// 8. User Avatar & File Management Helpers
function getUserAvatarUrl($profile_image, $is_admin = false) {
    if (!$profile_image) return null;
    $prefix = $is_admin ? '../' : '';
    $clean_path = ltrim($profile_image, '/\\');
    $abs_path = __DIR__ . '/' . $clean_path;
    if (file_exists($abs_path)) {
        return $prefix . $clean_path;
    }
    return null;
}

function renderUserAvatar($profile_image, $name, $size = 40, $is_admin = false, $extra_style = '') {
    $url = getUserAvatarUrl($profile_image, $is_admin);
    $initial = strtoupper(substr(trim($name ?: 'U'), 0, 1));
    $fontSize = max(12, round($size * 0.42));
    
    if ($url) {
        $safe_url = htmlspecialchars($url);
        $safe_name = htmlspecialchars($name ?: 'User');
        return "<img src=\"{$safe_url}\" alt=\"{$safe_name}\" style=\"width: {$size}px; height: {$size}px; min-width: {$size}px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border); vertical-align: middle; flex-shrink: 0; {$extra_style}\">";
    }
    
    $colors = ['#4F46E5', '#2563EB', '#059669', '#D97706', '#DC2626', '#7C3AED', '#0891B2', '#DB2777'];
    $colorIndex = crc32($name ?: 'U') % count($colors);
    $bgColor = $colors[abs($colorIndex)];
    
    return "<div class=\"avatar-fallback\" style=\"width: {$size}px; height: {$size}px; min-width: {$size}px; border-radius: 50%; background: {$bgColor}; color: #ffffff; display: inline-flex; align-items: center; justify-content: center; font-weight: 600; font-size: {$fontSize}px; text-transform: uppercase; user-select: none; vertical-align: middle; flex-shrink: 0; {$extra_style}\">{$initial}</div>";
}

function handleAvatarUpload($file_array, &$error = null, $existing_image = null) {
    if (!isset($file_array) || !is_array($file_array) || $file_array['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    
    if ($file_array['error'] !== UPLOAD_ERR_OK) {
        $error = "Image upload failed (code: " . $file_array['error'] . ").";
        return false;
    }
    
    $maxSize = 3 * 1024 * 1024; // 3MB limit
    if ($file_array['size'] > $maxSize) {
        $error = "Image size must be less than 3MB.";
        return false;
    }
    
    $origName = $file_array['name'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExts)) {
        $error = "Only JPG, JPEG, PNG, and WEBP image formats are supported.";
        return false;
    }
    
    $tmpPath = $file_array['tmp_name'];
    $isTestUpload = (defined('STUDHIVE_TEST_MODE') && STUDHIVE_TEST_MODE && @file_exists($tmpPath));
    if (!is_uploaded_file($tmpPath) && !$isTestUpload) {
        $error = "Security validation failed: invalid file upload.";
        return false;
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $tmpPath);
    finfo_close($finfo);
    
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowedMimes)) {
        $error = "Invalid image file format ($mime).";
        return false;
    }
    
    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false) {
        $error = "Uploaded file is not a valid image.";
        return false;
    }
    
    $uploadDir = __DIR__ . '/uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $newFileName = 'avatar_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $targetPath = $uploadDir . $newFileName;
    
    $saved = false;
    if (is_uploaded_file($tmpPath)) {
        $saved = move_uploaded_file($tmpPath, $targetPath);
    } elseif ($isTestUpload) {
        $saved = copy($tmpPath, $targetPath);
    }
    
    if (!$saved) {
        $error = "Failed to save uploaded image to server.";
        return false;
    }
    
    if ($existing_image) {
        deleteAvatarFile($existing_image);
    }
    
    return 'uploads/avatars/' . $newFileName;
}

function deleteAvatarFile($filepath) {
    if (!$filepath) return;
    $clean_path = ltrim($filepath, '/\\');
    if (strpos($clean_path, 'uploads/avatars/') === 0) {
        $abs = __DIR__ . '/' . $clean_path;
        if (file_exists($abs) && is_file($abs)) {
            @unlink($abs);
        }
    }
}

// 9. Centralized Timezone Management
require_once __DIR__ . '/includes/timezone.php';

// 10. Portable PHP Executable Detection
function detectPhpExecutable() {
    if (defined('PHP_BINARY') && PHP_BINARY && @file_exists(PHP_BINARY)) {
        $base = strtolower(basename(PHP_BINARY));
        if ($base === 'php.exe' || $base === 'php') {
            return PHP_BINARY;
        }
    }
    if (defined('PHP_BINDIR') && PHP_BINDIR) {
        $binWin = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php.exe';
        if (@file_exists($binWin)) return $binWin;
        $binUnix = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php';
        if (@file_exists($binUnix)) return $binUnix;
    }
    if (defined('PHP_BINARY') && PHP_BINARY) {
        $dir = dirname(PHP_BINARY);
        if (@file_exists($dir . DIRECTORY_SEPARATOR . 'php.exe')) return $dir . DIRECTORY_SEPARATOR . 'php.exe';
        if (@file_exists($dir . DIRECTORY_SEPARATOR . 'php')) return $dir . DIRECTORY_SEPARATOR . 'php';
    }
    $candidates = [
        'C:\\xampp\\php\\php.exe',
        'C:\\tools\\php\\php.exe',
        'C:\\php\\php.exe',
        '/usr/bin/php',
        '/usr/local/bin/php'
    ];
    foreach ($candidates as $cand) {
        if (@file_exists($cand)) return $cand;
    }
    return 'php';
}
