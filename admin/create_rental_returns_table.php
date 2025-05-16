<?php
require_once '../config/database.php';

try {
    // Create rental_returns table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rental_returns (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_id INT NOT NULL,
            user_id INT NOT NULL,
            book_id INT NOT NULL,
            return_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            days_rented INT NOT NULL,
            total_rent_amount DECIMAL(10,2) NOT NULL,
            deposit_returned DECIMAL(10,2) NOT NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (book_id) REFERENCES books(id)
        )
    ");

    echo "Rental returns table created successfully!";
} catch (PDOException $e) {
    echo "Error creating table: " . $e->getMessage();
}
?> 