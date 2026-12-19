<?php
    // Saves and cancels reward requests. Only redeem.php loads this file

    // Stop if someone opens this file by itself
    if (!isset($db, $repId, $shopId)) {
        http_response_code(404);
        exit;
    }

    // Read one form value as text. Anything that isn't text becomes blank
    function readPostField($name) {
        $value = $_POST[$name] ?? "";
        return is_string($value) ? trim($value) : "";
    }

    // Get the rep's total, on hold, and available points
    function getRepPoints($db, $repId) {
        // Total: everything earned minus everything redeemed
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM point_transactions WHERE rep_id = ?");
        $stmt->bind_param("i", $repId);
        $stmt->execute();
        $total = (int) $stmt->get_result()->fetch_assoc()["total"];

        // On hold: points in requests that are still waiting
        $stmt = $db->prepare("SELECT COALESCE(SUM(points), 0) AS on_hold FROM redemption_requests
            WHERE rep_id = ? AND status = 'pending'");
        $stmt->bind_param("i", $repId);
        $stmt->execute();
        $onHold = (int) $stmt->get_result()->fetch_assoc()["on_hold"];

        return ["total" => $total, "on_hold" => $onHold, "available" => $total - $onHold];
    }

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $action = readPostField("action");

        if (!hash_equals($_SESSION["csrf_token"], readPostField("csrf_token"))) {
            // The secret token must match the one saved at login
            $errors["form"] = "Your form expired. Try again.";
        } elseif ($action === "request") {
            $rewardId = (int) readPostField("reward_id");

            try {
                $db->begin_transaction();

                // Lock this rep's row, so two requests at once can't spend the same points
                $stmt = $db->prepare("SELECT status FROM reps WHERE id = ? FOR UPDATE");
                $stmt->bind_param("i", $repId);
                $stmt->execute();
                $repStatus = $stmt->get_result()->fetch_assoc()["status"] ?? "";

                // The reward must be active and belong to this rep's shop
                $stmt = $db->prepare("SELECT point_cost FROM rewards WHERE id = ? AND shop_id = ? AND is_active = 1");
                $stmt->bind_param("ii", $rewardId, $shopId);
                $stmt->execute();
                $reward = $stmt->get_result()->fetch_assoc();

                if (!in_array($repStatus, ["active", "paused"], true)) {
                    // Paused reps can still use their points, but inactive ones can't
                    $errors["form"] = "You can't request rewards at this shop. Contact the shop for help.";
                } elseif (!$reward) {
                    $errors["form"] = "That reward isn't available anymore. Pick another one.";
                } else {
                    // The cost comes from the database, never from the form
                    $cost = (int) $reward["point_cost"];
                    $available = getRepPoints($db, $repId)["available"];

                    if ($available < $cost) {
                        $errors["reward_".$rewardId] = "You don't have enough available points for this reward.";
                    } else {
                        $stmt = $db->prepare("INSERT INTO redemption_requests (rep_id, reward_id, points, source, status)
                            VALUES (?, ?, ?, 'request', 'pending')");
                        $stmt->bind_param("iii", $repId, $rewardId, $cost);
                        $stmt->execute();
                        $db->commit();

                        // Reload the page, so a refresh can't send the request twice
                        header("Location: redeem.php?done=requested");
                        exit;
                    }
                }

                // Nothing was saved, so unlock the rep's row
                $db->rollback();
            } catch (Exception $e) {
                $db->rollback();
                error_log("Redeem request: ".$e->getMessage());
                $errors["form"] = "Something went wrong and your request wasn't saved. Try again.";
            }
        } elseif ($action === "cancel") {
            $requestId = (int) readPostField("request_id");

            try {
                // Delete it, but only if it belongs to this rep and is still waiting
                $stmt = $db->prepare("DELETE FROM redemption_requests
                    WHERE id = ? AND rep_id = ? AND status = 'pending'");
                $stmt->bind_param("ii", $requestId, $repId);
                $stmt->execute();

                if ($stmt->affected_rows === 1) {
                    header("Location: redeem.php?done=canceled");
                    exit;
                }
                $errors["form"] = "That request isn't waiting anymore, so it can't be canceled.";
            } catch (Exception $e) {
                error_log("Redeem cancel: ".$e->getMessage());
                $errors["form"] = "Something went wrong and your request wasn't canceled. Try again.";
            }
        } else {
            $errors["form"] = "Something went wrong. Try again.";
        }
    }