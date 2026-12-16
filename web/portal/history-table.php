<?php
    // Write a platform's name the right way, like TikTok
    function platformName($platform) {
        $specialNames = ["tiktok" => "TikTok", "youtube" => "YouTube"];
        return $specialNames[$platform] ?? ucfirst($platform);
    }

    // Get a rep's points history. $filters holds only the searches being used
    function getHistory($db, $repId, $filters = []) {
        $query = "SELECT point_transactions.amount, point_transactions.reason,
                UNIX_TIMESTAMP(point_transactions.created_at) AS created_seconds,
                posts.platform, posts.url, posts.screenshot_path
            FROM point_transactions
            LEFT JOIN posts ON posts.id = point_transactions.post_id
            WHERE point_transactions.rep_id = ?";
        $types = "i";
        $values = [$repId];

        // Each search: its name, what it adds to the query, and its type (i = number, s = text)
        $searches = [
            ["from", "UNIX_TIMESTAMP(point_transactions.created_at) >= ?", "i"],
            ["until", "UNIX_TIMESTAMP(point_transactions.created_at) < ?", "i"],
            ["promo", "posts.promo_id = ?", "i"],
            ["product", "posts.product_id = ?", "i"],
            ["platform", "posts.platform = ?", "s"]
        ];
        foreach ($searches as [$name, $condition, $type]) {
            if (($filters[$name] ?? "") !== "") {
                $query .= " AND ".$condition;
                $types .= $type;
                $values[] = $filters[$name];
            }
        }

        // Only these two words can ever go into the query
        $direction = ($filters["order"] ?? "newest") === "oldest" ? "ASC" : "DESC";
        $query .= " ORDER BY point_transactions.created_at $direction, point_transactions.id $direction";

        if (!empty($filters["limit"])) {
            $query .= " LIMIT ".(int) $filters["limit"];
        }
        $stmt = $db->prepare($query);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Get the promos, products, and platforms that are in this rep's history
    function getHistoryChoices($db, $repId) {
        $stmt = $db->prepare("SELECT DISTINCT posts.platform,
                promos.id AS promo_id, promos.name AS promo_name,
                featured_products.id AS product_id, featured_products.name AS product_name
            FROM point_transactions
            JOIN posts ON posts.id = point_transactions.post_id
            LEFT JOIN promos ON promos.id = posts.promo_id
            LEFT JOIN featured_products ON featured_products.id = posts.product_id
            WHERE point_transactions.rep_id = ?");
        $stmt->bind_param('i', $repId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $choices = ["promo" => [], "product" => [], "platform" => []];
        foreach ($rows as $row) {
            if ($row["promo_id"]) {
                $choices["promo"][$row["promo_id"]] = $row["promo_name"];
            }
            if ($row["product_id"]) {
                $choices["product"][$row["product_id"]] = $row["product_name"];
            }
            if ($row["platform"]) {
                $choices["platform"][$row["platform"]] = platformName($row["platform"]);
            }
        }

        // Put each list in A to Z order
        asort($choices["promo"]);
        asort($choices["product"]);
        asort($choices["platform"]);
        return $choices;
    }

    // Show a date in the shop's time zone, like Dec 15, 2026
    function showDate($seconds, $timezone) {
        $date = new DateTime("@".(int) $seconds);
        $date->setTimezone(new DateTimeZone($timezone ?: "America/Denver"));
        return $date->format("M j, Y");
    }

    // Print the history table. $dateHeading is what goes at the top of the Date column
    function showHistory($history, $timezone, $dateHeading = "Date") {
        if (count($history) === 0) {
            echo '<p class="history-empty">No points yet. They\'ll show up here once you earn some.</p>';
            return;
        }
?>
        <table class="history-table">
            <thead>
                <tr>
                    <th scope="col"><?php echo $dateHeading; ?></th>
                    <th scope="col">Activity</th>
                    <th scope="col" class="history-platform">Platform</th>
                    <th scope="col" class="history-points">Points</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $row) { ?>
                    <tr>
                        <td><?php echo showDate($row["created_seconds"], $timezone); ?></td>
                        <td class="history-activity">
                            <?php echo htmlspecialchars($row["reason"] ?? ""); ?>
                            <?php if (strpos($row["url"] ?? "", "https://") === 0) { ?>
                                <p class="history-links">
                                    <a href="<?php echo htmlspecialchars($row["url"]); ?>" target="_blank" rel="noopener noreferrer">View post</a>
                                    <?php if (!empty($row["screenshot_path"])) { ?>
                                        <a href="../dashboard/<?php echo htmlspecialchars($row["screenshot_path"]); ?>" target="_blank" rel="noopener noreferrer">View screenshot</a>
                                    <?php } ?>
                                </p>
                            <?php } ?>
                        </td>
                        <td class="history-platform"><?php echo htmlspecialchars(platformName($row["platform"] ?? "")); ?></td>
                        <td class="history-points <?php echo $row["amount"] > 0 ? "points-earned" : "points-removed"; ?>"><?php echo ($row["amount"] > 0 ? "+" : "").number_format((int) $row["amount"]); ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
<?php
    }