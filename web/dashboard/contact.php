<?php
    // Hide error details from visitors; log them instead (security checklist #8)
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);

    require_once __DIR__."/page.php";
    require_once __DIR__."/current-shop.php";   // $shopId
    require_once __DIR__."/db.php";             // $db, fetchForShop()

    $contactpage = new Page();
    $contactpage->title = "Contact us";

    // Topics the dropdown offers, and the only ones the page accepts (checklist #5)
    $topics = ["General", "Feature idea", "Feedback", "Other"];

    // Escape a value for HTML; NULL becomes "" (checklist #7)
    function e($value) {
        return htmlspecialchars($value ?? "", ENT_QUOTES);
    }

    $errors  = [];
    $topic   = "";
    $message = "";

    // ============ Save a new message when the form is sent ============
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Clean the fields (checklist #2)
        // is_string(): treat anything that isn't plain text (like an array) as blank
        $topic   = is_string($_POST['topic'] ?? null) ? trim($_POST['topic']) : "";
        $message = is_string($_POST['message'] ?? null) ? str_replace("\r\n", "\n", trim($_POST['message'])) : "";
        $sentToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : "";

        // Nothing gets saved unless the form has the right token
        if (!hash_equals($_SESSION["csrf_token"], $sentToken)) {
            $errors[] = "Your form expired. Try again.";
        }

        // Check them (checklist #3 and #5)
        if (!in_array($topic, $topics, true)) {
            $errors[] = "Pick a topic from the list.";
        }
        if ($message === "") {
            $errors[] = "Please write a message.";
        } else if (mb_strlen($message) > 5000) {
            $errors[] = "Message can be up to 5,000 characters.";
        }

        // Only save when nothing is wrong (checklist #9)
        if (count($errors) === 0) {
            // Reply address = the shop owner's account email
            $ownerRows = fetchForShop($db,
                "SELECT u.email
                 FROM shops s JOIN users u ON u.id = s.owner_user_id
                 WHERE s.id = ?", $shopId);
            $replyEmail = $ownerRows[0]['email'] ?? "";

            // Prepared statement (checklist #6)
            $stmt = $db->prepare(
                "INSERT INTO contact_messages (shop_id, topic, message, reply_email)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("isss", $shopId, $topic, $message, $replyEmail);
            $stmt->execute();

            // Redirect so refreshing the page doesn't send it twice
            header('Location: contact.php?sent=1');
            exit;
        }
    }
    ob_start();
?>

    <!-- Page content: everything unique to Contact us -->
    <main class="page-content">
        <!-- Page title, and subtitle -->
        <header class="page-header">
            <div class="page-header-text">
                <h1>Contact us</h1>
                <p class="page-subtitle">Questions, ideas, or anything else. We read every message.</p>
            </div>
        </header>

        <!-- Contact form -->
        <section class="panel feedback-panel">
            <?php if (isset($_GET['sent'])): ?>
                <div class="feedback-thanks">
                    <h2>Thanks! We got your message.</h2>
                    <p>If it needs an answer, we'll reply to your account email.</p>
                    <a href="contact.php" class="button-link">Send another message</a>
                </div>
            <?php else: ?>
            <form method="post" action="contact.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                <h2>Send us a message</h2>

                <!-- Problems from the last try (form keeps what was typed) -->
                <?php if (count($errors) > 0): ?>
                    <p class="form-error"><?= e(implode(" ", $errors)) ?></p>
                <?php endif; ?>

                <div class="form-field">
                    <label for="topic">Topic</label>
                    <select id="topic" name="topic">
                        <?php foreach ($topics as $option): ?>
                            <option <?= $option === $topic ? "selected" : "" ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows="4" maxlength="5000" required><?= e($message) ?></textarea>
                </div>
                <button type="submit" class="button-link">Send message</button>
            </form>
            <?php endif; ?>
        </section>
    </main>
<?php
    $contactpage->content = ob_get_clean();
    $contactpage->Display();
?>