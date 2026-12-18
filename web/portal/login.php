<?php
    // Open this visitor's session. This has to come before any HTML
    session_start();

    // Show errors while building. Change the first 1 to 0 before turning in
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);

    // Same safety headers as set-password.php
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: same-origin");

    require_once __DIR__."/../dashboard/db.php";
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

    // Only runs after someone presses Log in
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $email = cleanField("email");

        // The password is not cleaned, so it's checked exactly as typed
        $password = $_POST["password"] ?? "";

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors["email"] = "Please enter a valid email address.";
        }
        if (!is_string($password) || $password === "") {
            $errors["password"] = "Please enter your password.";
        }

        // Only check the database if both boxes are filled in correctly
        if (count($errors) === 0) {
            // Find this person, the shop they own (if any), and their rep spot (if any).
            // Active shops come first, so a paused shop only opens when it's all they have
            $stmt = $db->prepare("SELECT users.id, users.password_hash,
                (SELECT shops.id FROM shops
                    WHERE shops.owner_user_id = users.id
                    ORDER BY shops.id LIMIT 1) AS owner_shop_id,
                (SELECT reps.id FROM reps
                    WHERE reps.user_id = users.id AND reps.status IN ('active', 'paused')
                    ORDER BY reps.status = 'active' DESC, reps.id LIMIT 1) AS rep_id
                FROM users
                WHERE users.email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            // If there's no such person or no password yet, use an empty one that never matches
            $savedHash = $user["password_hash"] ?? "";
            $passwordIsRight = password_verify($password, $savedHash);

            // They also have to own a shop or be a rep, active or paused
            $isOwner = isset($user["owner_shop_id"]);
            $isRep = isset($user["rep_id"]);
            $canLogIn = $passwordIsRight && ($isOwner || $isRep);

            // Save this try: 1 means it worked, 0 means it didn't
            $success = $canLogIn ? 1 : 0;
            $ipAddress = $_SERVER["REMOTE_ADDR"];
            $stmt = $db->prepare("INSERT INTO login_attempts (email, ip_address, success)
                VALUES (?, ?, ?)");
            $stmt->bind_param('ssi', $email, $ipAddress, $success);
            $stmt->execute();

            if ($canLogIn) {
                // Give the session a new id, so an old one can't be reused
                session_regenerate_id(true);

                // Remember who logged in. A spot they don't have is saved as NULL
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["owner_shop_id"] = $user["owner_shop_id"];
                $_SESSION["rep_id"] = $user["rep_id"];

                // Shop owners go to the dashboard, reps go to the portal
                if ($isOwner) {
                    header("Location: ../dashboard/index.php");
                } else {
                    // The first time a rep logs in, show Onboarding. After that, go to Home
                    $stmt = $db->prepare("SELECT onboarded_at FROM reps WHERE id = ?");
                    $stmt->bind_param('i', $user["rep_id"]);
                    $stmt->execute();
                    $seenOnboarding = $stmt->get_result()->fetch_assoc()["onboarded_at"];

                    if ($seenOnboarding === null) {
                        header("Location: onboarding.php");
                    } else {
                        header("Location: home.php");
                    }
                }
                exit;
            }

            // Same message for a wrong email or a wrong password
            $errors["form"] = "Email or password is incorrect.";
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in | Shiver</title>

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

                <p class="eyebrow">Welcome back</p>
                <h1>Log in</h1>
                <p class="apply-subtitle">For shop owners and PR reps.</p>

                <?php showError($errors, "form"); ?>

                <!-- The form sends to this same page -->
                <form action="login.php" method="post">
                    <div class="form-field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" maxlength="255" autocomplete="username" value="<?php echo htmlspecialchars($email); ?>" required>
                        <?php showError($errors, "email"); ?>
                    </div>

                    <div class="form-field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" autocomplete="current-password" required>
                        <?php showError($errors, "password"); ?>
                    </div>

                    <button type="submit">Log in</button>
                </form>

                <div class="login-links">
                    <p><a href="forgot-password.php">Forgot your password?</a></p>
                    <p>Have an invite code? <a href="set-password.php">Create your account</a></p>
                    <p>Not a rep yet? Ask your shop for their Join link.</p>
                </div>

            </div>
        </section>
    </main>

    <?php require __DIR__."/../shared/shiver-footer.php"; ?>
</body>
</html>