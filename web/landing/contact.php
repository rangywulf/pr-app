<?php
    // Open this visitor's session. This has to come before any HTML
    session_start();

    // Hide error details from visitors; log them instead
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);

    // Same safety headers as the Login page
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: same-origin");

    require_once __DIR__."/../dashboard/db.php";
    require_once __DIR__."/../shared/send-mail.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Make a secret token. Only our own forms know it
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    // Topics the dropdown offers, and the only ones the page accepts
    $topics = ["Question", "Something isn't working", "Feature idea", "Feedback", "Other"];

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
    $name = "";
    $email = "";
    $topic = "";
    $message = "";

    // ============ Find out who this is, if they're logged in ============
    $shopId = null;
    $who = "Not logged in";
    $backLink = "index.php";
    $backText = "Back to Shiver";

    if (isset($_SESSION["user_id"])) {
        // Fill in their name and email for them
        $stmt = $db->prepare("SELECT name, email FROM users WHERE id = ?");
        $stmt->bind_param('i', $_SESSION["user_id"]);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $name = $user["name"] ?? "";
        $email = $user["email"] ?? "";

        // Find the shop they own, or the shop they rep for
        $shop = null;
        if (isset($_SESSION["owner_shop_id"])) {
            $stmt = $db->prepare("SELECT id, shop_name FROM shops WHERE id = ?");
            $stmt->bind_param('i', $_SESSION["owner_shop_id"]);
            $stmt->execute();
            $shop = $stmt->get_result()->fetch_assoc();
            $role = "Shop owner";
            $backLink = "../dashboard/index.php";
            $backText = "Back to your dashboard";
        } elseif (isset($_SESSION["rep_id"])) {
            $stmt = $db->prepare("SELECT shops.id, shops.shop_name
                FROM reps JOIN shops ON shops.id = reps.shop_id
                WHERE reps.id = ?");
            $stmt->bind_param('i', $_SESSION["rep_id"]);
            $stmt->execute();
            $shop = $stmt->get_result()->fetch_assoc();
            $role = "PR rep";
            $backLink = "../portal/home.php";
            $backText = "Back to your portal";
        }

        if ($shop) {
            $shopId = $shop["id"];
            $who = $role.", ".$shop["shop_name"];
        }
    }

    // ============ Save and email the message when the form is sent ============
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $name = cleanField("name");
        $email = cleanField("email");
        $topic = cleanField("topic");

        // The message keeps its line breaks, so it isn't cleaned the same way
        $message = is_string($_POST["message"] ?? null) ? trim($_POST["message"]) : "";
        $message = str_replace("\r\n", "\n", $message);

        // Make sure the form came from our own page
        $sentToken = $_POST["csrf_token"] ?? "";
        if (!is_string($sentToken) || !hash_equals($_SESSION["csrf_token"], $sentToken)) {
            $errors["form"] = "Your form expired. Try again.";
        }

        // Check each box
        if ($name === "") {
            $errors["name"] = "Please enter your name.";
        } elseif (mb_strlen($name) > 100) {
            $errors["name"] = "Your name can be up to 100 characters.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            $errors["email"] = "Please enter a valid email address.";
        }
        if (!in_array($topic, $topics, true)) {
            $errors["topic"] = "Pick a topic from the list.";
        }
        if ($message === "") {
            $errors["message"] = "Please write a message.";
        } elseif (mb_strlen($message) > 5000) {
            $errors["message"] = "Your message can be up to 5,000 characters.";
        }

        // Only save when nothing is wrong
        if (count($errors) === 0) {
            try {
                $stmt = $db->prepare("INSERT INTO contact_messages
                    (shop_id, name, topic, message, reply_email)
                    VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('issss', $shopId, $name, $topic, $message, $email);
                $stmt->execute();
                $messageId = $db->insert_id;

                // Count the messages from the last day
                $result = $db->query("SELECT COUNT(*) AS total FROM contact_messages
                    WHERE created_at > NOW() - INTERVAL 1 DAY");
                $sentToday = (int) $result->fetch_assoc()["total"];

                // Stop emailing after 50 a day, so spam can't use up the emails
                // Shiver needs for invite codes and password resets.
                // Messages past 50 are still saved in the database
                if ($sentToday <= 50) {
                    $subject = "Contact Us #$messageId: $topic";

                    // Styled version, with safe copies of everything they typed
                    $html = "<p><strong>Name:</strong> ".htmlspecialchars($name)."</p>"
                        ."<p><strong>Email:</strong> ".htmlspecialchars($email)."</p>"
                        ."<p><strong>Who:</strong> ".htmlspecialchars($who)."</p>"
                        ."<p><strong>Topic:</strong> ".htmlspecialchars($topic)."</p>"
                        ."<p>".nl2br(htmlspecialchars($message))."</p>";

                    // Plain version, for email apps that don't show styles
                    $text = "Name: $name\nEmail: $email\nWho: $who\nTopic: $topic\n\n$message";

                    // Replies go to the person who wrote the message
                    sendShiverEmail("support@kelpkin.tech", "Shiver support", $subject, $html, $text, $email);
                }

                // Redirect so refreshing the page doesn't send it twice
                header("Location: contact.php?sent=1");
                exit;
            } catch (mysqli_sql_exception $e) {
                // Save the reason in the PHP error log, never on the page
                error_log("Contact message failed: ".$e->getMessage());
                $errors["form"] = "Your message didn't send. Try again.";
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | Shiver</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Shiver's colors, then the landing page's styles, then the card and form styles -->
    <link rel="stylesheet" href="css/brand.css">
    <link rel="stylesheet" href="css/landing.css">
    <link rel="stylesheet" href="css/apply.css">
</head>

<body class="shiver-page">
    <?php require __DIR__."/../shared/shiver-header.php"; ?>

    <main>
        <section class="apply-section">
            <div class="container apply-card">

                <?php if (isset($_GET["sent"])) { ?>

                    <!-- The message was sent -->
                    <p class="eyebrow">Contact Us</p>
                    <h1>Thanks! We got your message.</h1>
                    <p>If it needs an answer, we'll email you.</p>
                    <a class="back-link" href="<?php echo $backLink; ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><?php echo $backText; ?></a>

                <?php } else { ?>

                    <p class="eyebrow">Contact Us</p>
                    <h1>Send us a message</h1>
                    <p class="apply-subtitle">Questions, ideas, or something not working? We read every message.</p>

                    <?php showError($errors, "form"); ?>

                    <!-- The form sends to this same page -->
                    <form action="contact.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                        <div class="form-field">
                            <label for="name">Your name</label>
                            <input type="text" id="name" name="name" maxlength="100" autocomplete="name" value="<?php echo htmlspecialchars($name); ?>" required>
                            <?php showError($errors, "name"); ?>
                        </div>

                        <div class="form-field">
                            <label for="email">Your email</label>
                            <input type="email" id="email" name="email" maxlength="255" autocomplete="email" value="<?php echo htmlspecialchars($email); ?>" required>
                            <?php showError($errors, "email"); ?>
                        </div>

                        <div class="form-field">
                            <label for="topic">Topic</label>
                            <select id="topic" name="topic">
                                <?php foreach ($topics as $option) { ?>
                                    <option <?php echo $option === $topic ? "selected" : ""; ?>><?php echo htmlspecialchars($option); ?></option>
                                <?php } ?>
                            </select>
                            <?php showError($errors, "topic"); ?>
                        </div>

                        <div class="form-field">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" rows="5" maxlength="5000" required><?php echo htmlspecialchars($message); ?></textarea>
                            <?php showError($errors, "message"); ?>
                        </div>

                        <button type="submit">Send message</button>
                    </form>

                <?php } ?>

            </div>
        </section>
    </main>

    <?php require __DIR__."/../shared/shiver-footer.php"; ?>
</body>
</html>