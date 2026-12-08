<?php
    require_once __DIR__."/page.php";
    $homepage = new Page();
    $homepage->title = "Overview";
    $homepage->script = "overview.js";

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
                    <button type="button" class="tab" data-platform="Instagram">Instagram</button>
                    <button type="button" class="tab" data-platform="Facebook">Facebook</button>
                    <button type="button" class="tab" data-platform="TikTok">TikTok</button>
                    <button type="button" class="tab" data-platform="YouTube">YouTube</button>
                    <button type="button" class="tab" data-platform="Substack">Substack</button>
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