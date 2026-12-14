<?php
    require_once __DIR__."/page.php";
    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";

    // Make MySQL problems throw an exception so the catch can roll everything back
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $applicationspage = new Page();
    $applicationspage->title = "Applications";
    $applicationspage->script = "applications.js";

    // Adds "active" to the tab that matches the open tab (same idea as navClass)
    function tabClass($tabStatus, $status) {
        if ($tabStatus === $status) {
            return "tab active";
        }
        return "tab";
    }

    // Builds the profile link for a social handle (Facebook is already a full link)
    function socialUrl($platform, $handle) {
        // rawurlencode keeps a handle like "me/../x" or "me?y" from changing where the link goes
        $name = rawurlencode(ltrim($handle, "@"));
        if ($platform === "instagram") {
            return "https://www.instagram.com/".$name;
        } elseif ($platform === "tiktok") {
            return "https://www.tiktok.com/@".$name;
        } elseif ($platform === "youtube") {
            return "https://www.youtube.com/@".$name;
        } elseif ($platform === "threads") {
            return "https://www.threads.net/@".$name;
        }
        // Facebook: the applicant typed the whole link, so only allow real web links
        // (blocks things like "javascript:..." that would run code when clicked)
        if (preg_match("#^https?://#i", $handle)) {
            return $handle;
        }
        return "#";
    }

    // Approve or Reject was clicked
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // The id must be a whole number above 0 (an array or text becomes false)
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));
        // The action must be one of the two buttons (this value also goes into the redirect address)
        $action = $_POST['action'] ?? '';
        $allowedActions = array("approved", "rejected");
        if ($id === false || !is_string($action) || !in_array($action, $allowedActions, true)) {
            header("Location: applications.php?done=error");
            exit;
        }

        if ($action === "rejected") {
            // Reject: only the status changes (only this shop's pending applications)
            try {
                $stmt = $db->prepare("UPDATE applications SET status = 'rejected', reviewed_at = NOW()
                    WHERE id = ? AND shop_id = ? AND status = 'pending'");
                $stmt->bind_param('ii', $id, $shopId);
                $stmt->execute();
                if ($stmt->affected_rows === 0) {
                    $action = "error";
                }
            } catch (Exception $e) {
                $action = "error";
            }
        } elseif ($action === "approved") {
            // Approve: create the rep in several tables, all or nothing
            try {
                $db->begin_transaction();

                // a. Load the application being approved (only if it's still pending)
                $stmt = $db->prepare("SELECT shop_id, name, email, instagram, tiktok, youtube, facebook, threads
                    FROM applications WHERE id = ? AND shop_id = ? AND status = 'pending'");
                $stmt->bind_param('ii', $id, $shopId);
                $stmt->execute();
                $app = $stmt->get_result()->fetch_assoc();
                if ($app === null) {
                    throw new Exception("Application not found or already reviewed");
                }

                // b. Find the applicant's user account by email, or create one
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->bind_param('s', $app['email']);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                if ($user !== null) {
                    // Already has an account (reps for another shop), so reuse it
                    $userId = $user['id'];
                } else {
                    // New person: create an account with no password yet (invite flow)
                    $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, 'not-set-yet', 'rep')");
                    $stmt->bind_param('ss', $app['name'], $app['email']);
                    $stmt->execute();
                    $userId = $db->insert_id;
                }

                // c. Create the rep row for this shop, starting as invited
                // Codes use first name + last initial, like BENG10 (letters only, all caps)
                $nameParts = explode(" ", trim($app['name']));
                $first = $nameParts[0];
                $lastInitial = "";
                if (count($nameParts) > 1) {
                    $lastInitial = substr(end($nameParts), 0, 1);
                }
                $codeBase = strtoupper(preg_replace("/[^A-Za-z]/", "", $first.$lastInitial));
                $prCode = $codeBase."10";
                $discountCode = $codeBase."30";
                $referralCode = $codeBase."REF";

                $stmt = $db->prepare("INSERT INTO reps (user_id, shop_id, pr_code, discount_code, referral_code, status)
                    VALUES (?, ?, ?, ?, ?, 'invited')");
                $stmt->bind_param('iisss', $userId, $app['shop_id'], $prCode, $discountCode, $referralCode);
                $stmt->execute();
                $repId = $db->insert_id;

                // d. Add a social account for each handle they filled in (skip ones already on file)
                $platforms = array("instagram", "tiktok", "youtube", "facebook", "threads");
                foreach ($platforms as $platform) {
                    $handle = trim($app[$platform] ?? "");
                    if ($handle === "") {
                        continue;
                    }
                    $stmt = $db->prepare("SELECT id FROM social_accounts WHERE platform = ? AND handle = ?");
                    $stmt->bind_param('ss', $platform, $handle);
                    $stmt->execute();
                    if ($stmt->get_result()->fetch_assoc() === null) {
                        $stmt = $db->prepare("INSERT INTO social_accounts (user_id, platform, handle) VALUES (?, ?, ?)");
                        $stmt->bind_param('iss', $userId, $platform, $handle);
                        $stmt->execute();
                    }
                }

                // e. Mark the application approved and link it to the new rep
                $stmt = $db->prepare("UPDATE applications SET status = 'approved', reviewed_at = NOW(), rep_id = ? WHERE id = ?");
                $stmt->bind_param('ii', $repId, $id);
                $stmt->execute();

                $db->commit();
            } catch (Exception $e) {
                $db->rollback();
                $action = "error";
            }
        }

        header("Location: applications.php?done=".$action);
        exit;
    }

    // Which tab is open, from the address bar (Pending if there isn't one)
    $status = $_GET['status'] ?? 'pending';
    $allowedStatuses = array("pending", "approved", "rejected", "all");
    if (!is_string($status) || !in_array($status, $allowedStatuses, true)) {
        $status = "pending";
    }

    // Read this shop's applications from the database, in the same column order as the old text file
    $query = "SELECT name, email,
        COALESCE(instagram, ''), COALESCE(tiktok, ''), COALESCE(youtube, ''),
        COALESCE(facebook, ''), COALESCE(threads, ''),
        IF(other_shops, 'yes', 'no'), COALESCE(shop_list, ''),
        IF(bought_before, 'yes', 'no'), source,
        COALESCE(referral_code_used, ''), why_join,
        submitted_at, status, id
        FROM applications
        WHERE shop_id = ?
        ORDER BY submitted_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bind_param('i', $shopId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_NUM);

    // $pending holds the pending ones (for the cards and the count)
    // $shown holds the ones for the open tab (for the table)
    $pending = array();
    $shown = array();
    foreach ($rows as $parts) {
        if ($parts[14] === "pending") {
            $pending[] = $parts;
        }
        if ($status === "all" || $parts[14] === $status) {
            $shown[] = $parts;
        }
    }

    $pendingCount = count($pending);
    $applicationWord = "applications";
    if ($pendingCount === 1) {
        $applicationWord = "application";
    }
    ob_start();
?>

<main class="page-content">
    <header class="page-header">
        <div class="page-header-text">
            <h1>Applications</h1>
        </div>
    </header>

    <!-- Filter tabs: each one reloads the page with its status in the address bar -->
    <div class="tabs">
        <a href="applications.php?status=pending" class="<?= tabClass("pending", $status) ?>">Pending <span class="tab-count"><?= $pendingCount ?></span></a>
        <a href="applications.php?status=approved" class="<?= tabClass("approved", $status) ?>">Approved</a>
        <a href="applications.php?status=rejected" class="<?= tabClass("rejected", $status) ?>">Rejected</a>
        <a href="applications.php?status=all" class="<?= tabClass("all", $status) ?>">All</a>
    </div>

    <?php if ($status === "pending"): ?>
        <!-- Pending view: review bar and cards -->
        <section id="pending-view">
            <div class="review-bar">
                <p class="review-text"><?= $pendingCount ?> <?= $applicationWord ?> waiting for your review</p>
            </div>
            <div class="post-grid">
                <?php foreach ($pending as $application): ?>
                    <article class="post-card">
                        <div class="post-body">
                            <div class="application-header">
                                <p class="post-rep"><?= htmlspecialchars($application[0]) ?></p>
                                <p class="post-meta"><?= htmlspecialchars($application[1]) ?> &middot; Applied <?= date("M j, Y", strtotime($application[13])) ?></p>
                                <p class="application-socials">
                                    <?php if ($application[2] !== ""): ?>
                                        <a href="<?= htmlspecialchars(socialUrl("instagram", $application[2])) ?>" target="_blank" rel="noopener"><i class="bi bi-instagram"></i> <?= htmlspecialchars($application[2]) ?></a>
                                    <?php endif; ?>
                                    <?php if ($application[3] !== ""): ?>
                                        <a href="<?= htmlspecialchars(socialUrl("tiktok", $application[3])) ?>" target="_blank" rel="noopener"><i class="bi bi-tiktok"></i> <?= htmlspecialchars($application[3]) ?></a>
                                    <?php endif; ?>
                                    <?php if ($application[4] !== ""): ?>
                                        <a href="<?= htmlspecialchars(socialUrl("youtube", $application[4])) ?>" target="_blank" rel="noopener"><i class="bi bi-youtube"></i> <?= htmlspecialchars($application[4]) ?></a>
                                    <?php endif; ?>
                                    <?php if ($application[5] !== ""): ?>
                                        <a href="<?= htmlspecialchars(socialUrl("facebook", $application[5])) ?>" target="_blank" rel="noopener"><i class="bi bi-facebook"></i> Facebook</a>
                                    <?php endif; ?>
                                    <?php if ($application[6] !== ""): ?>
                                        <a href="<?= htmlspecialchars(socialUrl("threads", $application[6])) ?>" target="_blank" rel="noopener"><i class="bi bi-threads"></i> <?= htmlspecialchars($application[6]) ?></a>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="application-details">
                                <p><span class="detail-label">Other shops</span> <?= htmlspecialchars(ucfirst($application[7])) ?></p>
                                <?php if ($application[7] === "yes"): ?>
                                    <p><span class="detail-label">Which shops</span> <?= htmlspecialchars($application[8]) ?></p>
                                <?php endif; ?>
                                <p><span class="detail-label">Bought before</span> <?= htmlspecialchars(ucfirst($application[9])) ?></p>
                                <p><span class="detail-label">Heard about us</span> <?= htmlspecialchars(ucfirst($application[10])) ?></p>
                                <?php if ($application[11] !== ""): ?>
                                    <p><span class="detail-label">Referral code</span> <?= htmlspecialchars($application[11]) ?></p>
                                <?php endif; ?>
                            </div>
                            <p class="detail-label">Why they want to rep</p>
                            <p class="application-why"><?= htmlspecialchars($application[12]) ?></p>
                        </div>
                        <div class="post-footer">
                            <form method="post" action="applications.php" class="post-actions application-form" data-name="<?= htmlspecialchars($application[0]) ?>">
                                <input type="hidden" name="id" value="<?= (int) $application[15] ?>">
                                <button type="submit" name="action" value="approved" class="button-link approve-button">Approve</button>
                                <button type="submit" name="action" value="rejected" class="button-link button-secondary reject-button">Reject</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <!-- Applications table (Approved, Rejected, All) -->
        <div class="panel">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Applicant</th>
                        <th>Email</th>
                        <th>Applied</th>
                        <th>Heard about us</th>
                        <?php if ($status === "all"): ?>
                            <th>Status</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($shown) === 0): ?>
                        <tr class="empty-row">
                            <td colspan="5">No applications found</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($shown as $application): ?>
                        <tr>
                            <td><?= htmlspecialchars($application[0]) ?></td>
                            <td><?= htmlspecialchars($application[1]) ?></td>
                            <td><?= date("M j, Y", strtotime($application[13])) ?></td>
                            <td><?= htmlspecialchars($application[10]) ?></td>
                            <?php if ($status === "all"): ?>
                                <td><span class="badge badge-<?= htmlspecialchars($application[14]) ?>"><?= htmlspecialchars($application[14]) ?></span></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Toast message in the corner (filled in by applications.js) -->
    <div id="toast" class="toast hidden" role="status"></div>
</main>

<?php
    $applicationspage->content = ob_get_clean();
    $applicationspage->Display();
?>