<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if order_id is provided
if (!isset($_GET['order_id'])) {
    header('Location: cart.php');
    exit();
}

$order_id = $_GET['order_id'];

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, u.username, u.email, oi.rental_days, oi.price as rent_per_day,
           (oi.price * oi.rental_days * oi.quantity) as total_rent,
           (b.price * oi.quantity) as deposit_amount
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    JOIN order_items oi ON o.id = oi.order_id
    JOIN books b ON oi.book_id = b.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: cart.php');
    exit();
}

// Check if order is already paid
if ($order['status'] === 'completed') {
    header('Location: order_success.php?id=' . $order_id);
    exit();
}

// Get payment method from session
$payment_method = $_SESSION['payment_method'] ?? 'upi';

// Handle payment method update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    $_SESSION['payment_method'] = $_POST['payment_method'];
    header('Location: payment_gateway.php?order_id=' . $order_id);
    exit();
}

// Handle transaction number submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transaction_id'])) {
    try {
        // Validate transaction ID format
        $transaction_id = trim($_POST['transaction_id']);
        
        // Check if transaction ID is empty
        if (empty($transaction_id)) {
            throw new Exception("Transaction ID cannot be empty");
        }

        // Check if transaction ID already exists
        $stmt_check = $pdo->prepare("SELECT id FROM payment_records WHERE transaction_id = ?");
        $stmt_check->execute([$transaction_id]);
        if ($stmt_check->rowCount() > 0) {
            throw new Exception("This transaction ID has already been used");
        }

        // Validate transaction ID format (alphanumeric, 8-20 characters)
        if (!preg_match('/^[A-Za-z0-9]{8,20}$/', $transaction_id)) {
            throw new Exception("Invalid transaction ID format. It should be 8-20 characters long and contain only letters and numbers");
        }

        // Start transaction
        $pdo->beginTransaction();

        // Insert payment record
        $stmt_payment = $pdo->prepare("
            INSERT INTO payment_records 
            (order_id, payment_method, transaction_id, amount, status, created_at) 
            VALUES (?, ?, ?, ?, 'completed', NOW())
        ");
        
        if (!$stmt_payment->execute([
            $order_id,
            $_SESSION['payment_method'],
            $transaction_id,
            $order['deposit_amount']
        ])) {
            throw new Exception("Failed to save payment record");
        }

        // Update order status
        $stmt = $pdo->prepare("UPDATE orders SET transaction_id = ?, status = 'processing' WHERE id = ?");
        if ($stmt->execute([$transaction_id, $order['id']])) {
            // Clear cart
            $stmt_clear_cart = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            if (!$stmt_clear_cart->execute([$_SESSION['user_id']])) {
                throw new Exception("Failed to clear cart");
            }

            // Commit transaction
            $pdo->commit();

            // Set success message in session
            $_SESSION['order_success'] = true;
            $_SESSION['order_id'] = $order_id;

            // Redirect to success page
            header('Location: order_success.php?id=' . $order['id']);
            exit();
        }
    } catch(PDOException $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Error updating transaction: " . $e->getMessage();
    } catch(Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

// Handle cash on delivery order confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delivery_address']) && isset($_POST['contact_number'])) {
    try {
        // Start transaction
        $pdo->beginTransaction();

        // Update order status and delivery details
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'processing',
                shipping_address = ?,
                contact_number = ?
            WHERE id = ? AND user_id = ?
        ");
        
        if ($stmt->execute([
            $_POST['delivery_address'],
            $_POST['contact_number'],
            $order_id,
            $_SESSION['user_id']
        ])) {
            // Clear cart
            $stmt_clear_cart = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            if (!$stmt_clear_cart->execute([$_SESSION['user_id']])) {
                throw new Exception("Failed to clear cart");
            }

            // Commit transaction
            $pdo->commit();

            // Set success message in session
            $_SESSION['order_success'] = true;
            $_SESSION['order_id'] = $order_id;

            // Redirect to success page
            header('Location: order_success.php?id=' . $order_id);
            exit();
        }
    } catch(Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Error processing order: " . $e->getMessage();
    }
}

// Handle card payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['card_number']) && isset($_POST['expiry_date']) && isset($_POST['cvv']) && isset($_POST['card_holder'])) {
    try {
        // Generate unique transaction ID for card payment
        $transaction_id = 'CARD' . time() . rand(1000, 9999);
        
        // Start transaction
        $pdo->beginTransaction();

        // Mask card number (only store last 4 digits)
        $card_number = $_POST['card_number'];
        $masked_card = 'XXXX-XXXX-XXXX-' . substr(str_replace(' ', '', $card_number), -4);
        
        // Format expiry date
        $expiry_date = $_POST['expiry_date'];
        
        // Insert payment record
        $stmt_payment = $pdo->prepare("
            INSERT INTO payment_records 
            (order_id, payment_method, transaction_id, masked_card_number, expiry_date, card_holder_name, amount, status, created_at) 
            VALUES (?, 'card', ?, ?, ?, ?, ?, 'completed', NOW())
        ");
        
        if (!$stmt_payment->execute([
            $order_id,
            $transaction_id,
            $masked_card,
            $expiry_date,
            $_POST['card_holder'],
            $order['deposit_amount']
        ])) {
            throw new Exception("Failed to save payment record");
        }

        // Update order status
        $stmt = $pdo->prepare("UPDATE orders SET transaction_id = ?, status = 'processing' WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$transaction_id, $order_id, $_SESSION['user_id']])) {
            // Clear cart
            $stmt_clear_cart = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            if (!$stmt_clear_cart->execute([$_SESSION['user_id']])) {
                throw new Exception("Failed to clear cart");
            }

            // Commit transaction
            $pdo->commit();

            // Set success message in session
            $_SESSION['order_success'] = true;
            $_SESSION['order_id'] = $order_id;

            // Redirect to success page
            header('Location: order_success.php?id=' . $order_id);
            exit();
        }
    } catch(Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Error processing payment: " . $e->getMessage();
    }
}

require_once 'includes/header.php';
?>

<div class="payment-gateway-page">
    <div class="container">
        <div class="payment-gateway-container">
            <div class="payment-gateway-header">
                <h1>Payment Gateway</h1>
                <p class="subtitle">Complete your payment to proceed with the order</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="payment-gateway-content">
                <div class="order-summary">
                    <h2>Order Summary</h2>
                    <div class="summary-details">
                        <div class="summary-row">
                            <span>Order ID</span>
                            <span>#<?php echo $order_id; ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Rent per Day</span>
                            <span>₹<?php echo number_format($order['rent_per_day'] ?? 0, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Duration</span>
                            <span><?php echo $order['rental_days'] ?? 0; ?> days</span>
                        </div>
                        <div class="summary-row">
                            <span>Rental Cost</span>
                            <span>₹<?php echo number_format($order['total_rent'] ?? 0, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Security Deposit</span>
                            <span>₹<?php echo number_format($order['deposit_amount'] ?? 0, 2); ?></span>
                        </div>
                        <div class="summary-row total">
                            <span>Total Amount</span>
                            <span>₹<?php echo number_format($order['deposit_amount'] ?? 0, 2); ?></span>
                        </div>
                    </div>
                    <div class="deposit-note">
                        <i class="fas fa-info-circle"></i>
                        <p>Note: The rental charges (₹<?php echo number_format($order['total_rent'] ?? 0, 2); ?>) will be deducted from the deposit when you return the book. The remaining amount will be refunded to your account.</p>
                    </div>
                </div>

                <div class="payment-methods">
                    <h2>Select Payment Method</h2>
                    <form id="payment-method-form" method="POST" action="payment_gateway.php?order_id=<?php echo $order_id; ?>">
                        <div class="payment-options">
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="upi" <?php echo $payment_method === 'upi' ? 'checked' : ''; ?>>
                                <div class="option-content">
                                    <i class="fas fa-mobile-alt"></i>
                                    <span>UPI Payment</span>
                                </div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="card" <?php echo $payment_method === 'card' ? 'checked' : ''; ?>>
                                <div class="option-content">
                                    <i class="fas fa-credit-card"></i>
                                    <span>Credit/Debit Card</span>
                                </div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="cash" <?php echo $payment_method === 'cash' ? 'checked' : ''; ?>>
                                <div class="option-content">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <span>Cash on Delivery</span>
                                </div>
                            </label>
                        </div>
                        <button type="submit" class="update-payment-btn" style="display: none;">Update Payment Method</button>
                    </form>
                </div>

                <?php if ($payment_method === 'upi'): ?>
                <div class="upi-payment-section">
                    <h2>UPI Payment Instructions</h2>
                    <div class="upi-details">
                        <div class="upi-qr">
                            <img src="assets/images/qr.jpg" alt="UPI QR Code" class="qr-code">
                            <button onclick="copyUPI()" class="copy-btn">
                                <i class="fas fa-copy"></i>
                                Copy UPI ID
                            </button>
                        </div>
                        <div class="payment-steps">
                            <div class="step">
                                <div class="step-number">1</div>
                                <div class="step-content">
                                    <h3>Scan QR Code</h3>
                                    <p>Open your UPI app and scan the QR code above</p>
                                </div>
                            </div>
                            <div class="step">
                                <div class="step-number">2</div>
                                <div class="step-content">
                                    <h3>Enter Amount</h3>
                                    <p>Enter the total amount: ₹<?php echo number_format($order['deposit_amount'] ?? 0, 2); ?></p>
                                </div>
                            </div>
                            <div class="step">
                                <div class="step-number">3</div>
                                <div class="step-content">
                                    <h3>Complete Payment</h3>
                                    <p>Enter your UPI PIN to complete the payment</p>
                                </div>
                            </div>
                            <div class="step">
                                <div class="step-number">4</div>
                                <div class="step-content">
                                    <h3>Enter Transaction ID</h3>
                                    <p>After successful payment, enter the transaction ID below</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php elseif ($payment_method === 'card'): ?>
                <div class="card-payment-section">
                    <h2>Card Payment Instructions</h2>
                    <div class="card-details">
                        <form method="POST" action="payment_gateway.php?order_id=<?php echo $order_id; ?>" class="card-form">
                            <div class="form-group">
                                <label for="card_number">Card Number</label>
                                <input type="text" 
                                       id="card_number" 
                                       name="card_number" 
                                       class="form-control" 
                                       placeholder="1234 5678 9012 3456"
                                       maxlength="19"
                                       required>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="expiry_date">Expiry Date</label>
                                    <input type="text" 
                                           id="expiry_date" 
                                           name="expiry_date" 
                                           class="form-control" 
                                           placeholder="MM/YY"
                                           maxlength="5"
                                           required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="cvv">CVV</label>
                                    <input type="password" 
                                           id="cvv" 
                                           name="cvv" 
                                           class="form-control" 
                                           placeholder="123"
                                           maxlength="3"
                                           required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="card_holder">Card Holder Name</label>
                                <input type="text" 
                                       id="card_holder" 
                                       name="card_holder" 
                                       class="form-control" 
                                       placeholder="John Doe"
                                       required>
                            </div>

                            <div class="form-info">
                                <i class="fas fa-lock"></i>
                                <p>Your card details are secure and encrypted. We do not store your card information.</p>
                            </div>

                            <button type="submit" class="submit-btn">
                                <i class="fas fa-lock"></i>
                                Pay ₹<?php echo number_format($order['deposit_amount'] ?? 0, 2); ?>
                            </button>
                        </form>
                    </div>
                </div>
                <?php elseif ($payment_method === 'cash'): ?>
                <div class="cash-payment-section">
                    <h2>Cash on Delivery Instructions</h2>
                    <div class="cash-details">
                        <div class="payment-steps">
                            <div class="step">
                                <div class="step-number">1</div>
                                <div class="step-content">
                                    <h3>Order Confirmation</h3>
                                    <p>Your order will be confirmed once you receive the delivery</p>
                                </div>
                            </div>
                            <div class="step">
                                <div class="step-number">2</div>
                                <div class="step-content">
                                    <h3>Payment on Delivery</h3>
                                    <p>Pay the amount of ₹<?php echo number_format($order['deposit_amount'] ?? 0, 2); ?> when you receive the delivery</p>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="payment_gateway.php?order_id=<?php echo $order_id; ?>" class="cash-form">
                            <div class="form-info">
                                <i class="fas fa-info-circle"></i>
                                <p>Please confirm your delivery address and contact details for cash on delivery.</p>
                            </div>

                            <div class="form-group">
                                <label for="delivery_address">Delivery Address</label>
                                <textarea id="delivery_address" 
                                          name="delivery_address" 
                                          class="form-control" 
                                          rows="3" 
                                          placeholder="Enter your complete delivery address"
                                          required><?php echo htmlspecialchars($order['shipping_address']); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="contact_number">Contact Number</label>
                                <input type="tel" 
                                       id="contact_number" 
                                       name="contact_number" 
                                       class="form-control" 
                                       placeholder="Enter your contact number"
                                       pattern="[0-9]{10}"
                                       required>
                                <div class="form-text">
                                    <i class="fas fa-info-circle"></i>
                                    This number will be used for delivery updates
                                </div>
                            </div>

                            <div class="form-info">
                                <i class="fas fa-clock"></i>
                                <p>Estimated delivery time: 3-5 business days</p>
                            </div>

                            <button type="submit" class="submit-btn">
                                <i class="fas fa-check"></i>
                                Confirm Order
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($payment_method === 'upi'): ?>
                <form method="POST" action="payment_gateway.php?order_id=<?php echo $order_id; ?>" class="payment-form">
                    <div class="form-group">
                        <label for="transaction_id">Transaction ID</label>
                        <input type="text" 
                               id="transaction_id" 
                               name="transaction_id" 
                               class="form-control" 
                               placeholder="Enter your transaction ID"
                               required>
                        <div class="form-text">
                            <i class="fas fa-info-circle"></i>
                            Enter the transaction ID from your payment app
                        </div>
                    </div>

                    <div class="form-info">
                        <i class="fas fa-info-circle"></i>
                        <p>After completing the payment, please enter the transaction ID to confirm your order.</p>
                    </div>

                    <button type="submit" class="submit-btn">
                        <i class="fas fa-check"></i>
                        Confirm Payment
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.payment-gateway-page {
    background: #f8f9fa;
    min-height: 100vh;
    padding: 40px 0;
}

.payment-gateway-container {
    max-width: 800px;
    margin: 0 auto;
    background: white;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    padding: 30px;
}

.payment-gateway-header {
    text-align: center;
    margin-bottom: 30px;
}

.payment-gateway-header h1 {
    font-size: 2rem;
    color: #2c3e50;
    margin: 0;
    font-weight: 700;
}

.subtitle {
    color: #7f8c8d;
    margin: 10px 0 0;
    font-size: 1.1rem;
}

.order-summary {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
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

.summary-row.total {
    font-weight: 600;
    color: #2c3e50;
    border-top: 2px solid #e9ecef;
    padding-top: 10px;
    margin-top: 5px;
}

.payment-methods {
    margin-bottom: 30px;
}

.payment-methods h2 {
    font-size: 1.3rem;
    color: #2c3e50;
    margin: 0 0 15px;
}

.payment-options {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

.payment-option {
    position: relative;
    cursor: pointer;
}

.payment-option input[type="radio"] {
    position: absolute;
    opacity: 0;
}

.option-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 20px;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.payment-option input[type="radio"]:checked + .option-content {
    border-color: #3498db;
    background: #ebf5fb;
}

.option-content i {
    font-size: 1.5rem;
    color: #3498db;
}

.option-content span {
    font-weight: 500;
    color: #2c3e50;
}

.payment-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group label {
    font-weight: 600;
    color: #2c3e50;
}

.form-control {
    padding: 12px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #3498db;
    outline: none;
}

.form-info {
    background: #e3f2fd;
    padding: 15px;
    border-radius: 8px;
    display: flex;
    gap: 10px;
    align-items: flex-start;
}

.form-info i {
    color: #3498db;
    font-size: 1.2rem;
    margin-top: 2px;
}

.form-info p {
    margin: 0;
    color: #2c3e50;
    font-size: 0.9rem;
    line-height: 1.5;
}

.submit-btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 15px;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.submit-btn:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-danger {
    background: #fee2e2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

@media (max-width: 768px) {
    .payment-gateway-container {
        margin: 0 15px;
        padding: 20px;
    }

    .payment-options {
        grid-template-columns: 1fr;
    }
}

.form-control.is-valid {
    border-color: #27ae60;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%2327ae60' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right calc(0.375em + 0.1875rem) center;
    background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
}

.form-control.is-invalid {
    border-color: #e74c3c;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='%23e74c3c' viewBox='-2 -2 7 7'%3e%3cpath stroke='%23e74c3c' d='M0 0l3 3m0-3L0 3'/%3e%3ccircle r='.5'/%3e%3ccircle cx='3' r='.5'/%3e%3ccircle cy='3' r='.5'/%3e%3ccircle cx='3' cy='3' r='.5'/%3e%3c/svg%3E");
    background-repeat: no-repeat;
    background-position: right calc(0.375em + 0.1875rem) center;
    background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
}

.form-text {
    margin-top: 8px;
    color: #7f8c8d;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 5px;
}

.form-text i {
    color: #3498db;
}

.status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.9rem;
    font-weight: 500;
}

.status.pending {
    background: #fff3cd;
    color: #856404;
}

.submit-btn i {
    transition: transform 0.3s ease;
}

.submit-btn:hover i {
    transform: translateX(5px);
}

.upi-payment-section {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
}

.upi-payment-section h2 {
    font-size: 1.3rem;
    color: #2c3e50;
    margin: 0 0 20px;
}

.upi-details {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 30px;
}

.upi-qr {
    text-align: center;
}

.qr-code {
    width: 250px;
    height: 250px;
    border: 1px solid #e9ecef;
    border-radius: 10px;
    padding: 10px;
    background: white;
    margin-bottom: 15px;
}

.copy-btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 auto;
    cursor: pointer;
    transition: all 0.3s ease;
}

.copy-btn:hover {
    background: #2980b9;
}

.payment-steps {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.step {
    display: flex;
    gap: 15px;
    align-items: flex-start;
}

.step-number {
    width: 30px;
    height: 30px;
    background: #3498db;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    flex-shrink: 0;
}

.step-content h3 {
    font-size: 1.1rem;
    color: #2c3e50;
    margin: 0 0 5px;
}

.step-content p {
    color: #666;
    margin: 0;
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .upi-details {
        grid-template-columns: 1fr;
    }

    .upi-qr {
        margin-bottom: 20px;
    }
}

.card-form {
    max-width: 500px;
    margin: 0 auto;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.card-form .form-control {
    font-size: 1.1rem;
    padding: 12px 15px;
}

.card-form .form-control::placeholder {
    color: #95a5a6;
}

.card-form .submit-btn {
    margin-top: 20px;
}

.card-form .form-info {
    margin-top: 20px;
    background: #e3f2fd;
    padding: 15px;
    border-radius: 8px;
    display: flex;
    gap: 10px;
    align-items: flex-start;
}

.card-form .form-info i {
    color: #3498db;
    font-size: 1.2rem;
    margin-top: 2px;
}

.card-form .form-info p {
    margin: 0;
    color: #2c3e50;
    font-size: 0.9rem;
    line-height: 1.5;
}

.cash-form {
    max-width: 500px;
    margin: 20px auto 0;
    padding-top: 20px;
    border-top: 1px solid #e9ecef;
}

.cash-form .form-control {
    font-size: 1.1rem;
    padding: 12px 15px;
}

.cash-form textarea.form-control {
    resize: vertical;
    min-height: 100px;
}

.cash-form .form-info {
    margin: 20px 0;
    background: #e3f2fd;
    padding: 15px;
    border-radius: 8px;
    display: flex;
    gap: 10px;
    align-items: flex-start;
}

.cash-form .form-info i {
    color: #3498db;
    font-size: 1.2rem;
    margin-top: 2px;
}

.cash-form .form-info p {
    margin: 0;
    color: #2c3e50;
    font-size: 0.9rem;
    line-height: 1.5;
}

.cash-form .submit-btn {
    margin-top: 20px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentOptions = document.querySelectorAll('input[name="payment_method"]');
    const transactionInput = document.getElementById('transaction_id');
    const form = document.querySelector('.payment-form');
    const paymentMethodForm = document.getElementById('payment-method-form');

    // Handle payment method change
    paymentOptions.forEach(option => {
        option.addEventListener('change', function() {
            // Submit the payment method form
            paymentMethodForm.submit();
        });
    });

    // Form submission validation
    form.addEventListener('submit', function(e) {
        if (!transactionInput.value.trim()) {
            e.preventDefault();
            alert('Please enter the transaction ID');
        }
    });
});

function copyUPI() {
    const upiId = 'yourstore@upi';
    navigator.clipboard.writeText(upiId).then(() => {
        alert('UPI ID copied to clipboard!');
    }).catch(err => {
        console.error('Failed to copy UPI ID:', err);
    });
}

// Add card number formatting
document.getElementById('card_number')?.addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    let formattedValue = '';
    for(let i = 0; i < value.length; i++) {
        if(i > 0 && i % 4 === 0) {
            formattedValue += ' ';
        }
        formattedValue += value[i];
    }
    e.target.value = formattedValue;
});

// Add expiry date formatting
document.getElementById('expiry_date')?.addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value.length >= 2) {
        value = value.substring(0,2) + '/' + value.substring(2);
    }
    e.target.value = value;
});

// Add CVV validation
document.getElementById('cvv')?.addEventListener('input', function(e) {
    e.target.value = e.target.value.replace(/\D/g, '');
});

// Add phone number validation
document.getElementById('contact_number')?.addEventListener('input', function(e) {
    e.target.value = e.target.value.replace(/\D/g, '').substring(0, 10);
});
</script>

<?php require_once 'includes/footer.php'; ?> 