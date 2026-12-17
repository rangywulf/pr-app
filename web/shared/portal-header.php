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

    // Dark text on light buttons, white text on dark buttons
    [$red, $green, $blue] = sscanf($buttonColor, "#%02x%02x%02x");
    $brightness = ($red * 299 + $green * 587 + $blue * 114) / 1000;
    $buttonText = $brightness > 150 ? "#000000" : "#ffffff";

    // Links in the header: file name => words on the link
    $portalLinks = [
        "home.php" => "Home",
        "submit.php" => "Submit a Post",
        "redeem.php" => "Redeem",
        "history.php" => "Points History",
        "promos.php" => "Promos",
        "rules.php" => "Rules"
    ];
    $currentFile = basename($_SERVER["SCRIPT_NAME"]);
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
    <link rel="stylesheet" href="css/portal.css">
    <script src="js/portal.js" defer></script>
</head>

<body>
    <header class="shop-header">
        <div class="container header-row">
            <?php if (!empty($rep["logo_path"])) { ?>
                <img src="../dashboard/<?php echo htmlspecialchars($rep["logo_path"]); ?>" alt="<?php echo htmlspecialchars($rep["shop_name"]); ?>" class="shop-logo">
            <?php } ?>
            <p class="shop-name"><?php echo htmlspecialchars($rep["shop_name"]); ?></p>

            <nav class="portal-nav" aria-label="Main">
                <?php foreach ($portalLinks as $file => $label) { ?>
                    <a href="<?php echo $file; ?>"<?php if ($file === $currentFile) { echo ' aria-current="page"'; } ?>><?php echo $label; ?></a>
                <?php } ?>
            </nav>

            <a href="logout.php" class="button-link button-secondary">Log out</a>
        </div>
    </header>