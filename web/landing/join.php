<?php
    // Finds the shop from the link, or shows a message if the shop isn't real
    require __DIR__."/../shared/shop-info.php";

    // This shop's perks from Settings
    $stmt = $db->prepare("SELECT icon, title, text FROM perks WHERE shop_id = ? ORDER BY sort_order");
    $stmt->bind_param("i", $shopId);
    $stmt->execute();
    $perks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // This shop's 3 newest approved posts (only real web links)
    $stmt = $db->prepare("SELECT posts.platform, posts.url, social_accounts.handle
        FROM posts
        JOIN reps ON posts.rep_id = reps.id
        LEFT JOIN social_accounts ON posts.social_account_id = social_accounts.id
        WHERE reps.shop_id = ? AND posts.status = 'approved'
            AND (posts.url LIKE 'https://%' OR posts.url LIKE 'http://%')
        ORDER BY posts.submitted_at DESC, posts.id DESC
        LIMIT 3");
    $stmt->bind_param("i", $shopId);
    $stmt->execute();
    $teamPosts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Platforms that have an icon
    $platformNames = [
        "instagram" => "Instagram",
        "tiktok" => "TikTok",
        "youtube" => "YouTube",
        "facebook" => "Facebook",
        "threads" => "Threads",
        "substack" => "Substack"
    ];

    // What goes under the icon: the rep's handle, or the platform's name if the handle is blank or a full link
    function postLabel($handle, $platformName) {
        $handle = trim($handle ?? "");
        if ($handle === "" || preg_match("#^https?://#i", $handle)) {
            return $platformName;
        }
        return "@".ltrim($handle, "@");
    }

    // The big picture: the shop's photo, or its logo if there's no photo yet
    $heroImage = $shop["join_photo_path"] ?: $shop["logo_path"];
    $heroClass = empty($shop["join_photo_path"]) ? "hero-image hero-logo" : "hero-image";

    $shopName = htmlspecialchars($shop["shop_name"]);
    $welcome = trim($shop["welcome_message"] ?? "");
    $applyLink = "apply-form.php?shop=".(int) $shopId;
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Join the <?php echo $shopName; ?> PR team</title>
        <!-- Google Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
            rel="stylesheet">

        <!-- Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />

        <!-- Basic sizes and spacing first, then this shop's colors, then the page styles -->
        <link href="css/brand.css" rel="stylesheet" />
        <?php require __DIR__."/../shared/shop-colors.php"; ?>
        <link href="css/shop-base.css" rel="stylesheet" />
        <link href="css/join.css" rel="stylesheet" />

        <!-- js scripts -->
        <script src="js/join.js" defer></script>

    </head>
    <body>
        <?php require __DIR__."/../shared/shop-header.php"; ?>
        <main>
            <section class="join-hero">
                <div class="container hero-content">
                    <p class="eyebrow">You're invited</p>
                    <h1>Join the <?php echo $shopName; ?> PR team</h1>
                    <p class="hero-subtitle">Share our products on social media and earn points toward free goodies.</p>
                    <a class="button-link" href="<?php echo $applyLink; ?>">Apply to join</a>

                    <!-- Photo and welcome message. Anything left blank in Settings is hidden -->
                    <?php if (!empty($heroImage) || $welcome !== "") { ?>
                        <div class="hero-media<?php if (empty($heroImage)) { echo " no-photo"; } ?>">
                            <?php if (!empty($heroImage)) { ?>
                                <img class="<?php echo $heroClass; ?>" src="../dashboard/<?php echo htmlspecialchars($heroImage); ?>" alt="<?php echo $shopName; ?>">
                            <?php } ?>
                            <?php if ($welcome !== "") { ?>
                                <blockquote class="owner-welcome">
                                    <p><?php echo nl2br(htmlspecialchars($welcome)); ?></p>
                                    <cite>The <?php echo $shopName; ?> team</cite>
                                </blockquote>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>
            </section>

            <section class="join-info">
                <div class="container">
                    <!-- A shop with no perks only gets the How it works tab -->
                    <div class="info-tabs" role="tablist">
                        <?php if (count($perks) > 0) { ?>
                            <button type="button" class="info-tab active" role="tab" aria-selected="true" data-panel="perks-panel">What you get</button>
                            <button type="button" class="info-tab" role="tab" aria-selected="false" data-panel="steps-panel">How it works</button>
                        <?php } else { ?>
                            <button type="button" class="info-tab active" role="tab" aria-selected="true" data-panel="steps-panel">How it works</button>
                        <?php } ?>
                    </div>

                    <?php if (count($perks) > 0) { ?>
                        <div id="perks-panel" class="info-panel active" role="tabpanel">
                            <div class="perk-grid">
                                <?php foreach ($perks as $perk) { ?>
                                    <article class="perk">
                                        <i class="bi bi-<?php echo htmlspecialchars($perk["icon"] ?? ""); ?> perk-icon" aria-hidden="true"></i>
                                        <h3><?php echo htmlspecialchars($perk["title"]); ?></h3>
                                        <p><?php echo htmlspecialchars($perk["text"] ?? ""); ?></p>
                                    </article>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>

                    <div id="steps-panel" class="info-panel<?php if (count($perks) === 0) { echo " active"; } ?>" role="tabpanel">
                        <ol class="steps">
                            <li class="step-card">
                                <span class="step-number">1</span>
                                <h3>Apply</h3>
                                <p>Tell us about you and your social accounts.</p>
                            </li>
                            <li class="step-card">
                                <span class="step-number">2</span>
                                <h3>Get approved</h3>
                                <p>We review your application and send your welcome packet.</p>
                            </li>
                            <li class="step-card">
                                <span class="step-number">3</span>
                                <h3>Post and tag</h3>
                                <p>Share our products, tag the shop, and submit your post.</p>
                            </li>
                            <li class="step-card">
                                <span class="step-number">4</span>
                                <h3>Earn and redeem</h3>
                                <p>Collect points and trade them for rewards.</p>
                            </li>
                        </ol>
                    </div>

                </div>
            </section>

            <!-- Newest approved posts. Hidden until the shop has at least one -->
            <?php if (count($teamPosts) > 0) { ?>
                <section class="rep-posts">
                    <div class="container">
                        <h2 class="section-title">Fresh from the team</h2>
                        <div class="post-strip">
                            <?php foreach ($teamPosts as $post) { ?>
                                <?php
                                    // Use a plain link icon if the platform isn't in the list
                                    $platformName = $platformNames[$post["platform"]] ?? "Post";
                                    $platformIcon = isset($platformNames[$post["platform"]]) ? $post["platform"] : "link-45deg";
                                ?>
                                <figure class="rep-post">
                                    <div class="post-image">
                                        <i class="bi bi-<?php echo $platformIcon; ?>" aria-hidden="true"></i>
                                    </div>
                                    <figcaption>
                                        <?php echo htmlspecialchars(postLabel($post["handle"], $platformName)); ?>
                                        <a class="post-link" href="<?php echo htmlspecialchars($post["url"]); ?>" target="_blank" rel="noopener">View post</a>
                                    </figcaption>
                                </figure>
                            <?php } ?>
                        </div>
                    </div>
                </section>
            <?php } ?>

            <section class="closing">
                <div class="container">
                    <div class="closing-band">
                        <h2>Ready to join the team?</h2>
                        <p>Applying takes about 2 minutes.</p>
                        <a class="button-link" href="<?php echo $applyLink; ?>">Apply to join</a>
                        <p class="login-note">Already a rep?
                            <a href="../portal/login.php">Log in</a>
                        </p>
                    </div>
                </div>
            </section>
        </main>
        <?php require __DIR__."/../shared/shop-footer.php"; ?>
    </body>
</html>