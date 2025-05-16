<?php
// Site Configuration
define('SITE_NAME', 'Online Bookstore');
define('SITE_URL', 'http://localhost/OBS');
define('ADMIN_EMAIL', 'admin@bookstore.com');

// Path Configuration
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ADMIN_PATH', ROOT_PATH . '/admin');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// Database Configuration
$host = 'localhost';
$dbname = 'online_bookstore';
$user = 'root';
$pass = '';
$dsn = "mysql:host=$host;dbname=$dbname";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Time Zone
date_default_timezone_set('UTC');

// Function to generate absolute URLs
function url($path = '') {
    // Remove any leading slashes
    $path = ltrim($path, '/');
    
    // If path starts with 'admin/', don't add any additional slashes
    if (strpos($path, 'admin/') === 0) {
        return rtrim(SITE_URL, '/') . '/' . $path;
    }
    
    // For all other paths, ensure proper formatting
    return rtrim(SITE_URL, '/') . '/' . $path;
}
?> 