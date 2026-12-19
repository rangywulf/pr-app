<?php
    // Open this visitor's session, so the header knows if they're logged in
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Finds which shop a Join or Apply page is for, and fills $shop with its details
    require_once __DIR__."/../dashboard/db.php";

    // The shop number comes from the form when one is sent, or from the link
    // It must be a whole number above 0 (anything else becomes false)
    $shopId = filter_var(
        $_POST["shop"] ?? $_GET["shop"] ?? "",
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    // Look the shop up, since anyone can change the number in the link
    $shop = null;
    if ($shopId !== false) {
        $stmt = $db->prepare("SELECT id, shop_name, logo_path, join_photo_path,
                background_preset, button_color, accent_color, welcome_message
            FROM shops WHERE id = ?");
        $stmt->bind_param("i", $shopId);
        $stmt->execute();
        $shop = $stmt->get_result()->fetch_assoc();
    }

    // No shop with that number: show a message and stop here
    if ($shop === null) {
        http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link not found | Shiver</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Shiver styles, same as the Login page -->
    <link rel="stylesheet" href="../landing/css/brand.css">
    <link rel="stylesheet" href="../landing/css/landing.css">
    <link rel="stylesheet" href="../landing/css/apply.css">
</head>
<body class="shiver-page">
    <?php require __DIR__."/shiver-header.php"; ?>
    <main>
        <section class="apply-section">
            <div class="container apply-card">
                <h1>This link doesn't work</h1>
                <p>Please ask the shop for their application link.</p>
            </div>
        </section>
    </main>
    <?php require __DIR__."/shiver-footer.php"; ?>
</body>
</html>
<?php
        exit;
    }
?>