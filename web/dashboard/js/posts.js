// Builds the HTML for one post card
function buildPostCard(post) {
    const rep = getRepById(post.repId);
    const date = formatDate(post.date);
    const source = getSourceLabel(post.source);
    const icon = escapeHtml(post.platform.toLowerCase());
    return `
        <article class="post-card" data-id="${post.id}">
            <div class="post-thumb">
                <i class="bi bi-${icon}"></i>
            </div>
            <div class="post-body">
                <p class="post-rep">${escapeHtml(rep.name)}</p>
                <p class="post-meta">${escapeHtml(post.platform)} &middot; ${date}</p>
                <p class="post-source">${source}</p>
                <p class="post-source">${buildPostLinks(post)}</p>
            </div>
            <div class="post-footer">
                <span class="post-points">+${post.points} pts</span>
                <div class="post-actions">
                    <button type="button" class="button-link approve-button">Approve</button>
                    <button type="button" class="button-link button-secondary reject-button">Reject</button>
                </div>
            </div>
        </article>
    `;
}

// Links to the post and its screenshot (the screenshot link only shows if there is one)
function buildPostLinks(post) {
    const links = [];
    if (post.url.startsWith("https://")) {
        links.push(`<a href="${escapeHtml(post.url)}" target="_blank" rel="noopener noreferrer">View post</a>`);
    }
    if (post.screenshotPath) {
        links.push(`<a href="${escapeHtml(post.screenshotPath)}" target="_blank" rel="noopener noreferrer">View screenshot</a>`);
    }
    return links.join(" &middot; ");
}

// Fills the card grid with one card per post
function fillPostCards(postList) {
    const grid = document.getElementById("posts-list");
    grid.innerHTML = "";
    for (const post of postList) {
        grid.innerHTML += buildPostCard(post);
    }
}

// Fills the posts table with one row per post
function fillPostsTable(postList) {
    const tableBody = document.getElementById("posts-table-body");
    tableBody.innerHTML = "";
    for (const post of postList) {
        const row = document.createElement("tr");
        let reviewed = "—";
        if (post.reviewedDate) {
            reviewed = formatDate(post.reviewedDate);
        }
        let promoName = "";
        const promo = getPromoById(post.promoId);
        if (promo !== null) {
            promoName = escapeHtml(promo.name);
        }
        let productName = "";
        const product = getProductById(post.productId);
        if (product !== null) {
            productName = escapeHtml(product.name);
        }
        row.innerHTML = `<td>${escapeHtml(getRepById(post.repId).name)}</td>
                        <td>${escapeHtml(post.platform)}</td>
                        <td>${formatDate(post.date)}</td>
                        <td>${reviewed}</td>
                        <td>${getSourceLabel(post.source)}</td>
                        <td>${promoName}</td>
                        <td>${productName}</td>
                        <td>+${post.points}</td>
                        <td class="status-col"><span class="badge badge-${escapeHtml(post.status)}">${escapeHtml(post.status)}</span></td>
                        <td>${buildRemoveButton(post)}</td>`;
        tableBody.appendChild(row);
    }
}

// Trash button for approved and rejected posts (pending posts use Reject; removed posts are done)
function buildRemoveButton(post) {
    if (post.status !== "approved" && post.status !== "rejected") {
        return "";
    }
    return `<button type="button" class="icon-button remove-button" data-id="${post.id}" aria-label="Remove post"><i class="bi bi-trash"></i></button>`;
}

// Fills the orange Pending count and the review bar sentence
function fillPendingCount() {
    const pendingTotal = getPostsByStatus("pending").length;
    const count = document.getElementById("pending-count");
    count.textContent = pendingTotal;
    const reviewText = document.getElementById("review-text");
    if (pendingTotal === 1) {
        reviewText.textContent = "1 post waiting for your review";
    } else {
        reviewText.textContent = `${pendingTotal} posts waiting for your review`;
    }
}

// Returns all posts, only campaign posts (promo or product), or only the ones with this status
function filterPostsByStatus(status) {
    if (status === "all") {
        return getPosts();
    }
    if (status === "promo") {
        // promoId / productId are null (or 0) when a post has none; removed posts only show on All
        return getPosts().filter(post => (post.promoId || post.productId) && post.status !== "removed");
    }
    return getPostsByStatus(status);
}

