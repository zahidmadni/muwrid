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

    const MAX_STACKED = 4;

    /** Stacked alerts share one corner group, newest at the bottom, each with its own timer. */
    function stackToast(toast, parent) {
        let group = parent.querySelector(':scope > [data-toast-group]');
        if (!group) {
            group = document.createElement('div');
            group.className = 'success-toast-stack';
            group.dataset.toastGroup = '';
            parent.append(group);
        }
        while (group.children.length >= MAX_STACKED) group.firstElementChild.remove();
        group.append(toast);
        registerToast(toast);
    }

    document.addEventListener('success-toast', event => {
        // A plain message replaces the current alert. An object can also set: name (second line), type ('removed' or
        // 'error'), stack (keep earlier alerts), and parent (an open dialog, so the alert shows above it).
        const { message, name, type, stack, parent = document.body } = typeof event.detail === 'string' ? { message: event.detail } : event.detail ?? {};
        if (typeof message !== 'string' || !message.trim()) return;
        dismissActive?.();
        dismissActive = null;
        const wrapper = template.content.firstElementChild.cloneNode(true);
        const toast = wrapper.querySelector('.success-toast');
        if (type) toast.classList.add('is-' + type);
        const text = toast.querySelector('strong');
        if (type === 'error') text.setAttribute('role', 'alert');
        text.textContent = message;
        if (name) {
            const line = Object.assign(document.createElement('span'), { className: 'success-toast-name' });
            line.append(Object.assign(document.createElement('bdi'), { textContent: name }));
            text.append(line);
        }
        if (stack) {
            stackToast(toast, parent);
            return;
        }
        parent.append(wrapper);
        dismissActive = registerToast(wrapper);
    });
})();
