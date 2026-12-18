<?php
    // Hide error details from visitors; log them instead
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);

    require_once __DIR__."/page.php";
    require_once __DIR__."/current-shop.php";   // $ownerId, $shopId
    require_once __DIR__."/db.php";             // $db
    require_once __DIR__."/../shared/change-email.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $accountpage = new Page();
    $accountpage->title = "Account settings";

    // Make a secret token once per login. Only our own forms know it
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    // Escape a value for HTML; NULL becomes ""
    function e($value) {
        return htmlspecialchars($value ?? "", ENT_QUOTES);
    }

    // Get what was typed in a box. Anything that isn't plain text counts as blank
    function readBox($name) {
        $value = $_POST[$name] ?? "";
        return is_string($value) ? $value : "";
    }

    // Show the red message for one box, if it has one
    function showBoxError($errors, $box) {
        if (isset($errors[$box])) {
            echo '<p class="form-error" role="alert">'.e($errors[$box]).'</p>';
        }
    }

    // The owner's name, email, and scrambled password
    $stmt = $db->prepare("SELECT name, email, password_hash FROM users WHERE id = ?");
    $stmt->bind_param('i', $ownerId);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();

    $errors = [];
    $typedName = $account["name"];
    $typedEmail = "";

    // A message saved right before the page reloaded. Show it once, then forget it
    $doneMessage = $_SESSION["owner_account_done"] ?? "";
    unset($_SESSION["owner_account_done"]);

    // Which button was clicked: name or email.
    // Nothing happens unless the form has the right token
    $action = "";
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        if (hash_equals($_SESSION["csrf_token"], readBox("csrf_token"))) {
            $action = readBox("action");
        } else {
            $errors["form"] = "Your form expired. Try again.";
        }
    }

    // ============ Save a new name ============
    if ($action === "name") {
        // Turn extra spaces and line breaks into one space
        $typedName = preg_replace('/\s+/u', ' ', trim(readBox("name"))) ?? "";

        if ($typedName === "") {
            $errors["name"] = "Enter your name.";
        } elseif (!preg_match('/^.{1,100}$/u', $typedName)) {
            $errors["name"] = "Use 100 characters or fewer.";
        } else {
            $stmt = $db->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->bind_param('si', $typedName, $ownerId);
            $stmt->execute();

            $_SESSION["owner_account_done"] = "Your name is saved.";
            header("Location: account.php");
            exit;
        }
    }

    // ============ Start changing an email ============
    if ($action === "email") {
        $typedEmail = trim(readBox("new_email"));

        // Never trim a password
        $password = readBox("password");

        if (!filter_var($typedEmail, FILTER_VALIDATE_EMAIL) || strlen($typedEmail) > 255) {
            $errors["new_email"] = "Enter an email address, like name@example.com.";
        } elseif (strcasecmp($typedEmail, $account["email"]) === 0) {
            $errors["new_email"] = "That's already your email.";
        }

        if ($password === "") {
            $errors["password"] = "Enter your password.";
        } elseif (!password_verify($password, $account["password_hash"] ?? "")) {
            $errors["password"] = "Incorrect password.";
        }

        // Two accounts can't share an email
        if (count($errors) === 0) {
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param('s', $typedEmail);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                $errors["new_email"] = "You can't use that email. Try a different one.";
            }
        }

        // Only one link a minute, so nobody's inbox gets flooded
        if (count($errors) === 0) {
            $stmt = $db->prepare("SELECT id FROM email_changes
                WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 MINUTE");
            $stmt->bind_param('i', $ownerId);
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
            $stmt->bind_param('iss', $ownerId, $typedEmail, $tokenHash);
            $stmt->execute();

            if (sendChangeEmail($account["name"], $typedEmail, $token)) {
                header("Location: account.php");
                exit;
            }

            // It didn't send, so take the new email back out
            $stmt = $db->prepare("DELETE FROM email_changes WHERE user_id = ?");
            $stmt->bind_param('i', $ownerId);
            $stmt->execute();
            $errors["new_email"] = "We couldn't send the link. Try again in a few minutes.";
        }
    }

    // Is a new email still waiting to be confirmed?
    $stmt = $db->prepare("SELECT new_email FROM email_changes WHERE user_id = ? AND expires_at > NOW()");
    $stmt->bind_param('i', $ownerId);
    $stmt->execute();
    $waitingEmail = $stmt->get_result()->fetch_assoc()["new_email"] ?? "";

    ob_start();
?>

    <!-- Page content: everything unique to Account settings -->
    <main class="page-content">
        <header class="page-header">
            <div class="page-header-text">
                <h1>Account settings</h1>
            </div>
        </header>

        <?php if ($doneMessage !== ""): ?>
            <p class="account-done" role="status"><?= e($doneMessage) ?></p>
        <?php endif; ?>

        <?php showBoxError($errors, "form"); ?>

        <!-- Name -->
        <section class="panel account-panel">
            <form method="post" action="account.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                <input type="hidden" name="action" value="name">
                <h2>Your name</h2>

                <div class="form-field">
                    <label for="name">Name</label>
                    <input type="text" id="name" name="name" maxlength="100" autocomplete="name" required value="<?= e($typedName) ?>">
                    <?php showBoxError($errors, "name"); ?>
                </div>

                <button type="submit" class="button-link">Save name</button>
            </form>
        </section>

        <!-- Email -->
        <section class="panel account-panel">
            <form method="post" action="account.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                <input type="hidden" name="action" value="email">
                <h2>Your email</h2>
                <p class="account-hint">You log in with <?= e($account["email"]) ?></p>

                <?php if ($waitingEmail !== ""): ?>
                    <div class="account-waiting" role="status">
                        <strong>Check <?= e($waitingEmail) ?></strong>
                        <p class="account-hint">Click the link we sent there to finish. Keep logging in with your old email until then.</p>
                    </div>
                <?php endif; ?>

                <div class="account-pair">
                    <div class="form-field">
                        <label for="new_email">New email</label>
                        <input type="email" id="new_email" name="new_email" maxlength="255" autocomplete="email" required value="<?= e($typedEmail) ?>">
                        <?php showBoxError($errors, "new_email"); ?>
                    </div>

                    <div class="form-field">
                        <label for="password">Your password</label>
                        <input type="password" id="password" name="password" autocomplete="current-password" required>
                        <?php showBoxError($errors, "password"); ?>
                    </div>
                </div>

                <button type="submit" class="button-link">Send link</button>
            </form>
        </section>
    </main>
<?php
    $accountpage->content = ob_get_clean();
    $accountpage->Display();