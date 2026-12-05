(function () {
    const results = document.querySelector('[data-sales-results]');
    if (!results) return;

    let timer;
    let pending;

    function cancelPending() {
        window.clearTimeout(timer);
        pending?.abort();
        pending = null;
        results.removeAttribute('aria-busy');
    }

    async function loadResults(url) {
        cancelPending();
        const request = new AbortController();
        pending = request;
        results.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok || response.redirected) throw new Error('Không tải được kết quả lọc.');

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.querySelector('[data-sales-results]');
            if (!next) throw new Error('Không tìm thấy kết quả lọc.');
            if (request.signal.aborted) return;

            results.replaceChildren(...next.children);
            const currentLink = document.querySelector('[data-sales-filter-context]');
            const nextLink = page.querySelector('[data-sales-filter-context]');
            if (currentLink && nextLink) currentLink.setAttribute('href', nextLink.getAttribute('href'));
            window.history.replaceState(window.history.state, '', url);
        } catch {
            if (!request.signal.aborted) window.location.assign(url);
        } finally {
            if (pending === request) {
                pending = null;
                results.removeAttribute('aria-busy');
            }
        }
    }

    document.addEventListener('submit', event => {
        if (!event.target.matches('form[data-sales-filter]') || event.defaultPrevented) return;
        event.preventDefault();
        const url = new URL(event.target.action, window.location.href);
        const parameters = new URLSearchParams(new FormData(event.target));
        for (const [key, value] of [...parameters]) {
            if (value === '') parameters.delete(key);
        }
        url.search = parameters;
        loadResults(url);
    });

    document.addEventListener('input', event => {
        const form = event.target.closest('form[data-sales-filter]');
        if (!form || !event.target.matches('input') || event.isComposing) return;
        cancelPending();
        timer = window.setTimeout(() => {
            if (form.isConnected && form.checkValidity()) form.requestSubmit();
        }, 150);
    });

    document.addEventListener('change', event => {
        const form = event.target.closest('form[data-sales-filter]');
        if (!form || !event.target.matches('select')) return;
        cancelPending();
        if (form.checkValidity()) form.requestSubmit();
    });

})();
