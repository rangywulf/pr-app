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