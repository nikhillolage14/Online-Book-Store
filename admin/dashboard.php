<?php
session_start();
require_once '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Set current page for navigation
$current_page = 'dashboard';

// Initialize variables
$total_books = 0;
$total_users = 0;
$total_orders = 0;
$total_revenue = 0;
$low_stock_books = [];
$error = null;

// Get statistics
try {
    // Total books
    $stmt = $pdo->query("SELECT COUNT(*) FROM books");
    $total_books = $stmt->fetchColumn();

    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' OR role IS NULL");
    $total_users = $stmt->fetchColumn();

    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $total_orders = $stmt->fetchColumn();

    // Total revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total_revenue FROM orders WHERE status != 'cancelled'");
    $total_revenue = $stmt->fetch()['total_revenue'];

    // Get low stock books (less than 5 copies)
    $stmt = $pdo->query("
        SELECT b.*, 
               COALESCE(COUNT(DISTINCT oi.id), 0) as order_count,
               (
                   SELECT COALESCE(COUNT(*), 0) 
                   FROM order_items 
                   WHERE book_id = b.id 
                   AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
               ) as recent_orders
        FROM books b
        LEFT JOIN order_items oi ON b.id = oi.book_id
        WHERE b.stock < 5
        GROUP BY b.id, b.title, b.author, b.stock, b.price, b.category_id, b.image
        ORDER BY b.stock ASC, recent_orders DESC
    ");
    $low_stock_books = $stmt->fetchAll();

} catch(PDOException $e) {
    $error = $e->getMessage();
    error_log("Dashboard Error: " . $e->getMessage());
}                                                               

require_once 'includes/header.php';
?>

<div class="container mt-4">
    <?php if ($error): ?>
    <div class="alert alert-danger" role="alert">
        <i class="fas fa-exclamation-circle"></i> An error occurred while loading the dashboard data: <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>
    
    <div class="dashboard-header mb-4">
        <h2><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h2>
        <p class="text-muted">Welcome back, <?php echo isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin'; ?>!</p>
    </div>

    <div class="row mt-4">
        <div class="col-md-3">
            <div class="stat-card bg-primary">
                <div class="stat-icon">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-info">
                    <h5>Total Books</h5>
                    <h2><?php echo number_format($total_books); ?></h2>
                    <p class="trend up"><i class="fas fa-arrow-up"></i> 12% this month</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-success">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h5>Total Orders</h5>
                    <h2><?php echo number_format($total_orders); ?></h2>
                    <p class="trend up"><i class="fas fa-arrow-up"></i> 8% this month</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-info">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h5>Total Users</h5>
                    <h2><?php echo number_format($total_users); ?></h2>
                    <p class="trend up"><i class="fas fa-arrow-up"></i> 15% this month</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-warning">
                <div class="stat-icon">
                    <i class="fas fa-rupee-sign"></i>
                </div>
                <div class="stat-info">
                    <h5>Total Revenue</h5>
                    <h2>₹<?php echo number_format($total_revenue, 2); ?></h2>
                    <p class="trend up"><i class="fas fa-arrow-up"></i> 20% this month</p>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($low_stock_books)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="dashboard-card">
                <div class="card-header">
                    <h5><i class="fas fa-exclamation-triangle"></i> Low Stock Alerts</h5>
                </div>
                <div class="card-body">
                    <div class="low-stock-grid">
                        <?php foreach ($low_stock_books as $book): ?>
                        <div class="low-stock-item">
                            <div class="book-info">
                                <div class="book-title">
                                    <h6><?php echo htmlspecialchars($book['title']); ?></h6>
                                    <span class="author"><?php echo htmlspecialchars($book['author']); ?></span>
                                </div>
                                <div class="stock-info">
                                    <div class="stock-level <?php echo $book['stock'] == 0 ? 'out-of-stock' : 'low-stock'; ?>">
                                        <i class="fas <?php echo $book['stock'] == 0 ? 'fa-times-circle' : 'fa-exclamation-circle'; ?>"></i>
                                        <?php echo $book['stock']; ?> copies left
                                    </div>
                                    <div class="order-info">
                                        <span class="recent-orders">
                                            <i class="fas fa-shopping-cart"></i>
                                            <?php echo $book['recent_orders']; ?> orders this week
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="action-buttons">
                                <a href="book.php?id=<?php echo $book['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit"></i> Update Stock
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 1rem;
    border-bottom: 2px solid #eee;
}

.dashboard-header h2 {
    margin: 0;
    color: #2c3e50;
    font-size: 1.8rem;
}

.dashboard-header h2 i {
    margin-right: 10px;
    color: #3498db;
}

.stat-card {
    border-radius: 15px;
    padding: 1.5rem;
    color: white;
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-icon {
    font-size: 2.5rem;
    margin-right: 1rem;
    opacity: 0.8;
}

.stat-info h5 {
    margin: 0;
    font-size: 1rem;
    opacity: 0.9;
}

.stat-info h2 {
    margin: 0.5rem 0;
    font-size: 2rem;
    font-weight: bold;
}

.trend {
    font-size: 0.9rem;
    margin: 0;
}

.trend.up {
    color: #2ecc71;
}

.trend.down {
    color: #e74c3c;
}

.dashboard-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 1rem;
}

.card-header {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #eee;
}

.card-header h5 {
    margin: 0;
    color: #2c3e50;
    font-size: 1.1rem;
}

.card-header h5 i {
    margin-right: 8px;
    color: #e74c3c;
}

.card-body {
    padding: 1.5rem;
}

.low-stock-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1rem;
}

.low-stock-item {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 1rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s ease;
}

.low-stock-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.book-info {
    flex: 1;
}

.book-title h6 {
    margin: 0;
    color: #2c3e50;
    font-size: 1rem;
}

.book-title .author {
    color: #6c757d;
    font-size: 0.9rem;
}

.stock-info {
    margin-top: 0.5rem;
    display: flex;
    gap: 1rem;
    align-items: center;
}

.stock-level {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
}

.stock-level.low-stock {
    color: #e67e22;
    background: rgba(230, 126, 34, 0.1);
}

.stock-level.out-of-stock {
    color: #e74c3c;
    background: rgba(231, 76, 60, 0.1);
}

.order-info {
    font-size: 0.9rem;
    color: #6c757d;
}

.recent-orders {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.action-buttons {
    margin-left: 1rem;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

@media (max-width: 768px) {
    .low-stock-grid {
        grid-template-columns: 1fr;
    }
    
    .low-stock-item {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .action-buttons {
        margin-left: 0;
        margin-top: 1rem;
        width: 100%;
    }
    
    .btn-sm {
        width: 100%;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 