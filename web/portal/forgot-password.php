<?php
    // Show errors while building. Change the first 1 to 0 before turning in
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);

    // Same safety headers as set-password.php
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: same-origin");

    require_once __DIR__."/../dashboard/db.php";
    require_once __DIR__."/../shared/reset-email.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Clean one form field: handle a missing field, remove tabs/newlines, trim spaces
    function cleanField($fieldName) {
        $value = $_POST[$fieldName] ?? "";
        if (!is_string($value)) {
            $value = "";
        }
        $value = preg_replace("/[\t\r\n]+/", " ", $value);
        return trim($value);
    }

    // Show the red message for one box, if it has one
    function showError($errors, $fieldName) {
        if (isset($errors[$fieldName])) {
            echo '<p class="field-error" role="alert">'.htmlspecialchars($errors[$fieldName]).'</p>';
        }
    }

    // Start empty, so the page works the first time it opens
    $errors = [];
    $email = "";
    $sent = false;

    // Only runs after someone presses Send reset link
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $email = cleanField("email");

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors["email"] = "Please enter a valid email address.";
        }

        if (count($errors) === 0) {
            // Only people who already have a password can reset it
            $stmt = $db->prepare("SELECT id, name, email FROM users
                WHERE email = ? AND password_hash IS NOT NULL");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            // Was a link already sent in the last 5 minutes?
            $justSent = false;
            if ($user) {
                $stmt = $db->prepare("SELECT id FROM password_resets
                    WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
                $stmt->bind_param('i', $user["id"]);
                $stmt->execute();
                $justSent = $stmt->get_result()->fetch_assoc() !== null;
            }

            // Wait 5 minutes between emails, so nobody can flood an inbox or use up the daily limit
            if ($user && !$justSent) {
                // Make a long random code for the link
                $token = bin2hex(random_bytes(32));

                // Save a scrambled copy, so the database never holds a working link
                $tokenHash = hash("sha256", $token);

                // Remove older links, so only the newest one works
                $stmt = $db->prepare("DELETE FROM password_resets WHERE user_id = ?");
                $stmt->bind_param('i', $user["id"]);
                $stmt->execute();

                // The new link works for one hour
                $stmt = $db->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at)
                    VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))");
                $stmt->bind_param('is', $user["id"], $tokenHash);
                $stmt->execute();
                $resetId = $db->insert_id;

                // If the email didn't go out, remove the link so they can try again right away
                if (!sendResetEmail($user["name"], $user["email"], $token)) {
                    $stmt = $db->prepare("DELETE FROM password_resets WHERE id = ?");
                    $stmt->bind_param('i', $resetId);
                    $stmt->execute();
                }
            }

            // Show the same message whether or not the email has an account
            $sent = true;
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot your password | Shiver</title>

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

                <?php if ($sent) { ?>

                    <!-- Same message for every email, so nobody can find out who has an account -->
                    <p class="eyebrow">Your account</p>
                    <h1>Check your email</h1>
                    <p>If that email has an account, we sent a link to reset the password. It works for one hour.</p>

                <?php } else { ?>

                    <p class="eyebrow">Your account</p>
                    <h1>Forgot your password?</h1>
                    <p class="apply-subtitle">Enter your email and we'll send you a link to pick a new one.</p>

                    <!-- The form sends to this same page -->
                    <form action="forgot-password.php" method="post">
                        <div class="form-field">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" maxlength="255" autocomplete="username" value="<?php echo htmlspecialchars($email); ?>" required>
                            <?php showError($errors, "email"); ?>
                        </div>

                        <button type="submit">Send reset link</button>
                    </form>

                <?php } ?>

                <div class="login-links">
                    <p><a href="login.php">Back to Log in</a></p>
                </div>

            </div>
        </section>
    </main>

    <?php require __DIR__."/../shared/shiver-footer.php"; ?>
</body>
</html>