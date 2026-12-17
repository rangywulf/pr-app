<?php
// The email with a link to pick a new password

require_once __DIR__ . "/send-mail.php";

// Returns true if the email was sent, false if it wasn't
function sendResetEmail($name, $email, $token)
{
    $config = require __DIR__ . "/mail-config.php";

    // Use just the first name, with a safe copy for the styled version
    $firstName = explode(" ", trim($name))[0];
    $safeName = htmlspecialchars($firstName);

    // The address comes from the settings file, never from the visitor's browser
    $link = $config["portal_url"] . "/reset-password.php?token=" . $token;

    $subject = "Reset your Shiver password";

    // The styled version
    $html = "
    <div style='background:#f5f1ea; padding:32px 16px; font-family:Arial, sans-serif; font-size:16px; line-height:1.6; color:#124049;'>
        <div style='max-width:520px; margin:0 auto; padding:32px; background:#ffffff; border-radius:12px;'>
            <h1 style='margin:0 0 20px; font-size:24px; line-height:1.3;'>Reset your password</h1>
            <p>Hi $safeName,</p>
            <p>We got a request to reset the password for your Shiver account. Click the button to choose a new one.</p>
            <p style='margin:28px 0; text-align:center;'>
                <a href='$link' style='display:inline-block; padding:14px 28px; background:#124049; color:#ffffff; border-radius:8px; text-decoration:none; font-weight:bold;'>Reset my password</a>
            </p>
            <p>This link works for 1 hour, and only once.</p>
            <p>If you didn't ask for this, you can ignore this email. Your password won't change.</p>
            <p style='margin-bottom:0;'><strong>The Shiver team</strong></p>
        </div>
    </div>";

    // The plain version, for email apps that don't show styles
    $text = "Hi $firstName,\n\n"
        . "We got a request to reset the password for your Shiver account. Use this link to choose a new one:\n\n"
        . "$link\n\n"
        . "This link works for 1 hour, and only once.\n\n"
        . "If you didn't ask for this, you can ignore this email. Your password won't change.\n\n"
        . "The Shiver team";

    // No reply address here, so replies go to support@
    return sendShiverEmail($email, $name, $subject, $html, $text);
}