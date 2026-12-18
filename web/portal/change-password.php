<?php
    // Checks the login, then loads the rep and their shop into $rep
    require_once __DIR__."/rep-info.php";

    $errors = [];

    // A message saved right before the page reloaded. Show it once, then forget it
    $doneMessage = $_SESSION["password_done"] ?? "";
    unset($_SESSION["password_done"]);

    // Get a password exactly as typed. Anything that isn't plain text counts as blank
    function readPassword($name) {
        $value = $_POST[$name] ?? "";
        return is_string($value) ? $value : "";
    }

    // Show the red message for one box, if it has one
    function showBoxError($errors, $box) {
        if (isset($errors[$box])) {
            echo '<p class="field-error" role="alert">'.htmlspecialchars($errors[$box]).'</p>';
        }
    }

    // Only runs after someone presses Change password
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $currentPassword = readPassword("current_password");
        $newPassword = readPassword("new_password");
        $confirmPassword = readPassword("confirm_password");

        if (!tokenIsRight()) {
            $errors["form"] = "Your form expired. Try again.";
        }

        // Compare their current password with the scrambled one in the database
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $savedPassword = $stmt->get_result()->fetch_assoc()["password_hash"] ?? "";

        if ($currentPassword === "") {
            $errors["current_password"] = "Enter your current password.";
        } elseif (!password_verify($currentPassword, $savedPassword)) {
            $errors["current_password"] = "Incorrect password.";
        }

        // Same password rules as reset-password.php
        if ($newPassword === "") {
            $errors["new_password"] = "Enter a new password.";
        } elseif (preg_match('/\s/', $newPassword)) {
            $errors["new_password"] = "Your password can't have spaces.";
        } elseif (mb_strlen($newPassword) < 15) {
            $errors["new_password"] = "Your password needs at least 15 characters.";
        } elseif (strlen($newPassword) > 72) {
            $errors["new_password"] = "Your password is too long.";
        } elseif ($newPassword === $currentPassword) {
            $errors["new_password"] = "Pick a different password.";
        } elseif ($newPassword !== $confirmPassword) {
            $errors["confirm_password"] = "The passwords don't match.";
        }

        if (count($errors) === 0) {
            try {
                // Both changes save together, or neither one does
                $db->begin_transaction();

                // Scramble the password so the real one is never stored
                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->bind_param("si", $passwordHash, $userId);
                $stmt->execute();

                // Any reset links still in their inbox stop working
                $stmt = $db->prepare("DELETE FROM password_resets WHERE user_id = ?");
                $stmt->bind_param("i", $userId);
                $stmt->execute();

                $db->commit();

                // Give the session a new id, so an old one can't be reused
                session_regenerate_id(true);

                $_SESSION["password_done"] = "Your password is changed.";
                header("Location: change-password.php");
                exit;
            } catch (mysqli_sql_exception $e) {
                $db->rollback();
                error_log("Change password: ".$e->getMessage());
                $errors["form"] = "Something went wrong. Try again later.";
            }
        }
    }

    $pageTitle = "Change password";
    require __DIR__."/../shared/portal-header.php";
?>

    <main class="container submit-page account-page">
        <h1>Change password</h1>

        <?php if ($doneMessage !== "") { ?>
            <p class="submit-done" role="status"><?php echo htmlspecialchars($doneMessage); ?></p>
        <?php } ?>

        <form class="submit-box" action="change-password.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
            <?php showBoxError($errors, "form"); ?>

            <div class="submit-field">
                <label for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                <?php showBoxError($errors, "current_password"); ?>
            </div>

            <div class="submit-field">
                <label for="new_password">New password</label>
                <input type="password" id="new_password" name="new_password" minlength="15" maxlength="72" autocomplete="new-password" required>
                <p class="field-hint">At least 15 characters, no spaces</p>
                <?php showBoxError($errors, "new_password"); ?>
            </div>

            <div class="submit-field">
                <label for="confirm_password">Confirm new password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="15" maxlength="72" autocomplete="new-password" required>
                <?php showBoxError($errors, "confirm_password"); ?>
            </div>

            <div class="submit-bottom">
                <button type="submit" class="button-link submit-button">Change password</button>
            </div>
        </form>
    </main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>