<?php
    // Checks the login, then loads the rep and their shop into $rep
    require_once __DIR__."/rep-info.php";
    require_once __DIR__."/history-table.php";

    // The rep's three codes: title, code, and what it's for
    $codes = [
        ["title" => "PR code", "code" => $rep["pr_code"], "note" => "Share this one with your followers"],
        ["title" => "Discount code", "code" => $rep["discount_code"], "note" => "Just for you, for your own orders"],
        ["title" => "Referral code", "code" => $rep["referral_code"], "note" => "For friends who apply to the team"]
    ];

    // Count this rep's posts that the shop hasn't approved or rejected yet
    $stmt = $db->prepare("SELECT COUNT(*) AS waiting FROM posts WHERE rep_id = ? AND status = 'pending'");
    $stmt->bind_param('i', $repId);
    $stmt->execute();
    $waiting = (int) $stmt->get_result()->fetch_assoc()["waiting"];

    // Only the 3 newest rows. The rest are on the Points history page
    $history = getHistory($db, $repId, ["limit" => 3]);

    // Get the shop's social media links
    $stmt = $db->prepare("SELECT platform, handle, url FROM shop_links WHERE shop_id = ? ORDER BY id");
    $stmt->bind_param('i', $rep["shop_id"]);
    $stmt->execute();
    $links = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get the shop's hashtags
    $stmt = $db->prepare("SELECT hashtag FROM shop_hashtags WHERE shop_id = ? ORDER BY sort_order");
    $stmt->bind_param('i', $rep["shop_id"]);
    $stmt->execute();
    $hashtags = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get the shop's Discord and Facebook group links
    $stmt = $db->prepare("SELECT discord_url, facebook_group_url FROM shops WHERE id = ?");
    $stmt->bind_param('i', $rep["shop_id"]);
    $stmt->execute();
    $community = $stmt->get_result()->fetch_assoc();

    // Only use a link if it starts with http:// or https://
    function safeLink($url) {
        return preg_match('#^https?://#i', $url ?? "") ? $url : "";
    }
    $discordUrl = safeLink($community["discord_url"]);
    $facebookGroupUrl = safeLink($community["facebook_group_url"]);
    $hasCommunity = $discordUrl !== "" || $facebookGroupUrl !== "";

    $pageTitle = "Home";
    require __DIR__."/../shared/portal-header.php";
?>

    <!-- Icons for the social media links -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <main class="container home-page">
        <div class="page-top">
            <h1>Hi, <?php echo htmlspecialchars($rep["name"]); ?></h1>
            <a href="submit.php" class="button-link submit-button">Submit a Post</a>
        </div>

        <!-- Points and waiting posts on the left, codes on the right -->
        <div class="home-top">
            <div class="home-stats">
                <section class="stat-box points-box">
                    <h2>Your points</h2>
                    <p class="stat-number"><?php echo number_format((int) $rep["balance"]); ?></p>
                </section>

                <section class="stat-box">
                    <h2>Posts waiting for approval</h2>
                    <p class="stat-number"><?php echo number_format($waiting); ?></p>
                    <a href="submit.php#your-posts" class="clear-link">See posts</a>
                </section>
            </div>

            <section class="codes-box">
                <h2>Your codes</h2>
                <?php foreach ($codes as $item) { ?>
                    <div class="code-row">
                        <div>
                            <h3><?php echo $item["title"]; ?></h3>
                            <p><?php echo $item["note"]; ?></p>
                        </div>
                        <div class="code-copy">
                            <strong><?php echo htmlspecialchars($item["code"] ?? "Not set yet"); ?></strong>
                            <?php if ($item["code"]) { ?>
                                <button type="button" class="copy-button" data-code="<?php echo htmlspecialchars($item["code"]); ?>" title="Copy <?php echo $item["title"]; ?>">Copy</button>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </section>
        </div>

        <!-- The shop's links, hashtags, and community. Anything the shop left blank is hidden -->
        <?php if ($links || $hashtags || $hasCommunity) { ?>
            <div class="shop-info">
                <?php if ($links) { ?>
                    <section>
                        <h2>Follow and tag us</h2>
                        <ul class="shop-links">
                            <?php foreach ($links as $link) {
                                $url = safeLink($link["url"]);
                                $words = $link["handle"] ?: ucfirst($link["platform"]);
                            ?>
                                <li>
                                    <i class="bi bi-<?php echo htmlspecialchars($link["platform"]); ?>"></i>
                                    <?php if ($url !== "") { ?>
                                        <a href="<?php echo htmlspecialchars($url); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($words); ?></a>
                                    <?php } else { ?>
                                        <?php echo htmlspecialchars($words); ?>
                                    <?php } ?>
                                </li>
                            <?php } ?>
                        </ul>
                    </section>
                <?php } ?>

                <?php if ($hashtags) { ?>
                    <section>
                        <h2>Use our hashtags</h2>
                        <ul class="shop-hashtags">
                            <?php foreach ($hashtags as $row) { ?>
                                <li><?php echo htmlspecialchars($row["hashtag"]); ?></li>
                            <?php } ?>
                        </ul>
                    </section>
                <?php } ?>

                <?php if ($hasCommunity) { ?>
                    <section>
                        <h2>Join our community</h2>
                        <ul class="shop-links shop-community">
                            <?php if ($discordUrl !== "") { ?>
                                <li><i class="bi bi-discord"></i><a href="<?php echo htmlspecialchars($discordUrl); ?>" target="_blank" rel="noopener">Join our Discord</a></li>
                            <?php } ?>
                            <?php if ($facebookGroupUrl !== "") { ?>
                                <li><i class="bi bi-facebook"></i><a href="<?php echo htmlspecialchars($facebookGroupUrl); ?>" target="_blank" rel="noopener">Join our Facebook group</a></li>
                            <?php } ?>
                        </ul>
                    </section>
                <?php } ?>
            </div>
        <?php } ?>

        <!-- The 3 newest history rows -->
        <section class="history-box">
            <div class="box-top">
                <h2>Latest points</h2>
                <a href="history.php">See all points history</a>
            </div>
            <?php showHistory($history, $rep["timezone"]); ?>
        </section>
    </main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>