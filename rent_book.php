<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if book ID is provided
if (!isset($_GET['id'])) {
    header('Location: cart.php');
    exit();
}

$book_id = $_GET['id'];

// Get book details
$stmt = $pdo->prepare("
    SELECT b.*, c.quantity 
    FROM books b 
    JOIN cart c ON b.id = c.book_id 
    WHERE b.id = ? AND c.user_id = ? AND c.is_rental = 1
");
$stmt->execute([$book_id, $_SESSION['user_id']]);
$book = $stmt->fetch();

if (!$book) {
    header('Location: cart.php');
    exit();
}

// Calculate rent price based on duration
function calculateRentPrice($deposit, $days) {
    $percentages = [
        7 => 0.5,  // 50% of deposit for 7 days
        14 => 0.62, // 62% of deposit for 14 days
        30 => 0.75  // 75% of deposit for 30 days
    ];
    
    $percentage = $percentages[$days] ?? $percentages[7];
    return ($deposit * $percentage) / $days;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        if (empty($_POST['rental_days'])) {
            throw new Exception("Please select rental duration");
        }
        if (empty($_POST['shipping_address'])) {
            throw new Exception("Shipping address is required");
        }

        $rental_days = (int)$_POST['rental_days'];
        $percentages = [
            7 => 0.5,  // 50% of deposit for 7 days
            14 => 0.62, // 62% of deposit for 14 days
            30 => 0.75  // 75% of deposit for 30 days
        ];
        
        $percentage = $percentages[$rental_days] ?? $percentages[7];
        $rent_per_day = ($book['price'] * $percentage) / $rental_days;
        $total_rent = $rent_per_day * $rental_days * $book['quantity'];
        $deposit = $book['price'] * $book['quantity'];

        // Start transaction
        $pdo->beginTransaction();

        // Create rental order
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                user_id, 
                total_amount, 
                status, 
                shipping_address, 
                payment_method,
                created_at
            ) VALUES (?, ?, 'pending', ?, 'bank_transfer', NOW())
        ");
        
        if (!$stmt->execute([
            $_SESSION['user_id'],
            $total_rent + $deposit,
            $_POST['shipping_address']
        ])) {
            throw new Exception("Failed to create rental order");
        }
        
        $order_id = $pdo->lastInsertId();

        // Add order item with rental days
        $stmt = $pdo->prepare("
            INSERT INTO order_items (
                order_id, 
                book_id, 
                quantity, 
                price,
                rental_days,
                type
            ) VALUES (?, ?, ?, ?, ?, 'rental')
        ");

        if (!$stmt->execute([
            $order_id,
            $book['id'],
            $book['quantity'],
            $rent_per_day,
            $rental_days
        ])) {
            throw new Exception("Failed to add rental item");
        }

        // Remove from cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE book_id = ? AND user_id = ?");
        if (!$stmt->execute([$book_id, $_SESSION['user_id']])) {
            throw new Exception("Failed to remove from cart");
        }

        // Store rental details in session
        $_SESSION['rental_details'] = [
            'rent_per_day' => $rent_per_day,
            'rental_days' => $rental_days,
            'total_rent' => $total_rent,
            'deposit' => $deposit,
            'total' => $total_rent + $deposit
        ];

        // Commit transaction
        $pdo->commit();

        // Redirect to bank details page
        header('Location: bank_details.php?order_id=' . $order_id);
        exit();

    } catch (Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

require_once 'includes/header.php';
?>

<div class="rent-book-page">
    <div class="container">
        <div class="rent-book-container">
            <div class="rent-book-header">
                <h1>Rent Book</h1>
                <p class="subtitle">Complete your rental details</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="rent-book-content">
                <div class="book-summary">
                    <div class="book-image">
                        <?php if ($book['image'] && file_exists('uploads/books/' . $book['image'])): ?>
                            <img src="uploads/books/<?php echo $book['image']; ?>" alt="<?php echo htmlspecialchars($book['title']); ?>">
                        <?php else: ?>
                            <div class="no-image">
                                <i class="fas fa-book"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="book-info">
                        <h2><?php echo htmlspecialchars($book['title']); ?></h2>
                        <p class="author">by <?php echo htmlspecialchars($book['author']); ?></p>
                        <div class="rental-price">
                            <span class="price-label">Rental Price:</span>
                            <span class="price-value">₹<?php echo number_format($book['rent_price'], 2); ?>/day</span>
                        </div>
                        <div class="deposit-info">
                            <span class="deposit-label">Security Deposit:</span>
                            <span class="deposit-value">₹<?php echo number_format($book['price'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <div class="rental-terms">
                    <h3>Rental Terms & Conditions</h3>
                    <ul>
                        <li>
                            <i class="fas fa-shield-alt"></i>
                            <span>A security deposit equal to the book's purchase price (₹<?php echo number_format($book['price'], 2); ?>) will be collected.</span>
                        </li>
                        <li>
                            <i class="fas fa-undo"></i>
                            <span>Upon returning the book in good condition, the rental charges will be deducted from the deposit.</span>
                        </li>
                        <li>
                            <i class="fas fa-money-bill-wave"></i>
                            <span>The remaining deposit amount will be refunded to your account within 3-5 business days.</span>
                        </li>
                        <li>
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Any damage to the book may result in partial or complete forfeiture of the deposit.</span>
                        </li>
                    </ul>
                </div>

                <form method="POST" action="rent_book.php?id=<?php echo $book_id; ?>" class="rent-form">
                    <div class="form-group">
                        <label for="rental_days">Rental Duration</label>
                        <select name="rental_days" id="rental_days" class="form-control" required>
                            <option value="">Select Duration</option>
                            <option value="7">7 Days</option>
                            <option value="14">14 Days</option>
                            <option value="30">30 Days</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="shipping_address">Shipping Address</label>
                        <textarea name="shipping_address" 
                                  id="shipping_address" 
                                  class="form-control" 
                                  rows="4" 
                                  required 
                                  placeholder="Enter your complete shipping address"></textarea>
                    </div>

                    <div class="rental-summary">
                        <h3>Rental Summary</h3>
                        <div class="summary-details">
                            <div class="summary-row">
                                <span>Rental Price (per day)</span>
                                <span>₹<?php echo number_format($book['rent_price'], 2); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Quantity</span>
                                <span><?php echo $book['quantity']; ?></span>
                            </div>
                            <div class="summary-row total">
                                <span>Security Deposit Required</span>
                                <span>₹<?php echo number_format($book['price'], 2); ?></span>
                            </div>
                        </div>
                        <div class="deposit-note">
                            <i class="fas fa-info-circle"></i>
                            <p>Note: The rental charges (₹<?php echo number_format($book['rent_price'], 2); ?> × number of days) will be deducted from this deposit when you return the book. The remaining amount will be refunded to your account.</p>
                        </div>
                    </div>

                    <button type="submit" class="submit-btn">
                        <i class="fas fa-check"></i>
                        Proceed to Payment
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.rent-book-page {
    background: #f8f9fa;
    min-height: 100vh;
    padding: 40px 0;
}

.rent-book-container {
    max-width: 800px;
    margin: 0 auto;
    background: white;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    padding: 30px;
}

.rent-book-header {
    text-align: center;
    margin-bottom: 30px;
}

.rent-book-header h1 {
    font-size: 2rem;
    color: #2c3e50;
    margin: 0;
    font-weight: 700;
}

.subtitle {
    color: #7f8c8d;
    margin: 10px 0 0;
}

.book-summary {
    display: flex;
    gap: 20px;
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 30px;
}

.book-image {
    width: 120px;
    height: 160px;
    border-radius: 8px;
    overflow: hidden;
    background: white;
}

.book-image img {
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
    font-size: 2rem;
}

.book-info {
    flex: 1;
}

.book-info h2 {
    font-size: 1.3rem;
    color: #2c3e50;
    margin: 0 0 5px;
}

.author {
    color: #7f8c8d;
    margin: 0 0 15px;
}

.rental-price {
    background: rgba(52, 152, 219, 0.1);
    padding: 8px 12px;
    border-radius: 6px;
    display: inline-block;
}

.price-label {
    color: #666;
    margin-right: 5px;
}

.price-value {
    color: #3498db;
    font-weight: 600;
}

.deposit-info {
    background: rgba(46, 204, 113, 0.1);
    padding: 8px 12px;
    border-radius: 6px;
    display: inline-block;
    margin-top: 10px;
}

.deposit-label {
    color: #666;
    margin-right: 5px;
}

.deposit-value {
    color: #27ae60;
    font-weight: 600;
}

.rent-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group label {
    font-weight: 600;
    color: #2c3e50;
}

.form-control {
    padding: 12px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #3498db;
    outline: none;
}

.rental-summary {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
}

.rental-summary h3 {
    font-size: 1.2rem;
    color: #2c3e50;
    margin: 0 0 15px;
}

.summary-details {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    color: #666;
}

.summary-row.rental-total {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid #e9ecef;
    font-weight: 600;
    color: #3498db;
}

.summary-row.total {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 2px solid #e9ecef;
    font-weight: 700;
    color: #2c3e50;
    font-size: 1.1rem;
}

.submit-btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 15px;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.submit-btn:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-danger {
    background: #fee2e2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

.rental-terms {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 30px;
}

.rental-terms h3 {
    font-size: 1.2rem;
    color: #2c3e50;
    margin: 0 0 15px;
}

.rental-terms ul {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.rental-terms li {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    color: #444;
    font-size: 0.95rem;
    line-height: 1.5;
}

.rental-terms li i {
    color: #3498db;
    font-size: 1.1rem;
    margin-top: 2px;
}

.rental-terms li i.fa-exclamation-triangle {
    color: #e74c3c;
}

.rental-terms li i.fa-money-bill-wave {
    color: #27ae60;
}

.rental-terms li i.fa-undo {
    color: #f39c12;
}

.deposit-note {
    margin-top: 15px;
    padding: 15px;
    background: rgba(52, 152, 219, 0.1);
    border-radius: 8px;
    display: flex;
    gap: 10px;
    align-items: flex-start;
}

.deposit-note i {
    color: #3498db;
    font-size: 1.2rem;
    margin-top: 2px;
}

.deposit-note p {
    margin: 0;
    color: #2c3e50;
    font-size: 0.95rem;
    line-height: 1.5;
}

@media (max-width: 768px) {
    .rent-book-container {
        margin: 0 15px;
        padding: 20px;
    }

    .book-summary {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }

    .book-image {
        width: 150px;
        height: 200px;
    }

    .rental-terms li {
        font-size: 0.9rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const rentalDays = document.getElementById('rental_days');
    const deposit = <?php echo $book['price']; ?>;
    const quantity = <?php echo $book['quantity']; ?>;

    function calculateRent() {
        const days = parseInt(rentalDays.value) || 0;
        const percentages = {
            7: 0.5,  // 50% of deposit for 7 days
            14: 0.62, // 62% of deposit for 14 days
            30: 0.75  // 75% of deposit for 30 days
        };
        
        const percentage = percentages[days] || percentages[7];
        const rentPerDay = (deposit * percentage) / days;
        const rentalTotal = rentPerDay * days * quantity;
        
        // Update the rental summary
        const summaryDetails = document.querySelector('.summary-details');
        summaryDetails.innerHTML = `
            <div class="summary-row">
                <span>Rental Price (per day)</span>
                <span>₹${rentPerDay.toFixed(2)}</span>
            </div>
            <div class="summary-row">
                <span>Duration</span>
                <span>${days} days</span>
            </div>
            <div class="summary-row">
                <span>Quantity</span>
                <span>${quantity}</span>
            </div>
            <div class="summary-row rental-total">
                <span>Total Rental Cost</span>
                <span>₹${rentalTotal.toFixed(2)}</span>
            </div>
            <div class="summary-row total">
                <span>Security Deposit Required</span>
                <span>₹${(deposit * quantity).toFixed(2)}</span>
            </div>
        `;

        // Update the deposit note
        const note = document.querySelector('.deposit-note p');
        note.innerHTML = `Note: The rental charges (₹${rentalTotal.toFixed(2)} for ${days} days) will be deducted from this deposit when you return the book. The remaining amount will be refunded to your account.`;
    }

    rentalDays.addEventListener('change', calculateRent);
    
    // Calculate initial values
    calculateRent();
});
</script>

<?php require_once 'includes/footer.php'; ?> 