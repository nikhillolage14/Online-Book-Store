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
    header('Location: orders.php');
    exit();
}

$order_id = $_GET['id'];

// Fetch order details
$stmt = $pdo->prepare("
    SELECT o.*, u.username, u.email
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit();
}

// Fetch order items
$stmt = $pdo->prepare("
    SELECT oi.*, b.title, b.author, b.image
    FROM order_items oi
    JOIN books b ON oi.book_id = b.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Order Details #<?php echo $order['id']; ?></h1>
        <a href="orders.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Back to Orders
        </a>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h4>Order Items</h4>
                </div>
                <div class="card-body">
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
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if ($item['image']): ?>
                                                    <img src="uploads/books/<?php echo $item['image']; ?>" 
                                                         alt="<?php echo htmlspecialchars($item['title']); ?>"
                                                         class="me-3" style="width: 50px; height: 75px; object-fit: cover;">
                                                <?php endif; ?>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($item['title']); ?></strong><br>
                                                    <small class="text-muted">by <?php echo htmlspecialchars($item['author']); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo ucfirst($item['type']); ?></td>
                                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-end"><strong>Total Amount:</strong></td>
                                    <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h4>Order Information</h4>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Order Status</dt>
                        <dd class="col-sm-8">
                            <span class="badge bg-<?php 
                                $status_class = 'secondary';
                                switch($order['status']) {
                                    case 'pending':
                                        $status_class = 'warning';
                                        break;
                                    case 'processing':
                                        $status_class = 'info';
                                        break;
                                    case 'shipped':
                                        $status_class = 'primary';
                                        break;
                                    case 'delivered':
                                    case 'paid':
                                        $status_class = 'success';
                                        break;
                                    case 'cancelled':
                                        $status_class = 'danger';
                                        break;
                                }
                                echo $status_class;
                            ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </dd>

                        <dt class="col-sm-4">Order Date</dt>
                        <dd class="col-sm-8"><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></dd>

                        <dt class="col-sm-4">Payment Method</dt>
                        <dd class="col-sm-8"><?php echo ucfirst($order['payment_method']); ?></dd>

                        <dt class="col-sm-4">Shipping Address</dt>
                        <dd class="col-sm-8"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 