<?php
    // Checks the login, then sets $shopId to the shop this owner runs.
    // Every dashboard page and every file that saves changes loads this

    // Open this visitor's session, unless the page already did
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // No shop means they aren't logged in as an owner
    if (!isset($_SESSION["owner_shop_id"])) {
        // The -actions.php files reply to JavaScript, so they send a message instead of a page
        if (str_ends_with(basename($_SERVER["SCRIPT_NAME"]), "-actions.php")) {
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