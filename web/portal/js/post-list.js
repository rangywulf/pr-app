// Delete buttons in the Your posts list: ask first, then send the form
const deleteModal = document.getElementById("delete-modal");
const deletePostId = document.getElementById("delete-post-id");
const deleteNote = document.getElementById("delete-note");
const deleteCancel = document.getElementById("delete-cancel");

for (const button of document.querySelectorAll(".delete-link")) {
    button.addEventListener("click", function () {
        // Put this post's id and details in the popup
        deletePostId.value = button.dataset.id;
        deleteNote.textContent = button.dataset.note;
        deleteModal.showModal();
    });
}

deleteCancel.addEventListener("click", function () {
    deleteModal.close();
});