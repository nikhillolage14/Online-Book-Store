<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Add contact_number column to orders table
    $sql = "ALTER TABLE orders ADD COLUMN contact_number VARCHAR(20) AFTER shipping_address";
    $pdo->exec($sql);
    echo "Successfully added contact_number column to orders table\n";
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
} 