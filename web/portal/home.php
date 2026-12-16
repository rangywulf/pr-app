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

    $pageTitle = "Home";
    require __DIR__."/../shared/portal-header.php";
?>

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