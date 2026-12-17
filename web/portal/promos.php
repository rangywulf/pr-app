<?php
    // Checks the login, then loads the rep and their shop into $rep
    require_once __DIR__."/rep-info.php";

    // Find the shop this rep belongs to
    $stmt = $db->prepare("SELECT shop_id FROM reps WHERE id = ?");
    $stmt->bind_param("i", $repId);
    $stmt->execute();
    $shopId = (int) $stmt->get_result()->fetch_assoc()["shop_id"];

    // Today's date in the shop's time zone
    $timezone = new DateTimeZone($rep["timezone"] ?: "America/Denver");
    $today = (new DateTime("now", $timezone))->format("Y-m-d");

    // Only this shop's promos that are running today, ending soonest first
    $promos = [];
    $stmt = $db->prepare("SELECT id, name, hashtag, bonus_points, starts_on, ends_on FROM promos
        WHERE shop_id = ? AND starts_on <= ? AND ends_on >= ? ORDER BY ends_on, name");
    $stmt->bind_param("iss", $shopId, $today, $today);
    $stmt->execute();
    foreach ($stmt->get_result() as $row) {
        $row["graphics"] = [];
        $promos[$row["id"]] = $row;
    }

    // Add each promo's graphics to it
    $stmt = $db->prepare("SELECT promo_graphics.promo_id, promo_graphics.file_path FROM promo_graphics
        JOIN promos ON promos.id = promo_graphics.promo_id
        WHERE promos.shop_id = ? AND promos.starts_on <= ? AND promos.ends_on >= ?
        ORDER BY promo_graphics.sort_order, promo_graphics.id");
    $stmt->bind_param("iss", $shopId, $today, $today);
    $stmt->execute();
    foreach ($stmt->get_result() as $row) {
        $promos[$row["promo_id"]]["graphics"][] = $row["file_path"];
    }

    $pageTitle = "Promos";
    require __DIR__."/../shared/portal-header.php";
?>

    <main class="container promos-page">
        <h1>Promos</h1>

        <?php if (count($promos) === 0) { ?>
            <section class="promo-card">
                <h2>No promos right now</h2>
                <p class="promo-dates">Check back soon! You can still earn points for your regular posts.</p>
            </section>
        <?php } ?>

        <?php foreach ($promos as $promo) { ?>
            <section class="promo-card">
                <div class="promo-top">
                    <div>
                        <h2><?php echo htmlspecialchars($promo["name"]); ?></h2>
                        <p class="promo-dates"><?php echo date("M j", strtotime($promo["starts_on"])); ?> to <?php echo date("M j, Y", strtotime($promo["ends_on"])); ?></p>
                        <?php if (!empty($promo["hashtag"])) { ?>
                            <p class="promo-hashtag"><?php echo htmlspecialchars($promo["hashtag"]); ?></p>
                        <?php } ?>
                    </div>

                    <?php if ($promo["bonus_points"] > 0) { ?>
                        <p class="promo-bonus"><strong>+<?php echo (int) $promo["bonus_points"]; ?></strong> bonus points</p>
                    <?php } ?>
                </div>

                <?php if (count($promo["graphics"]) > 0) { ?>
                    <!-- Click a graphic to open it full size, or its icon to download it -->
                    <div class="promo-graphics">
                        <?php foreach ($promo["graphics"] as $path) { ?>
                            <div class="promo-graphic">
                                <a href="../dashboard/<?php echo htmlspecialchars($path); ?>" target="_blank" rel="noopener">
                                    <img src="../dashboard/<?php echo htmlspecialchars($path); ?>" alt="Graphic for <?php echo htmlspecialchars($promo["name"]); ?>">
                                </a>
                                <a href="../dashboard/<?php echo htmlspecialchars($path); ?>" download class="promo-download" title="Download" aria-label="Download this graphic">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 4v11M7 10l5 5 5-5M5 20h14"></path>
                                    </svg>
                                </a>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>

                <a href="submit.php?promo=<?php echo (int) $promo["id"]; ?>" class="button-link">Submit a Post</a>
            </section>
        <?php } ?>
    </main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>