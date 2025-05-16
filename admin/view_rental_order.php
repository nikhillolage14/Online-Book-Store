<?php
session_start();
require_once '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    header('Location: orders.php');
    exit();
}

// Get rental order details
try {
    // Get order and customer details
    $stmt = $pdo->prepare("
        SELECT 
            o.*,
            COALESCE(o.status, 'pending') as status,
            u.username,
            u.email
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND EXISTS (
            SELECT 1 FROM order_items oi 
            WHERE oi.order_id = o.id AND oi.type = 'rental'
        )
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        header('Location: orders.php');
        exit();
    }

    // Get rental items
    $stmt = $pdo->prepare("
        SELECT 
            oi.*,
            b.title,
            b.author,
            COALESCE(oi.rental_days, 0) as rental_days,
            DATEDIFF(CURRENT_DATE, o.created_at) as current_rental_days,
            DATE_ADD(o.created_at, INTERVAL COALESCE(oi.rental_days, 0) DAY) as return_date
        FROM order_items oi
        JOIN books b ON oi.book_id = b.id
        JOIN orders o ON oi.order_id = o.id
        WHERE oi.order_id = ? AND oi.type = 'rental'
    ");
    $stmt->execute([$order_id]);
    $rental_items = $stmt->fetchAll();

    // Get bank details
    $stmt = $pdo->prepare("
        SELECT * FROM bank_details 
        WHERE order_id = ?
    ");
    $stmt->execute([$order_id]);
    $bank_details = $stmt->fetch();

} catch(PDOException $e) {
    $error = $e->getMessage();
}

require_once 'includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Rental Order Details</h2>
        <a href="orders.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Orders
        </a>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Order Information -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Order Information</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Order ID:</strong> #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?>
                    </div>
                    <div class="mb-3">
                        <strong>Order Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?>
                    </div>
                    <div class="mb-3">
                        <strong>Status:</strong>
                        <?php 
                        $status = strtolower($order['status'] ?? 'pending');
                        ?>
                        <span class="status-badge <?php echo $status; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                        </span>
                    </div>
                    <div class="mb-3">
                        <strong>Total Amount:</strong> ₹<?php echo number_format($order['total_amount'], 2); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Information -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Customer Information</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Name:</strong> <?php echo htmlspecialchars($order['username']); ?>
                    </div>
                    <div class="mb-3">
                        <strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Rental Items -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Rental Items</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Author</th>
                            <th>Quantity</th>
                            <th>Total Days</th>
                            <th>Price/Day</th>
                            <th>Days Used</th>
                            <th>Total Amount</th>
                            <th>Return Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rental_items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['title']); ?></td>
                                <td><?php echo htmlspecialchars($item['author']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo $item['rental_days']; ?></td>
                                <td>₹<?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['current_rental_days']; ?></td>
                                <td>₹<?php echo number_format($item['price'] * $item['current_rental_days'] * $item['quantity'], 2); ?></td>
                                <td>
                                    <?php 
                                    if ($item['return_date']) {
                                        echo date('F j, Y', strtotime($item['return_date']));
                                    } else {
                                        echo 'Not set';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bank Details -->
    <?php if ($bank_details): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Bank Details for Refund</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <strong>Account Holder:</strong>
                        <p><?php echo htmlspecialchars($bank_details['account_holder']); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <strong>Account Number:</strong>
                        <p><?php echo htmlspecialchars($bank_details['account_number']); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <strong>IFSC Code:</strong>
                        <p><?php echo htmlspecialchars($bank_details['ifsc_code']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Order Actions -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Order Actions</h5>
        </div>
        <div class="card-body">
            <?php if ($order['status'] === 'pending'): ?>
                <button class="btn btn-success" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'processing')">
                    <i class="fas fa-check"></i> Process Order
                </button>
            <?php elseif ($order['status'] === 'processing'): ?>
                <button class="btn btn-primary" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'completed')">
                    <i class="fas fa-check-double"></i> Mark as Completed
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.status-badge {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 500;
}

.status-badge.pending {
    background: #fff3cd;
    color: #856404;
}

.status-badge.processing {
    background: #cce5ff;
    color: #004085;
}

.status-badge.completed {
    background: #d4edda;
    color: #155724;
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 4px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
}

.btn-success {
    background: #28a745;
    color: white;
    border: none;
}

.btn-success:hover {
    background: #218838;
    color: white;
}

.btn-primary {
    background: #007bff;
    color: white;
    border: none;
}

.btn-primary:hover {
    background: #0056b3;
    color: white;
}

.btn-secondary {
    background: #6c757d;
    color: white;
    border: none;
}

.btn-secondary:hover {
    background: #5a6268;
    color: white;
}
</style>

<script>
function updateOrderStatus(orderId, status) {
    if (confirm('Are you sure you want to update the order status?')) {
        fetch('update_order_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `order_id=${orderId}&status=${status}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error updating order status: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating order status');
        });
    }
}
</script>

<?php require_once 'includes/footer.php'; ?> 