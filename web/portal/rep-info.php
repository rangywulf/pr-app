<?php
    // Make sure they're logged in. This also gives us $repId
    require_once __DIR__."/rep-check.php";

    // Show errors while building. Change the first 1 to 0 before turning in
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);

    // Same safety headers as login.php
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: same-origin");

    require_once __DIR__."/../dashboard/db.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Get this rep's name, codes, and points balance, plus their shop's branding
    $stmt = $db->prepare("SELECT users.name,
            reps.pr_code, reps.discount_code, reps.referral_code,
            shops.id AS shop_id, shops.shop_name, shops.timezone,
            shops.logo_path, shops.background_preset,
            shops.button_color, shops.accent_color, shops.rules,
            (SELECT COALESCE(SUM(amount), 0)
                FROM point_transactions
                WHERE point_transactions.rep_id = reps.id) AS balance
        FROM reps
        JOIN users ON users.id = reps.user_id
        JOIN shops ON shops.id = reps.shop_id
        WHERE reps.id = ?");
    $stmt->bind_param('i', $repId);
    $stmt->execute();
    $rep = $stmt->get_result()->fetch_assoc();

    // If this rep was removed from the team, log them out
    if (!$rep) {
        header("Location: logout.php");
        exit;
    }

