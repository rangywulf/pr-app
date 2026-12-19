<?php
// Hide error details from visitors; log them instead (security checklist #8)
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Start the session so we can pass the message back to Settings
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only accept the Settings form; opening this page directly goes back (checklist #1)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: settings.php");
    exit;
}

require_once __DIR__."/current-shop.php";       // $shopId
require_once __DIR__."/db.php";                 // $db
require_once __DIR__."/settings-options.php";   // allowlists

// Make database errors throw exceptions, so try/catch below can roll back
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// ============ Helpers ============

// Trimmed text; anything that isn't plain text (missing, or an array) becomes ""
function textOf($value) {
    return is_string($value) ? trim($value) : "";
}

// Get one text field from the form, cleaned (checklist #2)
function cleanField($name) {
    return textOf($_POST[$name] ?? null);
}

// Whole number, 0 or more; returns false if it isn't one (checklist #4)
function cleanCount($value) {
    return filter_var($value, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
}

// A blank web address is fine (field is optional); otherwise it must be valid
function isUrlOrBlank($url) {
    return $url === "" || filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// Save blank optional fields as NULL instead of ""
function blankToNull($value) {
    return $value === "" ? null : $value;
}

// Delete every row a shop has in one of the list tables
// ($table always comes from this file, never from the form)
function deleteForShop($db, $table, $shopId) {
    $stmt = $db->prepare("DELETE FROM $table WHERE shop_id = ?");
    $stmt->bind_param("i", $shopId);
    $stmt->execute();
}

$errors = [];


// ============ 1. Check the one-value settings (shops table) ============

$shopName = cleanField('shop_name');
if ($shopName === "") {
    $errors[] = "Shop name is required.";
} else if (mb_strlen($shopName) > 255) {
    $errors[] = "Shop name is too long.";
}

// Dropdowns must be one of the allowed values (checklist #5)
$timezone = cleanField('timezone');
if (!array_key_exists($timezone, $timezones)) {
    $errors[] = "Pick a time zone from the list.";
}

$background = cleanField('background_preset');
if (!array_key_exists($background, $backgrounds)) {
    $errors[] = "Pick a background from the list.";
}

// Colors must look like #c30b0b (# plus 6 hex digits)
$buttonColor = cleanField('button_color');
$accentColor = cleanField('accent_color');
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $buttonColor)) {
    $errors[] = "Button color isn't a valid color.";
}
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
    $errors[] = "Accent color isn't a valid color.";
}

$welcome = cleanField('welcome_message');
if (mb_strlen($welcome) > 500) {
    $errors[] = "Welcome message can be up to 500 characters.";
}

// Rules: one per line; turn Windows line breaks (\r\n) into plain \n
$rules = str_replace("\r\n", "\n", cleanField('rules'));

$referral = cleanCount(cleanField('referral_bonus_points'));
if ($referral === false) {
    $errors[] = "Referral bonus must be a whole number, 0 or more.";
}

$discord = cleanField('discord_url');
$fbGroup = cleanField('facebook_group_url');
if (!isUrlOrBlank($discord)) {
    $errors[] = "Discord link isn't a valid web address.";
}
if (!isUrlOrBlank($fbGroup)) {
    $errors[] = "Facebook group link isn't a valid web address.";
}

$retention = (int) cleanField('application_retention_years');
if (!in_array($retention, $retentionYears, true)) {
    $errors[] = "Pick how long to keep applications from the list.";
}


// ============ 2. Check the lists (the extra tables) ============

// Point values: one whole number per platform
$pointsInput = is_array($_POST['points'] ?? null) ? $_POST['points'] : [];
$pointValues = [];                       // ['instagram' => 10, ...]
foreach ($pointPlatforms as $platform) {
    $points = cleanCount(textOf($pointsInput[$platform] ?? null));
    if ($points === false) {
        $errors[] = ucfirst($platform)." points must be a whole number, 0 or more.";
    } else {
        $pointValues[$platform] = $points;
    }
}

// Perks: up to 3; a row with no title and no text is skipped
$perksInput = is_array($_POST['perks'] ?? null) ? $_POST['perks'] : [];
$perkRows = [];                          // [[icon, title, text], ...] in order
for ($i = 0; $i < 3; $i++) {
    $perk  = is_array($perksInput[$i] ?? null) ? $perksInput[$i] : [];
    $icon  = textOf($perk['icon'] ?? null);
    $title = textOf($perk['title'] ?? null);
    $text  = textOf($perk['text'] ?? null);
    $label = "Perk ".($i + 1);

    if ($title === "" && $text === "") {
        continue;                        // empty row = no perk
    }
    if ($title === "") {
        $errors[] = "$label needs a title.";
    }
    if (!array_key_exists($icon, $perkIcons)) {
        $errors[] = "$label: pick an icon from the list.";
    }
    if (mb_strlen($title) > 40 || mb_strlen($text) > 100) {
        $errors[] = "$label is too long (title 40, short line 100 characters).";
    }
    $perkRows[] = [$icon, $title, blankToNull($text)];
}

