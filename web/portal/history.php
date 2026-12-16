<?php
    // Checks the login, then loads the rep and their shop into $rep
    require_once __DIR__."/rep-info.php";
    require_once __DIR__."/history-table.php";

    // Turn a date from the address bar into a real date, or null if it's blank or not valid
    function readDate($fieldName, $timezone) {
        $value = $_GET[$fieldName] ?? "";
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }
        $date = DateTime::createFromFormat("!Y-m-d", $value, $timezone);
        return $date && $date->format("Y-m-d") === $value ? $date : null;
    }

    // The dropdown holds promos, products, and social media in one list.
    // Each choice looks like promo-1, product-2, or platform-instagram
    $choices = getHistoryChoices($db, $repId);
    $groups = ["promo" => "Promos", "product" => "Products", "platform" => "Social media"];
    $show = "";
    $picked = ["promo" => "", "product" => "", "platform" => ""];
    foreach ($groups as $type => $groupName) {
        foreach ($choices[$type] as $value => $name) {
            if (($_GET["show"] ?? "") === $type."-".$value) {
                $show = $type."-".$value;
                $picked[$type] = $value;
            }
        }
    }

    // Newest first, unless they clicked the Date heading
    $order = ($_GET["order"] ?? "") === "oldest" ? "oldest" : "newest";

    // Read the dates. Days start and end in the shop's time zone
    $timezone = new DateTimeZone($rep["timezone"] ?: "America/Denver");
    $fromDate = readDate("from", $timezone);
    $toDate = readDate("to", $timezone);

    // What to put back in the date boxes after a search
    $fromText = $fromDate ? $fromDate->format("Y-m-d") : "";
    $toText = $toDate ? $toDate->format("Y-m-d") : "";

    // Stop right before the next day starts, so the whole To day is included
    $fromSeconds = $fromDate ? $fromDate->getTimestamp() : "";
    $untilSeconds = $toDate ? $toDate->modify("+1 day")->getTimestamp() : "";

    $datesBackwards = $fromText !== "" && $toText !== "" && $fromText > $toText;
    $isSearching = $fromText.$toText.$show !== "";

    $history = getHistory($db, $repId, [
        "from" => $fromSeconds,
        "until" => $untilSeconds,
        "promo" => $picked["promo"],
        "product" => $picked["product"],
        "platform" => $picked["platform"],
        "order" => $order
    ]);

    // Clicking the Date heading flips the order and keeps the other searches
    $flipLink = "history.php?".http_build_query([
        "show" => $show,
        "from" => $fromText,
        "to" => $toText,
        "order" => $order === "newest" ? "oldest" : "newest"
    ]);
    $arrow = $order === "newest" ? "&darr;" : "&uarr;";
    $flipText = $order === "newest" ? "Show oldest first" : "Show newest first";
    $dateHeading = '<a href="'.htmlspecialchars($flipLink).'" title="'.$flipText.'">Date '.$arrow.'</a>';

    $pageTitle = "Points history";
    require __DIR__."/../shared/portal-header.php";
?>

    <main class="container history-page">
        <div class="page-top">
            <h1>Points history</h1>
            <p class="page-balance"><strong><?php echo number_format((int) $rep["balance"]); ?></strong> points available</p>
        </div>

        <div class="history-box">
            <!-- The page updates as soon as a date or a choice is picked -->
            <form action="history.php" method="get" class="history-filters">
                <label for="from">From</label>
                <input type="date" id="from" name="from" min="2020-01-01" value="<?php echo $fromText; ?>" onchange="if (this.checkValidity()) this.form.submit()">
                <label for="to">to</label>
                <input type="date" id="to" name="to" min="2020-01-01" value="<?php echo $toText; ?>" onchange="if (this.checkValidity()) this.form.submit()">

                <select name="show" aria-label="Show" onchange="this.form.submit()">
                    <option value="">All activity</option>
                    <?php foreach ($groups as $type => $groupName) { ?>
                        <?php if (count($choices[$type]) > 0) { ?>
                            <optgroup label="<?php echo $groupName; ?>">
                                <?php foreach ($choices[$type] as $value => $name) { ?>
                                    <option value="<?php echo htmlspecialchars($type."-".$value); ?>"<?php if ($show === $type."-".$value) { echo " selected"; } ?>><?php echo htmlspecialchars($name); ?></option>
                                <?php } ?>
                            </optgroup>
                        <?php } ?>
                    <?php } ?>
                </select>

                <input type="hidden" name="order" value="<?php echo $order; ?>">

                <?php if ($isSearching) { ?>
                    <a href="history.php" class="clear-link">Clear</a>
                <?php } ?>
            </form>

            <?php if ($datesBackwards) { ?>
                <p class="history-empty">The From date is after the To date. Switch them and try again.</p>
            <?php } elseif ($isSearching && count($history) === 0) { ?>
                <p class="history-empty">Nothing matches those filters.</p>
            <?php } else { ?>
                <?php showHistory($history, $rep["timezone"], $dateHeading); ?>
            <?php } ?>
        </div>
    </main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>