// Asks before approving or rejecting an application
function setUpConfirm() {
    const forms = document.querySelectorAll(".application-form");
    for (const form of forms) {
        form.addEventListener("submit", function (event) {
            let word = "Approve";
            if (event.submitter.value === "rejected") {
                word = "Reject";
            }
            if (!confirm(`${word} ${form.dataset.name}?`)) {
                event.preventDefault();
            }
        });
    }
}

// Shows a toast after the page reloads from Approve or Reject
function showDoneToast() {
    const done = new URLSearchParams(window.location.search).get("done");
    if (done === "approved") {
        showToast("Application approved");
    } else if (done === "rejected") {
        showToast("Application rejected");
    }
}

setUpConfirm();
showDoneToast();