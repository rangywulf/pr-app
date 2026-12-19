<?php
    // Open this visitor's session, so the header knows if they're logged in.
    // This has to come before any HTML
    session_start();
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Shiver: rewards for your shop's PR reps</title>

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
        <link href="css/landing.css" rel="stylesheet" />
        
    </head>
    <body>
        <?php require __DIR__."/../shared/shiver-header.php"; ?>
        <main>
            <section class="hero">
                <div class="container hero-row">
                    <div class="hero-text">
                        <p class="eyebrow">PR rewards for small shops</p>
                        <h1>Every post earns its bite.</h1>
                        <p class="hero-subtitle">Shiver finds your reps' posts, tracks their points, and turns them into rewards, so your PR team runs itself.</p>
                        <div class="hero-buttons">
                            <a href="signup.html" class="button-link">Start a PR team</a>
                            <a href="#reps" class="button-link button-secondary">I'm a rep</a>
                        </div>
                    </div>
                    <img src="images/dashboard-preview.png" alt="The Shiver dashboard, showing reps, posts, and points" class="hero-image">
                </div>
            </section>
            <section id="how" class="how-it-works">
                <div class="container">
                    <h2 class="section-title">How it works</h2>
                    <p class="section-subtitle">Three steps, no spreadsheets.</p>
                    <div class="steps">
                        <article class="step-card">
                            <span class="step-number" aria-hidden="true">1</span>
                            <h3>A rep posts</h3>
                            <p>They tag your shop and use your hashtag on Instagram, Facebook, TikTok, YouTube, or Substack.</p>
                        </article>
                        <article class="step-card">
                            <span class="step-number" aria-hidden="true">2</span>
                            <h3>Shiver finds it</h3>
                            <p>Instagram and Facebook posts are found for you. Other links are submitted by the rep. You approve with one click.</p>
                        </article>
                        <article class="step-card">
                            <span class="step-number" aria-hidden="true">3</span>
                            <h3>The rep redeems</h3>
                            <p>Points add up, and reps trade them for store credit, products, or cash.</p>
                        </article>
                    </div>
                </div>
            </section>
            <section class="audiences">
                <div class="container audience-grid">
                    <article id="shops" class="audience-card audience-shops">
                        <p class="eyebrow">For shop owners</p>
                        <h2>Your PR team, swimming in sync.</h2>
                        <ul class="check-list">
                            <li>
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                Review and approve posts in one place
                            </li>
                            <li>
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                See every rep's points, codes, and sales
                            </li>
                            <li>
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                Bring new reps in with one shareable link
                            </li>
                        </ul>
                        <a href="signup.html" class="button-link button-light">Start a PR team</a>
                    </article>
                    <article id="reps" class="audience-card audience-reps">
                        <p class="eyebrow">For PR reps</p>
                        <h2>Every post earns its bite.</h2>
                        <ul class="check-list">
                            <li>
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                One login for every shop you rep for
                            </li>
                            <li>
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                Your points, codes, and history in one place
                            </li>
                            <li>
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                Redeem points for rewards you pick
                            </li>
                        </ul>
                        <p class="join-note">Want to join a shop's team? Ask the shop for its Shiver join link.</p>
                    </article>
                </div>
            </section>
            <section class="features">
                <div class="container">
                    <h2 class="section-title">Built for small shops</h2>
                    <div class="feature-grid">
                        <article class="feature">
                            <i class="bi bi-search feature-icon" aria-hidden="true"></i>
                            <h3>Auto-detect</h3>
                            <p>Tagged Instagram and Facebook posts show up on their own.</p>
                        </article>
                        <article class="feature">
                            <i class="bi bi-tag feature-icon" aria-hidden="true"></i>
                            <h3>Codes made for you</h3>
                            <p>Every rep gets a PR code for followers and a personal discount code.</p>
                        </article>
                        <article class="feature">
                            <i class="bi bi-gift feature-icon" aria-hidden="true"></i>
                            <h3>Rewards your way</h3>
                            <p>Offer store credit, products, bundles, or cash.</p>
                        </article>
                        <article class="feature">
                            <i class="bi bi-bag feature-icon" aria-hidden="true"></i>
                            <h3>Works with Shopify</h3>
                            <p>Use it on its own, or right inside your Shopify admin.</p>
                        </article>
                    </div>
                </div>
            </section>
            <section class="closing">
                <div class="container">
                    <div class="closing-band">
                        <h2>Ready to build your PR team?</h2>
                        <p>Set up your shop and send your first join link today.</p>
                        <a href="signup.html" class="button-link button-light">Start a PR team</a>
                    </div>
                </div>
            </section>
        </main>
        <?php require __DIR__."/../shared/shiver-footer.php"; ?>
    </body>
</html>