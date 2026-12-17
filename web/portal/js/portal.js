// Find every Copy button on the page
const copyButtons = document.querySelectorAll(".copy-button");

copyButtons.forEach(function (button) {
    button.addEventListener("click", function () {
        // Copy the code saved on this button, then say so for 2 seconds
        navigator.clipboard.writeText(button.dataset.code).then(function () {
            button.textContent = "Copied!";
            setTimeout(function () {
                button.textContent = "Copy";
            }, 2000);
        });
    });
});

// Find the menus in the header
const headerMenus = document.querySelectorAll(".header-menu");

// Close a menu when you click anywhere outside of it
document.addEventListener("click", function (event) {
    headerMenus.forEach(function (menu) {
        if (!menu.contains(event.target)) {
            menu.open = false;
        }
    });
});

// Close an open menu with the Esc key, and go back to the button that opened it
document.addEventListener("keydown", function (event) {
    if (event.key !== "Escape") {
        return;
    }

    headerMenus.forEach(function (menu) {
        if (menu.open) {
            menu.open = false;
            menu.querySelector("summary").focus();
        }
    });
});

// Find the two halves of the rep's menu, and the buttons that go between them
const accountMenu = document.querySelector("#account-menu");
const accountChoices = document.querySelector("#account-choices");
const shopChoices = document.querySelector("#shop-choices");
const openShopList = document.querySelector("#open-shop-list");
const closeShopList = document.querySelector("#close-shop-list");

// The shop list is only on the page for reps with 2 or more shops
if (shopChoices) {
    // Switch shops: hide the menu and show the shops
    openShopList.addEventListener("click", function () {
        accountChoices.hidden = true;
        shopChoices.hidden = false;
        closeShopList.focus();
    });

    // Back arrow: hide the shops and show the menu
    closeShopList.addEventListener("click", function () {
        shopChoices.hidden = true;
        accountChoices.hidden = false;
        openShopList.focus();
    });

    // When the menu closes, go back to the first half for next time
    accountMenu.addEventListener("toggle", function () {
        if (!accountMenu.open) {
            shopChoices.hidden = true;
            accountChoices.hidden = false;
        }
    });
}