/* ==========================================================
   apply.js
   Rep Apply page (apply.html)
   1. Show the referral box only when "A rep on the team" is picked
   2. Require at least one social account before sending
   3. Show the "Which shops?" box only when "Yes" is picked 
   ========================================================== */

setUpReferralField();
setUpSocialCheck();
setUpShopListField();

/* ----------------------------------------------------------
   1. Referral box
   ---------------------------------------------------------- */
function setUpReferralField() {
    const source = document.getElementById("source");
    const referralField = document.getElementById("referral-field");
    const referral = document.getElementById("referral");

    // Show or hide the box based on the current dropdown choice
    function updateReferral() {
        if (source.value === "rep") {
            referralField.classList.remove("is-hidden");
        } else {
            referralField.classList.add("is-hidden");
            referral.value = "";   // don't send a code typed before switching away
        }
    }

    updateReferral();                               // hide it when the page loads
    source.addEventListener("change", updateReferral);  // update on every change
}

/* ----------------------------------------------------------
   2. At least one social account
   ---------------------------------------------------------- */
function setUpSocialCheck() {
    const form = document.querySelector(".apply-card form");
    const socialInputs = document.querySelectorAll(".social-fields input");
    const firstSocial = socialInputs[0];   // Instagram: where the message shows

    form.addEventListener("submit", function (event) {
        // Look for at least one filled-in social field
        let hasOne = false;
        for (const input of socialInputs) {
            if (input.value.trim() !== "") {
                hasOne = true;
            }
        }

        // None filled in: stop sending and show a message
        if (!hasOne) {
            event.preventDefault();
            firstSocial.setCustomValidity("Fill in at least one social account.");
            firstSocial.reportValidity();
        }
    });

    // As soon as they type in any social field, clear the message
    for (const input of socialInputs) {
        input.addEventListener("input", function () {
            firstSocial.setCustomValidity("");
        });
    }
}

/* ----------------------------------------------------------
   3. Show the Which Shops? box only when the applicant picks yes
   ---------------------------------------------------------- */
function setUpShopListField() {
    const shopsField = document.getElementById("shops-list-field");
    const shopList = document.getElementById("shop_list");
    const otherShopsRadios = document.querySelectorAll('input[name="other_shops"]');

    shopsField.classList.add("is-hidden");
    otherShopsRadios.forEach(function (radio) {
        radio.addEventListener("change", function () {
            if (radio.value === "yes") {
                shopsField.classList.remove("is-hidden");
                shopList.required = true;
            } else {
                shopsField.classList.add("is-hidden");
                shopList.required = false;
                shopList.value = "";
            }
        });
    });
}

