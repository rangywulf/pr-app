// Copy the referral code when the Copy button is clicked
function setUpCopyButton() {
    const copyButton = document.querySelector(".copy-button");
    const codeText = document.getElementById("referral-code");
    
    copyButton.addEventListener("click", function () {
        navigator.clipboard.writeText(codeText.textContent)
        .then(function () {
            copyButton.innerHTML = '<i class="bi bi-check-lg"></i> Copied!';
            setTimeout(function () {
                copyButton.innerHTML ='<i class="bi bi-clipboard"></i> Copy';
            }, 2000);
        });
    });
}

setUpCopyButton();