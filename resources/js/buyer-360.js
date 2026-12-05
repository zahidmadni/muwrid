import { createApp, h, onMounted, onUnmounted, ref } from 'vue';

const OrderHistory = {
    props: ['workspace'],
    setup({ workspace }) {
        const busy = ref(false);
        const failure = ref('');
        const retry = ref(null);
        let controller;

        async function load(url, push = true) {
            controller?.abort();
            const request = new AbortController();
            controller = request;
            busy.value = true;
            failure.value = '';
            retry.value = null;
            workspace.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(url, { headers: { 'X-Buyer-Orders': '1' }, signal: request.signal });
                if (response.redirected) {
                    window.location.assign(response.url);
                    return;
                }
                if (!response.ok) throw new Error('Could not load buyer orders');
                const fragment = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('[data-order-results]');
                if (!fragment) throw new Error('Missing order results');
                if (request.signal.aborted) return;

                workspace.querySelector('[data-order-results]').replaceWith(fragment);
                if (push) window.history.pushState(null, '', url);
                workspace.querySelector('h2').focus({ preventScroll: true });
            } catch (error) {
                if (request.signal.aborted) return;
                failure.value = workspace.dataset.failure;
                retry.value = { url, push };
            } finally {
                if (controller === request) {
                    busy.value = false;
                    workspace.removeAttribute('aria-busy');
                }
            }
        }

        function submit(event) {
            if (!event.target.matches('[data-order-filter]')) return;
            event.preventDefault();
            const url = new URL(event.target.action);
            for (const [key, value] of new FormData(event.target)) {
                if (value) url.searchParams.set(key, value);
            }
            load(url);
        }

        function navigate(event) {
            const link = event.target.closest('[data-order-navigation]');
            if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            load(link.href);
        }

        function back() {
            load(window.location.href, false);
        }

        onMounted(() => {
            workspace.addEventListener('submit', submit);
            workspace.addEventListener('click', navigate);
            window.addEventListener('popstate', back);
        });

        onUnmounted(() => {
            controller?.abort();
            workspace.removeEventListener('submit', submit);
            workspace.removeEventListener('click', navigate);
            window.removeEventListener('popstate', back);
        });

        return () => busy.value
            ? h('div', { class: 'buyer-loading', role: 'status', 'aria-label': workspace.dataset.loading }, [
                h('span', { 'aria-hidden': 'true' }), h('span', { 'aria-hidden': 'true' }), h('span', { 'aria-hidden': 'true' }),
            ])
            : failure.value && h('div', { class: 'buyer-load-error', role: 'alert' }, [
                h('span', failure.value),
                h('button', { type: 'button', class: 'btn btn-light btn-small', onClick: () => load(retry.value.url, retry.value.push) }, workspace.dataset.retry),
            ]);
    },
};

const workspace = document.querySelector('[data-buyer-orders]');
if (workspace) createApp(OrderHistory, { workspace }).mount(workspace.querySelector('[data-order-status]'));
