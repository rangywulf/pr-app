<?php
// While building: show every error on the page instead of a blank screen 
ini_set('display_errors', 1); // print errors in the browser
error_reporting(E_ALL); // report every kind of error, even small warnings

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: apply.html");
        exit;
    }

    class FileOpenException extends Exception {}
    class FileLockException extends Exception {}
    class FileWriteException extends Exception {}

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
    
    date_default_timezone_set('America/Denver');
    $date = date('Y-m-d');
    $status = "pending";
    $filepath = __DIR__ . "/data/applications.txt";

    $line = $name . "\t" . $email . "\t"
        . $instagram . "\t" . $tiktok . "\t" . $youtube . "\t" . $facebook . "\t" . $threads . "\t"
        . $otherShops . "\t" . $shopList . "\t" . $boughtBefore . "\t"
        . $source . "\t" . $referral . "\t" . $why . "\t" . $date . "\t" . $status . "\n";
    $errorMessage = "";    
    
    try {
        $fp = @fopen($filepath, "ab");

        if (!$fp) {
            throw new FileOpenException();
        }
        if (!flock($fp, LOCK_EX)) {
            throw new FileLockException();
        }
        if(!fwrite($fp, $line)){
            throw new FileWriteException();
        }

        flock($fp, LOCK_UN);
        fclose($fp);
    }
    catch (FileOpenException $e) {
        $errorMessage = "Sorry, we couldn't open our applications file. Please try again later.";
    }
    catch (FileLockException $e) {
        $errorMessage = "Sorry, the applications file is busy. Please try again in a moment.";
    }
    catch (FileWriteException $e) {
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