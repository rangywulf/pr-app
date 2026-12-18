<?php
    // Checks the Submit a Post form and saves the post. Only submit.php loads this file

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

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        // Keep what the rep typed, so it's still there if something is wrong
        $form["url"] = readPostField("url");
        $form["platform"] = readPostField("platform");
        $form["promo_id"] = (int) readPostField("promo_id");
        $form["product_id"] = (int) readPostField("product_id");

        // The secret token must match the one saved at login
        if (!hash_equals($_SESSION["csrf_token"], readPostField("csrf_token"))) {
            $errors["form"] = "Your form expired. Try submitting it again.";
        }

        // Paused reps can't submit posts. Ask the database, in case they paused after opening the form
        $stmt = $db->prepare("SELECT status FROM reps WHERE id = ?");
        $stmt->bind_param("i", $repId);
        $stmt->execute();
        $repStatus = $stmt->get_result()->fetch_assoc()["status"] ?? "";
        if ($repStatus !== "active") {
            $errors["form"] = "Unable to submit, you have paused working for this shop.";
        }

        // Check the link
        if ($form["url"] === "") {
            $errors["url"] = "Paste the link to your post.";
        } elseif (strpos($form["url"], "https://") !== 0) {
            $errors["url"] = "The link must start with https://";
        } elseif (strlen($form["url"]) > 255) {
            $errors["url"] = "That link is too long. It can be up to 255 characters.";
        } elseif (!filter_var($form["url"], FILTER_VALIDATE_URL) || preg_match('/[\s"\'<>`]/', $form["url"])) {
            $errors["url"] = "That doesn't look like a link. Copy it from your post again.";
        } else {
            // BINARY makes capital letters count, because they matter in links
            $stmt = $db->prepare("SELECT id FROM posts
                WHERE rep_id = ? AND BINARY url = ? AND status IN ('pending', 'approved')");
            $stmt->bind_param("is", $repId, $form["url"]);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc() !== null) {
                $errors["url"] = "You already submitted this post.";
            }
        }

        // The platform must be one from the dropdown
        if (!isset($platforms[$form["platform"]])) {
            $errors["platform"] = "Pick the platform you posted on.";
        }

        // Promo and product are optional, but they must be from this shop's lists
        if ($form["promo_id"] !== 0 && !isset($promos[$form["promo_id"]])) {
            $errors["promo_id"] = "That promo isn't available. Pick another one.";
        }
        if ($form["product_id"] !== 0 && !isset($products[$form["product_id"]])) {
            $errors["product_id"] = "That product isn't available. Pick another one.";
        }

        // Check the screenshot, if there is one
        $file = $_FILES["screenshot"] ?? null;
        $fileError = $file["error"] ?? UPLOAD_ERR_NO_FILE;
        $hasFile = $fileError !== UPLOAD_ERR_NO_FILE;
        $fileEnding = "";
        if ($hasFile) {
            if ($fileError === UPLOAD_ERR_INI_SIZE || ($fileError === UPLOAD_ERR_OK && $file["size"] > 5 * 1024 * 1024)) {
                $errors["screenshot"] = "That picture is too big. It can be up to 5 MB.";
            } elseif ($fileError !== UPLOAD_ERR_OK) {
                $errors["screenshot"] = "The picture didn't upload. Try again.";
            } else {
                // Look inside the file to see what it really is. Its name could be fake
                $picture = @getimagesize($file["tmp_name"]);
                $endings = [IMAGETYPE_PNG => "png", IMAGETYPE_JPEG => "jpg"];
                $fileEnding = $endings[$picture[2] ?? 0] ?? "";
                if ($fileEnding === "") {
                    $errors["screenshot"] = "The screenshot must be a PNG or JPG picture.";
                }
            }
        }

        // Browsers clear the file box after an error, so tell the rep to pick it again
        if ($hasFile && count($errors) > 0 && !isset($errors["screenshot"])) {
            $errors["screenshot"] = "Choose your screenshot again.";
        }

        // Save only if everything is right
        if (count($errors) === 0) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $screenshotPath = null;
            $savedFile = "";

            try {
                if ($hasFile) {
                    // Make the shop's folder the first time it's needed
                    $folder = "uploads/shop-".$shopId."/posts";
                    $fullFolder = __DIR__."/../dashboard/".$folder;
                    if (!is_dir($fullFolder) && !mkdir($fullFolder, 0755, true)) {
                        throw new Exception("Could not make the screenshots folder");
                    }

                    // Give the picture a long random name
                    $fileName = bin2hex(random_bytes(16)).".".$fileEnding;
                    if (!move_uploaded_file($file["tmp_name"], $fullFolder."/".$fileName)) {
                        throw new Exception("Could not save the screenshot");
                    }
                    $savedFile = $fullFolder."/".$fileName;
                    $screenshotPath = $folder."/".$fileName;
                }

                // Points come from the shop's Settings, never from the form
                $postPoints = $platforms[$form["platform"]];
                $promoId = $form["promo_id"] ?: null;
                $productId = $form["product_id"] ?: null;

                $stmt = $db->prepare("INSERT INTO posts
                    (rep_id, platform, url, screenshot_path, points, detected_by, status, promo_id, product_id)
                    VALUES (?, ?, ?, ?, ?, 'link', 'pending', ?, ?)");
                $stmt->bind_param("isssiii", $repId, $form["platform"], $form["url"], $screenshotPath, $postPoints, $promoId, $productId);
                $stmt->execute();

                // Reload the page, so a refresh can't send the post twice
                header("Location: submit.php?sent=1");
                exit;
            } catch (Exception $e) {
                // Don't keep a picture that has no post
                if ($savedFile !== "") {
                    unlink($savedFile);
                }
                error_log("Submit a Post: ".$e->getMessage());
                $errors["form"] = "Something went wrong and your post wasn't saved. Try again.";
            }
        }
    }