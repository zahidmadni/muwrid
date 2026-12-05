(() => {
    function registerToast(toast) {
        const dismiss = () => {
            clearTimeout(timeout);
            toast.remove();
        };
        const timeout = setTimeout(dismiss, 2000);
        toast.querySelector('button').addEventListener('click', dismiss);
        return dismiss;
    }

    let dismissActive;
    document.querySelectorAll('[data-success-toast]').forEach(toast => {
        dismissActive = registerToast(toast);
    });

    const template = document.getElementById('success-toast-template');
    if (!template) return;

    document.addEventListener('success-toast', event => {
        if (typeof event.detail !== 'string' || !event.detail.trim()) return;
        dismissActive?.();
        const toast = template.content.firstElementChild.cloneNode(true);
        toast.querySelector('strong').textContent = event.detail;
        document.body.append(toast);
        dismissActive = registerToast(toast);
    });
})();
