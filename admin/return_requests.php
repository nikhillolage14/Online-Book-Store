<?php
session_start();
require_once '../config/database.php';

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Debug database connection
try {
    error_log("Testing database connection...");
    $pdo->query("SELECT 1");
    error_log("Database connection successful");
} catch (PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("Database connection failed");
}

// Get all return requests with order and user details
try {
    $stmt = $pdo->query("
        SELECT rr.*, o.id as order_id, u.username, u.email, b.title as book_title, oi.type
        FROM return_requests rr
        JOIN orders o ON rr.order_id = o.id
        JOIN users u ON rr.user_id = u.id
        JOIN books b ON rr.book_id = b.id
        JOIN order_items oi ON o.id = oi.order_id AND rr.book_id = oi.book_id
        WHERE oi.type = 'rental'
        ORDER BY rr.created_at DESC
    ");
    $return_requests = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error: " . $e->getMessage());
    $return_requests = [];
}

$current_page = 'returns';
require_once 'includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-undo-alt mr-2"></i>Rental Returns
                    </h1>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo count(array_filter($return_requests, function($r) { return $r['status'] == 'pending'; })); ?></h3>
                            <p>Pending Returns</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo count(array_filter($return_requests, function($r) { return $r['status'] == 'approved'; })); ?></h3>
                            <p>Approved Returns</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo count(array_filter($return_requests, function($r) { return $r['status'] == 'rejected'; })); ?></h3>
                            <p>Rejected Returns</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo count($return_requests); ?></h3>
                            <p>Total Returns</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-undo"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-tools">
                                <div class="input-group input-group-sm" style="width: 250px;">
                                    <input type="text" id="returnSearch" class="form-control float-right" placeholder="Search returns...">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-default">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-hover text-nowrap">
                                <thead>
                                    <tr>
                                        <th>Request ID</th>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Book</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Request Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($return_requests as $request): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted">#<?php echo str_pad($request['id'], 8, '0', STR_PAD_LEFT); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($request['order_id']): ?>
                                            <a href="view_order.php?id=<?php echo $request['order_id']; ?>" class="text-primary">
                                                #<?php echo str_pad($request['order_id'], 8, '0', STR_PAD_LEFT); ?>
                                            </a>
                                            <?php else: ?>
                                            <span class="text-muted">Order not found</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="font-weight-bold"><?php echo htmlspecialchars($request['username']); ?></span>
                                                <small class="text-muted"><?php echo htmlspecialchars($request['email']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="text-dark"><?php echo htmlspecialchars($request['book_title']); ?></span>
                                        </td>
                                        <td>
                                            <span class="text-muted"><?php echo htmlspecialchars(substr($request['return_reason'] ?? '', 0, 50)) . (strlen($request['return_reason'] ?? '') > 50 ? '...' : ''); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge" style="
                                                <?php 
                                                $status = $request['status'] ?? 'pending';
                                                switch($status) {
                                                    case 'pending':
                                                        echo 'background-color: #ffc107; color: #000;';
                                                        break;
                                                    case 'approved':
                                                        echo 'background-color: #28a745; color: #fff;';
                                                        break;
                                                    case 'rejected':
                                                        echo 'background-color: #dc3545; color: #fff;';
                                                        break;
                                                    default:
                                                        echo 'background-color: #6c757d; color: #fff;';
                                                }
                                                ?> font-weight: 500; padding: 5px 10px; border-radius: 20px;">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="text-dark"><?php echo date('M d, Y', strtotime($request['created_at'])); ?></span>
                                                <small class="text-muted"><?php echo date('H:i', strtotime($request['created_at'])); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <?php if ($request['status'] == 'pending'): ?>
                                                    <button type="button" class="btn btn-sm btn-success" onclick="updateStatus(<?php echo $request['id']; ?>, 'approved')" title="Approve Return">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-danger" onclick="updateStatus(<?php echo $request['id']; ?>, 'rejected')" title="Reject Return">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-info" onclick="viewDetails(<?php echo $request['id']; ?>)" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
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

<style>
.small-box {
    position: relative;
    display: block;
    margin-bottom: 20px;
    box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
    border-radius: 0.25rem;
}

.small-box > .inner {
    padding: 10px;
}

.small-box h3 {
    font-size: 2.2rem;
    font-weight: 700;
    margin: 0;
    white-space: nowrap;
    padding: 0;
}

.small-box p {
    font-size: 1rem;
}

.small-box .icon {
    color: rgba(0,0,0,.15);
    z-index: 0;
    position: absolute;
    right: 10px;
    top: 10px;
    font-size: 70px;
}

.small-box .icon i {
    font-size: 70px;
}

.bg-warning {
    background-color: #ffc107 !important;
}

.bg-success {
    background-color: #28a745 !important;
}

.bg-danger {
    background-color: #dc3545 !important;
}

.bg-info {
    background-color: #17a2b8 !important;
}

.table td {
    vertical-align: middle;
}

.btn-group .btn {
    margin: 0 2px;
}

.badge {
    font-size: 0.85rem;
}
</style>

<script>
// Search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('returnSearch');
    const tableRows = document.querySelectorAll('tbody tr');

    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        
        tableRows.forEach(row => {
            const requestId = row.cells[0].textContent.toLowerCase();
            const orderId = row.cells[1].textContent.toLowerCase();
            const customer = row.cells[2].textContent.toLowerCase();
            const book = row.cells[3].textContent.toLowerCase();
            const status = row.cells[5].textContent.toLowerCase();
            
            const matches = requestId.includes(searchTerm) || 
                          orderId.includes(searchTerm) || 
                          customer.includes(searchTerm) || 
                          book.includes(searchTerm) || 
                          status.includes(searchTerm);
            
            row.style.display = matches ? '' : 'none';
        });
    });
});

// Update return request status
function updateStatus(requestId, status) {
    if (confirm('Are you sure you want to ' + status + ' this return request?')) {
        fetch('update_return_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `request_id=${requestId}&status=${status}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Return request status updated successfully');
                location.reload();
            } else {
                alert(data.message || 'Error updating return request status');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating return request status. Please try again.');
        });
    }
}

// View return request details
function viewDetails(requestId) {
    fetch('get_return_details.php?id=' + requestId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('returnDetailsContent').innerHTML = data.html;
                $('#returnDetailsModal').modal('show');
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

<?php require_once 'includes/footer.php'; ?> 