// Shop links: a platform with no handle and no link gets no row (hidden)
$linksInput = is_array($_POST['shop_links'] ?? null) ? $_POST['shop_links'] : [];
$linkRows = [];                          // [[platform, handle, url], ...]
foreach ($linkPlatforms as $platform => $label) {
    $link   = is_array($linksInput[$platform] ?? null) ? $linksInput[$platform] : [];
    $handle = textOf($link['handle'] ?? null);
    $url    = textOf($link['url'] ?? null);

    if ($handle === "" && $url === "") {
        continue;
    }
    if (!isUrlOrBlank($url)) {
        $errors[] = "$label link isn't a valid web address.";
    }
    $linkRows[] = [$platform, blankToNull($handle), blankToNull($url)];
}

// Hashtags: one per line; skip blanks, add a # if missing, drop repeats
$hashtagList = [];
foreach (preg_split('/\R/', cleanField('hashtags')) as $line) {
    $tag = trim($line);
    if ($tag === "") {
        continue;
    }
    if ($tag[0] !== "#") {
        $tag = "#".$tag;
    }
    if (mb_strlen($tag) > 100) {
        $errors[] = "Hashtag $tag is too long.";
    }
    $hashtagList[] = $tag;
}
$hashtagList = array_values(array_unique($hashtagList));

// Rewards: rows with an id are existing rewards (update or hide); rows without one are new
// A new row with no name and no points is just an empty row, so it's skipped
$rewardsInput = is_array($_POST['rewards'] ?? null) ? $_POST['rewards'] : [];
$rewardUpdates = [];                     // [[id, name, type, cost, order], ...]
$rewardHides = [];                       // [id, ...] (Remove was checked)
$rewardInserts = [];                     // [[name, type, cost, order], ...]
$rewardOrder = 0;
foreach ($rewardsInput as $row) {
    if (!is_array($row)) {
        continue;
    }
    $rewardId = filter_var(textOf($row['id'] ?? null), FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $name     = textOf($row['name'] ?? null);
    $type     = textOf($row['type'] ?? null);
    $costText = textOf($row['point_cost'] ?? null);
    $remove   = textOf($row['remove'] ?? null) === "1";

    // Existing reward with Remove checked: hide it (no other checks needed)
    if ($rewardId !== false && $remove) {
        $rewardHides[] = $rewardId;
        continue;
    }
    // Empty new row: nothing to add
    if ($rewardId === false && $name === "" && $costText === "") {
        continue;
    }

    $label = $name !== "" ? "Reward \"$name\"" : "A reward";
    if ($name === "" || mb_strlen($name) > 100) {
        $errors[] = "$label needs a name (up to 100 characters).";
    }
    if (!in_array($type, $rewardTypes, true)) {
        $errors[] = "$label: pick a type from the list.";
    }
    $cost = filter_var($costText, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 100000]]);
    if ($cost === false) {
        $errors[] = "$label: points must be a whole number from 1 to 100000.";
    }

    if ($rewardId !== false) {
        $rewardUpdates[] = [$rewardId, $name, $type, $cost, $rewardOrder];
    } else {
        $rewardInserts[] = [$name, $type, $cost, $rewardOrder];
    }
    $rewardOrder++;
}


// ============ 3. Check the logo and photo (only check here; they're moved after saving) ============

$logo = $_FILES['logo'] ?? null;
$hasNewLogo = false;

if ($logo === null || $logo['error'] === UPLOAD_ERR_NO_FILE) {
    // No new logo chosen: keep the current one
} else if ($logo['error'] !== UPLOAD_ERR_OK) {
    $logoError = "Upload failed";
} else {
    $allowedTypes = ["image/png", "image/jpeg"];
    $maxSize = 2 * 1024 * 1024;
    // Is it really a PNG or JPG? (don't trust the browser's type)
    $imageInfo = getimagesize($logo['tmp_name']);
    $realType = $imageInfo ? $imageInfo['mime'] : "";
    if (!in_array($realType, $allowedTypes)) {
        $logoError = "Incorrect file type. Please upload a .png or .jpg image.";
    } else if ($logo['size'] > $maxSize) {
        $logoError = "Image too large. Logo cannot be larger than 2MB.";
    } else {
        $hasNewLogo = true;
        $extension = ($realType === "image/png") ? ".png" : ".jpg";
    }
}

