<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Check if rental_returns table exists
try {
    $pdo->query("SELECT 1 FROM rental_returns LIMIT 1");
} catch (PDOException $e) {
    // Table doesn't exist, create it
    require_once 'create_rental_returns_table.php';
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_id'], $_POST['status'])) {
    $return_id = $_POST['return_id'];
    $status = $_POST['status'];
    
    try {
        // First check if the return request exists
        $check = $pdo->prepare("SELECT id FROM rental_returns WHERE id = ?");
        $check->execute([$return_id]);
        if (!$check->fetch()) {
            throw new Exception("Return request not found");
        }

        // Update the status
        $stmt = $pdo->prepare("UPDATE rental_returns SET status = ? WHERE id = ?");
        $result = $stmt->execute([$status, $return_id]);
        
        if ($result) {
            $_SESSION['success_message'] = "Return request status updated successfully.";
        } else {
            throw new Exception("Failed to update status");
        }
        
        header("Location: rental_returns.php");
        exit();
    } catch (Exception $e) {
        $error = "Error updating return request status: " . $e->getMessage();
        error_log("Return request update error: " . $e->getMessage());
    }
}

// Get all return requests
try {
    $stmt = $pdo->prepare("
        SELECT rr.*, o.id as order_id, u.username, u.email, b.title as book_title,
               oi.rental_days, oi.price as rental_price_per_day,
               (oi.price * oi.rental_days) as calculated_rent_amount,
               (b.price * oi.quantity) as original_deposit
        FROM rental_returns rr
        JOIN orders o ON rr.order_id = o.id
        JOIN users u ON rr.user_id = u.id
        JOIN books b ON rr.book_id = b.id
        JOIN order_items oi ON o.id = oi.order_id AND oi.book_id = rr.book_id
        WHERE oi.type = 'rental'
        ORDER BY rr.return_date DESC
    ");
    $stmt->execute();
    $rental_returns = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching return requests: " . $e->getMessage();
    error_log("Error fetching return requests: " . $e->getMessage());
    $rental_returns = [];
}

require_once 'includes/header.php';
?>

<div class="rental-management-page">
    <div class="container-fluid">
        <div class="rental-management-header">
            <h1>Rental Management</h1>
            <p class="subtitle">Manage book returns</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Rental Returns Section -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h2>Book Returns</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($rental_returns)): ?>
                            <div class="empty-state">
                                <i class="fas fa-box-open"></i>
                                <p>No return requests found</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Book</th>
                                            <th>User</th>
                                            <th>Return Date</th>
                                            <th>Days Rented</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rental_returns as $return): ?>
                                            <tr>
                                                <td>
                                                    <div class="book-info">
                                                        <strong><?php echo htmlspecialchars($return['book_title']); ?></strong>
                                                        <small>Order #<?php echo $return['order_id']; ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="user-info">
                                                        <strong><?php echo htmlspecialchars($return['username']); ?></strong>
                                                        <small><?php echo isset($return['email']) ? htmlspecialchars($return['email']) : ''; ?></small>
                                                    </div>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($return['return_date'])); ?></td>
                                                <td><?php echo $return['days_rented']; ?> days</td>
                                                <td>
                                                    <div class="amount-info">
                                                        <div>Rent: ₹<?php echo number_format($return['total_rent_amount'], 2); ?></div>
                                                        <div>Return: ₹<?php echo number_format($return['deposit_returned'], 2); ?></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo strtolower($return['status']); ?>">
                                                        <?php echo ucfirst($return['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-secondary dropdown-toggle" 
                                                                type="button" 
                                                                data-bs-toggle="dropdown">
                                                            Update Status
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li>
                                                                <form method="POST" class="dropdown-item-form">
                                                                    <input type="hidden" name="return_id" value="<?php echo $return['id']; ?>">
                                                                    <input type="hidden" name="status" value="pending">
                                                                    <button type="submit" class="dropdown-item">Mark as Pending</button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                <form method="POST" class="dropdown-item-form">
                                                                    <input type="hidden" name="return_id" value="<?php echo $return['id']; ?>">
                                                                    <input type="hidden" name="status" value="approved">
                                                                    <button type="submit" class="dropdown-item">Mark as Approved</button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                <form method="POST" class="dropdown-item-form">
                                                                    <input type="hidden" name="return_id" value="<?php echo $return['id']; ?>">
                                                                    <input type="hidden" name="status" value="rejected">
                                                                    <button type="submit" class="dropdown-item">Mark as Rejected</button>
                                                                </form>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-info ms-2" onclick="viewDetails(<?php echo $return['id']; ?>)" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Return Details Modal -->
<div class="modal fade" id="returnDetailsModal" tabindex="-1" role="dialog" aria-labelledby="returnDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="returnDetailsModalLabel">Return Request Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="returnDetailsContent">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>
</div>

<script>
// View return request details
function viewDetails(requestId) {
    fetch('get_return_details.php?id=' + requestId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('returnDetailsContent').innerHTML = data.html;
                const modal = new bootstrap.Modal(document.getElementById('returnDetailsModal'));
                modal.show();
            } else {
                alert(data.message || 'Error loading return request details');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading return request details. Please try again.');
        });
}
</script>

<style>
    .rental-management-page {
        padding: 0;
        background: #f8f9fa;
        min-height: 100vh;
    }

    .rental-management-header {
        margin-bottom: 20px;
        padding: 20px 0 0;
    }

    .rental-management-header h1 {
        font-size: 2rem;
        color: #2c3e50;
        margin: 0;
    }

    .rental-management-header .subtitle {
        color: #7f8c8d;
        margin: 5px 0 0;
    }

    .card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 20px;
    }

    .card-header {
        background: none;
        border-bottom: 2px solid #f8f9fa;
        padding: 20px;
    }

    .card-header h2 {
        font-size: 1.5rem;
        color: #2c3e50;
        margin: 0;
    }

    .card-body {
        padding: 20px;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #7f8c8d;
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 15px;
    }

    .table {
        margin: 0;
    }

    .table th {
        font-weight: 600;
        color: #2c3e50;
        border-top: none;
    }

    .book-info,
    .user-info {
        display: flex;
        flex-direction: column;
    }

    .book-info small,
    .user-info small {
        color: #7f8c8d;
        font-size: 0.8rem;
    }

    .amount-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .status-badge {
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .status-pending {
        background: #f1c40f;
        color: #fff;
    }

    .status-approved {
        background: #2ecc71;
        color: #fff;
    }

    .status-rejected {
        background: #e74c3c;
        color: #fff;
    }

    .dropdown-item-form {
        margin: 0;
    }

    .dropdown-item-form button {
        width: 100%;
        text-align: left;
        padding: 8px 20px;
        border: none;
        background: none;
        color: #2c3e50;
    }

    .dropdown-item-form button:hover {
        background: #f8f9fa;
    }

    @media (max-width: 768px) {
        .rental-management-page {
            padding: 0;
        }

        .table-responsive {
            margin: 0 -20px;
        }

        .table th,
        .table td {
            white-space: nowrap;
        }
    }
</style>

<?php require_once 'includes/footer.php'; ?> 