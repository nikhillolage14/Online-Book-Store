<?php
require_once '../config/database.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Select the database
    $pdo->exec("USE online_bookstore");
    
    // Drop and recreate return_requests table
    $pdo->exec("DROP TABLE IF EXISTS return_requests");
    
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
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    
    echo "Return requests table has been recreated successfully.<br>";
    
    // Verify table structure
    $columns = $pdo->query("SHOW COLUMNS FROM return_requests")->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>Table Structure:</h3>";
    echo "<pre>";
    print_r($columns);
    echo "</pre>";
    
    // Check for any existing data
    $count = $pdo->query("SELECT COUNT(*) FROM return_requests")->fetchColumn();
    echo "Number of records in return_requests table: " . $count . "<br>";
    
    if ($count > 0) {
        $records = $pdo->query("SELECT * FROM return_requests")->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Existing Records:</h3>";
        echo "<pre>";
        print_r($records);
        echo "</pre>";
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    echo "<br>Full error details: <pre>" . print_r($e, true) . "</pre>";
}
?> 