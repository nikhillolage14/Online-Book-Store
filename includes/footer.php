    </main>
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>About Us</h3>
                <p>Your one-stop destination for all your reading needs. We offer a wide selection of books across various genres.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="<?php echo url(); ?>">Home</a></li>
                    <li><a href="<?php echo url('books.php'); ?>">Books</a></li>
                    <li><a href="<?php echo url('categories.php'); ?>">Categories</a></li>
                    <li><a href="<?php echo url('contact.php'); ?>">Contact Us</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact Info</h3>
                <p>Email: nikhillolage1414@gmail.com</p>
                <p>Phone: 8999567714</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="<?php echo url('assets/js/main.js'); ?>"></script>
</body>
</html> 