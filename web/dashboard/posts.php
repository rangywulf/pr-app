<?php
    require_once __DIR__."/page.php";
    class PostsPage extends Page {
        public $banner = "Reps get their points as soon as you approve a post.";
        public $heading = "";
        public function DisplayBanner() {
            echo '<p class="banner" role="note">'.$this->banner.'</p>';
        }

        public function Display() {
            $this->DisplayHeader();
            $this->DisplayMenu();
            echo '<main class="page-content">';
            echo $this->heading;
            $this->DisplayBanner();
            echo $this->content;
            echo '</main>';
            $this->DisplayFooter();
        }
    }

    $postspage = new PostsPage();
    $postspage->title = "Posts";
    $postspage->script = "posts.js";    

    $postspage->heading = '
    <!-- Page content: everything unique to Posts -->
    
        <!-- Page title and Add post button -->
        <header class="page-header">
            <div class="page-header-text">
                <h1>Posts</h1>
            </div>
            <div class="page-header-actions">
                <button type="button" class="button-link" id="add-post">Add post</button>
            </div>
        </header>
        ';

        $postspage->content = '
        <!-- Filter tabs -->
        <div class="tabs">
            <button type="button" class="tab active" data-status="pending">Pending <span class="tab-count"
                    id="pending-count"></span></button>
            <button type="button" class="tab" data-status="approved">Approved</button>
            <button type="button" class="tab" data-status="rejected">Rejected</button>
            <button type="button" class="tab" data-status="all">All</button>
        </div>

        <!-- Pending view: review bar and cards -->
        <section id="pending-view">
            <div class="review-bar">
                <p class="review-text" id="review-text"></p>
                <button type="button" class="button-link button-secondary" id="approve-all">Approve all</button>
            </div>
            <!-- Post cards, filled in by posts.js -->
            <div class="post-grid" id="posts-list">

            </div>
        </section>

        <!-- Posts table (Approved, Rejected, All), rows filled in by posts.js -->
        <div class="panel" id="posts-table-panel">
            <table class="data-table" id="posts-table">
                <thead>
                    <tr>
                        <th>Rep</th>
                        <th>Platform</th>
                        <th>Posted</th>
                        <th>Reviewed</th>
                        <th>Source</th>
                        <th>Points</th>
                        <th class="status-col">Status</th>
                    </tr>
                </thead>
                <tbody id="posts-table-body"></tbody>
            </table>
        </div>

        <!-- Add post popup -->
        <dialog id="add-post-modal" class="modal">
            <form id="add-post-form">
                <h2>Add post</h2>
                <div class="form-field">
                    <label for="new-post-rep">Rep</label>
                    <select id="new-post-rep" required>
                        <option value="">Choose a rep</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="new-post-platform">Platform</label>
                    <select id="new-post-platform" required>
                        <option value="">Choose a platform</option>
                        <option value="Instagram">Instagram</option>
                        <option value="Facebook">Facebook</option>
                        <option value="TikTok">TikTok</option>
                        <option value="YouTube">YouTube</option>
                        <option value="Substack">Substack</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="new-post-link">Post link</label>
                    <input type="url" id="new-post-link" placeholder="https://" pattern="https://.*"
                        title="Link must start with https://" required>
                </div>
                <div class="form-field">
                    <label for="new-post-date">Date posted</label>
                    <input type="date" id="new-post-date" required>
                </div>
                <div class="form-field">
                    <label for="new-post-points">Points</label>
                    <input type="number" id="new-post-points" value="10" min="1" required>
                </div>
                <div class="modal-actions">
                    <button type="button" id="cancel-add-post" class="button-link button-secondary">Cancel</button>
                    <button type="submit" class="button-link">Save post</button>
                </div>
            </form>
        </dialog>

        <!-- Approve all confirm box (the title is filled in by posts.js) -->
        <dialog id="confirm-modal" class="modal">
            <h2 id="confirm-title"></h2>
            <p>Each rep gets their points right away</p>
            <div class="modal-actions">
                <button type="button" id="confirm-cancel" class="button-link button-secondary">Cancel</button>
                <button type="button" id="confirm-approve" class="button-link">Approve</button>
            </div>
        </dialog>

        <!-- Toast message in the corner -->
        <div id="toast" class="toast hidden" role="status"></div>
    
    ';
    $postspage->Display();
?>