<?php
// While building: show every error on the page instead of a blank screen 
ini_set('display_errors', 1); // print errors in the browser
error_reporting(E_ALL); // report every kind of error, even small warnings

    $name = preg_replace("/[\t\r\n]+/", " ", $_POST["name"]);
    $email = preg_replace("/[\t\r\n]+/", " ", $_POST["email"]);
    $instagram = preg_replace("/[\t\r\n]+/", " ", $_POST["instagram"]);
    $filepath = __DIR__ . "/data/applications.txt";
    $line = $name . "\t" . $email . "\t" . $instagram . "\n";
    $fp = fopen($filepath, "ab");

    if ($fp) {
        flock($fp, LOCK_EX);
        fwrite($fp, $line);
        flock($fp, LOCK_UN);
        fclose($fp);
    }
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Application received</title>
        <link href="style.css" rel="stylesheet"/>
    </head>
    <body>
        <header>
            <h1>Hippie Goth Stickers</h1>
            <p>Share the stickers you love and earn rewards for every post.</p>
        </header>
        <main>
            <h2>
                <?php
                    echo "Thanks, ".htmlspecialchars($name)."!";
                ?>
            </h2>
            <p>We'll email you at
                <?php
                    echo htmlspecialchars($email);
                ?>
                once your application is reviewed.
            </p>
            <?php
                if ($instagram != "") {
                    echo "<p>We'll check out your Instagram, ".htmlspecialchars($instagram).".</p>";
                }
                else {
                    echo "<p>No Instagram yet? You can add your accounts after you're approved.</p>";
                }
            ?>
        </main>
    </body>
</html>