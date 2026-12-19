<?php
    // Finds the shop from the link, or shows a message if the shop isn't real
    require __DIR__."/../shared/shop-info.php";
    $shopName = htmlspecialchars($shop["shop_name"]);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Apply to the <?php echo $shopName; ?> PR Team</title>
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
        <link href="css/apply.css" rel="stylesheet" />

        <!-- Scripts -->
        <script src="js/apply.js" defer></script>
    </head>
    <body>
        <?php require __DIR__."/../shared/shop-header.php"; ?>
        <main>
            <section class="apply-section">
                <div class="container apply-card">
                    <p class="eyebrow">PR team application</p>
                    <h1>Apply to join the <?php echo $shopName; ?> PR team</h1>
                    <p class="apply-subtitle">Share the products you love and earn rewards for every post</p>
                    <form action="apply.php" method="post">
                        <!-- Which shop this application is for. apply.php checks it again before saving -->
                        <input type="hidden" name="shop" value="<?php echo (int) $shopId; ?>">
                        <div class="form-field">
                            <label for="name">Name</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-field">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        <fieldset class="social-fields">
                            <legend>Your social media accounts</legend>
                            <p class="field-hint">Fill in the ones you use</p>
                            <div class="form-field">
                                <label for="instagram">Instagram</label>
                                <input type="text" id="instagram" name="instagram" placeholder="@yourhandle">
                            </div>
                            <div class="form-field">
                                <label for="tiktok">TikTok</label>
                                <input type="text" id="tiktok" name="tiktok" placeholder="@yourhandle">
                            </div>
                            <div class="form-field">
                                <label for="youtube">YouTube</label>
                                <input type="text" id="youtube" name="youtube" placeholder="@yourchannel">
                            </div>
                            <div class="form-field">
                                <label for="facebook">Facebook</label>
                                <input type="url" id="facebook" name="facebook" placeholder="https://facebook.com/yourpage">
                            </div>
                            <div class="form-field">
                                <label for="threads">Threads</label>
                                <input type="text" id="threads" name="threads" placeholder="@yourhandle">
                            </div>
                        </fieldset>
                        <fieldset class="radio-group">
                            <legend>Do you PR for any other shops?</legend>
                            <div class="radio-options">
                                <label>
                                    <input type="radio" name="other_shops" value="yes" required>
                                    Yes
                                </label>
                                <label>
                                    <input type="radio" name="other_shops" value="no">
                                    No
                                </label>
                            </div>
                        </fieldset>
                        <div id="shops-list-field" class="form-field">
                            <label for="shop_list">Which shops?</label>
                            <textarea id="shop_list" name="shop_list" rows="3" placeholder="List the shops you PR for"></textarea>
                        </div>
                        <fieldset class="radio-group">
                            <legend>Have you bought from <?php echo $shopName; ?> before?</legend>
                            <div class="radio-options">
                                <label>
                                    <input type="radio" name="bought_before" value="yes" required>
                                    Yes
                                </label>
                                <label>
                                    <input type="radio" name="bought_before" value="no">
                                    No
                                </label>
                            </div>
                        </fieldset>
                        <div class="form-field">
                            <label for="source">Where did you hear about us?</label>
                            <select id="source" name="source" required>
                                <option value="" disabled selected>Pick one</option>
                                <option value="instagram">Instagram</option>
                                <option value="tiktok">TikTok</option>
                                <option value="facebook">Facebook</option>
                                <option value="youtube">YouTube</option>
                                <option value="threads">Threads</option>
                                <option value="rep">A rep on the team</option>
                                <option value="website">The shop's website</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-field" id="referral-field">
                            <label for="referral">Referral code (optional)</label>
                            <input type="text" id="referral" name="referral">
                        </div>
                        <div class="form-field">
                            <label for="why">Why do you want to rep for <?php echo $shopName; ?>?</label>
                            <textarea id="why" name="why" rows="4" maxlength="500" required></textarea>
                        </div>
                        <button type="submit">Apply</button>
                    </form>
                </div>
            </section>
        </main>
        <?php require __DIR__."/../shared/shop-footer.php"; ?>
    </body>
</html>