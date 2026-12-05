document.addEventListener('click', async (event) => {
    const link = event.target.closest('#plan-history .pagination a');
    if (!link || event.defaultPrevented || event.button !== 0
        || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();

    const panel = link.closest('#plan-history');
    if (panel.getAttribute('aria-busy') === 'true') return;

    const error = panel.querySelector('.plan-history-error');
    error.hidden = true;
    panel.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(link.href, {
            headers: {'X-Plan-History': '1'},
            cache: 'no-store',
        });
        if (!response.ok) throw new Error('History request failed');

        const content = new DOMParser().parseFromString(await response.text(), 'text/html');
        const replacement = content.getElementById('plan-history');
        if (!replacement) throw new Error('History panel missing');

        window.history.replaceState(window.history.state, '', link.href);
        panel.replaceWith(replacement);
        replacement.querySelector('#plan-history-heading').focus();
    } catch {
        error.hidden = false;
    } finally {
        panel.removeAttribute('aria-busy');
    }
});
