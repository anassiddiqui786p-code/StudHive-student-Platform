# StudHive: Student Peer Learning & Collaborative Platform
## Project Report submitted in partial fulfillment of the requirements for the Degree of Bachelor of Computer Applications (BCA)
**Indira Gandhi National Open University (IGNOU) — Course Code: BCSP-064**

---

## 1. Introduction

With the rapid expansion of computer science education, self-paced online learning, and remote coursework, undergraduate students frequently encounter specific programming, algorithmic, and mathematical roadblocks. While massive question-and-answer websites (like Stack Overflow) and broad public chat forums (like Discord or WhatsApp groups) exist, they are often intimidating for beginners, lack organization around academic curriculums, or introduce distracting social clutter.

**StudHive** is an academic peer-learning and collaborative knowledge-sharing web application engineered specifically for computer applications students. Rather than relying on transactional barter models or chaotic live chat streams, StudHive organizes peer academic assistance around three focused pillars:
1. **Learn Something:** An academic problem board where students post structured learning challenges with code snippets and resource links, receiving focused peer explanations.
2. **Help Someone:** A collaborative study repository where students freely share study notes, cheat sheets, code guides, and exam revision materials.
3. **Study Together:** A collaborative study group workspace where students form focused study circles around academic subjects, discuss coursework, and share project resources.

---

## 2. Problem Statement

Undergraduate students face three primary challenges when seeking peer academic support:
1. **Intimidation and Friction:** Public technical forums often penalize basic questions or have harsh moderation policies that discourage beginners from asking for help.
2. **Fragmentation of Academic Resources:** Study notes, code examples, and tutorial links are typically scattered across fragmented messaging groups, making them impossible to search or reference during examination revision.
3. **Transactional Barter Limitations:** Early peer-to-peer exchange platforms (such as the legacy SkillSync model) relied on rigid hour-for-hour skill bartering and scheduling mechanisms, creating friction that prevented spontaneous peer collaboration.

StudHive eliminates these barriers by providing a centralized, academic-first platform built on simple, secure, and understandable open-source technologies.

---

## 3. Project Objectives

The primary objectives of the StudHive project are:
1. **Direct Peer Problem-Solving:** Enable students to post academic questions categorized by subject and difficulty, with dedicated syntax-highlighted code blocks and reference links.
2. **Open Knowledge Sharing:** Facilitate open academic contribution by allowing students to publish and browse study notes and tutorials without monetary or barter requirements.
3. **Structured Group Collaboration:** Support the creation of public and private study circles with discussion feeds, threaded comments, and membership management.
4. **Personalized Progress Tracking:** Provide a unified student dashboard summarizing academic participation across all three learning pillars with live database metrics.
5. **Robust Security & Simplicity:** Implement defense-in-depth security (bcrypt hashing, session fixation prevention, constant-time CSRF protection, and MIME-validated file uploads) using straightforward procedural PHP and PDO prepared statements that can be easily explained during a college viva.

---

## 4. Scope

### In Scope
- Student registration with direct activation (zero OTP barrier for frictionless onboarding).
- Secure credential authentication with bcrypt password verification and session regeneration.
- Problem creation, listing, filtering, peer responses, and author-controlled resolution toggling.
- Contribution publishing, subject filtering, keyword search, and code snippet rendering.
- Public study group direct-join and private study group approval workflows.
- Group discussion posting, threaded comments, and owner moderation.
- Personalized dashboard displaying real-time metrics for open/resolved questions, contributions, and memberships.
- Student profile customization, timezone settings, and secure avatar image uploads.
- Administrator moderation panel for content review, user management, and immutable audit logging.

### Out of Scope
- Real-time video conferencing or VoIP streaming (handled by external meeting links if needed).
- Commercial monetary transactions or paid tutoring fees.
- Third-party social logins (OAuth2) or external cloud message brokers.

---

## 5. Existing System vs. Proposed System

