<?php
session_start();
require_once 'config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get cart items from database
$stmt = $pdo->prepare("
    SELECT c.*, b.title, b.price, b.rent_price, b.image, b.stock 
    FROM cart c 
    JOIN books b ON c.book_id = b.id 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

// Check if cart is empty
if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}

// Calculate total and check if any items are rentals
$total = 0;
$has_rental = false;
foreach($cart_items as $item) {
    $price = $item['is_rental'] ? $item['rent_price'] : $item['price'];
    $total += $price * $item['quantity'];
    if ($item['is_rental']) {
        $has_rental = true;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Start transaction
        $pdo->beginTransaction();

        // Verify user exists and get user details
        $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new Exception("User not found. Please log in again.");
        }

        // Validate required fields
        if (empty($_POST['shipping_address'])) {
            throw new Exception("Shipping address is required");
        }

        if (empty($_POST['payment_method'])) {
            throw new Exception("Payment method is required");
        }

        // Store payment method in session
        $_SESSION['payment_method'] = $_POST['payment_method'];

        // Create order
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                user_id, total_amount, shipping_address, 
                payment_method, status
            ) VALUES (?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $total,
            $_POST['shipping_address'],
            $_POST['payment_method']
        ]);
        $order_id = $pdo->lastInsertId();

        if (!$order_id) {
            throw new Exception("Failed to create order");
        }

        // Debug logging - moved inside POST block where variables are defined
        error_log('User ID: ' . $_SESSION['user_id']);
        error_log('Shipping Address: ' . $_POST['shipping_address']);
        error_log('Payment Method: ' . $_POST['payment_method']);
        error_log('Order ID: ' . $order_id);

        // Insert order items
        foreach ($cart_items as $item) {
            $stmt = $pdo->prepare("
                INSERT INTO order_items (
                    order_id, book_id, quantity, price, 
                    type, rental_days
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $order_id,
                $item['book_id'],
                $item['quantity'],
                $item['is_rental'] ? $item['rent_price'] : $item['price'],
                $item['is_rental'] ? 'rental' : 'purchase',
                $item['is_rental'] ? $item['rental_days'] : null
            ]);
        }

        // Store order ID in session for payment processing
        $_SESSION['current_order_id'] = $order_id;

        // Commit transaction
        $pdo->commit();

        // Redirect based on payment method
        switch ($_POST['payment_method']) {
            case 'card':
            case 'upi':
                header('Location: payment_gateway.php?order_id=' . $order_id);
                exit();
            case 'cash':
                // Clear cart for cash on delivery
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                if (!$stmt->execute([$_SESSION['user_id']])) {
                    throw new Exception("Failed to clear cart");
                }
                header('Location: order_success.php?id=' . $order_id);
                exit();
            default:
                throw new Exception("Invalid payment method");
        }

    } catch (Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "An error occurred while processing your order: " . $e->getMessage();
    }
}

