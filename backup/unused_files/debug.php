<?php
// Basic PHP test
echo "Step 1: PHP is working<br>";

// Test database connection
try {
    $host = 'localhost';
    $username = 'root';
    $password = '';
    
    echo "Step 2: Attempting database connection<br>";
    $pdo = new PDO("mysql:host=$host", $username, $password);
    echo "Step 3: Database connection successful<br>";
    
    // Test database creation
    echo "Step 4: Checking database<br>";
    $dbname = 'online_bookstore';
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    echo "Step 5: Database checked/created<br>";
    
    // Switch to database
    $pdo->exec("USE `$dbname`");
    echo "Step 6: Using database<br>";
    
    // Test table creation
    echo "Step 7: Checking users table<br>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('user', 'admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Step 8: Users table checked/created<br>";
    
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Test session
echo "Step 9: Testing session<br>";
session_start();
$_SESSION['test'] = 'test';
echo "Step 10: Session test complete<br>";

// Final message
echo "All tests completed successfully!";
?> 