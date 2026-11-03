# StudHive — Comprehensive BCA Viva Voce Preparation Guide
## 36 Questions & Confident Answers for College Viva Examinations

---

## 1. General & Project Architecture Questions

### Q1: What is StudHive, and what problem does it solve?
**Answer:**  
StudHive is a web-based student peer-learning and collaborative knowledge-sharing platform developed for undergraduate computer applications students.  
It solves the problems of intimidating public coding forums, fragmented revision resources, and restrictive barter-based tutoring by providing three focused academic pillars:
1. **Learn Something:** An academic question board for specific programming and theory roadblocks.
2. **Help Someone:** An open repository where students share revision notes, cheat sheets, and tutorials.
3. **Study Together:** Collaborative study groups formed around academic subjects.

---

### Q2: Why did you choose procedural PHP instead of a framework like Laravel or React?
**Answer:**  
For an IGNOU BCA major project, clean procedural PHP with PDO prepared statements is transparent, maintainable, and easy to explain during a viva voce.  
Every SQL query, session check, and security validation is directly visible in the code rather than hidden behind complex object-relational mapping (ORM) layers, dependency injection containers, or heavy JavaScript build tools.

---

### Q3: Explain the overall architecture of StudHive.
**Answer:**  
StudHive uses a modular procedural architecture:
1. `config.php` acts as the central bootstrapper, loading environment variables, hardening sessions, and creating a persistent PDO connection.
2. `includes/header.php` and `includes/footer.php` provide responsive navigation and layout wrappers.
3. Feature pages (`learn.php`, `contributions.php`, `groups.php`, `dashboard.php`) act as controllers that validate input, execute prepared SQL statements, and render HTML.
4. MariaDB/MySQL manages relational data with foreign key constraints.

---

## 2. PHP & Web Basics Questions

### Q4: What is the difference between `GET` and `POST` methods in HTTP?
**Answer:**  
- **`GET`:** Appends form data to the URL as query parameters (`?subject=1&q=python`). It is idempotent, cacheable, and bookmarkable. We use `GET` for read-only actions like searching study notes and filtering questions.
- **`POST`:** Transmits form data inside the HTTP request body. It is not visible in the URL and is used for state-changing operations like registration, asking a question, publishing a note, or deleting content.

---

### Q5: What is the purpose of `htmlspecialchars()` in PHP?
**Answer:**  
`htmlspecialchars()` converts special HTML characters (like `<`, `>`, `&`, `"`, `'`) into their corresponding HTML entities (e.g., `&lt;`, `&gt;`).  
This prevents **Cross-Site Scripting (XSS)** attacks by ensuring that any code snippets or HTML tags submitted by users are displayed safely as plain text rather than executed by the student's web browser.

---

### Q6: What is the difference between `require` and `include` in PHP?
**Answer:**  
Both import and execute an external PHP file. However:
- If a file is missing, `include` produces a warning (`E_WARNING`) and the script continues running.
- `require` produces a fatal compile-time error (`E_COMPILE_ERROR`) and halts script execution immediately.  
We use `require_once 'config.php'` because the application cannot run securely without database configuration and session initialization.

---

## 3. Database, MySQL & PDO Questions

### Q7: What is PDO, and why did you use it instead of `mysqli`?
**Answer:**  
**PDO (PHP Data Objects)** is a database abstraction layer in PHP that provides a uniform interface for database access.  
We chose PDO over `mysqli` because:
1. It supports true prepared statements with named and positional placeholders.
2. It throws catchable `PDOException` objects for robust error handling.
3. It uses clean associative array fetching (`PDO::FETCH_ASSOC`).
4. It is database-agnostic, making future database migration easier.

---

### Q8: What is SQL Injection, and how does your project completely prevent it?
**Answer:**  
SQL Injection occurs when untrusted user input is directly concatenated into an SQL string, allowing an attacker to manipulate the query structure.  
StudHive prevents this by using **PDO prepared statements** with parameter binding for all queries:
```php
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
```
The database pre-compiles the query template with `?` placeholders, and the parameters are sent separately as literal data, making SQL injection impossible.

---

