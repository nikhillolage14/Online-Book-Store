<?php
/**
 * Helper functions for the Online Bookstore
 */

/**
 * Sanitize user input
 * @param string $input The input to sanitize
 * @return string The sanitized input
 */
function sanitize_input($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input);
    return $input;
}

/**
 * Generate a random token for CSRF protection
 * @return string The generated token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token The token to verify
 * @return bool True if token is valid, false otherwise
 */
function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirect to a specific URL
 * @param string $url The URL to redirect to
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Check if user is logged in
 * @return bool True if user is logged in, false otherwise
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user's ID
 * @return int|null The user's ID or null if not logged in
 */
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Format price with currency symbol
 * @param float $price The price to format
 * @return string The formatted price
 */
function format_price($price) {
    return '$' . number_format($price, 2);
}

/**
 * Get user's role
 * @param int $user_id The user's ID
 * @return string The user's role
 */
function get_user_role($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn() ?? 'user';
}

/**
 * Check if user is admin
 * @param int $user_id The user's ID
 * @return bool True if user is admin, false otherwise
 */
function is_admin($user_id) {
    return get_user_role($user_id) === 'admin';
}

/**
 * Get user's cart items
 * @param int $user_id The user's ID
 * @return array The user's cart items
 */
function get_cart_items($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.*, b.title, b.price, b.image 
        FROM cart c 
        JOIN books b ON c.book_id = b.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Calculate cart total
 * @param array $cart_items The cart items
 * @return float The cart total
 */
function calculate_cart_total($cart_items) {
    $total = 0;
    foreach ($cart_items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

/**
 * Get book details
 * @param int $book_id The book's ID
 * @return array|null The book details or null if not found
 */
function get_book_details($book_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$book_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get all books with optional filters
 * @param array $filters The filters to apply
 * @return array The filtered books
 */
function get_books($filters = []) {
    global $pdo;
    $sql = "SELECT * FROM books WHERE 1=1";
    $params = [];

    if (!empty($filters['category'])) {
        $sql .= " AND category = ?";
        $params[] = $filters['category'];
    }

    if (!empty($filters['search'])) {
        $sql .= " AND (title LIKE ? OR author LIKE ? OR description LIKE ?)";
        $search = "%{$filters['search']}%";
        $params = array_merge($params, [$search, $search, $search]);
    }

    if (!empty($filters['min_price'])) {
        $sql .= " AND price >= ?";
        $params[] = $filters['min_price'];
    }

    if (!empty($filters['max_price'])) {
        $sql .= " AND price <= ?";
        $params[] = $filters['max_price'];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Add book to cart
 * @param int $user_id The user's ID
 * @param int $book_id The book's ID
 * @param int $quantity The quantity to add
 * @return bool True if successful, false otherwise
 */
function add_to_cart($user_id, $book_id, $quantity = 1) {
    global $pdo;
    
    // Check if item already exists in cart
    $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND book_id = ?");
    $stmt->execute([$user_id, $book_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Update quantity
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?");
        return $stmt->execute([$quantity, $existing['id']]);
    } else {
        // Add new item
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, book_id, quantity) VALUES (?, ?, ?)");
        return $stmt->execute([$user_id, $book_id, $quantity]);
    }
}

/**
 * Remove item from cart
 * @param int $cart_id The cart item's ID
 * @return bool True if successful, false otherwise
 */
function remove_from_cart($cart_id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
    return $stmt->execute([$cart_id]);
}

/**
 * Update cart item quantity
 * @param int $cart_id The cart item's ID
 * @param int $quantity The new quantity
 * @return bool True if successful, false otherwise
 */
function update_cart_quantity($cart_id, $quantity) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
    return $stmt->execute([$quantity, $cart_id]);
}

/**
 * Clear user's cart
 * @param int $user_id The user's ID
 * @return bool True if successful, false otherwise
 */
function clear_cart($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    return $stmt->execute([$user_id]);
} 