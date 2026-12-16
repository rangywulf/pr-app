<?php
    // Deletes one of the rep's own posts, if it's waiting or wasn't approved.
    // The row stays in the database as 'removed', so the shop's log is complete
    require_once __DIR__."/rep-info.php";

    $postId = $_POST["post_id"] ?? "";
    $postId = is_string($postId) ? (int) $postId : 0;
    $sentToken = $_POST["csrf_token"] ?? "";
    $savedToken = $_SESSION["csrf_token"] ?? "";
    $deleted = 0;

    // Only a form sent from our own page, with the right secret token, can delete
    if ($_SERVER["REQUEST_METHOD"] === "POST" && is_string($sentToken)
        && $savedToken !== "" && hash_equals($savedToken, $sentToken)) {

        // Find the post, but only if it belongs to this rep and has no points yet
        $stmt = $db->prepare("SELECT screenshot_path FROM posts
            WHERE id = ? AND rep_id = ? AND status IN ('pending', 'rejected')");
        $stmt->bind_param("ii", $postId, $repId);
        $stmt->execute();
        $post = $stmt->get_result()->fetch_assoc();

        if ($post !== null) {
            // Check the status again here, in case it was approved a moment ago
            $stmt = $db->prepare("UPDATE posts SET status = 'removed', screenshot_path = NULL
                WHERE id = ? AND rep_id = ? AND status IN ('pending', 'rejected')");
            $stmt->bind_param("ii", $postId, $repId);
            $stmt->execute();

            if ($stmt->affected_rows === 1) {
                $deleted = 1;

                // Delete the picture too
                $picture = __DIR__."/../dashboard/".$post["screenshot_path"];
                if (!empty($post["screenshot_path"]) && is_file($picture)) {
                    unlink($picture);
                }
            }
        }
    }

    // Go back to the list and say what happened
    header("Location: submit.php?deleted=".$deleted."#your-posts");
    exit;