| Dimension | Existing System (SkillSync / Barter Model) | Proposed System (StudHive) |
| :--- | :--- | :--- |
| **Core Concept** | Transactional 1-on-1 skill barter requiring reciprocal teaching | Open student peer-learning and knowledge collaboration |
| **Pillars of Learning** | Fragmented skills catalog and barter hourly sessions | 3 Unified Pillars: Learn Something, Help Someone, Study Together |
| **Onboarding** | High-friction registration with mandatory email OTP verification | Direct student registration with immediate session activation |
| **Group Learning** | Absent; only 1-on-1 scheduled sessions supported | Full collaborative study circles with public/private privacy controls |
| **Student Dashboard** | Confusing credit balance and hourly exchange counters | Unified dashboard tracking questions, study notes, and group circles |
| **Code Structure** | Mixed paradigms with hardcoded secrets and unauthenticated forms | Clean procedural PHP, PDO prepared statements, and global CSRF defense |

---

## 6. Hardware & Software Requirements

### Hardware Requirements (Development & Client)
- **Processor:** Intel Core i3 / AMD Ryzen 3 or higher.
- **RAM:** Minimum 4 GB RAM (8 GB recommended for running XAMPP and IDE).
- **Storage:** 500 MB free hard disk space for project files and database.
- **Display:** Standard 1366x768 resolution or mobile viewport.

### Software Requirements & Dependencies
- **Operating System:** Windows 10/11, Linux, or macOS.
- **Web Server:** Apache 2.4+ (bundled with XAMPP).
- **PHP Engine:** PHP 8.1 or higher.
- **Database Server:** MariaDB 10.4+ or MySQL 8.0+ (InnoDB engine).
- **Web Browser:** Google Chrome, Mozilla Firefox, Microsoft Edge, or Safari.
- **Code Editor:** VS Code, Sublime Text, or Notepad++.
- **Package Managers:** None required (no Composer, npm, or Node.js).
- **Bundled Libraries:** PHPMailer (located in `includes/PHPMailer/`) is a bundled third-party open-source library for optional SMTP email dispatching; it runs out-of-the-box without requiring installation.

---

## 7. System Modules

### Module 1: Authentication & Account Security
- **Direct Registration (`register.php`):** Validates user input, hashes passwords with bcrypt (`PASSWORD_DEFAULT`), and directly activates the account (`is_verified = 1`, `status = 'Active'`).
- **Secure Login (`login.php`):** Verifies bcrypt hashes with `password_verify()` and regenerates the session ID (`session_regenerate_id(true)`) to defeat session fixation.
- **Session Gatekeeping (`config.php`):** Employs `requireLogin()`, `isAdmin()`, and `requireAdmin()` to safeguard private routes.

### Module 2: Pillar 1 — Learn Something
- **Question Board (`learn.php`):** Displays all learning challenges with subject badges, difficulty indicators (Beginner, Intermediate, Advanced), author names, and response counts.
- **Ask a Question (`create_problem.php`):** Form capturing title, subject, problem description, code snippet, and documentation URL.
- **Problem Details & Solutions (`problem_details.php`):** Renders problem specifics, enables peers to submit solutions with code examples, and allows the author to toggle resolution status (`open` <-> `resolved`).

### Module 3: Pillar 2 — Help Someone
- **Knowledge Directory (`contributions.php`):** Repository of student study guides, code notes, and revision summaries with search and subject filtering.
- **Share a Note (`create_contribution.php`):** Form allowing students to publish helpful resources to the community.

### Module 4: Pillar 3 — Study Together
- **Study Groups Directory (`groups.php`):** Directory of public and private study circles with subject filtering and real-time active member counts.
- **Create a Group (`create_group.php`):** Enables authenticated students to establish a group, automatically assigning them as the active owner.
- **Unified Workspace (`group_details.php`):** Discussion feed, resource attachments, threaded comments, and owner management (approvals, removals, and group settings).

