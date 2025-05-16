<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if request ID is provided
if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing request ID']);
    exit();
}

$request_id = $_GET['id'];

try {
    // Get return request details with related information
    $stmt = $pdo->prepare("
        SELECT rr.*, o.id as order_id, u.username, u.email, b.title as book_title, b.price,
               oi.rental_days, oi.price as rental_price_per_day,
               (oi.price * oi.rental_days) as calculated_rent_amount,
               (b.price * oi.quantity) as original_deposit
        FROM rental_returns rr
        JOIN orders o ON rr.order_id = o.id
        JOIN users u ON rr.user_id = u.id
        JOIN books b ON rr.book_id = b.id
        JOIN order_items oi ON o.id = oi.order_id AND rr.book_id = oi.book_id
        WHERE rr.id = ?
    ");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch();

    if (!$request) {
        echo json_encode(['success' => false, 'message' => 'Return request not found']);
        exit();
    }

    // Generate HTML for the modal content
    $html = '
    <div class="row">
        <div class="col-md-6">
            <h6>Customer Information</h6>
            <table class="table table-bordered">
                <tr>
                    <th style="width: 150px;">Name</th>
                    <td>' . htmlspecialchars($request['username']) . '</td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td>' . htmlspecialchars($request['email']) . '</td>
                </tr>
            </table>
        </div>
        <div class="col-md-6">
            <h6>Return Information</h6>
            <table class="table table-bordered">
                <tr>
                    <th style="width: 150px;">Order ID</th>
                    <td>
                        <a href="view_order.php?id=' . $request['order_id'] . '">
                            #' . str_pad($request['order_id'], 8, '0', STR_PAD_LEFT) . '
                        </a>
                    </td>
                </tr>
                <tr>
                    <th>Book</th>
                    <td>' . htmlspecialchars($request['book_title']) . '</td>
                </tr>
                <tr>
                    <th>Rental Days</th>
                    <td>' . $request['rental_days'] . ' days</td>
                </tr>
                <tr>
                    <th>Rent Amount</th>
                    <td>₹' . number_format($request['calculated_rent_amount'], 2) . '</td>
                </tr>
                <tr>
                    <th>Deposit Returned</th>
                    <td>₹' . number_format($request['deposit_returned'], 2) . '</td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>
                        <span class="badge" style="
                            ' . ($request['status'] == 'pending' ? 'background-color: #ffc107; color: #000;' : 
                               ($request['status'] == 'approved' ? 'background-color: #28a745; color: #fff;' : 
                                'background-color: #dc3545; color: #fff;')) . '
                            font-weight: 500; padding: 5px 10px;">
                            ' . ucfirst($request['status']) . '
                        </span>
                    </td>
                </tr>
                <tr>
                    <th>Return Date</th>
                    <td>' . date('M d, Y H:i', strtotime($request['return_date'])) . '</td>
                </tr>
            </table>
        </div>
    </div>';

    echo json_encode(['success' => true, 'html' => $html]);
} catch (PDOException $e) {
    error_log("Error in get_return_details.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?> 