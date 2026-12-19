<?php
    // Campaigns page: what the owner wants reps to promote
    //   Promos tab:   events with dates, a hashtag, and bonus points
    //   Products tab: products the owner wants reps to feature
    // Saves with plain forms that post back to this same page (like Contact us)
    // Promos can have up to 5 graphics (PNG/JPG, 5 MB each) for reps to download
    // A product's picture comes from its product link, unless the owner uploads one

    // Hide error details from visitors; log them instead (security checklist #8)
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);

    require_once __DIR__."/page.php";
    require_once __DIR__."/current-shop.php";   // $shopId
    require_once __DIR__."/db.php";             // $db, fetchForShop()
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $campaignspage = new Page();
    $campaignspage->title = "Campaigns";


    // ============ Helpers ============

    // Escape a value for HTML; NULL becomes "" (checklist #7)
    function e($value) {
        return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES);
    }

    // Trimmed text; anything that isn't plain text (missing, or an array) becomes ""
    function textOf($value) {
        return is_string($value) ? trim($value) : "";
    }

    // Blank is fine (optional field); otherwise it must be a real http or https link
    function isUrlOrBlank($url) {
        return $url === "" || (filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('/^https?:\/\//i', $url) === 1);
    }

    // Save blank optional fields as NULL instead of ""
    function blankToNull($value) {
        return $value === "" ? null : $value;
    }

    // True only for a real date written like 2026-12-24
    function isValidDate($date) {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    // Adds "active" to the open tab (same idea as Applications)
    function tabClass($tab, $currentTab) {
        return $tab === $currentTab ? "tab active" : "tab";
    }

    // Upcoming, running, or ended, worked out from the dates (never stored, so it can't drift)
    function promoStatus($promo, $today) {
        if ($today < $promo['starts_on']) {
            return "upcoming";
        }
        if ($today > $promo['ends_on']) {
            return "ended";
        }
        return "running";
    }

    // Saves a toast message, then goes to a page (so a refresh can't save twice)
    function redirectTo($url, $message) {
        $_SESSION['toast'] = $message;
        header("Location: ".$url);
        exit;
    }

    // Same, but back to one of this page's tabs
    function goToTab($tab, $message) {
        redirectTo("campaigns.php?tab=".$tab, $message);
    }

    // Promo graphics limits
    const MAX_GRAPHICS = 5;                    // per promo
    const MAX_GRAPHIC_SIZE = 5 * 1024 * 1024;  // 5 MB each

    // Stop reading a product page after this much
    const MAX_PAGE_SIZE = 2 * 1024 * 1024;     // 2 MB

    // Turns $_FILES['graphics'] into a simple list, skipping empty slots
    function uploadedGraphics() {
        $files = $_FILES['graphics'] ?? null;
        if (!is_array($files) || !is_array($files['name'] ?? null)) {
            return array();
        }
        $list = array();
        foreach ($files['name'] as $i => $name) {
            $error = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;   // nothing picked in this slot
            }
            $list[] = array(
                "tmp"   => $files['tmp_name'][$i] ?? "",
                "size"  => (int) ($files['size'][$i] ?? 0),
                "error" => $error,
            );
        }
        return $list;
    }

    // Checks new graphics (same checks as the logo, but 5 MB); returns [problems, files that passed]
    function checkGraphics($uploads, $roomLeft) {
        $problems = array();
        $passed = array();
        if (count($uploads) > $roomLeft) {
            $problems[] = "You can add ".max($roomLeft, 0)." more graphic(s). Each promo holds ".MAX_GRAPHICS.".";
            return array($problems, $passed);
        }
        foreach ($uploads as $upload) {
            if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE) {
                $problems[] = "Each graphic can be up to 5 MB.";
                continue;
            }
            if ($upload['error'] !== UPLOAD_ERR_OK) {
                $problems[] = "A graphic didn't upload. Try again.";
                continue;
            }
            // Is it really a PNG or JPG? (don't trust the browser's type)
            $imageInfo = getimagesize($upload['tmp']);
            $realType = $imageInfo ? $imageInfo['mime'] : "";
            if (!in_array($realType, array("image/png", "image/jpeg"), true)) {
                $problems[] = "Graphics must be PNG or JPG images.";
                continue;
            }
            if ($upload['size'] > MAX_GRAPHIC_SIZE) {
                $problems[] = "Each graphic can be up to 5 MB.";
                continue;
            }
            $upload['ext'] = ($realType === "image/png") ? ".png" : ".jpg";
            $passed[] = $upload;
        }
        return array(array_values(array_unique($problems)), $passed);
    }

    // Moves checked graphics into the promo's folder and saves a row for each; returns how many failed
    function saveGraphics($db, $shopId, $promoId, $graphics) {
        if (count($graphics) === 0) {
            return 0;
        }
        $relativeFolder = "uploads/shop-".$shopId."/promos/promo-".$promoId;
        $folder = __DIR__."/".$relativeFolder;
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        $failed = 0;
        $stmt = $db->prepare("INSERT INTO promo_graphics (promo_id, file_path) VALUES (?, ?)");
        foreach ($graphics as $graphic) {
            // Safe name chosen by the app (never the owner's filename); the random part keeps names unique
            $safeName = "graphic-".date("Ymd-His")."-".bin2hex(random_bytes(4)).$graphic['ext'];
            if (move_uploaded_file($graphic['tmp'], $folder."/".$safeName)) {
                $path = $relativeFolder."/".$safeName;
                $stmt->bind_param('is', $promoId, $path);
                $stmt->execute();
            } else {
                $failed++;
            }
        }
        return $failed;
    }

    // Deletes a promo's folder once it's empty
    function removeEmptyFolder($folder) {
        if (is_dir($folder) && count(scandir($folder)) === 2) {
            rmdir($folder);
        }
    }

    // The picture picked for a product, in the same kind of list checkGraphics() uses (empty if none)
    function uploadedPicture() {
        $file = $_FILES['picture'] ?? null;
        if (!is_array($file) || !is_string($file['name'] ?? null) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return array();
        }
        return array(array(
            "tmp"   => $file['tmp_name'],
            "size"  => (int) $file['size'],
            "error" => $file['error'],
        ));
    }

    // Moves a checked product picture into the shop's folder; returns its path, or "" if it didn't work
    function saveProductPicture($shopId, $picture) {
        $relativeFolder = "uploads/shop-".$shopId."/products";
        $folder = __DIR__."/".$relativeFolder;
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        $path = $relativeFolder."/product-".date("Ymd-His")."-".bin2hex(random_bytes(4)).$picture['ext'];
        return move_uploaded_file($picture['tmp'], __DIR__."/".$path) ? $path : "";
    }

    // True if a product's picture was uploaded here (not a link to another site)
    function isUploadedPicture($path, $shopId) {
        return strpos((string) $path, "uploads/shop-".$shopId."/products/") === 0;
    }

    // Deletes an uploaded product picture; pictures on other sites are left alone
    function deleteProductPicture($path, $shopId) {
        if (isUploadedPicture($path, $shopId) && is_file(__DIR__."/".$path)) {
            unlink(__DIR__."/".$path);
        }
    }

    // Opens a product page and returns [its address, its HTML]. Both are "" if it can't be opened
    // Only public websites are allowed, so nobody can use this to reach private computers
    function openProductPage($url) {
        $nothing = array("", "");
        if (!function_exists("curl_init")) {
            error_log("campaigns.php: turn on PHP's curl extension to get product pictures");
            return $nothing;
        }

        // Some links send you on to another page; follow up to 3 of those, checking each one
        for ($try = 0; $try < 4; $try++) {
            $parts = parse_url($url);
            $scheme = strtolower($parts['scheme'] ?? "");
            $host = $parts['host'] ?? "";
            $port = $parts['port'] ?? ($scheme === "https" ? 443 : 80);
            if (!isUrlOrBlank($url) || $host === "" || !in_array($port, array(80, 443), true)) {
                return $nothing;
            }

            // Every address the website uses must be a public one
            $addresses = gethostbynamel($host);
            if (!$addresses) {
                return $nothing;
            }
            foreach ($addresses as $address) {
                if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $nothing;
                }
            }

            $html = "";
            $curl = curl_init($url);
            curl_setopt_array($curl, array(
                CURLOPT_RESOLVE        => array($host.":".$port.":".$addresses[0]),   // use the address we checked
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT        => 6,
                CURLOPT_ENCODING       => "",
                CURLOPT_USERAGENT      => "Mozilla/5.0 (compatible; Shiver link preview)",
                CURLOPT_WRITEFUNCTION  => function ($curl, $chunk) use (&$html) {
                    $html .= $chunk;
                    return strlen($html) > MAX_PAGE_SIZE ? 0 : strlen($chunk);   // 0 stops reading
                },
            ));
            // Use Windows' own list of trusted websites when PHP supports it
            if (defined("CURLSSLOPT_NATIVE_CA")) {
                curl_setopt($curl, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
            }
            curl_exec($curl);

            $nextUrl = curl_getinfo($curl, CURLINFO_REDIRECT_URL);
            if ($nextUrl) {
                $url = $nextUrl;
                continue;
            }
            if (curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200 || $html === "") {
                error_log("campaigns.php: couldn't open a product page. ".curl_error($curl));
                return $nothing;
            }
            return array($url, $html);
        }
        return $nothing;
    }

    // Finds a product page's preview picture (the one that shows when you share its link); "" if there isn't one
    function findProductPicture($productUrl) {
        [$pageUrl, $html] = openProductPage($productUrl);
        if ($html === "") {
            return "";
        }

        // Collect the page's preview picture tags
        $found = array();
        $page = new DOMDocument();
        libxml_use_internal_errors(true);   // real pages often have messy HTML
        $page->loadHTML($html);
        libxml_clear_errors();
        foreach ($page->getElementsByTagName("meta") as $meta) {
            $tag = strtolower($meta->getAttribute("property") ?: $meta->getAttribute("name"));
            $content = trim($meta->getAttribute("content"));
            if ($content !== "" && !isset($found[$tag])) {
                $found[$tag] = $content;
            }
        }
        $picture = $found["og:image:secure_url"] ?? $found["og:image"] ?? $found["twitter:image"] ?? "";

        // Turn a short address into a full one
        $parts = parse_url($pageUrl);
        if (strpos($picture, "//") === 0) {
            $picture = $parts['scheme'].":".$picture;
        } elseif (strpos($picture, "/") === 0) {
            $picture = $parts['scheme']."://".$parts['host'].$picture;
        }
        if (strtolower($parts['scheme']) === "https") {
            $picture = preg_replace('/^http:/i', "https:", $picture);
        }
        return (isUrlOrBlank($picture) && mb_strlen($picture) <= 255) ? $picture : "";
    }


    // ============ Setup ============

    // "Today" in the shop's own time zone, so promos start and end on the owner's day
    $shopRows = fetchForShop($db, "SELECT timezone FROM shops WHERE id = ?", $shopId);
    date_default_timezone_set($shopRows[0]['timezone'] ?? 'America/Denver');
    $today = date('Y-m-d');

    // Which tab is open (Promos if there isn't one, or it isn't a real tab)
    $tab = textOf($_GET['tab'] ?? null);
    if (!in_array($tab, array("promos", "products"), true)) {
        $tab = "promos";
    }

    $errors = array();   // problems to show on the form
    $form = array();     // values to show in the form (kept after an error)
    $editId = 0;         // 0 = adding something new


    // ============ Save, edit, or delete (POST only, checklist #1) ============

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // When uploads are bigger than PHP allows, PHP throws the whole form away (empty $_POST)
        if (count($_POST) === 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            goToTab($tab, "Those files are too big to upload at once. Try fewer graphics.");
        }

        $action = textOf($_POST['action'] ?? null);
        $id = (int) textOf($_POST['id'] ?? null);   // 0 = new

        try {
            if ($action === "save_promo") {
                $tab = "promos";
                $form = array(
                    "name"         => textOf($_POST['name'] ?? null),
                    "starts_on"    => textOf($_POST['starts_on'] ?? null),
                    "ends_on"      => textOf($_POST['ends_on'] ?? null),
                    "bonus_points" => textOf($_POST['bonus_points'] ?? null),
                    "hashtag"      => textOf($_POST['hashtag'] ?? null),
                    "description"  => str_replace("\r\n", "\n", textOf($_POST['description'] ?? null)),
                );

                // Check every field (checklist #3 and #4)
                if ($form['name'] === "" || mb_strlen($form['name']) > 100) {
                    $errors[] = "Give the promo a name (up to 100 characters).";
                }
                if (!isValidDate($form['starts_on']) || !isValidDate($form['ends_on'])) {
                    $errors[] = "Pick a start date and an end date.";
                } else if ($form['ends_on'] < $form['starts_on']) {
                    $errors[] = "The end date can't be before the start date.";
                }
                $bonus = filter_var($form['bonus_points'], FILTER_VALIDATE_INT, array("options" => array("min_range" => 0, "max_range" => 1000)));
                if ($bonus === false) {
                    $errors[] = "Bonus points must be a whole number from 0 to 1000.";
                }
                if ($form['hashtag'] !== "" && $form['hashtag'][0] !== "#") {
                    $form['hashtag'] = "#".$form['hashtag'];
                }
                if (mb_strlen($form['hashtag']) > 100) {
                    $errors[] = "The hashtag is too long.";
                }
                if (mb_strlen($form['description']) > 500) {
                    $errors[] = "The description can be up to 500 characters.";
                }

                // Editing: the promo must be this shop's; count the graphics it already has
                $existingGraphics = 0;
                if ($id > 0) {
                    $stmt = $db->prepare("SELECT COUNT(promo_graphics.id) AS graphic_count FROM promos
                        LEFT JOIN promo_graphics ON promo_graphics.promo_id = promos.id
                        WHERE promos.id = ? AND promos.shop_id = ? GROUP BY promos.id");
                    $stmt->bind_param('ii', $id, $shopId);
                    $stmt->execute();
                    $owned = $stmt->get_result()->fetch_assoc();
                    if ($owned === null) {
                        goToTab("promos", "Promo not found");
                    }
                    $existingGraphics = (int) $owned['graphic_count'];
                }

                // Check any new graphics (nothing is saved if one fails)
                [$graphicProblems, $newGraphics] = checkGraphics(uploadedGraphics(), MAX_GRAPHICS - $existingGraphics);
                $errors = array_merge($errors, $graphicProblems);

                // Only save when nothing is wrong (checklist #9)
                if (count($errors) === 0) {
                    $hashtag = blankToNull($form['hashtag']);
                    $description = blankToNull($form['description']);
                    if ($id > 0) {
                        // Edit: only this shop's promo can change (checklist #6)
                        $stmt = $db->prepare("UPDATE promos SET name = ?, description = ?, hashtag = ?, bonus_points = ?, starts_on = ?, ends_on = ?
                            WHERE id = ? AND shop_id = ?");
                        $stmt->bind_param('sssissii', $form['name'], $description, $hashtag, $bonus, $form['starts_on'], $form['ends_on'], $id, $shopId);
                        $stmt->execute();
                        $promoId = $id;
                        $message = "Promo saved";
                    } else {
                        $stmt = $db->prepare("INSERT INTO promos (shop_id, name, description, hashtag, bonus_points, starts_on, ends_on)
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param('isssiss', $shopId, $form['name'], $description, $hashtag, $bonus, $form['starts_on'], $form['ends_on']);
                        $stmt->execute();
                        $promoId = $db->insert_id;
                        $message = "Promo added";
                    }

                    // Then the graphics (only after the promo itself saved)
                    $failed = saveGraphics($db, $shopId, $promoId, $newGraphics);
                    if ($failed > 0) {
                        $message .= ", but ".$failed." graphic(s) couldn't be saved";
                    }
                    goToTab("promos", $message);
                }
                $editId = $id;   // errors: show the form again with what was typed

            } elseif ($action === "delete_promo") {
                // Find its graphic files first (only if the promo is this shop's)
                $stmt = $db->prepare("SELECT promo_graphics.file_path FROM promo_graphics
                    JOIN promos ON promos.id = promo_graphics.promo_id
                    WHERE promos.id = ? AND promos.shop_id = ?");
                $stmt->bind_param('ii', $id, $shopId);
                $stmt->execute();
                $graphicFiles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

                // Delete the promo: its graphic rows go with it (ON DELETE CASCADE),
                // and posts tagged to it are kept, just untagged (ON DELETE SET NULL)
                $stmt = $db->prepare("DELETE FROM promos WHERE id = ? AND shop_id = ?");
                $stmt->bind_param('ii', $id, $shopId);
                $stmt->execute();

                // Then the files and the empty folder
                if ($stmt->affected_rows > 0) {
                    foreach ($graphicFiles as $graphicFile) {
                        if (is_file(__DIR__."/".$graphicFile['file_path'])) {
                            unlink(__DIR__."/".$graphicFile['file_path']);
                        }
                    }
                    removeEmptyFolder(__DIR__."/uploads/shop-".$shopId."/promos/promo-".$id);
                }
                goToTab("promos", "Promo deleted");

            } elseif ($action === "delete_graphic") {
                // The graphic must belong to one of this shop's promos
                $stmt = $db->prepare("SELECT promo_graphics.file_path, promo_graphics.promo_id FROM promo_graphics
                    JOIN promos ON promos.id = promo_graphics.promo_id
                    WHERE promo_graphics.id = ? AND promos.shop_id = ?");
                $stmt->bind_param('ii', $id, $shopId);
                $stmt->execute();
                $graphic = $stmt->get_result()->fetch_assoc();
                if ($graphic === null) {
                    goToTab("promos", "Graphic not found");
                }

                $stmt = $db->prepare("DELETE FROM promo_graphics WHERE id = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                if (is_file(__DIR__."/".$graphic['file_path'])) {
                    unlink(__DIR__."/".$graphic['file_path']);
                }

                // Back to the same promo's Edit form
                redirectTo("campaigns.php?tab=promos&edit=".(int) $graphic['promo_id'], "Graphic deleted");

            } elseif ($action === "save_product") {
                $tab = "products";
                $form = array(
                    "name"      => textOf($_POST['name'] ?? null),
                    "url"       => textOf($_POST['url'] ?? null),
                    "image_url" => "",
                    "note"      => textOf($_POST['note'] ?? null),
                    "is_active" => textOf($_POST['is_active'] ?? null) === "1" ? 1 : 0,
                );

                // Editing: the product must be this shop's; get the link and picture it has now
                $oldProduct = array("url" => null, "image_url" => null);
                if ($id > 0) {
                    $stmt = $db->prepare("SELECT url, image_url FROM featured_products WHERE id = ? AND shop_id = ?");
                    $stmt->bind_param('ii', $id, $shopId);
                    $stmt->execute();
                    $oldProduct = $stmt->get_result()->fetch_assoc();
                    if ($oldProduct === null) {
                        goToTab("products", "Product not found");
                    }
                    $form['image_url'] = $oldProduct['image_url'] ?? "";
                }

                // Check every field (checklist #3 and #4)
                if ($form['name'] === "" || mb_strlen($form['name']) > 100) {
                    $errors[] = "Give the product a name (up to 100 characters).";
                }
                if (!isUrlOrBlank($form['url']) || mb_strlen($form['url']) > 255) {
                    $errors[] = "The product link isn't a valid web address.";
                }
                if (mb_strlen($form['note']) > 255) {
                    $errors[] = "The note can be up to 255 characters.";
                }

                // Check the uploaded picture, if there is one (same rules as promo graphics)
                [$pictureProblems, $newPictures] = checkGraphics(uploadedPicture(), 1);
                $errors = array_merge($errors, $pictureProblems);

                // Only save when nothing is wrong (checklist #9)
                if (count($errors) === 0) {
                    $url = blankToNull($form['url']);
                    $note = blankToNull($form['note']);
                    $oldImage = $oldProduct['image_url'];

                    // Pick the picture: a new upload first, then an earlier upload, then the product page's picture
                    $imageUrl = null;
                    if (count($newPictures) > 0) {
                        $imageUrl = blankToNull(saveProductPicture($shopId, $newPictures[0]));
                    }
                    if ($imageUrl === null && isUploadedPicture($oldImage, $shopId)) {
                        $imageUrl = $oldImage;
                    }
                    if ($imageUrl === null && $url !== null) {
                        $imageUrl = blankToNull(findProductPicture($url));
                    }
                    // Couldn't get one this time, but the link is the same: keep the picture it had
                    if ($imageUrl === null && $url === $oldProduct['url']) {
                        $imageUrl = $oldImage;
                    }
                    $pictureNote = $imageUrl === null ? ", but it has no picture yet. Click Edit to upload one." : "";

                    if ($id > 0) {
                        // Edit: only this shop's product can change (checklist #6)
                        $stmt = $db->prepare("UPDATE featured_products SET name = ?, url = ?, image_url = ?, note = ?, is_active = ?
                            WHERE id = ? AND shop_id = ?");
                        $stmt->bind_param('ssssiii', $form['name'], $url, $imageUrl, $note, $form['is_active'], $id, $shopId);
                        $stmt->execute();
                        if ($oldImage !== $imageUrl) {
                            deleteProductPicture($oldImage, $shopId);
                        }
                        goToTab("products", "Product saved".$pictureNote);
                    }
                    $stmt = $db->prepare("INSERT INTO featured_products (shop_id, name, url, image_url, note, is_active)
                        VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param('issssi', $shopId, $form['name'], $url, $imageUrl, $note, $form['is_active']);
                    $stmt->execute();
                    goToTab("products", "Product added".$pictureNote);
                }
                $editId = $id;   // errors: show the form again with what was typed

            } elseif ($action === "delete_product") {
                // Find its picture first (only if the product is this shop's)
                $stmt = $db->prepare("SELECT image_url FROM featured_products WHERE id = ? AND shop_id = ?");
                $stmt->bind_param('ii', $id, $shopId);
                $stmt->execute();
                $oldProduct = $stmt->get_result()->fetch_assoc();

                $stmt = $db->prepare("DELETE FROM featured_products WHERE id = ? AND shop_id = ?");
                $stmt->bind_param('ii', $id, $shopId);
                $stmt->execute();
                if ($oldProduct !== null) {
                    deleteProductPicture($oldProduct['image_url'], $shopId);
                }
                goToTab("products", "Product deleted");

            } else {
                goToTab($tab, "Something went wrong. Nothing was saved.");
            }
        } catch (mysqli_sql_exception $ex) {
            // Database problem: log the details, tell the owner in plain words
            error_log("campaigns.php: ".$ex->getMessage());
            goToTab($tab, "Something went wrong. Nothing was saved.");
        }
    }


    // ============ Edit link clicked (?edit=ID): fill the form with that row ============

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $editId = (int) textOf($_GET['edit'] ?? null);
        if ($editId > 0) {
            if ($tab === "promos") {
                $stmt = $db->prepare("SELECT name, starts_on, ends_on, bonus_points, hashtag, description FROM promos WHERE id = ? AND shop_id = ?");
            } else {
                $stmt = $db->prepare("SELECT name, url, image_url, note, is_active FROM featured_products WHERE id = ? AND shop_id = ?");
            }
            $stmt->bind_param('ii', $editId, $shopId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if ($row === null) {
                $editId = 0;   // not this shop's, or already deleted
            } else {
                $form = $row;
            }
        }
    }

    // Graphics already on the promo being edited (shown under its form)
    $graphics = array();
    if ($tab === "promos" && $editId > 0) {
        $stmt = $db->prepare("SELECT promo_graphics.id, promo_graphics.file_path FROM promo_graphics
            JOIN promos ON promos.id = promo_graphics.promo_id
            WHERE promos.id = ? AND promos.shop_id = ?
            ORDER BY promo_graphics.sort_order, promo_graphics.id");
        $stmt->bind_param('ii', $editId, $shopId);
        $stmt->execute();
        $graphics = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Starting values for a brand-new promo or product
    if ($editId === 0 && count($errors) === 0) {
        if ($tab === "promos") {
            $form = array("name" => "", "starts_on" => $today, "ends_on" => date('Y-m-d', strtotime('+7 days')),
                "bonus_points" => 0, "hashtag" => "", "description" => "");
        } else {
            $form = array("name" => "", "url" => "", "image_url" => "", "note" => "", "is_active" => 1);
        }
    }


    // ============ Read the lists ============

    $promos = fetchForShop($db, "SELECT promos.id, promos.name, promos.description, promos.hashtag,
        promos.bonus_points, promos.starts_on, promos.ends_on, COUNT(promo_graphics.id) AS graphic_count
        FROM promos LEFT JOIN promo_graphics ON promo_graphics.promo_id = promos.id
        WHERE promos.shop_id = ?
        GROUP BY promos.id
        ORDER BY promos.starts_on DESC, promos.id DESC", $shopId);
    $products = fetchForShop($db, "SELECT id, name, url, image_url, note, is_active
        FROM featured_products WHERE shop_id = ? ORDER BY is_active DESC, sort_order, name", $shopId);

    // Badge color for each promo status (reuses the existing badge colors)
    $statusBadges = array("running" => "badge-active", "upcoming" => "badge-invited", "ended" => "badge-inactive");

    // Pick up the toast message (if there is one), then throw it away
    $toast = $_SESSION['toast'] ?? "";
    unset($_SESSION['toast']);

    ob_start();
?>

<main class="page-content">
    <header class="page-header">
        <div class="page-header-text">
            <h1>Campaigns</h1>
            <p class="page-subtitle">What you want your reps to promote</p>
        </div>
    </header>

    <!-- Tabs: each one reloads the page with its tab in the address bar -->
    <div class="tabs">
        <a href="campaigns.php?tab=promos" class="<?= tabClass("promos", $tab) ?>">Promos</a>
        <a href="campaigns.php?tab=products" class="<?= tabClass("products", $tab) ?>">Products</a>
    </div>

    <?php if ($tab === "promos"): ?>

        <!-- Add or edit a promo -->
        <section class="panel campaign-panel">
            <h2 class="panel-title"><?= $editId > 0 ? "Edit promo" : "Add a promo" ?></h2>
            <?php if (count($errors) > 0): ?>
                <p class="form-error"><?= e(implode(" ", $errors)) ?></p>
            <?php endif; ?>
            <form method="post" action="campaigns.php?tab=promos" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                <input type="hidden" name="action" value="save_promo">
                <input type="hidden" name="id" value="<?= $editId ?>">
                <div class="form-field">
                    <label for="promo-name">Name</label>
                    <input type="text" id="promo-name" name="name" maxlength="100" required value="<?= e($form['name']) ?>" placeholder="Holiday Sale">
                </div>
                <div class="campaign-row">
                    <div class="form-field">
                        <label for="promo-start">Starts</label>
                        <input type="date" id="promo-start" name="starts_on" required value="<?= e($form['starts_on']) ?>">
                    </div>
                    <div class="form-field">
                        <label for="promo-end">Ends</label>
                        <input type="date" id="promo-end" name="ends_on" required value="<?= e($form['ends_on']) ?>">
                    </div>
                    <div class="form-field">
                        <label for="promo-bonus">Bonus points per post</label>
                        <input type="number" id="promo-bonus" name="bonus_points" min="0" max="1000" required value="<?= e($form['bonus_points']) ?>">
                    </div>
                    <div class="form-field">
                        <label for="promo-hashtag">Hashtag</label>
                        <input type="text" id="promo-hashtag" name="hashtag" maxlength="100" value="<?= e($form['hashtag']) ?>" placeholder="#hgholiday">
                    </div>
                </div>
                <div class="form-field">
                    <label for="promo-description">What reps should do</label>
                    <textarea id="promo-description" name="description" rows="3" maxlength="500" placeholder="Post your favorite holiday stickers and tag us"><?= e($form['description']) ?></textarea>
                </div>
                <div class="form-field">
                    <label for="promo-graphics">Graphics reps can download (optional)</label>
                    <input type="file" id="promo-graphics" name="graphics[]" accept="image/png, image/jpeg" multiple>
                    <p class="field-hint">PNG or JPG, up to 5 MB each. <?= count($graphics) ?> of <?= MAX_GRAPHICS ?> used.</p>
                </div>
                <div class="campaign-actions">
                    <button type="submit" class="button-link"><?= $editId > 0 ? "Save changes" : "Add promo" ?></button>
                    <?php if ($editId > 0): ?>
                        <a href="campaigns.php?tab=promos" class="button-link button-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (count($graphics) > 0): ?>
                <!-- Graphics already on this promo (click one to see it full size) -->
                <h3 class="settings-subtitle">Current graphics</h3>
                <div class="campaign-graphics">
                    <?php foreach ($graphics as $graphic): ?>
                        <div class="campaign-graphic">
                            <a href="<?= e($graphic['file_path']) ?>" target="_blank" rel="noopener">
                                <img src="<?= e($graphic['file_path']) ?>" alt="Promo graphic" class="file-thumb" width="96" height="96">
                            </a>
                            <form method="post" action="campaigns.php?tab=promos" class="confirm-delete" data-title="Delete this graphic?" data-note="Reps won't be able to download it anymore.">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                                <input type="hidden" name="action" value="delete_graphic">
                                <input type="hidden" name="id" value="<?= (int) $graphic['id'] ?>">
                                <button type="submit" class="button-link button-secondary">Delete</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Promo list -->
        <section class="panel campaign-panel">
            <h2 class="panel-title">Your promos</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Promo</th>
                        <th>Dates</th>
                        <th>Hashtag</th>
                        <th>Bonus</th>
                        <th>Graphics</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($promos) === 0): ?>
                        <tr class="empty-row">
                            <td colspan="7">No promos yet</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($promos as $promo): ?>
                        <?php $status = promoStatus($promo, $today); ?>
                        <tr>
                            <td>
                                <?= e($promo['name']) ?>
                                <?php if ($promo['description'] !== null): ?>
                                    <p class="campaign-note"><?= nl2br(e($promo['description'])) ?></p>
                                <?php endif; ?>
                            </td>
                            <td><?= e(date("M j", strtotime($promo['starts_on']))) ?> to <?= e(date("M j, Y", strtotime($promo['ends_on']))) ?></td>
                            <td><?= e($promo['hashtag']) ?></td>
                            <td>+<?= e($promo['bonus_points']) ?></td>
                            <td><?= (int) $promo['graphic_count'] ?></td>
                            <td><span class="badge <?= $statusBadges[$status] ?>"><?= e($status) ?></span></td>
                            <td>
                                <div class="campaign-actions">
                                    <a href="campaigns.php?tab=promos&amp;edit=<?= (int) $promo['id'] ?>" class="button-link button-secondary">Edit</a>
                                    <form method="post" action="campaigns.php?tab=promos" class="confirm-delete" data-title="Delete this promo?" data-note="Its graphics are deleted too. Posts tagged to it are kept.">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="action" value="delete_promo">
                                        <input type="hidden" name="id" value="<?= (int) $promo['id'] ?>">
                                        <button type="submit" class="button-link button-secondary">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

    <?php else: ?>

        <!-- Add or edit a product -->
        <section class="panel campaign-panel">
            <h2 class="panel-title"><?= $editId > 0 ? "Edit product" : "Add a product" ?></h2>
            <?php if (count($errors) > 0): ?>
                <p class="form-error"><?= e(implode(" ", $errors)) ?></p>
            <?php endif; ?>
            <form method="post" action="campaigns.php?tab=products" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                <input type="hidden" name="action" value="save_product">
                <input type="hidden" name="id" value="<?= $editId ?>">
                <div class="form-field">
                    <label for="product-name">Name</label>
                    <input type="text" id="product-name" name="name" maxlength="100" required value="<?= e($form['name']) ?>" placeholder="Holo Moon sticker sheet">
                </div>
                <div class="form-field">
                    <label for="product-url">Product link</label>
                    <input type="url" id="product-url" name="url" maxlength="255" value="<?= e($form['url']) ?>" placeholder="https://">
                    <p class="field-hint">We'll get the picture from this page when you save.</p>
                </div>
                <div class="form-field">
                    <?php if ($editId > 0 && !empty($form['image_url'])): ?>
                        <!-- The picture reps see now -->
                        <label for="product-picture">Picture</label>
                        <img src="<?= e($form['image_url']) ?>" alt="Current product picture" class="file-thumb" width="96" height="96">
                        <p class="field-hint"><?= isUploadedPicture($form['image_url'], $shopId) ? "Your uploaded picture" : "From your product link" ?></p>
                    <?php else: ?>
                        <label for="product-picture">Upload a picture (optional)</label>
                    <?php endif; ?>
                    <input type="file" id="product-picture" name="picture" accept="image/png, image/jpeg">
                    <p class="field-hint">Use this if you want a different picture. PNG or JPG, up to 5 MB.</p>
                </div>
                <div class="form-field">
                    <label for="product-note">Note for reps</label>
                    <input type="text" id="product-note" name="note" maxlength="255" value="<?= e($form['note']) ?>" placeholder="New release, show off the holo">
                </div>
                <label class="campaign-check">
                    <input type="checkbox" name="is_active" value="1" <?= (int) $form['is_active'] === 1 ? "checked" : "" ?>>
                    Show to reps
                </label>
                <div class="campaign-actions">
                    <button type="submit" class="button-link"><?= $editId > 0 ? "Save changes" : "Add product" ?></button>
                    <?php if ($editId > 0): ?>
                        <a href="campaigns.php?tab=products" class="button-link button-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <!-- Product list -->
        <section class="panel campaign-panel">
            <h2 class="panel-title">Your products</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th></th>
                        <th>Product</th>
                        <th>Note</th>
                        <th>Shown to reps</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($products) === 0): ?>
                        <tr class="empty-row">
                            <td colspan="5">No products yet</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <?php if ($product['image_url'] !== null): ?>
                                    <img src="<?= e($product['image_url']) ?>" alt="" class="file-thumb" width="48" height="48">
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($product['url'] !== null): ?>
                                    <a href="<?= e($product['url']) ?>" target="_blank" rel="noopener"><?= e($product['name']) ?></a>
                                <?php else: ?>
                                    <?= e($product['name']) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= e($product['note']) ?></td>
                            <td>
                                <?php if ((int) $product['is_active'] === 1): ?>
                                    <span class="badge badge-active">Shown</span>
                                <?php else: ?>
                                    <span class="badge badge-inactive">Hidden</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="campaign-actions">
                                    <a href="campaigns.php?tab=products&amp;edit=<?= (int) $product['id'] ?>" class="button-link button-secondary">Edit</a>
                                    <form method="post" action="campaigns.php?tab=products" class="confirm-delete" data-title="Delete this product?" data-note="Reps won't see it anymore.">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="action" value="delete_product">
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <button type="submit" class="button-link button-secondary">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

    <?php endif; ?>

    <!-- Delete confirm box (the title and note are filled in by the script below) -->
    <dialog id="confirm-modal" class="modal">
        <h2 id="confirm-title"></h2>
        <p id="confirm-note"></p>
        <div class="modal-actions">
            <button type="button" id="confirm-cancel" class="button-link button-secondary">Cancel</button>
            <button type="button" id="confirm-delete" class="button-link">Delete</button>
        </div>
    </dialog>

    <script>
        // Every Delete form on this page opens the app's confirm box instead of the browser's
        (function () {
            const modal = document.getElementById("confirm-modal");
            const title = document.getElementById("confirm-title");
            const note = document.getElementById("confirm-note");
            let formToSend = null;   // the Delete form waiting for an answer

            document.querySelectorAll("form.confirm-delete").forEach(function (form) {
                form.addEventListener("submit", function (event) {
                    event.preventDefault();               // stop, ask first
                    formToSend = form;
                    title.textContent = form.dataset.title;
                    note.textContent = form.dataset.note;
                    modal.showModal();
                });
            });

            // Cancel (or Esc) just closes the box
            document.getElementById("confirm-cancel").addEventListener("click", function () {
                modal.close();
            });

            // Delete sends the form for real (form.submit() skips the submit listener above)
            document.getElementById("confirm-delete").addEventListener("click", function () {
                modal.close();
                formToSend.submit();
            });
        })();
    </script>

    <!-- Toast message in the corner -->
    <div id="toast" class="toast hidden" role="status"></div>

    <?php if ($editId > 0): ?>
    <!-- Edit popup: the Edit form moves in here, so it doesn't look like the Add form -->
    <dialog id="edit-modal" class="modal" style="box-sizing: border-box; width: 600px; max-width: calc(100% - 32px)"></dialog>
    <script>
        (function () {
            const modal = document.getElementById("edit-modal");
            const panel = document.querySelector(".campaign-panel");   // the Edit form is the first box on the page

            // Put the product or promo's name in the title
            panel.querySelector(".panel-title").textContent = <?= json_encode("Edit ".($form['name'] !== "" ? $form['name'] : "details"), JSON_HEX_TAG) ?>;

            // Move the whole form into the popup, and remove the empty box it leaves behind
            modal.append(...panel.childNodes);
            panel.remove();

            
            // Center the popup over the page content, not over the sidebar
            const area = document.querySelector(".page-content").getBoundingClientRect();
            modal.style.left = area.left + "px";
            modal.style.right = (document.documentElement.clientWidth - area.right) + "px";
            modal.style.maxWidth = (area.width - 32) + "px";

            // Keep the corner message on top of the popup
            modal.append(document.getElementById("toast"));
            modal.showModal();

            // Closing the popup (Esc) goes back to the tab, same as Cancel
            modal.addEventListener("close", function () {
                window.location.href = "campaigns.php?tab=<?= e($tab) ?>";
            });
        })();
    </script>
    <?php endif; ?>

    <?php if ($toast): ?>
    <script>
        // Show the toast once the page (and ui.js) has loaded
        window.addEventListener("load", function () {
            showToast(<?= json_encode($toast, JSON_HEX_TAG) ?>);
        });
    </script>
    <?php endif; ?>
</main>

<?php
    $campaignspage->content = ob_get_clean();
    $campaignspage->Display();
?>