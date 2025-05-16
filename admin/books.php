<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
require_once '../config/config.php';
require_once '../config/database.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Create uploads directory if it doesn't exist
$upload_dir = '../uploads/books/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

try {
    // Fetch categories for dropdown (place this before your form)
    $categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

    // Handle book deletion
    if(isset($_POST['delete_book'])) {
        $book_id = $_POST['book_id'];
        
        // Get image path before deleting
        $stmt = $pdo->prepare("SELECT image FROM books WHERE id = ?");
        $stmt->execute([$book_id]);
        $book = $stmt->fetch();
        
        // Delete the book
        $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
        $stmt->execute([$book_id]);
        
        // Delete the image file if it exists
        if ($book && $book['image'] && file_exists($upload_dir . $book['image'])) {
            unlink($upload_dir . $book['image']);
        }
        
        header('Location: books.php');
        exit();
    }

    // Handle book addition/editing
    if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_book'])) {
        $title = $_POST['title'];
        $author = $_POST['author'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];
        $is_rental = isset($_POST['is_rental']) ? 1 : 0;
        $category_id = $_POST['category_id'];
        $deposit_amount = $is_rental ? floatval($_POST['deposit_amount']) : 0;
        
        // Calculate rent price based on deposit amount
        $rent_price = 0;
        if ($is_rental && $deposit_amount > 0) {
            // Different percentages based on duration
            $percentages = [
                7 => 0.50,  // 50% of deposit for 7 days
                14 => 0.62, // 62% of deposit for 14 days
                30 => 0.75  // 75% of deposit for 30 days
            ];
            
            // Calculate base rent price (using 7 days as default)
            $max_rent = $deposit_amount * $percentages[7];
            $rent_price = $max_rent / 7; // Per day rent
        }
        
        // Handle image upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $image = uniqid() . '.' . $file_extension;
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image);
            }
        }
        
        if(isset($_POST['book_id'])) {
            // Update existing book
            $book_id = $_POST['book_id'];
            
            // If new image was uploaded, delete old image
            if ($image) {
                $stmt = $pdo->prepare("SELECT image FROM books WHERE id = ?");
                $stmt->execute([$book_id]);
                $old_book = $stmt->fetch();
                if ($old_book['image'] && file_exists($upload_dir . $old_book['image'])) {
                    unlink($upload_dir . $old_book['image']);
                }
                
                $stmt = $pdo->prepare("UPDATE books SET title = ?, author = ?, description = ?, price = ?, rent_price = ?, stock = ?, is_rental = ?, image = ?, category_id = ?, deposit_amount = ? WHERE id = ?");
                $stmt->execute([$title, $author, $description, $price, $rent_price, $stock, $is_rental, $image, $category_id, $deposit_amount, $book_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE books SET title = ?, author = ?, description = ?, price = ?, rent_price = ?, stock = ?, is_rental = ?, category_id = ?, deposit_amount = ? WHERE id = ?");
                $stmt->execute([$title, $author, $description, $price, $rent_price, $stock, $is_rental, $category_id, $deposit_amount, $book_id]);
            }
            $_SESSION['success_message'] = "Book updated successfully!";
        } else {
            // Add new book
            $stmt = $pdo->prepare("INSERT INTO books (title, author, description, price, rent_price, stock, is_rental, image, category_id, deposit_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $author, $description, $price, $rent_price, $stock, $is_rental, $image, $category_id, $deposit_amount]);
            $_SESSION['success_message'] = "Book added successfully!";
        }
        header('Location: books.php');
        exit();
    }

    // Get all books
    $stmt = $pdo->query("SELECT * FROM books ORDER BY id DESC");
    $books = $stmt->fetchAll();

    // Count new/unattended orders (pending or processing)
    $new_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'processing')")->fetchColumn();

    // Count new rental orders (if you have a way to identify them)
    $new_rentals = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'processing' AND payment_method = 'rental'")->fetchColumn();

} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
} catch(Exception $e) {
    die("Error: " . $e->getMessage());
}

// Include admin header
require_once 'includes/header.php';
?>

<h2>Manage Books</h2>

