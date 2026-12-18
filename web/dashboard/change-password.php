<?php
    // Hide error details from visitors; log them instead
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);

    require_once __DIR__."/page.php";
    require_once __DIR__."/current-shop.php";   // $ownerId, $shopId
    require_once __DIR__."/db.php";             // $db
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $passwordpage = new Page();
    $passwordpage->title = "Change password";

    // Make a secret token once per login. Only our own forms know it
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    // Escape a value for HTML; NULL becomes ""
    function e($value) {
        return htmlspecialchars($value ?? "", ENT_QUOTES);
    }

    // Get a box exactly as typed. Anything that isn't plain text counts as blank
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

    $errors = [];

    // A message saved right before the page reloaded. Show it once, then forget it
    $doneMessage = $_SESSION["owner_password_done"] ?? "";
    unset($_SESSION["owner_password_done"]);

    // ============ Save a new password when the form is sent ============
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $currentPassword = readBox("current_password");
        $newPassword = readBox("new_password");
        $confirmPassword = readBox("confirm_password");

        // Nothing gets saved unless the form has the right token
        if (!hash_equals($_SESSION["csrf_token"], readBox("csrf_token"))) {
            $errors["form"] = "Your form expired. Try again.";
        }

        // Compare their current password with the scrambled one in the database
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->bind_param('i', $ownerId);
        $stmt->execute();
        $savedPassword = $stmt->get_result()->fetch_assoc()["password_hash"] ?? "";

        if ($currentPassword === "") {
            $errors["current_password"] = "Enter your current password.";
        } elseif (!password_verify($currentPassword, $savedPassword)) {
            $errors["current_password"] = "Incorrect password.";
        }

        // Same password rules as the rep portal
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
                $stmt->bind_param('si', $passwordHash, $ownerId);
                $stmt->execute();

                // Any reset links still in their inbox stop working
                $stmt = $db->prepare("DELETE FROM password_resets WHERE user_id = ?");
                $stmt->bind_param('i', $ownerId);
                $stmt->execute();

                $db->commit();

                // Give the session a new id, so an old one can't be reused
                session_regenerate_id(true);

                $_SESSION["owner_password_done"] = "Your password is changed.";
                header("Location: change-password.php");
                exit;
            } catch (mysqli_sql_exception $e) {
                $db->rollback();
                error_log("Owner change password: ".$e->getMessage());
                $errors["form"] = "Something went wrong. Try again later.";
            }
        }
    }

    ob_start();
?>

    <!-- Page content: everything unique to Change password -->
    <main class="page-content">
        <header class="page-header">
            <div class="page-header-text">
                <h1>Change password</h1>
            </div>
        </header>

        <?php if ($doneMessage !== ""): ?>
            <p class="account-done" role="status"><?= e($doneMessage) ?></p>
        <?php endif; ?>

        <section class="panel account-panel">
            <form method="post" action="change-password.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                <?php showBoxError($errors, "form"); ?>

                <div class="form-field">
                    <label for="current_password">Current password</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                    <?php showBoxError($errors, "current_password"); ?>
                </div>

                <div class="form-field">
                    <label for="new_password">New password</label>
                    <input type="password" id="new_password" name="new_password" minlength="15" maxlength="72" autocomplete="new-password" required>
                    <p class="field-hint">At least 15 characters, no spaces</p>
                    <?php showBoxError($errors, "new_password"); ?>
                </div>

                <div class="form-field">
                    <label for="confirm_password">Confirm new password</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="15" maxlength="72" autocomplete="new-password" required>
                    <?php showBoxError($errors, "confirm_password"); ?>
                </div>

                <button type="submit" class="button-link">Change password</button>
            </form>
        </section>
    </main>
<?php
    $passwordpage->content = ob_get_clean();
    $passwordpage->Display();