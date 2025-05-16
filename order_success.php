<?php
session_start();
require_once 'config/database.php';

// Check if order ID is provided
if (!isset($_GET['id'])) {
    header('Location: books.php');
    exit();
}

$order_id = $_GET['id'];

try {
    // Get order details
    $stmt = $pdo->prepare("
        SELECT o.*, 
               oi.type,
               oi.rental_days,
               oi.price,
               oi.quantity,
               b.price as book_price
        FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id
        JOIN books b ON oi.book_id = b.id
        WHERE o.id = ? AND o.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch();

    if (!$order) {
        header('Location: books.php');
        exit();
    }

    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, b.title, b.price as book_price
        FROM order_items oi 
        JOIN books b ON oi.book_id = b.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();

    // Calculate rental costs
    $rental_cost = 0;
    $security_deposit = 0;
    if ($items[0]['type'] === 'rental') {
        $rental_cost = $items[0]['price'] * $items[0]['rental_days'] * $items[0]['quantity'];
        $security_deposit = $items[0]['book_price'] * $items[0]['quantity'];
    }

} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<div class="container mt-4">
    <div class="card">
        <div class="card-header bg-success text-white">
            <h4 class="mb-0">Order Confirmed</h4>
        </div>
        <div class="card-body">
            <div class="alert alert-success">
                <h5>Thank you for your order!</h5>
                <p>Your order has been successfully placed. Order ID: #<?php echo $order_id; ?></p>
                <?php if ($order['payment_method'] === 'cash'): ?>
                    <div class="cash-delivery-info">
                        <i class="fas fa-truck"></i>
                        <p>Your order will be delivered to:</p>
                        <p class="delivery-address"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        <p class="delivery-contact">Contact: <?php echo htmlspecialchars($order['contact_number']); ?></p>
                        <p class="delivery-note">Please keep the exact amount ready for payment on delivery.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h5>Order Details</h5>
                    <p><strong>Order Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                    <?php if ($items[0]['type'] === 'rental'): ?>
                        <p><strong>Rent per Day:</strong> ₹<?php echo number_format($items[0]['price'], 2); ?></p>
                        <p><strong>Duration:</strong> <?php echo $items[0]['rental_days']; ?> days</p>
                        <p><strong>Rental Cost:</strong> ₹<?php echo number_format($rental_cost, 2); ?></p>
                        <p><strong>Security Deposit:</strong> ₹<?php echo number_format($security_deposit, 2); ?></p>
                        <p><strong>Total Amount:</strong> ₹<?php echo number_format($rental_cost + $security_deposit, 2); ?></p>
                    <?php else: ?>
                        <p><strong>Total Amount:</strong> ₹<?php echo number_format($order['total_amount'] ?? 0, 2); ?></p>
                    <?php endif; ?>
                    <p><strong>Status:</strong> <span class="badge bg-success"><?php echo ucfirst($order['status']); ?></span></p>
                </div>
            </div>

            <div class="mt-4">
                <h5>Order Items</h5>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Type</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['title']); ?></td>
                                    <td><?php echo ucfirst($item['type']); ?></td>
                                    <td>₹<?php echo number_format($item['price'] ?? 0, 2); ?></td>
                                    <td><?php echo $item['quantity'] ?? 0; ?></td>
                                    <td>₹<?php echo number_format(($item['price'] ?? 0) * ($item['quantity'] ?? 0), 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($items[0]['type'] === 'rental'): ?>
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> The rental charges (₹<?php echo number_format($rental_cost, 2); ?>) will be deducted from the deposit when you return the book. The remaining amount will be refunded to your account.
                    </div>
                <?php endif; ?>
            </div>

            <div class="success-actions mt-4">
                <a href="view_order.php?id=<?php echo $order_id; ?>" class="btn btn-primary">
                    <i class="fas fa-eye"></i>
                    View Order Details
                </a>
                <a href="index.php" class="btn btn-success">
                    <i class="fas fa-shopping-cart"></i>
                    Continue Shopping
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.success-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

.success-actions .btn {
    padding: 12px 25px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.success-actions .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.success-actions .btn-primary {
    background: #3498db;
    border: none;
}

.success-actions .btn-primary:hover {
    background: #2980b9;
}

.success-actions .btn-success {
    background: #2ecc71;
    border: none;
}

.success-actions .btn-success:hover {
    background: #27ae60;
}

.cash-delivery-info {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid rgba(255,255,255,0.2);
}

.cash-delivery-info i {
    font-size: 2rem;
    margin-bottom: 10px;
    color: #fff;
}

.cash-delivery-info p {
    margin: 5px 0;
    color: #fff;
}

.cash-delivery-info .delivery-address {
    background: rgba(255,255,255,0.1);
    padding: 10px;
    border-radius: 5px;
    margin: 10px 0;
}

.cash-delivery-info .delivery-contact {
    font-weight: 600;
}

.cash-delivery-info .delivery-note {
    font-style: italic;
    margin-top: 10px;
}
</style>

<?php require_once 'includes/footer.php'; ?> 