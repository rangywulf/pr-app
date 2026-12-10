<?php
    require_once __DIR__."/page.php";
    require_once __DIR__."/current-shop.php";

    $filespage = new Page();
    $filespage->title = "Brand files";

    // Show times in Mountain time (later this can come from the Time zone setting)
    date_default_timezone_set("America/Denver");

    // The shop's upload folder (same path save-settings.php saves into)
    $uploadFolder = __DIR__."/uploads/shop-".$shopId;

    // Get the file names, or an empty list if the folder doesn't exist yet
    $files = [];
    if (is_dir($uploadFolder)) {
        $files = array_diff(scandir($uploadFolder), [".", ".."]);
    }

    ob_start();
?>

<main class="page-content">
    <header class="page-header">
        <div class="page-header-text">
            <h1>Brand files</h1>
        </div>
    </header>
        <section class="panel">
        <?php if (empty($files)): ?>
            <!-- Nothing uploaded yet -->
            <p>No files uploaded yet.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>File name</th>
                        <th>Size</th>
                        <th>Uploaded</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($files as $file): ?>
                        <?php
                            $path    = $uploadFolder."/".$file;                         // where the file is on the computer (for size and date)
                            $webPath = "uploads/shop-".$shopId."/".rawurlencode($file);  // where the browser can find it (for the picture)
                        ?>
                        <tr>
                            <td><img src="<?= $webPath ?>" alt="<?= htmlspecialchars($file) ?>" class="file-thumb"></td>
                            <td><?= round(filesize($path) / 1024) ?> KB</td>
                            <td><?= date("M j, Y g:i a", filemtime($path)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>

<?php
    $filespage->content = ob_get_clean();
    $filespage->Display();
?>