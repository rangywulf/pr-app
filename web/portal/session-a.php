<?php
// Must come before any HTML, even a blank line
session_start();

// Remember this on every page
$_SESSION["rep_name"] = "Ben";
?>
<p>Saved! <a href="session-b.php">Go to page B</a></p>