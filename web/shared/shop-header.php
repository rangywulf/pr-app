    <header class="shop-header">
        <div class="container header-row">
            <?php if (!empty($shop["logo_path"])) { ?>
                <img class="shop-logo" src="../dashboard/<?php echo htmlspecialchars($shop["logo_path"]); ?>" alt="<?php echo htmlspecialchars($shop["shop_name"]); ?>">
            <?php } ?>
            <p class="shop-name"><?php echo htmlspecialchars($shop["shop_name"]); ?></p>
            <a class="button-link button-secondary" href="../portal/login.php">Log in</a>
        </div>
    </header>