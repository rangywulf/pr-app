<?php
    // Page colors for each background choice in Settings
    $backgrounds = [
        "black"    => ["bg" => "#000000", "text" => "#ffffff", "surface" => "#2b2b2b", "line" => "#2b2b2b"],
        "charcoal" => ["bg" => "#2b2b2b", "text" => "#ffffff", "surface" => "#3a3a3a", "line" => "#4a4a4a"],
        "cream"    => ["bg" => "#f5f1ea", "text" => "#222222", "surface" => "#ffffff", "line" => "#ddd5c7"],
        "blush"    => ["bg" => "#fbeaea", "text" => "#222222", "surface" => "#ffffff", "line" => "#ecd0d0"],
        "white"    => ["bg" => "#ffffff", "text" => "#222222", "surface" => "#f4f4f4", "line" => "#dddddd"]
    ];

    // Use the shop's background, or black if it isn't in the list
    $colors = $backgrounds[$rep["background_preset"] ?? "black"] ?? $backgrounds["black"];

    // Use a saved color only if it looks like #c30b0b. If not, use the backup color
    function safeColor($color, $backup) {
        return preg_match('/^#[0-9a-fA-F]{6}$/D', $color ?? "") ? $color : $backup;
    }
    $buttonColor = safeColor($rep["button_color"], "#64a29d");
    $accentColor = safeColor($rep["accent_color"], "#64a29d");

    // Pick black words for light colors, and white words for dark colors
    function textColorOn($color) {
        [$red, $green, $blue] = sscanf($color, "#%02x%02x%02x");
        $brightness = ($red * 299 + $green * 587 + $blue * 114) / 1000;
        return $brightness > 150 ? "#000000" : "#ffffff";
    }
    $buttonText = textColorOn($buttonColor);

    // Links in the header: file name => words on the link
    $portalLinks = [
        "home.php" => "Home",
        "submit.php" => "Submit a Post",
        "redeem.php" => "Redeem",
        "history.php" => "Points History",
        "promos.php" => "Promos",
        "rules.php" => "Rules",
        "help.php" => "FAQ"
    ];
    $currentFile = basename($_SERVER["SCRIPT_NAME"]);

    // Only people with 2 or more shops can switch
    $canSwitchShops = count($repShops) > 1;

    // First letter of the rep's name, for the circle beside it
    preg_match('/^./u', trim($rep["name"]), $firstLetter);
    $initial = strtoupper($firstLetter[0] ?? "?");

    // When these files were last saved, so browsers always load the newest ones
    $cssSaved = filemtime(__DIR__."/../portal/css/portal.css");
    $jsSaved = filemtime(__DIR__."/../portal/js/portal.js");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle." | ".$rep["shop_name"]); ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons, for the small pictures in the menus -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Basic sizes and spacing first, then this shop's colors, then the shared shop styles -->
    <link rel="stylesheet" href="../landing/css/brand.css">
    <style>
        :root {
            --font-heading: Inter, sans-serif;
            --color-bg: <?php echo $colors["bg"]; ?>;
            --color-text: <?php echo $colors["text"]; ?>;
            --color-heading: <?php echo $colors["text"]; ?>;
            --color-surface: <?php echo $colors["surface"]; ?>;
            --color-sand-dark: <?php echo $colors["line"]; ?>;
            --color-button: <?php echo $buttonColor; ?>;
            --color-button-text: <?php echo $buttonText; ?>;
            --color-accent-soft: <?php echo $accentColor; ?>;
            color-scheme: <?php echo $colors["text"] === "#ffffff" ? "dark" : "light"; ?>;
        }
    </style>
    <link rel="stylesheet" href="../landing/css/shop-base.css">
    <link rel="stylesheet" href="css/portal.css?v=<?php echo $cssSaved; ?>">
    <script src="js/portal.js?v=<?php echo $jsSaved; ?>" defer></script>
</head>

