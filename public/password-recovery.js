(() => {
    const field = document.getElementById('recovery-token');
    if (!field) return;
    const fragment = window.location.hash.slice(1);
    if (/^[a-f0-9]{64}$/.test(fragment)) field.value = fragment;
    // Keep the secret out of server access logs, subsequent URLs and browser history.
    if (window.location.hash) history.replaceState(null, '', window.location.pathname);
    const valid = /^[a-f0-9]{64}$/.test(field.value);
    document.getElementById('recovery-link-error').hidden = valid;
    document.getElementById('password-reset-submit').disabled = !valid;
})();
