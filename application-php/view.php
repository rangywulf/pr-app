<?php
    // While building: show every error on the page instead of a blank screen 
    ini_set('display_errors', 1); // print errors in the browser
    error_reporting(E_ALL); // report every kind of error, even small warnings

    $filepath = __DIR__ . "/data/applications.txt";
    $applications = array();
    $lines = file($filepath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $fields = explode("\t", $line);
            $applications[] = array($fields[0], $fields[1], $fields[2]);
        }
    }
    sort($applications);
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Applications</title>
        <link href="style.css" rel="stylesheet"/>
    </head>
    <body>
        <header>
            <h1>Hippie Goth Stickers</h1>
            <p>Share the stickers you love and earn rewards for every post.</p>
        </header>
        <main>
            <h2>All applications</h2>
            <?php
                if (count($applications) > 0) {
                    foreach ($applications as $row) { 
                        echo "<p>" . htmlspecialchars($row[0]) . " | " . htmlspecialchars($row[1]) . " | " . htmlspecialchars($row[2]) . "</p>";
                    }           
                }
            ?>
        </main>
    </body>
</html>