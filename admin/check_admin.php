<?php
require_once '../config/database.php';

try {
    // Check for admin user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'admin'");
    $stmt->execute();
    $admin_users = $stmt->fetchAll();
    
    if (count($admin_users) > 0) {
        echo "Admin users found in database:<br>";
        foreach ($admin_users as $admin) {
            echo "Username: " . htmlspecialchars($admin['username']) . "<br>";
            echo "Email: " . htmlspecialchars($admin['email']) . "<br>";
            echo "Password hash: " . htmlspecialchars($admin['password']) . "<br>";
            echo "Created at: " . htmlspecialchars($admin['created_at']) . "<br><br>";
        }
    } else {
        echo "No admin users found in the database.<br>";
        echo "Please run create_admin.php to create an admin user.";
    }
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?> 