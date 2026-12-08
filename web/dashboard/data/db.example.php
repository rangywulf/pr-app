<?php
    // Copy this file, rename the copy to db.php, and fill in your own database login.
    // db.php is kept off GitHub (see .gitignore) so real passwords never get shared.
    $db = new mysqli('localhost', 'your_username', 'your_password', 'shiver');
    if ($db->connect_errno) {
        echo "<p>Database couldn't connect</p>";
        exit;
    }
?>