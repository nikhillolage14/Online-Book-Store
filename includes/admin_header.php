<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header('Location: login.php');
    exit();
}

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Online Book Store</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --text-color: #2c3e50;
            --light-bg: #f8f9fa;
            --white: #ffffff;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--light-bg);
            color: var(--text-color);
        }

        .admin-header {
            background: var(--primary-color);
            color: var(--white);
            padding: 1rem 0;
            box-shadow: var(--shadow);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .admin-nav {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
            text-decoration: none;
            color: var(--white);
        }

        .admin-brand i {
            font-size: 1.8rem;
            color: var(--secondary-color);
        }

        .admin-brand h1 {
            font-size: 1.5rem;
            font-weight: 600;
        }

        .admin-menu {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .admin-menu a {
            color: var(--white);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .admin-menu a:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .admin-menu a.active {
            background: var(--secondary-color);
        }

        .admin-menu a i {
            font-size: 1.1rem;
        }

        .admin-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .admin-user img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--secondary-color);
        }

        .admin-user-info {
            display: flex;
            flex-direction: column;
        }

        .admin-user-name {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .admin-user-role {
            font-size: 0.8rem;
            color: var(--secondary-color);
        }

        .admin-logout {
            background: var(--accent-color);
            color: var(--white);
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .admin-logout:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .admin-content {
            margin-top: 80px;
            padding: 2rem;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }

        @media (max-width: 992px) {
            .admin-nav {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }

            .admin-menu {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
            }

            .admin-user {
                margin-top: 1rem;
            }
        }

        @media (max-width: 576px) {
            .admin-brand h1 {
                font-size: 1.2rem;
            }

            .admin-menu {
                flex-direction: column;
                width: 100%;
            }

            .admin-menu a {
                width: 100%;
                justify-content: center;
            }

            .admin-user {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <nav class="admin-nav">
            <a href="admin_dashboard.php" class="admin-brand">
                <i class="fas fa-book-reader"></i>
                <h1>Admin Dashboard</h1>
            </a>
            
            <div class="admin-menu">
                <a href="admin_dashboard.php" class="<?php echo $current_page === 'admin_dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="admin_books.php" class="<?php echo $current_page === 'admin_books.php' ? 'active' : ''; ?>">
                    <i class="fas fa-book"></i>
                    Books
                </a>
                <a href="admin_orders.php" class="<?php echo $current_page === 'admin_orders.php' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    Orders
                </a>
                <a href="admin_users.php" class="<?php echo $current_page === 'admin_users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    Users
                </a>
                <a href="admin_rentals.php" class="<?php echo $current_page === 'admin_rentals.php' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i>
                    Rentals
                </a>
                <a href="admin_reports.php" class="<?php echo $current_page === 'admin_reports.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i>
                    Reports
                </a>
            </div>

            <div class="admin-user">
                <img src="assets/images/admin-avatar.jpg" alt="Admin" onerror="this.src='assets/images/default-avatar.jpg'">
                <div class="admin-user-info">
                    <span class="admin-user-name"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></span>
                    <span class="admin-user-role">Administrator</span>
                </div>
                <a href="logout.php" class="admin-logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </nav>
    </header>

    <main class="admin-content"> 