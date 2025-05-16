<?php
require_once '../config/database.php';

try {
    // Check table structure
    $stmt = $pdo->query("DESCRIBE rental_returns");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Rental Returns Table Structure:\n";
    foreach ($columns as $column) {
        echo "Column: " . $column['Field'] . "\n";
        echo "Type: " . $column['Type'] . "\n";
        echo "Null: " . $column['Null'] . "\n";
        echo "Default: " . $column['Default'] . "\n";
        echo "Extra: " . $column['Extra'] . "\n\n";
    }
} catch (PDOException $e) {
    echo "Error checking table structure: " . $e->getMessage();
}
?> 