### Module 5: Student Command Center
- **Dashboard (`dashboard.php`):** Live aggregated metrics showing questions asked, responses received, contributions shared, and groups joined.
- **Profile (`profile.php`):** Displays student's 3-pillar academic history, bio, timezone, and avatar upload protected by MIME verification.

### Module 6: Administration & Moderation
- **Admin Dashboard (`admin/index.php`):** Platform-wide metrics across students, questions, notes, and study circles.
- **Moderation Tools (`admin/learning_problems.php`, `admin/contributions.php`, `admin/study_groups.php`): Review and deletion of inappropriate content.
- **Audit Logging (`admin/audit_logs.php`):** Immutable log recording administrator moderation actions with timestamps.

---

## 8. System Design

### Architecture Pattern
StudHive utilizes a **clean procedural PHP architecture** with separation of concerns:
- `config.php`: Central bootstrapper managing environment configuration, database connection, session hardening, and security functions.
- `includes/header.php` and `includes/footer.php`: Global presentation wrappers providing navigation and responsive layouts.
- Feature Pages (`learn.php`, `contributions.php`, `groups.php`): Self-contained controllers that validate inputs, execute prepared PDO statements, and render HTML.

### Request Lifecycle Flow
```
Browser Request (GET/POST)
       │
       ▼
   Apache (XAMPP)
       │
       ▼
   PHP Script (e.g., dashboard.php)
       │
       ├─► require_once 'config.php'
       │       ├─► loadEnv()
       │       ├─► session_set_cookie_params()
       │       └─► PDO Connection ($pdo)
       │
       ├─► Security Check (requireLogin() / validateCsrfToken())
       ├─► Database Operations (Prepared Statements with MariaDB)
       └─► HTML5 Output (with htmlspecialchars() escaping)
               │
               ▼
       Browser Render
```

---

## 9. Database Design

The canonical database schema (`database/studhive_schema.sql`) is organized into exactly **20 tables** with complete referential integrity, primary keys, and foreign keys. All schema scripts are strictly non-destructive, employing `CREATE TABLE IF NOT EXISTS` with zero `DROP TABLE` statements and `INSERT IGNORE INTO` for seed data.

### Active StudHive Entities (Tables 1–15):
1. **`users`:** Stores student and administrator credentials, roles (`student`, `admin`, `super_admin`), verification flags, and profile settings.
2. **`subjects`:** Curated catalog of academic disciplines (e.g., Python Programming, SQL, DSA).
3. **`learning_problems`:** Student academic questions categorized by subject, difficulty, and status (`open`, `resolved`).
4. **`problem_responses`:** Peer solutions and code explanations referencing `learning_problems`.
5. **`contributions`:** Community study notes, revision guides, and tutorials.
6. **`study_groups`:** Collaborative academic circles with public or private visibility.
7. **`group_members`:** Membership records tracking user roles (`owner`, `member`) and statuses (`active`, `pending`).
8. **`group_posts`:** Discussion threads created by active members inside study groups.
9. **`group_comments`:** Threaded comments replying to specific discussion posts.
10. **`messages`:** Direct student-to-student private messaging.
11. **`notifications`:** In-app alert dispatching.
12. **`announcements`:** Platform-wide administrative announcements.
13. **`announcement_views`:** Student read receipts for administrative announcements.
14. **`reports`:** Flagged content queue for moderation.
15. **`audit_logs`:** Immutable administrative moderation action audit trails.

### Historical Compatibility Entities (Tables 16–20):
16. **`skills`:** Preserved historical skill catalog.
17. **`requirements`:** Preserved historical exchange requests.
18. **`requirement_offers`:** Preserved historical requirement offers.
19. **`exchanges`:** Preserved historical skill exchange transactions.
20. **`sessions`:** Preserved historical user sessions.

