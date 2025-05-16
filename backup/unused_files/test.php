<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>PHP Configuration Test</h1>";

// Test PHP version
echo "<h2>PHP Version: " . phpversion() . "</h2>";

// Test database connection
echo "<h2>Database Connection Test</h2>";
try {
    require_once 'config/database.php';
    echo "<p style='color: green;'>Database connection successful!</p>";
    
    // Test if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>Users table exists!</p>";
    } else {
        echo "<p style='color: red;'>Users table does not exist!</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

// Test session
echo "<h2>Session Test</h2>";
session_start();
$_SESSION['test'] = 'Session is working!';
echo "<p>Session test value: " . $_SESSION['test'] . "</p>";

// Test file permissions
echo "<h2>File Permissions Test</h2>";
$test_file = 'test_write.txt';
if (file_put_contents($test_file, 'Test write permission')) {
    echo "<p style='color: green;'>Write permission granted!</p>";
    unlink($test_file);
} else {
    echo "<p style='color: red;'>Write permission denied!</p>";
}

// Display PHP info
echo "<h2>PHP Configuration</h2>";
echo "<pre>";
print_r([
    'display_errors' => ini_get('display_errors'),
    'error_reporting' => error_reporting(),
    'session.save_path' => ini_get('session.save_path'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'memory_limit' => ini_get('memory_limit')
]);
echo "</pre>";
?> 