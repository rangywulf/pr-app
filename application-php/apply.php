<?php
// While building: show every error on the page instead of a blank screen 
ini_set('display_errors', 1); // print errors in the browser
error_reporting(E_ALL); // report every kind of error, even small warnings

    class FileOpenException extends Exception {}
    class FileLockException extends Exception {}
    class FileWriteException extends Exception {}

    $name = preg_replace("/[\t\r\n]+/", " ", $_POST["name"]);
    $email = preg_replace("/[\t\r\n]+/", " ", $_POST["email"]);
    $instagram = preg_replace("/[\t\r\n]+/", " ", $_POST["instagram"]);
    $filepath = __DIR__ . "/data/applications.txt";
    $line = $name . "\t" . $email . "\t" . $instagram . "\n";
    $errorMessage = "";
    
    try {
        $fp = @fopen($filepath, "ab");

        if (!$fp) {
            throw new FileOpenException();
        }
        if (!flock($fp, LOCK_EX)) {
            throw new FileLockException();
        }
        if(!fwrite($fp, $line)){
            throw new FileWriteException();
        }

        flock($fp, LOCK_UN);
        fclose($fp);
    }
    catch (FileOpenException $e) {
        $errorMessage = "Sorry, we couldn't open our applications file. Please try again later.";
    }
    catch (FileLockException $e) {
        $errorMessage = "Sorry, the applications file is busy. Please try again in a moment.";
    }
    catch (FileWriteException $e) {
        $errorMessage = "Sorry, we couldn't save your application. Please try again later.";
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
            <?php if ($errorMessage != "") { ?>
                <h2>Something went wrong</h2>
                <p><?php echo htmlspecialchars($errorMessage); ?></p>
            <?php } else { ?>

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
            <?php } ?>
        </main>
    </body>
</html>