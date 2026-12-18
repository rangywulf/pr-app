<?php
    require_once __DIR__."/page.php";
    $redeempage = new Page();
    $redeempage->title = "Redeem";
    $redeempage->script = "redeem.js";
    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";

    // This shop's reps (cards show each rep's name)
    $repRows = fetchForShop($db, "SELECT reps.id, users.name, users.email, reps.status,
        reps.discount_code AS discountCode, reps.pr_code AS prCode
        FROM reps JOIN users ON reps.user_id = users.id
        WHERE reps.shop_id = ?", $shopId);

    // Their points history (balances are added up from this)
    $transactionRows = fetchForShop($db, "SELECT point_transactions.id,
        point_transactions.rep_id AS repId, point_transactions.post_id AS postId,
        point_transactions.amount, point_transactions.reason,
        DATE(point_transactions.created_at) AS date
        FROM point_transactions JOIN reps ON point_transactions.rep_id = reps.id
        WHERE reps.shop_id = ?", $shopId);

    // This shop's rewards, shaped like the rewards array in data.js
    // (hidden ones are included so old redemptions still show their name; redeem.js leaves them out of the dropdown)
    $rewardRows = fetchForShop($db, "SELECT id, name, type, point_cost AS pointCost,
        shopify_product_id AS shopifyProductId, is_active AS isActive
        FROM rewards WHERE shop_id = ? ORDER BY sort_order, id", $shopId);

    // This shop's redemptions, shaped like the redemptionRequests array in data.js
    $redemptionRows = fetchForShop($db, "SELECT redemption_requests.id,
        redemption_requests.rep_id AS repId, redemption_requests.reward_id AS rewardId,
        redemption_requests.points, redemption_requests.source, redemption_requests.note,
        redemption_requests.status, DATE(redemption_requests.requested_at) AS date,
        DATE(redemption_requests.reviewed_at) AS reviewedDate
        FROM redemption_requests JOIN reps ON redemption_requests.rep_id = reps.id
        WHERE reps.shop_id = ?", $shopId);

    // Hand the arrays to the page as JavaScript, in place of data.js
    $redeempage->data = "const reps = ".json_encode($repRows, JSON_HEX_TAG).";
        const transactions = ".json_encode($transactionRows, JSON_HEX_TAG).";
        const rewards = ".json_encode($rewardRows, JSON_HEX_TAG).";
        const redemptionRequests = ".json_encode($redemptionRows, JSON_HEX_TAG).";
        const posts = [];
        const socialAccounts = [];";

    $redeempage->content = '
    <!-- Page content: Everything unique to Redeem -->
    <main class="page-content">
        <!-- Page title and Redeem points button -->
        <header class="page-header">
            <div class="page-header-text">
                <h1>Redeem</h1>
            </div>
            <div class="page-header-actions">
                <button type="button" class="button-link" id="redeem-points">Redeem points</button>
            </div>
         </header>
        
        <!-- Filter tabs -->
        <div class="tabs">
            <button type="button" class="tab active" data-status="pending">Pending <span class="tab-count" id="pending-count"></span></button>
            <button type="button" class="tab" data-status="approved">Approved</button>
            <button type="button" class="tab" data-status="rejected">Rejected</button>
            <button type="button" class="tab" data-status="all">All</button>
        </div>

        <!-- Pending view: Review bar and request cards -->
        <section id="pending-view">
            <div class="review-bar">
                <p class="review-text" id="review-text"></p>
            </div>

            <!-- Request cards, filled in by redeem.js -->
            <div class="post-grid" id="redemption-cards"></div>
        </section>

        <!-- Redemptions table(Approved, Rejected, All), rows filled in by redeem.js -->
        <div class="panel" id="redemption-table-panel">
            <table class="data-table" id="redemption-table">
                <thead>
                    <tr>
                        <th>Rep</th>
                        <th>Reward</th>
                        <th>Points</th>
                        <th>Requested</th>
                        <th>Reviewed</th>
                        <th>Source</th>
                        <th class="status-col">Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="redemption-table-body"></tbody>
            </table>
        </div>

        <!-- Redeem points popup -->
        <dialog id="redeem-modal" class="modal">
            <form id="redeem-form">
                <h2>Redeem points</h2>
                <div class="form-field">
                    <label for="redeem-rep">Rep</label>
                    <select id="redeem-rep" required>
                        <option value="">Choose a rep</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="redeem-reward">Reward</label>
                    <select id="redeem-reward" required>
                        <option value="">Choose a reward</option>
                    </select>
                </div>

                <!-- Custom fields, only shown when Custom is picked -->
                <div id="custom-fields" hidden>
                    <div class="form-field">
                        <label for="custom-points">Points</label>
                        <input type="number" id="custom-points" min="1">
                    </div>
                    <div class="form-field">
                        <label for="custom-note">Reward description</label>
                        <input type="text" id="custom-note" placeholder="Free sticker added to order">
                    </div>
                </div>

                <!-- The note telling the rep how to claim the reward (optional) -->
                <div class="form-field">
                    <label for="redeem-claim-note">How to claim it (optional)</label>
                    <input type="text" id="redeem-claim-note" maxlength="255">
                    <p class="panel-stat-label">If you leave this blank, the rep sees "Contact the shop to claim your reward."</p>
                </div>
                <div class="modal-actions">
                    <div class="form-messages">
                        <p class="panel-stat-label" id="redeem-available"></p>
                        <p class="form-error" id="redeem-error"></p>
                    </div>
                    
                    <button type="button" id="cancel-redeem" class="button-link button-secondary">Cancel</button>
                    <button type="submit" class="button-link">Redeem</button> 
                </div>
            </form>
        </dialog>

        <!-- Confirm popup for Refund (text filled in by redeem.js) -->
        <dialog id="confirm-modal" class="modal">
            <h2 id="confirm-title"></h2>
            <p id="confirm-text"></p>
            <div class="modal-actions">
                <button type="button" id="confirm-cancel" class="button-link button-secondary">Cancel</button>
                <button type="button" id="confirm-ok" class="button-link"></button>
            </div>
        </dialog>

        <!-- Approve request popup. The note telling the rep how to claim the reward is optional (title and text filled in by redeem.js) -->
        <dialog id="approve-modal" class="modal">
            <form id="approve-form">
                <h2 id="approve-title"></h2>
                <p id="approve-text"></p>
                <div class="form-field">
                    <label for="claim-note">How to claim it (optional)</label>
                    <input type="text" id="claim-note" maxlength="255">
                    <p class="panel-stat-label">If you leave this blank, the rep sees "Contact the shop to claim your reward."</p>
                </div>
                <div class="modal-actions">
                    <button type="button" id="approve-cancel" class="button-link button-secondary">Cancel</button>
                    <button type="submit" class="button-link">Approve</button>
                </div>
            </form>
        </dialog>
        
        <!-- Reject request popup. The owner has to write a reason (title and note filled in by redeem.js) -->
        <dialog id="reject-modal" class="modal">
            <form id="reject-form">
                <h2 id="reject-title"></h2>
                <p id="reject-note"></p>
                <div class="form-field">
                    <label for="reject-reason">Reason</label>
                    <input type="text" id="reject-reason" maxlength="255" required>
                </div>
                <div class="modal-actions">
                    <button type="button" id="reject-cancel" class="button-link button-secondary">Cancel</button>
                    <button type="submit" class="button-link">Reject request</button>
                </div>
            </form>
        </dialog>

        <!-- Toast message in the corner -->
        <div id="toast" class="toast hidden" role="status"></div>
     </main>
     ';
    $redeempage->Display();
?>