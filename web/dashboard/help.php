<?php
    // Hide error details from visitors; log them instead
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);

    require_once __DIR__."/page.php";
    require_once __DIR__."/current-shop.php";
    require_once __DIR__."/db.php";

    $faqpage = new Page();
    $faqpage->title = "FAQ";
    ob_start();
?>

    <!-- Page content: everything unique to the FAQ -->
    <main class="page-content faq-page">
        <header class="page-header">
            <div class="page-header-text">
                <h1>FAQ</h1>
                <p class="page-subtitle">Click a question to see the steps.</p>
            </div>
        </header>

        <!-- Reps and applications -->
        <section class="faq-group">
            <h2>Reps and applications</h2>

            <details class="faq-item">
                <summary>How do I get people to apply?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Applications</strong> in the menu.</li>
                        <li>Find the box called <strong>Application link</strong>.</li>
                        <li>Click the <strong>Copy</strong> button in that box.</li>
                        <li>Paste the link anywhere you'd like, such as a social media post, an email, or your website.</li>
                    </ol>
                    <p class="faq-note">The link opens your Join page. To change what it says, click <strong>Settings</strong>, then the <strong>Join page</strong> tab.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I approve an application?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Applications</strong> in the menu.</li>
                        <li>Stay on the <strong>Pending</strong> tab and read the person's card.</li>
                        <li>Click <strong>Approve</strong> on their card.</li>
                        <li>A box opens to make sure. Click <strong>Approve</strong> again.</li>
                        <li>Another box shows their invite code. Shiver emails it to them too.</li>
                        <li>Click <strong>Done</strong>.</li>
                    </ol>
                    <p class="faq-note">The code works for 7 days. If it runs out, click the <strong>Approved</strong> tab, then <strong>New code</strong> next to their name. Someone who already has a Shiver account doesn't need a code.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I add a rep myself?</summary>
                <div class="faq-answer">
                    <p>Use this when someone is joining your team without applying.</p>
                    <ol class="faq-steps">
                        <li>Click <strong>Reps</strong> in the menu.</li>
                        <li>Click the <strong>Add rep</strong> button.</li>
                        <li>Type their name and email.</li>
                        <li>Click <strong>Save rep</strong>.</li>
                        <li>A box shows their invite code. Shiver emails it to them too.</li>
                        <li>Click <strong>Done</strong>.</li>
                    </ol>
                    <p class="faq-note">Their status is <strong>Invited</strong> until they make a password. Then it changes to <strong>Active</strong>.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I pause or remove a rep?</summary>
                <div class="faq-answer">
                    <h3>Change their status</h3>
                    <ol class="faq-steps">
                        <li>Click <strong>Reps</strong> in the menu.</li>
                        <li>Click the rep's name. Their details open on the right.</li>
                        <li>Click the <strong>Status</strong> box and pick one.</li>
                    </ol>
                    <ul class="faq-list">
                        <li><strong>Active:</strong> they can submit posts, earn points, and redeem rewards.</li>
                        <li><strong>Paused:</strong> they can't submit posts, but they can still redeem the points they have.</li>
                        <li><strong>Inactive:</strong> they can't submit posts or redeem points.</li>
                    </ul>

                    <h3>Remove them for good</h3>
                    <ol class="faq-steps">
                        <li>Click <strong>Reps</strong> in the menu, then click the rep's name.</li>
                        <li>Scroll to the bottom of their details and click <strong>Remove rep</strong>.</li>
                        <li>A box opens to make sure. Click <strong>Remove</strong>.</li>
                    </ol>
                    <p class="faq-note">Removing a rep deletes their posts and points history at your shop. You can't undo it, so pick <strong>Inactive</strong> if they might come back.</p>
                </div>
            </details>
        </section>

        <!-- Posts and points -->
        <section class="faq-group">
            <h2>Posts and points</h2>

            <details class="faq-item">
                <summary>How do I approve or reject a post?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Posts</strong> in the menu.</li>
                        <li>Stay on the <strong>Pending</strong> tab and find the post.</li>
                        <li>Click <strong>View post</strong> to look at it. If the rep added a screenshot, you can click <strong>View screenshot</strong> too.</li>
                        <li>To approve it, click <strong>Approve</strong>. The rep gets their points right away.</li>
                        <li>To reject it, click <strong>Reject</strong>, choose a reason, then click <strong>Reject post</strong>. The rep sees the reason.</li>
                    </ol>
                    <p class="faq-note">Approved one by mistake? Click the <strong>Approved</strong> tab, then the trash can next to the post. The points are taken back.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I give bonus points?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Reps</strong> in the menu.</li>
                        <li>Click the rep's name. Their details open on the right.</li>
                        <li>Scroll down and click <strong>Give bonus points</strong>.</li>
                        <li>Type how many points, and a reason. The rep sees the reason.</li>
                        <li>Click <strong>Give points</strong>.</li>
                    </ol>
                    <p class="faq-note">No <strong>Give bonus points</strong> button? Only <strong>Active</strong> reps can get bonus points.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I change what a post is worth?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Settings</strong> in the menu.</li>
                        <li>Click the <strong>Points and rewards</strong> tab.</li>
                        <li>Find <strong>Point values</strong> and type a number for each platform.</li>
                        <li>Scroll down and click <strong>Save settings</strong>.</li>
                    </ol>
                    <p class="faq-note">This only changes new posts. Posts that were already submitted keep the points they were given.</p>
                </div>
            </details>
        </section>

        <!-- Rewards -->
        <section class="faq-group">
            <h2>Rewards</h2>

            <details class="faq-item">
                <summary>How do I approve a reward request?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Redeem</strong> in the menu.</li>
                        <li>Stay on the <strong>Pending</strong> tab and find the request.</li>
                        <li>Click <strong>Approve</strong>.</li>
                        <li>Tell the rep how to get their reward in the <strong>How to claim it</strong> box, like "I'll mail it to you this week."</li>
                        <li>Click <strong>Approve</strong>. The points come out of their balance.</li>
                    </ol>
                    <p class="faq-note">To say no, click <strong>Reject</strong> and type a reason. The rep sees the reason and can use the points again.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I refund points?</summary>
                <div class="faq-answer">
                    <p>Use this when a reward was approved, but the rep should get their points back.</p>
                    <ol class="faq-steps">
                        <li>Click <strong>Redeem</strong> in the menu.</li>
                        <li>Click the <strong>Approved</strong> tab.</li>
                        <li>Find the reward and click <strong>Refund</strong>.</li>
                        <li>A box opens to make sure. Click <strong>Refund</strong> again.</li>
                    </ol>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I change the rewards?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Settings</strong> in the menu.</li>
                        <li>Click the <strong>Points and rewards</strong> tab and scroll down to <strong>Rewards</strong>.</li>
                        <li>To change a reward, type over its name or points.</li>
                        <li>To add one, fill in an empty row at the bottom of the list.</li>
                        <li>To take one away, check <strong>Remove</strong> next to it.</li>
                        <li>Click <strong>Save settings</strong>.</li>
                    </ol>
                    <p class="faq-note">Need more empty rows? Save, and you'll get new ones.</p>
                </div>
            </details>
        </section>

        <!-- Promos and products -->
        <section class="faq-group">
            <h2>Promos and products</h2>

            <details class="faq-item">
                <summary>How do I start a promo?</summary>
                <div class="faq-answer">
                    <p>A promo is something special you want posts about, like a holiday sale.</p>
                    <ol class="faq-steps">
                        <li>Click <strong>Campaigns</strong> in the menu.</li>
                        <li>Stay on the <strong>Promos</strong> tab and find <strong>Add a promo</strong>.</li>
                        <li>Type a name, then pick the day it starts and the day it ends.</li>
                        <li>Type the bonus points for each post. Use 0 if there's no bonus.</li>
                        <li>Add a hashtag and up to 5 graphics if you have them.</li>
                        <li>Click <strong>Add promo</strong>.</li>
                    </ol>
                    <p class="faq-note">Reps only see a promo while it's running. It shows up and goes away on its own.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I feature a product?</summary>
                <div class="faq-answer">
                    <p>Featured products show on your reps' Home page, so they know what to post about.</p>
                    <ol class="faq-steps">
                        <li>Click <strong>Campaigns</strong> in the menu.</li>
                        <li>Click the <strong>Products</strong> tab and find <strong>Add a product</strong>.</li>
                        <li>Type the product's name and paste its link. Shiver gets the picture from the link.</li>
                        <li>Add a note for your reps if you want to.</li>
                        <li>Make sure <strong>Show to reps</strong> is checked.</li>
                        <li>Click <strong>Add product</strong>.</li>
                    </ol>
                    <p class="faq-note">Want a different picture? Click <strong>Edit</strong> next to the product and upload your own.</p>
                </div>
            </details>
        </section>

        <!-- Your shop and account -->
        <section class="faq-group">
            <h2>Your shop and account</h2>

            <details class="faq-item">
                <summary>How do I change my logo or colors?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Settings</strong> in the menu.</li>
                        <li>Stay on the <strong>Shop</strong> tab and scroll down to <strong>Branding</strong>.</li>
                        <li>Choose a logo, pick a background, and pick your two colors.</li>
                        <li>Scroll down and click <strong>Save settings</strong>.</li>
                    </ol>
                    <p class="faq-note">Your logo has to be a PNG or JPG, up to 2 MB. Your logo and colors show on your Join page and in the rep portal.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I change my email or password?</summary>
                <div class="faq-answer">
                    <h3>Email</h3>
                    <ol class="faq-steps">
                        <li>Click your shop's name in the top right corner, then <strong>Account settings</strong>.</li>
                        <li>Type your new email and your password.</li>
                        <li>Click <strong>Send link</strong>.</li>
                        <li>Open the email we send to your new address and click the link in it.</li>
                        <li>Click the button on the page that opens to confirm.</li>
                    </ol>

                    <h3>Password</h3>
                    <ol class="faq-steps">
                        <li>Click your shop's name in the top right corner, then <strong>Change password</strong>.</li>
                        <li>Type your current password, then your new one twice. Use at least 15 characters and no spaces.</li>
                        <li>Click <strong>Change password</strong>.</li>
                    </ol>
                    <p class="faq-note">The email link works for 1 hour. Keep logging in with your old email until you click it.</p>
                </div>
            </details>
        </section>

        <!-- Contact box -->
        <section class="faq-contact">
            <div>
                <h2>Still need help?</h2>
                <p>If something isn't working, get tech support. For ideas or feedback, contact us.</p>
            </div>
            <div class="faq-contact-actions">
                <a href="support.php" class="button-link">Tech support</a>
                <a href="../landing/contact.php" class="button-link button-secondary">Contact Us</a>
            </div>
        </section>
    </main>
<?php
    $faqpage->content = ob_get_clean();
    $faqpage->Display();
?>