<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get user's orders
try {
    $stmt = $pdo->prepare("
        SELECT o.*, 
               COUNT(oi.id) as total_items,
               GROUP_CONCAT(DISTINCT oi.type) as order_types,
               CASE 
                   WHEN EXISTS (
                       SELECT 1 FROM order_items oi2 
                       WHERE oi2.order_id = o.id AND oi2.type = 'rental'
                   ) THEN (
                       SELECT SUM(b.price * oi3.quantity)
                       FROM order_items oi3
                       JOIN books b ON oi3.book_id = b.id
                       WHERE oi3.order_id = o.id AND oi3.type = 'rental'
                   )
                   ELSE o.total_amount
               END as display_amount
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.user_id = ? 
        GROUP BY o.id 
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error fetching orders: " . $e->getMessage();
}

require_once 'includes/header.php';
?>

<div class="orders-page">
    <div class="container">
        <div class="orders-container">
            <div class="orders-header">
                <h1>My Orders</h1>
                <p class="orders-subtitle">Track and manage your orders</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <h2>No Orders Yet</h2>
                    <p>You haven't placed any orders yet. Start shopping to see your orders here!</p>
                    <a href="books.php" class="browse-btn">
                        <i class="fas fa-book"></i>
                        Browse Books
                    </a>
                </div>
            <?php else: ?>
                <div class="orders-list">
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div class="order-info">
                                    <h3>Order #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></h3>
                                    <div class="order-meta">
                                        <span class="order-date">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo date('F d, Y', strtotime($order['created_at'])); ?>
                                        </span>
                                        <span class="order-items">
                                            <i class="fas fa-box"></i>
                                            <?php echo $order['total_items']; ?> items
                                        </span>
                                        <?php if ($order['transaction_id']): ?>
                                            <span class="transaction-id" title="Click to copy" onclick="copyTransactionId('<?php echo $order['transaction_id']; ?>')">
                                                <i class="fas fa-receipt"></i>
                                                <?php echo substr($order['transaction_id'], 0, 8) . '...'; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="order-status">
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="order-details">
                                <div class="order-summary">
                                    <div class="summary-item">
                                        <span class="label">Total Amount</span>
                                        <div class="order-amount">
                                            <span class="amount-label">Total Amount</span>
                                            <span class="amount-value">₹<?php echo number_format($order['display_amount'], 2); ?></span>
                                            <?php if (strpos($order['order_types'], 'rental') !== false): ?>
                                                <span class="amount-note">(Security Deposit)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="summary-item">
                                        <span class="label">Payment Method</span>
                                        <span class="value">
                                            <?php
                                            $payment_icons = [
                                                'card' => '<i class="fas fa-credit-card"></i> Card',
                                                'upi' => '<i class="fas fa-mobile-alt"></i> UPI',
                                                'cash' => '<i class="fas fa-money-bill-wave"></i> Cash'
                                            ];
                                            echo $payment_icons[$order['payment_method']] ?? ucfirst($order['payment_method']);
                                            ?>
                                        </span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="label">Order Type</span>
                                        <span class="value">
                                            <?php
                                            $types = explode(',', $order['order_types']);
                                            foreach ($types as $type) {
                                                echo '<span class="type-badge ' . $type . '">' . ucfirst($type) . '</span>';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="order-actions">
                                    <a href="view_order.php?id=<?php echo $order['id']; ?>" class="view-details-btn">
                                        <i class="fas fa-eye"></i>
                                        View Details
                                    </a>
                                    <?php if ($order['status'] === 'delivered'): ?>
                                        <button type="button" class="track-order-btn">
                                            <i class="fas fa-truck"></i>
                                            Track Order
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Order Details Modal -->
                        <div class="modal fade" id="orderModal<?php echo $order['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">
                                            Order #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?> Details
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="order-items-list">
                                            <?php
                                            $stmt = $pdo->prepare("
                                                SELECT oi.*, b.title, b.image 
                                                FROM order_items oi 
                                                JOIN books b ON oi.book_id = b.id 
                                                WHERE oi.order_id = ?
                                            ");
                                            $stmt->execute([$order['id']]);
                                            $items = $stmt->fetchAll();
                                            foreach ($items as $item):
                                                $image_path = $item['image'] ? 'uploads/books/' . $item['image'] : '';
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
                                                        <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                                        <div class="item-meta">
                                                            <span class="item-type <?php echo $item['type']; ?>">
                                                                <i class="fas <?php echo $item['type'] === 'rental' ? 'fa-clock' : 'fa-shopping-bag'; ?>"></i>
                                                                <?php echo ucfirst($item['type']); ?>
                                                            </span>
                                                            <span class="item-quantity">
                                                                <i class="fas fa-times"></i> <?php echo $item['quantity']; ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="item-price">
                                                        <span class="price-amount">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <div class="order-info-section">
                                            <div class="info-group">
                                                <h6>Shipping Address</h6>
                                                <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                                            </div>
                                            <div class="info-group">
                                                <h6>Payment Details</h6>
                                                <p>
                                                    <strong>Method:</strong> 
                                                    <?php echo $payment_icons[$order['payment_method']] ?? ucfirst($order['payment_method']); ?><br>
                                                    <?php if ($order['transaction_id']): ?>
                                                        <strong>Transaction ID:</strong> 
                                                        <span class="transaction-id" title="Click to copy" onclick="copyTransactionId('<?php echo $order['transaction_id']; ?>')">
                                                            <?php echo $order['transaction_id']; ?>
                                                            <i class="fas fa-copy"></i>
                                                        </span>
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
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
    .orders-page {
        background: #f8f9fa;
        min-height: 100vh;
        padding: 40px 0;
    }

    .orders-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .orders-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .orders-header h1 {
        font-size: 2.5rem;
        color: #2c3e50;
        margin: 0;
        font-weight: 700;
    }

    .orders-subtitle {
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

    .browse-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 25px;
        background: #3498db;
        color: white;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .browse-btn:hover {
        background: #2980b9;
        transform: translateY(-2px);
        color: white;
    }

    .orders-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .order-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        overflow: hidden;
    }

    .order-header {
        padding: 20px 25px;
        border-bottom: 2px solid #f8f9fa;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .order-info h3 {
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

    .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .status-pending {
        background: #fff3cd;
        color: #856404;
    }

    .status-processing {
        background: #cce5ff;
        color: #004085;
    }

    .status-shipped {
        background: #d4edda;
        color: #155724;
    }

    .status-delivered {
        background: #d1e7dd;
        color: #0f5132;
    }

    .status-cancelled {
        background: #f8d7da;
        color: #721c24;
    }

    .order-details {
        padding: 20px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .order-summary {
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

    .type-badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
        margin-right: 5px;
    }

    .type-badge.purchase {
        background: rgba(46, 204, 113, 0.1);
        color: #27ae60;
    }

    .type-badge.rental {
        background: rgba(52, 152, 219, 0.1);
        color: #2980b9;
    }

    .order-actions {
        display: flex;
        gap: 10px;
    }

    .view-details-btn,
    .track-order-btn {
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

    .view-details-btn {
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
        background: #3498db;
        color: white;
        text-decoration: none;
    }

    .view-details-btn:hover {
        background: #2980b9;
        color: white;
        text-decoration: none;
    }

    .track-order-btn {
        background: #f8f9fa;
        color: #2c3e50;
    }

    .track-order-btn:hover {
        background: #e9ecef;
    }

    .transaction-id {
        cursor: pointer;
        color: #3498db;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 8px;
        background: rgba(52, 152, 219, 0.1);
        border-radius: 4px;
        transition: all 0.3s ease;
    }

    .transaction-id:hover {
        background: rgba(52, 152, 219, 0.2);
    }

    .transaction-id i {
        font-size: 0.8rem;
        opacity: 0.7;
    }

    .order-items-list {
        margin-bottom: 30px;
    }

    .order-item {
        display: grid;
        grid-template-columns: 80px 1fr auto;
        gap: 15px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
        margin-bottom: 10px;
    }

    .item-image {
        width: 80px;
        height: 100px;
        border-radius: 6px;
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
        font-size: 1.5rem;
    }

    .item-details h4 {
        font-size: 1rem;
        color: #2c3e50;
        margin: 0 0 5px;
    }

    .item-meta {
        display: flex;
        gap: 10px;
    }

    .price-amount {
        font-weight: 600;
        color: #2c3e50;
    }

    .order-info-section {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-top: 20px;
    }

    .info-group h6 {
        color: #2c3e50;
        margin: 0 0 10px;
    }

    .info-group p {
        color: #666;
        margin: 0;
        line-height: 1.6;
    }

    .order-amount {
        text-align: right;
    }

    .amount-label {
        display: block;
        color: #7f8c8d;
        font-size: 0.9rem;
        margin-bottom: 4px;
    }

    .amount-value {
        font-size: 1.2rem;
        font-weight: 600;
        color: #2c3e50;
    }

    .amount-note {
        display: block;
        color: #7f8c8d;
        font-size: 0.8rem;
        margin-top: 2px;
    }

    @media (max-width: 768px) {
        .orders-container {
            padding: 0 15px;
        }

        .order-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 15px;
        }

        .order-details {
            flex-direction: column;
            gap: 20px;
        }

        .order-summary {
            flex-direction: column;
            gap: 15px;
        }

        .order-actions {
            width: 100%;
        }

        .view-details-btn,
        .track-order-btn {
            flex: 1;
            justify-content: center;
        }

        .order-info-section {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
function copyTransactionId(id) {
    navigator.clipboard.writeText(id).then(() => {
        alert('Transaction ID copied to clipboard!');
    }).catch(err => {
        console.error('Failed to copy transaction ID:', err);
    });
}
</script>

<?php require_once 'includes/footer.php'; ?> 