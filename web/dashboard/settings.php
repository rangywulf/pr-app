<?php
    require_once __DIR__."/page.php";
    require_once __DIR__."/current-shop.php";

    $settingspage = new Page();
    $settingspage->title = "Settings";
    // Pick up the message (if there is one), then throw the sticky note away
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $toast = $_SESSION['toast'] ?? "";
    unset($_SESSION['toast']);
    // Pick up a logo error (if there is one), then throw it away
    $logoError = $_SESSION['logo_error'] ?? "";
    unset($_SESSION['logo_error']);
    // Find this shop's current logo (if one has been uploaded)
    $logoFiles   = glob(__DIR__."/uploads/shop-".$shopId."/logo-*");
    $currentLogo = $logoFiles ? "uploads/shop-".$shopId."/".rawurlencode(basename($logoFiles[0])) : "";
    ob_start();
?>

<main class="page-content">
    <header class="page-header">
        <div class="page-header-text">
            <h1>Settings</h1>
        </div>
    </header>

    <!-- One form for every section; field names match the future database columns -->
    <form method="post" action="save-settings.php" id="settings-form" enctype="multipart/form-data">

        <section class="panel settings-panel" id="shop-details">
            <h2 class="panel-title">Shop details</h2>
            <div class="form-field">
                <label for="shop_name">Shop name</label>
                <input type="text" id="shop_name" name="shop_name" value="Hippie Goth Stickers" required>
            </div>
            <div class="form-field">
                <label for="timezone">Time zone</label>
                <select id="timezone" name="timezone">
                    <option value="America/New_York">Eastern (New York)</option>
                    <option value="America/Chicago">Central (Chicago)</option>
                    <option value="America/Denver" selected>Mountain (Denver)</option>
                    <option value="America/Phoenix">Mountain, no daylight saving (Phoenix)</option>
                    <option value="America/Los_Angeles">Pacific (Los Angeles)</option>
                    <option value="America/Anchorage">Alaska (Anchorage)</option>
                    <option value="Pacific/Honolulu">Hawaii (Honolulu)</option>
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
                <label for="background_preset">Background</label>
                <select id="background_preset" name="background_preset">
                    <option value="black" selected>Black</option>
                    <option value="charcoal">Charcoal</option>
                    <option value="cream">Cream</option>
                    <option value="blush">Blush</option>
                    <option value="white">White</option>
                </select>
                <p class="field-hint">Text and card colors change with it, so your pages always stay readable</p>
            </div>
            <div class="color-row">
                <div class="form-field">
                    <label for="button_color">Button color</label>
                    <input type="color" id="button_color" name="button_color" value="#c30b0b">
                </div>
                <div class="form-field">
                    <label for="accent_color">Accent color</label>
                    <input type="color" id="accent_color" name="accent_color" value="#fff01f">
                </div>
            </div>
        </section>

        <section class="panel settings-panel" id="welcome">
            <h2 class="panel-title">Welcome message</h2>
            <div class="form-field">
                <label for="welcome_message">Message to new and future reps</label>
                <textarea id="welcome_message" name="welcome_message" rows="4" maxlength="500"><?= "We're so glad you're here! Our PR team is a small, friendly group of sticker lovers who share our shop with their followers." ?></textarea>
                <p class="field-hint">Shows on your Join page and the top of the Onboarding page. Up to 500 characters.</p>
            </div>
        </section>

        <section class="panel settings-panel" id="points">
            <h2 class="panel-title">Point values</h2>
            <p class="field-hint">Points a rep earns for each approved post. Past posts keep the points they were given.</p>
            <div class="points-grid">
                <div class="form-field">
                    <label for="points-instagram"><i class="bi bi-instagram"></i> Instagram</label>
                    <input type="number" id="points-instagram" name="points[instagram]" value="10" min="0">
                </div>
                <div class="form-field">
                    <label for="points-tiktok"><i class="bi bi-tiktok"></i> TikTok</label>
                    <input type="number" id="points-tiktok" name="points[tiktok]" value="10" min="0">
                </div>
                <div class="form-field">
                    <label for="points-youtube"><i class="bi bi-youtube"></i> YouTube</label>
                    <input type="number" id="points-youtube" name="points[youtube]" value="10" min="0">
                </div>
                <div class="form-field">
                    <label for="points-facebook"><i class="bi bi-facebook"></i> Facebook</label>
                    <input type="number" id="points-facebook" name="points[facebook]" value="10" min="0">
                </div>
                <div class="form-field">
                    <label for="points-threads"><i class="bi bi-threads"></i> Threads</label>
                    <input type="number" id="points-threads" name="points[threads]" value="10" min="0">
                </div>
                <div class="form-field">
                    <label for="points-substack"><i class="bi bi-substack"></i> Substack</label>
                    <input type="number" id="points-substack" name="points[substack]" value="10" min="0">
                </div>
            </div>
            <div class="form-field">
                <label for="referral_bonus_points">Referral bonus</label>
                <input type="number" id="referral_bonus_points" name="referral_bonus_points" value="25" min="0">
                <p class="field-hint">Points a rep earns when someone they referred gets approved</p>
            </div>
        </section>

        <section class="panel settings-panel" id="perks">
            <h2 class="panel-title">Join page perks</h2>
            <p class="field-hint">The reasons to join beyond points. These show in the "What you get" section of your Join page.</p>

            <div class="perk-row">
                <div class="form-field">
                    <label for="perk-0-icon">Icon</label>
                    <select id="perk-0-icon" name="perks[0][icon]">
                        <option value="lightning-charge" selected>Lightning</option>
                        <option value="stars">Stars</option>
                        <option value="megaphone">Megaphone</option>
                        <option value="gift">Gift</option>
                        <option value="box-seam">Package</option>
                        <option value="heart">Heart</option>
                        <option value="camera">Camera</option>
                        <option value="people">People</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="perk-0-title">Title</label>
                    <input type="text" id="perk-0-title" name="perks[0][title]" value="Early access" maxlength="40">
                </div>
                <div class="form-field">
                    <label for="perk-0-text">Short line</label>
                    <input type="text" id="perk-0-text" name="perks[0][text]" value="See new releases before anyone else" maxlength="100">
                </div>
            </div>

            <div class="perk-row">
                <div class="form-field">
                    <label for="perk-1-icon">Icon</label>
                    <select id="perk-1-icon" name="perks[1][icon]">
                        <option value="lightning-charge">Lightning</option>
                        <option value="stars" selected>Stars</option>
                        <option value="megaphone">Megaphone</option>
                        <option value="gift">Gift</option>
                        <option value="box-seam">Package</option>
                        <option value="heart">Heart</option>
                        <option value="camera">Camera</option>
                        <option value="people">People</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="perk-1-title">Title</label>
                    <input type="text" id="perk-1-title" name="perks[1][title]" value="PR-only goodies" maxlength="40">
                </div>
                <div class="form-field">
                    <label for="perk-1-text">Short line</label>
                    <input type="text" id="perk-1-text" name="perks[1][text]" value="Stickers and extras made just for the team" maxlength="100">
                </div>
            </div>

            <div class="perk-row">
                <div class="form-field">
                    <label for="perk-2-icon">Icon</label>
                    <select id="perk-2-icon" name="perks[2][icon]">
                        <option value="lightning-charge">Lightning</option>
                        <option value="stars">Stars</option>
                        <option value="megaphone" selected>Megaphone</option>
                        <option value="gift">Gift</option>
                        <option value="box-seam">Package</option>
                        <option value="heart">Heart</option>
                        <option value="camera">Camera</option>
                        <option value="people">People</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="perk-2-title">Title</label>
                    <input type="text" id="perk-2-title" name="perks[2][title]" value="Get featured" maxlength="40">
                </div>
                <div class="form-field">
                    <label for="perk-2-text">Short line</label>
                    <input type="text" id="perk-2-text" name="perks[2][text]" value="Your posts shared on our page" maxlength="100">
                </div>
            </div>
        </section>

        <section class="panel settings-panel" id="onboarding">
            <h2 class="panel-title">Onboarding</h2>
            <p class="field-hint">What new reps see in the "Your first steps" cards. Leave a platform blank to hide it.</p>

            <h3 class="settings-subtitle">Where to follow you</h3>
            <div class="link-row link-row-header">
                <span>Platform</span>
                <span>Handle</span>
                <span>Link</span>
            </div>
            <div class="link-row">
                <span class="link-platform"><i class="bi bi-instagram"></i> Instagram</span>
                <input type="text" name="shop_links[instagram][handle]" value="@hippiegothstickers" aria-label="Instagram handle">
                <input type="url" name="shop_links[instagram][url]" value="https://www.instagram.com/hippiegothstickers" placeholder="https://" aria-label="Instagram link">
            </div>
            <div class="link-row">
                <span class="link-platform"><i class="bi bi-tiktok"></i> TikTok</span>
                <input type="text" name="shop_links[tiktok][handle]" value="@hippiegothstickers" aria-label="TikTok handle">
                <input type="url" name="shop_links[tiktok][url]" value="https://www.tiktok.com/@hippiegothstickers" placeholder="https://" aria-label="TikTok link">
            </div>
            <div class="link-row">
                <span class="link-platform"><i class="bi bi-youtube"></i> YouTube</span>
                <input type="text" name="shop_links[youtube][handle]" value="" aria-label="YouTube handle">
                <input type="url" name="shop_links[youtube][url]" value="" placeholder="https://" aria-label="YouTube link">
            </div>
            <div class="link-row">
                <span class="link-platform"><i class="bi bi-facebook"></i> Facebook</span>
                <input type="text" name="shop_links[facebook][handle]" value="Hippie Goth Stickers" aria-label="Facebook page name">
                <input type="url" name="shop_links[facebook][url]" value="https://www.facebook.com/hippiegothstickers" placeholder="https://" aria-label="Facebook link">
            </div>
            <div class="link-row">
                <span class="link-platform"><i class="bi bi-threads"></i> Threads</span>
                <input type="text" name="shop_links[threads][handle]" value="" aria-label="Threads handle">
                <input type="url" name="shop_links[threads][url]" value="" placeholder="https://" aria-label="Threads link">
            </div>

            <h3 class="settings-subtitle">Hashtags</h3>
            <div class="form-field">
                <label for="hashtags">Hashtags reps should use</label>
                <textarea id="hashtags" name="hashtags" rows="3"><?= "#hippiegothstickers\n#thgprteam" ?></textarea>
                <p class="field-hint">One hashtag per line. Reps tag your handle from "Where to follow you" for whichever platform they post on.</p>
            </div>

            <h3 class="settings-subtitle">Community</h3>
            <p class="field-hint">Fill in either one, both, or neither. Blank ones don't show on the Onboarding page.</p>
            <div class="form-field">
                <label for="discord_url"><i class="bi bi-discord"></i> Discord invite link</label>
                <input type="url" id="discord_url" name="discord_url" value="https://discord.gg/example" placeholder="https://">
            </div>
            <div class="form-field">
                <label for="facebook_group_url"><i class="bi bi-facebook"></i> Facebook group link</label>
                <input type="url" id="facebook_group_url" name="facebook_group_url" value="" placeholder="https://">
            </div>
        </section>

        <section class="panel settings-panel" id="rules">
            <h2 class="panel-title">Rules</h2>
            <div class="form-field">
                <label for="rules">Team rules</label>
                <textarea id="rules" name="rules" rows="6"><?= "Tag us and use our hashtags on every post\nOnly post stickers you've received from us or bought from the shop\nKeep posts friendly and family-safe\nSubmit each post within 7 days of posting" ?></textarea>
                <p class="field-hint">One rule per line. Reps see these on the Rules page.</p>
            </div>
        </section>

        <section class="panel settings-panel" id="applications">
            <h2 class="panel-title">Applications</h2>
            <div class="form-field">
                <label for="application_retention_years">Keep reviewed applications for</label>
                <select id="application_retention_years" name="application_retention_years">
                    <option value="1">1 year</option>
                    <option value="2">2 years</option>
                    <option value="3" selected>3 years</option>
                </select>
                <p class="field-hint">Approved and rejected applications are deleted after this long. Pending ones are never deleted.</p>
            </div>
        </section>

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
            showToast(<?= json_encode($toast) ?>);
        });
    </script>
    <?php endif; ?>
</main>

<?php
    $settingspage->content = ob_get_clean();
    $settingspage->Display();
?>