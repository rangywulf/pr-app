<?php
    require_once __DIR__."/page.php";
    require_once __DIR__."/db.php";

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
        $name = ltrim($handle, "@");
        if ($platform === "instagram") {
            return "https://www.instagram.com/".$name;
        } elseif ($platform === "tiktok") {
            return "https://www.tiktok.com/@".$name;
        } elseif ($platform === "youtube") {
            return "https://www.youtube.com/@".$name;
        } elseif ($platform === "threads") {
            return "https://www.threads.net/@".$name;
        }
        return $handle;
    }

        // Approve or Reject was clicked: change that application's status in the database, then reload
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) $_POST['id'];
        $action = $_POST['action'];
        if ($action === "approved" || $action === "rejected") {
            // Only a pending application can be approved or rejected
            $stmt = $db->prepare("UPDATE applications SET status = ?, reviewed_at = NOW() WHERE id = ? AND status = 'pending'");
            $stmt->bind_param('si', $action, $id);
            $stmt->execute();
        }
        header("Location: applications.php?done=".$action);
        exit;
    }

    // Which tab is open, from the address bar (Pending if there isn't one)
    $status = $_GET['status'] ?? 'pending';
    $allowedStatuses = array("pending", "approved", "rejected", "all");
    if (!in_array($status, $allowedStatuses)) {
        $status = "pending";
    }

    // Read every application from the database, in the same column order as the old text file
    $query = "SELECT name, email,
        COALESCE(instagram, ''), COALESCE(tiktok, ''), COALESCE(youtube, ''),
        COALESCE(facebook, ''), COALESCE(threads, ''),
        IF(other_shops, 'yes', 'no'), COALESCE(shop_list, ''),
        IF(bought_before, 'yes', 'no'), source,
        COALESCE(referral_code_used, ''), why_join,
        submitted_at, status, id
        FROM applications
        ORDER BY submitted_at DESC";
    $rows = $db->query($query)->fetch_all(MYSQLI_NUM);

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
                                <input type="hidden" name="id" value="<?= $application[15] ?>">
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