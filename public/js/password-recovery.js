(() => {
    const field = document.querySelector('[data-reset-key]');
    if (!field) return;

    const fragment = window.location.hash.slice(1);
    if (fragment) window.history.replaceState(null, '', window.location.pathname);

    // A validation error can return the same form with the key already present.
    const value = fragment || field.value;
    const valid = /^[1-9]\d{0,17}\.[a-f0-9]{64}$/.test(value);
    field.value = valid ? value : '';
    field.form.querySelector('[data-missing-key]').hidden = valid;
    field.form.querySelector('[data-es-auth-submit]').disabled = !valid;
})();
