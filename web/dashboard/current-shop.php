<?php
    // Checks the login, then sets $shopId to the shop this owner runs.
    // Every dashboard page and every file that saves changes loads this

    // Open this visitor's session, unless the page already did
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // The -actions.php files reply to JavaScript, so they send a message instead of a page
    $currentFile = basename($_SERVER["SCRIPT_NAME"]);
    $isActionsFile = str_ends_with($currentFile, "-actions.php");

    // No shop means they aren't logged in as an owner
    if (!isset($_SESSION["owner_shop_id"])) {
        if ($isActionsFile) {
            http_response_code(401);
            header("Content-Type: application/json");
            echo json_encode(["ok" => false, "error" => "Log in again to make changes."]);
            exit;
        }

        // Everyone else goes to Login
        header("Location: ../portal/login.php");
        exit;
    }

    // Every dashboard file can use these two
    $ownerId = (int) $_SESSION["user_id"];
    $shopId = (int) $_SESSION["owner_shop_id"];

    // Make a secret token once per login. Only our own forms know it
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    // These pages check the token themselves, so they can show the message on the form
    $checksItself = ["account.php", "change-password.php", "contact.php"];

    // When an upload is too big, PHP throws the whole form away, token included.
    // Nothing can be saved from an empty form, so the page gets to show its own message
    $formWasThrownAway = !$isActionsFile && count($_POST) === 0 && count($_FILES) === 0
        && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0;

    // Every other change needs the right token
    if ($_SERVER["REQUEST_METHOD"] === "POST" && !in_array($currentFile, $checksItself, true) && !$formWasThrownAway) {
        // JavaScript sends the token in a header, and forms send it in a hidden box
        $sentToken = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? $_POST["csrf_token"] ?? "";

        if (!is_string($sentToken) || !hash_equals($_SESSION["csrf_token"], $sentToken)) {
            if ($isActionsFile) {
                http_response_code(403);
                header("Content-Type: application/json");
                echo json_encode(["ok" => false, "error" => "This page expired. Refresh it and try again."]);
                exit;
            }

            // Go back to the page they were on, with a message in the corner
            if ($currentFile === "applications.php") {
                header("Location: applications.php?done=expired");
            } elseif ($currentFile === "campaigns.php") {
                $_SESSION["toast"] = "Your form expired. Try again.";
                $openTab = ($_GET["tab"] ?? "") === "products" ? "products" : "promos";
                header("Location: campaigns.php?tab=".$openTab);
            } elseif ($currentFile === "save-settings.php") {
                $_SESSION["toast"] = "Your form expired. Try again.";
                header("Location: settings.php");
            } else {
                header("Location: index.php");
            }
            exit;
        }
    }