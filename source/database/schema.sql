-- ============================================================
-- Library Book Manager — database setup
-- Import this file in phpMyAdmin (Import tab -> Go), or run:
--   mysql -u root < database/schema.sql
-- It creates the library_books database, the books table
-- and 8 sample books (5 available, 3 issued).
-- ============================================================

CREATE DATABASE IF NOT EXISTS library_books
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE library_books;

CREATE TABLE IF NOT EXISTS books (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(150) NOT NULL,
    author         VARCHAR(100) NOT NULL,
    isbn           VARCHAR(17)  NULL,               -- optional; NULL = no ISBN recorded
    category       VARCHAR(50)  NOT NULL,
    published_year SMALLINT UNSIGNED NOT NULL,
    status         ENUM('available', 'issued') NOT NULL DEFAULT 'available',
    issued_to      VARCHAR(100) NULL,               -- only when status = 'issued'
    due_date       DATE         NULL,               -- only when status = 'issued'
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                                ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_books_isbn (isbn)                 -- many NULLs allowed, no duplicate ISBNs
) ENGINE = InnoDB;

-- 8 sample books: real computer-science books from a BSCS
-- student's shelf. 5 are available; 3 are issued (one of
-- them, Python Crash Course, is already overdue).
INSERT INTO books (title, author, isbn, category, published_year, status, issued_to, due_date) VALUES
('Introduction to Computer Theory', 'Daniel I. A. Cohen',   '978-0471137726', 'Computer Science', 1996, 'available', NULL,          NULL),
('Database System Concepts',        'Abraham Silberschatz', '978-0073523323', 'Databases',        2020, 'issued',    'Ahmed Raza',  '2026-12-20'),
('Clean Code',                      'Robert C. Martin',     '978-0132350884', 'Programming',      2008, 'available', NULL,          NULL),
('Python Crash Course',             'Eric Matthes',         '978-1718502703', 'Programming',      2023, 'issued',    'Fatima Noor', '2026-12-10'),
('Eloquent JavaScript',             'Marijn Haverbeke',     '978-1593279509', 'Web Development',  2018, 'available', NULL,          NULL),
('Learning PHP, MySQL & JavaScript','Robin Nixon',          '978-1492093824', 'Web Development',  2021, 'available', NULL,          NULL),
('Operating System Concepts',       'Abraham Silberschatz', '978-1119800361', 'Computer Science', 2018, 'issued',    'Usman Ali',   '2026-12-28'),
('Introduction to Algorithms',      'Thomas H. Cormen',     '978-0262046305', 'Computer Science', 2022, 'available', NULL,          NULL);
