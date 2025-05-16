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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate bank details
        if (empty($_POST['account_number']) || empty($_POST['ifsc_code'])) {
            throw new Exception("Please fill in all bank details");
        }

        // Update order with bank details
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET bank_account = ?, 
                bank_ifsc = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $_POST['account_number'],
            $_POST['ifsc_code'],
            $order['id']
        ]);

        // Redirect to payment gateway
        header('Location: payment_gateway.php?order_id=' . $order['id']);
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

require_once 'includes/header.php';
?>

<div class="bank-details-page">
    <div class="container">
        <div class="bank-details-container">
            <div class="bank-details-header">
                <h1>Bank Details for Rental Payment</h1>
                <p class="subtitle">Please provide your bank account details for the rental deposit</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="bank-details-content">
                <div class="order-summary">
                    <h2>Order Summary</h2>
                    <div class="summary-details">
                        <div class="summary-row">
                            <span>Order ID</span>
                            <span>#<?php echo $order_id; ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Rent per Day</span>
                            <span>₹<?php echo number_format($order['rent_per_day'], 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Duration</span>
                            <span><?php echo $order['rental_days']; ?> days</span>
                        </div>
                        <div class="summary-row">
                            <span>Rental Cost</span>
                            <span>₹<?php echo number_format($order['total_rent'], 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Security Deposit</span>
                            <span>₹<?php echo number_format($order['deposit_amount'], 2); ?></span>
                        </div>
                        <div class="summary-row total">
                            <span>Total Amount</span>
                            <span>₹<?php echo number_format($order['deposit_amount'], 2); ?></span>
                        </div>
                    </div>
                    <div class="deposit-note">
                        <i class="fas fa-info-circle"></i>
                        <p>Note: The rental charges (₹<?php echo number_format($order['total_rent'], 2); ?>) will be deducted from the deposit when you return the book. The remaining amount will be refunded to your account.</p>
                    </div>
                </div>

                <form method="POST" action="bank_details.php?order_id=<?php echo $order_id; ?>" class="bank-form">
                    <div class="form-group">
                        <label for="account_holder">Account Holder Name</label>
                        <input type="text" 
                               id="account_holder" 
                               name="account_holder" 
                               class="form-control" 
                               required 
                               placeholder="Enter account holder name">
                    </div>

                    <div class="form-group">
                        <label for="account_number">Bank Account Number</label>
                        <input type="text" 
                               id="account_number" 
                               name="account_number" 
                               class="form-control" 
                               placeholder="Enter your bank account number"
                               pattern="[0-9]{9,18}"
                               title="Account number should be between 9-18 digits"
                               required>
                        <div class="form-text">
                            <i class="fas fa-info-circle"></i>
                            Enter your 9-18 digit bank account number
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="ifsc_code">IFSC Code</label>
                        <input type="text" 
                               id="ifsc_code" 
                               name="ifsc_code" 
                               class="form-control" 
                               placeholder="Enter your bank's IFSC code"
                               pattern="^[A-Z]{4}0[A-Z0-9]{6}$"
                               title="IFSC code should be 11 characters (e.g., SBIN0001234)"
                               required>
                        <div class="form-text">
                            <i class="fas fa-info-circle"></i>
                            Enter your 11-character IFSC code (e.g., SBIN0001234)
                        </div>
                    </div>

                    <div class="form-info">
                        <i class="fas fa-info-circle"></i>
                        <p>Your bank details will be used for the rental deposit. After submitting these details, you will be redirected to the payment gateway to complete the payment.</p>
                    </div>

                    <button type="submit" class="submit-btn">
                        <i class="fas fa-arrow-right"></i>
                        Proceed to Payment
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.bank-details-page {
    background: #f8f9fa;
    min-height: 100vh;
    padding: 40px 0;
}

.bank-details-container {
    max-width: 800px;
    margin: 0 auto;
    background: white;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    padding: 30px;
}

.bank-details-header {
    text-align: center;
    margin-bottom: 30px;
}

.bank-details-header h1 {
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

.bank-form {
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
    .bank-details-container {
        margin: 0 15px;
        padding: 20px;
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
</style>

<script>
function copyUPI() {
    const upiId = 'yourstore@upi';
    navigator.clipboard.writeText(upiId).then(() => {
        alert('UPI ID copied to clipboard!');
    }).catch(err => {
        console.error('Failed to copy UPI ID:', err);
    });
}

// Add validation for account number and IFSC code
document.addEventListener('DOMContentLoaded', function() {
    const accountInput = document.getElementById('account_number');
    const ifscInput = document.getElementById('ifsc_code');
    const form = document.querySelector('.transaction-form');

    // Account number validation
    accountInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (this.value.length < 9 || this.value.length > 18) {
            this.setCustomValidity('Account number should be between 9-18 digits');
        } else {
            this.setCustomValidity('');
        }
    });

    // IFSC code validation
    ifscInput.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
        const ifscPattern = /^[A-Z]{4}0[A-Z0-9]{6}$/;
        if (!ifscPattern.test(this.value)) {
            this.setCustomValidity('Please enter a valid IFSC code (e.g., SBIN0001234)');
        } else {
            this.setCustomValidity('');
        }
    });

    // Form submission validation
    form.addEventListener('submit', function(e) {
        if (!accountInput.checkValidity() || !ifscInput.checkValidity()) {
            e.preventDefault();
            alert('Please check your account number and IFSC code format');
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 