### Q9: What is the difference between a Primary Key and a Foreign Key?
**Answer:**  
- **Primary Key:** A column (or set of columns) that uniquely identifies each row in a table (e.g., `users.id` or `learning_problems.id`). It cannot be null and must be unique.
- **Foreign Key:** A column in one table that references the primary key of another table (e.g., `learning_problems.user_id` referencing `users.id`). It establishes and enforces referential integrity between tables.

---

### Q10: What does `ON DELETE CASCADE` mean in a foreign key constraint?
**Answer:**  
`ON DELETE CASCADE` ensures that when a parent row is deleted, all associated child rows in foreign tables are automatically deleted by the database engine.  
For example, in StudHive, if a study group is deleted, all its associated discussion posts (`group_posts`), comments (`group_comments`), and memberships (`group_members`) are automatically deleted, preventing orphan records.

---

### Q11: How do you prevent a student from joining the same study group twice?
**Answer:**  
We enforce this at the database level using a composite unique constraint:
```sql
UNIQUE KEY uq_group_user (group_id, user_id)
```
If a student attempts to submit a duplicate join request, MariaDB rejects the second insert with a duplicate key error, maintaining absolute membership integrity.

---

### Q12: How do you count open and resolved questions in a single query?
**Answer:**  
We use conditional aggregation with `SUM(CASE ...)`:
```sql
SELECT 
    COUNT(*) AS total_questions,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count,
    SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_count
FROM learning_problems 
WHERE user_id = ?;
```
This retrieves all three metrics in a single, efficient database round-trip.

---

## 4. Sessions & Authentication Questions

### Q13: How does session management work in PHP?
**Answer:**  
HTTP is stateless. When `session_start()` is called, PHP generates a unique session token stored in a client-side browser cookie named `PHPSESSID`.  
The server stores the associated session variables (such as `$_SESSION['user_id']` and `$_SESSION['user_role']`) in server memory or temporary files. On subsequent requests, the browser sends the cookie, allowing PHP to resume the student's logged-in state.

---

### Q14: What is the `HttpOnly` cookie flag, and why is it important?
**Answer:**  
The `HttpOnly` flag instructs the browser that the cookie must not be accessed via client-side JavaScript (`document.cookie`).  
This protects the session identifier from being stolen if a Cross-Site Scripting (XSS) vulnerability occurs.

---

### Q15: What is Session Fixation, and how does StudHive defeat it?
**Answer:**  
Session Fixation is an attack where a malicious actor tricks a victim into authenticating with a pre-set session ID, allowing the attacker to hijack the authenticated session.  
StudHive defeats this by calling `session_regenerate_id(true)` immediately upon successful credential validation in `login.php`. This issues a brand-new session ID and destroys the old one.

---

### Q16: How are passwords stored and verified in StudHive?
**Answer:**  
Passwords are never stored in plaintext.  
During registration, we use `password_hash($password, PASSWORD_DEFAULT)`, which generates a salted bcrypt hash with an adaptive cost factor.  
During login, we verify the entered password against the stored bcrypt hash using `password_verify($password, $stored_hash)`.

---

## 5. Security & CSRF Questions

### Q17: What is Cross-Site Request Forgery (CSRF)?
**Answer:**  
CSRF is an attack where an external malicious website tricks a user's browser into submitting an unauthorized request to our website using the user's active session cookie without their knowledge or consent.

---

### Q18: How does StudHive implement CSRF defense?
**Answer:**  
1. When a session starts, `generateCsrfToken()` creates a 64-character cryptographically random token (`bin2hex(random_bytes(32))`) stored in `$_SESSION['csrf_token']`.
2. Every HTML form embeds this token in a hidden input field.
3. Upon receiving a POST request, `validateCsrfToken()` compares the submitted token with the session token using `hash_equals()`. If they do not match, the request is aborted with `403 Forbidden`.

---

### Q19: Why use `hash_equals()` instead of the standard `===` operator for CSRF validation?
**Answer:**  
The standard equality operator (`===`) terminates as soon as the first non-matching byte is encountered, leaking timing differences that an attacker can exploit (a **timing attack**).  
`hash_equals()` executes in constant time regardless of where the mismatch occurs, completely mitigating timing attacks.

---

