<?php
    // Saves new feedback to the file when the form is sent
    date_default_timezone_set('America/Denver');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $topic = $_POST['topic'];
        $message = trim($_POST['message']);
        $message = str_replace(array("\t", "\r\n", "\n"), " ", $message);
        $date = date('Y-m-d');
        $line = $date."\t".$topic."\t".$message."\n";
        $file = fopen('data/feedback.txt', 'ab');
        fwrite($file, $line);
        fclose($file);
        header('Location: feedback.php?sent=1');
        exit;
    }
    
    // Read this shop's saved feedback, newest first
    $lines = file('data/feedback.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $lines = array_reverse($lines);

    // Gets the search text from the address box, or an empty string if there isn't one
    $search = trim($_GET['search'] ?? '');

    // Keeps only the lines that match the search pattern (upper or lowercase)
    if ($search !== '') {
        $pattern = '/'.$search.'/i';
        $results = array();
        foreach ($lines as $line) {
            if (preg_match($pattern, $line) === 1) {
                $results[] = $line;
            }
        }
        $lines = $results;
    }
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback | Shiver</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
        rel="stylesheet">

    <!-- Bootstrap Icons (social media logos in the side panel) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />

    <!-- Site styles -->
    <link href="css/brand.css" rel="stylesheet" />
    <link href="css/layout.css" rel="stylesheet" />
    <link href="css/components.css" rel="stylesheet" />

    <!-- Scripts -->
    <script src="js/ui.js" defer></script>
    
</head>

<body>
    <!-- Top bar: menu button, logo, and shop (same on every page) -->
    <header class="top-bar">
        <button type="button" class="menu-button" id="menu-button" aria-label="Open menu" aria-controls="main-nav"
            aria-expanded="false">&#9776;</button>
        <img src="images/Shiver_Main_Logo_White.png" alt="Shiver" class="logo" />
        <div class="shop-account"><span class="shop-avatar" aria-hidden="true">HG</span><span class="shop-name">Hippie
                Goth Stickers</span></div>
    </header>

    <!-- Sidebar navigation (same on every page) -->
    <nav class="sidebar" id="main-nav" aria-label="Main">
        <a href="index.html" class="nav-link">Overview</a>
        <a href="reps.html" class="nav-link">Reps</a>
        <a href="posts.html" class="nav-link">Posts</a>
        <a href="redeem.html" class="nav-link">Redeem</a>
        <a href="feedback.php" class="nav-link active" aria-current="page">Feedback</a>
    </nav>

    <!-- Page content: everything unique to Feedback -->
    <main class="page-content">
        <!-- Page title, and subtitle -->
        <header class="page-header">
            <div class="page-header-text">
                <h1>Feedback</h1>
                <p class="page-subtitle">Tell us what's working and what isn't</p>
            </div>
        </header>
        <!-- Feedback form -->
        <section class="panel feedback-panel">
            <?php if (isset($_GET['sent'])):?>
                <h2>Thanks! We got your feedback.</h2>
                <p>We read every message. It helps us make Shiver better.</p>
                <a href="feedback.php" class="button-link">Send more feedback</a>
            <?php else: ?>
            <form method="post" action="feedback.php">
                <h2>Send us feedback</h2>
                <div class="form-field">
                    <label for="topic">Topic</label>
                    <select id="topic" name="topic">
                        <option>Bug</option>
                        <option>Idea</option>
                        <option>Praise</option>
                        <option>Other</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows=4 required></textarea>
                </div>
                <button type="submit" class="button-link">Send feedback</button>
            </form>
            <?php endif; ?>
        </section>
        
        <!-- Your past feedback list -->
        <section class="panel feedback-panel">
            <h2>Your past feedback</h2>
            <form method="get" action="feedback.php" class="toolbar">
                <input type="search" name="search" class="search-input" placeholder="Search" aria-label="Search feedback" value="<?=htmlspecialchars($search) ?>" />
                <button type="submit" class="button-link">Search</button>
            </form>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Topic</th>
                        <th>Message</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($lines) === 0): ?>
                        <tr class="empty-row">
                            <td colspan=3>No feedback found</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($lines as $line): ?>
                        <?php $parts = explode("\t", $line); ?>
                        <tr>
                            <td><?=htmlspecialchars($parts[0]) ?></td>
                            <td><?=htmlspecialchars($parts[1]) ?></td>
                            <td><?=htmlspecialchars($parts[2]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>

</html>