<?php
require_once '../config/database.php';

try {
    // Check if books table exists first
    $stmt = $pdo->query("SHOW TABLES LIKE 'books'");
    if ($stmt->rowCount() == 0) {
        die("Error: Books table does not exist!");
    }

    // Check if deposit_amount column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM books LIKE 'deposit_amount'");
    if ($stmt->rowCount() == 0) {
        echo "Adding deposit_amount column...<br>";
        $pdo->exec("ALTER TABLE books ADD COLUMN deposit_amount DECIMAL(10,2) DEFAULT 0.00 AFTER category_id");
        echo "deposit_amount column added successfully.<br>";
    } else {
        echo "deposit_amount column already exists.<br>";
    }

    // Check if updated_at column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM books LIKE 'updated_at'");
    if ($stmt->rowCount() == 0) {
        echo "Adding updated_at column...<br>";
        $pdo->exec("ALTER TABLE books ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
        echo "updated_at column added successfully.<br>";
    } else {
        echo "updated_at column already exists.<br>";
    }

    echo "<br>Migration completed successfully!<br>";

    // Show final table structure
    echo "<br>Final table structure:<br>";
    $stmt = $pdo->query("DESCRIBE books");
    echo "<pre>";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
    echo "</pre>";

} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage());
}
?> 