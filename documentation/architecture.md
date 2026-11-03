# StudHive — System Architecture & Execution Lifecycle
## Procedural PHP Architecture, HTTP Request Flows, Session State, and Security Controls

---

## 1. Architectural Philosophy

**StudHive** adheres to the **Keep Everything Simple** design philosophy tailored for an undergraduate BCA major project.

Instead of introducing heavyweight frameworks (such as Laravel, Symfony, or Node.js/Express) that introduce hundreds of hidden abstraction layers, StudHive employs a **clean procedural PHP architecture** powered by PDO (PHP Data Objects):
- **High Readability:** Every SQL query, routing decision, and security check is transparently visible in the file handling the request.
- **Viva-Explainable:** A student can explain exactly how a browser request enters Apache, is evaluated by PHP, queries MariaDB, and returns rendered HTML.
- **Zero Build Friction:** No `composer install`, `npm build`, Webpack, or Babel toolchains required. Runs out-of-the-box on standard XAMPP.

---

## 2. End-to-End Request Lifecycle

```
[Student Web Browser]
       │
       │ HTTP GET / POST Request (with Session Cookie & CSRF Token)
       ▼
 [Apache Web Server (Port 80)]
       │
       │ Evaluates .htaccess rules (e.g. upload directory protections)
       │ Forwards .php request to PHP 8.1 Engine
       ▼
  [PHP 8.1 Runtime]
       │
       ├─► 1. Bootstrapping (config.php)
       │       ├─► loadEnv(): Parses .env configuration
       │       ├─► session_set_cookie_params(): Hardens session cookie
       │       ├─► session_start(): Initializes session or resumes $_SESSION
       │       └─► PDO Connection: Establishes persistent connection to MariaDB
       │
       ├─► 2. Security Gatekeeping
       │       ├─► requireLogin(): Redirects unauthenticated guests
       │       ├─► requireAdmin(): Restricts administrative routes (HTTP 403)
       │       └─► validateCsrfToken(): Verifies CSRF token on POST requests
       │
       ├─► 3. Controller Logic & Database Processing
       │       ├─► Parameter validation & sanitization
       │       ├─► PDO Prepared Statements (execute queries with parameter binding)
       │       └─► Session feedback messaging
       │
       ├─► 4. View Rendering
       │       ├─► include 'includes/header.php'
       │       ├─► HTML5 Output Generation (wrapped in htmlspecialchars())
       │       └─► include 'includes/footer.php'
       │
       │ HTTP 200 OK / 302 Redirect (HTML + CSS)
       ▼
[Student Web Browser Renders Page]
```

---

## 3. Communication between PHP and MySQL via PDO

All database interactions flow through **PHP Data Objects (PDO)** configured in `config.php`:
```php
$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on SQL errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Return associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Use true native prepared statements
];
$pdo = new PDO($dsn, $user, $pass, $options);
```

### Why Native Prepared Statements Defeat SQL Injection
In standard SQL concatenation, user input is directly concatenated into the SQL command string:
```php
// VULNERABLE CODE (DO NOT USE):
$sql = "SELECT * FROM users WHERE email = '" . $_POST['email'] . "'";
```
An attacker could enter `' OR '1'='1`, altering the query logic.

In StudHive, all queries use **parameterized prepared statements**:
```php
// SECURE CODE (STUDHIVE IMPLEMENTATION):
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$_POST['email']]);
$user = $stmt->fetch();
```
1. **Compilation Phase:** The SQL command structure is sent to MariaDB first with placeholders (`?`). The database compiles and optimizes the execution plan.
2. **Execution Phase:** The user data is transmitted separately. MariaDB treats the input strictly as literal data, completely preventing SQL command alteration.

---

## 4. Session Architecture & State Management

HTTP is inherently a **stateless protocol**—each request is independent. StudHive maintains student authentication state across page requests using **PHP Sessions**:

1. **Session Cookie Initialization:**
   In `config.php`, security parameters are enforced before `session_start()`:
   ```php
   session_set_cookie_params([
       'lifetime' => 0,          // Cookie expires when the student closes the browser
       'path'     => '/',
       'secure'   => $isHttps,   // Enabled automatically when running over HTTPS
       'httponly' => true,       // JavaScript cannot read cookie (neutralizes XSS cookie theft)
       'samesite' => 'Lax'       // Browser suppresses cookie on cross-site requests (CSRF mitigation)
   ]);
   session_start();
   ```

2. **Session Storage:**
   The browser stores only a random 26–32 character session token in a cookie named `PHPSESSID`.
   The actual session payload (user ID, role, name, CSRF token) resides exclusively on the server in `C:\xampp\tmp\sess_<id>`.

3. **Session Fixation Defense:**
   When a student logs in via `login.php`, StudHive invokes:
   ```php
   session_regenerate_id(true);
   ```
   This generates a completely new session ID and invalidates the previous unauthenticated identifier, defeating session fixation attacks.

---

## 5. Module Connection & Flow Architecture

