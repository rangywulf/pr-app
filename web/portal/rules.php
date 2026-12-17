<?php
    // Make sure they're logged in, and get this rep's shop
    require_once __DIR__."/rep-info.php";

    // Split the shop's rules into a list, one rule per line, and skip blank lines
    $rules = [];
    foreach (explode("\n", $rep["rules"] ?? "") as $line) {
        $line = trim($line);
        if ($line !== "") {
            $rules[] = $line;
        }
    }

    $pageTitle = "Rules";
    require __DIR__."/../shared/portal-header.php";
?>

<main class="container rules-page">
    <div class="rules-title">
        <h1>How we do things</h1>
        <p class="rules-intro">A few simple rules keep the team fun and fair for everyone.</p>
    </div>

    <?php if ($rules) { ?>
        <ol class="rules-list">
            <?php foreach ($rules as $rule) { ?>
                <li><?php echo htmlspecialchars($rule); ?></li>
            <?php } ?>
        </ol>
    <?php } else { ?>
        <div class="rules-empty">
            <h2>No rules here yet</h2>
            <p><?php echo htmlspecialchars($rep["shop_name"]); ?> hasn't added any rules. Check back soon!</p>
        </div>
    <?php } ?>
</main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>