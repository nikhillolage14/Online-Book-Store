<?php
require_once 'config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get cart items from database
$stmt = $pdo->prepare("
    SELECT c.*, b.title, b.price, b.rent_price, b.image, b.stock 
    FROM cart c 
    JOIN books b ON c.book_id = b.id 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

// Calculate total
$total = 0;
foreach($cart_items as $item) {
    $price = $item['is_rental'] ? $item['rent_price'] : $item['price'];
    $total += $price * $item['quantity'];
}

require_once 'includes/header.php';
?>

<div class="shopping-cart">
    <div class="container">
        <div class="cart-container">
            <div class="cart-header">
                <div class="header-content">
                    <h1>Your Shopping Cart</h1>
                    <p class="item-count">
                        <?php echo count($cart_items); ?> items in your cart
                    </p>
                </div>
            </div>

            <?php if (empty($cart_items)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-shopping-basket"></i>
                    </div>
                    <h2>Your cart is empty</h2>
                    <p>Add some books to your cart to get started</p>
                    <a href="books.php" class="browse-btn">
                        Browse Books
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" action="process_order.php" id="checkout-form">
                    <input type="hidden" name="shipping_address" id="shipping_address">
                    <input type="hidden" name="payment_method" id="payment_method">
                    <input type="hidden" name="transaction_id" id="transaction_id">
                    <input type="hidden" name="payment_id" id="payment_id">
                    <input type="hidden" name="cart_items" id="cart_items">
                    <input type="hidden" name="is_rental" id="is_rental">
                    <div class="cart-layout">
                        <div class="cart-items">
                            <?php foreach ($cart_items as $item): 
                                $price = $item['is_rental'] ? $item['rent_price'] : $item['price'];
                                $item_total = $price * $item['quantity'];
                                $image_path = $item['image'] ? 'uploads/books/' . $item['image'] : '';
                            ?>
                                <div class="cart-item">
                                    <div class="item-image">
                                        <?php if ($image_path && file_exists($image_path)): ?>
                                            <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="fas fa-book"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="item-info">
                                        <div class="item-header">
                                            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                                            <a href="remove_from_cart.php?id=<?php echo $item['id']; ?>" class="remove-btn">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        </div>

                                        <div class="item-details">
                                            <span class="item-type <?php echo $item['is_rental'] ? 'rental' : 'purchase'; ?>">
                                                <i class="fas <?php echo $item['is_rental'] ? 'fa-clock' : 'fa-shopping-bag'; ?>"></i>
                                                <?php echo $item['is_rental'] ? 'Rental' : 'Purchase'; ?>
                                            </span>
                                            <span class="item-price">₹<?php echo number_format($price, 2); ?></span>
                                        </div>

                                        <div class="item-controls">
                                            <div class="quantity-control">
                                                <button type="button" class="qty-btn minus" data-book-id="<?php echo $item['book_id']; ?>">
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                                <input type="number" 
                                                       name="quantity[<?php echo $item['book_id']; ?>]" 
                                                       value="<?php echo $item['quantity']; ?>" 
                                                       min="1" 
                                                       max="<?php echo $item['stock']; ?>"
                                                       class="qty-input"
                                                       data-book-id="<?php echo $item['book_id']; ?>">
                                                <button type="button" class="qty-btn plus" data-book-id="<?php echo $item['book_id']; ?>">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                            <?php if ($item['is_rental']): ?>
                                                <a href="rent_book.php?id=<?php echo $item['book_id']; ?>" class="rent-btn">
                                                    <i class="fas fa-clock"></i>
                                                    Book in Rent
                                                </a>
                                            <?php endif; ?>
                                            <div class="item-subtotal">
                                                <span class="subtotal-label">Subtotal</span>
                                                <span class="subtotal-amount">₹<?php echo number_format($item_total, 2); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="cart-sidebar">
                            <div class="order-summary">
                                <h2>Order Summary</h2>
                                <div class="summary-details">
                                    <div class="summary-row">
                                        <span>Items (<?php echo count($cart_items); ?>)</span>
                                        <span>₹<?php echo number_format($total, 2); ?></span>
                                    </div>
                                    <div class="summary-row">
                                        <span>Shipping</span>
                                        <span class="free">Free</span>
                                    </div>
                                    <div class="summary-row total">
                                        <span>Total Amount</span>
                                        <span>₹<?php echo number_format($total, 2); ?></span>
                                    </div>
                                </div>
                                <div class="cart-actions">
                                    <form method="POST" action="update_cart.php" id="updateCartForm">
                                        <?php foreach ($cart_items as $item): ?>
                                            <input type="hidden" name="quantity[<?php echo $item['book_id']; ?>]" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   class="qty-input" 
                                                   data-book-id="<?php echo $item['book_id']; ?>">
                                        <?php endforeach; ?>
                                        <button type="submit" class="update-btn" id="updateCartBtn">
                                            <i class="fas fa-sync-alt"></i>
                                            Update Cart
                                        </button>
                                    </form>
                                    <a href="checkout.php" class="checkout-btn" style="display: inline-block; text-decoration: none;">
                                        <i class="fas fa-lock"></i>
                                        Proceed to Checkout
                                    </a>
                                </div>
                            </div>

                            <div class="continue-shopping">
                                <a href="books.php">
                                    <i class="fas fa-arrow-left"></i>
                                    Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Shipping Address Modal -->
<div class="modal fade" id="shippingAddressModal" tabindex="-1" aria-labelledby="shippingAddressModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="shippingAddressModalLabel">Shipping Address</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="shipping-form">
                    <div class="mb-3">
                        <label for="address" class="form-label">Full Address</label>
                        <textarea class="form-control" id="address" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="payment_method" class="form-label">Payment Method</label>
                        <select class="form-select" id="payment_method" required>
                            <option value="">Select Payment Method</option>
                            <option value="card">Credit/Debit Card</option>
                            <option value="upi">UPI</option>
                            <option value="cash">Cash on Delivery</option>
                        </select>
                    </div>
                    <div id="card-details" class="payment-details" style="display: none;">
                        <div class="mb-3">
                            <label for="card_number" class="form-label">Card Number</label>
                            <input type="text" class="form-control" id="card_number" placeholder="1234 5678 9012 3456">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="expiry" class="form-label">Expiry Date</label>
                                    <input type="text" class="form-control" id="expiry" placeholder="MM/YY">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="cvv" class="form-label">CVV</label>
                                    <input type="text" class="form-control" id="cvv" placeholder="123">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="upi-details" class="payment-details" style="display: none;">
                        <div class="mb-3">
                            <label for="upi_id" class="form-label">UPI ID</label>
                            <input type="text" class="form-control" id="upi_id" placeholder="example@upi">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="placeOrder()">Place Order</button>
            </div>
        </div>
    </div>
</div>

<style>
    .shopping-cart {
        background: #f8f9fa;
        min-height: 100vh;
        padding: 40px 0;
    }

    .cart-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .cart-header {
        background: white;
        border-radius: 15px;
        padding: 25px 30px;
        margin-bottom: 30px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .header-content h1 {
        font-size: 2rem;
        color: #2c3e50;
        margin: 0;
        font-weight: 700;
    }

    .item-count {
        color: #7f8c8d;
        margin: 5px 0 0;
        font-size: 1rem;
    }

    .empty-state {
        background: white;
        border-radius: 15px;
        padding: 60px 30px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .empty-icon {
        font-size: 4rem;
        color: #bdc3c7;
        margin-bottom: 20px;
    }

    .empty-state h2 {
        color: #2c3e50;
        font-size: 1.8rem;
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
        background: #3498db;
        color: white;
        padding: 12px 25px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .browse-btn:hover {
        background: #2980b9;
        transform: translateY(-2px);
    }

    .cart-layout {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 30px;
    }

    .cart-items {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .cart-item {
        background: white;
        border-radius: 15px;
        padding: 20px;
        display: grid;
        grid-template-columns: 150px 1fr;
        gap: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
    }

    .cart-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .item-image {
        width: 150px;
        height: 200px;
        border-radius: 10px;
        overflow: hidden;
        background: #f8f9fa;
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
        font-size: 2.5rem;
    }

    .item-info {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .item-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
    }

    .item-header h3 {
        font-size: 1.3rem;
        color: #2c3e50;
        margin: 0;
        font-weight: 600;
    }

    .remove-btn {
        color: #e74c3c;
        font-size: 1.2rem;
        transition: all 0.3s ease;
    }

    .remove-btn:hover {
        color: #c0392b;
    }

    .item-details {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
    }

    .item-type {
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .item-type.purchase {
        background: rgba(46, 204, 113, 0.1);
        color: #27ae60;
    }

    .item-type.rental {
        background: rgba(52, 152, 219, 0.1);
        color: #2980b9;
    }

    .item-price {
        font-weight: 600;
        color: #2c3e50;
    }

    .item-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .quantity-control {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .qty-btn {
        width: 32px;
        height: 32px;
        border: none;
        background: #f8f9fa;
        color: #2c3e50;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .qty-btn:hover {
        background: #e9ecef;
    }

    .qty-input {
        width: 50px;
        height: 32px;
        text-align: center;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        font-size: 0.9rem;
    }

    .item-subtotal {
        text-align: right;
    }

    .subtotal-label {
        display: block;
        font-size: 0.9rem;
        color: #7f8c8d;
        margin-bottom: 5px;
    }

    .subtotal-amount {
        font-size: 1.2rem;
        font-weight: 700;
        color: #2c3e50;
    }

    .cart-sidebar {
        position: sticky;
        top: 20px;
    }

    .order-summary {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .order-summary h2 {
        font-size: 1.5rem;
        color: #2c3e50;
        margin: 0 0 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f8f9fa;
    }

    .summary-details {
        margin-bottom: 25px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 15px;
        color: #666;
    }

    .summary-row .free {
        color: #27ae60;
        font-weight: 600;
    }

    .summary-row.total {
        font-size: 1.2rem;
        font-weight: 700;
        color: #2c3e50;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 2px solid #f8f9fa;
    }

    .summary-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .update-btn, .checkout-btn {
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
        text-decoration: none;
    }

    .update-btn {
        background: #f8f9fa;
        color: #2c3e50;
    }

    .update-btn:hover {
        background: #e9ecef;
    }

    .checkout-btn {
        background: #3498db;
        color: white;
    }

    .checkout-btn:hover {
        background: #2980b9;
        transform: translateY(-2px);
    }

    .continue-shopping {
        margin-top: 20px;
        text-align: center;
    }

    .continue-shopping a {
        color: #3498db;
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
    }

    .continue-shopping a:hover {
        color: #2980b9;
    }

    @media (max-width: 992px) {
        .cart-layout {
            grid-template-columns: 1fr;
        }

        .cart-sidebar {
            position: static;
        }
    }

    @media (max-width: 768px) {
        .cart-container {
            padding: 0 15px;
        }

        .cart-item {
            grid-template-columns: 1fr;
            text-align: center;
        }

        .item-image {
            margin: 0 auto;
        }

        .item-header {
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .item-details {
            justify-content: center;
        }

        .item-controls {
            flex-direction: column;
            gap: 15px;
        }

        .item-subtotal {
            text-align: center;
        }
    }

    .modal-dialog {
        max-width: 500px;
    }

    .modal-content {
        border-radius: 15px;
        border: none;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .modal-header {
        border-bottom: 2px solid #f8f9fa;
        padding: 20px 25px;
    }

    .modal-body {
        padding: 25px;
    }

    .modal-footer {
        border-top: 2px solid #f8f9fa;
        padding: 20px 25px;
    }

    .form-label {
        font-weight: 600;
        color: #444;
        margin-bottom: 8px;
    }

    .form-control, .form-select {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 10px 15px;
        font-size: 1rem;
    }

    .form-control:focus, .form-select:focus {
        border-color: #3498db;
        box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
    }

    .payment-details {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-top: 15px;
    }

    .btn-primary {
        background: #3498db;
        border: none;
        padding: 10px 20px;
        font-weight: 600;
    }

    .btn-primary:hover {
        background: #2980b9;
    }

    .btn-secondary {
        background: #95a5a6;
        border: none;
        padding: 10px 20px;
        font-weight: 600;
    }

    .btn-secondary:hover {
        background: #7f8c8d;
    }

    .cart-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: 20px;
    }

    .update-btn, .checkout-btn {
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
        text-decoration: none;
    }

    .update-btn {
        background: #f8f9fa;
        color: #2c3e50;
    }

    .update-btn:hover {
        background: #e9ecef;
    }

    .checkout-btn {
        background: #3498db;
        color: white;
    }

    .checkout-btn:hover {
        background: #2980b9;
        transform: translateY(-2px);
    }

    .quantity-control {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .qty-btn {
        width: 32px;
        height: 32px;
        border: none;
        background: #f8f9fa;
        color: #2c3e50;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .qty-btn:hover {
        background: #e9ecef;
    }

    .qty-input {
        width: 50px;
        height: 32px;
        text-align: center;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        font-size: 0.9rem;
    }

    .rent-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #3498db;
        color: white;
        padding: 8px 15px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        margin: 10px 0;
    }

    .rent-btn:hover {
        background: #2980b9;
        transform: translateY(-2px);
        color: white;
        text-decoration: none;
    }

    .rent-btn i {
        font-size: 1rem;
    }

    .item-controls {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 10px;
    }

    .quantity-control {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .qty-btn {
        width: 30px;
        height: 30px;
        border: none;
        background: #3498db;
        color: white;
        border-radius: 6px;
        font-size: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .qty-btn:hover {
        background: #2980b9;
    }

    .qty-input {
        width: 50px;
        height: 30px;
        text-align: center;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        font-size: 0.9rem;
    }

    .item-subtotal {
        text-align: right;
    }

    .subtotal-label {
        display: block;
        font-size: 0.8rem;
        color: #666;
        margin-bottom: 2px;
    }

    .subtotal-amount {
        font-size: 1.1rem;
        font-weight: 600;
        color: #2c3e50;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function to update hidden input
    function updateHiddenInput(visibleInput) {
        const bookId = visibleInput.dataset.bookId;
        const hiddenInput = document.querySelector(`input[data-book-id="${bookId}"]`);
        if (hiddenInput) {
            hiddenInput.value = visibleInput.value;
            console.log(`Updated hidden input for book ${bookId} to ${visibleInput.value}`);
        }
    }

    // Handle minus button clicks
    document.querySelectorAll('.qty-btn.minus').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.nextElementSibling;
            const currentValue = parseInt(input.value);
            if (currentValue > 1) {
                input.value = currentValue - 1;
                updateHiddenInput(input);
            }
        });
    });

    // Handle plus button clicks
    document.querySelectorAll('.qty-btn.plus').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.previousElementSibling;
            const currentValue = parseInt(input.value);
            const maxValue = parseInt(input.getAttribute('max'));
            if (currentValue < maxValue) {
                input.value = currentValue + 1;
                updateHiddenInput(input);
            }
        });
    });

    // Handle quantity input changes
    document.querySelectorAll('.qty-input').forEach(input => {
        input.addEventListener('change', function() {
            const value = parseInt(this.value);
            const max = parseInt(this.getAttribute('max'));
            if (value < 1) this.value = 1;
            if (value > max) this.value = max;
            updateHiddenInput(this);
        });
    });

    // Handle form submission
    const updateCartForm = document.getElementById('updateCartForm');
    if (updateCartForm) {
        updateCartForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = document.getElementById('updateCartBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            submitBtn.disabled = true;

            // Get form data
            const formData = new FormData(this);
            
            // Log form data for debugging
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }

            // Submit the form
            fetch(this.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('Response:', data);
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Error updating cart');
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating cart');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 