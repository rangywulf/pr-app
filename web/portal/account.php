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

    // Which button was clicked: name, email, pause, or resume.
    // Nothing happens unless the form has the right token
    $action = "";
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        if (tokenIsRight()) {
            $action = cleanBox($_POST["action"] ?? "");
        } else {
            $errors["form"] = "Your form expired. Try again.";
        }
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

    // Pause or resume a shop
    if ($action === "pause" || $action === "resume") {
        $pickedRepId = filter_var($_POST["rep_id"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

        if ($pickedRepId !== false) {
            if ($action === "pause") {
                // Only their own shop, and only if it's active
                $stmt = $db->prepare("UPDATE reps
                    SET status = 'paused', paused_by = 'rep', paused_at = NOW()
                    WHERE id = ? AND user_id = ? AND status = 'active'");
            } else {
                // Only their own shop, and only if they're the one who paused it
                $stmt = $db->prepare("UPDATE reps
                    SET status = 'active', paused_by = NULL, paused_at = NULL
                    WHERE id = ? AND user_id = ? AND status = 'paused' AND paused_by = 'rep'");
            }
            $stmt->bind_param("ii", $pickedRepId, $userId);
            $stmt->execute();

            // Only say it worked if something really changed
            if ($stmt->affected_rows === 1) {
                // Find the shop's name for the message
                foreach ($repShops as $repShop) {
                    if ((int) $repShop["rep_id"] === $pickedRepId) {
                        $_SESSION["account_done"] = $action === "pause"
                            ? "You paused ".$repShop["shop_name"]."."
                            : "You're active at ".$repShop["shop_name"]." again.";
                    }
                }
            }
        }

        header("Location: account.php");
        exit;
    }

    // Every shop this person reps for, and who paused it
    $pauseShops = [];
    $timezone = new DateTimeZone($rep["timezone"] ?: "America/Denver");
    $stmt = $db->prepare("SELECT reps.id AS rep_id, reps.status, reps.paused_by,
            UNIX_TIMESTAMP(reps.paused_at) AS paused_time, shops.shop_name
        FROM reps
        JOIN shops ON shops.id = reps.shop_id
        WHERE reps.user_id = ? AND reps.status IN ('active', 'paused')
        ORDER BY shops.shop_name");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    foreach ($stmt->get_result() as $row) {
        // Show the date in the shop's time zone, like Dec 17, 2026
        $row["paused_date"] = "";
        if ($row["paused_time"] !== null) {
            $row["paused_date"] = (new DateTime("@".(int) $row["paused_time"]))->setTimezone($timezone)->format("M j, Y");
        }
        $pauseShops[] = $row;
    }

    // Is a new email still waiting to be confirmed?
    $stmt = $db->prepare("SELECT new_email FROM email_changes WHERE user_id = ? AND expires_at > NOW()");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $waitingEmail = $stmt->get_result()->fetch_assoc()["new_email"] ?? "";

    // The same hidden token goes in every form on this page
    $tokenBox = '<input type="hidden" name="csrf_token" value="'.htmlspecialchars($_SESSION["csrf_token"]).'">';

    $pageTitle = "Account settings";
    require __DIR__."/../shared/portal-header.php";
?>

    <main class="container submit-page account-page">
        <h1>Account settings</h1>

        <?php if ($doneMessage !== "") { ?>
            <p class="submit-done" role="status"><?php echo htmlspecialchars($doneMessage); ?></p>
        <?php } ?>

        <?php showBoxError($errors, "form"); ?>

        <!-- Name -->
        <form class="submit-box" action="account.php" method="post">
            <?php echo $tokenBox; ?>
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
            <?php echo $tokenBox; ?>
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

        <!-- Shops -->
        <section class="submit-box">
            <div>
                <h2>Shops you rep for</h2>
                <p class="field-hint">Need a break? Pause a shop and come back when you're ready.</p>
            </div>

            <div class="pause-list">
                <?php foreach ($pauseShops as $shop) { ?>
                    <div class="pause-row">
                        <div class="pause-info">
                            <strong><?php echo htmlspecialchars($shop["shop_name"]); ?></strong>

                            <?php if ($shop["status"] === "active") { ?>
                                <p class="field-hint">Active</p>
                            <?php } elseif ($shop["paused_by"] === "rep") { ?>
                                <p class="field-hint">Paused by you on <?php echo htmlspecialchars($shop["paused_date"]); ?></p>
                            <?php } else { ?>
                                <p class="field-hint">Paused by the shop. Contact them if you have questions.</p>
                            <?php } ?>
                        </div>

                        <?php if ($shop["status"] === "active") { ?>
                            <!-- Opens the popup below -->
                            <button type="button" class="cancel-button pause-button" data-rep-id="<?php echo (int) $shop["rep_id"]; ?>" data-shop-name="<?php echo htmlspecialchars($shop["shop_name"]); ?>">Pause</button>
                        <?php } elseif ($shop["paused_by"] === "rep") { ?>
                            <form action="account.php" method="post">
                                <?php echo $tokenBox; ?>
                                <input type="hidden" name="action" value="resume">
                                <input type="hidden" name="rep_id" value="<?php echo (int) $shop["rep_id"]; ?>">
                                <button type="submit" class="button-link request-button">Resume</button>
                            </form>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </section>

        <!-- Popup that asks before pausing. portal.js fills in the shop -->
        <dialog class="delete-modal" id="pause-modal" aria-labelledby="pause-title">
            <form action="account.php" method="post">
                <?php echo $tokenBox; ?>
                <input type="hidden" name="action" value="pause">
                <input type="hidden" name="rep_id" id="pause-rep-id" value="">

                <h2 id="pause-title">Pause this shop?</h2>
                <p>While you're paused:</p>
                <ul>
                    <li>You can't submit posts or earn points</li>
                    <li>You keep your points and can still redeem them</li>
                    <li>Other shops you rep for don't change</li>
                </ul>

                <div class="delete-actions">
                    <button type="button" class="button-link button-secondary" id="cancel-pause">Cancel</button>
                    <button type="submit" class="button-link">Pause</button>
                </div>
            </form>
        </dialog>
    </main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>