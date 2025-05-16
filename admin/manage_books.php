<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    try {
        $pdo->beginTransaction();
        
        // Handle image upload
        $image_name = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/books/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $image_name = uniqid() . '.' . $file_extension;
            $target_file = $upload_dir . $image_name;
            
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                throw new Exception("Failed to upload image");
            }
        }
        
        // Calculate rent price based on deposit amount
        $is_rental = isset($_POST['is_rental']) ? 1 : 0;
        $deposit_amount = $is_rental ? floatval($_POST['deposit_amount']) : 0;
        $rent_price = 0;
        
        if ($is_rental && $deposit_amount > 0) {
            // Calculate rent price for 7 days (as base price)
            $max_rent = $deposit_amount * 0.8; // 80% of deposit
            $rent_price = $max_rent / 7; // Per day rent
        }
        
        // Insert book
        $stmt = $pdo->prepare("
            INSERT INTO books (
                title, author, isbn, description, price, 
                stock_quantity, category_id, image, 
                is_rental, rent_price, deposit_amount
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $_POST['title'],
            $_POST['author'],
            $_POST['isbn'],
            $_POST['description'],
            $_POST['price'],
            $_POST['stock'],
            $_POST['category_id'],
            $image_name,
            $is_rental,
            $rent_price,
            $deposit_amount
        ]);
        
        $pdo->commit();
        $success = "Book added successfully!";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Get existing books
$stmt = $pdo->query("
    SELECT b.*, c.name as category_name 
    FROM books b 
    LEFT JOIN categories c ON b.category_id = c.id 
    ORDER BY b.created_at DESC
");
$books = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Books - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<?php require_once 'includes/header.php'; ?>

<div class="container mt-4">
    <h2>Manage Books</h2>
    
    <!-- Add Book Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h4>Add New Book</h4>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Author</label>
                            <input type="text" name="author" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Price (₹)</label>
                            <input type="number" name="price" class="form-control" step="0.01" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Stock Quantity</label>
                            <input type="number" name="stock" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-control" required>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Book Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                    </div>
                </div>

                <div class="rental-settings mt-3">
                    <h5>Rental Settings</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="is_rental" id="is_rental" class="form-check-input" onchange="toggleRentalSettings(this)">
                                    <label class="form-check-label" for="is_rental">Available for Rent</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div id="rental_options" style="display: none;">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Deposit Amount (₹)</label>
                                    <input type="number" name="deposit_amount" id="deposit_amount" class="form-control" step="0.01" onchange="calculateRent()">
                                    <small class="text-muted">Rent will be automatically calculated based on deposit amount</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="rental-durations mt-3">
                            <h6>Rental Durations</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6>7 Days</h6>
                                            <div class="rent-amount">₹<span id="rent_7">0.00</span></div>
                                            <small class="text-muted">Per day: ₹<span id="per_day_7">0.00</span></small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6>14 Days</h6>
                                            <div class="rent-amount">₹<span id="rent_14">0.00</span></div>
                                            <small class="text-muted">Per day: ₹<span id="per_day_14">0.00</span></small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6>30 Days</h6>
                                            <div class="rent-amount">₹<span id="rent_30">0.00</span></div>
                                            <small class="text-muted">Per day: ₹<span id="per_day_30">0.00</span></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                The total rent amount will always be less than the deposit amount to ensure proper security.
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" name="add_book" class="btn btn-primary">Add Book</button>
            </form>
        </div>
    </div>
    
    <!-- Existing Books Table -->
    <!-- ... rest of the code ... -->
</div>

<style>
.rental-settings {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
}

.rental-durations .card {
    text-align: center;
    transition: all 0.3s ease;
}

.rental-durations .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.rent-amount {
    font-size: 1.5rem;
    font-weight: 600;
    color: #2c3e50;
    margin: 10px 0;
}

.text-muted {
    font-size: 0.875rem;
}
</style>

<script>
function toggleRentalSettings(checkbox) {
    const rentalOptions = document.getElementById('rental_options');
    rentalOptions.style.display = checkbox.checked ? 'block' : 'none';
    if (!checkbox.checked) {
        document.getElementById('deposit_amount').value = '';
        calculateRent();
    }
}

function calculateRent() {
    const depositAmount = parseFloat(document.getElementById('deposit_amount').value) || 0;
    const durations = [7, 14, 30];
    
    durations.forEach(days => {
        // Calculate maximum rent (80% of deposit)
        const maxRent = depositAmount * 0.8;
        // Calculate rent per day
        const rentPerDay = maxRent / days;
        // Calculate total rent
        const totalRent = rentPerDay * days;
        
        // Update display
        document.getElementById(`rent_${days}`).textContent = totalRent.toFixed(2);
        document.getElementById(`per_day_${days}`).textContent = rentPerDay.toFixed(2);
    });
}

// Add event listener for deposit amount changes
document.getElementById('deposit_amount').addEventListener('input', calculateRent);
</script>
// ... existing code ... 