<?php
    // Hide error details from visitors; log them instead
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);

    require_once __DIR__."/page.php";
    require_once __DIR__."/current-shop.php";   // $shopId
    require_once __DIR__."/db.php";             // $db, fetchForShop()
    require_once __DIR__."/../shared/send-mail.php";   // sendShiverEmail()

    $supportpage = new Page();
    $supportpage->title = "Tech support";

    // Topics the dropdown offers, and the only ones the page accepts
    $topics = [
        "Something isn't working",
        "I can't figure something out",
        "My account or login",
        "Something else"
    ];

    // Escape a value for HTML; NULL becomes ""
    function e($value) {
        return htmlspecialchars($value ?? "", ENT_QUOTES);
    }

    $errors  = [];
    $topic   = "";
    $message = "";

    // ============ Save the request when the form is sent ============
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Anything that isn't plain text (like an array) counts as blank
        $token   = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : "";
        $topic   = is_string($_POST['topic'] ?? null) ? trim($_POST['topic']) : "";
        $message = is_string($_POST['message'] ?? null) ? str_replace("\r\n", "\n", trim($_POST['message'])) : "";

        // Make sure the form came from our own page
        if (!hash_equals($_SESSION["csrf_token"], $token)) {
            $errors[] = "Your form expired. Try again.";
        }
        if (!in_array($topic, $topics, true)) {
            $errors[] = "Pick a topic from the list.";
        }
        if ($message === "") {
            $errors[] = "Please tell us what happened.";
        } else if (mb_strlen($message) > 5000) {
            $errors[] = "Your message can be up to 5,000 characters.";
        }

        // Only save when nothing is wrong
        if (count($errors) === 0) {
            try {
                // Get the shop's name and the owner's account email
                $ownerRows = fetchForShop($db,
                    "SELECT s.shop_name, u.email
                     FROM shops s JOIN users u ON u.id = s.owner_user_id
                     WHERE s.id = ?", $shopId);
                $shopName   = $ownerRows[0]['shop_name'] ?? "";
                $replyEmail = $ownerRows[0]['email'] ?? "";

                // Save it with the status "open"
                $stmt = $db->prepare(
                    "INSERT INTO support_requests (shop_id, topic, message, reply_email, status, created_at)
                     VALUES (?, ?, ?, ?, 'open', NOW())"
                );
                $stmt->bind_param("isss", $shopId, $topic, $message, $replyEmail);
                $stmt->execute();
                $requestId = $db->insert_id;

                // Build the email to Shiver support
                $subject = "Support request #$requestId from $shopName";

                // Styled version: e() keeps anyone from sneaking code in,
                // and nl2br() keeps their line breaks
                $html = "<p><strong>Shop:</strong> " . e($shopName) . "</p>"
                    . "<p><strong>Email:</strong> " . e($replyEmail) . "</p>"
                    . "<p><strong>Topic:</strong> " . e($topic) . "</p>"
                    . "<p>" . nl2br(e($message)) . "</p>";

                // Plain version, for email apps that don't show styles
                $text = "Shop: $shopName\n"
                    . "Email: $replyEmail\n"
                    . "Topic: $topic\n\n"
                    . $message;

                // Replies go to the shop owner. If the email fails,
                // the request is still saved in the database
                $replyTo = $replyEmail !== "" ? $replyEmail : null;
                sendShiverEmail("support@kelpkin.tech", "Shiver support", $subject, $html, $text, $replyTo);

                // Redirect so refreshing the page doesn't send it twice
                header('Location: support.php?sent=1');
                exit;
            } catch (mysqli_sql_exception $ex) {
                // Save the reason in the PHP error log, never on the page
                error_log("Support request failed: " . $ex->getMessage());
                $errors[] = "Your request didn't send. Try again.";
            }
        }
    }
    ob_start();
?>

    <!-- Page content: everything unique to Tech support -->
    <main class="page-content support-page">
        <header class="page-header">
            <div class="page-header-text">
                <h1>Tech support</h1>
                <p class="page-subtitle">Tell us what isn't working and we'll help you fix it.</p>
            </div>
        </header>

        <?php if (isset($_GET['sent'])): ?>
            <!-- Shows after the request is sent -->
            <section class="panel feedback-panel">
                <div class="feedback-thanks">
                    <h2>Thanks! We got your request.</h2>
                    <p>We'll reply to your account email.</p>
                    <a href="help.php" class="button-link">Back to FAQ</a>
                </div>
            </section>
        <?php else: ?>
            
            <!-- Quick fixes for common problems -->
            <section class="quick-fixes">
                <h2>Try these first</h2>

                <div class="quick-fix">
                    <span class="quick-fix-icon"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i></span>
                    <div>
                        <h3>A page looks wrong or won't save</h3>
                        <p>Press <strong>Ctrl + F5</strong>, or <strong>Cmd + Shift + R</strong> on a Mac. Then try again.</p>
                    </div>
                </div>

                <div class="quick-fix">
                    <span class="quick-fix-icon"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span>
                    <div>
                        <h3>A rep's invite code doesn't work</h3>
                        <p>Codes run out after 7 days. Go to <a href="applications.php?status=approved">Applications, then Approved</a>, and click <strong>New code</strong>.</p>
                    </div>
                </div>

                <div class="quick-fix">
                    <span class="quick-fix-icon"><i class="bi bi-person-x" aria-hidden="true"></i></span>
                    <div>
                        <h3>A rep can't submit a post</h3>
                        <p>Go to <a href="reps.php">Reps</a> and click their name. Their status has to be <strong>Active</strong>.</p>
                    </div>
                </div>

                <div class="quick-fix">
                    <span class="quick-fix-icon"><i class="bi bi-image" aria-hidden="true"></i></span>
                    <div>
                        <h3>Your logo won't upload</h3>
                        <p>It has to be a PNG or JPG, up to 2 MB. You can change it in <a href="settings.php">Settings</a>.</p>
                    </div>
                </div>
            </section>

            <!-- Support form -->
            <section class="panel feedback-panel">
                <form method="post" action="support.php">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                    <h2>Send a support request</h2>

                    <!-- Problems from the last try (form keeps what was typed) -->
                    <?php if (count($errors) > 0): ?>
                        <p class="form-error" role="alert"><?= e(implode(" ", $errors)) ?></p>
                    <?php endif; ?>

                    <div class="form-field">
                        <label for="topic">What do you need help with?</label>
                        <select id="topic" name="topic">
                            <?php foreach ($topics as $option): ?>
                                <option <?= $option === $topic ? "selected" : "" ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="message">What happened?</label>
                        <textarea id="message" name="message" rows="5" maxlength="5000" required placeholder="Which page were you on? What did you click? What did you see?"><?= e($message) ?></textarea>
                        <p class="field-hint">We'll reply to your account email. Never send us your password.</p>
                    </div>
                    <button type="submit" class="button-link">Send request</button>
                </form>
            </section>
        <?php endif; ?>
    </main>
<?php
    $supportpage->content = ob_get_clean();
    $supportpage->Display();
?>