<?php
require_once '../config/database.php';

// Admin credentials
$admin_username = 'admin';
$admin_password = 'admin123'; // Change this to a secure password
$admin_email = 'admin@bookstore.com';

// Hash the password
$hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);

try {
    // Check if admin user already exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin'");
    $stmt->execute([$admin_username]);
    
    if ($stmt->rowCount() == 0) {
        // Create admin user
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$admin_username, $admin_email, $hashed_password]);
        echo "Admin user created successfully!<br>";
        echo "Username: " . $admin_username . "<br>";
        echo "Password: " . $admin_password . "<br>";
    } else {
        echo "Admin user already exists!";
    }
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?> 