<?php if(isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php 
        echo $_SESSION['success_message'];
        unset($_SESSION['success_message']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Add/Edit Book Form -->
<div class="card mb-4">
    <div class="card-header">
        <h4><?php echo isset($_GET['edit']) ? 'Edit Book' : 'Add New Book'; ?></h4>
    </div>
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <?php if(isset($_GET['edit'])): 
                $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
                $stmt->execute([$_GET['edit']]);
                $book = $stmt->fetch();
            ?>
                <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
            <?php endif; ?>
            
            <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input type="text" class="form-control" id="title" name="title" value="<?php echo isset($book) ? $book['title'] : ''; ?>" required>
            </div>
            
            <div class="mb-3">
                <label for="author" class="form-label">Author</label>
                <input type="text" class="form-control" id="author" name="author" value="<?php echo isset($book) ? $book['author'] : ''; ?>" required>
            </div>
            
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3" required><?php echo isset($book) ? $book['description'] : ''; ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="price" class="form-label">Price</label>
                        <input type="number" class="form-control" id="price" name="price" step="0.01" value="<?php echo isset($book) ? $book['price'] : ''; ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="deposit_amount" class="form-label">Deposit Amount</label>
                        <input type="number" class="form-control" id="deposit_amount" name="deposit_amount" step="0.01" value="<?php echo isset($book) ? $book['deposit_amount'] : ''; ?>" onchange="calculateRent()">
                        <small class="text-muted">Rent will be automatically calculated based on deposit amount</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="stock" class="form-label">Stock</label>
                        <input type="number" class="form-control" id="stock" name="stock" value="<?php echo isset($book) ? $book['stock'] : ''; ?>" required>
                    </div>
                </div>
            </div>
            
            <div id="rental_calculations" style="display: none;" class="mb-3">
                <h6>Rental Calculations</h6>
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
            
            <div class="mb-3">
                <label for="category_id" class="form-label">Category</label>
                <select class="form-control" id="category_id" name="category_id" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"
                            <?php if (isset($book) && $book['category_id'] == $cat['id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label for="image" class="form-label">Book Image</label>
                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                <?php if(isset($book) && $book['image']): ?>
                    <div class="text-center mb-4">
                        <img 
                            src="uploads/books/<?php echo htmlspecialchars($book['image']); ?>" 
                            alt="<?php echo htmlspecialchars($book['title']); ?>" 
                            style="width:100%; max-width:300px; height:auto; object-fit:contain; display:block; margin:auto; border-radius:12px; box-shadow:0 2px 12px #0001; background:#f8f9fa;"
                        >
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="is_rental" name="is_rental" <?php echo (isset($book) && $book['is_rental']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_rental">
                        Available for Rent
                    </label>
                </div>
            </div>
            
            <button type="submit" name="submit_book" class="btn btn-primary"><?php echo isset($_GET['edit']) ? 'Update Book' : 'Add Book'; ?></button>
            <?php if(isset($_GET['edit'])): ?>
                <a href="books.php" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Books List -->
<div class="card">
    <div class="card-header">
        <h4>All Books</h4>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Price</th>
                        <th>Rent Price</th>
                        <th>Stock</th>
                        <th>Rental</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(isset($books) && count($books) > 0): ?>
                        <?php foreach($books as $book): ?>
                        <tr>
                            <td><?php echo $book['id']; ?></td>
                            <td>
                                <?php if($book['image']): ?>
                                    <img 
                                        src="../uploads/books/<?php echo htmlspecialchars($book['image']); ?>" 
                                        alt="<?php echo htmlspecialchars($book['title']); ?>" 
                                        style="width:50px; height:70px; object-fit:cover; border-radius:4px;"
                                    >
                                <?php else: ?>
                                    <span class="text-muted">No image</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($book['title']); ?></td>
                            <td><?php echo htmlspecialchars($book['author']); ?></td>
                            <td>₹<?php echo number_format($book['price'], 2); ?></td>
                            <td>₹<?php echo number_format($book['rent_price'], 2); ?></td>
                            <td><?php echo $book['stock']; ?></td>
                            <td><?php echo $book['is_rental'] ? 'Yes' : 'No'; ?></td>
                            <td>
                                <a href="books.php?edit=<?php echo $book['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                    <button type="submit" name="delete_book" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this book?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center">No books found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function calculateRent() {
    const depositAmount = parseFloat(document.getElementById('deposit_amount').value) || 0;
    const isRental = document.getElementById('is_rental').checked;
    const rentalCalculations = document.getElementById('rental_calculations');
    
    rentalCalculations.style.display = isRental ? 'block' : 'none';
    
    if (isRental && depositAmount > 0) {
        // Different percentages based on duration
        const percentages = {
            7: 0.50,  // 50% of deposit for 7 days
            14: 0.62, // 62% of deposit for 14 days
            30: 0.75  // 75% of deposit for 30 days
        };
        
        Object.entries(percentages).forEach(([days, percentage]) => {
            const maxRent = depositAmount * percentage;
            const rentPerDay = maxRent / days;
            const totalRent = rentPerDay * days;
            
            document.getElementById(`rent_${days}`).textContent = totalRent.toFixed(2);
            document.getElementById(`per_day_${days}`).textContent = rentPerDay.toFixed(2);
        });
    }
}

// Add event listeners
document.getElementById('is_rental').addEventListener('change', calculateRent);
document.getElementById('deposit_amount').addEventListener('input', calculateRent);

// Calculate initial values if editing
if (document.getElementById('is_rental').checked) {
    calculateRent();
}
</script>

<style>
.rental-calculations {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
}

.rental-calculations .card {
    text-align: center;
    transition: all 0.3s ease;
}

.rental-calculations .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.rent-amount {
    font-size: 1.5rem;
    font-weight: 600;
    color: #2c3e50;
    margin: 10px 0;
}

.rental-calculations .card:nth-child(1) {
    border-left: 4px solid #28a745; /* Green for 7 days */
}

.rental-calculations .card:nth-child(2) {
    border-left: 4px solid #17a2b8; /* Blue for 14 days */
}

.rental-calculations .card:nth-child(3) {
    border-left: 4px solid #6f42c1; /* Purple for 30 days */
}
</style>

<?php require_once 'includes/footer.php'; ?> 