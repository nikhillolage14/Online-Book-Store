    </main>
    <script>
        // Add any admin-specific JavaScript here
        document.addEventListener('DOMContentLoaded', function() {
            // Handle mobile menu toggle
            const menuItems = document.querySelectorAll('.admin-menu a');
            menuItems.forEach(item => {
                item.addEventListener('click', function() {
                    if (window.innerWidth <= 992) {
                        this.classList.toggle('active');
                    }
                });
            });

            // Add smooth scrolling
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });
        });
    </script>
</body>
</html> 