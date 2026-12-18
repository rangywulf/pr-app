<?php
    // Open this visitor's session, so the buttons know where to send them
    session_start();

    // Show errors while building. Change the first 1 to 0 before turning in
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);

    // Same safety headers as reset-password.php
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: same-origin");

    require_once __DIR__."/../dashboard/db.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Start empty, so the page works the first time it opens
    $error = "";
    $saved = false;
    $change = null;

    // Shop owners go back to the dashboard, and reps go back to the portal.
    // Anyone who isn't logged in gets sent to Login from there
    $accountLink = isset($_SESSION["owner_shop_id"]) ? "../dashboard/account.php" : "account.php";

    // The secret code comes from the link first, then from the hidden box in the form
    $token = $_POST["token"] ?? $_GET["token"] ?? "";

    // A real code is always 64 letters and numbers. Anything else counts as a bad link
    if (is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token)) {
        // Scramble it the same way, then look for an unexpired match
        $tokenHash = hash("sha256", $token);
        $stmt = $db->prepare("SELECT user_id, new_email FROM email_changes
            WHERE token_hash = ? AND expires_at > NOW()");
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $change = $stmt->get_result()->fetch_assoc();
    }

    // Only runs after someone presses Confirm my email, and only if the link is good
    if ($_SERVER["REQUEST_METHOD"] === "POST" && $change) {
        try {
            // All three changes save together, or none of them do
            $db->begin_transaction();

            // Move the new email from the waiting room to their account
            $stmt = $db->prepare("UPDATE users SET email = ? WHERE id = ?");
            $stmt->bind_param('si', $change["new_email"], $change["user_id"]);
            $stmt->execute();

            // Delete the link so it can't be used again
            $stmt = $db->prepare("DELETE FROM email_changes WHERE user_id = ?");
            $stmt->bind_param('i', $change["user_id"]);
            $stmt->execute();

            // Password reset links sent to the old email stop working too
            $stmt = $db->prepare("DELETE FROM password_resets WHERE user_id = ?");
            $stmt->bind_param('i', $change["user_id"]);
            $stmt->execute();

            $db->commit();
            $saved = true;
        } catch (mysqli_sql_exception $e) {
            $db->rollback();

            // 1062 means another account started using that email first
            if ($e->getCode() === 1062) {
                $error = "You can't use that email. Try a different one in Account settings.";
            } else {
                error_log($e->getMessage());
                $error = "Sorry, we couldn't change your email. Please try again later.";
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm your email | Shiver</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Shiver's colors, then the landing page's styles, then the card and form styles -->
    <link rel="stylesheet" href="../landing/css/brand.css">
    <link rel="stylesheet" href="../landing/css/landing.css">
    <link rel="stylesheet" href="../landing/css/apply.css">
</head>

<body class="shiver-page">
    <?php require __DIR__."/../shared/shiver-header.php"; ?>

    <main>
        <section class="apply-section">
            <div class="container apply-card">

                <?php if ($saved) { ?>

                    <!-- The new email was saved -->
                    <p class="eyebrow">You're all set</p>
                    <h1>Your email is changed!</h1>
                    <p>From now on, log in with <?php echo htmlspecialchars($change["new_email"]); ?>.</p>
                    <a class="button-link" href="<?php echo $accountLink; ?>">Go to my account</a>

                <?php } elseif (!$change) { ?>

                    <!-- The link is wrong, used, or expired -->
                    <p class="eyebrow">Your account</p>
                    <h1>That link doesn't work</h1>
                    <p>It may have expired or already been used. You can send a new one from Account settings.</p>
                    <a class="button-link" href="<?php echo $accountLink; ?>">Go to Account settings</a>

                <?php } else { ?>

                    <p class="eyebrow">Your account</p>
                    <h1>Confirm your new email</h1>
                    <p class="apply-subtitle">You'll use <?php echo htmlspecialchars($change["new_email"]); ?> to log in to Shiver.</p>

                    <?php if ($error !== "") { ?>
                        <p class="field-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
                    <?php } ?>

                    <!-- The form sends to this same page -->
                    <form action="confirm-email.php" method="post">
                        <!-- Hidden box that carries the secret code from the link -->
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                        <button type="submit">Confirm my email</button>
                    </form>

                <?php } ?>

            </div>
        </section>
    </main>

    <?php require __DIR__."/../shared/shiver-footer.php"; ?>
</body>
</html>