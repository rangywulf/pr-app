<?php
    require_once __DIR__."/page.php";
    class PostsPage extends Page {
        public $banner = "Reps get their points as soon as you approve a post.";
        public $heading = "";
        public function DisplayBanner() {
            echo '<p class="banner" role="note">'.$this->banner.'</p>';
        }

        public function Display() {
            $this->SendSecurityHeaders();
            $this->DisplayHeader();
            $this->DisplayMenu();
            echo '<main class="page-content">';
            echo $this->heading;
            $this->DisplayBanner();
            echo $this->content;
            echo '</main>';
            $this->DisplayFooter();
        }
    }

    $postspage = new PostsPage();
    $postspage->title = "Posts";
    $postspage->script = "posts.js";
    
    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";

    // Remove posts that were rejected more than 30 days ago
    require_once __DIR__."/../shared/clean-up-posts.php";
    cleanUpPosts($db, $shopId);

    // This shop's reps (each post card shows its rep's name)
    $repRows = fetchForShop($db, "SELECT reps.id, users.name, users.email, reps.status,
        reps.discount_code AS discountCode, reps.pr_code AS prCode
        FROM reps JOIN users ON reps.user_id = users.id
        WHERE reps.shop_id = ?", $shopId);

    // This shop's posts, shaped like the posts array in data.js
    $postRows = fetchForShop($db, "SELECT posts.id, posts.rep_id AS repId, posts.platform,
        posts.url, posts.status, DATE(posts.submitted_at) AS date,
        posts.detected_by AS source, posts.points,
        posts.promo_id AS promoId,
        posts.product_id AS productId,
        posts.screenshot_path AS screenshotPath,
        posts.rejection_reason AS rejectionReason,
        DATE(posts.reviewed_at) AS reviewedDate
        FROM posts JOIN reps ON posts.rep_id = reps.id
        WHERE reps.shop_id = ?", $shopId);

    // This shop's promos (for the Add post dropdown and the badge)
    $promoRows = fetchForShop($db, "SELECT promos.id, promos.name, promos.starts_on AS startDate,
        promos.ends_on AS endDate,
        promos.bonus_points AS bonusPoints
        FROM promos
        WHERE shop_id = ?
        ORDER BY startDate DESC", $shopId);

    
    // This shop's featured products (for the Add post dropdown and the table)
    $productRows = fetchForShop($db, "SELECT id, name
        FROM featured_products
        WHERE shop_id = ?
        ORDER BY name", $shopId);

    // Their points history (approving a post adds to it)
    $transactionRows = fetchForShop($db, "SELECT point_transactions.id,
        point_transactions.rep_id AS repId, point_transactions.post_id AS postId,
        point_transactions.amount, point_transactions.reason,
        DATE(point_transactions.created_at) AS date
        FROM point_transactions JOIN reps ON point_transactions.rep_id = reps.id
        WHERE reps.shop_id = ?", $shopId);

    // Hand the arrays to the page as JavaScript, in place of data.js
    $postspage->data = "const reps = ".json_encode($repRows, JSON_HEX_TAG).";
        const posts = ".json_encode($postRows, JSON_HEX_TAG).";
        const transactions = ".json_encode($transactionRows, JSON_HEX_TAG).";
        const promos = ".json_encode($promoRows, JSON_HEX_TAG).";
        const products = ".json_encode($productRows, JSON_HEX_TAG).";
        const socialAccounts = [];";

    $postspage->heading = '
    <!-- Page content: everything unique to Posts -->
    
        <!-- Page title and Add post button -->
        <header class="page-header">
            <div class="page-header-text">
                <h1>Posts</h1>
            </div>
            <div class="page-header-actions">
                <button type="button" class="button-link" id="add-post">Add post</button>
            </div>
        </header>
        ';

        $postspage->content = '
        <!-- Filter tabs -->
        <div class="tabs">
            <button type="button" class="tab active" data-status="pending">Pending <span class="tab-count"
                    id="pending-count"></span></button>
            <button type="button" class="tab" data-status="approved">Approved</button>
            <button type="button" class="tab" data-status="rejected">Rejected</button>
            <button type="button" class="tab" data-status="promo">Campaigns</button>
            <button type="button" class="tab" data-status="all">All</button>
        </div>

        <!-- Pending view: review bar and cards -->
        <section id="pending-view">
            <div class="review-bar">
                <p class="review-text" id="review-text"></p>
                <button type="button" class="button-link button-secondary" id="approve-all">Approve all</button>
            </div>
            <!-- Post cards, filled in by posts.js -->
            <div class="post-grid" id="posts-list">

            </div>
        </section>

        <!-- Posts table (Approved, Rejected, Campaigns, All), rows filled in by posts.js -->
        <div class="panel" id="posts-table-panel">
            <table class="data-table" id="posts-table">
                <thead>
                    <tr>
                        <th>Rep</th>
                        <th>Platform</th>
                        <th>Posted</th>
                        <th>Reviewed</th>
                        <th>Source</th>
                        <th>Promo</th>
                        <th>Product</th>
                        <th>Points</th>
                        <th class="status-col">Status</th>
                        <th><span class="sr-only">Remove</span></th>
                    </tr>
                </thead>
                <tbody id="posts-table-body"></tbody>
            </table>
        </div>

        <!-- Add post popup -->
        <dialog id="add-post-modal" class="modal">
            <form id="add-post-form">
                <h2>Add post</h2>
                <div class="form-field">
                    <label for="new-post-rep">Rep</label>
                    <select id="new-post-rep" required>
                        <option value="">Choose a rep</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="new-post-platform">Platform</label>
                    <select id="new-post-platform" required>
                        <option value="">Choose a platform</option>
                        <option value="Instagram">Instagram</option>
                        <option value="Facebook">Facebook</option>
                        <option value="TikTok">TikTok</option>
                        <option value="YouTube">YouTube</option>
                        <option value="Substack">Substack</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="new-post-promo">Promo (optional)</label>
                    <select id="new-post-promo">
                        <option value="">No promo</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="new-post-product">Product (optional)</label>
                    <select id="new-post-product">
                        <option value="">No product</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="new-post-link">Post link</label>
                    <input type="url" id="new-post-link" placeholder="https://" pattern="https://.*"
                        title="Link must start with https://" required>
                </div>
                <div class="form-field">
                    <label for="new-post-date">Date posted</label>
                    <input type="date" id="new-post-date" required>
                </div>
                <div class="form-field">
                    <label for="new-post-points">Points</label>
                    <input type="number" id="new-post-points" value="10" min="1" required>
                </div>
                <div class="modal-actions">
                    <button type="button" id="cancel-add-post" class="button-link button-secondary">Cancel</button>
                    <button type="submit" class="button-link">Save post</button>
                </div>
            </form>
        </dialog>

        <!-- Approve all confirm box (the title is filled in by posts.js) -->
        <dialog id="confirm-modal" class="modal">
            <h2 id="confirm-title"></h2>
            <p>Each rep gets their points right away</p>
            <div class="modal-actions">
                <button type="button" id="confirm-cancel" class="button-link button-secondary">Cancel</button>
                <button type="button" id="confirm-approve" class="button-link">Approve</button>
            </div>
        </dialog>

        <!-- Remove post confirm box (title and note filled in by posts.js) -->
        <dialog id="remove-modal" class="modal">
            <h2 id="remove-title">Remove this post?</h2>
            <p id="remove-note"></p>
            <div class="modal-actions">
                <button type="button" id="remove-cancel" class="button-link button-secondary">Cancel</button>
                <button type="button" id="remove-confirm" class="button-link">Remove</button>
            </div>
        </dialog>

        <!-- Reject post box. The owner has to pick a reason -->
        <dialog id="reject-modal" class="modal">
            <form id="reject-form">
                <h2>Reject this post?</h2>
                <p id="reject-note"></p>
                <div class="form-field">
                    <label for="reject-reason">Reason</label>
                    <select id="reject-reason" required>
                        <option value="">Choose a reason</option>
                        <option value="The shop wasn\'t tagged">The shop wasn\'t tagged</option>
                        <option value="The link doesn\'t work">The link doesn\'t work</option>
                        <option value="The post can\'t be seen without a screenshot">The post can\'t be seen without a screenshot</option>
                        <option value="It doesn\'t follow the team rules">It doesn\'t follow the team rules</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-field hidden" id="reject-other-field">
                    <label for="reject-other">Tell them why</label>
                    <input type="text" id="reject-other" maxlength="255">
                </div>
                <div class="modal-actions">
                    <button type="button" id="reject-cancel" class="button-link button-secondary">Cancel</button>
                    <button type="submit" class="button-link">Reject post</button>
                </div>
            </form>
        </dialog>

        <!-- Toast message in the corner -->
        <div id="toast" class="toast hidden" role="status"></div>
    
    ';
    $postspage->Display();
?>