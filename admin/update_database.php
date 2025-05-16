<?php
require_once '../config/database.php';

try {
    // Select the database
    $pdo->exec("USE online_bookstore");
    
    // Check if table exists
    $tableExists = $pdo->query("SHOW TABLES LIKE 'return_requests'")->rowCount() > 0;
    
    if (!$tableExists) {
        // Create return_requests table
        $pdo->exec("
            CREATE TABLE return_requests (
                id INT PRIMARY KEY AUTO_INCREMENT,
                order_id INT NOT NULL,
                user_id INT NOT NULL,
                book_id INT NOT NULL,
                return_reason TEXT,
                status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (order_id) REFERENCES orders(id),
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (book_id) REFERENCES books(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        echo "Return requests table created successfully!<br>";
    } else {
        echo "Return requests table already exists.<br>";
    }

    // Add status column to orders if not exists
    $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'pending'");
    
    // Update existing orders
    $pdo->exec("UPDATE orders SET status = 'pending' WHERE status IS NULL");
    
    echo "Database updated successfully!";
} catch(PDOException $e) {
    echo "Error updating database: " . $e->getMessage();
    // Print the full error for debugging
    echo "<br>Full error details: <pre>" . print_r($e, true) . "</pre>";
} 