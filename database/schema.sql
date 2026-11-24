CREATE DATABASE IF NOT EXISTS bookshop_inventory
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bookshop_inventory;

DROP TABLE IF EXISTS stock_transactions;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE books (
    book_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NULL,
    isbn VARCHAR(20) NULL UNIQUE,
    category_id INT UNSIGNED NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock_quantity INT NOT NULL DEFAULT 0,
    minimum_stock INT NOT NULL DEFAULT 5,
    is_low_stock TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_books_stock_nonneg CHECK (stock_quantity >= 0),
    CONSTRAINT chk_books_min_nonneg CHECK (minimum_stock >= 0),
    CONSTRAINT chk_books_price_nonneg CHECK (price >= 0),
    CONSTRAINT chk_books_low_stock CHECK (is_low_stock IN (0, 1)),
    CONSTRAINT fk_books_category
        FOREIGN KEY (category_id) REFERENCES categories (category_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE stock_transactions (
    transaction_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    book_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    transaction_type ENUM('stock_in', 'stock_out') NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10,2) NULL,
    note VARCHAR(255) NULL,
    transaction_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_tx_quantity_pos CHECK (quantity > 0),
    CONSTRAINT chk_tx_unit_price_nonneg CHECK (unit_price IS NULL OR unit_price >= 0),
    CONSTRAINT fk_tx_book
        FOREIGN KEY (book_id) REFERENCES books (book_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_tx_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE INDEX idx_tx_date ON stock_transactions (transaction_date);
CREATE INDEX idx_tx_book ON stock_transactions (book_id);
CREATE INDEX idx_books_stock ON books (stock_quantity, minimum_stock);
CREATE INDEX idx_books_low_stock ON books (is_low_stock);