# StudHive — Database Documentation & Data Dictionary
## Relational Schema, Entity Relationships, Constraints, Table Reconciliation, and Usage Patterns

---

## 1. Database Overview & Table Reconciliation

- **Database Engine:** MariaDB 10.4+ / MySQL 8.0+ (InnoDB)
- **Character Set & Collation:** `utf8mb4` with `utf8mb4_unicode_ci`
- **Canonical Schema Table Count (`studhive_schema.sql`):** **Exactly 20 Tables**
- **Safety Guarantee:** Strictly non-destructive. Uses `CREATE TABLE IF NOT EXISTS` with zero `DROP TABLE` statements. Seed data uses `INSERT IGNORE INTO`.

### Table Reconciliation: Canonical Schema (20 Tables) vs. Development Database (22 Tables)
- **15 Active StudHive Entities:**
  1. `users` — Student accounts, admin profiles, roles, and settings.
  2. `subjects` — Curated academic course catalog across all pillars.
  3. `learning_problems` — Student questions posted in Pillar 1 (*Learn Something*).
  4. `problem_responses` — Peer answers and code explanations in Pillar 1.
  5. `contributions` — Open study notes and tutorials in Pillar 2 (*Help Someone*).
  6. `study_groups` — Collaborative study circles in Pillar 3 (*Study Together*).
  7. `group_members` — Group participation tracking, roles, and private approvals.
  8. `group_posts` — Discussion posts published in study circles.
  9. `group_comments` — Threaded comments replying to group discussion posts.
  10. `messages` — Direct student-to-student academic messaging.
  11. `notifications` — In-app alerts for group approvals, replies, and messages.
  12. `announcements` — Platform-wide broadcasts from administrators.
  13. `announcement_views` — Read tracking for campus announcements.
  14. `reports` — Content moderation flag queue.
  15. `audit_logs` — Immutable audit trail of administrative moderation actions.
- **5 Historical Compatibility Entities (Preserves Legacy SkillSync entities):**
  16. `skills` — Historical skills catalog from legacy v1.
  17. `requirements` — Historical skill learning requirements.
  18. `requirement_offers` — Historical requirement offer mappings.
  19. `exchanges` — Historical skill barter exchange records.
  20. `sessions` — Historical scheduled exchange sessions.
- **Reconciliation Note:**
  The active development database (`skillsync_db`) contains **22 tables** because it additionally retains 2 legacy auxiliary tables (`feedback` and `email_logs`) preserved from earlier migration iterations. The clean, standalone release schema (`database/studhive_schema.sql`) contains the canonical **20 tables**.

---

## 2. Entity-Relationship (ER) Architecture

```
  +------------------+           +------------------+
  |      users       |1         *|     subjects     |
  +------------------+           +------------------+
        |        |                        |        |
       1|       1|                       1|       1|
        |        |                        |        |
        |        |   +--------------------+        |
        |        |   |                             |
        |        v   v                             |
        |   +-------------------+                  |
        |   | learning_problems |1                 |
        |   +-------------------+                  |
        |             |                            |
        |            1|                            |
        |             v *                          |
        |   +-------------------+                  |
        |   | problem_responses |                  |
        |   +-------------------+                  |
        |                                          |
        |   +-------------------+                  |
        +--►|   contributions   |◄-----------------+
        |   +-------------------+                  |
        |                                          |
        |   +-------------------+                  |
        +--►|   study_groups    |◄-----------------+
        |   +-------------------+
        |        |          |
        |       1|         1|
        |        v *        v *
        |   +---------+  +-------------+
        +--►|  group_ |  | group_posts |1
            | members |  +-------------+
            +---------+         |
                               1|
                                v *
                         +----------------+
                         | group_comments |
                         +----------------+
```

---

## 3. Data Dictionary: Active StudHive Tables (1–15)

