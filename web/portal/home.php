<?php
    // Only logged-in reps can see this page
    require __DIR__."/rep-check.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Portal Home</title>
</head>
<body>
    <h1>Portal Home</h1>
    <p>User id: <?php echo htmlspecialchars($userId); ?></p>
    <p>Rep id: <?php echo htmlspecialchars($repId); ?></p>
    <p><a href="logout.php">Log out</a></p>
</body>
</html>