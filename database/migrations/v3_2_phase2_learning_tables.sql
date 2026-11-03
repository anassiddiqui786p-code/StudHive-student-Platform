-- ====================================================================
-- StudHive Migration v3.2: Phase 2 Learning Problems & Knowledge Sharing
-- Purpose: Add simple academic subjects catalog, learning problems,
--          problem responses, and knowledge contributions.
-- Safety: Additive only. Preserves all users, skills, and exchange history.
-- ====================================================================

-- 1. Subjects catalog table
CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed initial academic and programming subjects
INSERT IGNORE INTO subjects (name, description) VALUES
('Python Programming', 'Syntax, data structures, loops, functions, OOP, and scripting in Python.'),
('Web Development', 'HTML5, CSS3, JavaScript, DOM manipulation, responsive layouts, and modern web APIs.'),
('Data Structures & Algorithms', 'Arrays, linked lists, stacks, queues, trees, graphs, sorting, and Big-O notation.'),
('Database Systems (SQL)', 'Relational database modeling, SQL queries, normalization, indexing, and transactions.'),
('Java Programming', 'Object-oriented programming, classes, inheritance, interfaces, and Java collections.'),
('Computer Networks', 'OSI model, TCP/IP, routing, HTTP/HTTPS, DNS, and socket programming.'),
('Operating Systems', 'Processes, threads, CPU scheduling, memory management, and file systems.'),
('AI & Machine Learning', 'Fundamentals of artificial intelligence, machine learning workflows, and neural networks.'),
('Ai Automation', 'Workflows, automated tasks, and integration pipelines.');

-- 2. Learning Problems table (Feature A)
CREATE TABLE IF NOT EXISTS learning_problems (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    difficulty ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
    code_snippet TEXT NULL,
    resource_url VARCHAR(500) NULL,
    status ENUM('open', 'resolved') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_lp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_lp_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    INDEX idx_lp_user (user_id),
    INDEX idx_lp_subject (subject_id),
    INDEX idx_lp_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Problem Responses table (Feature A + Connected to Feature B)
CREATE TABLE IF NOT EXISTS problem_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    problem_id INT NOT NULL,
    user_id INT NOT NULL,
    response_text TEXT NOT NULL,
    code_snippet TEXT NULL,
    resource_url VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pr_problem FOREIGN KEY (problem_id) REFERENCES learning_problems(id) ON DELETE CASCADE,
    CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_pr_problem (problem_id),
    INDEX idx_pr_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Knowledge Contributions table (Feature B)
CREATE TABLE IF NOT EXISTS contributions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    code_snippet TEXT NULL,
    resource_url VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contrib_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_contrib_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    INDEX idx_contrib_user (user_id),
    INDEX idx_contrib_subject (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
