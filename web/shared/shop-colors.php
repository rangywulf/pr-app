<?php
    // Writes this shop's colors into the page. Needs $shop from shop-info.php

    // Page colors for each background choice in Settings (same list as portal-header.php)
    $backgrounds = [
        "black"    => ["bg" => "#000000", "text" => "#ffffff", "surface" => "#2b2b2b", "line" => "#2b2b2b"],
        "charcoal" => ["bg" => "#2b2b2b", "text" => "#ffffff", "surface" => "#3a3a3a", "line" => "#4a4a4a"],
        "cream"    => ["bg" => "#f5f1ea", "text" => "#222222", "surface" => "#ffffff", "line" => "#ddd5c7"],
        "blush"    => ["bg" => "#fbeaea", "text" => "#222222", "surface" => "#ffffff", "line" => "#ecd0d0"],
        "white"    => ["bg" => "#ffffff", "text" => "#222222", "surface" => "#f4f4f4", "line" => "#dddddd"]
    ];

    // Use the shop's background, or black if it isn't in the list
    $colors = $backgrounds[$shop["background_preset"] ?? "black"] ?? $backgrounds["black"];

    // Use a saved color only if it looks like #c30b0b. If not, use the backup color
    function safeColor($color, $backup) {
        return preg_match('/^#[0-9a-fA-F]{6}$/D', $color ?? "") ? $color : $backup;
    }
    $buttonColor = safeColor($shop["button_color"], "#64a29d");
    $accentColor = safeColor($shop["accent_color"], "#64a29d");

    // Pick black words for light colors, and white words for dark colors
    function textColorOn($color) {
        [$red, $green, $blue] = sscanf($color, "#%02x%02x%02x");
        $brightness = ($red * 299 + $green * 587 + $blue * 114) / 1000;
        return $brightness > 150 ? "#000000" : "#ffffff";
    }
    $buttonText = textColorOn($buttonColor);
?>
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
                --color-accent-1: <?php echo $accentColor; ?>;
                --color-accent-2: <?php echo $accentColor; ?>;
                --color-accent-3: <?php echo $accentColor; ?>;
                --color-accent-4: <?php echo $accentColor; ?>;
                color-scheme: <?php echo $colors["text"] === "#ffffff" ? "dark" : "light"; ?>;
            }
        </style>