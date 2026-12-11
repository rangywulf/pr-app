// The Overview chart, kept so the tabs can update it
let postsChart = null;

// Fills the 5 metric cards
function fillMetricCards() {
    // Active reps card
    const reps = getReps();
    const activeReps = reps.filter(rep => rep.status === "active");
    const activeCard = document.getElementById("metric-active-reps");
    activeCard.textContent = activeReps.length;

    // Posts to review card
    const posts = getPosts();
    const pendingPosts = posts.filter(post => post.status === "pending");
    const reviewCard = document.getElementById("metric-review");
    reviewCard.textContent = pendingPosts.length;

    // Approved posts card
    const approvedPosts = posts.filter(post => post.status === "approved");
    const postsCard = document.getElementById("metric-posts");
    postsCard.textContent = approvedPosts.length;

    // Redemptions to review card
    const pendingRedemptions = getRedemptionsByStatus("pending");
    const redemptionsCard = document.getElementById("metric-redemptions");
    redemptionsCard.textContent = pendingRedemptions.length;
}

// Fills the Needs review list, oldest post first
function fillReviewList() {
    const pendingPosts = getPostsByStatus("pending");
    const list = document.getElementById("review-list");
    for (const post of pendingPosts) {
        const rep = getRepById(post.repId);
        const item = document.createElement("li");
        item.innerHTML = `<a href="posts.php" class="review-row"><span>${escapeHtml(rep.name)}</span><span class="review-date" title="${formatDate(post.date)}">Posted ${formatDaysAgo(post.date)} &rsaquo;</span></a>`;
        list.appendChild(item);
    }
}

// Fills the redemption request list, oldest request first
function fillRedemptionList() {
    const pendingRedemptions = getRedemptionsByStatus("pending");
    const list = document.getElementById("redemption-list");
    for (const request of pendingRedemptions) {
        const rep = getRepById(request.repId);
        const item = document.createElement("li");
        item.innerHTML = `<a href="redeem.php" class="review-row"><span>${escapeHtml(rep.name)} - ${request.points} pts</span><span class="review-date" title="${formatDate(request.date)}">Requested ${formatDaysAgo(request.date)} &rsaquo;</span></a>`;
        list.appendChild(item);
    }
}

// Fills the Top reps table with the 5 reps who earned the most points
function fillTopReps() {
    const tbody = document.getElementById("top-reps-body");
    const sortedReps = getReps().slice().sort((a, b) => calculateEarned(b.id) - calculateEarned(a.id));
    const topReps = sortedReps.slice(0, 5);

    // One table row for each of the top 5 reps
    for (const rep of topReps) {
        const approvedCount = getPosts().filter(post => post.repId === rep.id && post.status === "approved").length;
        const row = document.createElement("tr");
        row.innerHTML = `<td>${escapeHtml(rep.name)}</td><td>${approvedCount}</td><td>${calculateEarned(rep.id)}</td><td>$0</td>`;
        tbody.appendChild(row);
    }
}

// Approved posts for one platform, or all of them
function filterPostsByPlatform(platform) {
    const approvedPosts = getPostsByStatus("approved");
    if (platform === "all") {
        return approvedPosts;
    }
    return approvedPosts.filter(post => post.platform === platform);
}

// Draws the Approved posts over time chart
function drawPostsChart() {
    const canvas = document.getElementById("posts-chart");
    const lineColor = getComputedStyle(document.documentElement).getPropertyValue("--color-chart-1").trim();
    const counts = countPostsByDay(getPostsByStatus("approved"));
    Chart.defaults.font.family = getComputedStyle(document.documentElement).getPropertyValue("--font-body").trim();
    Chart.defaults.color = getComputedStyle(document.documentElement).getPropertyValue("--color-text-muted").trim();
    postsChart = new Chart(canvas, {
        type: "line",
        data: {
            labels: getDayLabels(),
            datasets: [{
                label: "Approved posts",
                data: counts,
                borderColor: lineColor,
                backgroundColor: lineColor
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    ticks: { maxRotation: 0, maxTicksLimit: 7 }
                },
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });
}

// Redraws the chart for one platform
function updatePostsChart(platform) {
    postsChart.data.datasets[0].data = countPostsByDay(filterPostsByPlatform(platform));
    postsChart.update();
}

// Makes the chart tabs clickable
function setUpChartTabs() {
    const tabs = document.querySelectorAll("#chart-tabs .tab");
    for (let i = 0; i < tabs.length; i++) {
        tabs[i].addEventListener("click", function () {
            for (let j = 0; j < tabs.length; j++) {
                tabs[j].classList.remove("active");
            }
            tabs[i].classList.add("active");
            updatePostsChart(tabs[i].dataset.platform);
        });
    }
}

// Greets the shop owner based on the time of day
function fillGreeting() {
    const hour = new Date().getHours();
    const shopName = document.querySelector(".shop-name").textContent;
    let greeting = "Good evening";
    if (hour < 12) {
        greeting = "Good morning";
    }
    else if (hour < 18) {
        greeting = "Good afternoon";
    }
    document.getElementById("greeting").textContent = `${greeting}, ${shopName}`;
}

fillMetricCards();
fillReviewList();
fillRedemptionList();
fillTopReps();
drawPostsChart();
setUpChartTabs();
fillGreeting();