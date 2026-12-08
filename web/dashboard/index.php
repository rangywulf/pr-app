<?php
    require_once __DIR__."/page.php";
    $homepage = new Page();
    $homepage->title = "Overview";
    $homepage->script = "overview.js";

    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";

    // This shop's reps
    $repRows = fetchForShop($db, "SELECT reps.id, users.name, users.email, reps.status,
        reps.discount_code AS discountCode, reps.pr_code AS prCode
        FROM reps JOIN users ON reps.user_id = users.id
        WHERE reps.shop_id = ?", $shopId);

    // Their posts
    $postRows = fetchForShop($db, "SELECT posts.id, posts.rep_id AS repId, posts.platform,
        posts.url, posts.status, DATE(posts.submitted_at) AS date,
        posts.detected_by AS source, posts.points,
        DATE(posts.reviewed_at) AS reviewedDate
        FROM posts JOIN reps ON posts.rep_id = reps.id
        WHERE reps.shop_id = ?", $shopId);

    // Their points history
    $transactionRows = fetchForShop($db, "SELECT point_transactions.id,
        point_transactions.rep_id AS repId, point_transactions.post_id AS postId,
        point_transactions.amount, point_transactions.reason,
        DATE(point_transactions.created_at) AS date
        FROM point_transactions JOIN reps ON point_transactions.rep_id = reps.id
        WHERE reps.shop_id = ?", $shopId);

    // This shop's rewards (for reward names in the Redemption requests list)
    $rewardRows = fetchForShop($db, "SELECT id, name, type, point_cost AS pointCost,
        shopify_product_id AS shopifyProductId
        FROM rewards WHERE shop_id = ?", $shopId);

    // This shop's redemptions
    $redemptionRows = fetchForShop($db, "SELECT redemption_requests.id,
        redemption_requests.rep_id AS repId, redemption_requests.reward_id AS rewardId,
        redemption_requests.points, redemption_requests.source, redemption_requests.note,
        redemption_requests.status, DATE(redemption_requests.requested_at) AS date,
        DATE(redemption_requests.reviewed_at) AS reviewedDate
        FROM redemption_requests JOIN reps ON redemption_requests.rep_id = reps.id
        WHERE reps.shop_id = ?", $shopId);

    // Hand the arrays to the page as JavaScript, in place of data.js
    $homepage->data = "const reps = ".json_encode($repRows, JSON_HEX_TAG).";
        const posts = ".json_encode($postRows, JSON_HEX_TAG).";
        const transactions = ".json_encode($transactionRows, JSON_HEX_TAG).";
        const rewards = ".json_encode($rewardRows, JSON_HEX_TAG).";
        const redemptionRequests = ".json_encode($redemptionRows, JSON_HEX_TAG).";
        const socialAccounts = [];";

    $homepage->content = '
    <!-- Page content: everything unique to Overview -->
    <main class="page-content">
        <!-- Page title, with the greeting filled in by overview.js -->
        <header class="page-header">
            <div class="page-header-text">
                <p class="greeting" id="greeting"></p>
                <h1>Overview</h1>
                <p class="page-subtitle">Last 30 days</p>
            </div>
            <a href="posts.php" class="button-link">Review posts</a>
        </header>

        <!-- Metric cards: numbers filled in by overview.js using each id -->
        <section class="metric-grid" aria-label="Key metrics">
            <article class="metric-card">
                <p class="metric-label">Active reps</p>
                <p class="metric-value" id="metric-active-reps">0</p>
            </article>
            <article class="metric-card">
                <p class="metric-label">Approved posts</p>
                <p class="metric-value" id="metric-posts">0</p>
            </article>
            <article class="metric-card">
                <p class="metric-label">Sales from codes</p>
                <p class="metric-value" id="metric-sales">$0</p>
            </article>
            <article class="metric-card">
                <p class="metric-label">Posts to review</p>
                <p class="metric-value" id="metric-review">0</p>
            </article>
            <article class="metric-card">
                <p class="metric-label">Redemptions to review</p>
                <p class="metric-value" id="metric-redemptions">0</p>
            </article>
        </section>

        <!-- Chart and Needs review, side by side -->
        <section class="overview-row">
            <section class="panel chart-panel">
                <h2 class="panel-title">Approved posts over time</h2>
                <p class="panel-subtitle">Last 30 days</p>
                <div class="tabs" id="chart-tabs">
                    <button type="button" class="tab active" data-platform="all">All</button>
                    <button type="button" class="tab" data-platform="instagram">Instagram</button>
                    <button type="button" class="tab" data-platform="facebook">Facebook</button>
                    <button type="button" class="tab" data-platform="tiktok">TikTok</button>
                    <button type="button" class="tab" data-platform="youtube">YouTube</button>
                    <button type="button" class="tab" data-platform="threads">Threads</button>
                    <button type="button" class="tab" data-platform="substack">Substack</button>
                </div>
                <div class="chart-box">
                    <canvas id="posts-chart" role="img" aria-label="Approved posts over time chart"></canvas>
                </div>
            </section>
            <section class="panel review-panel">
                <h2 class="panel-title">Needs review</h2>
                <!-- Pending posts list, filled in by overview.js -->
                <ul id="review-list" class="review-list">

                </ul>
                <a href="posts.php" class="review-all">Review all posts &rarr;</a>
            </section>
        </section>

        <!-- Top reps and Redemption Requests -->
        <section class="overview-row">
            <!-- Top reps table: rows filled in by overview.js -->
            <section class="panel top-reps-panel">
                <h2 class="panel-title">Top reps</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Rep</th>
                            <th scope="col">Posts</th>
                            <th scope="col">Points</th>
                            <th scope="col">Sales</th>
                        </tr>
                    </thead>
                    <tbody id="top-reps-body">

                    </tbody>
                </table>
            </section>
            <section class="panel review-panel">
                <h2 class="panel-title">Redemption requests</h2>
                <!-- Pending redemption requests, filled in by overview.js -->
                <ul id="redemption-list" class="review-list">

                </ul>
                <a href="redeem.php" class="review-all">Review all requests &rarr;</a>
            </section>
        </section>
        
    </main>
    ';

    $homepage->Display();
?>