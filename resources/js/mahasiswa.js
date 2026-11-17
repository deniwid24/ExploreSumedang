const dialog = document.querySelector('#deleteDialog');
let pendingForm = null;

document.querySelectorAll('form[data-delete-name]').forEach(form => {
    form.addEventListener('submit', event => {
        event.preventDefault();
        pendingForm = form;
        document.querySelector('#deleteName').textContent = form.dataset.deleteName;
        dialog.showModal();
        document.querySelector('#cancelDelete').focus();
    });
});
document.querySelector('#cancelDelete')?.addEventListener('click', () => dialog.close());
document.querySelector('#confirmDelete')?.addEventListener('click', event => {
    if (!pendingForm) return;
    event.currentTarget.disabled = true;
    pendingForm.submit();
});
dialog?.addEventListener('close', () => { pendingForm = null; });
