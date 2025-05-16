<?php
require_once 'config/database.php';

try {
    // Create rental_returns table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rental_returns (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_id INT NOT NULL,
            user_id INT NOT NULL,
            book_id INT NOT NULL,
            return_date DATETIME NOT NULL,
            days_rented INT NOT NULL,
            total_rent_amount DECIMAL(10,2) NOT NULL,
            deposit_returned DECIMAL(10,2) NOT NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            admin_note TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (book_id) REFERENCES books(id)
        )
    ");

    // Add admin_note column if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE rental_returns ADD COLUMN admin_note TEXT");
    } catch(PDOException $e) {
        if ($e->getCode() != '42S21') { // Ignore if column already exists
            throw $e;
        }
    }

    // Create rental_purchases table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rental_purchases (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_id INT NOT NULL,
            account_number VARCHAR(50) NOT NULL,
            ifsc_code VARCHAR(20) NOT NULL,
            bank_name VARCHAR(100) NOT NULL,
            account_holder VARCHAR(100) NOT NULL,
            purchase_amount DECIMAL(10,2) NOT NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id)
        )
    ");

    // Add deposit_amount column to orders table if it doesn't exist
    $pdo->exec("
        ALTER TABLE orders 
        ADD COLUMN IF NOT EXISTS deposit_amount DECIMAL(10,2) DEFAULT 0.00
    ");

    echo "Database tables created successfully!";
} catch (PDOException $e) {
    echo "Error creating tables: " . $e->getMessage();
}
?> 