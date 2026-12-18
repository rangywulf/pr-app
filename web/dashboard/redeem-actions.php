<?php
    // Handles Approve, Reject, Refund, and Redeem points requests from redeem.js (always replies in JSON)
    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    header("Content-Type: application/json");

    // Adds up all of a rep's points (earned minus redeemed)
    function getBalance($db, $repId) {
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) AS balance FROM point_transactions WHERE rep_id = ?");
        $stmt->bind_param('i', $repId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()["balance"];
    }

    // The reward's name, or "Custom: ..." when there's no catalog reward (same as getRewardLabel in logic.js)
    function rewardLabel($rewardName, $note) {
        if ($rewardName === null) {
            return "Custom: ".$note;
        }
        return $rewardName;
    }

    // Checks the note on how to claim a reward (used by Approve and Redeem points). It's optional, so a blank one becomes NULL
    function readClaimNote($input) {
        // Anything that isn't plain text (like an array) becomes blank
        $claimNote = is_string($input["claimNote"] ?? null) ? trim($input["claimNote"]) : "";
        if (mb_strlen($claimNote) > 255) {
            throw new Exception("The note can be up to 255 characters");
        }
        if ($claimNote === "") {
            return null;
        }
        return $claimNote;
    }

    // Read what redeem.js sent, like {"action": "approve", "redemptionId": 3}
    $input = json_decode(file_get_contents("php://input"), true);
    $action = $input["action"] ?? "";
    $reply = array("ok" => true);

    try {
        $db->begin_transaction();

        if ($action === "approve") {
            $claimNote = readClaimNote($input);

            // Load the request and its reward name, but only if it's pending AND belongs to this shop
            $redemptionId = (int) ($input["redemptionId"] ?? 0);
            $stmt = $db->prepare("SELECT redemption_requests.rep_id, redemption_requests.points,
                redemption_requests.note, rewards.name AS reward_name
                FROM redemption_requests
                JOIN reps ON redemption_requests.rep_id = reps.id
                LEFT JOIN rewards ON redemption_requests.reward_id = rewards.id
                WHERE redemption_requests.id = ? AND reps.shop_id = ? AND redemption_requests.status = 'pending' FOR UPDATE");
            $stmt->bind_param('ii', $redemptionId, $shopId);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();
            if ($request === null) {
                throw new Exception("Request not found or already reviewed");
            }

            // Make sure the rep still has enough points
            if (getBalance($db, $request["rep_id"]) < $request["points"]) {
                throw new Exception("Not enough points");
            }

            // Take the points (a negative amount)
            $reason = "Redeemed: ".rewardLabel($request["reward_name"], $request["note"]);
            $amount = -$request["points"];
            $stmt = $db->prepare("INSERT INTO point_transactions (rep_id, post_id, amount, reason) VALUES (?, NULL, ?, ?)");
            $stmt->bind_param('iis', $request["rep_id"], $amount, $reason);
            $stmt->execute();
            $transactionId = $db->insert_id;

            // Mark the request approved, save the claim note, and link it to the points row it created
            $stmt = $db->prepare("UPDATE redemption_requests
                SET status = 'approved', reviewed_at = NOW(), point_transaction_id = ?, claim_note = ? WHERE id = ?");
            $stmt->bind_param('isi', $transactionId, $claimNote, $redemptionId);
            $stmt->execute();
            } elseif ($action === "reject") {
                $redemptionId = (int) ($input["redemptionId"] ?? 0);

                // A reason is required. Anything that isn't plain text (like an array) becomes blank
                $reason = is_string($input["reason"] ?? null) ? trim($input["reason"]) : "";
                if ($reason === "") {
                    throw new Exception("Add a reason");
                }
                if (mb_strlen($reason) > 255) {
                    throw new Exception("The reason can be up to 255 characters");
                }

            // Mark it rejected, but only if it's pending AND belongs to this shop (no points change)
            $stmt = $db->prepare("UPDATE redemption_requests JOIN reps ON redemption_requests.rep_id = reps.id
                SET redemption_requests.status = 'rejected', redemption_requests.reviewed_at = NOW(),
                redemption_requests.rejection_reason = ?
                WHERE redemption_requests.id = ? AND reps.shop_id = ? AND redemption_requests.status = 'pending'");
            $stmt->bind_param('sii', $reason, $redemptionId, $shopId);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                throw new Exception("Request not found or already reviewed");
            }
        } elseif ($action === "refund") {
            // Load the approved redemption and its reward name, but only if it belongs to this shop
            $redemptionId = (int) ($input["redemptionId"] ?? 0);
            $stmt = $db->prepare("SELECT redemption_requests.rep_id, redemption_requests.points,
                redemption_requests.note, rewards.name AS reward_name
                FROM redemption_requests
                JOIN reps ON redemption_requests.rep_id = reps.id
                LEFT JOIN rewards ON redemption_requests.reward_id = rewards.id
                WHERE redemption_requests.id = ? AND reps.shop_id = ? AND redemption_requests.status = 'approved'");
            $stmt->bind_param('ii', $redemptionId, $shopId);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();
            if ($request === null) {
                throw new Exception("Redemption not found or not approved");
            }

            // Give the points back (a positive amount)
            $reason = "Reversed: ".rewardLabel($request["reward_name"], $request["note"]);
            $stmt = $db->prepare("INSERT INTO point_transactions (rep_id, post_id, amount, reason) VALUES (?, NULL, ?, ?)");
            $stmt->bind_param('iis', $request["rep_id"], $request["points"], $reason);
            $stmt->execute();

            // Mark it reversed (it keeps its original reviewed date)
            $stmt = $db->prepare("UPDATE redemption_requests SET status = 'reversed' WHERE id = ?");
            $stmt->bind_param('i', $redemptionId);
            $stmt->execute();
        
        } elseif ($action === "redeem") {
            // Read what the owner picked in the Redeem points popup
            $repId = (int) ($input["repId"] ?? 0);
            $rewardId = $input["rewardId"] ?? null;
            $note = null;
            $claimNote = readClaimNote($input);

            // The rep must belong to this shop and not be invited
            $stmt = $db->prepare("SELECT id FROM reps WHERE id = ? AND shop_id = ? AND status != 'invited'");
            $stmt->bind_param('ii', $repId, $shopId);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc() === null) {
                throw new Exception("Rep not found");
            }

            if ($rewardId !== null) {
                // Catalog reward: use its cost from the database, never a cost sent by the browser
                // (only rewards still offered; ones removed in Settings are hidden with is_active = 0)
                $rewardId = (int) $rewardId;
                $stmt = $db->prepare("SELECT name, point_cost FROM rewards WHERE id = ? AND shop_id = ? AND is_active = 1");
                $stmt->bind_param('ii', $rewardId, $shopId);
                $stmt->execute();
                $reward = $stmt->get_result()->fetch_assoc();
                if ($reward === null) {
                    throw new Exception("Reward not found");
                }
                $points = (int) $reward["point_cost"];
                $label = $reward["name"];
        } else {
            // Custom reward: use the typed points and description
            $points = (int) ($input["points"] ?? 0);
            // Anything that isn't plain text (like an array) becomes blank
            $note = is_string($input["note"] ?? null) ? trim($input["note"]) : "";
            if ($points < 1 || $points > 1000) {
                throw new Exception("Points must be between 1 and 1000");
            }
            if ($note === "") {
                throw new Exception("Add a reward description");
            }
            if (mb_strlen($note) > 255) {
                throw new Exception("The reward description can be up to 255 characters");
            }
            $label = "Custom: ".$note;
        }

            // Points on hold for this rep's pending requests can't be spent twice
            $stmt = $db->prepare("SELECT COALESCE(SUM(points), 0) AS on_hold FROM redemption_requests
                WHERE rep_id = ? AND status = 'pending'");
            $stmt->bind_param('i', $repId);
            $stmt->execute();
            $onHold = (int) $stmt->get_result()->fetch_assoc()["on_hold"];
            if (getBalance($db, $repId) - $onHold < $points) {
                throw new Exception("Not enough points available");
            }

            // Take the points (a negative amount)
            $reason = "Redeemed: ".$label;
            $amount = -$points;
            $stmt = $db->prepare("INSERT INTO point_transactions (rep_id, post_id, amount, reason) VALUES (?, NULL, ?, ?)");
            $stmt->bind_param('iis', $repId, $amount, $reason);
            $stmt->execute();
            $transactionId = $db->insert_id;

            // Save the redemption as already approved, with its claim note (manual ones have no requested date)
            $stmt = $db->prepare("INSERT INTO redemption_requests
                (rep_id, reward_id, points, source, note, claim_note, status, requested_at, reviewed_at, point_transaction_id)
                VALUES (?, ?, ?, 'manual', ?, ?, 'approved', NULL, NOW(), ?)");
            $stmt->bind_param('iiissi', $repId, $rewardId, $points, $note, $claimNote, $transactionId);
            $stmt->execute();

            // Send the new redemption's id back, so the page can use the same id as the database
            $reply["redemptionId"] = $db->insert_id;
        } else {
            throw new Exception("Unknown action");
        }

        $db->commit();
        echo json_encode($reply);
    } catch (Exception $e) {
        $db->rollback();
        http_response_code(400);
        echo json_encode(array("ok" => false, "error" => $e->getMessage()));
    }