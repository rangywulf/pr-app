<?php
    // Checks the login, then loads the rep and their shop into $rep
    require_once __DIR__."/rep-info.php";

    // Make a secret token once per login. Only our own forms know it
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    $shopId = (int) $rep["shop_id"];
    $errors = [];

    // Save or cancel a request when a form is sent
    require __DIR__."/redeem-save.php";

    // Total, on hold, and available points
    $points = getRepPoints($db, $repId);

    // Only this shop's active rewards, in the order the owner picked
    $stmt = $db->prepare("SELECT id, name, type, point_cost FROM rewards
        WHERE shop_id = ? AND is_active = 1 ORDER BY sort_order, id");
    $stmt->bind_param("i", $shopId);
    $stmt->execute();
    $rewards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // This rep's own requests, plus rewards the shop owner redeemed for them, newest first:
    // everything waiting, approved ones for 90 days (so there's time to claim them),
    // and the rest for 30 days after they were reviewed.
    // Ones the owner redeemed have no requested date, so they use the date they were redeemed
    $stmt = $db->prepare("SELECT redemption_requests.id, redemption_requests.points,
            redemption_requests.status, redemption_requests.rejection_reason,
            redemption_requests.claim_note, redemption_requests.note,
            UNIX_TIMESTAMP(COALESCE(redemption_requests.requested_at, redemption_requests.reviewed_at)) AS requested_time,
            rewards.name AS reward_name
        FROM redemption_requests
        LEFT JOIN rewards ON rewards.id = redemption_requests.reward_id
        WHERE redemption_requests.rep_id = ?
            AND (redemption_requests.status = 'pending'
                OR (redemption_requests.status = 'approved'
                    AND redemption_requests.reviewed_at >= NOW() - INTERVAL 90 DAY)
                OR redemption_requests.reviewed_at >= NOW() - INTERVAL 30 DAY)
        ORDER BY redemption_requests.id DESC");

    $stmt->bind_param("i", $repId);
    $stmt->execute();
    $requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // How each status looks on the page
    $statusNames = [
        "pending" => "Waiting for approval",
        "approved" => "Approved",
        "rejected" => "Not approved",
        "reversed" => "Refunded"
    ];

    // Messages after something is saved
    $doneMessages = [
        "requested" => "Reward requested! It's waiting for approval.",
        "canceled" => "Request canceled. Those points are available again."
    ];
    $done = $_GET["done"] ?? "";
    $doneMessage = is_string($done) ? ($doneMessages[$done] ?? "") : "";

    // Write points with the right word, like 1 point or 10 points
    function pointsText($amount) {
        return number_format($amount).($amount === 1 ? " point" : " points");
    }

    // Show a date in the shop's time zone, like Dec 16, 2026
    function requestDate($time, $timezone) {
        $date = new DateTime("@".(int) $time);
        $date->setTimezone(new DateTimeZone($timezone ?: "America/Denver"));
        return $date->format("M j, Y");
    }

    // Show a red message under the spot it belongs to
    function showFieldError($errors, $field) {
        if (isset($errors[$field])) {
            echo '<p class="field-error" role="alert">'.htmlspecialchars($errors[$field]).'</p>';
        }
    }

    $pageTitle = "Redeem";
    require __DIR__."/../shared/portal-header.php";
?>

    <main class="container redeem-page">
        <h1>Redeem</h1>

        <?php if ($doneMessage !== "" && count($errors) === 0) { ?>
            <p class="redeem-done" role="status"><?php echo htmlspecialchars($doneMessage); ?></p>
        <?php } ?>
        <?php showFieldError($errors, "form"); ?>

        <!-- The rep's points -->
        <div class="redeem-stats">
            <div class="stat-box points-box">
                <h2>Available points</h2>
                <p class="stat-number"><?php echo number_format(max(0, $points["available"])); ?></p>
            </div>
            <div class="stat-box">
                <h2>On hold</h2>
                <p class="stat-number"><?php echo number_format($points["on_hold"]); ?></p>
            </div>
            <div class="stat-box">
                <h2>Total</h2>
                <p class="stat-number"><?php echo number_format($points["total"]); ?></p>
            </div>
        </div>

        <!-- Rewards the rep can ask for -->
        <section class="redeem-box">
            <h2>Rewards</h2>

            <?php if (count($rewards) === 0) { ?>
                <p class="redeem-empty">No rewards yet. Check back soon!</p>
            <?php } ?>

            <?php foreach ($rewards as $reward) { ?>
                <?php $cost = (int) $reward["point_cost"]; ?>
                <div class="redeem-row">
                    <div class="redeem-info">
                        <h3><?php echo htmlspecialchars($reward["name"]); ?></h3>
                        <p><?php echo htmlspecialchars($reward["type"]); ?></p>
                        <?php showFieldError($errors, "reward_".$reward["id"]); ?>
                    </div>
                    <div class="redeem-side">
                        <strong><?php echo pointsText($cost); ?></strong>
                        <?php if ($points["available"] >= $cost) { ?>
                            <form action="redeem.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
                                <input type="hidden" name="action" value="request">
                                <input type="hidden" name="reward_id" value="<?php echo (int) $reward["id"]; ?>">
                                <button type="submit" class="button-link request-button" aria-label="Request <?php echo htmlspecialchars($reward["name"]); ?>">Request</button>
                            </form>
                        <?php } else { ?>
                            <span class="redeem-short"><?php echo number_format($cost - $points["available"]); ?> more to go</span>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        </section>

        <!-- What the rep already asked for, plus what the shop owner redeemed for them -->
        <section class="redeem-box">
            <div class="box-top">
                <h2>Your requests</h2>
                <a href="history.php">See all points history</a>
            </div>

            <?php if (count($requests) === 0) { ?>
                <p class="redeem-empty">Rewards you request will show here.</p>
            <?php } ?>

            <?php foreach ($requests as $request) { ?>
                <?php
                    $status = $request["status"];

                    // A Custom reward has no name in the rewards list, so use the description the owner typed
                    $rewardName = $request["reward_name"] ?? $request["note"] ?? "Reward";
                    $reason = trim($request["rejection_reason"] ?? "");

                    // How to claim an approved reward. If the owner left it blank, send the rep to the shop
                    $claimNote = trim($request["claim_note"] ?? "");
                    if ($claimNote === "") {
                        $claimNote = "Contact the shop to claim your reward.";
                    }
                ?>
                <div class="redeem-row">
                    <div class="redeem-info">
                        <h3><?php echo htmlspecialchars($rewardName); ?></h3>
                        <p><?php echo requestDate($request["requested_time"], $rep["timezone"]); ?> &middot; <?php echo pointsText((int) $request["points"]); ?></p>
                        <?php if ($status === "approved") { ?>
                            <p class="redeem-reason"><?php echo htmlspecialchars($claimNote); ?></p>
                        <?php } ?>
                        <?php if ($status === "rejected" && $reason !== "") { ?>
                            <p class="redeem-reason">Reason: <?php echo htmlspecialchars($reason); ?></p>
                        <?php } ?>
                    </div>
                    <div class="redeem-side">
                        <span class="redeem-status status-<?php echo htmlspecialchars($status); ?>"><?php echo htmlspecialchars($statusNames[$status] ?? $status); ?></span>
                        <?php if ($status === "pending") { ?>
                            <form action="redeem.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="request_id" value="<?php echo (int) $request["id"]; ?>">
                                <button type="submit" class="cancel-button" aria-label="Cancel request for <?php echo htmlspecialchars($rewardName); ?>">Cancel</button>
                            </form>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        </section>
    </main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>