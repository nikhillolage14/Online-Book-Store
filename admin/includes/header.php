<?php
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Add this to include the database connection
require_once '../config/database.php';

// Count new/unattended orders (pending or processing)
$new_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'processing')")->fetchColumn();

// Count new rental orders (status = 'processing' and payment_method = 'rental')
$new_rentals = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'processing' AND payment_method = 'rental'")->fetchColumn();

// Count pending return requests
$new_returns = $pdo->query("SELECT COUNT(*) FROM return_requests WHERE status = 'pending'")->fetchColumn();

$stmt = $pdo->prepare("
    SELECT o.*, oi.book_id, oi.quantity, oi.price as rental_price,
           b.title, b.rent_price as rental_price_per_day, b.price as book_price,
           DATEDIFF(CURRENT_DATE, o.created_at) as days_rented
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN books b ON oi.book_id = b.id
    WHERE o.status = 'delivered'
    AND oi.type = 'rental'
    AND NOT EXISTS (
        SELECT 1 FROM return_requests rr 
        WHERE rr.order_id = o.id
    )
    ORDER BY o.created_at DESC
");
$stmt->execute();
$rental_orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Online Book Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-header {
            background: #2c3e50;
            padding: 1rem 0;
            margin-bottom: 2rem;
        }
        .admin-header .navbar-brand {
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
        }
        .admin-header .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        .admin-header .nav-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        .admin-header .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.2);
        }
        .admin-header .user-info {
            color: white;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .admin-header .logout-btn {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            background: rgba(255,255,255,0.1);
            transition: all 0.3s ease;
        }
        .admin-header .logout-btn:hover {
            background: rgba(255,255,255,0.2);
            color: white;
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <nav class="navbar navbar-expand-lg navbar-dark">
                <a class="navbar-brand" href="dashboard.php">
                    <i class="fas fa-book"></i> OBS Admin
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="adminNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'books' ? 'active' : ''; ?>" href="books.php">
                                <i class="fas fa-book"></i> Books
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'orders' ? 'active' : ''; ?>" href="orders.php">
                                <i class="fas fa-shopping-cart"></i> Orders
                                <?php if ($new_orders > 0): ?>
                                    <span class="badge bg-danger ms-1"><?php echo $new_orders; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'rental_returns' ? 'active' : ''; ?>" href="rental_returns.php">
                                <i class="fas fa-undo"></i> Rental Returns
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'returns' ? 'active' : ''; ?>" href="return_requests.php">
                                <i class="fas fa-undo"></i> Return Requests
                                <?php if ($new_returns > 0): ?>
                                    <span class="badge bg-danger ms-1"><?php echo $new_returns; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'approved_returns' ? 'active' : ''; ?>" href="approved_returns.php">
                                <i class="fas fa-check-circle"></i> Approved Returns
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'users' ? 'active' : ''; ?>" href="users.php">
                                <i class="fas fa-users"></i> Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'admins' ? 'active' : ''; ?>" href="manage_admins.php">
                                <i class="fas fa-user-shield"></i> Admins
                            </a>
                        </li>
                    </ul>
                    <div class="user-info">
                        <span>
                            <i class="fas fa-user"></i> 
                            <?php echo isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin'; ?>
                        </span>
                        <a href="logout.php" class="logout-btn">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </nav>
        </div>
    </header>
    <main>
<?php
// Remove the rental orders display section
?> 