<?php
    // The "Your posts" list: posts that are waiting, and posts that weren't approved

    // Get this rep's waiting and rejected posts, newest first
    function getRepPosts($db, $repId) {
        $stmt = $db->prepare("SELECT posts.id, posts.platform, posts.url, posts.screenshot_path, posts.points,
                posts.status, posts.rejection_reason, UNIX_TIMESTAMP(posts.submitted_at) AS sent_at,
                promos.name AS promo_name, promos.bonus_points, featured_products.name AS product_name
            FROM posts
            LEFT JOIN promos ON posts.promo_id = promos.id
            LEFT JOIN featured_products ON posts.product_id = featured_products.id
            WHERE posts.rep_id = ? AND posts.status IN ('pending', 'rejected')
            ORDER BY posts.submitted_at DESC, posts.id DESC");
        $stmt->bind_param("i", $repId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Show the posts in a table
    function showRepPosts($posts, $platformNames, $timezoneName) {
        $timezone = new DateTimeZone($timezoneName ?: "America/Denver");
?>
        <section class="history-box post-list" id="your-posts">
            <div class="box-top">
                <h2>Your posts</h2>
                <?php if (($_GET["deleted"] ?? "") === "1") { ?>
                    <p class="post-details" role="status">Post deleted.</p>
                <?php } elseif (($_GET["deleted"] ?? "") === "0") { ?>
                    <p class="post-details post-rejected" role="status">That post couldn't be deleted. Try again.</p>
                <?php } ?>
            </div>

            <?php if (count($posts) === 0) { ?>
                <p class="history-empty">No posts waiting for approval.</p>
            <?php } else { ?>
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Sent</th>
                            <th>Post</th>
                            <th>Status</th>
                            <th class="history-points">Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post) { ?>
                            <?php
                                $isRejected = $post["status"] === "rejected";
                                $sentDate = (new DateTime("@".$post["sent_at"]))->setTimezone($timezone)->format("M j, Y");
                                // Put the promo and product names together, skipping blank ones
                                $tags = implode(", ", array_filter([$post["promo_name"], $post["product_name"]]));
                                $platformName = $platformNames[$post["platform"]] ?? "Post";
                            ?>
                            <tr>
                                <td><?php echo $sentDate; ?></td>
                                <td class="history-activity">
                                    <?php echo htmlspecialchars($platformName); ?>
                                    <?php if ($tags !== "") { ?>
                                        <p class="post-details"><?php echo htmlspecialchars($tags); ?></p>
                                    <?php } ?>
                                    <?php if ($isRejected && !empty($post["rejection_reason"])) { ?>
                                        <p class="post-details post-rejected">Reason: <?php echo htmlspecialchars($post["rejection_reason"]); ?></p>
                                    <?php } ?>
                                    <p class="post-details">
                                        <?php if (strpos($post["url"], "https://") === 0) { ?>
                                            <a href="<?php echo htmlspecialchars($post["url"]); ?>" target="_blank" rel="noopener noreferrer">View post</a>
                                        <?php } ?>
                                        <?php if (!empty($post["screenshot_path"])) { ?>
                                            <a href="../dashboard/<?php echo htmlspecialchars($post["screenshot_path"]); ?>" target="_blank" rel="noopener noreferrer">View screenshot</a>
                                        <?php } ?>
                                        <button type="button" class="delete-link" data-id="<?php echo (int) $post["id"]; ?>" data-note="<?php echo htmlspecialchars($platformName.", sent ".$sentDate.". You can't undo this."); ?>">Delete</button>
                                    </p>
                                </td>
                                <td class="post-status<?php if ($isRejected) { echo " post-rejected"; } ?>"><?php echo $isRejected ? "Not approved" : "Waiting"; ?></td>
                                <td class="history-points">
                                    <?php echo $isRejected ? 0 : (int) $post["points"]; ?>
                                    <?php if (!$isRejected && $post["bonus_points"] > 0) { echo "+".(int) $post["bonus_points"]." bonus"; } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <!-- Asks before deleting. post-list.js fills in which post it is -->
                <dialog id="delete-modal" class="delete-modal">
                    <form action="delete-post.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
                        <input type="hidden" name="post_id" id="delete-post-id" value="">
                        <h2>Delete this post?</h2>
                        <p id="delete-note"></p>
                        <div class="delete-actions">
                            <button type="button" id="delete-cancel" class="button-link button-secondary">Cancel</button>
                            <button type="submit" class="button-link">Delete post</button>
                        </div>
                    </form>
                </dialog>
                <script src="js/post-list.js" defer></script>
            <?php } ?>
        </section>
<?php
    }