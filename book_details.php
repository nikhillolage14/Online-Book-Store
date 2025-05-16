<?php
require_once 'config/database.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get book ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch book details
$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    header('Location: books.php');
    exit();
}

// Get base URL for images
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
$base_url = rtrim($base_url, '/');

require_once 'includes/header.php';
?>

<div class="book-details-wrapper">
    <div class="container">
        <div class="book-details-content">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="book-cover">
                        <?php 
                        $image_path = 'uploads/books/' . $book['image'];
                        $image_url = $base_url . '/' . $image_path;
                        if ($book['image'] && file_exists($image_path)): 
                        ?>
                            <img src="<?php echo $image_url; ?>" 
                                 alt="<?php echo htmlspecialchars($book['title']); ?>"
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'no-image\'><i class=\'fas fa-book fa-4x\'></i></div>';">
                        <?php else: ?>
                            <div class="no-image">
                                <i class="fas fa-book fa-4x"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="book-info">
                        <div class="book-header">
                            <h1 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h1>
                            <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                        </div>

                        <div class="book-stats">
                            <div class="stat-item">
                                <i class="fas fa-tag"></i>
                                <span><?php echo htmlspecialchars($book['category'] ?? 'General'); ?></span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span><?php echo date('F Y', strtotime($book['created_at'])); ?></span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-barcode"></i>
                                <span><?php echo htmlspecialchars($book['isbn'] ?? 'N/A'); ?></span>
                            </div>
                        </div>

                        <div class="book-description">
                            <?php echo nl2br(htmlspecialchars($book['description'])); ?>
                        </div>

                        <div class="book-pricing">
                            <div class="price-tag">
                                <span class="price">₹<?php echo number_format($book['price'], 2); ?></span>
                                <?php if ($book['is_rental']): ?>
                                    <span class="rental-badge">
                                        <i class="fas fa-clock"></i>
                                        Rent: ₹<?php echo number_format($book['rent_price'], 2); ?>/day
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="stock-badge <?php echo $book['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                <i class="fas <?php echo $book['stock'] > 0 ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                                <?php echo $book['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                            </div>
                        </div>

                        <div class="book-actions">
                            <form method="POST" action="add_to_cart.php" class="add-to-cart-form">
                                <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                <div class="quantity-selector">
                                    <button type="button" class="quantity-btn" onclick="updateQuantity(-1)">-</button>
                                    <input type="number" name="quantity" id="quantity" value="1" min="1" max="<?php echo $book['stock']; ?>" readonly>
                                    <button type="button" class="quantity-btn" onclick="updateQuantity(1)">+</button>
                                </div>
                                <?php if ($book['is_rental']): ?>
                                    <div class="rental-option">
                                        <label class="rental-checkbox">
                                            <input type="checkbox" name="is_rental" value="1">
                                            <span class="checkmark"></span>
                                            <span class="label-text">Rent this book</span>
                                        </label>
                                        <div class="rental-price">
                                            <span class="price-label">Rental Price:</span>
                                            <span class="price-value">₹<?php echo number_format($book['rent_price'], 2); ?>/day</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <button type="submit" class="add-to-cart-btn">
                                    <i class="fas fa-shopping-cart"></i>
                                    Add to Cart
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .book-details-wrapper {
        background: linear-gradient(135deg, #f5f7fa 0%, #e4e8eb 100%);
        min-height: 100vh;
        padding: 40px 0;
    }

    .book-details-content {
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        padding: 40px;
        margin-top: 20px;
    }

    .book-cover {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .book-cover img {
        max-width: 100%;
        height: auto;
        border-radius: 10px;
        transition: transform 0.3s ease;
    }

    .book-cover:hover img {
        transform: scale(1.05);
    }

    .no-image {
        width: 100%;
        height: 400px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8f9fa;
        border-radius: 10px;
        color: #6c757d;
    }

    .book-header {
        margin-bottom: 30px;
    }

    .book-title {
        font-size: 2.5rem;
        font-weight: 800;
        color: #1a1a1a;
        margin-bottom: 10px;
        line-height: 1.2;
    }

    .book-author {
        font-size: 1.2rem;
        color: #666;
        font-style: italic;
    }

    .book-stats {
        display: flex;
        gap: 20px;
        margin-bottom: 30px;
        flex-wrap: wrap;
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 15px;
        background: #f8f9fa;
        border-radius: 8px;
        color: #444;
    }

    .stat-item i {
        color: #3498db;
    }

    .book-description {
        font-size: 1.1rem;
        line-height: 1.8;
        color: #444;
        margin-bottom: 30px;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 10px;
    }

    .book-pricing {
        display: flex;
        align-items: center;
        gap: 20px;
        margin-bottom: 30px;
        flex-wrap: wrap;
    }

    .price-tag {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .price {
        font-size: 2rem;
        font-weight: 700;
        color: #2ecc71;
    }

    .rental-badge {
        background: rgba(52, 152, 219, 0.1);
        color: #3498db;
        padding: 8px 15px;
        border-radius: 8px;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .stock-badge {
        padding: 8px 15px;
        border-radius: 8px;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .stock-badge.in-stock {
        background: rgba(46, 204, 113, 0.1);
        color: #27ae60;
    }

    .stock-badge.out-of-stock {
        background: rgba(231, 76, 60, 0.1);
        color: #c0392b;
    }

    .book-actions {
        margin-top: 30px;
    }

    .add-to-cart-form {
        background: #f8f9fa;
        padding: 25px;
        border-radius: 15px;
    }

    .quantity-selector {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }

    .quantity-btn {
        width: 35px;
        height: 35px;
        border: none;
        background: #3498db;
        color: white;
        border-radius: 8px;
        font-size: 1.2rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .quantity-btn:hover {
        background: #2980b9;
    }

    .quantity-selector input {
        width: 60px;
        height: 35px;
        text-align: center;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 1rem;
    }

    .rental-option {
        margin: 20px 0;
    }

    .rental-checkbox {
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        margin-bottom: 10px;
    }

    .rental-checkbox input[type="checkbox"] {
        display: none;
    }

    .checkmark {
        width: 20px;
        height: 20px;
        border: 2px solid #3498db;
        border-radius: 5px;
        display: inline-block;
        position: relative;
        background: white;
    }

    .rental-checkbox input[type="checkbox"]:checked + .checkmark:after {
        content: '✓';
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        color: #3498db;
        font-size: 14px;
    }

    .label-text {
        font-size: 1rem;
        color: #444;
    }

    .rental-price {
        margin-top: 10px;
        padding: 10px;
        background: rgba(52, 152, 219, 0.1);
        border-radius: 8px;
    }

    .price-label {
        color: #666;
        margin-right: 5px;
    }

    .price-value {
        color: #3498db;
        font-weight: 600;
    }

    .add-to-cart-btn {
        width: 100%;
        padding: 15px;
        background: linear-gradient(45deg, #3498db, #2ecc71);
        border: none;
        border-radius: 10px;
        color: white;
        font-size: 1.1rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .add-to-cart-btn:hover {
        background: linear-gradient(45deg, #2980b9, #27ae60);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
    }

    @media (max-width: 768px) {
        .book-details-content {
            padding: 20px;
        }

        .book-title {
            font-size: 2rem;
        }

        .book-stats {
            flex-direction: column;
            gap: 10px;
        }

        .book-pricing {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<script>
function updateQuantity(change) {
    const input = document.getElementById('quantity');
    const currentValue = parseInt(input.value);
    const maxValue = parseInt(input.getAttribute('max'));
    const newValue = currentValue + change;
    
    if (newValue >= 1 && newValue <= maxValue) {
        input.value = newValue;
    }
}
</script>

<?php require_once 'includes/footer.php'; ?> 