<body>
    <header class="shop-header portal-header">
        <div class="container header-row">

            <!-- Upper left: the shop. It's a menu only if the rep has 2 or more shops -->
            <?php if ($canSwitchShops) { ?>
                <details class="header-menu" id="shop-menu">
                    <summary>
            <?php } else { ?>
                <div class="shop-brand">
            <?php } ?>

            <?php if (!empty($rep["logo_path"])) { ?>
                <img src="../dashboard/<?php echo htmlspecialchars($rep["logo_path"]); ?>" alt="<?php echo htmlspecialchars($rep["shop_name"]); ?>" class="shop-logo">
            <?php } ?>
            <span class="shop-name"><?php echo htmlspecialchars($rep["shop_name"]); ?></span>

            <?php if ($canSwitchShops) { ?>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </summary>

                    <!-- One button for each shop -->
                    <form class="menu-list" action="switch-shop.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
                        <p class="menu-title">Shops you rep for</p>
                        <?php foreach ($repShops as $menuShop) { ?>
                            <?php $isCurrentShop = (int) $menuShop["rep_id"] === (int) $repId; ?>
                            <button type="submit" name="rep_id" value="<?php echo (int) $menuShop["rep_id"]; ?>"<?php if ($isCurrentShop) { echo ' aria-current="true"'; } ?>>
                                <span class="menu-words"><?php echo htmlspecialchars($menuShop["shop_name"]); ?></span>
                                <?php if ($menuShop["status"] === "paused") { ?>
                                    <span class="menu-note">Paused</span>
                                <?php } ?>
                                <?php if ($isCurrentShop) { ?>
                                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                                <?php } ?>
                            </button>
                        <?php } ?>
                    </form>
                </details>
            <?php } else { ?>
                </div>
            <?php } ?>

            <!-- Upper right: the rep's name and their menu -->
            <details class="header-menu account-menu" id="account-menu">
                <summary>
                    <span class="account-circle" aria-hidden="true"><?php echo htmlspecialchars($initial); ?></span>
                    <span class="account-name"><?php echo htmlspecialchars($rep["name"]); ?></span>
                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </summary>

                <div class="menu-list">
                    <!-- What you see first: the rep's choices -->
                    <div id="account-choices">
                        <div class="menu-person">
                            <strong><?php echo htmlspecialchars($rep["name"]); ?></strong>
                            <span><?php echo htmlspecialchars($rep["email"]); ?></span>
                        </div>

                        <a href="account.php"><i class="bi bi-person" aria-hidden="true"></i> Account settings</a>
                        <a href="change-password.php"><i class="bi bi-lock" aria-hidden="true"></i> Change password</a>
                        <?php if ($canSwitchShops) { ?>
                            <button type="button" id="open-shop-list"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Switch shops</button>
                        <?php } ?>
                        <a href="logout.php" class="menu-logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</a>
                    </div>

                    <!-- Takes its place after clicking Switch shops: the list of shops -->
                    <?php if ($canSwitchShops) { ?>
                        <form id="shop-choices" action="switch-shop.php" method="post" hidden>
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
                            <button type="button" id="close-shop-list" class="menu-back" aria-label="Go back to the menu">
                                <i class="bi bi-arrow-left" aria-hidden="true"></i> Switch shops
                            </button>

                            <?php foreach ($repShops as $menuShop) { ?>
                                <?php
                                    $isCurrentShop = (int) $menuShop["rep_id"] === (int) $repId;

                                    // The square's color and letter
                                    $squareColor = safeColor($menuShop["button_color"], "#64a29d");
                                    preg_match('/^./u', trim($menuShop["shop_name"]), $shopLetter);
                                ?>
                                <button type="submit" name="rep_id" value="<?php echo (int) $menuShop["rep_id"]; ?>"<?php if ($isCurrentShop) { echo ' aria-current="true"'; } ?>>
                                    <span class="shop-square" style="background: <?php echo $squareColor; ?>; color: <?php echo textColorOn($squareColor); ?>;" aria-hidden="true"><?php echo htmlspecialchars(strtoupper($shopLetter[0] ?? "?")); ?></span>
                                    <span class="menu-words"><?php echo htmlspecialchars($menuShop["shop_name"]); ?></span>
                                    <?php if ($menuShop["status"] === "paused") { ?>
                                        <span class="menu-note">Paused</span>
                                    <?php } ?>
                                    <?php if ($isCurrentShop) { ?>
                                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                                    <?php } ?>
                                </button>
                            <?php } ?>
                        </form>
                    <?php } ?>
                </div>
            </details>
        </div>

        <!-- Page links, in their own row -->
        <nav class="portal-nav" aria-label="Main">
            <div class="container">
                <?php foreach ($portalLinks as $file => $label) { ?>
                    <a href="<?php echo $file; ?>"<?php if ($file === $currentFile) { echo ' aria-current="page"'; } ?>><?php echo $label; ?></a>
                <?php } ?>
            </div>
        </nav>
    </header>