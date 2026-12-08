<?php
// While building: show every error on the page instead of a blank screen 
ini_set('display_errors', 1); // print errors in the browser
error_reporting(E_ALL); // report every kind of error, even small warnings

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: apply.html");
        exit;
    }

    require_once __DIR__."/../dashboard/db.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $name = preg_replace("/[\t\r\n]+/", " ", $_POST["name"]);
    $email = preg_replace("/[\t\r\n]+/", " ", $_POST["email"]);
    $instagram = preg_replace("/[\t\r\n]+/", " ", $_POST["instagram"]);
    $tiktok = preg_replace("/[\t\r\n]+/", " ", $_POST["tiktok"]);
    $youtube = preg_replace("/[\t\r\n]+/", " ", $_POST["youtube"]);
    $facebook = preg_replace("/[\t\r\n]+/", " ", $_POST["facebook"]);
    $threads = preg_replace("/[\t\r\n]+/", " ", $_POST["threads"]);
    $otherShops = preg_replace("/[\t\r\n]+/", " ", $_POST["other_shops"]);
    $shopList = preg_replace("/[\t\r\n]+/", " ", $_POST["shop_list"]);
    $boughtBefore = preg_replace("/[\t\r\n]+/", " ", $_POST["bought_before"]);
    $source = preg_replace("/[\t\r\n]+/", " ", $_POST["source"]);
    $referral = preg_replace("/[\t\r\n]+/", " ", $_POST["referral"]);
    $why = preg_replace("/[\t\r\n]+/", " ", $_POST["why"]);

    // turn the yes/no answers into 1/0 for the database
    $otherShopsValue = ($otherShops === "yes") ? 1: 0;
    $boughtBeforeValue = ($boughtBefore === "yes") ? 1 : 0;

    // Which shop this form belongs to (Hippie goth stickers)
    $shopId = 6;
    $errorMessage = "";
        
    try {
        // Save the application as a new row (the id and submitted_at fill in on their own)
        $query = "INSERT INTO applications
            (shop_id, name, email, instagram, tiktok, youtube, facebook, threads,
            other_shops, shop_list, bought_before, source, referral_code_used, why_join, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = $db->prepare($query);
        $stmt->bind_param('isssssssisisss', $shopId, $name, $email, $instagram, $tiktok,
            $youtube, $facebook, $threads, $otherShopsValue, $shopList, $boughtBeforeValue,
            $source, $referral, $why);
        $stmt->execute();
    }

    catch (mysqli_sql_exception $e) {
        $errorMessage = "Sorry, we couldn't save your application. Please try again later.";
    }
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Application received | Hippie Goth Stickers</title>
        <!-- Google Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
            rel="stylesheet">

        <!-- Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />

        <!-- Site styles -->
        <link href="css/brand.css" rel="stylesheet" />
        <link href="css/shop-theme.css" rel="stylesheet" />
        <link href="css/shop-base.css" rel="stylesheet" />
        <link href="css/apply.css" rel="stylesheet" />
    </head>
    <body>
        <header class="shop-header">
            <div class="container header-row">
                <img class="shop-logo" src="images/thg_logo.png" alt="The Hippie Goth logo">
                <p class="shop-name">Hippie Goth Stickers</p>
                <a class="button-link button-secondary" href="login.html">Log in</a>
            </div>
        </header>
        <main>
            <section class="apply-section">
                <div class="container apply-card">
                    <?php if ($errorMessage != "") { ?>
                        <h1>Something went wrong</h1>
                        <p><?php echo htmlspecialchars($errorMessage); ?></p>
                    <?php } else { ?>
                        <p class="eyebrow">You're in the queue</p>
                        <h1>Thanks, <?php echo htmlspecialchars($name); ?>! 🖤</h1>
                        <p>We'll read your application and get back to you soon.</p>
                        <p>Keep an eye on <?php echo htmlspecialchars($email); ?>.</p>
                        <a class="back-link" href="join.html"><i class="bi bi-arrow-left"></i>Back to Hippie Goth Stickers</a>
                    <?php } ?>
                </div>
            </section>
        </main>
        <footer class="site-footer">
            <div class="container footer-row">
                <a class="powered-by" href="index.html">Powered by<img class="footer-logo" src="images/Shiver_Main_Logo_White.png" alt="Shiver"></a>
            </div>
        </footer>
    </body>
</html>