<?php
require_once '../config/database.php';
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle refund processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_id'], $_POST['action'])) {
    $return_id = $_POST['return_id'];
    $action = $_POST['action'];
    
    try {
        $pdo->beginTransaction();
        
        // Get return request details
        $stmt = $pdo->prepare("SELECT * FROM return_requests WHERE id = ?");
        $stmt->execute([$return_id]);
        $return_request = $stmt->fetch();
        
        if (!$return_request) {
            throw new Exception("Return request not found");
        }
        
        if ($action === 'refund_processed') {
            // Update return request status
            $stmt = $pdo->prepare("
                UPDATE return_requests 
                SET status = 'completed',
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$return_id]);
            
            $_SESSION['success_message'] = "Refund has been marked as processed successfully.";
        }
        
        $pdo->commit();
        header("Location: approved_returns.php");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Fetch all approved return requests
$stmt = $pdo->query("
    SELECT rr.id, rr.order_id, rr.user_id, rr.book_id, rr.return_reason,
           rr.status, rr.created_at as request_date,
           u.username, u.email, b.title, o.id as order_id,
           oi.rental_days, oi.price as rental_price_per_day,
           (oi.price * oi.rental_days) as calculated_rent_amount,
           (b.price * oi.quantity) as original_deposit,
           bd.account_holder, bd.account_number, bd.ifsc_code
    FROM return_requests rr
    JOIN users u ON rr.user_id = u.id
    JOIN books b ON rr.book_id = b.id
    JOIN orders o ON rr.order_id = o.id
    JOIN order_items oi ON o.id = oi.order_id AND oi.book_id = rr.book_id
    LEFT JOIN bank_details bd ON o.id = bd.order_id
    WHERE rr.status = 'approved'
    ORDER BY rr.created_at DESC
");
$approved_returns = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="container my-4">
    <h2>Approved Return Requests</h2>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <?php 
            echo htmlspecialchars($_SESSION['success_message']);
            unset($_SESSION['success_message']);
            ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($approved_returns)): ?>
        <div class="alert alert-info">No approved return requests found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Book</th>
                        <th>Order ID</th>
                        <th>Return Details</th>
                        <th>Refund Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($approved_returns as $return): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($return['username']); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($return['email']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($return['title']); ?></td>
                        <td>#<?php echo str_pad($return['order_id'], 8, '0', STR_PAD_LEFT); ?></td>
                        <td>
                            <div class="return-details">
                                <div>Days Rented: <?php echo $return['rental_days']; ?> days</div>
                                <div>Total Rent: ₹<?php echo number_format($return['calculated_rent_amount'], 2); ?></div>
                                <div>Original Deposit: ₹<?php echo number_format($return['original_deposit'], 2); ?></div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-success">Completed</span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<style>
    .return-details {
        background: #f8f9fa;
        padding: 10px;
        border-radius: 6px;
        font-size: 0.9rem;
    }
    .return-details > div {
        margin-bottom: 5px;
    }
    .refund-note {
        font-size: 0.85rem;
        color: #666;
        padding: 5px;
        background: #f8f9fa;
        border-radius: 4px;
    }
    .bank-details {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 6px;
        font-size: 0.9rem;
    }
    .bank-details > div {
        margin-bottom: 8px;
    }
</style>

<script>
// Remove the validateForm function since we no longer need it
</script>

<?php require_once 'includes/footer.php'; ?> 