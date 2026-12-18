<?php
    // Checks the login, then loads the rep and their shop into $rep
    require_once __DIR__."/rep-info.php";

    // The shop's name, for the "Still need help?" answers
    $shopName = $rep["shop_name"] ?? "the shop";

    $pageTitle = "FAQ";
    require __DIR__."/../shared/portal-header.php";
?>

    <main class="container faq-page">
        <h1>FAQ</h1>
        <p class="faq-intro">Click a question to see the steps.</p>

        <!-- Posts and promos -->
        <section class="faq-group">
            <h2>Posts and promos</h2>

            <details class="faq-item">
                <summary>How do I submit a post?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Share your post on social media first.</li>
                        <li>Copy your post's link. See "How do I get my post's link?" below if you need help.</li>
                        <li>Come back here and click <strong>Submit a Post</strong> in the menu at the top of the page.</li>
                        <li>Click the box called <strong>Link to your post</strong> and paste your link.</li>
                        <li>Click the <strong>Platform</strong> box, where it says <strong>Pick one</strong>.</li>
                        <li>Pick where you shared your post, like Instagram.</li>
                        <li>Is your post for a promo? Pick it in the <strong>Promo</strong> box. If not, leave it on <strong>No promo</strong>.</li>
                        <li>Is your post about a featured product? Pick it in the <strong>Featured product</strong> box. If not, leave it on <strong>No product</strong>.</li>
                        <li>Click the <strong>Submit post</strong> button at the bottom.</li>
                        <li>Look for the message "Post submitted! It's waiting for approval."</li>
                    </ol>
                    <p class="faq-note">You get the points once the shop approves your post.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I get my post's link?</summary>
                <div class="faq-answer">
                    <h3>Instagram or Threads</h3>
                    <ol class="faq-steps">
                        <li>Open the app and go to your post.</li>
                        <li>Tap the paper airplane under your post.</li>
                        <li>Tap <strong>Copy link</strong>.</li>
                    </ol>

                    <h3>TikTok</h3>
                    <ol class="faq-steps">
                        <li>Open the app and go to your video.</li>
                        <li>Tap the arrow or the three dots on the right side.</li>
                        <li>Tap <strong>Copy link</strong>.</li>
                    </ol>

                    <h3>Facebook, YouTube, or Substack</h3>
                    <ol class="faq-steps">
                        <li>Open the app and go to your post or video.</li>
                        <li>Tap <strong>Share</strong> or the share arrow.</li>
                        <li>Tap <strong>Copy link</strong>.</li>
                    </ol>

                    <p class="faq-note">Apps move their buttons sometimes. If yours looks different, look for <strong>Share</strong> first, then <strong>Copy link</strong>.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I add a screenshot?</summary>
                <div class="faq-answer">
                    <p>Add a screenshot if your post is in a private group, or if the link won't open for everyone.</p>
                    <ol class="faq-steps">
                        <li>Open your post on your phone or computer.</li>
                        <li>Take a screenshot of it.</li>
                        <li>Come back here and click <strong>Submit a Post</strong> in the menu at the top of the page.</li>
                        <li>Paste your link in the <strong>Link to your post</strong> box.</li>
                        <li>Pick where you shared it in the <strong>Platform</strong> box.</li>
                        <li>Find <strong>Screenshot</strong> and click <strong>Choose File</strong>. Some browsers call it <strong>Browse</strong>.</li>
                        <li>Pick your screenshot.</li>
                        <li>Click the <strong>Submit post</strong> button at the bottom.</li>
                    </ol>
                    <p class="faq-note">Your screenshot has to be a PNG or JPG, up to 5 MB. You still need to add the link too.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>Why wasn't my post approved?</summary>
                <div class="faq-answer">
                    <p>The shop writes a reason when they don't approve a post. Here's where to find it:</p>
                    <ol class="faq-steps">
                        <li>Click <strong>Home</strong> in the menu at the top of the page.</li>
                        <li>Find the box called <strong>Posts waiting for approval</strong>.</li>
                        <li>Click <strong>See posts</strong> in that box.</li>
                        <li>Find your post in the list. It says <strong>Not approved</strong>.</li>
                        <li>Read the reason the shop gave.</li>
                        <li>If it's something you can fix, fix your post.</li>
                        <li>Submit your post again. You can use the same link.</li>
                    </ol>
                    <p class="faq-note">Posts that weren't approved leave the list after 30 days.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do promos work?</summary>
                <div class="faq-answer">
                    <p>A promo is something special the shop wants posts about. Some promos give you bonus points.</p>
                    <ol class="faq-steps">
                        <li>Click <strong>Promos</strong> in the menu at the top of the page.</li>
                        <li>Find the promo you want to post about.</li>
                        <li>Check its dates, hashtag, and bonus points.</li>
                        <li>If it has pictures, click one to see it full size. Click the icon on a picture to download it.</li>
                        <li>Share your post on social media with the promo's hashtag.</li>
                        <li>Copy your post's link.</li>
                        <li>Come back to <strong>Promos</strong> and click <strong>Submit a Post</strong> in that promo's box. The promo is picked for you.</li>
                        <li>Paste your link in the <strong>Link to your post</strong> box.</li>
                        <li>Pick where you shared it in the <strong>Platform</strong> box.</li>
                        <li>Click the <strong>Submit post</strong> button at the bottom.</li>
                    </ol>
                    <p class="faq-note">Submit your post before the promo ends. After that, you can't pick it anymore.</p>
                </div>
            </details>
        </section>

        <!-- Points and rewards -->
        <section class="faq-group">
            <h2>Points and rewards</h2>

            <details class="faq-item">
                <summary>How do I redeem my points?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Redeem</strong> in the menu at the top of the page.</li>
                        <li>Look at <strong>Available points</strong>. That's how many you can spend.</li>
                        <li>Scroll down to the box called <strong>Rewards</strong>.</li>
                        <li>Find the reward you want.</li>
                        <li>Click the <strong>Request</strong> button next to it.</li>
                        <li>Look for the message "Reward requested! It's waiting for approval."</li>
                        <li>Check the box called <strong>Your requests</strong> later. It says <strong>Approved</strong> when the shop says yes.</li>
                        <li>Once it's approved, read the message under the reward's name and date. It tells you how to claim your reward.</li>
                        <li>Do what the message says within 90 days. After that, the request leaves the list.</li>
                    </ol>
                    <p class="faq-note">No <strong>Request</strong> button? You don't have enough points yet. "35 more to go" means you need 35 more points.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>What does "On hold" mean?</summary>
                <div class="faq-answer">
                    <p>When you request a reward, its points go on hold while the shop looks at your request. You can't spend them on something else during that time.</p>
                    <ul class="faq-list">
                        <li><strong>If the shop approves it:</strong> the points are spent on your reward.</li>
                        <li><strong>If the shop doesn't approve it:</strong> you can use the points again.</li>
                        <li><strong>If you cancel it:</strong> you can use the points again.</li>
                    </ul>
                    <p class="faq-note">Example: you have 100 points and request a 40 point reward. You'll see 40 on hold and 60 available.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I cancel a request?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Redeem</strong> in the menu at the top of the page.</li>
                        <li>Scroll down to the box called <strong>Your requests</strong>.</li>
                        <li>Find the request that says <strong>Waiting for approval</strong>.</li>
                        <li>Click the <strong>Cancel</strong> button next to it. It cancels right away.</li>
                        <li>Look for the message "Request canceled. Those points are available again."</li>
                    </ol>
                    <p class="faq-note">No <strong>Cancel</strong> button? The shop already looked at your request. Contact them if you need to change it.</p>
                </div>
            </details>
        </section>

        <!-- Codes -->
        <section class="faq-group">
            <h2>Codes</h2>

            <details class="faq-item">
                <summary>What is each code for?</summary>
                <div class="faq-answer">
                    <ul class="faq-list">
                        <li><strong>PR code:</strong> share this one with your followers.</li>
                        <li><strong>Discount code:</strong> just for you, for your own orders. Don't share it.</li>
                        <li><strong>Referral code:</strong> for friends who apply to the team.</li>
                    </ul>
                    <p class="faq-note">If you rep for more than one shop, your codes are different at each one.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>Where are my codes, and how do I copy one?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click <strong>Home</strong> in the menu at the top of the page.</li>
                        <li>Find the box called <strong>Your codes</strong>.</li>
                        <li>Find the code you want.</li>
                        <li>Click the <strong>Copy</strong> button next to it.</li>
                        <li>Go to where you want to use the code.</li>
                        <li>Paste it. On a phone, press and hold, then tap <strong>Paste</strong>. On a computer, press Ctrl + V, or Command + V on a Mac.</li>
                    </ol>
                    <p class="faq-note">If it says "Not set yet", the shop hasn't given you that code. Ask them for it.</p>
                </div>
            </details>
        </section>

        <!-- Shops you rep for -->
        <section class="faq-group">
            <h2>Shops you rep for</h2>

            <details class="faq-item">
                <summary>How do I switch shops?</summary>
                <div class="faq-answer">
                    <p>You can do this if you rep for more than one shop.</p>
                    <ol class="faq-steps">
                        <li>Click your name in the top right corner of the page.</li>
                        <li>Click <strong>Switch shops</strong>.</li>
                        <li>Click the shop you want to open.</li>
                        <li>Check the shop name in the top left corner. It should show the shop you picked.</li>
                    </ol>
                    <p class="faq-note">Here's a shortcut: click the shop name in the top left corner, then pick a shop. Each shop has its own points, codes, and rewards.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I pause a shop?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click your name in the top right corner of the page.</li>
                        <li>Click <strong>Account settings</strong>.</li>
                        <li>Scroll down to the box called <strong>Shops you rep for</strong>.</li>
                        <li>Find the shop you want to pause.</li>
                        <li>Click the <strong>Pause</strong> button next to it.</li>
                        <li>A box opens that says "Pause this shop?" Click <strong>Pause</strong> again.</li>
                        <li>Check that the shop now says "Paused by you".</li>
                    </ol>
                    <p class="faq-note">While you're paused, you can't submit posts or earn points at that shop. You keep your points, and you can still redeem them.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I resume a shop?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click your name in the top right corner of the page.</li>
                        <li>Click <strong>Account settings</strong>.</li>
                        <li>Scroll down to the box called <strong>Shops you rep for</strong>.</li>
                        <li>Find the shop that says "Paused by you".</li>
                        <li>Click the <strong>Resume</strong> button next to it.</li>
                        <li>Check that the shop now says <strong>Active</strong>.</li>
                    </ol>
                    <p class="faq-note">No <strong>Resume</strong> button? If it says "Paused by the shop", only the shop can start you again. Contact them.</p>
                </div>
            </details>
        </section>

        <!-- Your account -->
        <section class="faq-group">
            <h2>Your account</h2>

            <details class="faq-item">
                <summary>How do I change my name?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click your name in the top right corner of the page.</li>
                        <li>Click <strong>Account settings</strong>.</li>
                        <li>Find the box called <strong>Your name</strong>.</li>
                        <li>Delete the old name and type the new one.</li>
                        <li>Click the <strong>Save name</strong> button.</li>
                        <li>Look for the message "Your name is saved."</li>
                    </ol>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I change my email?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click your name in the top right corner of the page.</li>
                        <li>Click <strong>Account settings</strong>.</li>
                        <li>Find the box called <strong>Your email</strong>.</li>
                        <li>Type your new email in the <strong>New email</strong> box.</li>
                        <li>Type the password you log in with in the <strong>Your password</strong> box.</li>
                        <li>Click the <strong>Send link</strong> button.</li>
                        <li>Open the inbox for your new email.</li>
                        <li>Open the email from Shiver and click the link in it.</li>
                        <li>Click the <strong>Confirm</strong> button on the page that opens.</li>
                        <li>Use your new email the next time you log in.</li>
                    </ol>
                    <p class="faq-note">Keep logging in with your old email until you finish these steps. The link works for 1 hour. If you don't see the email, check your spam folder.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>How do I change my password?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>Click your name in the top right corner of the page.</li>
                        <li>Click <strong>Change password</strong>.</li>
                        <li>Type the password you use now in the <strong>Current password</strong> box.</li>
                        <li>Type your new password in the <strong>New password</strong> box. Use at least 15 characters and no spaces.</li>
                        <li>Type your new password again in the <strong>Confirm new password</strong> box.</li>
                        <li>Click the <strong>Change password</strong> button.</li>
                        <li>Use your new password the next time you log in.</li>
                    </ol>
                    <p class="faq-note">You have one password for every shop you rep for, so you only change it once.</p>
                </div>
            </details>

            <details class="faq-item">
                <summary>What if I forgot my password?</summary>
                <div class="faq-answer">
                    <ol class="faq-steps">
                        <li>If you're logged in, click your name in the top right corner, then click <strong>Log out</strong>.</li>
                        <li>On the Login page, click <strong>Forgot your password?</strong></li>
                        <li>Type the email you log in with in the <strong>Email</strong> box.</li>
                        <li>Click the <strong>Send reset link</strong> button.</li>
                        <li>Open your email inbox.</li>
                        <li>Open the email from Shiver and click the link in it.</li>
                        <li>Type a new password. Use at least 15 characters and no spaces.</li>
                        <li>Save it, then log in with your new password.</li>
                    </ol>
                    <p class="faq-note">The link works for 1 hour. If you don't see the email, check your spam folder. You can ask for another one after 5 minutes.</p>
                </div>
            </details>
        </section>

        <!-- Who to ask -->
        <section class="faq-group">
            <h2>Still need help?</h2>

            <details class="faq-item">
                <summary>Who do I ask about posts, points, rewards, or codes?</summary>
                <div class="faq-answer">
                    <p>Ask <?php echo htmlspecialchars($shopName); ?>. They run the rep team and approve posts and rewards.</p>
                    <ol class="faq-steps">
                        <li>Click <strong>Home</strong> in the menu at the top of the page.</li>
                        <li>Scroll down to <strong>Follow and tag us</strong> or <strong>Join our community</strong>.</li>
                        <li>Click one of the shop's links.</li>
                        <li>Send the shop a message there.</li>
                    </ol>
                </div>
            </details>

            <details class="faq-item">
                <summary>Something isn't working. How do I get technical help?</summary>
                <div class="faq-answer">
                    <p>Contact Shiver support if a page won't load, a button doesn't work, you see an error, or you can't log in.</p>
                    <ol class="faq-steps">
                        <li>Take a screenshot of the problem if you can.</li>
                        <li>Open your email and start a new message.</li>
                        <li>Send it to <a href="mailto:support@kelpkin.tech">support@kelpkin.tech</a>.</li>
                        <li>Write the name of the shop you rep for.</li>
                        <li>Write which page you were on and what you clicked.</li>
                        <li>Write what happened, and copy any error message you saw.</li>
                        <li>Say if you're on a phone or a computer.</li>
                        <li>Add your screenshot and send the email.</li>
                    </ol>
                    <p class="faq-note">Never send your password. We won't ask you for it.</p>
                </div>
            </details>
        </section>
    </main>

<?php require __DIR__."/../shared/portal-footer.php"; ?>