### Table 1: `users`
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Unique identifier for each student/admin |
| `name` | `VARCHAR(100)` | `NOT NULL` | Full student or admin name |
| `email` | `VARCHAR(100)` | `NOT NULL, UNIQUE` | Login email address |
| `password` | `VARCHAR(255)` | `NOT NULL` | Salted bcrypt hash |
| `bio` | `TEXT` | `NULL` | Student biography / academic interests |
| `profile_image` | `VARCHAR(255)` | `NULL` | Filename of avatar in `/uploads/avatars/` |
| `timezone` | `VARCHAR(50)` | `DEFAULT 'UTC'` | Preferred timezone identifier |
| `role` | `ENUM` | `'student', 'admin', 'super_admin'` | Role-based access level |
| `is_verified` | `TINYINT(1)` | `DEFAULT 1` | Verification flag (1 = Active) |
| `status` | `ENUM` | `'Active', 'Suspended'` | Moderation status |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Account registration timestamp |

---

### Table 2: `subjects`
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Subject identifier |
| `name` | `VARCHAR(100)` | `NOT NULL, UNIQUE` | Subject name (e.g. Python Programming) |
| `description` | `TEXT` | `NULL` | Syllabus or topic scope summary |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Creation timestamp |

---

### Table 3: `learning_problems` (Pillar 1: Learn Something)
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Problem identifier |
| `user_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Student author |
| `subject_id` | `INT` | `FOREIGN KEY (subjects.id) ON DELETE RESTRICT` | Academic subject category |
| `title` | `VARCHAR(255)` | `NOT NULL` | Concise question summary |
| `description` | `TEXT` | `NOT NULL` | Detailed explanation of roadblock |
| `difficulty` | `ENUM` | `'Beginner', 'Intermediate', 'Advanced'` | Question difficulty |
| `code_snippet` | `TEXT` | `NULL` | Code snippet demonstrating issue |
| `resource_url` | `VARCHAR(500)` | `NULL` | Reference documentation link |
| `status` | `ENUM` | `'open', 'resolved'` | Resolution status (toggled by author) |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Timestamp posted |

---

### Table 4: `problem_responses` (Pillar 1 Solutions)
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Response identifier |
| `problem_id` | `INT` | `FOREIGN KEY (learning_problems.id) ON DELETE CASCADE` | Parent problem |
| `user_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Responding student |
| `response_text` | `TEXT` | `NOT NULL` | Explanation and solution |
| `code_snippet` | `TEXT` | `NULL` | Code solution |
| `resource_url` | `VARCHAR(500)` | `NULL` | Helpful reference link |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Timestamp answered |

---

### Table 5: `contributions` (Pillar 2: Help Someone)
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Contribution identifier |
| `user_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Author student |
| `subject_id` | `INT` | `FOREIGN KEY (subjects.id) ON DELETE RESTRICT` | Subject classification |
| `title` | `VARCHAR(255)` | `NOT NULL` | Title of study note |
| `content` | `TEXT` | `NOT NULL` | Educational explanation / tutorial |
| `code_snippet` | `TEXT` | `NULL` | Code example or SQL cheat sheet |
| `resource_url` | `VARCHAR(500)` | `NULL` | External reference link |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Timestamp shared |

---

### Table 6: `study_groups` (Pillar 3: Study Together)
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Group identifier |
| `creator_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Founder (assigned owner) |
| `subject_id` | `INT` | `FOREIGN KEY (subjects.id) ON DELETE RESTRICT` | Academic subject focus |
| `name` | `VARCHAR(150)` | `NOT NULL` | Group title |
| `description` | `TEXT` | `NOT NULL` | Group scope and objectives |
| `visibility` | `ENUM` | `'public', 'private'` | Privacy level |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Timestamp created |

---

### Table 7: `group_members` (Pillar 3 Memberships)
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Record ID |
| `group_id` | `INT` | `FOREIGN KEY (study_groups.id) ON DELETE CASCADE` | Target group |
| `user_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Member student |
| `role` | `ENUM` | `'owner', 'member'` | Authority in group |
| `status` | `ENUM` | `'active', 'pending'` | Membership status (`pending` needs owner approval) |
| `joined_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Timestamp joined |

*Composite Unique Key:* `uq_group_user (group_id, user_id)` guarantees no duplicate memberships.

---