// The big photo on the Join page
$photo = $_FILES['join_photo'] ?? null;
$hasNewPhoto = false;

if ($photo === null || $photo['error'] === UPLOAD_ERR_NO_FILE) {
    // No new photo chosen: keep the current one
} else if ($photo['error'] === UPLOAD_ERR_INI_SIZE) {
    // Bigger than the server allows
    $photoError = "Image too large. Photo cannot be larger than 5MB.";
} else if ($photo['error'] !== UPLOAD_ERR_OK) {
    $photoError = "Upload failed";
} else {
    $allowedPhotoTypes = ["image/png", "image/jpeg"];
    $maxPhotoSize = 5 * 1024 * 1024;
    // Is it really a PNG or JPG? (don't trust the browser's type)
    $photoInfo = getimagesize($photo['tmp_name']);
    $photoType = $photoInfo ? $photoInfo['mime'] : "";
    if (!in_array($photoType, $allowedPhotoTypes, true)) {
        $photoError = "Incorrect file type. Please upload a .png or .jpg image.";
    } else if ($photo['size'] > $maxPhotoSize) {
        $photoError = "Image too large. Photo cannot be larger than 5MB.";
    } else {
        $hasNewPhoto = true;
        $photoExtension = ($photoType === "image/png") ? ".png" : ".jpg";
    }
}


// ============ 4. Any problems? Save nothing and go back (checklist #9) ============

$imageProblems = [];                     // which pictures need fixing
if (isset($logoError)) {
    $_SESSION['logo_error'] = $logoError;
    $imageProblems[] = "logo";
}
if (isset($photoError)) {
    $_SESSION['photo_error'] = $photoError;
    $imageProblems[] = "photo";
}

if (count($errors) > 0 || count($imageProblems) > 0) {
    $_SESSION['toast'] = count($errors) > 0
        ? "Not saved: ".implode(" ", $errors)
        : "Not saved: please fix the ".implode(" and ", $imageProblems).".";
    header("Location: settings.php".(count($imageProblems) > 0 ? "#branding" : ""));
    exit;
}


// ============ 5. Save everything in one transaction ============
// All of it saves, or none of it does (like Approve on the Applications page)

// bind_param needs plain variables, so blank optional fields become NULL first
$welcomeDb = blankToNull($welcome);
$rulesDb   = blankToNull($rules);
$discordDb = blankToNull($discord);
$fbGroupDb = blankToNull($fbGroup);

