-- ============================================
-- Library Management System - Database Schema
-- ============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS library_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_management;

-- ============================================
-- Users Table
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    profile_photo MEDIUMBLOB DEFAULT NULL,
    profile_photo_type VARCHAR(50) DEFAULT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Books Table
-- ============================================
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(100) NOT NULL,
    publisher VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    isbn VARCHAR(20) DEFAULT NULL,
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    pdf_file MEDIUMBLOB DEFAULT NULL,
    pdf_file_type VARCHAR(50) DEFAULT NULL,
    cover_image MEDIUMBLOB DEFAULT NULL,
    cover_image_type VARCHAR(50) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    publication_year INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_title (title),
    INDEX idx_author (author),
    INDEX idx_category (category),
    INDEX idx_availability (available_copies)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Borrow Records Table
-- ============================================
CREATE TABLE IF NOT EXISTS borrow_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE DEFAULT NULL,
    status ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
    fine_amount DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_book_id (book_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Insert Default Admin User
-- Password: admin123 (hashed)
-- ============================================
INSERT INTO users (name, email, phone, password, role) VALUES
('Admin User', 'admin@library.com', '1234567890', '$2y$12$Q9PgGAr9Ypz5iK6a7UEms.K0.kjHtlDoFVuKUTzaXuftLOskbtSrq', 'admin');

-- ============================================
-- Insert Sample Books
-- ============================================
INSERT INTO books (title, author, publisher, category, isbn, total_copies, available_copies, description, publication_year) VALUES
('The Great Gatsby', 'F. Scott Fitzgerald', 'Scribner', 'Fiction', '978-0743273565', 3, 3, 'A classic American novel set in the Jazz Age', 1925),
('To Kill a Mockingbird', 'Harper Lee', 'J.B. Lippincott & Co.', 'Fiction', '978-0061120084', 2, 2, 'A gripping tale of racial injustice and childhood innocence', 1960),
('1984', 'George Orwell', 'Secker & Warburg', 'Science Fiction', '978-0451524935', 4, 4, 'A dystopian social science fiction novel', 1949),
('Pride and Prejudice', 'Jane Austen', 'T. Egerton', 'Romance', '978-0141439518', 2, 2, 'A romantic novel of manners', 1813),
('The Catcher in the Rye', 'J.D. Salinger', 'Little, Brown and Company', 'Fiction', '978-0316769174', 3, 3, 'A story about teenage rebellion and angst', 1951),
('Harry Potter and the Philosophers Stone', 'J.K. Rowling', 'Bloomsbury', 'Fantasy', '978-0747532699', 5, 5, 'The first book in the Harry Potter series', 1997),
('The Hobbit', 'J.R.R. Tolkien', 'George Allen & Unwin', 'Fantasy', '978-0547928227', 3, 3, 'A fantasy novel and childrens book', 1937),
('Introduction to Algorithms', 'Thomas H. Cormen', 'MIT Press', 'Computer Science', '978-0262033848', 2, 2, 'Comprehensive textbook on algorithms', 2009),
('Clean Code', 'Robert C. Martin', 'Prentice Hall', 'Computer Science', '978-0132350884', 3, 3, 'A handbook of agile software craftsmanship', 2008),
('The Art of War', 'Sun Tzu', 'Various', 'Philosophy', '978-1599869773', 2, 2, 'Ancient Chinese military treatise', 2000);

-- ============================================
-- Views for Easy Querying
-- ============================================

-- View for active borrows with user and book details
CREATE OR REPLACE VIEW active_borrows AS
SELECT 
    br.id,
    br.user_id,
    u.name AS user_name,
    u.email AS user_email,
    br.book_id,
    b.title AS book_title,
    b.author AS book_author,
    br.borrow_date,
    br.due_date,
    br.status,
    br.fine_amount,
    DATEDIFF(CURDATE(), br.due_date) AS days_overdue
FROM borrow_records br
JOIN users u ON br.user_id = u.id
JOIN books b ON br.book_id = b.id
WHERE br.status IN ('borrowed', 'overdue');

-- View for book statistics
CREATE OR REPLACE VIEW book_statistics AS
SELECT 
    b.id,
    b.title,
    b.author,
    b.total_copies,
    b.available_copies,
    (b.total_copies - b.available_copies) AS borrowed_copies,
    COUNT(br.id) AS total_borrows
FROM books b
LEFT JOIN borrow_records br ON b.id = br.book_id
GROUP BY b.id;

