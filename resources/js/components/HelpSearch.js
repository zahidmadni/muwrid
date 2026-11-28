import { defineComponent, h, onBeforeUnmount, onMounted, ref } from 'vue';

export default defineComponent({
    name: 'HelpSearch',
    props: {
        form: { type: Object, required: true },
        loadingLabel: { type: String, required: true },
    },
    setup({ form, loadingLabel }) {
        const input = form.elements.namedItem('q');
        const status = ref('');
        let timer;
        let active;

        function stop() {
            window.clearTimeout(timer);
            active?.abort();
            active = null;
            document.getElementById('help-results')?.removeAttribute('aria-busy');
            status.value = '';
        }

        async function search(submitted) {
            stop();
            const results = document.getElementById('help-results');
            const url = new URL(form.action);
            const query = input.value.trim();
            if (query) url.searchParams.set('q', query);
            if (!submitted) url.hash = '';

            const controller = new AbortController();
            active = controller;
            status.value = loadingLabel;
            results?.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(url, { signal: controller.signal });
                if (!response.ok) throw new Error('Help search failed');
                const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
                const replacement = documentFragment.getElementById('help-results');
                if (!results || !replacement) throw new Error('Help search results missing');
                if (active !== controller) return;

                results.replaceWith(replacement);
                window.history.replaceState(null, '', url);
                status.value = replacement.querySelector('.mawrid-support-results h2')?.textContent.trim() ?? '';
                if (submitted) {
                    replacement.tabIndex = -1;
                    replacement.focus({ preventScroll: true });
                    replacement.scrollIntoView({ block: 'start' });
                }
            } catch (error) {
                if (active === controller && !controller.signal.aborted) {
                    status.value = '';
                    if (submitted) window.location.assign(url);
                }
            } finally {
                if (active === controller) {
                    results?.removeAttribute('aria-busy');
                    active = null;
                }
            }
        }

        function handleInput() {
            stop();
            timer = window.setTimeout(() => search(false), 250);
        }

        function handleSubmit(event) {
            event.preventDefault();
            search(true);
        }

        function clearSearch(event) {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.altKey || event.shiftKey ||
                !event.target.closest('[data-help-clear]')) return;
            event.preventDefault();
            input.value = '';
            search(true);
        }

        onMounted(() => {
            input.addEventListener('input', handleInput);
            form.addEventListener('submit', handleSubmit);
            document.addEventListener('click', clearSearch);
        });

        onBeforeUnmount(() => {
            stop();
            input.removeEventListener('input', handleInput);
            form.removeEventListener('submit', handleSubmit);
            document.removeEventListener('click', clearSearch);
        });

        return () => h('span', { class: 'mawrid-help-search-status', role: 'status' }, status.value);
    },
});
