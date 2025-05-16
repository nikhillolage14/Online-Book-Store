<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Fetch all books
$stmt = $pdo->query("SELECT * FROM books ORDER BY created_at DESC");
$books = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Books Management</h1>
                </div>
                <div class="col-sm-6">
                    <a href="add_book.php" class="btn btn-primary float-right">
                        <i class="fas fa-plus"></i> Add New Book
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Books</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($books as $book): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        $image_path = '/OBS/uploads/books/' . $book['image'];
                                        if ($book['image'] && file_exists('../uploads/books/' . $book['image'])): 
                                        ?>
                                            <img src="<?php echo $image_path; ?>" 
                                                 alt="<?php echo htmlspecialchars($book['title']); ?>"
                                                 class="img-thumbnail"
                                                 style="max-width: 100px; height: auto; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="no-image" style="width: 100px; height: 100px; background: #f8f9fa; display: flex; align-items: center; justify-content: center; border-radius: 4px;">
                                                <i class="fas fa-book fa-2x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td>₹<?php echo number_format($book['price'], 2); ?></td>
                                    <td><?php echo $book['stock']; ?></td>
                                    <td>
                                        <a href="edit_book.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger" 
                                                onclick="deleteBook(<?php echo $book['id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
function deleteBook(bookId) {
    if (confirm('Are you sure you want to delete this book?')) {
        window.location.href = 'delete_book.php?id=' + bookId;
    }
}
</script>

<?php require_once 'includes/footer.php'; ?> 