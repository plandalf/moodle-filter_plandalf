// SPDX-License-Identifier: GPL-3.0-or-later
// Cached content and fragments can arrive without running the page's PHP filter.
(() => {
    const host = document.currentScript.dataset.host;
    const selector = '[data-plandalf-present],[data-plandalf-mount],[data-plandalf-promo]';
    const observer = new MutationObserver(records => {
        for (const record of records) {
            for (const node of record.addedNodes) {
                if (node.nodeType === 1 && (node.matches(selector) || node.querySelector(selector))) {
                    load();
                    return;
                }
            }
        }
    });
    function load() {
        observer.disconnect();
        const src = 'https://' + host + '/js/plandalf-sdk.js';
        if (Array.from(document.scripts).some(script => script.src === src)) {
            return;
        }
        const script = document.createElement('script');
        script.src = src;
        script.async = true;
        document.head.appendChild(script);
    }
    if (document.querySelector(selector)) {
        load();
    } else {
        observer.observe(document.body, {childList: true, subtree: true});
    }
})();