```
                       +-------------------+
                       |    index.php      |
                       +---------+---------+
                                 |
                 +---------------+---------------+
                 |                               |
                 v                               v
         +---------------+               +---------------+
         |   login.php   |               | register.php  |
         +-------+-------+               +-------+-------+
                 |                               |
                 +---------------+---------------+
                                 |
                                 v
                       +-------------------+
                       |   dashboard.php   | (Home)
                       +---------+---------+
                                 |
         +-----------------------+-----------------------+
         |                       |                       |
         v                       v                       v
 +---------------+       +---------------+       +---------------+
 |   learn.php   |       | contributions |       |  groups.php   |
 |  (Pillar 1)   |       |  (Pillar 2)   |       |  (Pillar 3)   |
 +-------+-------+       +-------+-------+       +-------+-------+
         |                       |                       |
         v                       v                       v
problem_details.php    create_contribution.php   group_details.php
```

1. **Dashboard Unification:** After login, `dashboard.php` queries counts and recent activities from all three pillars, giving students a consolidated view.
2. **Pillar 1 (Learn Something):** `learn.php` leads to `create_problem.php` (asking questions) and `problem_details.php` (viewing solutions and toggling status).
3. **Pillar 2 (Help Someone):** `contributions.php` displays study notes, and `create_contribution.php` enables students to share knowledge.
4. **Pillar 3 (Study Together):** `groups.php` leads to `create_group.php` (founding a study circle) and `group_details.php` (discussions, comments, and owner management).
5. **Admin Supervision:** Administrators access `admin/index.php`, which connects to `admin/learning_problems.php`, `admin/contributions.php`, `admin/study_groups.php`, and `admin/audit_logs.php`.

---

## 6. Authentication and Role-Based Authorization

StudHive enforces **Role-Based Access Control (RBAC)** using helper functions in `config.php`:

```php
function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function isAdmin() {
    if (!isLoggedIn()) return false;
    $role = $_SESSION['user_role'] ?? '';
    return in_array($role, ['admin', 'super_admin']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php?error=login_required");
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header("HTTP/1.1 403 Forbidden");
        die("403 Forbidden: Administrator access required.");
    }
    $user = getCurrentUser();
    if (adminMustChangePassword($user)) {
        $inAdminSubdir = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false);
        $redirectUrl = $inAdminSubdir ? '../profile.php' : 'profile.php';
        header("Location: " . $redirectUrl . "?warning=admin_password_change_required");
        exit;
    }
}
```

### Authorization Checkpoints
1. **Student Ownership:** In `profile.php`, `canEditProfile($view_user_id, $session_user_id)` ensures only the authenticated account owner can modify profile details, upload avatars, or change passwords.
2. **Group Ownership:** In `group_details.php`, `canManageGroup($pdo, $group_id, $current_user_id)` ensures only the group founder (or an admin) can approve/reject join requests, remove members, or delete the group.
3. **Problem Authorship:** In `problem_details.php`, only the student who posted the question (or an admin) can mark it resolved.
4. **Admin Protection & Predictable Password Guard:** All files in `admin/` call `requireAdmin()` at the top. If an administrator is still using the default predictable seed password (`Admin@123`), `requireAdmin()` automatically intercepts execution and redirects to `profile.php` until a personalized passphrase is saved. Predictable passwords cannot be retained.

---

## 7. Dependencies & Bundled Third-Party Library Architecture

StudHive requires zero package managers, eliminating npm and Composer dependencies entirely.

- **Vanilla Core:** The entire student portal, administrative console, and database interaction layer are built using native PHP 8.1, HTML5, CSS3, and Vanilla JavaScript.
- **Bundled PHPMailer Library:** The only third-party code in the project is **PHPMailer** (located in `includes/PHPMailer/`). It is bundled directly into the codebase as open-source source files for optional SMTP email dispatching.
- **Graceful Fallback:** If SMTP credentials are not configured in `.env`, the system gracefully logs notifications or falls back to PHP's built-in `mail()` function, ensuring no hard failure.
- **Zero Build Tools:** No compiling, transpiling, or vendor packaging is needed. The repository is directly executable by Apache on XAMPP.

---

## 8. Database Architecture & Schema Safety

The database layer is designed for high reliability and zero data loss:

1. **Canonical Schema (20 Tables):**
   - 15 Active StudHive Entities: `users`, `subjects`, `learning_problems`, `problem_responses`, `contributions`, `study_groups`, `group_members`, `group_posts`, `group_comments`, `messages`, `notifications`, `announcements`, `announcement_views`, `reports`, `audit_logs`.
   - 5 Historical Compatibility Entities: `skills`, `requirements`, `requirement_offers`, `exchanges`, `sessions`.
2. **Development Database (22 Tables):**
   - The active development database (`skillsync_db`) contains 22 tables because it retains 2 legacy auxiliary tables (`feedback` and `email_logs`) preserved from early prototype migrations.
3. **Strict Non-Destructive Design:**
   - `database/studhive_schema.sql` contains zero `DROP TABLE` statements. All tables use `CREATE TABLE IF NOT EXISTS` and seed records use `INSERT IGNORE INTO`.
   - `database/upgrade_existing_db.sql` provides an incremental upgrade that preserves 100% of existing user data, historical exchanges, and session records.
