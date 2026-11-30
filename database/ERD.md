erDiagram
    CATEGORIES ||--o{ BOOKS : "contains"
    BOOKS ||--o{ STOCK_TRANSACTIONS : "has"
    USERS ||--o{ STOCK_TRANSACTIONS : "records"

    CATEGORIES {
        INT category_id PK
        VARCHAR category_name UK
        TIMESTAMP created_at
    }

    BOOKS {
        INT book_id PK
        VARCHAR title
        VARCHAR author
        VARCHAR isbn UK
        INT category_id FK
        DECIMAL price
        INT stock_quantity
        INT minimum_stock
        TINYINT is_low_stock
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    STOCK_TRANSACTIONS {
        INT transaction_id PK
        INT book_id FK
        INT user_id FK
        ENUM transaction_type
        INT quantity
        DECIMAL unit_price
        VARCHAR note
        TIMESTAMP transaction_date
    }

    USERS {
        INT user_id PK
        VARCHAR full_name
        VARCHAR username UK
        VARCHAR password_hash
        ENUM role
        TIMESTAMP created_at
    }
