<?php
    // White Shiver logo on dark pages, dark teal logo on light pages
    $footerLogo = "Shiver_Main_Logo_White.png";
    if (($colors["text"] ?? "#ffffff") !== "#ffffff") {
        $footerLogo = "Shiver_Main_Logo.png";
    }
?>
    <footer class="site-footer">
        <div class="container footer-row">
            <a class="powered-by" href="../landing/index.php">Powered by<img class="footer-logo" src="../landing/images/<?php echo $footerLogo; ?>" alt="Shiver"></a>
        </div>
    </footer>