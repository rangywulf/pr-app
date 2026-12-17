<?php
// Sends one email from Shiver. Any page can use this.

// Load the 3 PHPMailer files
require_once __DIR__ . "/phpmailer/Exception.php";
require_once __DIR__ . "/phpmailer/PHPMailer.php";
require_once __DIR__ . "/phpmailer/SMTP.php";

// Lets us write "PHPMailer" instead of its long full name
use PHPMailer\PHPMailer\PHPMailer;

// Returns true if Resend accepted the email, false if something went wrong
function sendShiverEmail($toEmail, $toName, $subject, $html, $text, $replyTo = null)
{
    // Load the email settings
    $config = require __DIR__ . "/mail-config.php";

    // true means "tell me when something goes wrong"
    $mail = new PHPMailer(true);

    try {
        // Connect to Resend
        $mail->isSMTP();
        $mail->Host = $config["host"];
        $mail->Port = $config["port"];
        $mail->SMTPAuth = true;
        $mail->Username = $config["username"];
        $mail->Password = $config["password"];

        // Scramble the connection so nobody can read the key on the way
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

        // Give up after 15 seconds instead of freezing the page
        $mail->Timeout = 15;

        // Who it's from, who gets it, and where replies go
        $mail->setFrom($config["from_email"], $config["from_name"]);
        $mail->addAddress($toEmail, $toName);
        $mail->addReplyTo($replyTo ?? $config["reply_to"]);

        // The message: a styled version, and a plain one as a backup
        $mail->CharSet = "UTF-8";
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $text;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Save the reason in the PHP error log, never on the page
        error_log("Shiver email failed: " . $e->getMessage());
        return false;
    }
}