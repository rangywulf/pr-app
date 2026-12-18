<?php
    // Make sure they're logged in. This also gives us $userId
    require_once __DIR__."/rep-check.php";

    // Show errors while building. Change the first 1 to 0 before turning in
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);

    // Only the shop menu should open this page. Anyone else goes to Home
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: home.php");
        exit;
    }

    require_once __DIR__."/../dashboard/db.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Which shop they clicked. It has to be a whole number, 1 or higher
    $newRepId = filter_var($_POST["rep_id"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

    // Only switch if the form has the right token and a real number
    if (tokenIsRight() && $newRepId !== false) {
        // Look for that shop, but only in this person's own shops
        $stmt = $db->prepare("SELECT id FROM reps
            WHERE id = ? AND user_id = ? AND status IN ('active', 'paused')");
        $stmt->bind_param("ii", $newRepId, $userId);
        $stmt->execute();
        $found = $stmt->get_result()->fetch_assoc();

        // It's really theirs, so remember it as the shop they're viewing
        if ($found) {
            $_SESSION["rep_id"] = (int) $found["id"];
        }
    }

    // Go to Home, which loads whichever shop is remembered
    header("Location: home.php");
    exit;