// Get user details for the form
try {
    $stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch(PDOException $e) {
    $error = "Error fetching user details: " . $e->getMessage();
}

require_once 'includes/header.php';
?>

<div class="checkout-page">
    <div class="container">
        <div class="checkout-container">
            <div class="checkout-header">
                <h1>Checkout</h1>
                <p class="checkout-subtitle">Complete your order details</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="checkout-content">
                <div class="checkout-main">
                    <div class="order-summary-card">
                        <div class="card-header">
                            <h2><i class="fas fa-shopping-bag"></i> Order Summary</h2>
                        </div>
                        <div class="order-items">
                            <?php 
                            $total = 0;
                            foreach ($cart_items as $item): 
                                $price = $item['is_rental'] ? $item['rent_price'] : $item['price'];
                                $item_total = $price * $item['quantity'];
                                $total += $item_total;
                                $image_path = isset($item['image']) && $item['image'] ? 'uploads/books/' . $item['image'] : '';
                            ?>
                                <div class="order-item">
                                    <div class="item-image">
                                        <?php if ($image_path && file_exists($image_path)): ?>
                                            <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="fas fa-book"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-details">
                                        <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                                        <div class="item-meta">
                                            <span class="item-type <?php echo $item['is_rental'] ? 'rental' : 'purchase'; ?>">
                                                <i class="fas <?php echo $item['is_rental'] ? 'fa-clock' : 'fa-shopping-bag'; ?>"></i>
                                                <?php echo $item['is_rental'] ? 'Rental' : 'Purchase'; ?>
                                            </span>
                                            <span class="item-quantity">
                                                <i class="fas fa-times"></i> <?php echo $item['quantity']; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="item-price">
                                        <span class="price-label">Price</span>
                                        <span class="price-amount">₹<?php echo number_format($price, 2); ?></span>
                                        <span class="total-label">Total</span>
                                        <span class="total-amount">₹<?php echo number_format($item_total, 2); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="checkout-sidebar">
                    <div class="checkout-form-card">
                        <div class="card-header">
                            <h2><i class="fas fa-credit-card"></i> Payment Details</h2>
                        </div>
                        <form method="POST" action="checkout.php" id="checkout-form">
                            <div class="form-section">
                                <h3>Payment Method</h3>
                                <div class="payment-methods">
                                    <?php if (!$has_rental): ?>
                                    <div class="payment-method">
                                        <input type="radio" name="payment_method" id="card" value="card" <?php echo (!$has_rental && (!isset($_POST['payment_method']) || $_POST['payment_method'] == 'card')) ? 'checked' : ''; ?>>
                                        <label for="card">
                                            <i class="fas fa-credit-card"></i>
                                            <span>Credit/Debit Card</span>
                                        </label>
                                    </div>
                                    <?php endif; ?>
                                    <div class="payment-method">
                                        <input type="radio" name="payment_method" id="upi" value="upi" <?php echo ($has_rental || (isset($_POST['payment_method']) && $_POST['payment_method'] == 'upi')) ? 'checked' : ''; ?>>
                                        <label for="upi">
                                            <i class="fas fa-mobile-alt"></i>
                                            <span>UPI Payment</span>
                                        </label>
                                    </div>
                                    <?php if (!$has_rental): ?>
                                    <div class="payment-method">
                                        <input type="radio" name="payment_method" id="cash" value="cash" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cash') ? 'checked' : ''; ?>>
                                        <label for="cash">
                                            <i class="fas fa-money-bill-wave"></i>
                                            <span>Cash on Delivery</span>
                                        </label>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($has_rental): ?>
                                <div class="payment-note">
                                    <i class="fas fa-info-circle"></i>
                                    <p>For rental orders, UPI payment is required for security deposit.</p>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="form-section">
                                <h3>Shipping Address</h3>
                                <div class="address-input">
                                    <textarea class="form-control" 
                                            id="shipping_address" 
                                            name="shipping_address" 
                                            rows="4" 
                                            placeholder="Enter your complete shipping address"
                                            required><?php echo isset($_POST['shipping_address']) ? htmlspecialchars($_POST['shipping_address']) : ''; ?></textarea>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle"></i>
                                        Please include your full address, including city, state, and postal code.
                                    </div>
                                </div>
                            </div>

                            <div class="order-total">
                                <div class="total-row">
                                    <span>Subtotal</span>
                                    <span>₹<?php echo number_format($total, 2); ?></span>
                                </div>
                                <div class="total-row">
                                    <span>Shipping</span>
                                    <span class="free">Free</span>
                                </div>
                                <div class="total-row final">
                                    <span>Total Amount</span>
                                    <span>₹<?php echo number_format($total, 2); ?></span>
                                </div>
                            </div>

                            <button type="submit" class="checkout-button">
                                <i class="fas fa-lock"></i>
                                Proceed to Payment
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .checkout-page {
        background: #f8f9fa;
        min-height: 100vh;
        padding: 40px 0;
    }

    .checkout-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .checkout-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .checkout-header h1 {
        font-size: 2.5rem;
        color: #2c3e50;
        margin: 0;
        font-weight: 700;
    }

    .checkout-subtitle {
        color: #7f8c8d;
        margin: 10px 0 0;
        font-size: 1.1rem;
    }

    .checkout-content {
        display: grid;
        grid-template-columns: 1fr 400px;
        gap: 30px;
    }

    .order-summary-card,
    .checkout-form-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        overflow: hidden;
    }

    .card-header {
        padding: 20px 25px;
        border-bottom: 2px solid #f8f9fa;
    }

    .card-header h2 {
        font-size: 1.5rem;
        color: #2c3e50;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-header i {
        color: #3498db;
    }

    .order-items {
        padding: 20px;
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
        height: 130px;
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
        color: #bdc3c7;
        font-size: 2rem;
    }

    .item-details {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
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
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .item-type.purchase {
        background: rgba(46, 204, 113, 0.1);
        color: #27ae60;
    }

    .item-type.rental {
        background: rgba(52, 152, 219, 0.1);
        color: #2980b9;
    }

    .item-quantity {
        color: #7f8c8d;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .item-price {
        text-align: right;
    }

    .price-label,
    .total-label {
        display: block;
        font-size: 0.9rem;
        color: #7f8c8d;
        margin-bottom: 5px;
    }

    .price-amount,
    .total-amount {
        display: block;
        font-weight: 600;
        color: #2c3e50;
    }

    .total-amount {
        font-size: 1.1rem;
        margin-top: 10px;
    }

    .form-section {
        padding: 20px 25px;
        border-bottom: 2px solid #f8f9fa;
    }

    .form-section h3 {
        font-size: 1.2rem;
        color: #2c3e50;
        margin: 0 0 15px;
    }

    .payment-methods {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .payment-method {
        position: relative;
    }

    .payment-method input[type="radio"] {
        position: absolute;
        opacity: 0;
    }

    .payment-method label {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .payment-method input[type="radio"]:checked + label {
        background: #e3f2fd;
        border: 2px solid #3498db;
    }

    .payment-method i {
        font-size: 1.2rem;
        color: #3498db;
    }

    .address-input {
        margin-top: 15px;
    }

    .address-input textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        resize: vertical;
        min-height: 100px;
        transition: all 0.3s ease;
    }

    .address-input textarea:focus {
        border-color: #3498db;
        outline: none;
    }

    .form-text {
        margin-top: 8px;
        color: #7f8c8d;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .order-total {
        padding: 20px 25px;
        background: #f8f9fa;
    }

    .total-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        color: #666;
    }

    .total-row .free {
        color: #27ae60;
        font-weight: 600;
    }

    .total-row.final {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 2px solid #e9ecef;
        font-size: 1.2rem;
        font-weight: 700;
        color: #2c3e50;
    }

    .checkout-button {
        width: 100%;
        padding: 15px;
        background: #3498db;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 1.1rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 20px;
    }

    .checkout-button:hover {
        background: #2980b9;
        transform: translateY(-2px);
    }

    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .alert-danger {
        background: #fee2e2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }

    @media (max-width: 992px) {
        .checkout-content {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .checkout-container {
            padding: 0 15px;
        }

        .order-item {
            grid-template-columns: 1fr;
            text-align: center;
        }

        .item-image {
            margin: 0 auto;
        }

        .item-meta {
            justify-content: center;
        }

        .item-price {
            text-align: center;
            margin-top: 15px;
        }
    }

    .payment-note {
        margin-top: 15px;
        padding: 10px;
        background: #e3f2fd;
        border-radius: 5px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .payment-note i {
        color: #3498db;
        font-size: 1.2rem;
    }

    .payment-note p {
        color: #2c3e50;
        font-size: 0.9rem;
        margin: 0;
    }
</style>

<?php require_once 'includes/footer.php'; ?> 