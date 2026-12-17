<?php
// The email with a link to confirm a new email address

require_once __DIR__ . "/send-mail.php";

// Sends the link to the NEW address.
// Returns true if the email was sent, false if it wasn't
function sendChangeEmail($name, $newEmail, $token)
{
    $config = require __DIR__ . "/mail-config.php";

    // Use just the first name, with a safe copy for the styled version
    $firstName = explode(" ", trim($name))[0];
    $safeName = htmlspecialchars($firstName);

    // The address comes from the settings file, never from the visitor's browser
    $link = $config["portal_url"] . "/confirm-email.php?token=" . $token;

    $subject = "Confirm your new email for Shiver";

    // The styled version
    $html = "
    <div style='background:#f5f1ea; padding:32px 16px; font-family:Arial, sans-serif; font-size:16px; line-height:1.6; color:#124049;'>
        <div style='max-width:520px; margin:0 auto; padding:32px; background:#ffffff; border-radius:12px;'>
            <h1 style='margin:0 0 20px; font-size:24px; line-height:1.3;'>Confirm your new email</h1>
            <p>Hi $safeName,</p>
            <p>You asked to use this email address for your Shiver account. Click the button to confirm it.</p>
            <p style='margin:28px 0; text-align:center;'>
                <a href='$link' style='display:inline-block; padding:14px 28px; background:#124049; color:#ffffff; border-radius:8px; text-decoration:none; font-weight:bold;'>Confirm my email</a>
            </p>
            <p>After that, you'll use this email to log in. Until then, keep using your old one.</p>
            <p>This link works for 1 hour, and only once.</p>
            <p>If you didn't ask for this, you can ignore this email. Nothing will change.</p>
            <p style='margin-bottom:0;'><strong>The Shiver team</strong></p>
        </div>
    </div>";

    // The plain version, for email apps that don't show styles
    $text = "Hi $firstName,\n\n"
        . "You asked to use this email address for your Shiver account. Use this link to confirm it:\n\n"
        . "$link\n\n"
        . "After that, you'll use this email to log in. Until then, keep using your old one.\n\n"
        . "This link works for 1 hour, and only once.\n\n"
        . "If you didn't ask for this, you can ignore this email. Nothing will change.\n\n"
        . "The Shiver team";

    // No reply address here, so replies go to support@
    return sendShiverEmail($newEmail, $name, $subject, $html, $text);
}