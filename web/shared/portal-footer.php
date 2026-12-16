    <?php
        // White Shiver logo on dark pages, regular logo on light pages
        $shiverLogo = $colors["text"] === "#ffffff" ? "Shiver_Main_Logo_White.png" : "Shiver_Main_Logo.png";
    ?>
    <footer class="site-footer">
        <div class="container footer-row">
            <a class="powered-by" href="../landing/index.php">Powered by<img class="footer-logo" src="../landing/images/<?php echo $shiverLogo; ?>" alt="Shiver"></a>
        </div>
    </footer>
</body>
</html>