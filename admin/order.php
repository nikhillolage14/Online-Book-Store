<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get all orders with user details
$stmt = $pdo->query("
    SELECT o.*, u.username, u.email,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="orders-page">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-shopping-cart"></i> Orders Management</h1>
            <div class="header-actions">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="orderSearch" placeholder="Search orders...">
                </div>
                <div class="filter-box">
                    <select id="statusFilter">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="orders-grid">
            <?php foreach ($orders as $order): ?>
                <div class="order-card" data-status="<?php echo $order['status']; ?>">
                    <div class="order-header">
                        <div class="order-id">
                            <i class="fas fa-hashtag"></i>
                            #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?>
                        </div>
                        <div class="order-status <?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </div>
                    </div>
                    
                    <div class="order-info">
                        <div class="info-row">
                            <i class="fas fa-user"></i>
                            <span><?php echo htmlspecialchars($order['username']); ?></span>
                        </div>
                        <div class="info-row">
                            <i class="fas fa-envelope"></i>
                            <span><?php echo htmlspecialchars($order['email']); ?></span>
                        </div>
                        <div class="info-row">
                            <i class="fas fa-box"></i>
                            <span><?php echo $order['item_count']; ?> items</span>
                        </div>
                        <div class="info-row">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                        <div class="info-row">
                            <i class="fas fa-calendar"></i>
                            <span><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></span>
                        </div>
                    </div>

                    <div class="order-actions">
                        <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn-view">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                        <div class="status-actions">
                            <button class="btn-status" onclick="updateStatus(<?php echo $order['id']; ?>, 'processing')" 
                                    <?php echo $order['status'] === 'processing' ? 'disabled' : ''; ?>>
                                <i class="fas fa-cog"></i>
                            </button>
                            <button class="btn-status" onclick="updateStatus(<?php echo $order['id']; ?>, 'completed')"
                                    <?php echo $order['status'] === 'completed' ? 'disabled' : ''; ?>>
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn-status" onclick="updateStatus(<?php echo $order['id']; ?>, 'cancelled')"
                                    <?php echo $order['status'] === 'cancelled' ? 'disabled' : ''; ?>>
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
.orders-page {
    background: linear-gradient(135deg, #f6f9fc 0%, #eef2f7 100%);
    min-height: 100vh;
    padding: 30px 0;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    background: white;
    padding: 25px;
    border-radius: 20px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
}

.page-header h1 {
    font-size: 2rem;
    color: #1a237e;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 700;
}

.page-header h1 i {
    color: #3f51b5;
    font-size: 1.8rem;
}

.header-actions {
    display: flex;
    gap: 20px;
}

.search-box {
    position: relative;
}

.search-box i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #7986cb;
}

.search-box input {
    padding: 12px 15px 12px 40px;
    border: 2px solid #e8eaf6;
    border-radius: 12px;
    font-size: 1rem;
    width: 280px;
    transition: all 0.3s ease;
    background: #f5f7ff;
}

.search-box input:focus {
    border-color: #3f51b5;
    outline: none;
    box-shadow: 0 0 0 4px rgba(63, 81, 181, 0.1);
    background: white;
}

.filter-box select {
    padding: 12px 20px;
    border: 2px solid #e8eaf6;
    border-radius: 12px;
    font-size: 1rem;
    background: #f5f7ff;
    cursor: pointer;
    transition: all 0.3s ease;
    color: #1a237e;
}

.filter-box select:focus {
    border-color: #3f51b5;
    outline: none;
    box-shadow: 0 0 0 4px rgba(63, 81, 181, 0.1);
    background: white;
}

.orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
    gap: 25px;
}

.order-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    overflow: hidden;
    transition: all 0.3s ease;
    border: 1px solid #e8eaf6;
}

.order-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    border-color: #c5cae9;
}

.order-header {
    padding: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid #f5f7ff;
    background: #fafbff;
}

.order-id {
    font-size: 1.2rem;
    color: #1a237e;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}

.order-id i {
    color: #3f51b5;
}

.order-status {
    padding: 8px 16px;
    border-radius: 30px;
    font-size: 0.95rem;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.order-status.pending {
    background: #fff8e1;
    color: #ff8f00;
}

.order-status.processing {
    background: #e3f2fd;
    color: #1976d2;
}

.order-status.completed {
    background: #e8f5e9;
    color: #2e7d32;
}

.order-status.cancelled {
    background: #ffebee;
    color: #c62828;
}

.order-info {
    padding: 25px;
    background: white;
}

.info-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 15px;
    color: #455a64;
    font-size: 1.05rem;
}

.info-row:last-child {
    margin-bottom: 0;
}

.info-row i {
    width: 24px;
    color: #3f51b5;
    font-size: 1.1rem;
}

.order-actions {
    padding: 25px;
    border-top: 2px solid #f5f7ff;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fafbff;
}

.btn-view {
    background: #3f51b5;
    color: white;
    padding: 12px 20px;
    border-radius: 12px;
    text-decoration: none;
    font-size: 1rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(63, 81, 181, 0.2);
}

.btn-view:hover {
    background: #303f9f;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(63, 81, 181, 0.3);
}

.status-actions {
    display: flex;
    gap: 10px;
}

.btn-status {
    width: 40px;
    height: 40px;
    border: none;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1rem;
    background: white;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.btn-status:not([disabled]) {
    background: white;
    color: #3f51b5;
}

.btn-status:not([disabled]):hover {
    background: #f5f7ff;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.btn-status[disabled] {
    background: #f5f7ff;
    color: #9fa8da;
    cursor: not-allowed;
    box-shadow: none;
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        gap: 20px;
        padding: 20px;
    }

    .header-actions {
        width: 100%;
        flex-direction: column;
    }

    .search-box input {
        width: 100%;
    }

    .orders-grid {
        grid-template-columns: 1fr;
    }

    .order-card {
        margin: 0 10px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('orderSearch');
    const statusFilter = document.getElementById('statusFilter');
    const orderCards = document.querySelectorAll('.order-card');

    function filterOrders() {
        const searchTerm = searchInput.value.toLowerCase();
        const statusValue = statusFilter.value.toLowerCase();

        orderCards.forEach(card => {
            const orderId = card.querySelector('.order-id').textContent.toLowerCase();
            const username = card.querySelector('.info-row:nth-child(1) span').textContent.toLowerCase();
            const email = card.querySelector('.info-row:nth-child(2) span').textContent.toLowerCase();
            const status = card.dataset.status;

            const matchesSearch = orderId.includes(searchTerm) || 
                                username.includes(searchTerm) || 
                                email.includes(searchTerm);
            const matchesStatus = !statusValue || status === statusValue;

            card.style.display = matchesSearch && matchesStatus ? 'block' : 'none';
        });
    }

    searchInput.addEventListener('input', filterOrders);
    statusFilter.addEventListener('change', filterOrders);
});

function updateStatus(orderId, status) {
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
                alert('Error updating order status');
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