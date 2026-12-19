// Reps page display code

// The rep whose side panel is open (the status dropdown and Remove button act on this rep)
let currentRep = null;

// Shows the total number of reps next to the page title
function fillRepCount() {
    const allReps = getReps();
    const repCount = document.getElementById("rep-count");
    repCount.textContent = allReps.length === 1 ? "1 rep" : `${allReps.length} reps`;
}

// Fills the reps table with one row per rep, or "No reps found"
function fillRepsTable(repList) {
    const tableBody = document.getElementById("reps-table-body");
    tableBody.innerHTML = "";
    if (repList.length === 0) {
        tableBody.innerHTML = `<tr class="empty-row"><td colspan="6">No reps found</td></tr>`;
        return;
    }
    for (let i = 0; i < repList.length; i++) {
        const rep = repList[i];
        const row = document.createElement("tr");
                row.innerHTML = `<td>${escapeHtml(rep.name)}</td>
                        <td class="code">${escapeHtml(rep.discountCode)}</td>
                        <td class="code">${escapeHtml(rep.prCode)}</td>
                        <td>${calculateBalance(rep.id)}</td>
                        <td>$0</td>
                        <td><span class="badge badge-${escapeHtml(rep.status)}">${escapeHtml(rep.status)}</span></td>`;
        row.addEventListener("click", function () {
            openRepPanel(rep);
        });
        tableBody.appendChild(row);
    }
}

// Side panel: name, status badge, email, and codes
function fillPanelHeader(rep) {
    const nameHeading = document.getElementById("panel-rep-name");
    nameHeading.textContent = rep.name;
    const emailLink = document.getElementById("panel-rep-email");
    emailLink.href = `mailto:${rep.email}`;
    emailLink.textContent = rep.email;
    const discountCode = document.getElementById("panel-discount-code");
    discountCode.textContent = rep.discountCode;
    const prCode = document.getElementById("panel-pr-code");
    prCode.textContent = rep.prCode;
    const statusSelect = document.getElementById("panel-status-select");
    statusSelect.value = rep.status;
    
    // Bonus points are only for Active reps
    document.getElementById("give-bonus").classList.toggle("hidden", rep.status !== "active");

    // A new invite code is only for Invited reps
    document.getElementById("send-new-code").classList.toggle("hidden", rep.status !== "invited");
}

// Side panel: one icon per social account, or "No social accounts yet"
function fillPanelAccounts(rep) {
    const accountsList = document.getElementById("panel-accounts");
    const accounts = getAccounts(rep.id);
    accountsList.innerHTML = "";
    if (accounts.length === 0) {
        accountsList.innerHTML = `<li class="empty-state">No social accounts yet</li>`;
        return;
    }
    for (const account of accounts) {
        const item = document.createElement("li");
        item.innerHTML = `<a href="${safeUrl(account.url)}" aria-label="${escapeHtml(account.platform)}" title="${escapeHtml(account.handle)}"><i class="bi bi-${escapeHtml(account.platform.toLowerCase())}"></i></a>`;
        accountsList.appendChild(item);
    }
}

// Side panel: balance, approved posts, and points redeemed
function fillPanelStats(rep) {
    const balanceStat = document.getElementById("panel-balance");
    balanceStat.textContent = calculateBalance(rep.id);
    const postsStat = document.getElementById("panel-posts");
    postsStat.textContent = getPostsForRep(rep.id).filter(post => post.status === "approved").length;
    const redeemedStat = document.getElementById("panel-redeemed");
    redeemedStat.textContent = calculateRedeemed(rep.id);
}

// Side panel: point history (earned and redeemed), or "No history yet"
function fillPanelHistory(rep) {
    const historyList = document.getElementById("panel-history");
    historyList.innerHTML = "";
    const history = getHistory(rep.id);
    if (history.length === 0) {
        historyList.innerHTML = `<li class="empty-state">No history yet</li>`;
        return;
    }
    for (const t of history) {
        const shortDate = new Date(`${t.date}T00:00:00`).toLocaleDateString(undefined, { month: "short", day: "numeric", year: "numeric" });
        const item = document.createElement("li");
        // The post's own points show just the post link; other rows show their reason,
        // plus a link to the post they belong to (promo bonus, removals)
        const post = getPosts().find(p => p.id === t.postId);
        let postLink = "";
        if (post !== undefined) {
            postLink = `<a href="${safeUrl(post.url)}">${escapeHtml(post.platform)} post</a>`;
        }
        if (t.amount > 0 && post !== undefined && t.reason.startsWith("Post logged")) {
            item.className = "history-earned";
            item.innerHTML = `<span class="history-date">${shortDate}</span> ${postLink} <span class="history-amount">+${t.amount}</span>`;
        } else if (t.amount > 0) {
            item.className = "history-earned";
            item.innerHTML = `<span class="history-date">${shortDate}</span> <span>${escapeHtml(t.reason)}${postLink ? " &middot; " + postLink : ""}</span> <span class="history-amount">+${t.amount}</span>`;
        } else {
            item.className = "history-redeemed";
            item.innerHTML = `<span class="history-date">${shortDate}</span> <span>${escapeHtml(t.reason)}${postLink ? " &middot; " + postLink : ""}</span> <span class="history-amount">${t.amount}</span>`;
        }
        historyList.appendChild(item);
    }
}

