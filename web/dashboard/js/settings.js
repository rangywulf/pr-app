const settingsForm = document.querySelector("#settings-form");
const settingsTabs = document.querySelectorAll(".settings-tab");
const settingsGroups = document.querySelectorAll(".settings-group");

// Opens one tab and hides the other groups
function openSettingsTab(name) {
    for (const tab of settingsTabs) {
        const isOpen = tab.dataset.group === name;
        tab.classList.toggle("active", isOpen);
        tab.setAttribute("aria-selected", isOpen);
    }
    for (const group of settingsGroups) {
        group.classList.toggle("hidden", group.dataset.group !== name);
    }
    // Remember the open tab, so saving brings the owner back to it
    try {
        sessionStorage.setItem("settingsTab", name);
    } catch (error) {
        // The browser blocks saving this: the page just opens on the Shop tab
    }
}

// Gets the tab that was open last, or blank if there isn't one
function getLastTab() {
    try {
        return sessionStorage.getItem("settingsTab") ?? "";
    } catch (error) {
        return "";
    }
}

// Makes each tab open its group
function setUpSettingsTabs() {
    for (const tab of settingsTabs) {
        tab.addEventListener("click", function () {
            openSettingsTab(tab.dataset.group);
        });
    }
}

// Picks which tab to open when the page loads
function openFirstTab() {
    // A red error comes first, so the owner can see it
    const errorText = document.querySelector(".settings-group .form-error");
    if (errorText !== null) {
        openSettingsTab(errorText.closest(".settings-group").dataset.group);
        return;
    }

    // Next, a link to one section, like settings.php#rules
    const sectionId = window.location.hash.slice(1);
    const section = sectionId === "" ? null : document.getElementById(sectionId);
    const sectionGroup = section === null ? null : section.closest(".settings-group");
    if (sectionGroup !== null) {
        openSettingsTab(sectionGroup.dataset.group);
        section.scrollIntoView();
        return;
    }

    // Last, the tab that was open before
    const lastTab = getLastTab();
    for (const tab of settingsTabs) {
        if (tab.dataset.group === lastTab) {
            openSettingsTab(lastTab);
        }
    }
}

// If a box in a hidden tab needs fixing, open that tab so the browser can point to it
function setUpHiddenErrors() {
    let alreadyOpened = false;
    settingsForm.addEventListener("invalid", function (event) {
        if (alreadyOpened) {
            return;
        }
        alreadyOpened = true;
        const group = event.target.closest(".settings-group");
        if (group !== null) {
            openSettingsTab(group.dataset.group);
        }
        // Get ready for the next time Save is clicked
        setTimeout(function () {
            alreadyOpened = false;
        }, 0);
    }, true);
}

setUpSettingsTabs();
setUpHiddenErrors();
openFirstTab();