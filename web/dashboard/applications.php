<?php
    require_once __DIR__."/page.php";
    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";
    require_once __DIR__."/../shared/welcome-email.php";

    // The session remembers what to show in the popup after the page reloads
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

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

    // True when a real password is saved (real ones are scrambled and start with $)
    function hasPassword($passwordHash) {
        return substr($passwordHash ?? "", 0, 1) === '$';
    }

    // Makes a random code like K7QM-4XPR (no 0, O, 1, I, or L, since they look alike)
    function makeInviteCode() {
        $characters = "ABCDEFGHJKMNPQRSTUVWXYZ23456789";
        $code = "";
        for ($i = 0; $i < 8; $i++) {
            if ($i === 4) {
                $code .= "-";
            }
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }
        return $code;
    }

    // Saves a new 7-day invite code for a user, and returns the code and its end date
    function giveInviteCode($db, $userId) {
        // Pick another code in the very rare case that someone already has this one
        do {
            $code = makeInviteCode();
            $stmt = $db->prepare("SELECT id FROM users WHERE invite_code = ?");
            $stmt->bind_param('s', $code);
            $stmt->execute();
        } while ($stmt->get_result()->fetch_assoc() !== null);

        // MySQL sets the date, because set-password.php checks it with MySQL's clock
        $stmt = $db->prepare("UPDATE users
            SET password_hash = NULL, invite_code = ?, invite_expires_at = DATE_ADD(NOW(), INTERVAL 7 DAY)
            WHERE id = ?");
        $stmt->bind_param('si', $code, $userId);
        $stmt->execute();

        $stmt = $db->prepare("SELECT DATE_FORMAT(invite_expires_at, '%M %e, %Y') AS expires_on FROM users WHERE id = ?");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return array("code" => $code, "expiresOn" => $row['expires_on']);
    }

    // Finds the start of a rep's codes that nobody else in this shop has
    // Ben Green: BENG, then BENGR, then BENGRE...
    function makeCodeBase($db, $shopId, $name) {
        $nameParts = explode(" ", trim($name));
        $first = strtoupper(preg_replace("/[^A-Za-z]/", "", $nameParts[0]));
        $last = "";
        if (count($nameParts) > 1) {
            $last = strtoupper(preg_replace("/[^A-Za-z]/", "", end($nameParts)));
        }
        if ($first.$last === "") {
            $first = "REP";
        }

        // Every choice to try, shortest first
        $choices = array();
        if ($last === "") {
            $choices[] = $first;
        }
        for ($length = 1; $length <= strlen($last); $length++) {
            $choices[] = $first.substr($last, 0, $length);
        }
        // If the whole name is taken too, add a letter to the end
        foreach (range("A", "Z") as $letter) {
            $choices[] = $first.$last.$letter;
        }

        foreach ($choices as $choice) {
            $prCode = $choice."10";
            $discountCode = $choice."30";
            $referralCode = $choice."REF";
            $stmt = $db->prepare("SELECT id FROM reps
                WHERE shop_id = ? AND (pr_code = ? OR discount_code = ? OR referral_code = ?)");
            $stmt->bind_param('isss', $shopId, $prCode, $discountCode, $referralCode);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc() === null) {
                return $choice;
            }
        }
        throw new Exception("No free rep code for this name");
    }

    // Sends the welcome email, and saves what the popup should show after the reload
    function emailAndRemember($db, $shopId, $name, $email, $invite) {
        // The shop's name, and the owner's email for replies
        $stmt = $db->prepare("SELECT shops.shop_name, users.email
            FROM shops JOIN users ON shops.owner_user_id = users.id
            WHERE shops.id = ?");
        $stmt->bind_param('i', $shopId);
        $stmt->execute();
        $shop = $stmt->get_result()->fetch_assoc();

        // $invite is null when the rep already has a password
        $code = $invite['code'] ?? null;
        $expiresOn = $invite['expiresOn'] ?? null;
        $sent = sendWelcomeEmail($name, $email, $shop['shop_name'], $shop['email'], $code, $expiresOn);

        $_SESSION['invite_popup'] = array(
            "name" => $name,
            "email" => $email,
            "code" => $code,
            "expiresOn" => $expiresOn,
            "sent" => $sent
        );
    }

    // Approve, Reject, or New code was clicked
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // The id must be a whole number above 0 (an array or text becomes false)
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));
        // The action must be one of the three buttons (this value also goes into the redirect address)
        $action = $_POST['action'] ?? '';
        $allowedActions = array("approved", "rejected", "new_code");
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
            $problem = "error";
            try {
                $db->begin_transaction();

                // a. Load the application being approved (only if it's still pending)
                // FOR UPDATE locks it, so a double click can't approve it twice
                $stmt = $db->prepare("SELECT shop_id, name, email, instagram, tiktok, youtube, facebook, threads
                    FROM applications WHERE id = ? AND shop_id = ? AND status = 'pending' FOR UPDATE");
                $stmt->bind_param('ii', $id, $shopId);
                $stmt->execute();
                $app = $stmt->get_result()->fetch_assoc();
                if ($app === null) {
                    throw new Exception("Application not found or already reviewed");
                }

                // b. Find the applicant's user account by email, or create one
                $stmt = $db->prepare("SELECT id, password_hash FROM users WHERE email = ?");
                $stmt->bind_param('s', $app['email']);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $invite = null;
                $repStatus = "invited";
                if ($user !== null) {
                    // Already has an account (maybe from another shop), so reuse it
                    $userId = $user['id'];

                    // Stop if they're already on this shop's team
                    $stmt = $db->prepare("SELECT id FROM reps WHERE user_id = ? AND shop_id = ?");
                    $stmt->bind_param('ii', $userId, $shopId);
                    $stmt->execute();
                    if ($stmt->get_result()->fetch_assoc() !== null) {
                        $problem = "already";
                        throw new Exception("Already on this team");
                    }
                } else {
                    // New person: create an account with no password yet
                    $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, NULL, 'rep')");
                    $stmt->bind_param('ss', $app['name'], $app['email']);
                    $stmt->execute();
                    $userId = $db->insert_id;
                }

                // c. No password yet: give them an invite code. Has a password: they can log in right away
                if ($user !== null && hasPassword($user['password_hash'])) {
                    $repStatus = "active";
                } else {
                    $invite = giveInviteCode($db, $userId);
                }

                // d. Create the rep row for this shop
                // Codes use first name + last initial, like BENG10 (letters only, all caps)
                $codeBase = makeCodeBase($db, $shopId, $app['name']);
                $prCode = $codeBase."10";
                $discountCode = $codeBase."30";
                $referralCode = $codeBase."REF";

                $stmt = $db->prepare("INSERT INTO reps (user_id, shop_id, pr_code, discount_code, referral_code, status)
                    VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('iissss', $userId, $shopId, $prCode, $discountCode, $referralCode, $repStatus);
                $stmt->execute();
                $repId = $db->insert_id;

                // e. Add a social account for each handle they filled in (skip ones already on file)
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

                // f. Mark the application approved and link it to the new rep
                $stmt = $db->prepare("UPDATE applications SET status = 'approved', reviewed_at = NOW(), rep_id = ? WHERE id = ?");
                $stmt->bind_param('ii', $repId, $id);
                $stmt->execute();

                $db->commit();
            } catch (Exception $e) {
                $db->rollback();
                $action = $problem;
            }

            // Only send the email after everything is saved
            if ($action === "approved") {
                emailAndRemember($db, $shopId, $app['name'], $app['email'], $invite);
            }
        } elseif ($action === "new_code") {
            // New code: only for this shop's approved reps who don't have a password yet
            try {
                $stmt = $db->prepare("SELECT users.id, users.name, users.email, users.password_hash
                    FROM applications
                    JOIN reps ON applications.rep_id = reps.id
                    JOIN users ON reps.user_id = users.id
                    WHERE applications.id = ? AND applications.shop_id = ? AND applications.status = 'approved'");
                $stmt->bind_param('ii', $id, $shopId);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                if ($user === null || hasPassword($user['password_hash'])) {
                    throw new Exception("This rep doesn't need a code");
                }
                $invite = giveInviteCode($db, $user['id']);
                emailAndRemember($db, $shopId, $user['name'], $user['email'], $invite);
            } catch (Exception $e) {
                $action = "error";
            }

            // Stay on the Approved tab
            header("Location: applications.php?status=approved&done=".$action);
            exit;
        }

        header("Location: applications.php?done=".$action);
        exit;
    }

    // Pick up what the popup should show, then forget it so a refresh doesn't show it again
    $popup = $_SESSION['invite_popup'] ?? null;
    unset($_SESSION['invite_popup']);

    // Which tab is open, from the address bar (Pending if there isn't one)
    $status = $_GET['status'] ?? 'pending';
    $allowedStatuses = array("pending", "approved", "rejected", "all");
    if (!is_string($status) || !in_array($status, $allowedStatuses, true)) {
        $status = "pending";
    }

    // This shop's application link. portal_url ends in /portal, and the Join page is next door in /landing
    $mailConfig = require __DIR__."/../shared/mail-config.php";
    $applicationLink = dirname($mailConfig['portal_url'])."/landing/join.php?shop=".(int) $shopId;

    // Read this shop's applications from the database, in the same column order as the old text file
    // The last two are for the Invite column: how the invite is going, and the code
    $query = "SELECT applications.name, applications.email,
        COALESCE(instagram, ''), COALESCE(tiktok, ''), COALESCE(youtube, ''),
        COALESCE(facebook, ''), COALESCE(threads, ''),
        IF(other_shops, 'yes', 'no'), COALESCE(shop_list, ''),
        IF(bought_before, 'yes', 'no'), source,
        COALESCE(referral_code_used, ''), why_join,
        submitted_at, applications.status, applications.id,
        CASE
            WHEN users.id IS NULL THEN 'none'
            WHEN users.password_hash LIKE '\$%' THEN 'joined'
            WHEN users.invite_expires_at > NOW() THEN 'waiting'
            ELSE 'expired'
        END,
        COALESCE(users.invite_code, '')
        FROM applications
        LEFT JOIN reps ON applications.rep_id = reps.id
        LEFT JOIN users ON reps.user_id = users.id
        WHERE applications.shop_id = ?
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

    <!-- The link owners send to people who want to apply -->
    <section class="panel post-footer toolbar">
        <div>
            <h2 class="panel-section-title">Application link</h2>
            <span class="code"><?= htmlspecialchars($applicationLink) ?></span>
            <p class="panel-stat-label">Send this to people who want to be a rep.</p>
        </div>
        <button type="button" class="button-link button-secondary copy-code" data-code="<?= htmlspecialchars($applicationLink) ?>">Copy</button>
    </section>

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
                            <form method="post" action="applications.php" class="post-actions application-form" data-name="<?= htmlspecialchars($application[0]) ?>" data-email="<?= htmlspecialchars($application[1]) ?>">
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
                        <?php if ($status === "approved"): ?>
                            <th>Invite</th>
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
                            <?php if ($status === "approved"): ?>
                                <td>
                                    <?php if ($application[16] === "joined"): ?>
                                        <span class="badge badge-active">Joined</span>
                                    <?php elseif ($application[16] === "waiting"): ?>
                                        <span class="code"><?= htmlspecialchars($application[17]) ?></span>
                                        <button type="button" class="button-link button-secondary copy-code" data-code="<?= htmlspecialchars($application[17]) ?>">Copy</button>
                                    <?php elseif ($application[16] === "expired"): ?>
                                        <form method="post" action="applications.php" class="application-form" data-name="<?= htmlspecialchars($application[0]) ?>" data-email="<?= htmlspecialchars($application[1]) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $application[15] ?>">
                                            <span class="badge badge-paused">Expired</span>
                                            <button type="submit" name="action" value="new_code" class="button-link button-secondary">New code</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Confirm popup for Approve, Reject, and New code (text filled in by applications.js) -->
    <dialog id="confirm-modal" class="modal">
        <h2 id="confirm-title"></h2>
        <p id="confirm-text"></p>
        <div class="modal-actions">
            <button type="button" id="confirm-cancel" class="button-link button-secondary">Cancel</button>
            <button type="button" id="confirm-ok" class="button-link"></button>
        </div>
    </dialog>

    <?php if ($popup !== null): ?>
        <!-- Popup with the invite code (opened by applications.js after the page reloads) -->
        <dialog id="invite-modal" class="modal">
            <?php if ($popup['code'] === null): ?>
                <h2><?= htmlspecialchars($popup['name']) ?> is on the team!</h2>
                <p>They already have a Shiver account, so they can log in with the password they use now.</p>
            <?php else: ?>
                <h2>Invite code for <?= htmlspecialchars($popup['name']) ?></h2>
                <div class="panel-card post-footer">
                    <span class="code panel-stat-value"><?= htmlspecialchars($popup['code']) ?></span>
                    <button type="button" class="button-link button-secondary copy-code" data-code="<?= htmlspecialchars($popup['code']) ?>">Copy</button>
                </div>
                <p>Works until <?= htmlspecialchars($popup['expiresOn']) ?>.</p>
            <?php endif; ?>

            <?php if ($popup['sent']): ?>
                <p>We emailed them at <?= htmlspecialchars($popup['email']) ?>.</p>
            <?php else: ?>
                <p class="form-error">We couldn't send the email to <?= htmlspecialchars($popup['email']) ?>. Please let them know yourself.</p>
            <?php endif; ?>

            <div class="modal-actions">
                <button type="button" id="invite-done" class="button-link">Done</button>
            </div>
        </dialog>
    <?php endif; ?>

    <!-- Toast message in the corner (filled in by applications.js) -->
    <div id="toast" class="toast hidden" role="status"></div>
</main>

<?php
    $applicationspage->content = ob_get_clean();
    $applicationspage->Display();
?>