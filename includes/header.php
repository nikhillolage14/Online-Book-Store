<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo url('assets/css/style.css'); ?>">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="logo">
                <a href="<?php echo url(); ?>"><?php echo SITE_NAME; ?></a>
            </div>
            <ul class="nav-links">
                <li><a href="<?php echo url(); ?>">Home</a></li>
                <li><a href="<?php echo url('books.php'); ?>">Books</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo url('cart.php'); ?>">
                        <i class="fas fa-shopping-cart"></i> Cart
                        <?php if(isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                            <span class="cart-count"><?php echo count($_SESSION['cart']); ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li><a href="<?php echo url('orders.php'); ?>">My Orders</a></li>
                    <li><a href="<?php echo url('return_book.php'); ?>">
                        <i class="fas fa-undo"></i> Return Books
                    </a></li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url('profile.php'); ?>">
                            <i class="fas fa-user"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url('logout.php'); ?>">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url('login.php'); ?>">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url('register.php'); ?>">
                            <i class="fas fa-user-plus"></i> Register
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <main>
    <div class="container"> 