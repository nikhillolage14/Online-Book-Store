<?php
require_once 'config/database.php';
session_start();

if(!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$book_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$book_id]);
$book = $stmt->fetch();

if(!$book) {
    header('Location: index.php');
    exit();
}

// Handle add to cart
if(isset($_GET['action']) && $_GET['action'] === 'add') {
    if(!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }

    $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
    if($quantity > $book['stock_quantity']) {
        $error = "Quantity exceeds available stock";
    } else {
        // Add to cart session
        if(!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if(isset($_SESSION['cart'][$book_id])) {
            $_SESSION['cart'][$book_id]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$book_id] = [
                'id' => $book['id'],
                'title' => $book['title'],
                'price' => $book['price'],
                'quantity' => $quantity,
                'type' => 'purchase'
            ];
        }

        header('Location: cart.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book['title']); ?> - Online Book Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-6">
                <img src="<?php echo $book['image_url'] ?: 'assets/images/default-book.jpg'; ?>" 
                     class="img-fluid rounded" 
                     alt="<?php echo htmlspecialchars($book['title']); ?>">
            </div>
            <div class="col-md-6">
                <h1><?php echo htmlspecialchars($book['title']); ?></h1>
                <p class="text-muted">by <?php echo htmlspecialchars($book['author']); ?></p>
                
                <div class="mb-4">
                    <h3 class="text-primary">$<?php echo number_format($book['price'], 2); ?></h3>
                    <?php if($book['is_available_for_rent']): ?>
                        <p class="text-success">
                            Also available for rent: $<?php echo number_format($book['rent_price_per_day'], 2); ?>/day
                        </p>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <h4>Description</h4>
                    <p><?php echo nl2br(htmlspecialchars($book['description'])); ?></p>
                </div>

                <div class="mb-4">
                    <h4>Stock Status</h4>
                    <?php if($book['stock_quantity'] > 0): ?>
                        <p class="text-success">In Stock (<?php echo $book['stock_quantity']; ?> available)</p>
                    <?php else: ?>
                        <p class="text-danger">Out of Stock</p>
                    <?php endif; ?>
                </div>

                <?php if($book['stock_quantity'] > 0): ?>
                    <form method="GET" class="mb-4">
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                   min="1" max="<?php echo $book['stock_quantity']; ?>" value="1" required>
                        </div>
                        <?php if(isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <input type="hidden" name="action" value="add">
                        <button type="submit" class="btn btn-primary btn-lg">
                            Add to Cart
                        </button>
                        <?php if($book['is_available_for_rent']): ?>
                            <a href="rental.php?id=<?php echo $book['id']; ?>" class="btn btn-outline-primary btn-lg">
                                Rent Instead
                            </a>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html> 