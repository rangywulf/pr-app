<?php
    require_once __DIR__."/page.php";
    require_once __DIR__."/current-shop.php";
    require_once __DIR__."/db.php";

    // 1. The shop's one-value settings (one row)
    $shopRows = fetchForShop($db, "SELECT * FROM shops WHERE id = ?", $shopId);
    $shop = $shopRows[0] ?? [];          // [] if the shop isn't found

    // 2. Point values, reshaped into ['instagram' => 10, 'tiktok' => 10, ...]
    $points = [];
    $pointRows = fetchForShop($db, "SELECT platform, points FROM point_values WHERE shop_id = ?", $shopId);
    foreach ($pointRows as $row) {
        $points[$row['platform']] = $row['points'];
    }

    // 3. Perks, in display order (0, 1, 2)
    $perks = fetchForShop($db, "SELECT icon, title, text FROM perks WHERE shop_id = ? ORDER BY sort_order", $shopId);

    // 4. Shop links, reshaped into ['instagram' => [handle, url], ...]
    $links = [];
    $linkRows = fetchForShop($db, "SELECT platform, handle, url FROM shop_links WHERE shop_id = ?", $shopId);
    foreach ($linkRows as $row) {
        $links[$row['platform']] = $row;
    }

    // 5. Hashtags, joined into one per line for the text box
    $hashtagRows = fetchForShop($db, "SELECT hashtag FROM shop_hashtags WHERE shop_id = ? ORDER BY sort_order", $shopId);
    $hashtags = implode("\n", array_column($hashtagRows, 'hashtag'));

    // 6. Rewards reps can redeem (hidden ones aren't shown; they only stay for old redemptions)
    $rewards = fetchForShop($db, "SELECT id, name, type, point_cost FROM rewards
        WHERE shop_id = ? AND is_active = 1 ORDER BY sort_order, id", $shopId);

    // Escape a value for HTML; NULL becomes "" (security checklist #7)
    function e($value) {
        return htmlspecialchars($value ?? "", ENT_QUOTES);
    }

    // Returns "selected" when an option matches the saved value
    function isSelected($saved, $option) {
        return (string)$saved === (string)$option ? "selected" : "";
    }

    // Dropdown and row choices (shared with save-settings.php)
    require_once __DIR__."/settings-options.php";

    $settingspage = new Page();
    $settingspage->title = "Settings";
    $settingspage->script = "settings.js";
    // Pick up the message (if there is one), then throw the sticky note away
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $toast = $_SESSION['toast'] ?? "";
    unset($_SESSION['toast']);
    // Pick up a logo or photo error (if there is one), then throw it away
    $logoError = $_SESSION['logo_error'] ?? "";
    unset($_SESSION['logo_error']);
    $photoError = $_SESSION['photo_error'] ?? "";
    unset($_SESSION['photo_error']);
    // Find this shop's current logo (if one has been uploaded)
    $logoFiles   = glob(__DIR__."/uploads/shop-".$shopId."/logo-*");
    $currentLogo = $logoFiles ? "uploads/shop-".$shopId."/".rawurlencode(basename($logoFiles[0])) : "";
    // This shop's Join page photo (blank if there isn't one)
    $currentPhoto = $shop['join_photo_path'] ?? "";
    ob_start();
?>

<main class="page-content">
    <header class="page-header">
        <div class="page-header-text">
            <h1>Settings</h1>
        </div>
    </header>

    <!-- Tabs: each one shows its group of sections (opened by settings.js) -->
    <div class="tabs" role="tablist">
        <button type="button" class="tab settings-tab active" role="tab" aria-selected="true" data-group="shop">Shop</button>
        <button type="button" class="tab settings-tab" role="tab" aria-selected="false" data-group="join">Join page</button>
        <button type="button" class="tab settings-tab" role="tab" aria-selected="false" data-group="rewards">Points and rewards</button>
        <button type="button" class="tab settings-tab" role="tab" aria-selected="false" data-group="onboarding">Onboarding</button>
    </div>

    <!-- One form for every tab, so Save settings saves them all; field names match the database columns -->
    <form method="post" action="save-settings.php" id="settings-form" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">

        <!-- ==================== Shop tab ==================== -->
        <div class="settings-group" data-group="shop">
            <section class="panel settings-panel" id="shop-details">
                <h2 class="panel-title">Shop details</h2>
                <div class="form-field">
                    <label for="shop_name">Shop name</label>
                    <input type="text" id="shop_name" name="shop_name" value="<?= e($shop['shop_name'] ?? '') ?>" required>
                </div>
                <div class="form-field">
                    <label for="timezone">Time zone</label>
                    <select id="timezone" name="timezone">
                        <?php foreach ($timezones as $value => $label): ?>
                            <option value="<?= $value ?>" <?= isSelected($shop['timezone'] ?? 'America/Denver', $value) ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="field-hint">Dates on your dashboard show in this time zone</p>
                </div>
            </section>

            <section class="panel settings-panel" id="branding">
                <h2 class="panel-title">Branding</h2>
                <p class="field-hint">Your logo, background, and colors show on your Join, Apply, and Onboarding pages and in the rep portal</p>
                <div class="form-field">
                    <label for="logo">Logo</label>
                    <?php if ($currentLogo): ?>
                        <img src="<?= $currentLogo ?>" alt="Current logo" class="file-thumb" width="96" height="96">
                    <?php endif; ?>
                    <input type="file" id="logo" name="logo" accept="image/png, image/jpeg">
                    <p class="field-hint">PNG, JPG. A square logo works best.</p>
                    <?php if ($logoError): ?>
                        <p class="form-error"><?= htmlspecialchars($logoError) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-field">
                    <label for="join_photo">Join page photo</label>
                    <?php if ($currentPhoto): ?>
                        <img src="<?= e($currentPhoto) ?>" alt="Current Join page photo" class="file-thumb" width="96" height="96" style="object-fit: cover;">
                    <?php endif; ?>
                    <input type="file" id="join_photo" name="join_photo" accept="image/png, image/jpeg">
                    <p class="field-hint">PNG, JPG. A tall photo works best. Your logo shows there until you add one.</p>
                    <?php if ($photoError): ?>
                        <p class="form-error"><?= htmlspecialchars($photoError) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-field">
                    <label for="background_preset">Background</label>
                    <select id="background_preset" name="background_preset">
                        <?php foreach ($backgrounds as $value => $label): ?>
                            <option value="<?= $value ?>" <?= isSelected($shop['background_preset'] ?? 'black', $value) ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="field-hint">Text and card colors change with it, so your pages always stay readable</p>
                </div>
                <div class="color-row">
                    <div class="form-field">
                        <label for="button_color">Button color</label>
                        <input type="color" id="button_color" name="button_color" value="<?= e($shop['button_color'] ?? '#c30b0b') ?>">
                    </div>
                    <div class="form-field">
                        <label for="accent_color">Accent color</label>
                        <input type="color" id="accent_color" name="accent_color" value="<?= e($shop['accent_color'] ?? '#fff01f') ?>">
                    </div>
                </div>
            </section>

            <section class="panel settings-panel" id="applications">
                <h2 class="panel-title">Applications</h2>
                <div class="form-field">
                    <label for="application_retention_years">Keep reviewed applications for</label>
                    <select id="application_retention_years" name="application_retention_years">
                        <?php foreach ($retentionYears as $years): ?>
                            <option value="<?= $years ?>" <?= isSelected($shop['application_retention_years'] ?? 3, $years) ?>><?= $years ?> <?= $years === 1 ? "year" : "years" ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="field-hint">Approved and rejected applications are deleted after this long. Pending ones are never deleted.</p>
                </div>
            </section>
        </div>

        <!-- ==================== Join page tab ==================== -->
        <div class="settings-group hidden" data-group="join">
            <section class="panel settings-panel" id="welcome">
                <h2 class="panel-title">Welcome message</h2>
                <div class="form-field">
                    <label for="welcome_message">Message to new and future reps</label>
                    <textarea id="welcome_message" name="welcome_message" rows="4" maxlength="500"><?= e($shop['welcome_message'] ?? '') ?></textarea>
                    <p class="field-hint">Shows on your Join page and the top of the Onboarding page. Up to 500 characters.</p>
                </div>
            </section>

            <section class="panel settings-panel" id="perks">
                <h2 class="panel-title">Join page perks</h2>
                <p class="field-hint">The reasons to join beyond points. These show in the "What you get" section of your Join page.</p>

                <!-- One row per perk (0, 1, 2); empty boxes if the shop has fewer than 3 -->
                <?php for ($i = 0; $i < 3; $i++): ?>
                <div class="perk-row">
                    <div class="form-field">
                        <label for="perk-<?= $i ?>-icon">Icon</label>
                        <select id="perk-<?= $i ?>-icon" name="perks[<?= $i ?>][icon]">
                            <?php foreach ($perkIcons as $value => $label): ?>
                                <option value="<?= $value ?>" <?= isSelected($perks[$i]['icon'] ?? '', $value) ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="perk-<?= $i ?>-title">Title</label>
                        <input type="text" id="perk-<?= $i ?>-title" name="perks[<?= $i ?>][title]" value="<?= e($perks[$i]['title'] ?? '') ?>" maxlength="40">
                    </div>
                    <div class="form-field">
                        <label for="perk-<?= $i ?>-text">Short line</label>
                        <input type="text" id="perk-<?= $i ?>-text" name="perks[<?= $i ?>][text]" value="<?= e($perks[$i]['text'] ?? '') ?>" maxlength="100">
                    </div>
                </div>
                <?php endfor; ?>
            </section>
        </div>

        <!-- ==================== Points and rewards tab ==================== -->
        <div class="settings-group hidden" data-group="rewards">
            <section class="panel settings-panel" id="points">
                <h2 class="panel-title">Point values</h2>
                <p class="field-hint">Points a rep earns for each approved post. Past posts keep the points they were given.</p>
                <div class="points-grid">
                    <div class="form-field">
                        <label for="points-instagram"><i class="bi bi-instagram"></i> Instagram</label>
                        <input type="number" id="points-instagram" name="points[instagram]" value="<?= e($points['instagram'] ?? 10) ?>" min="0">
                    </div>
                    <div class="form-field">
                        <label for="points-tiktok"><i class="bi bi-tiktok"></i> TikTok</label>
                        <input type="number" id="points-tiktok" name="points[tiktok]" value="<?= e($points['tiktok'] ?? 10) ?>" min="0">
                    </div>
                    <div class="form-field">
                        <label for="points-youtube"><i class="bi bi-youtube"></i> YouTube</label>
                        <input type="number" id="points-youtube" name="points[youtube]" value="<?= e($points['youtube'] ?? 10) ?>" min="0">
                    </div>
                    <div class="form-field">
                        <label for="points-facebook"><i class="bi bi-facebook"></i> Facebook</label>
                        <input type="number" id="points-facebook" name="points[facebook]" value="<?= e($points['facebook'] ?? 10) ?>" min="0">
                    </div>
                    <div class="form-field">
                        <label for="points-threads"><i class="bi bi-threads"></i> Threads</label>
                        <input type="number" id="points-threads" name="points[threads]" value="<?= e($points['threads'] ?? 10) ?>" min="0">
                    </div>
                    <div class="form-field">
                        <label for="points-substack"><i class="bi bi-substack"></i> Substack</label>
                        <input type="number" id="points-substack" name="points[substack]" value="<?= e($points['substack'] ?? 10) ?>" min="0">
                    </div>
                </div>
                <div class="form-field">
                    <label for="referral_bonus_points">Referral bonus</label>
                    <input type="number" id="referral_bonus_points" name="referral_bonus_points" value="<?= e($shop['referral_bonus_points'] ?? 25) ?>" min="0">
                    <p class="field-hint">Points a rep earns when someone they referred gets approved</p>
                </div>
            </section>

            <section class="panel settings-panel" id="rewards">
                <h2 class="panel-title">Rewards</h2>
                <p class="field-hint">What reps can redeem their points for. Removing a reward hides it from reps; past redemptions keep its name.</p>

                <div class="reward-row reward-row-header">
                    <span>Reward</span>
                    <span>Type</span>
                    <span>Points</span>
                    <span>Remove</span>
                </div>

                <!-- One row per current reward (the hidden id tells save-settings.php which row to update) -->
                <?php foreach ($rewards as $i => $reward): ?>
                <div class="reward-row">
                    <input type="hidden" name="rewards[<?= $i ?>][id]" value="<?= (int) $reward['id'] ?>">
                    <input type="text" name="rewards[<?= $i ?>][name]" value="<?= e($reward['name']) ?>" maxlength="100" aria-label="Reward name" required>
                    <select name="rewards[<?= $i ?>][type]" aria-label="Reward type">
                        <?php foreach ($rewardTypes as $type): ?>
                            <option value="<?= e($type) ?>" <?= isSelected($reward['type'], $type) ?>><?= e($type) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="rewards[<?= $i ?>][point_cost]" value="<?= (int) $reward['point_cost'] ?>" min="1" max="100000" aria-label="Points" required>
                    <label class="reward-remove"><input type="checkbox" name="rewards[<?= $i ?>][remove]" value="1"> Remove</label>
                </div>
                <?php endforeach; ?>

                <!-- Empty rows for adding new rewards (left blank = nothing added) -->
                <?php for ($n = 0; $n < $newRewardRows; $n++): ?>
                    <?php $i = count($rewards) + $n; ?>
                <div class="reward-row">
                    <input type="hidden" name="rewards[<?= $i ?>][id]" value="">
                    <input type="text" name="rewards[<?= $i ?>][name]" value="" maxlength="100" placeholder="New reward" aria-label="New reward name">
                    <select name="rewards[<?= $i ?>][type]" aria-label="New reward type">
                        <?php foreach ($rewardTypes as $type): ?>
                            <option value="<?= e($type) ?>"><?= e($type) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="rewards[<?= $i ?>][point_cost]" value="" min="1" max="100000" placeholder="Points" aria-label="New reward points">
                    <span></span>
                </div>
                <?php endfor; ?>
            </section>
        </div>

        <!-- ==================== Onboarding tab ==================== -->
        <div class="settings-group hidden" data-group="onboarding">
            <section class="panel settings-panel" id="onboarding">
                <h2 class="panel-title">Onboarding</h2>
                <p class="field-hint">What new reps see in the "Your first steps" cards. Leave a platform blank to hide it.</p>

                <h3 class="settings-subtitle">Where to follow you</h3>
                <div class="link-row link-row-header">
                    <span>Platform</span>
                    <span>Handle</span>
                    <span>Link</span>
                </div>
                <!-- One row per platform; blank if the shop has no row for it -->
                <?php foreach ($linkPlatforms as $platform => $label): ?>
                <div class="link-row">
                    <span class="link-platform"><i class="bi bi-<?= $platform ?>"></i> <?= $label ?></span>
                    <input type="text" name="shop_links[<?= $platform ?>][handle]" value="<?= e($links[$platform]['handle'] ?? '') ?>" aria-label="<?= $label ?> handle">
                    <input type="url" name="shop_links[<?= $platform ?>][url]" value="<?= e($links[$platform]['url'] ?? '') ?>" placeholder="https://" aria-label="<?= $label ?> link">
                </div>
                <?php endforeach; ?>

                <h3 class="settings-subtitle">Hashtags</h3>
                <div class="form-field">
                    <label for="hashtags">Hashtags reps should use</label>
                    <textarea id="hashtags" name="hashtags" rows="3"><?= e($hashtags) ?></textarea>
                    <p class="field-hint">One hashtag per line. Reps tag your handle from "Where to follow you" for whichever platform they post on.</p>
                </div>

                <h3 class="settings-subtitle">Community</h3>
                <p class="field-hint">Fill in either one, both, or neither. Blank ones don't show on the Onboarding page.</p>
                <div class="form-field">
                    <label for="discord_url"><i class="bi bi-discord"></i> Discord invite link</label>
                    <input type="url" id="discord_url" name="discord_url" value="<?= e($shop['discord_url'] ?? '') ?>" placeholder="https://">
                </div>
                <div class="form-field">
                    <label for="facebook_group_url"><i class="bi bi-facebook"></i> Facebook group link</label>
                    <input type="url" id="facebook_group_url" name="facebook_group_url" value="<?= e($shop['facebook_group_url'] ?? '') ?>" placeholder="https://">
                </div>
            </section>

            <section class="panel settings-panel" id="rules">
                <h2 class="panel-title">Rules</h2>
                <div class="form-field">
                    <label for="team_rules">Team rules</label>
                    <textarea id="team_rules" name="rules" rows="6"><?= e($shop['rules'] ?? '') ?></textarea>
                    <p class="field-hint">One rule per line. Reps see these on the Rules page.</p>
                </div>
            </section>
        </div>

        <div class="settings-actions">
            <button type="submit" class="button-link">Save settings</button>
        </div>
    </form>
    <!-- Toast message in the corner -->
    <div id="toast" class="toast hidden" role="status"></div>

    <?php if ($toast): ?>
    <script>
        // Show the toast once the page (and ui.js) has loaded
        window.addEventListener("load", function () {
            showToast(<?= json_encode($toast, JSON_HEX_TAG) ?>);
        });
    </script>
    <?php endif; ?>
</main>

<?php
    $settingspage->content = ob_get_clean();
    $settingspage->Display();
?>