### Q20: How do you prevent malicious PHP scripts from being uploaded as avatars?
**Answer:**  
We implement a four-tier defense:
1. File size is validated (capped at 2 MB).
2. Binary magic bytes are checked using PHP's native `finfo_file(FILEINFO_MIME_TYPE)`, whitelisting only `image/jpeg`, `image/png`, and `image/webp`.
3. The original filename is discarded and replaced with a random hex name (`avatar_<id>_<hex>.ext`).
4. An Apache `.htaccess` file inside `uploads/` contains `Require all denied` for all executable extensions (`.php`, `.phtml`, `.cgi`, `.phar`).

---

## 6. StudHive Core Features & Pillars

### Q21: What is the "Learn Something" pillar, and how does it function?
**Answer:**  
"Learn Something" is an academic problem-solving board (`learn.php`).  
Students post specific coding or conceptual questions (`create_problem.php`) selecting a subject and difficulty. Peers reply with solutions and code examples (`problem_details.php`). When satisfied, the student author (or an admin) marks the problem as resolved.

---

### Q22: What is the "Help Someone" pillar, and how does it function?
**Answer:**  
"Help Someone" is an open collaborative knowledge repository (`contributions.php`).  
Students share revision notes, cheat sheets, tutorials, and code guides (`create_contribution.php`) categorized by subject. Any student can search and browse these notes to prepare for university examinations.

---

### Q23: What is the "Study Together" pillar, and how does it function?
**Answer:**  
"Study Together" provides collaborative study groups (`groups.php`).  
Students create study circles around subjects. Public groups permit direct joining, while private groups require owner approval. Inside the group workspace (`group_details.php`), active members create discussion posts, attach resources, and post threaded comments.

---

### Q24: What is the difference between a Public and a Private study group?
**Answer:**  
- **Public Group:** Open to all registered students. Any student can click **Join Group** and immediately become an active member. Non-members can view discussions.
- **Private Group:** Restricted circle. A student must submit a join request (`status = 'pending'`). The owner reviews pending requests and clicks **Approve** or **Reject**. Non-members cannot view private discussions.

---

### Q25: How does the Student Dashboard work?
**Answer:**  
The Student Dashboard (`dashboard.php`) is the student's personalized home page. It aggregates live database counts: questions asked (open vs. resolved), responses received, contributions shared, and study groups joined/created. It also provides one-click action buttons and recent activity feeds.

---

### Q26: How do you prevent a student from modifying another student's profile?
**Answer:**  
In `profile.php`, we evaluate an ownership boolean:
```php
$is_own_profile = ($view_user_id === $session_user_id);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$is_own_profile) {
    http_response_code(403);
    die("Unauthorized: You can only edit your own profile.");
}
```
If the IDs do not match, third-party update attempts are rejected with `403 Forbidden`.

---

## 7. Admin Panel & Moderation Questions

### Q27: How is the Admin Panel secured against unauthorized student access?
**Answer:**  
Every administrative page (`admin/*.php`) calls `requireAdmin()` at the top of the file:
```php
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        http_response_code(403);
        die("403 Forbidden: Administrator access required.");
    }
}
```
If a normal student attempts to access any admin URL directly, `requireAdmin()` blocks execution and issues an HTTP 403 Forbidden status code.

---

### Q28: What is an Audit Log, and why is it important in StudHive?
**Answer:**  
An audit log (`audit_logs` table) is an immutable database record tracking administrative actions (such as deleting an inappropriate question or suspending a user).  
It records the admin's user ID, the action type, the target entity ID, and a timestamp. This provides complete accountability and traceability for platform moderation.

---

## 8. Frontend & CSS Questions

### Q29: How did you ensure the application is responsive on mobile devices?
**Answer:**  
We used CSS media queries (`@media (max-width: 768px)` and `@media (max-width: 480px)`):
1. Grid layouts (like `.profile-grid` and card grids) transition from multi-column to single-column (`1fr`).
2. Search forms and action buttons stack vertically (`.stack-mobile`).
3. Preformatted code blocks (`pre.code-block`) use `overflow-x: auto` to allow horizontal scrolling on narrow screens without breaking the layout.

---

## 9. Testing & Project Completion Questions