> **Table Count Reconciliation Note:** The canonical release schema (`database/studhive_schema.sql`) defines exactly 20 tables. The active development database (`skillsync_db`) contains 22 tables because it additionally retains 2 legacy auxiliary tables (`feedback` and `email_logs`) preserved from earlier migration iterations. For existing databases, `database/upgrade_existing_db.sql` performs an additive upgrade that guarantees 100% preservation of all existing user records and transactions.

---

## 10. Security Implementation

StudHive incorporates defense-in-depth across every tier:
1. **Password Hashing:** Native `password_hash($pwd, PASSWORD_DEFAULT)` generating salted bcrypt hashes; verified using `password_verify()`.
2. **Session Security:** Session cookies hardened with `httponly: true`, `samesite: Lax`, and dynamic HTTPS-aware `secure` flags. Session fixation neutralized with `session_regenerate_id(true)`.
3. **CSRF Protection:** 64-character cryptographically random tokens (`bin2hex(random_bytes(32))`) validated on all POST forms using constant-time `hash_equals()`.
4. **SQL Injection Defense:** All database transactions use PDO prepared statements with parameter binding; zero dynamic string concatenation.
5. **Cross-Site Scripting (XSS) Defense:** All user-supplied output rendered via `htmlspecialchars($var, ENT_QUOTES, 'UTF-8')`.
6. **Upload Security:** File size capped at 2 MB, MIME types verified using `finfo_file`, randomized filenames generated, and script execution denied via `uploads/.htaccess`.

---

## 11. Testing & Verification Results

The platform was subjected to rigorous acceptance and regression testing across all development phases:

| Phase / Suite | Scope Tested | Test Count | Result |
| :--- | :--- | :---: | :---: |
| **Phase 1** | Security hardening, session cookies, CSRF, uploads, baseline reconciliation | 32 | **32 / 32 PASS** |
| **Phase 2** | Learn Something (Pillar 1) & Help Someone (Pillar 2) | 13 | **13 / 13 PASS** |
| **Phase 3** | Study Together (Pillar 3 collaborative groups, posts, comments) | 12 | **12 / 12 PASS** |
| **Phase 4** | Dashboard simplification, profile authorization, navigation, admin | 20 | **20 / 20 PASS** |
| **Phase 5 Release** | Full regression, fresh DB installation, deliverables, and folder independence | 22 | **22 / 22 PASS** |
| **Total Cumulative** | **Complete Platform Verification** | **95** | **95 / 95 PASS (100%)** |

---

## 12. Limitations

1. **Local Mail Delivery:** Offline installations without active internet connection or configured Gmail App Passwords cannot dispatch live SMTP emails; mail operations fall back to local logging.
2. **Search Capabilities:** Search relies on SQL `LIKE %keyword%` queries, which are performant for small-to-medium student cohorts but do not provide full-text relevance ranking.
3. **Synchronous Polling:** Chat and group discussion updates require page refreshes or standard navigation rather than asynchronous WebSockets.

---

## 13. Future Scope

1. **Real-time Notifications:** Implementing Server-Sent Events (SSE) or WebSockets for live discussion updates and messaging.
2. **Subject Tagging & Bookmarking:** Allowing students to bookmark frequently referenced study notes and save favorite learning problems.
3. **Rich Text Formatting:** Integrating a lightweight, sanitized Markdown editor for enhanced code formatting and syntax highlighting.
4. **Automated Code Execution:** Providing a sandboxed environment where students can test small Python or SQL snippets directly in the browser.

---

## 14. Conclusion

The **StudHive** peer-learning platform successfully demonstrates how legacy, complex barter software can be transformed into a focused, highly accessible academic collaboration environment for undergraduate computer applications students.

By adhering to strict simplicity principles, using procedural PHP with PDO, enforcing robust security standards, and verifying all modules with automated tests, StudHive achieves full compliance with IGNOU BCA project guidelines while remaining completely transparent, maintainable, and viva-explainable.