// Fills the whole side panel for one rep
function fillRepHistory(rep) {
    fillPanelHeader(rep);
    fillPanelAccounts(rep);
    fillPanelStats(rep);
    fillPanelHistory(rep);
}

// Fills the side panel and opens it
function openRepPanel(rep) {
    currentRep = rep;
    fillRepHistory(rep);
    const panel = document.getElementById("rep-panel");
    panel.classList.add("open");
}

// Returns all reps, or only the ones with this status
function filterRepsByStatus(status) {
    const allReps = getReps();
    if (status === "all") {
        return allReps;
    }

    return allReps.filter(rep => rep.status === status);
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
            updateTable();
        });
    }
}

// Redraws the table using the active tab, the search text, and the sort choice
function updateTable() {
    const activeTab = document.querySelector(".tab.active");
    const status = activeTab.dataset.status;
    let repList = filterRepsByStatus(status);
    const searchText = document.getElementById("rep-search").value.toLowerCase();
    repList = repList.filter(rep => rep.name.toLowerCase().includes(searchText));
    const sortChoice = document.getElementById("rep-sort").value;
    if (sortChoice === "points") {
        repList.sort((a, b) => calculateBalance(b.id) - calculateBalance(a.id));
    } else if (sortChoice === "name") {
        repList.sort((a, b) => a.name.localeCompare(b.name));
    }
    fillRepsTable(repList);
}

// Search box filters the table as you type
function setUpSearch() {
    const searchBox = document.getElementById("rep-search");
    searchBox.addEventListener("input", function () {
        updateTable();
    });
}

// Sort dropdown reorders the table
function setUpSort() {
    const sortBox = document.getElementById("rep-sort");
    sortBox.addEventListener("change", function () {
        updateTable();
    });
}

// The side panel closes with its X, or with a click anywhere outside of it
function setUpPanelClose() {
    const panel = document.getElementById("rep-panel");
    const closeButton = document.getElementById("panel-close");
    closeButton.addEventListener("click", function () {
        panel.classList.remove("open");
    });

    document.addEventListener("click", function (event) {
        // Clicks in the panel, in a popup, or on a rep's row don't close it
        if (event.target.closest("#rep-panel, dialog, #reps-table-body tr:not(.empty-row)")) {
            return;
        }
        panel.classList.remove("open");
    });
}

// Add rep popup: opens, closes, and clears the form when it closes
function setUpAddRepModal() {
    const modal = document.getElementById("add-rep-modal");
    const addButton = document.getElementById("add-rep");
    const cancelButton = document.getElementById("cancel-add-rep");
    addButton.addEventListener("click", function () {
        modal.showModal();
    });
    cancelButton.addEventListener("click", function () {
        modal.close();
    });
    const form = document.getElementById("add-rep-form");
    modal.addEventListener("close", function () {
        form.reset();
    });
}

// Saves a new rep from the Add rep popup (to the database first, then the page)
function setUpAddRepForm() {
    const form = document.getElementById("add-rep-form");
    const modal = document.getElementById("add-rep-modal");
    const saveButton = document.getElementById("save-new-rep");
    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const name = document.getElementById("new-rep-name").value.trim();
        const email = document.getElementById("new-rep-email").value.trim();

        // Stop a second click while the email is sending
        saveButton.disabled = true;
        saveButton.textContent = "Working...";
        const reply = await addRepFromOwner(name, email);
        saveButton.disabled = false;
        saveButton.textContent = "Save rep";

        if (reply.ok === false) {
            // Keep the popup open so the owner can fix it
            showToast(reply.error);
            return;
        }
        modal.close();
        fillRepCount();
        updateTable();
        showInvitePopup(reply.invite);
    });
}

