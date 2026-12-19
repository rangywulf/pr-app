<?php
    // Start as "not logged in", then look for who they are
    $menuPerson = null;

    if (isset($_SESSION["user_id"])) {
        // Loads the database, if the page hasn't already
        require_once __DIR__."/../dashboard/db.php";

        if (isset($_SESSION["owner_shop_id"])) {
            // Shop owner: get their name, email, and shop
            $menuStmt = $db->prepare("SELECT users.name, users.email, shops.shop_name
                FROM shops JOIN users ON users.id = shops.owner_user_id
                WHERE shops.id = ? AND users.id = ?");
            $menuStmt->bind_param('ii', $_SESSION["owner_shop_id"], $_SESSION["user_id"]);
            $menuStmt->execute();
            $menuPerson = $menuStmt->get_result()->fetch_assoc();

            $menuTitle = $menuPerson["shop_name"] ?? "";
            $menuFolder = "../dashboard/";
            $menuHome = "index.php";
            $menuHomeText = "Dashboard";
            $menuLetters = 2;
        } elseif (isset($_SESSION["rep_id"])) {
            // Rep: get their name and email
            $menuStmt = $db->prepare("SELECT name, email FROM users WHERE id = ?");
            $menuStmt->bind_param('i', $_SESSION["user_id"]);
            $menuStmt->execute();
            $menuPerson = $menuStmt->get_result()->fetch_assoc();

            $menuTitle = $menuPerson["name"] ?? "";
            $menuFolder = "../portal/";
            $menuHome = "home.php";
            $menuHomeText = "Portal";
            $menuLetters = 1;
        }
    }

    // Letters for the circle: HG for Hippie Goth Stickers, T for Ted
    $menuInitials = "";
    if ($menuPerson) {
        foreach (array_slice(explode(" ", trim($menuTitle)), 0, $menuLetters) as $menuWord) {
            if (preg_match('/^./u', $menuWord, $menuLetter)) {
                $menuInitials .= strtoupper($menuLetter[0]);
            }
        }
    }
?>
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

            <?php if ($menuPerson) { ?>
                <!-- Logged in: their name opens their menu -->
                <details class="site-account" id="site-account">
                    <summary>
                        <span class="site-account-circle" aria-hidden="true"><?php echo htmlspecialchars($menuInitials); ?></span>
                        <span class="site-account-name"><?php echo htmlspecialchars($menuTitle); ?></span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </summary>

                    <div class="site-account-list">
                        <div class="site-account-person">
                            <strong><?php echo htmlspecialchars($menuPerson["name"]); ?></strong>
                            <span><?php echo htmlspecialchars($menuPerson["email"]); ?></span>
                        </div>
                        <a href="<?php echo $menuFolder.$menuHome; ?>"><i class="bi bi-grid" aria-hidden="true"></i> <?php echo $menuHomeText; ?></a>
                        <a href="<?php echo $menuFolder; ?>account.php"><i class="bi bi-person" aria-hidden="true"></i> Account settings</a>
                        <a href="<?php echo $menuFolder; ?>change-password.php"><i class="bi bi-lock" aria-hidden="true"></i> Change password</a>
                        <a href="../portal/logout.php"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</a>
                    </div>
                </details>

                <!-- Closes the menu when they click anywhere else -->
                <script>
                    document.addEventListener("click", function (event) {
                        const menu = document.getElementById("site-account");
                        if (!menu.contains(event.target)) {
                            menu.open = false;
                        }
                    });
                </script>
            <?php } else { ?>
                <div class="header-actions">
                    <?php if (basename($_SERVER["SCRIPT_NAME"]) !== "login.php") { ?>
                        <!-- Hidden on the Log in page, since they're already there -->
                        <a href="../portal/login.php" class="button-link button-secondary">Log in</a>
                    <?php } ?>
                    <a href="../landing/signup.html" class="button-link">Start a PR team</a>
                </div>
            <?php } ?>
        </div>
    </header>