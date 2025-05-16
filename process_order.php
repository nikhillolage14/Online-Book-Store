<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $shipping_address = $_POST['shipping_address'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = $_POST['transaction_id'] ?? null;
    $payment_id = $_POST['payment_id'] ?? null;
    $cart_items = json_decode($_POST['cart_items'], true) ?? [];
    $is_rental = $_POST['is_rental'] === 'true';

    if (empty($cart_items)) {
        $_SESSION['error'] = "No items in cart!";
        header('Location: cart.php');
        exit();
    }

    try {
        $pdo->beginTransaction();

        // Calculate total amount
        $total_amount = 0;
        $deposit_amount = 0;
        foreach ($cart_items as $item) {
            $stmt = $pdo->prepare("SELECT price, rent_price FROM books WHERE id = ?");
            $stmt->execute([$item['book_id']]);
            $book = $stmt->fetch();
            
            if ($is_rental) {
                $total_amount += $book['rent_price'] * $item['quantity'];
                $deposit_amount += $book['price'] * $item['quantity']; // Full price as deposit
            } else {
                $total_amount += $book['price'] * $item['quantity'];
            }
        }

        // Create order
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                user_id, total_amount, shipping_address, 
                payment_method, transaction_id, payment_id,
                deposit_amount, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id, $total_amount, $shipping_address,
            $payment_method, $transaction_id, $payment_id,
            $deposit_amount, 'pending'
        ]);
        $order_id = $pdo->lastInsertId();

        // Create order items
        $stmt = $pdo->prepare("
            INSERT INTO order_items (
                order_id, book_id, quantity, price, type
            ) VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($cart_items as $item) {
            $stmt = $pdo->prepare("SELECT price, rent_price FROM books WHERE id = ?");
            $stmt->execute([$item['book_id']]);
            $book = $stmt->fetch();

            $stmt = $pdo->prepare("
                INSERT INTO order_items (
                    order_id, book_id, quantity, price, type
                ) VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $order_id,
                $item['book_id'],
                $item['quantity'],
                $is_rental ? $book['rent_price'] : $book['price'],
                $is_rental ? 'rental' : 'purchase'
            ]);

            // Update book stock
            $update_stock = $pdo->prepare("
                UPDATE books 
                SET stock = stock - ? 
                WHERE id = ?
            ");
            $update_stock->execute([$item['quantity'], $item['book_id']]);
        }

        // Clear cart
        $clear_cart = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $clear_cart->execute([$user_id]);

        $pdo->commit();
        $_SESSION['success'] = "Order placed successfully!";
        header('Location: orders.php');
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error placing order: " . $e->getMessage();
        header('Location: cart.php');
        exit();
    }
} else {
    header('Location: cart.php');
    exit();
} 