// Shows the cards for Pending, or the table for the other tabs
function updateCards() {
    const activeTab = document.querySelector(".tab.active");
    const status = activeTab.dataset.status;
    const pendingView = document.getElementById("pending-view");
    const tablePanel = document.getElementById("posts-table-panel");
    if (status === "pending") {
        fillPostCards(filterPostsByStatus(status));
        pendingView.classList.remove("hidden");
        tablePanel.classList.add("hidden");
    } else {
        fillPostsTable(filterPostsByStatus(status));
        pendingView.classList.add("hidden");
        tablePanel.classList.remove("hidden");
    }
    const statusCells = document.querySelectorAll(".status-col");
    for (const cell of statusCells) {
        if (status === "all" || status === "promo") {
            cell.classList.remove("hidden");
        } else {
            cell.classList.add("hidden");
        }
    }
}

// Makes the filter tabs clickable
function setUpTabs() {
    const tabs = document.querySelectorAll(".tab");
    for (let i = 0; i < tabs.length; i++) {
        tabs[i].addEventListener("click", function () {
            for (let j = 0; j < tabs.length; j++) {
                tabs[j].classList.remove("active");
            }
            tabs[i].classList.add("active");
            updateCards();
        });
    }
}

// Fades out a reviewed card, then refreshes the cards and the count
function fadeOutCard(card) {
    card.classList.add("fading-out");
    setTimeout(function () {
        updateCards();
        fillPendingCount();
    }, 300);
}

// One click listener for all the Approve buttons on the cards
function setUpApproveButtons() {
    const grid = document.getElementById("posts-list");
    grid.addEventListener("click", async function (event) {
        const button = event.target.closest(".approve-button");
        if (button === null) {
            return;
        }
        const card = button.closest(".post-card");
        const saved = await approvePost(Number(card.dataset.id));
        if (saved === false) {
            showToast("Couldn't approve that post");
            return;
        }
        showToast("Post approved");
        fadeOutCard(card);
    });
}

// Reject buttons on the cards: ask for a reason, then reject the post
function setUpRejectButtons() {
    const grid = document.getElementById("posts-list");
    const modal = document.getElementById("reject-modal");
    const form = document.getElementById("reject-form");
    const note = document.getElementById("reject-note");
    const reasonSelect = document.getElementById("reject-reason");
    const otherField = document.getElementById("reject-other-field");
    const otherInput = document.getElementById("reject-other");
    const cancelButton = document.getElementById("reject-cancel");
    let cardToReject = null;

    // Shows the "Tell them why" box only when Other is picked
    function updateOtherField() {
        const isOther = reasonSelect.value === "other";
        otherField.classList.toggle("hidden", !isOther);
        otherInput.required = isOther;
    }

    grid.addEventListener("click", function (event) {
        const button = event.target.closest(".reject-button");
        if (button === null) {
            return;
        }
        cardToReject = button.closest(".post-card");
        const postId = Number(cardToReject.dataset.id);
        const post = getPosts().find(post => post.id === postId);
        note.textContent = `${getRepById(post.repId).name} will see the reason.`;
        modal.showModal();
    });

    reasonSelect.addEventListener("change", updateOtherField);

    cancelButton.addEventListener("click", function () {
        modal.close();
    });

    // Clear the form every time the popup closes
    modal.addEventListener("close", function () {
        form.reset();
        updateOtherField();
    });

    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        let reason = reasonSelect.value;
        if (reason === "other") {
            reason = otherInput.value.trim();
            // Only spaces doesn't count as a reason
            if (reason === "") {
                otherInput.value = "";
                otherInput.reportValidity();
                return;
            }
        }
        const card = cardToReject;
        const saved = await rejectPost(Number(card.dataset.id), reason);
        modal.close();
        if (saved === false) {
            showToast("Couldn't reject that post");
            return;
        }
        showToast("Post rejected");
        fadeOutCard(card);
    });
}

// Add post popup: opens, closes, and clears the form when it closes
function setUpAddPostModal() {
    const modal = document.getElementById("add-post-modal");
    const addButton = document.getElementById("add-post");
    const cancelButton = document.getElementById("cancel-add-post");
    addButton.addEventListener("click", function () {
        modal.showModal();
    });
    cancelButton.addEventListener("click", function () {
        modal.close();
    });
    const form = document.getElementById("add-post-form");
    modal.addEventListener("close", function () {
        form.reset();
    });
}

