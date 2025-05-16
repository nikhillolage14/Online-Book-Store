<?php
require_once '../config/database.php';

try {
    // Check if table exists
    $tableExists = $pdo->query("SHOW TABLES LIKE 'rental_returns'")->rowCount() > 0;
    echo "Table exists: " . ($tableExists ? "Yes" : "No") . "<br>";

    if ($tableExists) {
        // Get table structure
        echo "<h3>Table Structure:</h3>";
        $columns = $pdo->query("SHOW COLUMNS FROM rental_returns")->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>";
        print_r($columns);
        echo "</pre>";

        // Get all records
        echo "<h3>All Records:</h3>";
        $records = $pdo->query("
            SELECT rr.*, o.id as order_id, u.username, b.title as book_title
            FROM rental_returns rr
            JOIN orders o ON rr.order_id = o.id
            JOIN users u ON rr.user_id = u.id
            JOIN books b ON rr.book_id = b.id
        ")->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($records)) {
            echo "No records found in rental_returns table<br>";
        } else {
            echo "<pre>";
            print_r($records);
            echo "</pre>";
        }
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 