<?php
    // Steps for inviting a rep. Used by Approve (applications.php) and Add rep (rep-actions.php)
    require_once __DIR__."/welcome-email.php";

    // True when a real password is saved (real ones are scrambled and start with $)
    function hasPassword($passwordHash) {
        return substr($passwordHash ?? "", 0, 1) === '$';
    }

    // Makes a random code like K7QM-4XPR (no 0, O, 1, I, or L, since they look alike)
    function makeInviteCode() {
        $characters = "ABCDEFGHJKMNPQRSTUVWXYZ23456789";
        $code = "";
        for ($i = 0; $i < 8; $i++) {
            if ($i === 4) {
                $code .= "-";
            }
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }
        return $code;
    }

    // Saves a new 7-day invite code for a user, and returns the code and its end date
    // Only use this for someone with no password yet, because it clears the password
    function giveInviteCode($db, $userId) {
        // Pick another code in the very rare case that someone already has this one
        do {
            $code = makeInviteCode();
            $stmt = $db->prepare("SELECT id FROM users WHERE invite_code = ?");
            $stmt->bind_param('s', $code);
            $stmt->execute();
        } while ($stmt->get_result()->fetch_assoc() !== null);

        // MySQL sets the date, because set-password.php checks it with MySQL's clock
        $stmt = $db->prepare("UPDATE users
            SET password_hash = NULL, invite_code = ?, invite_expires_at = DATE_ADD(NOW(), INTERVAL 7 DAY)
            WHERE id = ?");
        $stmt->bind_param('si', $code, $userId);
        $stmt->execute();

        $stmt = $db->prepare("SELECT DATE_FORMAT(invite_expires_at, '%M %e, %Y') AS expires_on FROM users WHERE id = ?");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return array("code" => $code, "expiresOn" => $row['expires_on']);
    }

    // Finds the start of a rep's codes that nobody else in this shop has
    // Ben Green: BENG, then BENGR, then BENGRE...
    function makeCodeBase($db, $shopId, $name) {
        $nameParts = explode(" ", trim($name));
        $first = strtoupper(preg_replace("/[^A-Za-z]/", "", $nameParts[0]));
        $last = "";
        if (count($nameParts) > 1) {
            $last = strtoupper(preg_replace("/[^A-Za-z]/", "", end($nameParts)));
        }
        if ($first.$last === "") {
            $first = "REP";
        }

        // Every choice to try, shortest first
        $choices = array();
        if ($last === "") {
            $choices[] = $first;
        }
        for ($length = 1; $length <= strlen($last); $length++) {
            $choices[] = $first.substr($last, 0, $length);
        }
        // If the whole name is taken too, add a letter to the end
        foreach (range("A", "Z") as $letter) {
            $choices[] = $first.$last.$letter;
        }

        foreach ($choices as $choice) {
            $prCode = $choice."10";
            $discountCode = $choice."30";
            $referralCode = $choice."REF";
            $stmt = $db->prepare("SELECT id FROM reps
                WHERE shop_id = ? AND (pr_code = ? OR discount_code = ? OR referral_code = ?)");
            $stmt->bind_param('isss', $shopId, $prCode, $discountCode, $referralCode);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc() === null) {
                return $choice;
            }
        }
        throw new Exception("No free rep code for this name");
    }

    // Emails the rep from the shop, and returns what the popup should show
    // $invite is null when the rep already has a password
    function emailNewRep($db, $shopId, $name, $email, $invite) {
        // The shop's name, and the owner's email for replies
        $stmt = $db->prepare("SELECT shops.shop_name, users.email
            FROM shops JOIN users ON shops.owner_user_id = users.id
            WHERE shops.id = ?");
        $stmt->bind_param('i', $shopId);
        $stmt->execute();
        $shop = $stmt->get_result()->fetch_assoc();

        $code = $invite['code'] ?? null;
        $expiresOn = $invite['expiresOn'] ?? null;
        $sent = sendWelcomeEmail($name, $email, $shop['shop_name'], $shop['email'], $code, $expiresOn);

        return array(
            "name" => $name,
            "email" => $email,
            "code" => $code,
            "expiresOn" => $expiresOn,
            "sent" => $sent
        );
    }