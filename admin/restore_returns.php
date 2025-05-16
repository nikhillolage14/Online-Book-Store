<?php
require_once '../config/database.php';

try {
    // Select the database
    $pdo->exec("USE online_bookstore");
    
    // First, check if we have any rental orders that need return requests
    $stmt = $pdo->query("
        SELECT o.id as order_id, o.user_id, oi.book_id, oi.rental_days
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        WHERE oi.type = 'rental' 
        AND o.status != 'returned'
        AND NOT EXISTS (
            SELECT 1 FROM return_requests rr 
            WHERE rr.order_id = o.id
        )
    ");
    
    $orders = $stmt->fetchAll();
    
    if (!empty($orders)) {
        foreach ($orders as $order) {
            // Create return request for each rental order
            $stmt = $pdo->prepare("
                INSERT INTO return_requests 
                (order_id, user_id, book_id, return_reason, status, created_at) 
                VALUES (?, ?, ?, 'Automatic return request', 'pending', NOW())
            ");
            $stmt->execute([
                $order['order_id'],
                $order['user_id'],
                $order['book_id']
            ]);
        }
        echo "Created " . count($orders) . " return requests.<br>";
    } else {
        echo "No new return requests needed.<br>";
    }
    
    // Show current return requests
    $stmt = $pdo->query("
        SELECT rr.*, o.id as order_id, u.username, b.title as book_title
        FROM return_requests rr
        JOIN orders o ON rr.order_id = o.id
        JOIN users u ON rr.user_id = u.id
        JOIN books b ON rr.book_id = b.id
        ORDER BY rr.created_at DESC
    ");
    
    $return_requests = $stmt->fetchAll();
    
    echo "<h3>Current Return Requests:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Order ID</th><th>User</th><th>Book</th><th>Status</th><th>Created At</th></tr>";
    
    foreach ($return_requests as $request) {
        echo "<tr>";
        echo "<td>" . $request['id'] . "</td>";
        echo "<td>" . $request['order_id'] . "</td>";
        echo "<td>" . $request['username'] . "</td>";
        echo "<td>" . $request['book_title'] . "</td>";
        echo "<td>" . $request['status'] . "</td>";
        echo "<td>" . $request['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 