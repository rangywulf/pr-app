<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Welcome to the Hippie Goth Stickers PR Team</title>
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
        <link href="css/onboarding.css" rel="stylesheet" />

        <!-- js scripts -->
        <script src="js/onboarding.js" defer></script>

    </head>
    <body>
        <?php require __DIR__."/../shared/shop-header.php"; ?>
        <main>
            <!-- Welcome Hero -->
             <section class="welcome-hero">
                <div class="container welcome-content">
                    <p class="eyebrow">You're approved!</p>
                    <h1>Welcome to the team, Sam!</h1>
                    <p class="hero-subtitle">welcome to the team...blah blah blah</p>
                    <blockquote class="owner-welcome">
                        <p>short owner welcome note (your words)</p>
                        <cite>Owner name and shop name</cite>
                    </blockquote>
                </div>
             </section>
             <!-- Referral code -->
              <section class="referral">
                <div class="container referral-card">
                    <h2 class="section-title">Your referral code</h2>
                    <p class="referral-note">Share it with friends who want to join the team. You earn bonus points when they are approved.</p>
                    <div class="code-row">
                        <span id="referral-code">SAM-HGS</span>
                        <button class="copy-button" type="button">
                            <i class="bi bi-clipboard"></i>
                            Copy
                        </button>
                    </div>
                </div>
              </section>
              <!-- First steps -->
                <section class="first-steps">
                    <div class="container">
                        <h2 class="section-title">Your first steps</h2>
                        <ol class="checklist">
                            <li class="checklist-item">
                                <i class="bi bi-heart checklist-icon"></i>
                                <div class="checklist-text">
                                    <h3>Follow the shop</h3>
                                    <p>follow us on all our platforms</p>
                                    <ul class="platform-links">
                                        <li>
                                            <a href="https://instagram.com/hippiegothstickers" target="_blank" rel="noopener">
                                                <i class="bi bi-instagram"></i>
                                                @hippiegothstickers
                                            </a>
                                        </li>
                                        <li>
                                            <a href="https://tiktok.com/@hippiegothstickers" target="_blank" rel="noopener">
                                                <i class="bi bi-tiktok"></i>
                                                @hippiegothstickers
                                            </a>
                                        </li>
                                        <li>
                                            <a href="https://youtube.com/@hippiegothstickers" target="_blank" rel="noopener">
                                                <i class="bi bi-youtube"></i>
                                                @hippiegothstickers
                                            </a>
                                        </li>
                                        <li>
                                            <a href="https://facebook.com/hippiegothstickers" target="_blank" rel="noopener">
                                                <i class="bi bi-facebook"></i>
                                                @hippiegothstickers
                                            </a>
                                        </li>
                                        <li>
                                            <a href="https://threads.net/@hippiegothstickers" target="_blank" rel="noopener">
                                                <i class="bi bi-threads"></i>
                                                @hippiegothstickers
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                            <li class="checklist-item">
                                <i class="bi bi-book checklist-icon"></i>
                                <div class="checklist-text">
                                    <h3>Read the rules</h3>
                                    <p>what the rules cover...blah blah blah</p>
                                    <a class="step-link" href="rules.php?from=onboarding">Read the rules<i class="bi bi-arrow-right"></i></a>
                                </div>
                            </li>
                            <li class="checklist-item">
                                <i class="bi bi-camera checklist-icon"></i>
                                <div class="checklist-text">
                                    <h3>Post and tag</h3>
                                    <p>Tag @hippiegothstickers and use our hashtags in every post.</p>
                                    <ul class="hashtag-list">
                                        <li>#hippiegothstickers</li>
                                        <li>#thgprteam</li>
                                    </ul>
                                </div>
                            </li>
                            <li class="checklist-item">
                                <i class="bi bi-people checklist-icon"></i>
                                <div class="checklist-text">
                                    <h3>Join our community</h3>
                                    <p>where the team chats, shares ideas, and hears news first</p>
                                    <a class="step-link" href="https://discord.gg/your-invite" target="_blank" rel="noopener"><i class="bi bi-discord"></i>Join our Discord</a>
                                </div>
                            </li>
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
                                <tr>
                                    <td>Post and tag the shop</td>
                                    <td>10 points</td>
                                </tr>
                                <tr>
                                    <td>Refer a friend who gets approved</td>
                                    <td>25 points</td>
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
                <section class="closing">
                    <div class="container">
                        <div class="closing-band">
                            <h2>Ready for your first post?</h2>
                            <p>Your portal is where you submit posts and track your points</p>
                            <a class="button-link" href="../portal/home.php">Go to your portal<i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </section>
        </main>
        <?php require __DIR__."/../shared/shop-footer.php"; ?>
    </body>
</html>