<?php
require_once 'config/database.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get search query if any
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Build the query
$query = "SELECT * FROM books WHERE 1=1";
$params = [];

if (!empty($category)) {
    // Get the category ID from the name
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->execute([$category]);
    $cat = $stmt->fetch();
    if ($cat) {
        $query .= " AND category_id = ?";
        $params[] = $cat['id'];
    }
}

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR author LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

$query .= " ORDER BY created_at DESC";

// Prepare and execute the query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Get base URL for images
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
$base_url = rtrim($base_url, '/');

require_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Books - Online Book Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Custom Styles */
        body {
            background-color: #f8f9fa;
            padding-top: 0;
        }
        
        .page-header {
            background: linear-gradient(45deg, rgba(0,0,0,0.8), rgba(0,0,0,0.6)), url('assets/images/books-bg.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
            padding: 80px 0;
            margin-bottom: 50px;
            position: relative;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(52, 152, 219, 0.3), rgba(46, 204, 113, 0.3));
        }
        
        .page-header .container {
            position: relative;
            z-index: 1;
        }
        
        .search-box {
            max-width: 700px;
            margin: 0 auto;
            position: relative;
        }
        
        .search-box .form-control {
            border-radius: 50px;
            padding: 15px 25px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .search-box .form-control:focus {
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }
        
        .search-box .btn {
            border-radius: 50px;
            padding: 15px 30px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: linear-gradient(45deg, #3498db, #2ecc71);
            border: none;
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
            transition: all 0.3s ease;
        }
        
        .search-box .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 204, 113, 0.4);
            background: linear-gradient(45deg, #2980b9, #27ae60);
        }
        
        .book-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            background: white;
            height: 100%;
            position: relative;
        }
        
        .book-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .book-image {
            height: 300px;
            object-fit: contain;
            background-color: #ffffff;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .book-card:hover .book-image {
            transform: scale(1.05);
        }
        
        .book-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #2c3e50;
            line-height: 1.4;
        }
        
        .book-author {
            font-size: 0.95rem;
            color: #7f8c8d;
            margin-bottom: 10px;
            font-style: italic;
        }
        
        .book-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2ecc71;
            margin: 10px 0;
        }
        
        .book-description {
            font-size: 0.95rem;
            color: #7f8c8d;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        .rental-price {
            font-size: 0.9rem;
            color: #3498db;
            margin-top: 5px;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #3498db, #2ecc71);
            border: none;
            padding: 12px 25px;
            border-radius: 25px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: linear-gradient(45deg, #2980b9, #27ae60);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }
        
        .card-body {
            padding: 25px;
        }
        
        .card-footer {
            background-color: transparent;
            border-top: none;
            padding: 20px 25px;
        }
        
        .no-results {
            text-align: center;
            padding: 80px 0;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin: 30px 0;
        }
        
        .no-results i {
            font-size: 5rem;
            color: #3498db;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .no-results h3 {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .no-results p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        /* Add smooth scrolling */
        html {
            scroll-behavior: smooth;
        }
        
        /* Add loading animation */
        .loading {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .loading.active {
            opacity: 1;
            visibility: visible;
        }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Loading Animation -->
    <div class="loading">
        <div class="loading-spinner"></div>
    </div>

    <!-- Page Header -->
    <header class="page-header text-center">
        <div class="container">
            <h1 class="display-3 mb-4 fw-bold">Discover Our Books</h1>
            <p class="lead mb-5 fs-4">Find your next favorite read from our extensive collection</p>
            <div class="search-box">
                <form method="GET" class="d-flex">
                    <input type="text" name="search" class="form-control me-3" placeholder="Search by title, author, or description..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Search
                    </button>
                </form>
            </div>
        </div>
    </header>

    <div class="container">
        <?php if (empty($books)): ?>
            <div class="no-results">
                <i class="fas fa-book-open"></i>
                <h3>No Books Found</h3>
                <p>Try adjusting your search or browse our collection</p>
                <a href="books.php" class="btn btn-primary mt-4">View All Books</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($books as $book): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <div class="book-card">
                            <?php 
                            $image_path = 'uploads/books/' . $book['image'];
                            if ($book['image'] && file_exists($image_path)): 
                            ?>
                                <img src="<?php echo $image_path; ?>" 
                                     class="book-image card-img-top" 
                                     alt="<?php echo htmlspecialchars($book['title']); ?>"
                                     onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'book-image d-flex align-items-center justify-content-center bg-light\'><i class=\'fas fa-book fa-3x text-muted\'></i></div>';">
                            <?php else: ?>
                                <div class="book-image d-flex align-items-center justify-content-center bg-light">
                                    <i class="fas fa-book fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                                <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                                <p class="book-description"><?php echo htmlspecialchars(substr($book['description'], 0, 100)) . '...'; ?></p>
                                <p class="book-price">₹<?php echo number_format($book['price'], 2); ?></p>
                                <?php if ($book['is_rental']): ?>
                                    <p class="rental-price"><i class="fas fa-clock me-2"></i>Rent: ₹<?php echo number_format($book['rent_price'], 2); ?>/day</p>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer">
                                <a href="book_details.php?id=<?php echo $book['id']; ?>" class="btn btn-primary w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php require_once 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show loading animation when form is submitted
        document.querySelector('form').addEventListener('submit', function() {
            document.querySelector('.loading').classList.add('active');
        });
    </script>
</body>
</html> 