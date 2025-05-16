```mermaid
erDiagram
    %% Styling
    classDef default fill:#f9f9f9,stroke:#333,stroke-width:2px;
    classDef primary fill:#e1f5fe,stroke:#01579b,stroke-width:2px;
    classDef secondary fill:#f3e5f5,stroke:#4a148c,stroke-width:2px;

    %% Entities and Relationships
    Users ||--o{ Orders : "places"
    Users ||--o{ Cart : "has"
    Users ||--o{ BankDetails : "owns"
    Categories ||--o{ Books : "contains"
    Orders ||--o{ OrderItems : "contains"
    Books ||--o{ OrderItems : "included_in"
    Books ||--o{ Cart : "added_to"

    %% Entity Definitions with Styling
    Users {
        int id PK "Primary Key"
        string username "Unique"
        string email "Unique"
        string password "Encrypted"
        enum role "user/admin"
        timestamp created_at
    }

    Books {
        int id PK "Primary Key"
        string title
        string author
        text description
        decimal price
        decimal rent_price
        int stock
        boolean is_rental
        string image
        int category_id FK "Foreign Key"
        timestamp created_at
    }

    Categories {
        int id PK "Primary Key"
        string name
        text description
        timestamp created_at
    }

    Orders {
        int id PK "Primary Key"
        int user_id FK "Foreign Key"
        decimal total_amount
        enum status "pending/processing/shipped/delivered/cancelled/paid"
        text shipping_address
        enum payment_method "card/upi/cash"
        timestamp created_at
    }

    OrderItems {
        int id PK "Primary Key"
        int order_id FK "Foreign Key"
        int book_id FK "Foreign Key"
        int quantity
        decimal price
        enum type "purchase/rental"
        int rental_days
        timestamp created_at
    }

    Cart {
        int id PK "Primary Key"
        int user_id FK "Foreign Key"
        int book_id FK "Foreign Key"
        int quantity
        enum type "purchase/rental"
        int rental_days
        timestamp created_at
    }

    BankDetails {
        int id PK "Primary Key"
        int user_id FK "Foreign Key"
        string card_number "Encrypted"
        date expiry_date
        string cvv "Encrypted"
        string card_holder_name
        timestamp created_at
    }

    %% Apply Styling
    class Users,Books primary;
    class Orders,OrderItems,Cart secondary;
``` 