// Fills in the invite popup and opens it (textContent shows names as plain text, so they can't run as code)
function showInvitePopup(invite) {
    const hasCode = invite.code !== null;
    const title = document.getElementById("invite-title");
    const text = document.getElementById("invite-text");
    const emailText = document.getElementById("invite-email-text");

    // The code and its Copy button only show when there is a code
    document.getElementById("invite-code-box").classList.toggle("hidden", !hasCode);
    document.getElementById("invite-code").textContent = hasCode ? invite.code : "";

    if (hasCode) {
        title.textContent = `Invite code for ${invite.name}`;
        text.textContent = `Works until ${invite.expiresOn}.`;
    } else {
        title.textContent = `${invite.name} is on the team!`;
        text.textContent = "They already have a Shiver account, so they can log in with the password they use now.";
    }

    // Red words if the email didn't send
    emailText.classList.toggle("form-error", !invite.sent);
    if (invite.sent) {
        emailText.textContent = `We emailed them at ${invite.email}.`;
    } else {
        emailText.textContent = `We couldn't send the email to ${invite.email}. Please let them know yourself.`;
    }

    document.getElementById("invite-modal").showModal();
}

// Invite popup: Copy and Done buttons
function setUpInvitePopup() {
    const copyButton = document.getElementById("copy-invite-code");
    copyButton.addEventListener("click", async function () {
        try {
            await navigator.clipboard.writeText(document.getElementById("invite-code").textContent);
            copyButton.textContent = "Copied!";
        } catch (error) {
            copyButton.textContent = "Couldn't copy";
        }
        // Change the button back after 2 seconds
        setTimeout(function () {
            copyButton.textContent = "Copy";
        }, 2000);
    });
    document.getElementById("invite-done").addEventListener("click", function () {
        document.getElementById("invite-modal").close();
    });
}

// Send new code button in the side panel: emails a new code, then shows it in the invite popup
function setUpNewCode() {
    const button = document.getElementById("send-new-code");
    button.addEventListener("click", async function () {
        // Stop a second click while the email is sending
        button.disabled = true;
        button.textContent = "Working...";
        const reply = await sendNewInviteCode(currentRep.id);
        button.disabled = false;
        button.textContent = "Send new code";

        if (reply.ok === false) {
            showToast(reply.error);
            return;
        }
        showInvitePopup(reply.invite);
    });
}

// Status dropdown in the side panel: saves the new status, then updates the badge and table
function setUpStatusSelect() {
    const statusSelect = document.getElementById("panel-status-select");
    statusSelect.addEventListener("change", async function () {
        const newStatus = statusSelect.value;
        const reply = await changeRepStatus(currentRep.id, newStatus);
        if (reply.ok === false) {
            // Put the dropdown back to the saved status
            statusSelect.value = currentRep.status;
            showToast(reply.error);
            return;
        }
        fillPanelHeader(currentRep);
        updateTable();
        showToast(`Status changed to ${newStatus}`);
    });
}

// Remove rep button: confirm popup first, then a permanent delete
function setUpRemoveRep() {
    const modal = document.getElementById("remove-rep-modal");
    document.getElementById("remove-rep").addEventListener("click", function () {
        document.getElementById("remove-rep-title").textContent = `Remove ${currentRep.name}?`;
        modal.showModal();
    });
    document.getElementById("cancel-remove-rep").addEventListener("click", function () {
        modal.close();
    });
    document.getElementById("confirm-remove-rep").addEventListener("click", async function () {
        const reply = await removeRep(currentRep.id);
        modal.close();
        if (reply.ok === false) {
            showToast(reply.error);
            return;
        }
        document.getElementById("rep-panel").classList.remove("open");
        currentRep = null;
        fillRepCount();
        updateTable();
        showToast("Rep removed");
    });
}

// Give bonus points button: popup with points and a reason, saved to the database first
function setUpBonusPoints() {
    const modal = document.getElementById("bonus-modal");
    const form = document.getElementById("bonus-form");
    document.getElementById("give-bonus").addEventListener("click", function () {
        document.getElementById("bonus-title").textContent = `Give bonus points to ${currentRep.name}`;
        modal.showModal();
    });
    document.getElementById("cancel-bonus").addEventListener("click", function () {
        modal.close();
    });
    // Clear the form every time the popup closes
    modal.addEventListener("close", function () {
        form.reset();
    });
    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const points = Number(document.getElementById("bonus-points").value);
        const reason = document.getElementById("bonus-reason").value.trim();
        const reply = await giveBonusPoints(currentRep.id, points, reason);
        if (reply.ok === false) {
            // Keep the popup open so the owner can fix it
            showToast(reply.error);
            return;
        }
        modal.close();
        fillRepHistory(currentRep);
        updateTable();
        showToast(`${points} bonus points given`);
    });
}

fillRepCount();
setUpTabs();
setUpSearch();
setUpSort();
setUpPanelClose();
setUpAddRepModal();
setUpAddRepForm();
setUpInvitePopup();
setUpNewCode();
setUpStatusSelect();
setUpRemoveRep();
setUpBonusPoints();
updateTable();