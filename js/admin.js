/* Confirm destructive calendar actions, including forms in the event list. */
document.addEventListener('submit', function (event) {
    const form = event.target;
    if (form.matches('form.crg-delete-form[data-crg-confirm]') &&
        !window.confirm(form.dataset.crgConfirm)) {
        event.preventDefault();
    }
});
