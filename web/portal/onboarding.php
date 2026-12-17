<?php
    // Make sure they're logged in, and get this rep and their shop
    require_once __DIR__."/rep-info.php";

    // Remember that this rep has seen Onboarding. Only saves the first time
    $stmt = $db->prepare("UPDATE reps SET onboarded_at = UTC_TIMESTAMP()
        WHERE id = ? AND onboarded_at IS NULL");
    $stmt->bind_param('i', $repId);
    $stmt->execute();

    // Get the shop's welcome note, owner, bonus points, and community links
    $stmt = $db->prepare("SELECT shops.welcome_message, shops.referral_bonus_points,
            shops.discord_url, shops.facebook_group_url, users.name AS owner_name
        FROM shops
        LEFT JOIN users ON users.id = shops.owner_user_id
        WHERE shops.id = ?");
    $stmt->bind_param('i', $rep["shop_id"]);
    $stmt->execute();
    $shop = $stmt->get_result()->fetch_assoc();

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

    // Get the points for a post on each platform
    $stmt = $db->prepare("SELECT platform, points FROM point_values WHERE shop_id = ? ORDER BY id");
    $stmt->bind_param('i', $rep["shop_id"]);
    $stmt->execute();
    $pointValues = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // How each platform's name is written
    $platformNames = [
        "instagram" => "Instagram",
        "tiktok" => "TikTok",
        "youtube" => "YouTube",
        "facebook" => "Facebook",
        "threads" => "Threads",
        "substack" => "Substack"
    ];

    // One row if every platform is worth the same, or one row for each platform if not
    $postRows = [];
    if (count(array_unique(array_column($pointValues, "points"))) === 1) {
        $postRows["Post and tag the shop"] = $pointValues[0]["points"];
    } else {
        foreach ($pointValues as $value) {
            $name = $platformNames[$value["platform"]] ?? $value["platform"];
            $postRows["Post on ".$name." and tag the shop"] = $value["points"];
        }
    }

    // Only use a link if it starts with http:// or https://
    function safeLink($url) {
        return preg_match('#^https?://#i', $url ?? "") ? $url : "";
    }
    $discordUrl = safeLink($shop["discord_url"]);
    $facebookGroupUrl = safeLink($shop["facebook_group_url"]);

    $firstName = explode(" ", trim($rep["name"]))[0];

    // The name reps tag: the shop's first handle, or the shop's name if it has none
    $tagName = !empty($links[0]["handle"]) ? $links[0]["handle"] : $rep["shop_name"];

    $pageTitle = "Welcome to the team";
    require __DIR__."/../shared/portal-header.php";
?>

<!-- Icons and the Onboarding styles -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../landing/css/onboarding.css">
<style>
    /* Icon colors come from the shop's accent color */
    :root {
        --color-accent-1: var(--color-accent-soft);
        --color-accent-2: var(--color-accent-soft);
        --color-accent-3: var(--color-accent-soft);
    }

    /* Center everything in the referral code section */
    .referral-card {
        text-align: center;
    }

    .referral .referral-note {
        margin: 0 auto 24px;
    }

    /* Keep the code and its button side by side, with no line above them */
    .referral .code-row {
        justify-content: center;
        padding: 0;
        border-top: none;
    }

    /* Center the points table, with its title and note */
    .points .container {
        text-align: center;
    }

    .points .points-table {
        margin: 0 auto;
    }

    /* Copy button in the shop's button color */
    .referral-copy {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 14px 28px;
        border: none;
        border-radius: 8px;
        background: var(--color-button);
        color: var(--color-button-text);
        font-family: inherit;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
    }

    .referral-copy:hover {
        filter: brightness(1.15);
    }

    .referral-copy:focus-visible {
        outline: 2px solid var(--color-accent-soft);
        outline-offset: 2px;
    }
</style>

<main>
    <!-- Welcome -->
    <section class="welcome-hero">
        <div class="container welcome-content">
            <p class="eyebrow">You're approved!</p>
            <h1>Welcome to the team, <?php echo htmlspecialchars($firstName); ?>!</h1>
            <p class="hero-subtitle">Here's everything that you need to get started.</p>
            <?php if (!empty($shop["welcome_message"])) { ?>
                <blockquote class="owner-welcome">
                    <p><?php echo nl2br(htmlspecialchars($shop["welcome_message"])); ?></p>
                    <cite><?php echo htmlspecialchars(($shop["owner_name"] ? $shop["owner_name"].", " : "").$rep["shop_name"]); ?></cite>
                </blockquote>
            <?php } ?>
        </div>
    </section>

    <!-- Referral code -->
    <?php if (!empty($rep["referral_code"])) { ?>
        <section class="referral">
            <div class="container referral-card">
                <h2 class="section-title">Your referral code</h2>
                <p class="referral-note">Share it with friends who want to join the team. You earn bonus points when they are approved.</p>
                <div class="code-row">
                    <span id="referral-code"><?php echo htmlspecialchars($rep["referral_code"]); ?></span>
                    <button class="referral-copy" type="button">
                        <i class="bi bi-clipboard"></i>
                        <span>Copy</span>
                    </button>
                </div>
            </div>
        </section>
    <?php } ?>

    <!-- First steps -->
    <section class="first-steps">
        <div class="container">
            <h2 class="section-title">Your first steps</h2>
            <ol class="checklist">
                <?php if ($links) { ?>
                    <li class="checklist-item">
                        <i class="bi bi-heart checklist-icon"></i>
                        <div class="checklist-text">
                            <h3>Follow the shop</h3>
                            <p>follow us on all our platforms</p>
                            <ul class="platform-links">
                                <?php foreach ($links as $link) {
                                    $url = safeLink($link["url"]);
                                    $words = $link["handle"] ?: ($platformNames[$link["platform"]] ?? $link["platform"]);
                                ?>
                                    <li>
                                        <a<?php if ($url !== "") { ?> href="<?php echo htmlspecialchars($url); ?>" target="_blank" rel="noopener"<?php } ?>>
                                            <i class="bi bi-<?php echo htmlspecialchars($link["platform"]); ?>"></i>
                                            <?php echo htmlspecialchars($words); ?>
                                        </a>
                                    </li>
                                <?php } ?>
                            </ul>
                        </div>
                    </li>
                <?php } ?>

                <li class="checklist-item">
                    <i class="bi bi-book checklist-icon"></i>
                    <div class="checklist-text">
                        <h3>Read the rules</h3>
                        <p>Know what we expect before your first post.</p>
                        <a class="step-link" href="rules.php">Read the rules<i class="bi bi-arrow-right"></i></a>
                    </div>
                </li>

                <li class="checklist-item">
                    <i class="bi bi-camera checklist-icon"></i>
                    <div class="checklist-text">
                        <h3>Post and tag</h3>
                        <p>Tag <?php echo htmlspecialchars($tagName); ?> and use our hashtags in every post.</p>
                        <ul class="hashtag-list">
                            <?php foreach ($hashtags as $row) { ?>
                                <li><?php echo htmlspecialchars($row["hashtag"]); ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                </li>

                <?php if ($discordUrl !== "" || $facebookGroupUrl !== "") { ?>
                    <li class="checklist-item">
                        <i class="bi bi-people checklist-icon"></i>
                        <div class="checklist-text">
                            <h3>Join our community</h3>
                            <p>where the team chats, shares ideas, and hears news first</p>
                            <?php if ($discordUrl !== "") { ?>
                                <a class="step-link" href="<?php echo htmlspecialchars($discordUrl); ?>" target="_blank" rel="noopener"><i class="bi bi-discord"></i>Join our Discord</a>
                            <?php } ?>
                            <?php if ($facebookGroupUrl !== "") { ?>
                                <a class="step-link" href="<?php echo htmlspecialchars($facebookGroupUrl); ?>" target="_blank" rel="noopener"><i class="bi bi-facebook"></i>Join our Facebook group</a>
                            <?php } ?>
                        </div>
                    </li>
                <?php } ?>
            </ol>
        </div>
    </section>

    <!-- How points work -->
    <section class="points">
        <div class="container">
            <h2 class="section-title">How points work</h2>
            <table class="points-table">
                <thead>
                    <tr>
                        <th>When you</th>
                        <th>You earn</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($postRows as $words => $points) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($words); ?></td>
                            <td><?php echo (int) $points; ?> points</td>
                        </tr>
                    <?php } ?>
                    <tr>
                        <td>Refer a friend who gets approved</td>
                        <td><?php echo (int) $shop["referral_bonus_points"]; ?> points</td>
                    </tr>
                    <tr>
                        <td>Get featured by the shop</td>
                        <td>15 points</td>
                    </tr>
                </tbody>
            </table>
            <p class="points-note">Sample values. Each shop sets its own</p>
        </div>
    </section>

    <!-- Closing -->
    <section class="closing">
        <div class="container">
            <div class="closing-band">
                <h2>Ready for your first post?</h2>
                <p>Your portal is where you submit posts and track your points</p>
                <a class="button-link" href="home.php">Go to your portal<i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </section>
</main>

<script>
    // Copy the referral code, then show Copied! for 2 seconds
    const referralCopy = document.querySelector(".referral-copy");
    if (referralCopy) {
        referralCopy.addEventListener("click", function () {
            const code = document.getElementById("referral-code").textContent;
            navigator.clipboard.writeText(code).then(function () {
                const words = referralCopy.querySelector("span");
                words.textContent = "Copied!";
                setTimeout(function () {
                    words.textContent = "Copy";
                }, 2000);
            });
        });
    }
</script>

<?php require __DIR__."/../shared/portal-footer.php"; ?>