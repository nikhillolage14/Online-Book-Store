<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if order ID is provided
if (!isset($_GET['id'])) {
    header('Location: my_orders.php');
    exit();
}

$order_id = $_GET['id'];

// Get order details
try {
    $stmt = $pdo->prepare("
        SELECT o.id, o.user_id, o.total_amount, o.status, o.shipping_address, 
               o.payment_method, o.created_at, o.deposit_amount,
               u.username, u.email,
               (SELECT type FROM order_items WHERE order_id = o.id LIMIT 1) as order_type
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception("Order not found");
    }

    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, b.title, b.image, b.rent_price, b.price as book_price
        FROM order_items oi 
        JOIN books b ON oi.book_id = b.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();

    // Get bank details if it's a rental order
    $stmt = $pdo->prepare("
        SELECT * FROM bank_details 
        WHERE order_id = ?
    ");
    $stmt->execute([$order_id]);
    $bank_details = $stmt->fetch();

} catch (Exception $e) {
    $error = $e->getMessage();
}

require_once 'includes/header.php';
?>

<div class="view-order-page">
    <div class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php else: ?>
            <div class="order-details-container">
                <div class="order-header">
                    <h1>Order Details</h1>
                    <div class="order-meta">
                        <span class="order-id">Order #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></span>
                        <span class="order-date"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></span>
                        <span class="order-status <?php echo $order['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                        </span>
                    </div>
                </div>

                <div class="order-content">
                    <div class="order-items">
                        <h2>Order Items</h2>
                        <?php foreach ($order_items as $item): ?>
                            <div class="order-item">
                                <div class="item-image">
                                    <?php if ($item['image'] && file_exists('uploads/books/' . $item['image'])): ?>
                                        <img src="uploads/books/<?php echo $item['image']; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                                    <?php else: ?>
                                        <div class="no-image">
                                            <i class="fas fa-book"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="item-details">
                                    <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                                    <div class="item-meta">
                                        <span class="item-type <?php echo $item['type']; ?>">
                                            <i class="fas <?php echo $item['type'] === 'rental' ? 'fa-clock' : 'fa-shopping-bag'; ?>"></i>
                                            <?php echo ucfirst($item['type']); ?>
                                        </span>
                                        <span class="item-quantity">
                                            <i class="fas fa-times"></i> <?php echo $item['quantity']; ?>
                                        </span>
                                        <?php if ($item['type'] === 'rental' && isset($item['rental_days'])): ?>
                                            <span class="rental-days">
                                                <i class="fas fa-calendar"></i> <?php echo $item['rental_days']; ?> days
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="item-price">
                                    <?php if ($item['type'] === 'rental'): ?>
                                        <span class="deposit-amount">Deposit: ₹<?php echo number_format($item['book_price'] * $item['quantity'], 2); ?></span>
                                        <?php
                                            $percentages = [
                                                7 => 0.50,  // 50% of deposit for 7 days
                                                14 => 0.62, // 62% of deposit for 14 days
                                                30 => 0.75  // 75% of deposit for 30 days
                                            ];
                                            $deposit = $item['book_price'] * $item['quantity'];
                                            $rent_per_day = ($deposit * $percentages[$item['rental_days']]) / $item['rental_days'];
                                        ?>
                                        <span class="rent-price">₹<?php echo number_format($rent_per_day, 2); ?>/day</span>
                                    <?php else: ?>
                                        <span class="price-amount">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($bank_details): ?>
                        <div class="bank-details">
                            <h2>Bank Details</h2>
                            <div class="details-grid">
                                <div class="detail-item">
                                    <span class="label">Account Holder:</span>
                                    <span class="value"><?php echo htmlspecialchars($bank_details['account_holder']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="label">Account Number:</span>
                                    <span class="value"><?php echo htmlspecialchars($bank_details['account_number']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="label">IFSC Code:</span>
                                    <span class="value"><?php echo htmlspecialchars($bank_details['ifsc_code']); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="order-summary">
                        <h2>Order Summary</h2>
                        <div class="summary-details">
                            <?php if ($order['order_type'] === 'rental'): ?>
                                <?php
                                    $percentages = [
                                        7 => 0.50,  // 50% of deposit for 7 days
                                        14 => 0.62, // 62% of deposit for 14 days
                                        30 => 0.75  // 75% of deposit for 30 days
                                    ];
                                    $deposit = $order_items[0]['book_price'] * $order_items[0]['quantity'];
                                    $rent_per_day = ($deposit * $percentages[$order_items[0]['rental_days']]) / $order_items[0]['rental_days'];
                                    $total_rent = $rent_per_day * $order_items[0]['rental_days'] * $order_items[0]['quantity'];
                                ?>
                                <div class="summary-row">
                                    <span>Rent per Day</span>
                                    <span>₹<?php echo number_format($rent_per_day, 2); ?></span>
                                </div>
                                <div class="summary-row">
                                    <span>Duration</span>
                                    <span><?php echo $order_items[0]['rental_days']; ?> days</span>
                                </div>
                                <div class="summary-row">
                                    <span>Rental Cost</span>
                                    <span>₹<?php echo number_format($total_rent, 2); ?></span>
                                </div>
                                <div class="summary-row">
                                    <span>Security Deposit</span>
                                    <span>₹<?php echo number_format($deposit, 2); ?></span>
                                </div>
                                <div class="summary-row final">
                                    <span>Total Amount (Deposit)</span>
                                    <span>₹<?php echo number_format($deposit, 2); ?></span>
                                </div>
                                <div class="deposit-note">
                                    <i class="fas fa-info-circle"></i>
                                    Note: Rental charges (₹<?php echo number_format($total_rent, 2); ?>) will be deducted from the deposit when you return the book.
                                </div>
                            <?php else: ?>
                                <div class="summary-row">
                                    <span>Subtotal</span>
                                    <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
                                </div>
                                <div class="summary-row">
                                    <span>Shipping</span>
                                    <span class="free">Free</span>
                                </div>
                                <div class="summary-row final">
                                    <span>Total Amount</span>
                                    <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.view-order-page {
    background: #f8f9fa;
    min-height: 100vh;
    padding: 40px 0;
}

.order-details-container {
    background: white;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    overflow: hidden;
}

.order-header {
    padding: 30px;
    border-bottom: 2px solid #f8f9fa;
}

.order-header h1 {
    font-size: 2rem;
    color: #2c3e50;
    margin: 0 0 15px;
}

.order-meta {
    display: flex;
    gap: 20px;
    align-items: center;
}

.order-id {
    color: #7f8c8d;
    font-size: 1.1rem;
}

.order-date {
    color: #7f8c8d;
}

.order-status {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 500;
}

.order-status.pending {
    background: #fff3cd;
    color: #856404;
}

.order-status.processing {
    background: #cce5ff;
    color: #004085;
}

.order-status.completed {
    background: #d4edda;
    color: #155724;
}

.order-content {
    padding: 30px;
}

.order-items {
    margin-bottom: 30px;
}

.order-items h2 {
    font-size: 1.5rem;
    color: #2c3e50;
    margin: 0 0 20px;
}

.order-item {
    display: grid;
    grid-template-columns: 100px 1fr auto;
    gap: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    margin-bottom: 15px;
}

.item-image {
    width: 100px;
    height: 100px;
    border-radius: 8px;
    overflow: hidden;
    background: white;
}

.item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.no-image {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    color: #bdc3c7;
    font-size: 2rem;
}

.item-details h3 {
    font-size: 1.1rem;
    color: #2c3e50;
    margin: 0 0 10px;
}

.item-meta {
    display: flex;
    gap: 15px;
}

.item-type {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    gap: 4px;
}

.item-type.purchase {
    background: rgba(46, 204, 113, 0.1);
    color: #27ae60;
}

.item-type.rental {
    background: rgba(52, 152, 219, 0.1);
    color: #2980b9;
}

.item-quantity, .rental-days {
    color: #7f8c8d;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    gap: 4px;
}

.item-price {
    text-align: right;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.deposit-amount {
    font-weight: 600;
    color: #2c3e50;
    font-size: 1.1rem;
}

.rent-price {
    color: #7f8c8d;
    font-size: 0.9rem;
}

.price-amount {
    font-weight: 600;
    color: #2c3e50;
    font-size: 1.1rem;
}

.bank-details {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 30px;
}

.bank-details h2 {
    font-size: 1.3rem;
    color: #2c3e50;
    margin: 0 0 15px;
}

.details-grid {
    display: grid;
    gap: 15px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.detail-item .label {
    color: #7f8c8d;
    font-size: 0.9rem;
}

.detail-item .value {
    color: #2c3e50;
    font-weight: 500;
}

.order-summary {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
}

.order-summary h2 {
    font-size: 1.3rem;
    color: #2c3e50;
    margin: 0 0 15px;
}

.summary-details {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    color: #666;
}

.summary-row .free {
    color: #27ae60;
    font-weight: 600;
}

.summary-row.final {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 2px solid #e9ecef;
    font-size: 1.2rem;
    font-weight: 700;
    color: #2c3e50;
}

.deposit-note {
    margin-top: 15px;
    padding: 10px;
    background: #fff3cd;
    border-radius: 8px;
    color: #856404;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.deposit-note i {
    color: #856404;
}

@media (max-width: 768px) {
    .order-item {
        grid-template-columns: 80px 1fr;
    }

    .item-price {
        grid-column: 1 / -1;
        text-align: left;
        margin-top: 10px;
    }

    .order-meta {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 