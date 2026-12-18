<?php
    // Open this visitor's session so we can see who they are
    session_start();

    // No rep id means they aren't logged in as a rep: send them to Login
    if (!isset($_SESSION["rep_id"])) {
        header("Location: login.php");
        exit;
    }

    // Every page that loads this file can use these two
    $userId = $_SESSION["user_id"];
    $repId = $_SESSION["rep_id"];

    // Make a secret token once per login. Only our own forms know it
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    // True if the form that was sent has the right token
    function tokenIsRight() {
        $sentToken = $_POST["csrf_token"] ?? "";
        return is_string($sentToken) && hash_equals($_SESSION["csrf_token"], $sentToken);
    }