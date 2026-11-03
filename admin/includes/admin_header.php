<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudHive Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
    (function() {
        try {
            var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
            if (tz) {
                var m = document.cookie.match(/(?:^|;\s*)user_tz=([^;]+)/);
                if (!m || decodeURIComponent(m[1]) !== tz) {
                    document.cookie = "user_tz=" + encodeURIComponent(tz) + "; path=/; max-age=31536000; SameSite=Lax";
                }
            }
        } catch(e) {}
    })();
    </script>
    <style>
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }
        .admin-sidebar {
            width: 250px;
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: var(--space-4);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        .admin-sidebar a {
            display: block;
            padding: var(--space-3) var(--space-4);
            color: var(--text-main);
            text-decoration: none;
            border-radius: var(--radius-sm);
            margin-bottom: var(--space-1);
        }
        .admin-sidebar a:hover {
            background: var(--bg);
        }
        .admin-sidebar a.active {
            background: var(--primary-light);
            color: var(--primary);
            font-weight: 500;
        }
        .admin-sidebar h3 {
            font-size: 0.8rem;
            text-transform: uppercase;
            color: var(--text-muted);
            margin: var(--space-6) 0 var(--space-2) var(--space-4);
            letter-spacing: 0.5px;
        }
        .admin-main {
            flex-grow: 1;
            padding: var(--space-8);
            background: var(--bg);
            overflow-y: auto;
        }
        @media (max-width: 768px) {
            .admin-layout {
                flex-direction: column;
            }
            .admin-sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid var(--border);
            }
            .admin-main {
                padding: var(--space-4);
            }
        }
    </style>
</head>
<body>
    <?php
    $current_page = basename($_SERVER['SCRIPT_NAME']);
    ?>
    <div class="admin-layout">
        <div class="admin-sidebar">
            <a href="../dashboard.php" style="font-weight: bold; font-size: 1.2rem; color: var(--primary); margin-bottom: var(--space-6); display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="feather feather-book-open"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
                StudHive Admin
            </a>
            
            <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">Dashboard</a>
            
            <h3>Platform Moderation</h3>
            <a href="users.php" class="<?= $current_page == 'users.php' ? 'active' : '' ?>">Users</a>
            <a href="learning_problems.php" class="<?= $current_page == 'learning_problems.php' ? 'active' : '' ?>">Questions</a>
            <a href="contributions.php" class="<?= $current_page == 'contributions.php' ? 'active' : '' ?>">Contributions</a>
            <a href="study_groups.php" class="<?= $current_page == 'study_groups.php' ? 'active' : '' ?>">Study Groups</a>
            <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">Reports</a>
            <a href="announcements.php" class="<?= $current_page == 'announcements.php' ? 'active' : '' ?>">Announcements</a>
            
            <h3>System</h3>
            <a href="audit_logs.php" class="<?= $current_page == 'audit_logs.php' ? 'active' : '' ?>">Audit Logs</a>
            <a href="health.php" class="<?= $current_page == 'health.php' ? 'active' : '' ?>">System Health</a>
            <a href="../dashboard.php" style="margin-top: auto; border-top: 1px solid var(--border); padding-top: var(--space-4);">← Back to App</a>
        </div>
        <div class="admin-main">
