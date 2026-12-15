<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Join the Hippie Goth Stickers PR team</title>
        <!-- Google Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
            rel="stylesheet">

        <!-- Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />

        <!-- Site styles -->
        <link href="css/brand.css" rel="stylesheet" />
        <link href="css/shop-theme.css" rel="stylesheet" />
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
                    <h1>Join the Hippie Goth Stickers PR team</h1>
                    <p class="hero-subtitle">Share our stickers on social media and earn points toward free goodies.</p>
                    <a class="button-link" href="apply-form.php">Apply to join</a>
                    <div class="hero-media">
                        <img class="hero-image" src="images/thg_logo.png" alt="A spread of Hippie Goth stickers">
                        <blockquote class="owner-welcome">
                            <p>a short welcome from the owner. Hope you enjoy things. blah blah blah, sell things.</p>
                            <cite>The Hippie Goth team</cite>
                        </blockquote>
                    </div>
                </div>
            </section>
            
            <section class="join-info">
                <div class="container">
                    <div class="info-tabs" role="tablist">
                        <button type="button" class="info-tab active" role="tab" aria-selected="true" data-panel="perks-panel">What you get</button>
                        <button type="button" class="info-tab" role="tab" aria-selected="false" data-panel="steps-panel">How it works</button>
                    </div>
                    <div id="perks-panel" class="info-panel active" role="tabpanel">
                        <div class="perk-grid">
                            <article class="perk">
                                <i class="bi bi-lightning-charge perk-icon" aria-hidden="true"></i>
                                <h3>Early access</h3>
                                <p>See new releases before anyone else.</p>
                            </article>
                            <article class="perk">
                                <i class="bi bi-stars perk-icon" aria-hidden="true"></i>
                                <h3>PR-only goodies</h3>
                                <p>Stickers and freebies made just for the team.</p>
                            </article>
                            <article class="perk">
                                <i class="bi bi-megaphone perk-icon" aria-hidden="true"></i>
                                <h3>Get featured</h3>
                                <p>We share our favorite rep posts on our socials.</p>
                            </article>
                        </div>
                    </div>
                    <div id="steps-panel" class="info-panel" role="tabpanel">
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
                                <p>Share our stickers, tag the shop, and submit your post.</p>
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
            <section class="rep-posts">
                <div class="container">
                    <h2 class="section-title">Fresh from the team</h2>
                    <div class="post-strip">
                        <figure class="rep-post">
                            <img class="post-image" src="images/post-1.jpg" alt="Sticker post by @silentbob">
                            <figcaption>
                                <i class="bi bi-instagram" aria-hidden="true"></i>
                                @silentbob
                            </figcaption>
                        </figure>
                        <figure class="rep-post">
                            <img class="post-image" src="images/post-2.jpg" alt="Sticker post by @shuttersclosed">
                            <figcaption>
                                <i class="bi bi-tiktok" aria-hidden="true"></i>
                                @shuttersclosed
                            </figcaption>
                        </figure>
                        <figure class="rep-post">
                            <img class="post-image" src="images/post-3.jpg" alt="Sticker post by @caitlinbree">
                            <figcaption>
                                <i class="bi bi-instagram" aria-hidden="true"></i>
                                @caitlinbree
                            </figcaption>
                        </figure>
                    </div>
                </div>
            </section>
            <section class="closing">
                <div class="container">
                    <div class="closing-band">
                        <h2>Ready to join the team?</h2>
                        <p>Applying takes about 2 minutes.</p>
                        <a class="button-link" href="apply-form.php">Apply to join</a>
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