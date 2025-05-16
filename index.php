<?php
session_start();
require_once 'config/database.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get base URL for images
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
$base_url = rtrim($base_url, '/');

// Fetch latest books
$stmt = $pdo->query("SELECT * FROM books ORDER BY created_at DESC LIMIT 8");
$latest_books = $stmt->fetchAll();

// Fetch more books for new arrivals
$stmt = $pdo->query("SELECT * FROM books ORDER BY created_at DESC LIMIT 8 OFFSET 8");
$new_arrivals = $stmt->fetchAll();

// Fetch categories for dropdown
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch real statistics
$total_books = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
// Modified customer count query with error checking
try {
    $total_customers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer' OR role IS NULL")->fetchColumn();
    if ($total_customers === false) {
        $total_customers = 0;
    }
} catch (PDOException $e) {
    error_log("Error counting customers: " . $e->getMessage());
    $total_customers = 0;
}
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn();

$category_id = isset($_GET['category']) ? intval($_GET['category']) : null;

require_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Book Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }
        /* Parallax Hero */
        .hero-section {
            position: relative;
            min-height: 55vh;
            padding: 40px 0 30px 0;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .hero-bg {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: url('assets/img/hero-bg.jpg') center/cover no-repeat fixed;
            z-index: 1;
            filter: brightness(0.6) blur(1px);
        }
        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
        }
        .hero-title {
            font-size: 3.5rem;
            font-weight: bold;
            letter-spacing: 2px;
            text-shadow: 0 4px 24px #000a;
            animation: fadeInDown 1.2s;
        }
        .hero-subtitle {
            font-size: 1.7rem;
            margin-bottom: 2rem;
            animation: fadeInUp 1.5s;
        }
        .hero-btn {
            font-size: 1.3rem;
            padding: 0.8rem 2.5rem;
            border-radius: 30px;
            margin-top: 2rem;
            box-shadow: 0 2px 12px #0003;
            background: linear-gradient(90deg, #ffb347 0%, #ffcc33 100%);
            color: #222;
            border: none;
            font-weight: bold;
            animation: pulse 2s infinite;
        }
        @keyframes fadeInDown { from { opacity:0; transform:translateY(-40px);} to {opacity:1; transform:translateY(0);} }
        @keyframes fadeInUp { from { opacity:0; transform:translateY(40px);} to {opacity:1; transform:translateY(0);} }
        @keyframes pulse { 0% {box-shadow:0 0 0 0 #ffb34777;} 70% {box-shadow:0 0 0 20px #ffb34700;} 100% {box-shadow:0 0 0 0 #ffb34777;} }

        /* Animated Book Grid */
        .book-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            justify-content: center;
        }
        .book-card {
            transition: all 0.3s ease;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            background: white;
            overflow: hidden;
            position: relative;
        }
        .book-card:hover {
            transform: translateY(-10px) scale(1.03);
            box-shadow: 0 8px 25px rgba(0,0,0,0.18);
            z-index: 2;
        }
        .book-card img {
            transition: transform 0.3s;
        }
        .book-card:hover img {
            transform: scale(1.05);
        }
        .book-card .book-info {
            padding: 1rem;
        }
        .book-card .book-title {
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .book-card .book-price {
            color: #ffb347;
            font-weight: bold;
        }
        .book-card .badge {
            position: absolute;
            top: 12px; left: 12px;
            background: linear-gradient(90deg, #ffb347 0%, #ffcc33 100%);
            color: #222;
            font-weight: bold;
        }

        /* Genre Cards */
        .genre-card {
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 2px 16px #0001;
            background: linear-gradient(120deg, #e0c3fc 0%, #8ec5fc 100%);
            text-align: center;
            padding: 2rem 1rem;
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
        }
        .genre-card:hover {
            transform: scale(1.05) rotate(1deg);
            box-shadow: 0 8px 32px #0002;
        }
        .genre-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #6a11cb;
        }

        /* Animated Counters */
        .stat-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 16px #0001;
            padding: 2rem 1rem;
            margin: 1rem;
        }
        .stat-icon {
            font-size: 2.2rem;
            color: #ffb347;
        }

        /* Testimonial Carousel */
        .testimonial-carousel .carousel-item {
            min-height: 220px;
        }
        .testimonial-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 16px #0001;
            padding: 2rem;
            margin: 1rem auto;
            max-width: 600px;
        }
        .testimonial-card .fa-quote-left {
            color: #007bff;
            font-size: 1.5rem;
        }
        .testimonial-avatar {
            width: 60px; height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 1rem;
        }

        /* Floating Chat Button */
        .chat-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: linear-gradient(90deg, #007bff 0%, #00c6ff 100%);
            color: #fff;
            border-radius: 50%;
            width: 60px; height: 60px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem;
            box-shadow: 0 4px 24px #007bff55;
            z-index: 999;
            cursor: pointer;
            transition: background 0.2s;
        }
        .chat-btn:hover {
            background: linear-gradient(90deg, #00c6ff 0%, #007bff 100%);
        }

        /* Browse by Genre Section (4 categories, modern design) */
        .genre-card-custom {
            background: linear-gradient(135deg, #f8fafc 60%, #e0e7ff 100%);
            border-radius: 18px;
            transition: transform 0.2s, box-shadow 0.2s, background 0.2s;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        .genre-card-custom:hover {
            transform: translateY(-8px) scale(1.04);
            box-shadow: 0 8px 32px #6366f180;
            background: linear-gradient(135deg, #e0e7ff 60%, #f8fafc 100%);
        }
        .genre-icon {
            font-size: 2.5rem;
            color: #6366f1;
            transition: color 0.2s;
        }
        .genre-card-custom:hover .genre-icon {
            color: #f59e42;
        }

        .category-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            height: 100%;
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .category-icon {
            font-size: 3rem;
            color: #2c3e50;
            margin-bottom: 1rem;
        }

        .category-card h3 {
            color: #2c3e50;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .category-card p {
            color: #666;
            margin-bottom: 1.5rem;
        }

        .category-stats {
            display: flex;
            justify-content: space-around;
            color: #666;
            font-size: 0.9rem;
        }

        .category-stats span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .category-stats i {
            color: #2c3e50;
        }
    </style>
</head>
<body>
    <!-- Hero Section-->
    <section class="hero-section position-relative d-flex align-items-center justify-content-center" style="min-height:60vh; background: url('assets/img/hero.jpg') center/cover no-repeat;">
        <div style="position:absolute; inset:0; background:rgba(0,0,0,0.55); backdrop-filter: blur(2px);"></div>
        <div class="container hero-content text-center position-relative" style="z-index:2;">
            <h1 class="display-2 fw-bold text-white mb-3" style="text-shadow:0 4px 24px #000a;">Find Your Next Favorite Book</h1>
            <p class="lead fs-3 text-white mb-4" style="text-shadow:0 2px 8px #0008;">
                Discover, rent, or buy from thousands of titles. <span class="text-warning fw-bold">Read. Dream. Repeat.</span>
            </p>
            <form action="books.php" method="get" class="d-flex justify-content-center mb-4" style="max-width:500px;margin:auto;">
                <input type="text" name="search" class="form-control form-control-lg rounded-start-pill" placeholder="Search for books, authors, or genres..." style="border:none;">
                <button class="btn btn-warning btn-lg rounded-end-pill px-4" type="submit"><i class="fas fa-search"></i></button>
            </form>
            <a href="books.php" class="btn btn-lg btn-primary px-5 py-3 fw-bold shadow mt-2" style="border-radius:30px; font-size:1.3rem;">
                Browse Collection <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <!-- Decorative SVG Wave -->
        <div style="position:absolute;bottom:-1px;left:0;width:100%;overflow:hidden;line-height:0;z-index:2;">
            <svg viewBox="0 0 1200 120" preserveAspectRatio="none" style="display:block;width:100%;height:60px;">
                <path d="M0,0V46.29c47.09,22,104.37,29.05,158,17.39C230.13,51.44,284.09,17.09,339,7.82c54.52-9.18,112.09,6.13,166,24.26,59.09,19.7,112.09,44.09,173,38.13,31.09-2.91,60.09-13.09,90-21.39,41.09-11.09,85.09-16.09,127-6.09,36.09,8.09,70.09,27.09,104,35.09,40.09,9.09,81.09,3.09,120-11.09V0Z" opacity=".25" fill="#fff"></path>
                <path d="M0,0V15.81C47.09,36.81,104.37,44.81,158,33.81C230.13,19.81,284.09,0.81,339,0.81c54.52,0,112.09,19,166,37.13,59.09,19.7,112.09,44.09,173,38.13,31.09-2.91,60.09-13.09,90-21.39,41.09-11.09,85.09-16.09,127-6.09,36.09,8.09,70.09,27.09,104,35.09,40.09,9.09,81.09,3.09,120-11.09V0Z" opacity=".5" fill="#fff"></path>
                <path d="M0,0V5.81C47.09,26.81,104.37,34.81,158,23.81C230.13,9.81,284.09-10.19,339-10.19c54.52,0,112.09,19,166,37.13,59.09,19.7,112.09,44.09,173,38.13,31.09-2.91,60.09-13.09,90-21.39,41.09-11.09,85.09-16.09,127-6.09,36.09,8.09,70.09,27.09,104,35.09,40.09,9.09,81.09,3.09,120-11.09V0Z" fill="#fff"></path>
            </svg>
        </div>
    </section>

    <!-- Animated Book Showcase -->
    <section class="container my-5">
        <h2 class="text-center mb-4 fw-bold">Trending Books</h2>
        <div class="container">
            <div class="row g-4">
                <?php foreach ($latest_books as $book): ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3 d-flex">
                    <div class="card book-card card flex-fill position-relative animate__animated animate__fadeInUp" style="border-radius:18px; box-shadow:0 4px 16px #0001; overflow:hidden;">
                        <!-- BADGES -->
                        <?php if ($book['stock'] == 0): ?>
                            <span class="badge bg-danger position-absolute top-0 end-0 m-2">Out of Stock</span>
                        <?php elseif (strtotime($book['created_at']) > strtotime('-30 days')): ?>
                            <span class="badge bg-success position-absolute top-0 end-0 m-2">New</span>
                        <?php endif; ?>
                        <!-- IMAGE -->
                        <img src="uploads/books/<?php echo htmlspecialchars($book['image']); ?>"
                             alt="<?php echo htmlspecialchars($book['title']); ?>"
                             class="card-img-top"
                             style="height:220px;object-fit:cover;background:#f8f9fa;"
                             onerror="this.onerror=null;this.src='assets/img/placeholder.png';">
                        <!-- CARD BODY -->
                        <div class="card-body d-flex flex-column">
                            <h5 class="book-title mb-1" style="font-weight:700;"><?php echo htmlspecialchars($book['title']); ?></h5>
                            <div class="book-author mb-2 text-muted" style="font-size:0.95rem;">by <?php echo htmlspecialchars($book['author']); ?></div>
                            <div class="mb-2">
                                <span class="text-warning">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star-half-alt"></i>
                                </span>
                                <span class="small text-muted">(123)</span>
                            </div>
                            <div class="book-price mb-2" style="font-size:1.2rem;font-weight:700;color:#2ecc71;">
                                ₹<?php echo number_format($book['price'], 2); ?>
                            </div>
                            <?php if ($book['is_rental']): ?>
                                <div class="rental-price mb-2" style="color:#3498db;">
                                    Rent: ₹<?php echo number_format($book['rent_price'], 2); ?>/day
                                </div>
                            <?php endif; ?>
                            <p class="book-description flex-grow-1" style="font-size:0.95rem;color:#7f8c8d;">
                                <?php echo htmlspecialchars(mb_strimwidth($book['description'], 0, 60, '...')); ?>
                            </p>
                            <a href="book_details.php?id=<?php echo $book['id']; ?>" class="btn btn-primary w-100 mt-auto" style="border-radius:25px;">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Animated Counters -->
    <section class="container my-5">
        <div class="row text-center">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon mb-2"><i class="fas fa-book"></i></div>
                    <h2 class="fw-bold" id="stat-books">0</h2>
                    <p>Books Available</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon mb-2"><i class="fas fa-users"></i></div>
                    <h2 class="fw-bold"><?php echo $total_customers; ?></h2>
                    <p>Happy Customers</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon mb-2"><i class="fas fa-truck"></i></div>
                    <h2 class="fw-bold" id="stat-orders">0</h2>
                    <p>Orders Delivered</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Browse by Genre Section (4 categories, modern design) -->
    <section class="container my-5">
        <h2 class="text-center mb-4 fw-bold">Browse by Genre</h2>
        <div class="row g-4 justify-content-center">
            <div class="col-6 col-md-3">
                <a href="books.php?category=Fiction" class="text-decoration-none">
                    <div class="genre-card-custom text-center p-4 shadow-sm h-100">
                        <div class="genre-icon mb-3">
                            <i class="fas fa-feather-alt"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Fiction</h5>
                        <p class="text-muted small mb-0">Stories that spark imagination</p>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="books.php?category=Business" class="text-decoration-none">
                    <div class="genre-card-custom text-center p-4 shadow-sm h-100">
                        <div class="genre-icon mb-3">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Business</h5>
                        <p class="text-muted small mb-0">Grow your knowledge and career</p>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="books.php?category=Education" class="text-decoration-none">
                    <div class="genre-card-custom text-center p-4 shadow-sm h-100">
                        <div class="genre-icon mb-3">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Education</h5>
                        <p class="text-muted small mb-0">Learn, explore, and succeed</p>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="books.php?category=Romance" class="text-decoration-none">
                    <div class="genre-card-custom text-center p-4 shadow-sm h-100">
                        <div class="genre-icon mb-3">
                            <i class="fas fa-heart"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Romance</h5>
                        <p class="text-muted small mb-0">Fall in love with every page</p>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- Newsletter Signup -->
    <section class="container newsletter-section text-center my-5">
        <h4 class="mb-3">Join Our Book Lovers Community</h4>
        <p>Get exclusive offers, new arrivals, and reading tips straight to your inbox!</p>
        <form class="row justify-content-center">
            <div class="col-md-6 col-10 mb-2">
                <input type="email" class="form-control" placeholder="Enter your email">
            </div>
            <div class="col-md-2 col-6 mb-2">
                <button class="btn btn-warning w-100">Subscribe</button>
            </div>
        </form>
    </section>

    <?php require_once 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animated stats
        function animateValue(id, start, end, duration) {
            let range = end - start;
            let current = start;
            let increment = end > start ? 1 : -1;
            let stepTime = Math.abs(Math.floor(duration / range));
            let obj = document.getElementById(id);
            let timer = setInterval(function() {
                current += increment;
                obj.textContent = current;
                if (current == end) {
                    clearInterval(timer);
                }
            }, stepTime);
        }
        // Real statistics from PHP
        animateValue("stat-books", 0, <?php echo $total_books; ?>, 1200);
        animateValue("stat-orders", 0, <?php echo $total_orders; ?>, 1200);
    </script>
</body>
</html> 