<?php
    // Open this visitor's session so we can clear it
    session_start();

    // Empty everything Login saved (user id, shop id, rep id)
    $_SESSION = [];

    // Delete the session cookie from the browser
    setcookie(session_name(), "", time() - 3600, "/");

    // Delete the session on the server
    session_destroy();

    // Go back to the Login page
    header("Location: login.php");
    exit;