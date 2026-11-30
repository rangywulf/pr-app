<?php
    // While building: show every error on the page instead of a blank screen 
    ini_set('display_errors', 1); // print errors in the browser
    error_reporting(E_ALL); // report every kind of error, even small warnings

    $filepath = __DIR__ . "/data/applications.txt";
    $fp = fopen($filepath, "rb");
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
                if ($fp) {
                    while (($row = fgets($fp)) !== false) { //grab the next line; stop at the end
                        echo "<p>" . htmlspecialchars($row) . "</p>";
                    };
                    fclose($fp);
                };
            ?>
        </main>
    </body>
</html>