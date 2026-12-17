<?php
    // Show errors while building. Change the first 1 to 0 before turning in
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);

    // Same safety headers as apply.php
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
    $inviteCode = "";

    // The email button puts the code in the address, so fill in the box with it
    // Only letters, numbers, and dashes are allowed
    $codeFromLink = $_GET["code"] ?? "";
    if (is_string($codeFromLink) && preg_match('/^[A-Za-z0-9-]{1,20}$/', $codeFromLink)) {
        $inviteCode = $codeFromLink;
    }
    $saved = false;

    // Only runs after the rep presses Create account
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $email = cleanField("email");
        $inviteCode = cleanField("invite_code");

        // Passwords are not cleaned. If one has a space, the rep gets an error below
        $password = $_POST["password"] ?? "";
        $passwordConfirm = $_POST["password_confirm"] ?? "";

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors["email"] = "Please enter a valid email address.";
        }
        if ($inviteCode === "") {
            $errors["invite_code"] = "Please enter your invite code.";
        }

        if (!is_string($password) || !is_string($passwordConfirm)) {
            $errors["password"] = "Please enter your new password.";
        } elseif (preg_match("/\s/", $password)) {
            $errors["password"] = "Your password can't have spaces.";
        } elseif (mb_strlen($password) < 15) {
            $errors["password"] = "Your password needs at least 15 characters.";
        } elseif (strlen($password) > 72) {
            $errors["password"] = "Your password is too long.";
        } elseif ($password !== $passwordConfirm) {
            $errors["password_confirm"] = "The two passwords don't match.";
        }

        // Only look up the invite code if all four boxes passed
        if (count($errors) === 0) {
            $query = "SELECT id FROM users
                WHERE email = ? AND invite_code = ? AND invite_expires_at > NOW()";
            $stmt = $db->prepare($query);
            $stmt->bind_param('ss', $email, $inviteCode);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            // No matching row: wrong email, wrong code, or expired code
            if (!$user) {
                $errors["form"] = "That email and invite code don't match, or the code has expired. Check both, or ask your shop for a new one.";
            } else {
                try {
                    // Both updates save together, or neither one does
                    $db->begin_transaction();

                    // Scramble the password so the real one is never stored
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                    // Save it, and clear the code so it can't be used again
                    $stmt = $db->prepare("UPDATE users
                        SET password_hash = ?, invite_code = NULL, invite_expires_at = NULL
                        WHERE id = ?");
                    $stmt->bind_param('si', $passwordHash, $user["id"]);
                    $stmt->execute();

                    // Change the rep from invited to active
                    $stmt = $db->prepare("UPDATE reps SET status = 'active'
                        WHERE user_id = ? AND status = 'invited'");
                    $stmt->bind_param('i', $user["id"]);
                    $stmt->execute();

                    $db->commit();
                    $saved = true;
                } catch (mysqli_sql_exception $e) {
                    $db->rollback();
                    $errors["form"] = "Sorry, we couldn't save your password. Please try again later.";
                }
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create your account | Shiver</title>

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

                    <!-- The password was saved: show this message -->
                    <p class="eyebrow">You're all set</p>
                    <h1>Password saved!</h1>
                    <p>You can log in to your PR team portal now.</p>
                    <a class="button-link" href="login.php">Log in</a>

                <?php } else { ?>

                    <!-- Not saved yet: show the form -->
                    <p class="eyebrow">PR team portal</p>
                    <h1>Create your account</h1>
                    <p class="apply-subtitle">Enter the invite code your shop gave you, then pick a password.</p>

                    <?php showError($errors, "form"); ?>

                    <!-- The form sends to this same page -->
                    <form action="set-password.php" method="post">
                        <div class="form-field">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" maxlength="255" autocomplete="username" value="<?php echo htmlspecialchars($email); ?>" required>
                            <?php showError($errors, "email"); ?>
                        </div>

                        <div class="form-field">
                            <label for="invite_code">Invite code</label>
                            <input type="text" id="invite_code" name="invite_code" maxlength="20" autocomplete="off" value="<?php echo htmlspecialchars($inviteCode); ?>" required>
                            <?php showError($errors, "invite_code"); ?>
                        </div>

                        <div class="form-field">
                            <label for="password">New password (at least 15 characters, use dashes instead of spaces)</label>
                            <input type="password" id="password" name="password" minlength="15" maxlength="72" autocomplete="new-password" required>
                            <?php showError($errors, "password"); ?>
                        </div>

                        <div class="form-field">
                            <label for="password_confirm">Type your new password again</label>
                            <input type="password" id="password_confirm" name="password_confirm" minlength="15" maxlength="72" autocomplete="new-password" required>
                            <?php showError($errors, "password_confirm"); ?>
                        </div>

                        <button type="submit">Create account</button>
                    </form>

                <?php } ?>

            </div>
        </section>
    </main>

    <?php require __DIR__."/../shared/shiver-footer.php"; ?>
</body>
</html>