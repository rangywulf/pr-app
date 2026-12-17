<?php
    // Checks the login, then loads the rep and their shop into $rep
    require_once __DIR__."/rep-info.php";
    require_once __DIR__."/../shared/change-email.php";

    $errors = [];
    $typedName = $rep["name"];
    $typedEmail = "";

    // A message saved right before the page reloaded. Show it once, then forget it
    $doneMessage = $_SESSION["account_done"] ?? "";
    unset($_SESSION["account_done"]);

    // Get what was typed in a box. Anything that isn't plain text counts as blank
    function cleanBox($value) {
        return is_string($value) ? trim($value) : "";
    }

    // Show the red message for one box, if it has one
    function showBoxError($errors, $box) {
        if (isset($errors[$box])) {
            echo '<p class="field-error">'.htmlspecialchars($errors[$box]).'</p>';
        }
    }

    // Which Save button was clicked: name or email
    $action = "";
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $action = cleanBox($_POST["action"] ?? "");
    }

    // Save a new name
    if ($action === "name") {
        // Turn extra spaces and line breaks into one space
        $typedName = preg_replace('/\s+/u', ' ', cleanBox($_POST["name"] ?? "")) ?? "";

        if ($typedName === "") {
            $errors["name"] = "Enter your name.";
        } elseif (!preg_match('/^.{1,100}$/u', $typedName)) {
            $errors["name"] = "Use 100 characters or fewer.";
        } else {
            $stmt = $db->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $typedName, $userId);
            $stmt->execute();

            $_SESSION["account_done"] = "Your name is saved.";
            header("Location: account.php");
            exit;
        }
    }

    // Start changing an email
    if ($action === "email") {
        $typedEmail = cleanBox($_POST["new_email"] ?? "");

        // Never trim a password
        $password = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";

        if (!filter_var($typedEmail, FILTER_VALIDATE_EMAIL) || strlen($typedEmail) > 255) {
            $errors["new_email"] = "Enter an email address, like name@example.com.";
        } elseif (strcasecmp($typedEmail, $rep["email"]) === 0) {
            $errors["new_email"] = "That's already your email.";
        }

        // Compare their password with the scrambled one in the database
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $savedPassword = $stmt->get_result()->fetch_assoc()["password_hash"] ?? "";

        if ($password === "") {
            $errors["password"] = "Enter your password.";
        } elseif (!password_verify($password, $savedPassword)) {
            $errors["password"] = "Incorrect password.";
        }

        // Two accounts can't share an email
        if (count($errors) === 0) {
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $typedEmail);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                $errors["new_email"] = "You can't use that email. Try a different one.";
            }
        }

        // Only one link a minute, so nobody's inbox gets flooded
        if (count($errors) === 0) {
            $stmt = $db->prepare("SELECT id FROM email_changes
                WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 MINUTE");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                $errors["new_email"] = "We just sent a link. Wait a minute, then try again.";
            }
        }

        if (count($errors) === 0) {
            // A random code for the link. The database only gets a scrambled copy
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash("sha256", $token);

            // Put the new email in the waiting room. REPLACE removes an older one first
            $stmt = $db->prepare("REPLACE INTO email_changes (user_id, new_email, token_hash, expires_at)
                VALUES (?, ?, ?, NOW() + INTERVAL 1 HOUR)");
            $stmt->bind_param("iss", $userId, $typedEmail, $tokenHash);
            $stmt->execute();

            if (sendChangeEmail($rep["name"], $typedEmail, $token)) {
                header("Location: account.php");
                exit;
            }

            // It didn't send, so take the new email back out
            $stmt = $db->prepare("DELETE FROM email_changes WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $errors["new_email"] = "We couldn't send the link. Try again in a few minutes.";
        }
    }

    // Is a new email still waiting to be confirmed?
    $stmt = $db->prepare("SELECT new_email FROM email_changes WHERE user_id = ? AND expires_at > NOW()");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $waitingEmail = $stmt->get_result()->fetch_assoc()["new_email"] ?? "";

    $pageTitle = "Account settings";
    require __DIR__."/../shared/portal-header.php";
?>

    <main class="container submit-page account-page">
        <h1>Account settings</h1>

        <?php if ($doneMessage !== "") { ?>
            <p class="submit-done" role="status"><?php echo htmlspecialchars($doneMessage); ?></p>
        <?php } ?>

        <!-- Name -->
        <form class="submit-box" action="account.php" method="post">
            <input type="hidden" name="action" value="name">
            <h2>Your name</h2>

            <div class="submit-field">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" maxlength="100" autocomplete="name" required value="<?php echo htmlspecialchars($typedName); ?>">
                <?php showBoxError($errors, "name"); ?>
            </div>

            <div class="submit-bottom">
                <button type="submit" class="button-link submit-button">Save name</button>
            </div>
        </form>

        <!-- Email -->
        <form class="submit-box" action="account.php" method="post">
            <input type="hidden" name="action" value="email">
            <div>
                <h2>Your email</h2>
                <p class="field-hint">You log in with <?php echo htmlspecialchars($rep["email"]); ?></p>
            </div>

            <?php if ($waitingEmail !== "") { ?>
                <div class="account-waiting" role="status">
                    <strong>Check <?php echo htmlspecialchars($waitingEmail); ?></strong>
                    <p class="field-hint">Click the link we sent there to finish. Keep logging in with your old email until then.</p>
                </div>
            <?php } ?>

            <div class="submit-pair">
                <div class="submit-field">
                    <label for="new_email">New email</label>
                    <input type="email" id="new_email" name="new_email" maxlength="255" autocomplete="email" required value="<?php echo htmlspecialchars($typedEmail); ?>">
                    <?php showBoxError($errors, "new_email"); ?>
                </div>

                <div class="submit-field">
                    <label for="password">Your password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                    <?php showBoxError($errors, "password"); ?>
                </div>
            </div>

            <div class="submit-bottom">
                <button type="submit" class="button-link submit-button">Send link</button>
            </div>
        </form>
    </main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>