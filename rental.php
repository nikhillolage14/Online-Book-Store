<?php
require_once 'config/database.php';
session_start();

if(!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$book_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ? AND is_available_for_rent = 1");
$stmt->execute([$book_id]);
$book = $stmt->fetch();

if(!$book) {
    header('Location: index.php');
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

// Handle rental submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['rent_book'])) {
    if(!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }

    $rental_days = $_POST['rental_days'];
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime("+$rental_days days"));
    $rent_per_day = calculateRentPrice($book['deposit_amount'], $rental_days);
    $total_rent = $rent_per_day * $rental_days;
    $deposit = $book['deposit_amount'];

    try {
        // Create order for rental
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')");
        $stmt->execute([$_SESSION['user_id'], $total_rent + $deposit]);
        $order_id = $pdo->lastInsertId();

        // Add rental record
        $stmt = $pdo->prepare("INSERT INTO rentals (user_id, book_id, order_id, start_date, end_date, deposit_amount) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $book_id, $order_id, $start_date, $end_date, $deposit]);

        // Update book stock
        $stmt = $pdo->prepare("UPDATE books SET stock = stock - 1 WHERE id = ?");
        $stmt->execute([$book_id]);

        // Store order ID in session for payment
        $_SESSION['current_order_id'] = $order_id;
        $_SESSION['rental_details'] = [
            'total_rent' => $total_rent,
            'deposit' => $deposit,
            'total' => $total_rent + $deposit
        ];

        header('Location: rental_checkout.php');
        exit();

    } catch(Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rent <?php echo htmlspecialchars($book['title']); ?> - Online Book Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-6">
                <img src="<?php echo $book['image'] ?: 'assets/images/default-book.jpg'; ?>" 
                     class="img-fluid rounded" 
                     alt="<?php echo htmlspecialchars($book['title']); ?>">
            </div>
            <div class="col-md-6">
                <h1>Rent <?php echo htmlspecialchars($book['title']); ?></h1>
                <p class="text-muted">by <?php echo htmlspecialchars($book['author']); ?></p>
                
                <div class="mb-4">
                    <h4>Rental Details</h4>
                    <p><strong>Deposit required:</strong> $<?php echo number_format($book['deposit_amount'], 2); ?></p>
                    <p class="text-muted">The deposit amount will be refunded when you return the book in good condition.</p>
                </div>

                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" class="mb-4">
                    <div class="mb-3">
                        <label for="rental_days" class="form-label">Rental Duration</label>
                        <select class="form-select" id="rental_days" name="rental_days" required>
                            <option value="7">7 Days</option>
                            <option value="14">14 Days</option>
                            <option value="30">30 Days</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <h5>Cost Breakdown</h5>
                        <p>Rent per day: $<span id="rent_per_day">0.00</span></p>
                        <p>Rental cost: $<span id="rental_cost">0.00</span></p>
                        <p>Deposit: $<?php echo number_format($book['deposit_amount'], 2); ?></p>
                        <p><strong>Total: $<span id="total_cost">0.00</span></strong></p>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Rental Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Start Date:</strong> <span id="start_date">-</span></p>
                                    <p><strong>End Date:</strong> <span id="end_date">-</span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Duration:</strong> <span id="duration">-</span> days</p>
                                    <p><strong>Rent per Day:</strong> $<span id="summary_rent_per_day">0.00</span></p>
                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col-12">
                                    <p><strong>Total Rental Cost:</strong> $<span id="summary_rental_cost">0.00</span></p>
                                    <p><strong>Deposit Amount:</strong> $<span id="summary_deposit"><?php echo number_format($book['deposit_amount'], 2); ?></span></p>
                                    <p class="h5"><strong>Total Amount Due:</strong> $<span id="summary_total">0.00</span></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if($book['stock'] > 0): ?>
                        <button type="submit" name="rent_book" class="btn btn-primary btn-lg">
                            Proceed to Checkout
                        </button>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            This book is currently out of stock for rental.
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        function formatDate(date) {
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        function calculateRent() {
            var days = parseInt(document.getElementById('rental_days').value);
            var deposit = <?php echo $book['deposit_amount']; ?>;
            var percentages = {
                7: 0.5,  // 50% of deposit for 7 days
                14: 0.62, // 62% of deposit for 14 days
                30: 0.75  // 75% of deposit for 30 days
            };
            
            var percentage = percentages[days];
            var rentPerDay = (deposit * percentage) / days;
            var rentalCost = rentPerDay * days;
            var totalCost = rentalCost + deposit;

            // Calculate dates
            var startDate = new Date();
            var endDate = new Date();
            endDate.setDate(endDate.getDate() + days);
            
            // Update cost breakdown
            document.getElementById('rent_per_day').textContent = rentPerDay.toFixed(2);
            document.getElementById('rental_cost').textContent = rentalCost.toFixed(2);
            document.getElementById('total_cost').textContent = totalCost.toFixed(2);
            
            // Update rental summary
            document.getElementById('start_date').textContent = formatDate(startDate);
            document.getElementById('end_date').textContent = formatDate(endDate);
            document.getElementById('duration').textContent = days;
            document.getElementById('summary_rent_per_day').textContent = rentPerDay.toFixed(2);
            document.getElementById('summary_rental_cost').textContent = rentalCost.toFixed(2);
            document.getElementById('summary_total').textContent = totalCost.toFixed(2);
        }

        // Add event listener for rental days change
        document.getElementById('rental_days').addEventListener('change', calculateRent);

        // Calculate initial values
        calculateRent();
    </script>
</body>
</html> 