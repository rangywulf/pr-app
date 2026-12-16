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