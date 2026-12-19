// Rules and math for the dashboard (no display code)

// Adds up all of a rep's point transactions (earned and redeemed) to get their current balance
function calculateBalance(repId) {
    const history = getHistory(repId);
    let total = 0;
    for (let i = 0; i < history.length; i++) {
        total += history[i].amount;
    }

    return total;
}

// Adds up a rep's total earned points (ignores redemptions)
function calculateEarned(repId) {
    let total = 0;
    const history = getHistory(repId);
    for (const t of history) {
        if (t.amount > 0) {
            total = total + t.amount;
        }
    }

    return total;
}

// Balance minus points on hold for pending redemption requests
function calculateAvailable(repId) {
    let onHold = 0;
    const pending = getRedemptionsByStatus("pending");
    for (const request of pending) {
        if (request.repId === repId) {
            onHold += request.points;
        }
    }
    return calculateBalance(repId) - onHold;
}

// Turns "2026-11-14" into "Nov 14, 2026"
function formatDate(dateString) {
    const date = new Date(dateString + "T00:00:00");
    return date.toLocaleDateString(undefined, { month: "short", day: "numeric", year: "numeric" });
}

// Turns "2026-11-12" into "6 days ago" (or "today", "1 day ago")
function formatDaysAgo(dateString) {
    const postDate = new Date(dateString + "T00:00:00");
    const daysAgo = Math.floor((new Date() - postDate) / 86400000);
    if (daysAgo === 0) {
        return "today";
    }
    if (daysAgo === 1) {
        return "1 day ago";
    }
    return `${daysAgo} days ago`;
}

// Turns a post's source word into the label shown on the card
function getSourceLabel(source) {
    if (source === "auto") {
        return "Auto-detected";
    }
    else if (source === "link") {
        return "Link submitted";
    }
    else if (source === "owner") {
        return "Added by shop owner";
    }
    return "";
}

// Returns the reward name or "Custom:" and the note for a custom redemption
function getRewardLabel(redemption) {
    if (redemption.rewardId === null) {
        return `Custom: ${redemption.note}`;
    }
    const reward = getRewardById(redemption.rewardId);
    return reward.name;
}

// Approves a pending post and gives the rep its points; returns true if the server saved it
async function approvePost(postId) {
    const post = getPosts().find(post => post.id === postId);
    if (post === undefined || post.status !== "pending") {
        return false;
    }
    const reply = await sendPostAction({ action: "approve", postId: postId });
    if (reply.ok === false) {
        return false;
    }
    updatePostStatus(postId, "approved");
    addTransaction(post.repId, postId, post.points, "Post logged");
    const promo = getPromoById(post.promoId);
    if (promo !== null && promo.bonusPoints > 0) {
        addTransaction(post.repId, postId, promo.bonusPoints, `Promo bonus: ${promo.name}`);
    }
    return true;
}

// Rejects a pending post with a reason (no points); returns true if the server saved it
async function rejectPost(postId, reason) {
    const post = getPosts().find(post => post.id === postId);
    if (post === undefined || post.status !== "pending") {
        return false;
    }
    const reply = await sendPostAction({ action: "reject", postId: postId, reason: reason });
    if (reply.ok === false) {
        return false;
    }
    updatePostStatus(postId, "rejected");
    post.rejectionReason = reason;
    return true;
}

// Adds a post from the shop owner: approved right away, with points; returns true if the server saved it
async function addOwnerPost(repId, platform, url, date, points, promoId, productId) {
    const reply = await sendPostAction({ action: "add", repId: repId, platform: platform, url: url, date: date, points: points, promoId: promoId, productId: productId });
    if (reply.ok === false) {
        return false;
    }
    const newId = addPost(repId, platform.toLowerCase(), url, "approved", date, "owner", points, reply.postId, promoId, productId);
    addTransaction(repId, newId, points, "Post logged by owner");
    const promo = getPromoById(promoId);
    if (promo !== null && promo.bonusPoints > 0) {
        addTransaction(repId, newId, promo.bonusPoints, `Promo bonus: ${promo.name}`);
    }
    return true;
}

// Points a post gave its rep (regular points plus any promo bonus linked to it)
function getPostPoints(postId) {
    let total = 0;
    for (const t of getTransactions()) {
        if (t.postId === postId && t.amount > 0) {
            total += t.amount;
        }
    }
    return total;
}

// Removes an approved or rejected post: marks it removed and takes back its points; returns true if the server saved it
async function removePost(postId) {
    const post = getPosts().find(post => post.id === postId);
    if (post === undefined || (post.status !== "approved" && post.status !== "rejected")) {
        return false;
    }
    const reply = await sendPostAction({ action: "remove", postId: postId });
    if (reply.ok === false) {
        return false;
    }
    markPostRemoved(postId);
    for (const row of reply.takenBack) {
        addTransaction(post.repId, postId, row.amount, row.reason);
    }
    return true;
}

// Takes points from a rep for a redemption; returns false if they don't have enough
function redeemPoints(repId, points, reason) {
    if (calculateBalance(repId) < points) {
        return false;
    }
    addTransaction(repId, -1, -points, reason);
    return true; 
}

