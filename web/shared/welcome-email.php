<?php
// The welcome email a rep gets when a shop approves them

require_once __DIR__ . "/send-mail.php";

// $inviteCode is null when the rep already has a password
// Returns true if the email was sent, false if it wasn't
function sendWelcomeEmail($repName, $repEmail, $shopName, $ownerEmail, $inviteCode, $expiresOn)
{
    $config = require __DIR__ . "/mail-config.php";

    // Use just the first name: "Robin Scherbatsky" becomes "Robin"
    $firstName = explode(" ", trim($repName))[0];

    // Safe copies for the styled version, so nobody can sneak code into the email
    $safeName = htmlspecialchars($firstName);
    $safeShop = htmlspecialchars($shopName);

    $subject = "Welcome to the $shopName PR team!";

    // The middle part depends on whether they need a code
    if ($inviteCode !== null) {
        $buttonText = "Set up my account";
        $buttonLink = $config["portal_url"] . "/set-password.php?code=" . $inviteCode;

        $middleHtml = "
            <p>To get started, use this invite code to set your password:</p>
            <p style='margin:24px 0; padding:16px; background:#eee6d7; border-radius:8px; text-align:center; font-size:26px; font-weight:bold; letter-spacing:3px;'>$inviteCode</p>";

        $middleText = "To get started, use this invite code to set your password:\n\n"
            . "$inviteCode\n\n"
            . "Set up your account here: $buttonLink";

        $endingHtml = "<p>Your code works until $expiresOn. If it runs out or you have any questions, please reach out to $safeShop and we'll be happy to send you a new one.</p>";
        $endingText = "Your code works until $expiresOn. If it runs out or you have any questions, please reach out to $shopName and we'll be happy to send you a new one.";
    } else {
        $buttonText = "Log in";
        $buttonLink = $config["portal_url"] . "/login.php";

        $middleHtml = "<p>You already have a Shiver account, so there's nothing to set up. Just log in with the password you use now.</p>";
        $middleText = "You already have a Shiver account, so there's nothing to set up. Just log in with the password you use now.\n\n"
            . "Log in here: $buttonLink";

        $endingHtml = "<p>If you have any questions, please reach out to $safeShop and we'll be happy to help.</p>";
        $endingText = "If you have any questions, please reach out to $shopName and we'll be happy to help.";
    }

    // The styled version. Email apps often ignore CSS files, so the styles go right on each tag
    $html = "
    <div style='background:#f5f1ea; padding:32px 16px; font-family:Arial, sans-serif; font-size:16px; line-height:1.6; color:#124049;'>
        <div style='max-width:520px; margin:0 auto; padding:32px; background:#ffffff; border-radius:12px;'>
            <h1 style='margin:0 0 20px; font-size:24px; line-height:1.3;'>Welcome to the team, $safeName!</h1>
            <p>Thank you so much for applying to the $safeShop PR team. We loved getting to know you through your application, and we're so happy to have you with us!</p>
            <p>Your support means a lot to a small shop like ours, and we can't wait to see what you share.</p>
            $middleHtml
            <p style='margin:28px 0; text-align:center;'>
                <a href='$buttonLink' style='display:inline-block; padding:14px 28px; background:#124049; color:#ffffff; border-radius:8px; text-decoration:none; font-weight:bold;'>$buttonText</a>
            </p>
            $endingHtml
            <p style='margin-bottom:0;'>Thank you for being part of this with us,<br><strong>The $safeShop team</strong></p>
        </div>
    </div>";

    // The plain version, for email apps that don't show styles
    $text = "Hi $firstName,\n\n"
        . "Thank you so much for applying to the $shopName PR team. We loved getting to know you through your application, and we're so happy to have you with us!\n\n"
        . "Your support means a lot to a small shop like ours, and we can't wait to see what you share.\n\n"
        . "$middleText\n\n"
        . "$endingText\n\n"
        . "Thank you for being part of this with us,\n"
        . "The $shopName team";

    // The last one sends replies to the shop owner
    return sendShiverEmail($repEmail, $repName, $subject, $html, $text, $ownerEmail);
}