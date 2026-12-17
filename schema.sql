-- =====================================================================
-- Library Management System - PostgreSQL schema + seed data
-- Apply with:  psql -U postgres -d library -f schema.sql
-- =====================================================================

-- Safety: drop existing objects so the file is re-runnable.
DROP TABLE IF EXISTS transactions CASCADE;
DROP TABLE IF EXISTS books CASCADE;
DROP TABLE IF EXISTS users CASCADE;
DROP TYPE IF EXISTS user_role CASCADE;
DROP TYPE IF EXISTS transaction_status CASCADE;

-- ---------------------------------------------------------------------
-- Enumerated types
-- ---------------------------------------------------------------------
CREATE TYPE user_role AS ENUM ('admin', 'member');
CREATE TYPE transaction_status AS ENUM ('issued', 'returned');

-- ---------------------------------------------------------------------
-- users
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            BIGSERIAL PRIMARY KEY,
    name          VARCHAR(120)  NOT NULL,
    email         VARCHAR(190)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    role          user_role     NOT NULL DEFAULT 'member',
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- books
-- ---------------------------------------------------------------------
CREATE TABLE books (
    id               BIGSERIAL PRIMARY KEY,
    title            VARCHAR(255) NOT NULL,
    author           VARCHAR(150) NOT NULL,
    isbn             VARCHAR(20)  NOT NULL UNIQUE,
    category         VARCHAR(80)  NOT NULL DEFAULT 'General',
    total_copies     INTEGER      NOT NULL CHECK (total_copies >= 0),
    available_copies INTEGER      NOT NULL CHECK (available_copies >= 0),
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT books_available_not_above_total CHECK (available_copies <= total_copies)
);

CREATE INDEX books_title_idx    ON books (title);
CREATE INDEX books_author_idx   ON books (author);
CREATE INDEX books_category_idx ON books (category);

-- ---------------------------------------------------------------------
-- transactions
-- ---------------------------------------------------------------------
CREATE TABLE transactions (
    id          BIGSERIAL PRIMARY KEY,
    book_id     BIGINT NOT NULL REFERENCES books (id) ON DELETE CASCADE,
    user_id     BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    issue_date  DATE   NOT NULL DEFAULT CURRENT_DATE,
    due_date    DATE   NOT NULL,
    return_date DATE,
    fine_amount NUMERIC(10,2) NOT NULL DEFAULT 0.00 CHECK (fine_amount >= 0),
    status      transaction_status NOT NULL DEFAULT 'issued',
    CONSTRAINT transactions_return_only_when_returned
        CHECK ( (status = 'returned' AND return_date IS NOT NULL)
             OR (status = 'issued'   AND return_date IS NULL) )
);

CREATE INDEX transactions_book_idx   ON transactions (book_id);
CREATE INDEX transactions_user_idx   ON transactions (user_id);
CREATE INDEX transactions_status_idx ON transactions (status);

-- =====================================================================
-- SEED DATA
-- Password hashes are placeholders ("pending-setup").
-- Run:  php setup.php   once after applying this file; it replaces the
-- placeholders with real bcrypt hashes (password_hash()).
--   admin@library.local / admin123
--   alice@example.com   / member123
--   bob@example.com     / member123
--   carol@example.com   / member123
-- =====================================================================

INSERT INTO users (name, email, password_hash, role) VALUES
    ('Library Admin', 'admin@library.local', 'pending-setup', 'admin'),
    ('Alice Johnson',  'alice@example.com',   'pending-setup', 'member'),
    ('Bob Smith',      'bob@example.com',     'pending-setup', 'member'),
    ('Carol Davis',    'carol@example.com',   'pending-setup', 'member');

-- available_copies below already account for the "issued" seed
-- transactions inserted further down.
INSERT INTO books (id, title, author, isbn, category, total_copies, available_copies) VALUES
    (1,  'Clean Code',                        'Robert C. Martin',   '9780132350884', 'Programming', 5, 4),
    (2,  'PHP Objects, Patterns and Practice','Matt Zandstra',      '9781484264453', 'Programming', 3, 3),
    (3,  'The Pragmatic Programmer',          'David Thomas',       '9780201616224', 'Programming', 4, 3),
    (4,  'Database System Concepts',          'Abraham Silberschatz','9780073523323','Databases',   3, 2),
    (5,  'PostgreSQL: Up and Running',        'Regina Obe',         '9781492072626', 'Databases',   2, 2),
    (6,  'Dune',                             'Frank Herbert',      '9780441172719', 'Fiction',     6, 5),
    (7,  'Nineteen Eighty-Four',             'George Orwell',      '9780451524935', 'Fiction',     4, 4),
    (8,  'A Brief History of Time',           'Stephen Hawking',    '9780553380163', 'Science',     3, 2),
    (9,  'Sapiens: A Brief History of Humankind','Yuval Noah Harari','9780062316097','History',     5, 5),
    (10, 'The Hobbit',                        'J. R. R. Tolkien',   '9780547928227', 'Fiction',     5, 4);

SELECT setval('books_id_seq', 10, true);

-- History: returned loans (one with a late fine).
INSERT INTO transactions (book_id, user_id, issue_date, due_date, return_date, fine_amount, status) VALUES
    (1, 2, CURRENT_DATE - 30, CURRENT_DATE - 16, CURRENT_DATE - 14, 10.00, 'returned'),
    (7, 3, CURRENT_DATE - 10, CURRENT_DATE + 4,  CURRENT_DATE - 9,   0.00,  'returned');

-- Currently issued loans (the third one is deliberately overdue).
INSERT INTO transactions (book_id, user_id, issue_date, due_date, status) VALUES
    (1,  3, CURRENT_DATE - 3,  CURRENT_DATE + 11, 'issued'),
    (3,  3, CURRENT_DATE - 5,  CURRENT_DATE + 9,  'issued'),
    (4,  2, CURRENT_DATE - 2,  CURRENT_DATE + 12, 'issued'),
    (6,  4, CURRENT_DATE - 6,  CURRENT_DATE + 8,  'issued'),
    (8,  2, CURRENT_DATE - 20, CURRENT_DATE - 6,  'issued'),  -- overdue
    (10, 4, CURRENT_DATE - 1,  CURRENT_DATE + 13, 'issued');
