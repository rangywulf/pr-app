<?php
    // Sample rules until the database exists (later: the shop's rules column, one rule per line)
    $rulesText = "Tag us and use our hashtags on every post\nOnly post stickers you've received from us or bought from the shop\nKeep posts friendly and family-safe\nSubmit each post within 7 days of posting";
    $rules = explode("\n", $rulesText);

    // Back link depends on which page opened Rules (?from=onboarding or ?from=portal)
    $from = $_GET['from'] ?? '';
    $backLinks = array(
        "onboarding" => array("url" => "onboarding.html", "text" => "Back to your first steps"),
        "portal" => array("url" => "portal.php", "text" => "Back to your portal")
    );
    $backLink = $backLinks[$from] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>PR Team Rules | Hippie Goth Stickers</title>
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
        <link href="css/rules.css" rel="stylesheet" />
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
            <!-- Page title -->
            <section class="rules-hero">
                <div class="container rules-content">
                    <p class="eyebrow">PR team rules</p>
                    <h1>How we do things</h1>
                    <p class="hero-subtitle">A few simple rules keep the team fun and fair for everyone.</p>
                </div>
            </section>

            <!-- One numbered card per rule -->
            <section class="rules">
                <div class="container">
                    <ol class="rules-list">
                        <?php foreach ($rules as $rule): ?>
                            <li class="rule-card"><?= htmlspecialchars(trim($rule)) ?></li>
                        <?php endforeach; ?>
                    </ol>
                    <?php if ($backLink !== null): ?>
                        <a class="back-link" href="<?= $backLink['url'] ?>"><i class="bi bi-arrow-left"></i><?= $backLink['text'] ?></a>
                    <?php endif; ?>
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