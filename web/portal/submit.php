<?php
    // Checks the login, then loads the rep and their shop into $rep
    require_once __DIR__."/rep-info.php";
    require_once __DIR__."/post-list.php";

    // Make a secret token once per login. Only our own form knows it
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    // Find the shop this rep belongs to, and whether they're paused
    $stmt = $db->prepare("SELECT shop_id, status, paused_by FROM reps WHERE id = ?");
    $stmt->bind_param("i", $repId);
    $stmt->execute();
    $repSpot = $stmt->get_result()->fetch_assoc();
    $shopId = (int) $repSpot["shop_id"];
    $isPaused = $repSpot["status"] !== "active";

    // Remove posts that were rejected more than 30 days ago
    require_once __DIR__."/../shared/clean-up-posts.php";
    cleanUpPosts($db, $shopId);

    // How each platform's name looks on the page
    $platformNames = [
        "youtube" => "YouTube",
        "tiktok" => "TikTok",
        "instagram" => "Instagram",
        "facebook" => "Facebook",
        "threads" => "Threads",
        "substack" => "Substack"
    ];

    // Points for each platform, from the shop's Settings page
    $platforms = [];
    $stmt = $db->prepare("SELECT platform, points FROM point_values WHERE shop_id = ? ORDER BY platform");
    $stmt->bind_param("i", $shopId);
    $stmt->execute();
    foreach ($stmt->get_result() as $row) {
        $platforms[$row["platform"]] = (int) $row["points"];
    }

    // Only this shop's promos that are running today, in the shop's time zone
    $timezone = new DateTimeZone($rep["timezone"] ?: "America/Denver");
    $today = (new DateTime("now", $timezone))->format("Y-m-d");
    $promos = [];
    $stmt = $db->prepare("SELECT id, name, bonus_points FROM promos
        WHERE shop_id = ? AND starts_on <= ? AND ends_on >= ? ORDER BY name");
    $stmt->bind_param("iss", $shopId, $today, $today);
    $stmt->execute();
    foreach ($stmt->get_result() as $row) {
        $promos[$row["id"]] = $row;
    }

    // Only this shop's featured products
    $products = [];
    $stmt = $db->prepare("SELECT id, name FROM featured_products WHERE shop_id = ? AND is_active = 1 ORDER BY name");
    $stmt->bind_param("i", $shopId);
    $stmt->execute();
    foreach ($stmt->get_result() as $row) {
        $products[$row["id"]] = $row["name"];
    }

    // What the rep typed or picked, so it stays there if something is wrong
    $form = ["url" => "", "platform" => "", "promo_id" => 0, "product_id" => 0];
    $errors = [];

    // Came from a promo's button: pick that promo, but only if it's one of this shop's promos running today
    $pickedPromo = (int) filter_input(INPUT_GET, "promo", FILTER_VALIDATE_INT);
    if (isset($promos[$pickedPromo])) {
        $form["promo_id"] = $pickedPromo;
    }

    // Came from a product's button: pick that product, but only if it's one of this shop's products
    $pickedProduct = (int) filter_input(INPUT_GET, "product", FILTER_VALIDATE_INT);
    if (isset($products[$pickedProduct])) {
        $form["product_id"] = $pickedProduct;
    }

    // Check and save the post when the form is sent
    require __DIR__."/submit-save.php";

    // Show a red message under the box it belongs to
    function showFieldError($errors, $field) {
        if (isset($errors[$field])) {
            echo '<p class="field-error">'.htmlspecialchars($errors[$field]).'</p>';
        }
    }

    $pageTitle = "Submit a post";
    require __DIR__."/../shared/portal-header.php";
?>

    <main class="container submit-page">
        <h1>Submit a post</h1>

        <?php if (($_GET["sent"] ?? "") === "1" && count($errors) === 0) { ?>
            <p class="submit-done" role="status">Post submitted! It's waiting for approval.</p>
        <?php } ?>

        <?php if ($isPaused) { ?>

            <!-- Paused reps see this instead of the form -->
            <section class="promo-card">
                <h2>You're paused at this shop</h2>
                <?php if ($repSpot["paused_by"] === "rep") { ?>
                    <p class="promo-dates">Resume to start submitting posts again.</p>
                    <a href="account.php" class="button-link">Go to Account settings</a>
                <?php } else { ?>
                    <p class="promo-dates">Contact the shop to start again.</p>
                <?php } ?>
            </section>

        <?php } else { ?>

            <!-- multipart/form-data lets the form send a picture -->
            <form action="submit.php" method="post" enctype="multipart/form-data" class="submit-box" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
                <?php showFieldError($errors, "form"); ?>

                <div class="submit-field">
                    <label for="url">Link to your post</label>
                    <input type="url" id="url" name="url" maxlength="255" placeholder="https://" value="<?php echo htmlspecialchars($form["url"]); ?>">
                    <p class="field-hint">Open your post, copy its link, and paste it here.</p>
                    <?php showFieldError($errors, "url"); ?>
                </div>

                <div class="submit-field">
                    <label for="platform">Platform</label>
                    <select id="platform" name="platform">
                        <option value="">Pick one</option>
                        <?php foreach ($platforms as $value => $points) { ?>
                            <option value="<?php echo htmlspecialchars($value); ?>"<?php if ($form["platform"] === $value) { echo " selected"; } ?>><?php echo htmlspecialchars($platformNames[$value] ?? $value); ?> (<?php echo $points; ?> points)</option>
                        <?php } ?>
                    </select>
                    <?php showFieldError($errors, "platform"); ?>
                </div>

                <div class="submit-field">
                    <label for="screenshot">Screenshot <span>(optional)</span></label>
                    <input type="file" id="screenshot" name="screenshot" accept="image/png, image/jpeg">
                    <p class="field-hint">Add one if your post is in a private group or the link won't open for everyone. PNG or JPG, up to 5 MB.</p>
                    <?php showFieldError($errors, "screenshot"); ?>
                </div>

                <div class="submit-pair">
                    <div class="submit-field">
                        <label for="promo_id">Promo <span>(optional)</span></label>
                        <select id="promo_id" name="promo_id">
                            <option value="0">No promo</option>
                            <?php foreach ($promos as $id => $promo) { ?>
                                <option value="<?php echo $id; ?>"<?php if ($form["promo_id"] === $id) { echo " selected"; } ?>><?php echo htmlspecialchars($promo["name"]); ?><?php if ($promo["bonus_points"] > 0) { echo " (+".(int) $promo["bonus_points"]." bonus)"; } ?></option>
                            <?php } ?>
                        </select>
                        <?php showFieldError($errors, "promo_id"); ?>
                    </div>

                    <div class="submit-field">
                        <label for="product_id">Featured product <span>(optional)</span></label>
                        <select id="product_id" name="product_id">
                            <option value="0">No product</option>
                            <?php foreach ($products as $id => $name) { ?>
                                <option value="<?php echo $id; ?>"<?php if ($form["product_id"] === $id) { echo " selected"; } ?>><?php echo htmlspecialchars($name); ?></option>
                            <?php } ?>
                        </select>
                        <?php showFieldError($errors, "product_id"); ?>
                    </div>
                </div>

                <div class="submit-bottom">
                    <button type="submit" class="button-link submit-button">Submit post</button>
                    <p class="field-hint">You get the points once it's approved.</p>
                </div>
            </form>

        <?php } ?>

        <?php showRepPosts(getRepPosts($db, $repId), $platformNames, $rep["timezone"]); ?>
    </main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>