// Approves a pending redemption, takes the rep's points, and saves the note on how to claim it (the note can be blank); returns true if the server saved it
async function approveRedemption(redemptionId, claimNote) {
    const redemption = getRedemptionRequests().find(redemption => redemption.id === redemptionId);
    if (redemption === undefined || redemption.status !== "pending") {
        return false;
    }
    if (calculateBalance(redemption.repId) < redemption.points) {
        return false;
    }
    const reply = await sendRedeemAction({ action: "approve", redemptionId: redemptionId, claimNote: claimNote });
    if (reply.ok === false) {
        return false;
    }
    addTransaction(redemption.repId, null, -redemption.points, `Redeemed: ${getRewardLabel(redemption)}`);
    updateRedemptionStatus(redemptionId, "approved");
    return true;
}

// Rejects a pending redemption with a reason (no points); returns true if the server saved it
async function rejectRedemption(redemptionId, reason) {
    const redemption = getRedemptionRequests().find(redemption => redemption.id === redemptionId);
    if (redemption === undefined || redemption.status !== "pending") {
        return false;
    }
    const reply = await sendRedeemAction({ action: "reject", redemptionId: redemptionId, reason: reason });
    if (reply.ok === false) {
        return false;
    }
    updateRedemptionStatus(redemptionId, "rejected");
    return true;
}

// Reverses an approved redemption by giving the points back; returns true if the server saved it
async function reverseRedemption(redemptionId) {
    const redemption = getRedemptionRequests().find(redemption => redemption.id === redemptionId);
    if (redemption === undefined || redemption.status !== "approved") {
        return false;
    }
    const reply = await sendRedeemAction({ action: "refund", redemptionId: redemptionId });
    if (reply.ok === false) {
        return false;
    }
    addTransaction(redemption.repId, null, redemption.points, `Reversed: ${getRewardLabel(redemption)}`);
    updateRedemptionStatus(redemptionId, "reversed");
    return true;
}

// Owner redeems a rep's points by hand, approved right away, with a note on how to claim it (the note can be blank); returns true if the server saved it
async function redeemManually(repId, rewardId, points, note, claimNote) {
    if (calculateAvailable(repId) < points) {
        return false;
    }
    const reply = await sendRedeemAction({ action: "redeem", repId: repId, rewardId: rewardId, points: points, note: note, claimNote: claimNote });
    if (reply.ok === false) {
        return false;
    }
    const newId = addRedemption(repId, rewardId, points, "manual", note, "approved", null, reply.redemptionId);
    const redemption = getRedemptionRequests().find(redemption => redemption.id === newId);
    addTransaction(repId, null, -points, `Redeemed: ${getRewardLabel(redemption)}`);
    return true;
}

// Counts posts per day for the last 30 days, oldest first
function countPostsByDay(postList) {
    const counts = new Array(30).fill(0);
    const today = new Date();
    for (const post of postList) {
        const postDate = new Date(post.date + "T00:00:00");
        const daysAgo = Math.floor((today - postDate) / 86400000);
        if (daysAgo >= 0 && daysAgo < 30) {
            counts[29 - daysAgo]++;
        }
    }
    return counts;
}

// Date labels for each of the last 30 days, oldest first
function getDayLabels() {
    const labels = [];
    for (let i = 29; i >= 0; i--) {
        const day = new Date();
        day.setDate(day.getDate() - i);
        labels.push(day.toLocaleDateString(undefined, { month: "short", day: "numeric" }));
    }
    return labels;
}

// Owner adds a rep by hand: the server makes their codes, picks their status
// (invited, or active if they already have a password), and emails them; returns the server's reply
async function addRepFromOwner(name, email) {
    const reply = await sendRepAction({ action: "add", name: name, email: email });
    if (reply.ok === false) {
        return reply;
    }
    addRep(name, email, reply.status, reply.discountCode, reply.prCode, reply.repId);
    return reply;
}

// Emails an invited rep a new invite code; returns the server's reply
async function sendNewInviteCode(repId) {
    return await sendRepAction({ action: "new_code", repId: repId });
}

// Changes a rep's status (active, paused, inactive); returns the server's reply
async function changeRepStatus(repId, newStatus) {
    const reply = await sendRepAction({ action: "status", repId: repId, status: newStatus });
    if (reply.ok === false) {
        return reply;
    }
    updateRepStatus(repId, newStatus);
    return reply;
}

// Permanently removes a rep; returns the server's reply
async function removeRep(repId) {
    const reply = await sendRepAction({ action: "remove", repId: repId });
    if (reply.ok === false) {
        return reply;
    }
    deleteRepData(repId);
    return reply;
}

// Gives an Active rep bonus points with a reason; returns the server's reply
async function giveBonusPoints(repId, points, reason) {
    const reply = await sendRepAction({ action: "bonus", repId: repId, points: points, reason: reason });
    if (reply.ok === false) {
        return reply;
    }
    addTransaction(repId, null, points, `Bonus: ${reason}`);
    return reply;
}


// Total points a rep has redeemed, leaving out refunded ones
// (redemptions are negative "Redeemed:" rows; a refund adds a "Reversed:" row that cancels one out;
// "Removed:" rows from removed posts are not redemptions, so they don't count)
function calculateRedeemed(repId) {
    let total = 0;
    for (const t of getHistory(repId)) {
        if (t.amount < 0 && t.reason.startsWith("Redeemed:")) {
            total += -t.amount;
        } else if (t.reason.startsWith("Reversed:")) {
            total -= t.amount;
        }
    }
    return total;
}