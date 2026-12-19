<?php
    class Page {
        public $title = "Shiver";
        public $content = "";
        public $script = "";
        public $data = "";
        public $buttons = array("Overview" => "index.php",
                            "Reps" => "reps.php",
                            "Applications" => "applications.php",
                            "Posts" => "posts.php",
                            "Redeem" => "redeem.php",
                            "Campaigns" => "campaigns.php",
                            "Settings" => "settings.php");
        
        public function __set($name, $value) {
            $this->$name = $value;
        }

        // Writes a script tag with the file's last-saved time on the end,
        // so every browser loads a fresh copy whenever the file changes
        public function ScriptTag($file) {
            // basename() keeps the file inside js/ (no "../" tricks), and a missing file is skipped instead of warning
            $file = basename($file);
            $path = __DIR__."/js/".$file;
            if (!is_file($path)) {
                return;
            }
            $version = filemtime($path);
            echo '<script src="js/'.htmlspecialchars($file).'?v='.$version.'" defer></script>';
        }

        // Safety headers sent with every dashboard page (only if nothing has been printed yet)
        public function SendSecurityHeaders() {
            if (headers_sent()) {
                return;
            }
            // Don't let the browser guess a file's type (a "picture" can't be run as a script)
            header("X-Content-Type-Options: nosniff");
            // Don't let other sites show the dashboard inside a frame (stops click-tricking)
            header("X-Frame-Options: DENY");
            // Don't send the dashboard's address to other sites when a link is clicked
            header("Referrer-Policy: same-origin");
        }

        public function Display() {
            $this->SendSecurityHeaders();
            $this->DisplayHeader();
            $this->DisplayMenu();
            echo $this->content;
            $this->DisplayFooter();
        }

        // The logged-in owner's name and email, and their shop's name, for the top bar
        public function OwnerInfo() {
            // These come from db.php and current-shop.php, which the page already loaded
            global $db, $ownerId, $shopId;
            if (!isset($db, $ownerId, $shopId)) {
                return null;
            }

            $stmt = $db->prepare("SELECT users.name, users.email, shops.shop_name
                FROM shops JOIN users ON users.id = shops.owner_user_id
                WHERE shops.id = ? AND users.id = ?");
            $stmt->bind_param('ii', $shopId, $ownerId);
            $stmt->execute();
            return $stmt->get_result()->fetch_assoc();
        }

        // First letters of the shop's first two words, like HG
        public function ShopInitials($shopName) {
            $initials = "";
            foreach (array_slice(explode(" ", trim($shopName)), 0, 2) as $word) {
                if (preg_match('/^./u', $word, $letter)) {
                    $initials .= strtoupper($letter[0]);
                }
            }
            return $initials;
        }

        public function DisplayHeader() {
            ?> 
            <!DOCTYPE html>
            <html lang="en">

            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <!-- The secret token, for data-access.js to send with every change -->
                <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION["csrf_token"] ?? ""); ?>">
                <title><?php echo htmlspecialchars($this->title); ?> | Shiver</title>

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

                <!-- Chart library and scripts -->
                <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
                <?php if ($this->data !== ""): ?>
                    <!-- Real data from the database (each page builds this with json_encode(..., JSON_HEX_TAG),
                         which turns < and > into codes so a value can never close this script tag) -->
                    <script><?php echo $this->data; ?></script>
                <?php else: ?>
                    <!-- Fake sample data (pages not connected to the database yet) -->
                    <?php $this->ScriptTag("data.js"); ?>
                <?php endif; ?>
                
                <?php $this->ScriptTag("data-access.js"); ?>
                <?php $this->ScriptTag("logic.js"); ?>
                <?php $this->ScriptTag("ui.js"); ?>
                <?php if ($this->script !== "") { $this->ScriptTag($this->script); } ?>
            </head>

            <body>
                <!-- Top bar: menu button, logo, and shop (same on every page) -->
                <header class="top-bar">
                    <button type="button" class="menu-button" id="menu-button" aria-label="Open menu" aria-controls="main-nav"
                        aria-expanded="false">&#9776;</button>
                    <img src="images/Shiver_Main_Logo_White.png" alt="Shiver" class="logo" />
                    <?php $owner = $this->OwnerInfo(); ?>
                    <?php if ($owner !== null): ?>
                        <!-- The shop's name opens the owner's menu -->
                        <details class="owner-menu" id="owner-menu">
                            <summary class="shop-account">
                                <span class="shop-avatar" aria-hidden="true"><?php echo htmlspecialchars($this->ShopInitials($owner["shop_name"])); ?></span>
                                <span class="shop-name"><?php echo htmlspecialchars($owner["shop_name"]); ?></span>
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </summary>

                            <div class="owner-menu-list">
                                <div class="owner-menu-person">
                                    <strong><?php echo htmlspecialchars($owner["name"]); ?></strong>
                                    <span><?php echo htmlspecialchars($owner["email"]); ?></span>
                                </div>
                                <a href="account.php"><i class="bi bi-person" aria-hidden="true"></i> Account settings</a>
                                <a href="change-password.php"><i class="bi bi-lock" aria-hidden="true"></i> Change password</a>
                                <a href="../portal/logout.php" class="owner-menu-logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</a>
                            </div>
                        </details>
                    <?php endif; ?>
                </header>
            <?php
        }

        public function DisplayMenu() {
            echo '<nav class="sidebar" id="main-nav" aria-label="Main">';
            foreach ($this->buttons as $label => $url) {
                $this->DisplayButton($label, $url);
            }
            echo '</nav>';
        }

        public function DisplayButton($label, $url) {
            // Escaped even though they're typed in this file, so it stays safe if they ever come from the database
            $safeLabel = htmlspecialchars($label);
            $safeUrl = htmlspecialchars($url);
            if ($label === $this->title) {
                echo '<a href="'.$safeUrl.'" class="nav-link active" aria-current="page">'.$safeLabel.'</a>';
            } else {
                echo '<a href="'.$safeUrl.'" class="nav-link">'.$safeLabel.'</a>';
            }
        }

        public function DisplayFooter(){
            ?>
                        <footer class="site-footer">
                            <p>© <?php echo date("Y"); ?> Shiver · v1.0</p>
                            <p>
                                <a href="contact.php">Contact Us</a> · <a href="#">Help</a> · <a href="mailto:support@kelpkin.tech">support@kelpkin.tech</a> · <a href="#">Privacy</a> · <a href="#">Terms</a>
                            </p>
                        </footer>    
                    </body>
                </html>
            <?php
        }
    }
?>