// Fills the Rep dropdown in the Add post popup (no invited reps)
function fillRepOptions() {
    const repSelect = document.getElementById("new-post-rep");
    for (const rep of getReps()) {
        if (rep.status !== "invited") {
            repSelect.innerHTML += `<option value="${rep.id}">${escapeHtml(rep.name)}</option>`;
        }
    }
}

// Fills the Promo dropdown in the Add post popup
function fillPromoOptions() {
    const promoSelect = document.getElementById("new-post-promo");
    for (const promo of promos) {
        promoSelect.innerHTML += `<option value="${promo.id}">${escapeHtml(promo.name)}</option>`;
    }
}

// Fills the Product dropdown in the Add post popup
function fillProductOptions() {
    const productSelect = document.getElementById("new-post-product");
    for (const product of products) {
        productSelect.innerHTML += `<option value="${product.id}">${escapeHtml(product.name)}</option>`;
    }
}

// Saves a new post from the Add post popup
function setUpAddPostForm() {
    const form = document.getElementById("add-post-form");
    const modal = document.getElementById("add-post-modal");
    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const repId = Number(document.getElementById("new-post-rep").value);
        const platform = document.getElementById("new-post-platform").value;
        const url = document.getElementById("new-post-link").value;
        const date = document.getElementById("new-post-date").value;
        const points = Number(document.getElementById("new-post-points").value);
        const promoId = Number(document.getElementById("new-post-promo").value);
        const productId = Number(document.getElementById("new-post-product").value);
        const saved = await addOwnerPost(repId, platform, url, date, points, promoId, productId);
        if (saved === false) {
            showToast("Couldn't add that post");
            return;
        }
        modal.close();
        updateCards();
        showToast("Post added");
    });
}

// Trash buttons in the table: confirm box, then remove the post and take back its points
function setUpRemoveButtons() {
    const tableBody = document.getElementById("posts-table-body");
    const modal = document.getElementById("remove-modal");
    const note = document.getElementById("remove-note");
    const cancelButton = document.getElementById("remove-cancel");
    const confirmButton = document.getElementById("remove-confirm");
    let postToRemove = null;

    tableBody.addEventListener("click", function (event) {
        const button = event.target.closest(".remove-button");
        if (button === null) {
            return;
        }
        postToRemove = Number(button.dataset.id);
        const post = getPosts().find(post => post.id === postToRemove);
        const rep = getRepById(post.repId);
        const points = getPostPoints(postToRemove);
        if (points > 0) {
            note.textContent = `${rep.name} loses ${points} points. The post stays in the log under All.`;
        } else {
            note.textContent = "No points to take back. The post stays in the log under All.";
        }
        modal.showModal();
    });

    cancelButton.addEventListener("click", function () {
        modal.close();
    });

    confirmButton.addEventListener("click", async function () {
        const saved = await removePost(postToRemove);
        modal.close();
        if (saved === false) {
            showToast("Couldn't remove that post");
            return;
        }
        updateCards();
        showToast("Post removed");
    });
}

// Picks "post" or "posts" to match the number of posts
function getPostWord(count) {
    if (count === 1) {
        return "post";
    }
    return "posts";
}

// Approve all button with a confirm box
function setUpApproveAll() {
    const approveAllButton = document.getElementById("approve-all");
    const confirmModal = document.getElementById("confirm-modal");
    const confirmTitle = document.getElementById("confirm-title");
    const cancelButton = document.getElementById("confirm-cancel");
    const approveButton = document.getElementById("confirm-approve");
    approveAllButton.addEventListener("click", function () {
        const count = getPostsByStatus("pending").length;
        if (count === 0) {
            return;
        }
        confirmTitle.textContent = `Approve ${count} ${getPostWord(count)}?`;
        confirmModal.showModal();
    });

    cancelButton.addEventListener("click", function () {
        confirmModal.close();
    });

    approveButton.addEventListener("click", async function () {
        const pendingPosts = getPostsByStatus("pending");
        let approvedCount = 0;
        for (const post of pendingPosts) {
            const saved = await approvePost(post.id);
            if (saved) {
                approvedCount++;
            }
        }
        confirmModal.close();
        updateCards();
        fillPendingCount();
        showToast(`${approvedCount} ${getPostWord(approvedCount)} approved`);
    });
}

setUpTabs();
setUpApproveButtons();
setUpRejectButtons();
setUpAddPostModal();
fillRepOptions();
fillPromoOptions();
fillProductOptions();
setUpAddPostForm();
setUpApproveAll();
setUpRemoveButtons();
updateCards();
fillPendingCount();