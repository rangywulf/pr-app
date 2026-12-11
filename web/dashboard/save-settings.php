<?php
// Start the session so we can pass the message back to Settings
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Get the shop ID (from current-shop.php)
require_once __DIR__."/current-shop.php";
// Did a file actually arrive? and did PHP report an error?
if ($_FILES['logo']['error'] === UPLOAD_ERR_NO_FILE) {
    //skip the upload
    $message = "Settings saved.";
} else if ($_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
    // stop and tell the owner it failed
    $logoError = "Upload failed";
} else {
    $allowedTypes = ["image/png", "image/jpeg"];
    $maxSize = 2 * 1024 * 1024;
    // is it really a png, jpg?
    $imageInfo = getimagesize($_FILES['logo']['tmp_name']);
    $realType = $imageInfo ? $imageInfo['mime'] : "";
    if (!in_array($realType, $allowedTypes)) {
        // stop and tell the owner
        $logoError = "Incorrect file type. Please upload a .png or .jpg image.";
    }
    //is it a reasonable size? 
    else if ($_FILES['logo']['size'] > $maxSize) {
        // Stop and tell the owner
        $logoError = "Image too large. Logo cannot be larger than 2MB.";
    } else {
        // Build the folder path
        $uploadFolder = __DIR__."/uploads/shop-".$shopId;
        // Check if the folder exists; create it if not
        if (!is_dir($uploadFolder)) {
            mkdir($uploadFolder);
        }
        // give it a safe name
        $timestamp = date("Ymd-His");
        if ($realType === "image/png") {
            $extension = ".png";
        } else {
            $extension = ".jpg";
        }
        $safeName = "logo-".$timestamp.$extension;
        // delete the old logo
        $oldLogos = glob($uploadFolder."/logo-*");
        foreach ($oldLogos as $oldLogo) {
            unlink($oldLogo);
        }
        // Move the uploaded file into it
        move_uploaded_file($_FILES['logo']['tmp_name'], $uploadFolder."/".$safeName);
        $message = "Logo uploaded!";
    }    
}
// Errors stick to the Logo field; success shows as a toast
if (isset($logoError)) {
    $_SESSION['logo_error'] = $logoError;
    header("Location: settings.php#branding");   // jumps to the Branding section
} else {
    $_SESSION['toast'] = $message;
    header("Location: settings.php");
}
exit;
?>