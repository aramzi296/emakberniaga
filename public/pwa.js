if (window.isSecureContext && 'serviceWorker' in navigator) {
    const worker = new URL('sw.js', document.currentScript.src);
    navigator.serviceWorker.register(worker).catch((error) => {
        console.warn('Service worker Dapur Tempayan belum dapat didaftarkan.', error);
    });
}

window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        window.location.reload();
    }
});
