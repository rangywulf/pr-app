<?php
session_start();

// Use the saved name, or "nobody" if there isn't one
$name = $_SESSION["rep_name"] ?? "nobody";
?>
<p>Logged in as: <?php echo htmlspecialchars($name); ?></p>