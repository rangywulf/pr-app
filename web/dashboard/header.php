<?php
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | Shiver</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
        rel="stylesheet">
    
    <!-- Bootstrap Icons (social media logos in the side panel) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />

    <!-- Site styles -->
    <link href="css/brand.css" rel="stylesheet" />
    <link href="css/layout.css" rel="stylesheet" />
    <link href="css/components.css" rel="stylesheet" />

    <!-- Chart library and scripts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <script src="js/data.js" defer></script>
    <script src="js/data-access.js" defer></script>
    <script src="js/logic.js" defer></script>
    <script src="js/ui.js" defer></script>
    <?php if (isset($pageScript)): ?><script src="js/<?php echo $pageScript; ?>" defer></script><?php endif; ?>
</head>

<body>
    <!-- Top bar: menu button, logo, and shop (same on every page) -->
    <header class="top-bar">
        <button type="button" class="menu-button" id="menu-button" aria-label="Open menu" aria-controls="main-nav"
            aria-expanded="false">&#9776;</button>
        <img src="images/Shiver_Main_Logo_White.png" alt="Shiver" class="logo" />
        <div class="shop-account"><span class="shop-avatar" aria-hidden="true">HG</span><span class="shop-name">Hippie
                Goth Stickers</span></div>
    </header>