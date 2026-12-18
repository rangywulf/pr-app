// Shared on-screen helpers used by more than one page

// Shows a message in the corner for 3 seconds
function showToast(message) {
    const toast = document.getElementById("toast");
    toast.textContent = message;
    toast.classList.remove("hidden");
    setTimeout(function () {
        toast.classList.add("hidden");
    }, 3000);
}

// Menu button opens and closes the sidebar on phones
function setUpMenuButton() {
    const button = document.getElementById("menu-button");
    const nav = document.getElementById("main-nav");
    button.addEventListener("click", function () {
        nav.classList.toggle("open");
        const isOpen = nav.classList.contains("open");
        button.setAttribute("aria-expanded", isOpen);
    });
}

// Closes the owner's menu when you click outside of it or press Esc
function setUpOwnerMenu() {
    const menu = document.getElementById("owner-menu");

    // Stop here if the page doesn't have the menu
    if (!menu) {
        return;
    }

    document.addEventListener("click", function (event) {
        if (!menu.contains(event.target)) {
            menu.open = false;
        }
    });

    // Esc also goes back to the button that opened the menu
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && menu.open) {
            menu.open = false;
            menu.querySelector("summary").focus();
        }
    });
}

// Makes text safe to put inside innerHTML: < > & " ' show as plain characters instead of running as code
function escapeHtml(value) {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#39;");
}

// Only allows real web links (http or https) in an href; anything else becomes "#"
// (stops links like javascript:... that escaping alone can't catch)
function safeUrl(url) {
    return /^https?:\/\//i.test(url ?? "") ? escapeHtml(url) : "#";
}

setUpMenuButton();
setUpOwnerMenu();