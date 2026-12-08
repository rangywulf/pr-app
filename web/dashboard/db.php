<?php
    $db = new mysqli('localhost', 'root', 'root', 'shiver');
    if ($db->connect_errno) {
        echo "<p>Database couldn't connect</p>";
        exit;
    }
?>