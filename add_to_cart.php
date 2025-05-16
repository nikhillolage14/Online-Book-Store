<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $book_id = $_POST['book_id'];
    $quantity = $_POST['quantity'];
    $is_rental = isset($_POST['is_rental']) ? 1 : 0;

    try {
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

        // Check if book is already in cart
        $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND book_id = ?");
        $stmt->execute([$user_id, $book_id]);
        $cart_item = $stmt->fetch();

        if ($cart_item) {
            // Update quantity if book is already in cart
            $new_quantity = $cart_item['quantity'] + $quantity;
            if ($new_quantity > $book['stock']) {
                throw new Exception("Not enough stock available");
            }
            
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, is_rental = ? WHERE id = ?");
            $stmt->execute([$new_quantity, $is_rental, $cart_item['id']]);
        } else {
            // Add new item to cart
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, book_id, quantity, is_rental) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $book_id, $quantity, $is_rental]);
        }

        $_SESSION['success'] = "Book added to cart successfully!";
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}

header('Location: cart.php');
exit(); 