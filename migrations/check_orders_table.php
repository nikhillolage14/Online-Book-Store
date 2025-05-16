<?php
require_once '../config/database.php';

try {
    // Check if orders table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'orders'");
    if ($stmt->rowCount() == 0) {
        echo "Orders table does not exist!<br>";
    } else {
        echo "Orders table exists.<br>";
    }

    // Show current table structure
    echo "<br>Current orders table structure:<br>";
    $stmt = $pdo->query("DESCRIBE orders");
    echo "<pre>";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
    echo "</pre>";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?> 