### Table 8: `group_posts` (Pillar 3 Discussions)
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Discussion post identifier |
| `group_id` | `INT` | `FOREIGN KEY (study_groups.id) ON DELETE CASCADE` | Parent study group |
| `user_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Post author |
| `content` | `TEXT` | `NOT NULL` | Discussion post body |
| `resource_url` | `VARCHAR(500)` | `NULL` | Optional resource link |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Timestamp posted |

---

### Table 9: `group_comments` (Pillar 3 Comments)
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Comment identifier |
| `post_id` | `INT` | `FOREIGN KEY (group_posts.id) ON DELETE CASCADE` | Parent post |
| `user_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Commenter |
| `comment` | `TEXT` | `NOT NULL` | Comment body |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Timestamp commented |

---

### Table 10: `messages`
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Message ID |
| `sender_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Sender student |
| `receiver_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Recipient student |
| `message` | `TEXT` | `NOT NULL` | Direct message text |
| `is_read` | `TINYINT(1)` | `DEFAULT 0` | Read receipt |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Timestamp sent |

---

### Table 11: `notifications`
| Column | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | Notification ID |
| `user_id` | `INT` | `FOREIGN KEY (users.id) ON DELETE CASCADE` | Target student |
| `type` | `VARCHAR(50)` | `NOT NULL` | Event type |
| `message` | `TEXT` | `NOT NULL` | Notification text |
| `is_read` | `TINYINT(1)` | `DEFAULT 0` | Read flag |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Timestamp created |

---

### Table 12: `announcements` & Table 13: `announcement_views`
`announcements` stores admin broadcasts (`id`, `title`, `content`, `created_at`).  
`announcement_views` tracks read status per student (`id`, `announcement_id`, `user_id`, `viewed_at`) with unique key `(announcement_id, user_id)`.

---

### Table 14: `reports` & Table 15: `audit_logs`
`reports` tracks flagged student content (`id`, `reporter_id`, `reported_user_id`, `reason`, `status`, `created_at`).  
`audit_logs` stores immutable moderation records (`id`, `admin_id`, `action`, `target_type`, `target_id`, `reason`, `created_at`).

---

## 4. Historical Compatibility Tables (16–20)

| Table | Role & Columns | Purpose |
| :--- | :--- | :--- |
| **`skills`** | `id`, `user_id`, `skill_name`, `description`, `level`, `created_at` | Legacy SkillSync skills catalog |
| **`requirements`** | `id`, `user_id`, `want_to_learn`, `description`, `status`, `created_at` | Legacy skill learning requirements |
| **`requirement_offers`** | `id`, `requirement_id`, `skill_id` | Legacy requirement-to-skill mappings |
| **`exchanges`** | `id`, `sender_id`, `receiver_id`, `requirement_id`, `offer_skill_id`, `learn_skill_name`, `message`, `status`, `created_at` | Legacy barter exchange records |
| **`sessions`** | `id`, `exchange_id`, `proposed_by`, `proposed_date`, `proposed_time`, `meeting_link`, `duration_minutes`, `canonical_start_utc`, `creator_timezone`, `status`, `created_at` | Legacy barter session scheduling |

---

## 5. Non-Destructive Fresh Installation vs. Upgrade

### Fresh Installation Procedure (`database/studhive_schema.sql`)
1. In phpMyAdmin, create an empty database:
   ```sql
   CREATE DATABASE `studhive_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE `studhive_db`;
   ```
2. Import `database/studhive_schema.sql`.
3. All 20 tables are created using `CREATE TABLE IF NOT EXISTS` with zero `DROP TABLE` statements.
4. Default subjects and an initial setup administrator are seeded with `INSERT IGNORE INTO`.

### Existing Database Upgrade Procedure (`database/upgrade_existing_db.sql`)
1. If upgrading an existing database (such as a previous SkillSync installation), do **NOT** re-run fresh installation schemas.
2. Import `database/upgrade_existing_db.sql`.
3. It performs purely additive updates:
   - Safely adds `profile_image` and `timezone` to `users` if not already present.
   - Safely adds timezone columns to `sessions` if not already present.
   - Creates `subjects`, `learning_problems`, `problem_responses`, `contributions`, `study_groups`, `group_members`, `group_posts`, `group_comments`, and `announcement_views`.
   - **Guarantees 100% preservation of all existing user records, password hashes, historical exchanges, sessions, and messages.**
