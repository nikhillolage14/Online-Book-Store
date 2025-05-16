<?php
session_start();
require_once '../config/database.php';

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    die("Unauthorized access");
}

try {
    // Check if return_requests table exists
    $table_check = $pdo->query("SHOW TABLES LIKE 'return_requests'");
    if ($table_check->rowCount() == 0) {
        // If table doesn't exist, create it directly without transaction
        $pdo->exec("CREATE TABLE return_requests (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo "Return requests table has been created successfully.";
        exit();
    }

    // If table exists, start transaction for backup and update
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
    }

    // Create backup table
    $pdo->exec("CREATE TABLE IF NOT EXISTS return_requests_backup LIKE return_requests");
    $pdo->exec("INSERT INTO return_requests_backup SELECT * FROM return_requests");

    // Drop the existing table
    $pdo->exec("DROP TABLE IF EXISTS return_requests");

    // Create the table with updated structure
    $pdo->exec("CREATE TABLE return_requests (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Restore data from backup
    $pdo->exec("INSERT INTO return_requests SELECT * FROM return_requests_backup");

    // Drop backup table
    $pdo->exec("DROP TABLE IF EXISTS return_requests_backup");

    // Commit the transaction
    if ($pdo->inTransaction()) {
        $pdo->commit();
    }
    echo "Return requests table structure has been successfully updated.";
} catch (PDOException $e) {
    // Only rollback if we're in a transaction
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "Error: " . $e->getMessage();
    error_log("Database error: " . $e->getMessage());
}
?> 