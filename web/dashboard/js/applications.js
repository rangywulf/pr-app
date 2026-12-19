const confirmModal = document.querySelector("#confirm-modal");
const inviteModal = document.querySelector("#invite-modal");

// The form and button waiting for an answer in the confirm popup
let waitingForm = null;
let waitingAction = "";

// Fills in the confirm popup and opens it
function openConfirm(form, action) {
    waitingForm = form;
    waitingAction = action;

    const name = form.dataset.name;
    const email = form.dataset.email;
    let title = "";
    let text = "";
    let buttonText = "";

    if (action === "approved") {
        title = `Approve ${name}?`;
        text = `They'll join your PR team and get a welcome email at ${email}.`;
        buttonText = "Approve";
    } else if (action === "rejected") {
        title = `Reject ${name}'s application?`;
        text = "They won't be emailed.";
        buttonText = "Reject";
    } else {
        title = `Send ${name} a new code?`;
        text = `We'll email it to ${email}.`;
        buttonText = "Send new code";
    }

    // textContent shows names as plain text, so they can't run as code
    document.querySelector("#confirm-title").textContent = title;
    document.querySelector("#confirm-text").textContent = text;
    const okButton = document.querySelector("#confirm-ok");
    okButton.textContent = buttonText;
    okButton.disabled = false;
    confirmModal.showModal();
}

// Sends the form after the owner says yes
function sendWaitingForm() {
    // Stop a second click while the email is sending
    const okButton = document.querySelector("#confirm-ok");
    okButton.disabled = true;
    okButton.textContent = "Working...";

    // form.submit() leaves out the button that was clicked, so add its value here
    const input = document.createElement("input");
    input.type = "hidden";
    input.name = "action";
    input.value = waitingAction;
    waitingForm.append(input);
    waitingForm.submit();
}

// Opens the confirm popup in place of sending the form right away
function setUpConfirm() {
    const forms = document.querySelectorAll(".application-form");
    for (const form of forms) {
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            openConfirm(form, event.submitter.value);
        });
    }
    document.querySelector("#confirm-ok").addEventListener("click", sendWaitingForm);
    document.querySelector("#confirm-cancel").addEventListener("click", function () {
        confirmModal.close();
    });
}

// Makes every Copy button copy its code
function setUpCopy() {
    const buttons = document.querySelectorAll(".copy-code");
    for (const button of buttons) {
        button.addEventListener("click", async function () {
            try {
                await navigator.clipboard.writeText(button.dataset.code);
                button.textContent = "Copied!";
            } catch (error) {
                button.textContent = "Couldn't copy";
            }
            // Change the button back after 2 seconds
            setTimeout(function () {
                button.textContent = "Copy";
            }, 2000);
        });
    }
}

// Opens the invite code popup, if the page came back with one
function showInvitePopup() {
    if (inviteModal === null) {
        return;
    }
    document.querySelector("#invite-done").addEventListener("click", function () {
        inviteModal.close();
    });
    inviteModal.showModal();
}

// Shows a toast after the page reloads (Approve and New code use the popup)
function showDoneToast() {
    const done = new URLSearchParams(window.location.search).get("done");
    if (done === "rejected") {
        showToast("Application rejected");
    } else if (done === "already") {
        showToast("This person is already on your team");
    } else if (done === "expired") {
        showToast("Your form expired. Try again.");
    } else if (done === "error") {
        showToast("Something went wrong. Nothing was saved. Please try again.");
    }
}

setUpConfirm();
setUpCopy();
showInvitePopup();
showDoneToast();