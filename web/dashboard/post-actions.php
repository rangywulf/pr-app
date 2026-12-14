<?php
    // Handles Approve, Reject, and Add post requests from posts.js (always replies in JSON, never a web page)
    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Tell the browser the reply is JSON
    header("Content-Type: application/json");

    // Read what posts.js sent, like {"action": "approve", "postId": 12}
    $input = json_decode(file_get_contents("php://input"), true);
    $action = $input["action"] ?? "";
    $reply = array("ok" => true);

    try {
        $db->begin_transaction();

        if ($action === "approve") {
            // Load the post, but only if it's pending AND belongs to this shop
            $postId = (int) ($input["postId"] ?? 0);
            $stmt = $db->prepare("SELECT posts.rep_id, posts.points, promos.name AS promo_name, promos.bonus_points
                FROM posts
                JOIN reps ON posts.rep_id = reps.id
                LEFT JOIN promos ON posts.promo_id = promos.id
                WHERE posts.id = ? AND reps.shop_id = ? AND posts.status = 'pending'");
            $stmt->bind_param('ii', $postId, $shopId);
            $stmt->execute();
            $post = $stmt->get_result()->fetch_assoc();
            if ($post === null) {
                throw new Exception("Post not found or already reviewed");
            }

            // Mark it approved
            $stmt = $db->prepare("UPDATE posts SET status = 'approved', reviewed_at = NOW() WHERE id = ?");
            $stmt->bind_param('i', $postId);
            $stmt->execute();

            // Give the rep the points saved on the post (never points sent by the browser)
            $stmt = $db->prepare("INSERT INTO point_transactions (rep_id, post_id, amount, reason)
                VALUES (?, ?, ?, 'Post logged')");
            $stmt->bind_param('iii', $post["rep_id"], $postId, $post["points"]);
            $stmt->execute();
            
            // Promo bonus, as its own row so the history shows it
            if ($post["bonus_points"] !== null && $post["bonus_points"] > 0) {
                $reason = "Promo bonus: ".$post["promo_name"];
                $stmt = $db->prepare("INSERT INTO point_transactions (rep_id, post_id, amount, reason) VALUES (?, NULL, ?, ?)");
                $stmt->bind_param('iis', $post["rep_id"], $post["bonus_points"], $reason);
                $stmt->execute();
            }
        } elseif ($action === "reject") {
            // Mark it rejected, but only if it's pending AND belongs to this shop
            $postId = (int) ($input["postId"] ?? 0);
            $stmt = $db->prepare("UPDATE posts JOIN reps ON posts.rep_id = reps.id
                SET posts.status = 'rejected', posts.reviewed_at = NOW()
                WHERE posts.id = ? AND reps.shop_id = ? AND posts.status = 'pending'");
            $stmt->bind_param('ii', $postId, $shopId);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                throw new Exception("Post not found or already reviewed");
            }
        } elseif ($action === "add") {
            // Read the details the owner typed into the Add post popup
            $repId = (int) ($input["repId"] ?? 0);
            $platform = strtolower(trim($input["platform"] ?? ""));
            $url = trim($input["url"] ?? "");
            $date = $input["date"] ?? "";
            $points = (int) ($input["points"] ?? 0);
            $promoId = (int) ($input["promoId"] ?? 0);
            $productId = (int) ($input["productId"] ?? 0);

            // Check everything before saving
            $allowedPlatforms = array("youtube", "tiktok", "instagram", "facebook", "threads", "substack");
            if (!in_array($platform, $allowedPlatforms)) {
                throw new Exception("Unknown platform");
            }
            if (strpos($url, "https://") !== 0) {
                throw new Exception("Link must start with https://");
            }
            if ($points < 1 || $points > 1000) {
                throw new Exception("Points must be between 1 and 1000");
            }
            $stmt = $db->prepare("SELECT id FROM reps WHERE id = ? AND shop_id = ? AND status != 'invited'");
            $stmt->bind_param('ii', $repId, $shopId);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc() === null) {
                throw new Exception("Rep not found");
            }
            
            // Promo is optional: 0 means no promo, otherwise it must belong to this shop
            $promo = null;
            if ($promoId > 0) {
                $stmt = $db->prepare("SELECT name, bonus_points FROM promos WHERE id = ? AND shop_id = ?");
                $stmt->bind_param('ii', $promoId, $shopId);
                $stmt->execute();
                $promo = $stmt->get_result()->fetch_assoc();
                if ($promo === null) {
                    throw new Exception("Promo not found");
                }
            } else {
                $promoId = null;
            }
            
            // Product is optional too: 0 means no product, otherwise it must belong to this shop (no bonus points)
            if ($productId > 0) {
                $stmt = $db->prepare("SELECT id FROM featured_products WHERE id = ? AND shop_id = ?");
                $stmt->bind_param('ii', $productId, $shopId);
                $stmt->execute();
                if ($stmt->get_result()->fetch_assoc() === null) {
                    throw new Exception("Product not found");
                }
            } else {
                $productId = null;
            }

            // Save the post as approved, with the date the owner picked as the posted date
            $stmt = $db->prepare("INSERT INTO posts (rep_id, platform, url, points, detected_by, status, submitted_at, reviewed_at, promo_id, product_id)
                VALUES (?, ?, ?, ?, 'owner', 'approved', ?, NOW(), ?, ?)");
            $stmt->bind_param('issisii', $repId, $platform, $url, $points, $date, $promoId, $productId);
            $stmt->execute();
            $newPostId = $db->insert_id;

            // Give the rep the points
            $stmt = $db->prepare("INSERT INTO point_transactions (rep_id, post_id, amount, reason)
                VALUES (?, ?, ?, 'Post logged by owner')");
            $stmt->bind_param('iii', $repId, $newPostId, $points);
            $stmt->execute();
            
            // Promo bonus, as its own row so the history shows it
            if ($promo !== null && $promo["bonus_points"] > 0) {
                $reason = "Promo bonus: ".$promo["name"];
                $stmt = $db->prepare("INSERT INTO point_transactions (rep_id, post_id, amount, reason) VALUES (?, NULL, ?, ?)");
                $stmt->bind_param('iis', $repId, $promo["bonus_points"], $reason);
                $stmt->execute();
            }
            
            $reply["postId"] = $newPostId; 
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