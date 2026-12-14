<?php
// Live site: hide error details from visitors (flip display_errors to 1 while debugging)
ini_set('display_errors', 0); // don't print errors in the browser
ini_set('log_errors', 1); // save them to PHP's error log instead
error_reporting(E_ALL); // report every kind of error, even small warnings

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: apply.html");
        exit;
    }

    // Same safety headers as the dashboard (see page.php)
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: same-origin");

    require_once __DIR__."/../dashboard/db.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Clean one form field: handle a missing field, remove tabs/newlines, trim spaces
    function cleanField($fieldName) {
        // If the field wasn't sent at all, use an empty string instead of crashing
        $value = $_POST[$fieldName] ?? "";
        // Someone sent name[]=... (an array) to try to crash the page: treat it as blank
        if (!is_string($value)) {
            $value = "";
        }
        // Swap tabs and line breaks for a single space (same as before)
        $value = preg_replace("/[\t\r\n]+/", " ", $value);
        // Remove extra spaces from the start and end
        return trim($value);
    }

    $name         = cleanField("name");
    $email        = cleanField("email");
    $instagram    = cleanField("instagram");
    $tiktok       = cleanField("tiktok");
    $youtube      = cleanField("youtube");
    $facebook     = cleanField("facebook");
    $threads      = cleanField("threads");
    $otherShops   = cleanField("other_shops");
    $shopList     = cleanField("shop_list");
    $boughtBefore = cleanField("bought_before");
    $source       = cleanField("source");
    $referral     = cleanField("referral");
    $why          = cleanField("why");

    // Collect any problems here; empty list = everything is OK
    $errors = [];

    // Required fields: trim() already turned "   " into "", so this catches blank answers
    if ($name === "") {
        $errors[] = "Please enter your name.";
    }
    if ($why === "") {
        $errors[] = "Please tell us why you want to join.";
    }

    // Email must be filled in AND look like a real email address
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Facebook is a full link, so it must be a real web address (blocks things like "javascript:...")
    if ($facebook !== "" && (filter_var($facebook, FILTER_VALIDATE_URL) === false || !preg_match("#^https?://#i", $facebook))) {
        $errors[] = "Please enter your Facebook link starting with https://";
    }

    // Length limits, so nobody can fill the database with huge answers
    $maxLengths = [
        "Name" => [$name, 100],
        "Email" => [$email, 255],
        "Instagram" => [$instagram, 100],
        "TikTok" => [$tiktok, 100],
        "YouTube" => [$youtube, 100],
        "Facebook link" => [$facebook, 255],
        "Threads" => [$threads, 100],
        "Shop list" => [$shopList, 500],
        "Referral code" => [$referral, 50],
        "Why you want to join" => [$why, 2000],
    ];
    foreach ($maxLengths as $label => [$value, $max]) {
        if (mb_strlen($value) > $max) {
            $errors[] = $label." can be up to ".$max." characters.";
        }
    }

    //Allowlist: the only answers these questions are allowed to have
    $allowedYesNo = ["yes", "no"];
    $allowedSources = ["instagram", "tiktok", "facebook", "youtube", "threads", "rep", "website", "other"];

    // in_array(value, list, true) = "is this value in the list?" (true = exact match)
    if (!in_array($otherShops, $allowedYesNo, true)) {
        $errors[] = "Please answer whether you PR for other shops.";
    }
    if (!in_array($boughtBefore, $allowedYesNo, true)) {
        $errors[] = "Please answer whether you've bought from us before.";
    }
    if (!in_array($source, $allowedSources, true)) {
        $errors[] = "Please choose where you heard about us.";
    }

    // turn the yes/no answers into 1/0 for the database
    $otherShopsValue = ($otherShops === "yes") ? 1: 0;
    $boughtBeforeValue = ($boughtBefore === "yes") ? 1 : 0;

    // Which shop this form belongs to (Hippie goth stickers)
    $shopId = 6;
    $errorMessage = "";
    
    if (count($errors) === 0) {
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
    } else {
        // Something failed: join all the error messages into one line to show the user
        $errorMessage = implode(" ", $errors);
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
                        <!-- Go back to the form --> 
                        <a class="back-link" href="apply.html" onclick="history.back(); return false;">
                            <i class="bi bi-arrow-left"></i>Back to the form 
                        </a>                    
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