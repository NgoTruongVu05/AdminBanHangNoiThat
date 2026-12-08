(() => {
    const listSelector = '[data-master-list]';
    const linkSelector = '[data-master-list-select]';
    const initialList = document.querySelector(listSelector);
    if (!initialList) return;

    const storageKey = `${initialList.dataset.masterList}-list-scroll`;
    try {
        const saved = JSON.parse(window.sessionStorage.getItem(storageKey));
        window.sessionStorage.removeItem(storageKey);
        if (saved?.url === window.location.href) initialList.scrollTop = saved.top;
    } catch {
        // Storage may be unavailable in the browser.
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey
            || event.shiftKey || event.altKey) return;

        const list = event.target.closest('tbody')?.closest(listSelector);
        if (!list) return;

        const link = event.target.closest(linkSelector);
        if (link) {
            if (link.href === window.location.href) return;
            try {
                window.sessionStorage.setItem(storageKey, JSON.stringify({ url: link.href, top: list.scrollTop }));
            } catch {
                // The link can still open when storage is unavailable.
            }
        } else if (!event.target.closest('a, button, form')) {
            event.target.closest('tr')?.querySelector(linkSelector)?.click();
        }
    });
})();
