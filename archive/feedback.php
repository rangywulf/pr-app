<?php
    require_once __DIR__."/page.php";
    $feedbackpage = new Page();
    $feedbackpage->title = "Feedback";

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
    ob_start();
?>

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
                <div class="feedback-thanks">
                    <h2>Thanks! We got your feedback.</h2>
                    <p>We read every message. It helps us make Shiver better.</p>
                    <a href="feedback.php" class="button-link">Send more feedback</a>
                </div>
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
<?php
    $feedbackpage->content = ob_get_clean();
    $feedbackpage->Display();
?>