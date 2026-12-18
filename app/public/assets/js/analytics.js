'use strict';

(function () {
    const endpoint = document.currentScript?.dataset.endpoint;
    if (!endpoint) return;

    function send(type, artworkId) {
        if (!artworkId) return;

        const body = new URLSearchParams({ type, artworkId });
        if (navigator.sendBeacon && navigator.sendBeacon(endpoint, body)) return;

        fetch(endpoint, { method: 'POST', body, keepalive: true, credentials: 'same-origin' }).catch(() => {});
    }

    window.halfyAnalytics = {
        artworkOpened(trigger) {
            send('artwork_opened', trigger?.dataset?.artworkId);
        },
    };

    document.addEventListener('click', (event) => {
        const shopLink = event.target.closest?.('.lb-shop-link[data-artwork-id]');
        if (shopLink) send('shop_clicked', shopLink.dataset.artworkId);
    });
})();