### Q30: How did you test and verify the complete application?
**Answer:**  
We developed automated verification test scripts in PHP:
- `phase1_verification_suite.php` (32 tests for security and DB baseline)
- `phase2_verification_suite.php` (13 tests for Learn Something & Help Someone)
- `phase3_verification_suite.php` (12 tests for Study Together)
- `phase4_verification_suite.php` (20 tests for Dashboard, Profile, Nav, Admin)
- `final_release_verification.php` (22 tests for fresh DB install and full platform regression)  
All 95 cumulative acceptance tests passed with zero failures.

---

### Q31: How is sensitive configuration (like database passwords) handled?
**Answer:**  
We implemented a native environment loader (`loadEnv()`) in `config.php` that reads from a local `.env` file.  
The `.env` file is excluded from version control via `.gitignore`, and a sanitized `.env.example` template is provided for deployment. This guarantees zero hardcoded plaintext secrets in the source code.

---

### Q32: What will you do if an external examiner asks: "What happens if MySQL crashes while creating a study group?"
**Answer:**  
We use **PDO database transactions** (`$pdo->beginTransaction()` and `$pdo->commit()`):
```php
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("INSERT INTO study_groups ...");
    $stmt->execute([...]);
    $group_id = $pdo->lastInsertId();

    $stmt2 = $pdo->prepare("INSERT INTO group_members ...");
    $stmt2->execute([$group_id, $user_id, 'owner', 'active']);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    // Display error message
}
```
If an error or crash occurs between creating the group and assigning the owner, `$pdo->rollBack()` cancels all partial changes, ensuring the database remains completely consistent.

---

### Q33: How does StudHive prevent data loss during fresh installation and database upgrades?
**Answer:**  
1. **Fresh Installation Safety:** The canonical schema (`database/studhive_schema.sql`) contains zero destructive `DROP TABLE` statements. Every table is created using `CREATE TABLE IF NOT EXISTS`, and default seed accounts use `INSERT IGNORE INTO`. Even if imported into an existing database by accident, it will never delete or overwrite existing tables or records.
2. **Additive Upgrades:** A separate migration script (`database/upgrade_existing_db.sql`) provides purely additive schema updates for existing databases, preserving 100% of historical user profiles, password hashes, exchanges, and messages.

---

### Q34: What external libraries or dependencies does StudHive use?
**Answer:**  
StudHive is built with a pure vanilla technology stack (procedural PHP, HTML5, CSS3, and Vanilla JavaScript).  
It requires zero package managers—no Composer and no npm.  
The only third-party code in the repository is **PHPMailer** (located in `includes/PHPMailer/`), an open-source library bundled directly as source files for optional SMTP email dispatching. If SMTP is not configured, the platform functions seamlessly without errors.

---

### Q35: Exactly how many database tables does StudHive use?
**Answer:**  
The canonical standalone schema (`database/studhive_schema.sql`) defines exactly **20 tables**:
- **15 Active StudHive Entities:** `users`, `subjects`, `learning_problems`, `problem_responses`, `contributions`, `study_groups`, `group_members`, `group_posts`, `group_comments`, `messages`, `notifications`, `announcements`, `announcement_views`, `reports`, `audit_logs`.
- **5 Historical Compatibility Entities:** `skills`, `requirements`, `requirement_offers`, `exchanges`, `sessions`.  
*(Note: The active development database `skillsync_db` contains 22 tables because it additionally retains 2 legacy auxiliary tables—`feedback` and `email_logs`—preserved from earlier development iterations).*

---

### Q36: How does StudHive prevent the default administrator account from retaining a predictable initial password?
**Answer:**  
We enforce this in application logic across two security layers:
1. **Administrative Access Gatekeeper:** In `config.php`, `requireAdmin()` invokes `adminMustChangePassword()`. If an authenticated administrator's password matches known predictable seed passwords (such as `Admin@123`, `admin123`), the system immediately halts access to the admin console and redirects them to `profile.php?warning=admin_password_change_required`.
2. **Predictable Password Prevention Policy:** In `profile.php`, when updating passwords, `in_array($new_password, getPredictablePasswords(), true)` blocks administrators from setting any common or default credentials. Normal administrative functionality is unlocked only when a personalized, strong passphrase (min. 8 characters) is saved.
