<?php
    // Handles Add rep, Send new code, Change status, Bonus points, and Remove rep requests from reps.js
    // (always replies in JSON, never a web page)

    // Hide error details from visitors; log them instead (security checklist #8)
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);

    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";
    require_once __DIR__."/../shared/invite-codes.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Tell the browser the reply is JSON
    header("Content-Type: application/json");

    // Only accept POST (checklist #1)
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(array("ok" => false, "error" => "POST only"));
        exit;
    }

    // Trimmed text; anything that isn't plain text (missing, or an array) becomes ""
    function textOf($value) {
        return is_string($value) ? trim($value) : "";
    }

    // Read what reps.js sent, like {"action": "add", "name": "Ben Green", "email": "ben@example.com"}
    $input = json_decode(file_get_contents("php://input"), true);
    if (!is_array($input)) {
        $input = array();
    }
    $action = textOf($input["action"] ?? null);
    $reply = array("ok" => true);

    // Who to email once everything is saved (stays null when there's no email to send)
    $personToEmail = null;

    try {
        $db->begin_transaction();

        if ($action === "add") {
            // 1. Check the name and email (checklist #3 and #4)
            $name  = textOf($input["name"] ?? null);
            $email = textOf($input["email"] ?? null);
            if ($name === "" || mb_strlen($name) > 255) {
                throw new Exception("Enter the rep's name");
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new Exception("Enter a valid email");
            }

            // 2. Find their user account by email, or create one (same as Approve)
            $stmt = $db->prepare("SELECT id, password_hash FROM users WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            if ($user !== null) {
                // Already has an account (maybe from another shop), so reuse it
                $userId = $user['id'];

                // Stop if they're already on this shop's team
                $stmt = $db->prepare("SELECT id FROM reps WHERE user_id = ? AND shop_id = ?");
                $stmt->bind_param('ii', $userId, $shopId);
                $stmt->execute();
                if ($stmt->get_result()->fetch_assoc() !== null) {
                    throw new Exception("This person is already on your team");
                }
            } else {
                // New person: create an account with no password yet
                $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, NULL, 'rep')");
                $stmt->bind_param('ss', $name, $email);
                $stmt->execute();
                $userId = $db->insert_id;
            }

            // 3. No password yet: give them an invite code. Has a password: they can log in right away
            $invite = null;
            $repStatus = "active";
            if ($user === null || !hasPassword($user['password_hash'])) {
                $invite = giveInviteCode($db, $userId);
                $repStatus = "invited";
            }

            // 4. Codes like BENG10. If this shop already has that one, it uses more of the last name
            $codeBase = makeCodeBase($db, $shopId, $name);
            $prCode = $codeBase."10";
            $discountCode = $codeBase."30";
            $referralCode = $codeBase."REF";

            // 5. Create the rep for this shop (checklist #6)
            $stmt = $db->prepare("INSERT INTO reps (user_id, shop_id, pr_code, discount_code, referral_code, status)
                VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('iissss', $userId, $shopId, $prCode, $discountCode, $referralCode, $repStatus);
            $stmt->execute();

            // Send back the new id, codes, and status, so the page matches the database
            $reply["repId"] = $db->insert_id;
            $reply["prCode"] = $prCode;
            $reply["discountCode"] = $discountCode;
            $reply["status"] = $repStatus;
            $personToEmail = array("name" => $name, "email" => $email, "invite" => $invite);
        } elseif ($action === "new_code") {
            // Send new code: only for this shop's invited reps who don't have a password yet
            $repId = (int) ($input["repId"] ?? 0);
            $stmt = $db->prepare("SELECT users.id, users.name, users.email, users.password_hash
                FROM reps JOIN users ON reps.user_id = users.id
                WHERE reps.id = ? AND reps.shop_id = ? AND reps.status = 'invited'");
            $stmt->bind_param('ii', $repId, $shopId);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            if ($user === null) {
                throw new Exception("This rep doesn't need a code");
            }
            if (hasPassword($user['password_hash'])) {
                throw new Exception("This rep already has a password. Change their status to Active.");
            }
            $invite = giveInviteCode($db, $user['id']);
            $personToEmail = array("name" => $user['name'], "email" => $user['email'], "invite" => $invite);
        } elseif ($action === "status") {
            // Change a rep's status (checklist #5: only these 3 are allowed)
            $repId = (int) ($input["repId"] ?? 0);
            $status = textOf($input["status"] ?? null);
            $allowedStatuses = array("active", "paused", "inactive");
            if (!in_array($status, $allowedStatuses, true)) {
                throw new Exception("Pick a status from the list");
            }

            // The rep must belong to this shop
            $stmt = $db->prepare("SELECT id FROM reps WHERE id = ? AND shop_id = ?");
            $stmt->bind_param('ii', $repId, $shopId);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc() === null) {
                throw new Exception("Rep not found");
            }

            // Remember that the owner paused them, so the rep can't resume on their own.
            // Any other status clears who paused them, and when
            $pausedBy = $status === "paused" ? "owner" : null;
            $stmt = $db->prepare("UPDATE reps
                SET status = ?, paused_by = ?, paused_at = IF(? = 'paused', NOW(), NULL)
                WHERE id = ? AND shop_id = ?");
            $stmt->bind_param('sssii', $status, $pausedBy, $status, $repId, $shopId);
            $stmt->execute();
        
        } elseif ($action === "bonus") {
            // Owner gives an Active rep extra points with a reason
            $repId = (int) ($input["repId"] ?? 0);
            $points = filter_var($input["points"] ?? null, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1, "max_range" => 1000)));
            $reason = textOf($input["reason"] ?? null);
            if ($points === false) {
                throw new Exception("Points must be a whole number from 1 to 1000");
            }
            if ($reason === "" || mb_strlen($reason) > 100) {
                throw new Exception("Add a reason (up to 100 characters)");
            }

            // The rep must belong to this shop and be Active (paused and inactive reps don't earn points)
            $stmt = $db->prepare("SELECT id FROM reps WHERE id = ? AND shop_id = ? AND status = 'active'");
            $stmt->bind_param('ii', $repId, $shopId);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc() === null) {
                throw new Exception("Bonus points can only go to Active reps");
            }

            // Add the points to their history (no post, so post_id is empty)
            $fullReason = "Bonus: ".$reason;
            $stmt = $db->prepare("INSERT INTO point_transactions (rep_id, post_id, amount, reason) VALUES (?, NULL, ?, ?)");
            $stmt->bind_param('iis', $repId, $points, $fullReason);
            $stmt->execute();
            
        } elseif ($action === "remove") {
            // Permanently delete a rep and everything that belongs to them at this shop
            $repId = (int) ($input["repId"] ?? 0);

            // The rep must belong to this shop
            $stmt = $db->prepare("SELECT user_id FROM reps WHERE id = ? AND shop_id = ?");
            $stmt->bind_param('ii', $repId, $shopId);
            $stmt->execute();
            $rep = $stmt->get_result()->fetch_assoc();
            if ($rep === null) {
                throw new Exception("Rep not found");
            }
            $userId = $rep['user_id'];

            // Delete in order, so nothing is left pointing at a row that's gone:
            // redemptions point at points history, points history points at posts, everything points at the rep
            $deletes = array(
                "DELETE FROM redemption_requests WHERE rep_id = ?",
                "DELETE FROM point_transactions WHERE rep_id = ?",
                "DELETE FROM posts WHERE rep_id = ?",
                "DELETE FROM code_sales WHERE rep_id = ?",
                // Their application stays in the Applications history (its own retention setting deletes it later)
                "UPDATE applications SET rep_id = NULL WHERE rep_id = ?",
                "UPDATE applications SET referred_by_rep_id = NULL WHERE referred_by_rep_id = ?",
                "DELETE FROM reps WHERE id = ?"
            );
            foreach ($deletes as $query) {
                $stmt = $db->prepare($query);
                $stmt->bind_param('i', $repId);
                $stmt->execute();
            }

            // Delete their user account too, but only if they're a rep with no other shops
            $stmt = $db->prepare("SELECT COUNT(*) AS shops_left FROM reps WHERE user_id = ?");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            if ((int) $stmt->get_result()->fetch_assoc()['shops_left'] === 0) {
                $stmt = $db->prepare("DELETE FROM social_accounts WHERE user_id = ?");
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role = 'rep'");
                $stmt->bind_param('i', $userId);
                $stmt->execute();
            }
        } else {
            throw new Exception("Unknown action");
        }

        $db->commit();
    } catch (mysqli_sql_exception $e) {
        // Database problem: undo everything, log the details, send a plain message
        $db->rollback();
        error_log("rep-actions.php: ".$e->getMessage());
        http_response_code(400);
        echo json_encode(array("ok" => false, "error" => "Something went wrong. Nothing was changed."));
        exit;
    } catch (Exception $e) {
        // One of our own checks failed: undo everything, send its message
        $db->rollback();
        http_response_code(400);
        echo json_encode(array("ok" => false, "error" => $e->getMessage()));
        exit;
    }

    // Only send the email after everything is saved. The popup shows what comes back
    if ($personToEmail !== null) {
        $reply["invite"] = emailNewRep($db, $shopId, $personToEmail["name"], $personToEmail["email"], $personToEmail["invite"]);
    }
    echo json_encode($reply);