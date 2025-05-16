<?php
session_start();
require_once 'config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Get data from either JSON or POST
$data = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['quantity']) && is_array($_POST['quantity'])) {
        $data = $_POST['quantity'];
    } else {
        $json_data = json_decode(file_get_contents('php://input'), true);
        if ($json_data) {
            $data = $json_data;
        }
    }
}

// Debug log
error_log("Received data: " . print_r($data, true));

if (empty($data)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit();
}

try {
    $pdo->beginTransaction();

    foreach ($data as $book_id => $quantity) {
        // Debug log
        error_log("Processing book_id: $book_id, quantity: $quantity");

        // Validate quantity
        $quantity = (int)$quantity;
        if ($quantity < 1) {
            throw new Exception("Invalid quantity");
        }

        // Check if book exists and has enough stock
        $stmt = $pdo->prepare("SELECT stock FROM books WHERE id = ?");
        $stmt->execute([$book_id]);
        $book = $stmt->fetch();

        if (!$book) {
            throw new Exception("Book not found");
        }

        if ($book['stock'] < $quantity) {
            throw new Exception("Not enough stock available");
        }

        // Update cart quantity
        $stmt = $pdo->prepare("
            UPDATE cart 
            SET quantity = ? 
            WHERE user_id = ? AND book_id = ?
        ");
        
        $result = $stmt->execute([$quantity, $_SESSION['user_id'], $book_id]);
        
        // Debug log
        error_log("Update result: " . ($result ? "success" : "failed"));
        if (!$result) {
            error_log("SQL Error: " . print_r($stmt->errorInfo(), true));
        }
    }

    $pdo->commit();
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Error in update_cart.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 