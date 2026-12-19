// Reads and saves the app's data (the only file that touches the data arrays)

// Returns all reps
function getReps() {
    return reps;
}

// Returns all posts
function getPosts() {
    return posts;
}

// Returns all point transactions
function getTransactions() {
    return transactions;
}

// Returns one rep by id, or null if not found
function getRepById(id) {
    for (let i = 0; i < reps.length; i++) {
        if (reps[i].id === id) {
            return reps[i];
        }
    }
    return null;
}

// Returns every post that belongs to this rep
function getPostsForRep(repId) {
    const repPosts = [];
    for (let i = 0; i < posts.length; i++) {
        if (posts[i].repId === repId) {
            repPosts.push(posts[i]);
        }
    }
    return repPosts;
}

// Returns every transaction for this rep
function getHistory(repId) {
    const repHistory = [];
    for (let i = 0; i < transactions.length; i++) {
        if (transactions[i].repId === repId) {
            repHistory.push(transactions[i]);
        }
    }
    return repHistory;
}

// Returns every social account for this rep
function getAccounts(repId) {
    return socialAccounts.filter(account => account.repId === repId);
}

// Returns the rep's handle on one platform, or an empty string if none
function getHandle(repId, platform) {
    const account = socialAccounts.find(account => account.repId === repId && account.platform === platform);
    if (account === undefined) {
        return "";
    }
    return account.handle;
}

// Returns every post with this status ("pending", "approved", or "rejected")
function getPostsByStatus(status) {
    return posts.filter(post => post.status === status);
}

// Returns all redemption requests
function getRedemptionRequests() {
    return redemptionRequests;
}

// Returns every redemption request with this status ("pending", "approved", "rejected")
function getRedemptionsByStatus(status) {
    return getRedemptionRequests().filter(request => request.status === status);
}

// Returns one reward by ID, or null if not found
function getRewardById(id) {
    const reward = rewards.find(reward => reward.id === id);
    if (reward === undefined) {
        return null;
    }
    return reward;
}

// Returns all rewards
function getRewards() {
    return rewards;
}

// Returns one promo by id, or null if not found
function getPromoById(id) {
    const promo = promos.find(promo => promo.id === id);
    if (promo === undefined) {
        return null;
    }
    return promo;
}

// Returns one featured product by id, or null if not found
function getProductById(id) {
    const product = products.find(product => product.id === id);
    if (product === undefined) {
        return null;
    }
    return product;
}

// Changes one post's status and saves today as its reviewed date
function updatePostStatus(postId, newStatus) {
    const post = posts.find(post => post.id === postId);
    if (post === undefined) {
        return;
    }
    post.status = newStatus;
    post.reviewedDate = new Date().toLocaleDateString("en-CA");
}

// Marks one post as removed (keeps its reviewed date)
function markPostRemoved(postId) {
    const post = posts.find(post => post.id === postId);
    if (post !== undefined) {
        post.status = "removed";
    }
}

// Changes one redemption's status and saves today as its reviewed date (except reversals, which keep the original date)
function updateRedemptionStatus(redemptionId, newStatus) {
    const redemption = redemptionRequests.find(redemption => redemption.id === redemptionId);
    if (redemption === undefined) {
        return;
    }
    redemption.status = newStatus;
    if (newStatus !== "reversed") {
        redemption.reviewedDate = new Date().toLocaleDateString("en-CA");
    } 
}

// Adds a new point transaction (earned or redeemed)
function addTransaction(repId, postId, amount, reason) {
    const newId = transactions.length + 1;
    const today = new Date().toLocaleDateString("en-CA");
    transactions.push({ id: newId, repId: repId, postId: postId, amount: amount, reason: reason, date: today });
}

// Adds a new redemption and returns its id (get's today's reviewed date unless it's pending)
function addRedemption(repId, rewardId, points, source, note, status, date, id) {
    const newId = id ?? redemptionRequests.length + 1;
    let reviewedDate = null;
    if (status !== "pending") {
        reviewedDate = new Date().toLocaleDateString("en-CA");
    }
    redemptionRequests.push({id: newId, repId: repId, rewardId: rewardId, points: points, source: source, note: note, status: status, date: date, reviewedDate: reviewedDate});
    return newId;
}

// Adds a new post and returns its id (gets today's reviewed date unless it's pending)
function addPost(repId, platform, url, status, date, source, points, id, promoId, productId) {
    const newId = id ?? posts.length + 1;
    let reviewedDate = null;
    if (status !== "pending") {
        reviewedDate = new Date().toLocaleDateString("en-CA");
    }
    posts.push({ id: newId, repId: repId, platform: platform, url: url, status: status, date: date, source: source, points: points, promoId: promoId, productId: productId, reviewedDate: reviewedDate });
    return newId;
}

// Adds a new rep and returns its id (uses the database id when given)
function addRep(name, email, status, discountCode, prCode, id) {
    const newId = id ?? reps.length + 1;
    reps.push({ id: newId, name: name, email: email, status: status, discountCode: discountCode, prCode: prCode });
    return newId;
}

// Adds a new invited rep with codes made from their first name, and returns the new id
function addInvitedRep(name, email) {
    const firstName = name.split(" ")[0].toUpperCase();
    const prCode = `${firstName}10`;
    const discountCode = `${firstName}30`;
    return addRep(name, email, "invited", discountCode, prCode);
}

// Reads the secret token from the page, so the server knows the request came from the dashboard
function getToken() {
    const tag = document.querySelector('meta[name="csrf-token"]');
    if (tag === null) {
        return "";
    }
    return tag.content;
}

// Sends a post action (approve, reject, or add) to the server and returns its reply, like { ok: true }
async function sendPostAction(details) {
    const response = await fetch("post-actions.php", {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": getToken() },
        body: JSON.stringify(details)
    });
    return await response.json();
}

// Sends a redemption action (approve, reject, refund, or redeem) to the server and returns its reply
async function sendRedeemAction(details) {
    const response = await fetch("redeem-actions.php", {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": getToken() },
        body: JSON.stringify(details)
    });
    return await response.json();
}

// Sends a rep action (add) to the server and returns its reply, like { ok: true }
async function sendRepAction(details) {
    const response = await fetch("rep-actions.php", {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": getToken() },
        body: JSON.stringify(details)
    });
    return await response.json();
}


// Changes one rep's status on the page
function updateRepStatus(repId, newStatus) {
    const rep = reps.find(rep => rep.id === repId);
    if (rep !== undefined) {
        rep.status = newStatus;
    }
}

// Removes every item in a list that matches the test (works on const arrays)
function removeWhere(list, test) {
    for (let i = list.length - 1; i >= 0; i--) {
        if (test(list[i])) {
            list.splice(i, 1);
        }
    }
}

// Takes a removed rep and everything of theirs off the page
function deleteRepData(repId) {
    removeWhere(reps, rep => rep.id === repId);
    removeWhere(posts, post => post.repId === repId);
    removeWhere(transactions, t => t.repId === repId);
    removeWhere(socialAccounts, account => account.repId === repId);
}