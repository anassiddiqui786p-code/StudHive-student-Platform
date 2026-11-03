# StudHive — Installation & Setup Guide
## Step-by-Step Instructions for Local Deployment on XAMPP (Windows)

---

## 1. Prerequisites

Before installing StudHive, ensure you have:
1. **XAMPP for Windows** installed (PHP 8.1 or higher, Apache 2.4, MariaDB 10.4+).
   - If not installed, download from [https://www.apachefriends.org/](https://www.apachefriends.org/).
2. A modern web browser (Google Chrome, Mozilla Firefox, Microsoft Edge).
3. The `StudHive_Final_Submission` project folder.

---

## 2. Step-by-Step Setup Instructions

### Step 1: Start XAMPP Services
1. Open the **XAMPP Control Panel** from your Start Menu or Desktop.
2. Click the **Start** button next to **Apache**. (Wait until the module turns green).
3. Click the **Start** button next to **MySQL**. (Wait until the module turns green).

---

### Step 2: Deploy Project Files
1. Open Windows File Explorer.
2. Navigate to your XAMPP web root directory, typically:
   ```
   C:\xampp\htdocs\
   ```
3. Copy or extract the `StudHive_Final_Submission` folder directly into `C:\xampp\htdocs\`.
4. Ensure the folder path looks like this:
   ```
   C:\xampp\htdocs\StudHive_Final_Submission\index.php
   C:\xampp\htdocs\StudHive_Final_Submission\config.php
   C:\xampp\htdocs\StudHive_Final_Submission\database\studhive_schema.sql
   ```

---

### Step 3: Create Database in phpMyAdmin
1. Open your web browser and navigate to:
   ```
   http://localhost/phpmyadmin/
   ```
2. In the left sidebar, click **New**.
3. In the **Database name** field, enter your desired database name, for example:
   ```
   studhive_db
   ```
   *(Note: You may also use `skillsync_db` if connecting to an existing environment).*
4. In the Collation dropdown, select:
   ```
   utf8mb4_unicode_ci
   ```
5. Click the **Create** button.

---

### Step 4: Import Database Schema (Fresh Install or Upgrade)

#### Option A: Fresh Installation (New Database)
1. With your newly created database (e.g. `studhive_db`) selected in phpMyAdmin, click on the **Import** tab in the top navigation bar.
2. Under **File to import**, click **Choose File**.
3. Browse to:
   ```
   C:\xampp\htdocs\StudHive_Final_Submission\database\studhive_schema.sql
   ```
4. Click **Import**.
5. You should see a green success banner:
   > *"Import has been successfully finished, queries executed."*
   >
   > **Safety Guarantee:** `studhive_schema.sql` is strictly non-destructive. It uses `CREATE TABLE IF NOT EXISTS` with zero `DROP TABLE` statements and `INSERT IGNORE INTO` for seeds. It will never drop or overwrite existing tables.

#### Option B: Upgrading an Existing Database (Preserves 100% of Data)
If you are upgrading an existing SkillSync or development database with live records:
1. Select your existing database in phpMyAdmin.
2. Click **Import**, choose `database/upgrade_existing_db.sql`, and execute.
3. This adds any missing StudHive tables and columns while preserving all existing users, password hashes, exchange records, and messages.

---

### Step 5: Verify Environment Configuration (`.env`)
1. In `C:\xampp\htdocs\StudHive_Final_Submission\`, verify that `.env` exists. If not, copy `.env.example` to `.env`.
2. Open `.env` in any text editor (Notepad, VS Code).
3. Confirm the database settings match your local XAMPP configuration:
   ```ini
   DB_HOST=localhost
   DB_NAME=studhive_db
   DB_USER=root
   DB_PASS=
   ```
   *(Note: Update `DB_NAME` to match the database created in Step 3. By default in XAMPP, the MySQL `root` user has an empty password).*

---

### Step 6: Launch StudHive in Your Browser
1. In your browser address bar, enter:
   ```
   http://localhost/StudHive_Final_Submission/
   ```
2. The StudHive public portal homepage should load, presenting the three pillars:
   - **Learn Something**
   - **Help Someone**
   - **Study Together**

---

## 3. Evaluation & Testing Login Credentials

The non-destructive seed data in `database/studhive_schema.sql` provides two pre-configured demonstration accounts strictly for local evaluation, testing, and viva demonstration:

### 1. Super Administrator Account
- **Login URL:** `http://localhost/StudHive_Final_Submission/login.php`
- **Email:** `admin@studhive.edu`
- **Initial Seed Password:** `Admin@123`
- **Application-Enforced First-Login Policy:**
  - Upon logging in with the default password, StudHive's `requireAdmin()` security gatekeeper detects the predictable seed credential.
  - Any attempt to access administrative pages (`admin/*`) immediately redirects to `profile.php?warning=admin_password_change_required`.
  - The administrator must change their password via the **Change Password** form. Common/predictable passwords (`Admin@123`, `admin123`, `password`, etc.) are actively rejected in application logic.
  - Once a strong personalized passphrase (minimum 8 characters) is established, normal administrative functionality is completely unlocked.

### 2. Demo Student Account
- **Login URL:** `http://localhost/StudHive_Final_Submission/login.php`
- **Email:** `student@studhive.edu`
- **Password:** `Student@123`
- **Access:** Standard student privileges across all three pillars, dashboard, and profile.

> **Security Advisory:** Demo credentials are provided exclusively for local evaluation and college viva assessments. The application actively prevents administrators from retaining default predictable passwords.

### 3. Registering a New Account
- You can also click **Register** (`register.php`) to create a brand-new student account. Registration activates immediately without any OTP barriers.

---

## 4. Running the Automated Verification Suite

StudHive includes an automated test verification suite to validate installation integrity:
1. Open PowerShell or Command Prompt.
2. Navigate to the project root:
   ```powershell
   cd C:\xampp\htdocs\StudHive_Final_Submission
   ```
3. Run the verification script using PHP CLI:
   ```powershell
   C:\xampp\php\php.exe tests\final_release_verification.php
   ```
4. Verify that all 22 test suites (covering 95 cumulative acceptance checks) pass with **0 failures**.

---

## 5. Troubleshooting & Common Issues

### Issue 1: "Database connection failed" error
- **Cause:** MySQL service is not running in XAMPP, or the database name in `.env` does not match phpMyAdmin.
- **Solution:** 
  1. Open XAMPP Control Panel and verify MySQL is green and running on port 3306.
  2. Ensure the database was named `skillsync_db` in phpMyAdmin.

### Issue 2: Apache Port Conflict (Port 80 in use)
- **Cause:** Skype, IIS, or VMware is using port 80.
- **Solution:** In XAMPP Control Panel, click **Config** next to Apache -> `httpd.conf` -> Change `Listen 80` to `Listen 8080`. Then access via `http://localhost:8080/StudHive_Final_Submission/`.

### Issue 3: Avatar Upload fails with permission error
- **Cause:** The `uploads/avatars/` directory is missing write permissions.
- **Solution:** Ensure `C:\xampp\htdocs\StudHive_Final_Submission\uploads\avatars\` exists and is writable by the system user.