try {
    $db->begin_transaction();

    // 5a. One-value settings (checklist #6: prepared statement)
    $stmt = $db->prepare(
        "UPDATE shops SET
            shop_name = ?, timezone = ?, background_preset = ?,
            button_color = ?, accent_color = ?,
            welcome_message = ?, rules = ?, referral_bonus_points = ?,
            discord_url = ?, facebook_group_url = ?, application_retention_years = ?
         WHERE id = ?"
    );
    // s = text, i = whole number (one letter per ?)
    $stmt->bind_param("sssssssissii",
        $shopName, $timezone, $background,
        $buttonColor, $accentColor,
        $welcomeDb, $rulesDb, $referral,
        $discordDb, $fbGroupDb, $retention,
        $shopId);
    $stmt->execute();

    // 5b. Point values: add the row, or update it if this shop already has one
    $stmt = $db->prepare(
        "INSERT INTO point_values (shop_id, platform, points) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE points = VALUES(points)"
    );
    foreach ($pointValues as $platform => $points) {
        $stmt->bind_param("isi", $shopId, $platform, $points);
        $stmt->execute();
    }

    // 5c. Perks: clear the old ones, add the new ones in order
    deleteForShop($db, "perks", $shopId);
    $stmt = $db->prepare("INSERT INTO perks (shop_id, icon, title, text, sort_order) VALUES (?, ?, ?, ?, ?)");
    foreach ($perkRows as $order => [$icon, $title, $text]) {
        $stmt->bind_param("isssi", $shopId, $icon, $title, $text, $order);
        $stmt->execute();
    }

    // 5d. Shop links: clear, then add the platforms that have a value
    deleteForShop($db, "shop_links", $shopId);
    $stmt = $db->prepare("INSERT INTO shop_links (shop_id, platform, handle, url) VALUES (?, ?, ?, ?)");
    foreach ($linkRows as [$platform, $handle, $url]) {
        $stmt->bind_param("isss", $shopId, $platform, $handle, $url);
        $stmt->execute();
    }

    // 5e. Hashtags: clear, then add one row per line
    deleteForShop($db, "shop_hashtags", $shopId);
    $stmt = $db->prepare("INSERT INTO shop_hashtags (shop_id, hashtag, sort_order) VALUES (?, ?, ?)");
    foreach ($hashtagList as $order => $tag) {
        $stmt->bind_param("isi", $shopId, $tag, $order);
        $stmt->execute();
    }

    // 5f. Rewards. Never deleted, because past redemptions point to them by id:
    //     edits keep the same row, Remove hides it, new ones are added
    //     (every UPDATE checks shop_id, so one shop can't change another shop's rewards)
    $stmt = $db->prepare("UPDATE rewards SET name = ?, type = ?, point_cost = ?, sort_order = ?, is_active = 1
        WHERE id = ? AND shop_id = ?");
    foreach ($rewardUpdates as [$rewardId, $name, $type, $cost, $order]) {
        $stmt->bind_param("ssiiii", $name, $type, $cost, $order, $rewardId, $shopId);
        $stmt->execute();
    }
    $stmt = $db->prepare("UPDATE rewards SET is_active = 0 WHERE id = ? AND shop_id = ?");
    foreach ($rewardHides as $rewardId) {
        $stmt->bind_param("ii", $rewardId, $shopId);
        $stmt->execute();
    }
    $stmt = $db->prepare("INSERT INTO rewards (shop_id, name, type, point_cost, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)");
    foreach ($rewardInserts as [$name, $type, $cost, $order]) {
        $stmt->bind_param("issii", $shopId, $name, $type, $cost, $order);
        $stmt->execute();
    }

    $db->commit();
} catch (mysqli_sql_exception $e) {
    // Something failed: undo every change above, log the details, tell the owner
    $db->rollback();
    error_log("save-settings.php: ".$e->getMessage());
    $_SESSION['toast'] = "Something went wrong. Nothing was saved.";
    header("Location: settings.php");
    exit;
}


// ============ 6. Move the new logo and photo (only after the database save worked) ============

$uploaded = [];                          // pictures that were saved
$notUploaded = [];                       // pictures that couldn't be saved

// Build the folder path; create it if it doesn't exist yet
$uploadFolder = __DIR__."/uploads/shop-".$shopId;
if (($hasNewLogo || $hasNewPhoto) && !is_dir($uploadFolder)) {
    mkdir($uploadFolder, 0755, true);
}

if ($hasNewLogo) {
    // Give it a safe name chosen by the app (never the owner's filename)
    $safeName = "logo-".date("Ymd-His").$extension;

    // Delete the old logo, so each shop keeps only one
    foreach (glob($uploadFolder."/logo-*") as $oldLogo) {
        unlink($oldLogo);
    }

    if (move_uploaded_file($logo['tmp_name'], $uploadFolder."/".$safeName)) {
        // Remember where the logo lives, for other pages to use
        $logoPath = "uploads/shop-".$shopId."/".$safeName;
        $stmt = $db->prepare("UPDATE shops SET logo_path = ? WHERE id = ?");
        $stmt->bind_param("si", $logoPath, $shopId);
        $stmt->execute();
        $uploaded[] = "logo";
    } else {
        $notUploaded[] = "logo";
    }
}

if ($hasNewPhoto) {
    // Give it a safe name chosen by the app (never the owner's filename)
    $photoName = "join-photo-".date("Ymd-His").$photoExtension;

    if (move_uploaded_file($photo['tmp_name'], $uploadFolder."/".$photoName)) {
        // Remember where the photo lives, for the Join page
        $photoPath = "uploads/shop-".$shopId."/".$photoName;
        $stmt = $db->prepare("UPDATE shops SET join_photo_path = ? WHERE id = ?");
        $stmt->bind_param("si", $photoPath, $shopId);
        $stmt->execute();

        // Delete the old photo, so each shop keeps only one
        foreach (glob($uploadFolder."/join-photo-*") as $oldPhoto) {
            if (basename($oldPhoto) !== $photoName) {
                unlink($oldPhoto);
            }
        }
        $uploaded[] = "photo";
    } else {
        $notUploaded[] = "photo";
    }
}

// Pick the message that fits what happened
$message = "Settings saved.";
if (count($notUploaded) > 0) {
    $message = "Settings saved, but the ".implode(" and ", $notUploaded)." couldn't be uploaded.";
} else if (count($uploaded) > 0) {
    $message = "Settings saved and ".implode(" and ", $uploaded)." uploaded!";
}

// Success shows as a toast on Settings
$_SESSION['toast'] = $message;
header("Location: settings.php");
exit;