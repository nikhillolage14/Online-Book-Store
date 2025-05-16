<?php
require_once '../config/database.php';

try {
    // Check if books table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'books'");
    if ($stmt->rowCount() == 0) {
        echo "Books table does not exist!<br>";
    } else {
        echo "Books table exists.<br>";
    }

    // Show current table structure
    echo "<br>Current table structure:<br>";
    $stmt = $pdo->query("DESCRIBE books");
    echo "<pre>";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
    echo "</pre>";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?> 