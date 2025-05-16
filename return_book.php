<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$error = '';
$success = '';

// Get user's rental orders
$stmt = $pdo->prepare("
    SELECT o.*, oi.book_id, oi.quantity, oi.rental_days, oi.price as rental_price_per_day,
           b.title, b.price as book_price,
           rr.id as return_id, rr.status as return_status, rr.return_reason, 
           rr.created_at as return_date,
           (b.price * oi.quantity) as paid_deposit
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN books b ON oi.book_id = b.id
    LEFT JOIN return_requests rr ON o.id = rr.order_id
    WHERE o.user_id = ? 
    AND o.status = 'delivered'
    AND oi.type = 'rental'
    ORDER BY o.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$rental_orders = $stmt->fetchAll();

// Handle return submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'];
    $return_type = $_POST['return_type']; // 'return' or 'purchase'
    
    try {
        $pdo->beginTransaction();
        
        // Get order details
        $stmt = $pdo->prepare("
            SELECT o.*, oi.book_id, oi.type, oi.rental_days, oi.quantity,
                   b.title, b.rent_price, b.price as book_price,
                   o.deposit_amount as paid_deposit
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN books b ON oi.book_id = b.id
            WHERE o.id = ? AND o.user_id = ?
        ");
        $stmt->execute([$order_id, $_SESSION['user_id']]);
        $order = $stmt->fetch();
        
        if (!$order) {
            throw new Exception("Order not found");
        }
        
        $deposit = $order['paid_deposit'] ?? 0;
        $rental_price_per_day = $order['rent_price'] ?? 0;
        $rental_days = $order['rental_days'] ?? 0;
        $quantity = $order['quantity'] ?? 1;
        
        $total_rent_amount = $rental_price_per_day * $rental_days * $quantity;
        $refund = $deposit - $total_rent_amount;
        
        echo number_format($total_rent_amount ?? 0, 2);
        
        if ($return_type === 'return') {
            // Insert return request record
            $stmt = $pdo->prepare("
                INSERT INTO return_requests (
                    order_id, user_id, book_id, return_reason, status
                ) VALUES (?, ?, ?, 'Return request submitted', 'pending')
            ");
            $stmt->execute([
                $order_id, $_SESSION['user_id'], $order['book_id']
            ]);
            
            $success = "Return request submitted successfully. Your deposit return will be processed after verification.";
        } else {
            // Handle purchase request
            if (empty($_POST['account_number']) || empty($_POST['ifsc_code']) || 
                empty($_POST['bank_name']) || empty($_POST['account_holder'])) {
                throw new Exception("All bank details are required");
            }
            
            // Calculate purchase amount (book price - rent paid)
            $purchase_amount = $order['book_price'] - $total_rent_amount;
            
            // Insert rental purchase record
            $stmt = $pdo->prepare("
                INSERT INTO rental_purchases (
                    order_id, account_number, ifsc_code, 
                    bank_name, account_holder, purchase_amount, status
                ) VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([
                $order_id,
                $_POST['account_number'],
                $_POST['ifsc_code'],
                $_POST['bank_name'],
                $_POST['account_holder'],
                $purchase_amount
            ]);
            
            $success = "Purchase request submitted successfully. The remaining amount will be refunded to your account after verification.";
        }
        
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

require_once 'includes/header.php';
?>

<div class="return-books-page">
    <div class="container">
        <div class="return-books-container">
            <div class="return-books-header">
                <h1>Return Rented Books</h1>
                <p class="return-books-subtitle">Return your rented books or purchase them</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($rental_orders)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h2>No Active Rentals</h2>
                    <p>You don't have any books currently on rent.</p>
                </div>
            <?php else: ?>
                <div class="rental-orders-list">
                    <?php foreach ($rental_orders as $order): 
                        $total_rent_amount = $order['rental_price_per_day'] * $order['rental_days'] * $order['quantity'];
                    ?>
                        <div class="rental-order-card">
                            <div class="order-header">
                                <h3><?php echo htmlspecialchars($order['title']); ?></h3>
                                <div class="order-meta">
                                    <span class="order-date">
                                        <i class="fas fa-calendar"></i>
                                        Rented on <?php echo date('F d, Y', strtotime($order['created_at'])); ?>
                                    </span>
                                    <span class="days-rented">
                                        <i class="fas fa-clock"></i>
                                        <?php echo $order['rental_days']; ?> days
                                    </span>
                                </div>
                            </div>

                            <div class="order-details">
                                <div class="rental-summary">
                                    <div class="summary-item">
                                        <span class="label">Rental Price (per day)</span>
                                        <span class="value">₹<?php echo number_format($order['rental_price_per_day'] ?? 0, 2); ?></span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="label">Total Rent Amount</span>
                                        <span class="value">₹<?php echo number_format($total_rent_amount ?? 0, 2); ?></span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="label">Deposit Amount Paid</span>
                                        <span class="value">₹<?php echo number_format($order['paid_deposit'], 2); ?></span>
                                    </div>
                                    <?php if ($order['return_id']): ?>
                                        <div class="summary-item">
                                            <span class="label">Return Status</span>
                                            <span class="value status-badge <?php echo $order['return_status']; ?>">
                                                <?php echo ucfirst($order['return_status']); ?>
                                            </span>
                                        </div>
                                        <?php if ($order['return_status'] === 'approved'): ?>
                                            <div class="summary-item">
                                                <span class="label">Refund Amount</span>
                                                <span class="value">₹<?php echo number_format($order['adjusted_amount'], 2); ?></span>
                                            </div>
                                            <?php if ($order['return_reason']): ?>
                                                <div class="summary-item">
                                                    <span class="label">Return Reason</span>
                                                    <span class="value note"><?php echo htmlspecialchars($order['return_reason']); ?></span>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <?php if (!$order['return_id']): ?>
                                    <div class="return-actions">
                                        <button type="button" 
                                                class="return-btn" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#returnModal<?php echo $order['id']; ?>">
                                            <i class="fas fa-undo"></i>
                                            Return Book
                                        </button>
                                        <button type="button" 
                                                class="purchase-btn" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#purchaseModal<?php echo $order['id']; ?>">
                                            <i class="fas fa-shopping-cart"></i>
                                            Purchase Book
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Return Modal -->
                        <div class="modal fade" id="returnModal<?php echo $order['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Return Book</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <input type="hidden" name="return_type" value="return">
                                            
                                            <div class="return-summary">
                                                <h6>Return Summary</h6>
                                                <div class="summary-row">
                                                    <span>Days Rented:</span>
                                                    <span><?php echo $order['rental_days']; ?> days</span>
                                                </div>
                                                <div class="summary-row">
                                                    <span>Total Rent Amount:</span>
                                                    <span>₹<?php echo number_format($total_rent_amount ?? 0, 2); ?></span>
                                                </div>
                                                <div class="summary-row">
                                                    <span>Deposit Amount:</span>
                                                    <span>₹<?php echo number_format($order['paid_deposit'], 2); ?></span>
                                                </div>
                                                <div class="summary-row total">
                                                    <span>Amount to be Returned:</span>
                                                    <span>₹<?php echo number_format($order['paid_deposit'] - $total_rent_amount, 2); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Confirm Return</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Purchase Modal -->
                        <div class="modal fade" id="purchaseModal<?php echo $order['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Purchase Book</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <input type="hidden" name="return_type" value="purchase">
                                            
                                            <div class="purchase-summary mb-4">
                                                <h6>Purchase Summary</h6>
                                                <div class="summary-row">
                                                    <span>Book Price:</span>
                                                    <span>₹<?php echo number_format($order['book_price'], 2); ?></span>
                                                </div>
                                                <div class="summary-row">
                                                    <span>Rent Paid:</span>
                                                    <span>₹<?php echo number_format($total_rent_amount ?? 0, 2); ?></span>
                                                </div>
                                                <div class="summary-row total">
                                                    <span>Remaining Amount:</span>
                                                    <span>₹<?php echo number_format($order['book_price'] - $total_rent_amount, 2); ?></span>
                                                </div>
                                            </div>

                                            <div class="bank-details">
                                                <h6>Bank Details for Refund</h6>
                                                <div class="mb-3">
                                                    <label class="form-label">Account Number</label>
                                                    <input type="text" name="account_number" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">IFSC Code</label>
                                                    <input type="text" name="ifsc_code" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Bank Name</label>
                                                    <input type="text" name="bank_name" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Account Holder Name</label>
                                                    <input type="text" name="account_holder" class="form-control" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Confirm Purchase</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .return-books-page {
        background: #f8f9fa;
        min-height: 100vh;
        padding: 40px 0;
    }

    .return-books-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .return-books-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .return-books-header h1 {
        font-size: 2.5rem;
        color: #2c3e50;
        margin: 0;
        font-weight: 700;
    }

    .return-books-subtitle {
        color: #7f8c8d;
        margin: 10px 0 0;
        font-size: 1.1rem;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 15px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .empty-icon {
        font-size: 4rem;
        color: #bdc3c7;
        margin-bottom: 20px;
    }

    .empty-state h2 {
        color: #2c3e50;
        margin-bottom: 10px;
    }

    .empty-state p {
        color: #7f8c8d;
        margin-bottom: 30px;
    }

    .rental-orders-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .rental-order-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        overflow: hidden;
    }

    .order-header {
        padding: 20px 25px;
        border-bottom: 2px solid #f8f9fa;
    }

    .order-header h3 {
        font-size: 1.2rem;
        color: #2c3e50;
        margin: 0 0 10px;
    }

    .order-meta {
        display: flex;
        gap: 20px;
        color: #7f8c8d;
        font-size: 0.9rem;
    }

    .order-meta span {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .order-details {
        padding: 20px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .rental-summary {
        display: flex;
        gap: 30px;
    }

    .summary-item {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .summary-item .label {
        color: #7f8c8d;
        font-size: 0.9rem;
    }

    .summary-item .value {
        color: #2c3e50;
        font-weight: 600;
    }

    .return-actions {
        display: flex;
        gap: 10px;
    }

    .return-btn,
    .purchase-btn {
        padding: 8px 15px;
        border: none;
        border-radius: 6px;
        font-size: 0.9rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .return-btn {
        background: #3498db;
        color: white;
    }

    .return-btn:hover {
        background: #2980b9;
    }

    .purchase-btn {
        background: #2ecc71;
        color: white;
    }

    .purchase-btn:hover {
        background: #27ae60;
    }

    .return-summary,
    .purchase-summary {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        color: #666;
    }

    .summary-row.total {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid #dee2e6;
        font-weight: 600;
        color: #2c3e50;
    }

    .bank-details {
        margin-top: 20px;
    }

    .status-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.875rem;
        font-weight: 500;
    }

    .status-badge.pending {
        background: #ffeeba;
        color: #856404;
    }

    .status-badge.approved {
        background: #d4edda;
        color: #155724;
    }

    .status-badge.rejected {
        background: #f8d7da;
        color: #721c24;
    }

    .summary-item .note {
        font-style: italic;
        color: #666;
        font-size: 0.9rem;
        line-height: 1.4;
    }

    @media (max-width: 768px) {
        .return-books-container {
            padding: 0 15px;
        }

        .order-details {
            flex-direction: column;
            gap: 20px;
        }

        .rental-summary {
            flex-direction: column;
            gap: 15px;
        }

        .return-actions {
            width: 100%;
        }

        .return-btn,
        .purchase-btn {
            flex: 1;
            justify-content: center;
        }
    }
</style>

<?php require_once 'includes/footer.php'; ?> 