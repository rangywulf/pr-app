<?php
    require_once __DIR__."/page.php";
    $repspage = new Page();
    $repspage->title = "Reps";
    $repspage->script = "reps.js";

    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";

    // This shop's reps, shaped like the reps array in data.js
    $repRows = fetchForShop($db, "SELECT reps.id, users.name, users.email, reps.status,
        reps.discount_code AS discountCode, reps.pr_code AS prCode
        FROM reps JOIN users ON reps.user_id = users.id
        WHERE reps.shop_id = ?", $shopId);

    // Their social accounts (accounts belong to a user, so match them to the rep through user_id)
    $accountRows = fetchForShop($db, "SELECT social_accounts.id, reps.id AS repId,
        social_accounts.platform, social_accounts.handle,
        COALESCE(social_accounts.profile_url, '') AS url
        FROM social_accounts JOIN reps ON reps.user_id = social_accounts.user_id
        WHERE reps.shop_id = ?", $shopId);

    // Their posts
    $postRows = fetchForShop($db, "SELECT posts.id, posts.rep_id AS repId, posts.platform,
        posts.url, posts.status, DATE(posts.submitted_at) AS date
        FROM posts JOIN reps ON posts.rep_id = reps.id
        WHERE reps.shop_id = ?", $shopId);

    // Their points history (earned and redeemed)
    $transactionRows = fetchForShop($db, "SELECT point_transactions.id,
        point_transactions.rep_id AS repId, point_transactions.post_id AS postId,
        point_transactions.amount, point_transactions.reason,
        DATE(point_transactions.created_at) AS date
        FROM point_transactions JOIN reps ON point_transactions.rep_id = reps.id
        WHERE reps.shop_id = ?", $shopId);

    // Hand all 4 arrays to the page as JavaScript, in place of data.js
    $repspage->data = "const reps = ".json_encode($repRows, JSON_HEX_TAG).";
        const socialAccounts = ".json_encode($accountRows, JSON_HEX_TAG).";
        const posts = ".json_encode($postRows, JSON_HEX_TAG).";
        const transactions = ".json_encode($transactionRows, JSON_HEX_TAG).";";

    // Search box (form sends ?search=...). Checked like apply.php:
    // only plain text, trimmed, max 100 characters, prepared statement, every value escaped
    $search = $_GET['search'] ?? '';
    if (!is_string($search)) {
        // Someone sent ?search[]=... (an array) to try to crash the page
        $search = '';
    }
    $search = mb_substr(trim($search), 0, 100);
    $results = '';
    if ($search !== '') {
        // Only this shop's reps (before, every shop's reps showed up)
        $query = "SELECT users.name, users.email, reps.pr_code
            FROM reps JOIN users ON reps.user_id = users.id
            WHERE reps.shop_id = ? AND users.name LIKE ?
            ORDER BY users.name";
        $stmt = $db->prepare($query);
        // % and _ are LIKE wildcards, so put a \ in front of them to search for the actual characters
        $like = "%".addcslashes($search, "%_\\")."%";
        $stmt->bind_param('is', $shopId, $like);
        $stmt->execute();
        $rows = $stmt->get_result();
        $results.='<div class="panel">';
        $results.='<h2>Search results for "'.htmlspecialchars($search).'"</h2>';
        if ($rows->num_rows === 0) {
            $results.='<p>No reps found.</p>';
        } else {
            $results.='<table class="data-table">';
            $results.='<tr><th>Rep</th><th>Email</th><th>PR code</th></tr>';
            while ($row = $rows->fetch_assoc()) {
                $results.='<tr>';
                $results.='<td>'.htmlspecialchars($row['name']).'</td>';
                $results.='<td>'.htmlspecialchars($row['email']).'</td>';
                $results.='<td>'.htmlspecialchars($row['pr_code']).'</td>';
                $results.='</tr>';
            }
            $results.='</table>';
        }
        $results.='</div>';
    }

    $repspage->content = '
    <!-- Page content: everything unique to Reps -->
    <main class="page-content">
        <!-- Page title, rep count (filled in by reps.js), and Add rep button -->
        <header class="page-header">
            <div class="page-header-text">
                <h1>Reps</h1>
                <p class="page-subtitle" id="rep-count"></p>
            </div>
            <div class="page-header-actions">
                <button type="button" class="button-link" id="add-rep">Add rep</button>
            </div>
        </header>

        <!-- Filter tabs -->
        <div class="tabs">
            <button type="button" class="tab active" data-status="all">All</button>
            <button type="button" class="tab" data-status="active">Active</button>
            <button type="button" class="tab" data-status="paused">Paused</button>
            <button type="button" class="tab" data-status="inactive">Inactive</button>
            <button type="button" class="tab" data-status="invited">Invited</button>
        </div>

        <!-- Search and sort -->
        <form class="toolbar" method="get" action="reps.php">
            <input type="search" id="rep-search" class="search-input" name="search" placeholder="Search reps"
                aria-label="Search reps" maxlength="100">
            <select id="rep-sort" class="sort-select" aria-label="Sort reps">
                <option value="name">Sort: Name (A to Z)</option>
                <option value="points">Sort: Most points</option>
            </select>
        </form>
        '.$results.'

        <!-- Reps table, rows filled in by reps.js -->
        <div class="panel">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rep</th>
                        <th>Discount code</th>
                        <th>PR code</th>
                        <th>Points</th>
                        <th>Sales</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="reps-table-body">

                </tbody>
            </table>
        </div>

        <!-- Side panel with details for one rep, filled in by reps.js when a row is clicked -->
        <aside class="side-panel" id="rep-panel" aria-label="Rep details">
            <div class="side-panel-header">
                <h2 id="panel-rep-name"></h2>
                <button type="button" class="close-button" id="panel-close" aria-label="Close panel">&#10005;</button>
            </div>
            <a class="panel-email" id="panel-rep-email"></a>

            <!-- Change the rep status (Invited shows for reps who have not set up their account yet) -->
            <div class="form-field panel-status">
                <label for="panel-status-select">Status</label>
                <select id="panel-status-select">
                    <option value="invited" disabled>Invited</option>
                    <option value="active">Active</option>
                    <option value="paused">Paused</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <!-- Emails a new invite code (only shows for Invited reps) -->
            <button type="button" class="button-link button-secondary hidden" id="send-new-code">Send new code</button>

            <div class="panel-codes">
                <div>
                    <p class="panel-stat-label">Discount code</p>
                    <span class="code" id="panel-discount-code"></span>
                </div>
                <div>
                    <p class="panel-stat-label">PR code</p>
                    <span class="code" id="panel-pr-code"></span>
                </div>
            </div>
            <section class="panel-card">
                <h3 class="panel-section-title">Social media</h3>
                <ul class="panel-list" id="panel-accounts">

                </ul>
            </section>
            <div class="panel-stats panel-card">
                <div class="panel-stat">
                    <p class="panel-stat-label">Balance</p>
                    <p class="panel-stat-value" id="panel-balance"></p>
                </div>
                <div class="panel-stat">
                    <p class="panel-stat-label">Posts</p>
                    <p class="panel-stat-value" id="panel-posts"></p>
                </div>
                <div class="panel-stat">
                    <p class="panel-stat-label">Redeemed</p>
                    <p class="panel-stat-value" id="panel-redeemed"></p>
                </div>
            </div>
            <section class="panel-card">
                <h3 class="panel-section-title">History</h3>
                <ul class="panel-list" id="panel-history">

                </ul>
            </section>

            <!-- Opens the Bonus points popup (only shows for Active reps) -->
            <button type="button" class="button-link" id="give-bonus">Give bonus points</button>
            
            <!-- Permanently deletes the rep (opens a confirm popup first) -->
            <button type="button" class="button-link button-secondary" id="remove-rep">Remove rep</button>
        </aside>

        <!-- Add rep popup -->
        <dialog id="add-rep-modal" class="modal">
            <form id="add-rep-form">
                <h2>Add rep</h2>
                <div class="form-field">
                    <label for="new-rep-name">Name</label>
                    <input type="text" id="new-rep-name" required>
                </div>
                <div class="form-field">
                    <label for="new-rep-email">Email</label>
                    <input type="email" id="new-rep-email" required>
                </div>
                <div class="modal-actions">
                    <button type="button" id="cancel-add-rep" class="button-link button-secondary">Cancel</button>
                    <button type="submit" class="button-link" id="save-new-rep">Save rep</button>
                </div>
            </form>
        </dialog>

        <!-- Invite popup after Add rep or Send new code (the words are filled in by reps.js) -->
        <dialog id="invite-modal" class="modal">
            <h2 id="invite-title"></h2>
            <div class="panel-card post-footer" id="invite-code-box">
                <span class="code panel-stat-value" id="invite-code"></span>
                <button type="button" class="button-link button-secondary" id="copy-invite-code">Copy</button>
            </div>
            <p id="invite-text"></p>
            <p id="invite-email-text"></p>
            <div class="modal-actions">
                <button type="button" id="invite-done" class="button-link">Done</button>
            </div>
        </dialog>
        
        <!-- Bonus points popup (the title is filled in by reps.js) -->
        <dialog id="bonus-modal" class="modal">
            <form id="bonus-form">
                <h2 id="bonus-title">Give bonus points</h2>
                <div class="form-field">
                    <label for="bonus-points">Points</label>
                    <input type="number" id="bonus-points" min="1" max="1000" required>
                </div>
                <div class="form-field">
                    <label for="bonus-reason">Reason</label>
                    <input type="text" id="bonus-reason" maxlength="100" placeholder="Great unboxing reel" required>
                </div>
                <div class="modal-actions">
                    <button type="button" id="cancel-bonus" class="button-link button-secondary">Cancel</button>
                    <button type="submit" class="button-link">Give points</button>
                </div>
            </form>
        </dialog>

        <!-- Remove rep confirm popup (the title is filled in by reps.js) -->
        <dialog id="remove-rep-modal" class="modal">
            <h2 id="remove-rep-title"></h2>
            <p>This permanently deletes them, their posts, and their points history. It cannot be undone.</p>
            <div class="modal-actions">
                <button type="button" id="cancel-remove-rep" class="button-link button-secondary">Cancel</button>
                <button type="button" id="confirm-remove-rep" class="button-link">Remove</button>
            </div>
        </dialog>

        <!-- Toast message in the corner -->
        <div id="toast" class="toast hidden" role="status"></div>
    </main>
    ';
    $repspage->Display();
?>