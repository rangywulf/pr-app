<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shiver | Owner Login</title>
    <!-- Point these at your real CSS files (same links your other pages use) -->
    <link rel="stylesheet" href="brand.css">
    <link rel="stylesheet" href="components.css">
</head>
<body>
    <main class="login-box">
        <h1>Owner Login</h1>

        <!-- method="post" keeps the password OUT of the URL -->
        <!-- action = the page that checks the login (we build it next) -->
        <form method="post" action="login-check.php">

            <label for="email">Email</label>
            <!-- type="email" makes the browser check the format -->
            <input type="email" id="email" name="email" required>

            <label for="password">Password</label>
            <!-- type="password" hides what you type as dots -->
            <input type="password" id="password" name="password" required>

            <button type="submit">Log in</button>
        </form>
    </main>
</body>
</html>