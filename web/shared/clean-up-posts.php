<?php
    // Removes this shop's posts that were rejected more than 30 days ago.
    // The row stays in the database as 'removed', but the screenshot is deleted
    function cleanUpPosts($db, $shopId) {
        // Find the old rejected posts
        $stmt = $db->prepare("SELECT posts.id, posts.screenshot_path
            FROM posts JOIN reps ON posts.rep_id = reps.id
            WHERE reps.shop_id = ? AND posts.status = 'rejected'
            AND posts.reviewed_at < NOW() - INTERVAL 30 DAY");
        $stmt->bind_param("i", $shopId);
        $stmt->execute();
        $oldPosts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($oldPosts as $post) {
            // Mark it removed
            $stmt = $db->prepare("UPDATE posts SET status = 'removed', screenshot_path = NULL
                WHERE id = ? AND status = 'rejected'");
            $stmt->bind_param("i", $post["id"]);
            $stmt->execute();

            // Delete its picture, if it had one
            $picture = __DIR__."/../dashboard/".$post["screenshot_path"];
            if ($stmt->affected_rows === 1 && !empty($post["screenshot_path"]) && is_file($picture)) {
                unlink($picture);
            }
        }
    }