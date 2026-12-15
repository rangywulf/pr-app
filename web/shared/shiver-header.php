    <header class="site-header">
        <div class="container header-row">
            <a href="../landing/index.php" class="logo-link">
                <img src="../landing/images/Shiver_Main_Logo.png" alt="Shiver" class="logo">
            </a>
            <nav class="site-nav" aria-label="Main">
                <a href="../landing/index.php#how">How it works</a>
                <a href="../landing/index.php#shops">For shops</a>
                <a href="../landing/index.php#reps">For reps</a>
            </nav>
            <div class="header-actions">
                <?php if (basename($_SERVER["SCRIPT_NAME"]) !== "login.php") { ?>
                    <!-- Hidden on the Log in page, since the rep is already there -->
                    <a href="../portal/login.php" class="button-link button-secondary">Log in</a>
                <?php } ?>
                <a href="../landing/signup.html" class="button-link">Start a PR team</a>
            </div>
        </div>
    </header>