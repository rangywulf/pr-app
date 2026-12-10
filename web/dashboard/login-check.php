<?php
// Start (or resume) a session so PHP can remember who logged in
session_start();

// Your existing connection file (gives us $db)
require_once 'db.php';

// 1. Only accept POST (same rule as apply.php)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// 2. Clean the inputs (?? '' = use blank if the field is missing)
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';   // never trim passwords

$accepted = false;   // assume rejected until proven otherwise

// 3. Look up the owner by email with a prepared statement
$stmt = $db->prepare(
    "SELECT id, name, password_hash FROM users
     WHERE email = ? AND role = 'owner'"
);
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();   // null if no match

// 4. Check the typed password against the stored hash
if ($user && password_verify($password, $user['password_hash'])) {
    $accepted = true;

    // New session id after login (stops "session fixation" attacks)
    session_regenerate_id(true);

    // Remember who this is for other pages
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name']    = $user['name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shiver | Login</title>
    <link rel="stylesheet" href="brand.css">
    <link rel="stylesheet" href="components.css">
</head>
<body>
<main class="login-box">
<?php if ($accepted): ?>
    <!-- htmlspecialchars = safely show text from the database -->
    <h1>Welcome back, <?= htmlspecialchars($user['name']) ?>! 🦈</h1>
    <p><a href="index.php">Go to your dashboard</a></p>
<?php else: ?>
    <h1>Login failed</h1>
    <p>Wrong email or password.</p>
    <p><a href="login.php">Try again</a></p>
<?php endif; ?>
</main>
</body>
</html>