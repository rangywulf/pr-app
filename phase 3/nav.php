<?php
    function navClass($linkTitle, $pageTitle) {
        if ($linkTitle === $pageTitle) {
            return "nav-link active";
        }
        return "nav-link";
    }

    function navCurrent($linkTitle, $pageTitle) {
        if ($linkTitle === $pageTitle) {
            return 'aria-current="page"';
        }
        return "";
    }
?>

<nav class="sidebar" id="main-nav" aria-label="Main">
    <a href="index.php" class="<?php echo navClass("Overview", $pageTitle); ?>" <?php echo navCurrent("Overview", $pageTitle); ?>>Overview</a>
    <a href="reps.php" class="<?php echo navClass("Reps", $pageTitle); ?>" <?php echo navCurrent("Reps", $pageTitle); ?>>Reps</a>
    <a href="posts.php" class="<?php echo navClass("Posts", $pageTitle); ?>" <?php echo navCurrent("Posts", $pageTitle); ?>>Posts</a>
    <a href="redeem.php" class="<?php echo navClass("Redeem", $pageTitle); ?>" <?php echo navCurrent("Redeem", $pageTitle); ?>>Redeem</a>
    <a href="feedback.php" class="<?php echo navClass("Feedback", $pageTitle); ?>" <?php echo navCurrent("Feedback", $pageTitle); ?>>Feedback</a>
</nav>