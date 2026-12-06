// Switches between the What you get and How it works tabs
function setUpInfoTabs() {
    const tabs = document.querySelectorAll(".info-tab");
    const panels = document.querySelectorAll(".info-panel");
    for (let i = 0; i < tabs.length; i++) {
        // Give every tab a click listener
        tabs[i].addEventListener("click", function() {
            // Turn every tab off
            for (let j = 0; j < tabs.length; j++) {
                tabs[j].classList.remove("active");
                tabs[j].setAttribute("aria-selected", "false");
            }

            // Hide every panel
            for (let j = 0; j < panels.length; j++) {
                panels[j].classList.remove("active");
            }

            // Turn the clicked tab on
            tabs[i].classList.add("active");
            tabs[i].setAttribute("aria-selected", "true");

            // Show the panel this tab points to
            const panelId = tabs[i].dataset.panel;
            document.getElementById(panelId).classList.add("active");
        });
    }
}

setUpInfoTabs();