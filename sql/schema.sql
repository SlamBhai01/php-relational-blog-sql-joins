CREATE DATABASE IF NOT EXISTS relational_blog_db;
USE relational_blog_db;

-- 1. Authors Table (Parent)
CREATE TABLE IF NOT EXISTS authors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    role VARCHAR(60) DEFAULT 'Contributor',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Posts Table (Child of authors)
CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    author_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    category VARCHAR(80) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_post_author FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE CASCADE
);

-- 3. Comments Table (Child of posts)
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    commenter_name VARCHAR(100) NOT NULL,
    comment_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comment_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- Seed Sample Data to Demonstrate INNER & LEFT JOINs
INSERT INTO authors (name, email, role) VALUES
('Abdul Rehman', 'rehman@barakahtech.com', 'Backend Engineer'),
('Sara Khan', 'sara@barakahtech.com', 'Database Architect');

INSERT INTO posts (author_id, title, category, content) VALUES
(1, 'Mastering MySQL INNER & LEFT JOINs', 'Database', 'Relational databases eliminate redundancy through normalization. Using LEFT JOIN allows us to fetch parent records like blog posts even when they have zero child comments, while INNER JOIN returns strictly matching records across tables.'),
(2, 'Database Normalization (1NF to 3NF) Explained', 'Architecture', 'Structuring tables into authors, posts, and comments with foreign key constraints ensures referential integrity and prevents update anomalies in high-traffic web applications.'),
(1, 'Why PDO Prepared Statements Matter in PHP', 'Security', 'Combining relational SQL queries with PDO prepared statements protects your backend from SQL injection while keeping complex multi-table queries clean and maintainable.');

INSERT INTO comments (post_id, commenter_name, comment_text) VALUES
(1, 'Ali Raza', 'Great explanation! The difference between INNER JOIN and LEFT JOIN is super clear now.'),
(1, 'Ayesha Tariq', 'Using GROUP BY with COUNT(c.id) instead of COUNT(*) is a really important detail for LEFT JOINs.'),
(2, 'Usman Ghani', 'Foreign keys with ON DELETE CASCADE save so much cleanup logic in PHP.');
-- Note: Post #3 intentionally has 0 comments so LEFT JOIN vs INNER JOIN behavior is clearly visible!