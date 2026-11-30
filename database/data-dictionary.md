# Bookshop Inventory System - Data Dictionary

Owner: Neo Penaflor (Data Admin)
Database: `bookshop_inventory` (MySQL / MariaDB, InnoDB, utf8mb4)

Naming follows the group rules: snake_case for tables, columns and constraints.

---

## users

Staff and admin accounts. Used by login, register and session checks.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| user_id | INT UNSIGNED | No | auto | PK | Unique user ID. Stored in `$_SESSION['user_id']` |
| full_name | VARCHAR(100) | No | | | Display name. Stored in `$_SESSION['full_name']` |
| username | VARCHAR(50) | No | | UK | Login name. Stored in `$_SESSION['username']` |
| password_hash | VARCHAR(255) | No | | | Hashed password (never plain text) |
| role | ENUM('admin','staff') | No | 'staff' | | Access level. Stored in `$_SESSION['role']` |
| created_at | TIMESTAMP | No | CURRENT_TIMESTAMP | | Account creation time |

## categories

Book categories.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| category_id | INT UNSIGNED | No | auto | PK | Unique category ID |
| category_name | VARCHAR(100) | No | | UK | Category name, must be unique |
| created_at | TIMESTAMP | No | CURRENT_TIMESTAMP | | Creation time |

## books

Book catalog and current stock level.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| book_id | INT UNSIGNED | No | auto | PK | Unique book ID |
| title | VARCHAR(200) | No | | | Book title |
| author | VARCHAR(150) | Yes | NULL | | Author name |
| isbn | VARCHAR(20) | Yes | NULL | UK | ISBN, unique when provided |
| category_id | INT UNSIGNED | No | | FK | References `categories.category_id` |
| price | DECIMAL(10,2) | No | 0.00 | | Selling price, must be 0 or more |
| stock_quantity | INT | No | 0 | | Current units on hand, must be 0 or more |
| minimum_stock | INT | No | 5 | | Low-stock threshold. Low when `stock_quantity <= minimum_stock` |
| is_low_stock | TINYINT(1) | No | 0 | | Flag set to 1 when `stock_quantity <= minimum_stock`, otherwise 0. Must be kept in sync by the stock triggers |
| created_at | TIMESTAMP | No | CURRENT_TIMESTAMP | | Creation time |
| updated_at | TIMESTAMP | No | CURRENT_TIMESTAMP | | Last change time (auto-updated) |

## stock_transactions

Every stock in or stock out movement. Used by transaction history and the dashboard.

| Column | Type | Null | Default | Key | Description |
|---|---|---|---|---|---|
| transaction_id | INT UNSIGNED | No | auto | PK | Unique transaction ID |
| book_id | INT UNSIGNED | No | | FK | References `books.book_id` |
| user_id | INT UNSIGNED | No | | FK | References `users.user_id`, the staff member who made the change |
| transaction_type | ENUM('stock_in','stock_out') | No | | | Direction of the movement |
| quantity | INT UNSIGNED | No | | | Units moved, must be greater than 0 |
| unit_price | DECIMAL(10,2) | Yes | NULL | | Price per unit at the time of the movement, kept so history stays accurate if `books.price` changes |
| note | VARCHAR(255) | Yes | NULL | | Optional remarks |
| transaction_date | TIMESTAMP | No | CURRENT_TIMESTAMP | | When the movement happened |

---

## Constraints summary

| Table | Constraint | Rule |
|---|---|---|
| users | role | Only `admin` or `staff` |
| books | chk_books_stock_nonneg | `stock_quantity >= 0` |
| books | chk_books_min_nonneg | `minimum_stock >= 0` |
| books | chk_books_price_nonneg | `price >= 0` |
| books | chk_books_low_stock | `is_low_stock` is 0 or 1 |
| books | fk_books_category | Cannot delete a category that has books |
| stock_transactions | chk_tx_quantity_pos | `quantity > 0` |
| stock_transactions | chk_tx_unit_price_nonneg | `unit_price` is empty or 0 and above |
| stock_transactions | fk_tx_book | Cannot delete a book that has transactions |
| stock_transactions | fk_tx_user | Cannot delete a user who has transactions |

## Indexes

| Index | Table | Columns | Reason |
|---|---|---|---|
| idx_tx_date | stock_transactions | transaction_date | Dashboard recent list, history sorting |
| idx_tx_book | stock_transactions | book_id | Per-book history |
| idx_books_stock | books | stock_quantity, minimum_stock | Low-stock view |
| idx_books_low_stock | books | is_low_stock | Fast low-stock badge count |

## Notes for other team members

- Import `database/schema.sql` first. Views, procedures and triggers depend on these tables.
- Views (`v_low_stock_books`, `v_dashboard_summary`, `v_stock_by_category`, `v_recent_transactions`) are Jersha's files, not part of this schema.
- Demo accounts are created by Benedict through the register/login flow, not in this schema.
- `books.is_low_stock` is a stored copy of the low-stock rule. Jersha's triggers must set it on every insert and update to `books`, or it will drift from `stock_quantity` and `minimum_stock`.
- Stock must be changed through `stock_transactions` and the stock procedures, so the history stays accurate.
