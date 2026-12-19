    <footer class="site-footer">
        <div class="container footer-row">
            <img src="../landing/images/Shiver_Main_Logo.png" alt="Shiver" class="footer-logo">
            <p class="footer-credit">Shiver by Kelpkin</p>
            <nav class="footer-nav" aria-label="Footer">
                <a href="../landing/about.html">About</a>
                <a href="../landing/contact.php">Contact Us</a>
                <a href="../landing/privacy.php">Privacy</a>
                <a href="../landing/terms.php">Terms</a>
                <?php if (!isset($_SESSION["user_id"])) { ?>
                    <!-- Hidden when they're already logged in -->
                    <a href="../portal/login.php">Log in</a>
                <?php } ?>
            </nav>
        </div>
    </footer>