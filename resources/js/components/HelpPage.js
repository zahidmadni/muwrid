import { computed, defineComponent, h, onBeforeUnmount, ref } from 'vue';

export default defineComponent({
    name: 'HelpPage',
    props: { page: { type: Object, required: true } },
    setup({ page }) {
        const query = ref(page.query || '');
        const topics = ref(page.topics);
        const articles = ref(page.articles);
        const searching = ref(false);
        let timer;
        let activeRequest;
        const normalized = (value) => value.toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036fـ]/g, '').trim();
        const visibleTopics = computed(() => topics.value.map((topic) => ({
            ...topic,
            articles: articles.value.filter((article) => article.topic === topic.id),
        })).filter((topic) => topic.articles.length));
        const resultCount = computed(() => visibleTopics.value.reduce((count, topic) => count + topic.articles.length, 0));

        function updateUrl() {
            const url = new URL(window.location.href);
            query.value.trim() ? url.searchParams.set('q', query.value.trim()) : url.searchParams.delete('q');
            window.history.replaceState(null, '', url);
        }

        async function search() {
            activeRequest?.abort();
            const controller = new AbortController();
            activeRequest = controller;
            searching.value = true;
            const url = new URL(page.searchUrl, window.location.origin);
            if (query.value.trim()) url.searchParams.set('q', query.value.trim());
            try {
                const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Help search failed');
                const result = await response.json();
                if (activeRequest !== controller) return;
                articles.value = result.articles;
                topics.value = result.topics;
            } catch (error) {
                if (!controller.signal.aborted) window.location.assign(url);
            } finally {
                if (activeRequest === controller) {
                    searching.value = false;
                    activeRequest = null;
                }
            }
        }

        function scheduleSearch() {
            window.clearTimeout(timer);
            updateUrl();
            timer = window.setTimeout(search, 220);
        }

        function clearQuery() {
            query.value = '';
            updateUrl();
            search();
        }

        onBeforeUnmount(() => {
            window.clearTimeout(timer);
            activeRequest?.abort();
        });

        const icon = (name, size = 18) => h('svg', {
            class: 'icon', width: size, height: size, viewBox: '0 0 24 24', fill: 'none',
            stroke: 'currentColor', 'stroke-width': '1.8', 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true',
        }, name === 'search'
            ? [h('circle', { cx: 10.8, cy: 10.8, r: 6.8 }), h('path', { d: 'm16 16 4.2 4.2' })]
            : name === 'arrow' ? [h('path', { d: 'M5 12h14M13 6l6 6-6 6' })]
                : [h('path', { d: 'm9 18 6-6-6-6' })]);

        return () => h('main', { id: 'main', class: 'mawrid-support-page' }, [
            h('section', { class: 'mawrid-support-hero', 'aria-labelledby': 'help-heading' }, [
                h('div', { class: 'mawrid-shell mawrid-support-hero-inner' }, [
                    h('h1', { id: 'help-heading' }, page.heading),
                    h('p', page.intro),
                    h('form', { class: 'mawrid-support-search', role: 'search', 'aria-label': page.labels.search, onSubmit: (event) => { event.preventDefault(); window.clearTimeout(timer); updateUrl(); search(); } }, [
                        h('label', { for: 'help-search' }, page.labels.search),
                        h('div', { class: 'mawrid-support-search-field' }, [
                            icon('search', 21),
                            h('input', { id: 'help-search', type: 'search', maxlength: 100, placeholder: page.labels.placeholder, enterkeyhint: 'search', value: query.value, onInput: (event) => { query.value = event.target.value; scheduleSearch(); } }),
                            query.value ? h('button', { type: 'button', class: 'mawrid-help-clear-query', onClick: clearQuery, 'aria-label': page.labels.clear }, page.labels.clear) : null,
                            h('button', { type: 'submit' }, page.labels.submit),
                        ]),
                        h('span', { class: 'mawrid-help-search-status', role: 'status', 'aria-live': 'polite' }, searching.value ? page.labels.searching : query.value ? `${resultCount.value} ${page.labels.results}` : ''),
                    ]),
                ]),
                h('img', { class: 'mawrid-support-hero-image', src: page.image, alt: '', decoding: 'async', fetchpriority: 'high' }),
            ]),
            h('div', { class: 'mawrid-shell mawrid-support-body', id: 'help-results' }, [
                query.value ? h('div', { class: 'mawrid-support-results' }, [
                    h('h2', `${page.labels.resultsFor} “${query.value}”`),
                    h('button', { type: 'button', onClick: clearQuery }, page.labels.clear),
                ]) : null,
                h('div', { class: 'mawrid-support-directory' }, [
                    h('aside', { class: 'mawrid-support-sidebar' }, [
                        visibleTopics.value.length ? h('nav', { class: 'mawrid-support-topics', 'aria-labelledby': 'help-topics-heading' }, [
                            h('h2', { id: 'help-topics-heading', class: 'mawrid-support-topics-heading' }, [h('span', { class: 'mawrid-support-topics-mark' }, '＋'), page.labels.topics]),
                            h('ul', { role: 'list' }, visibleTopics.value.map((topic) => h('li', { key: topic.id }, [
                                h('a', { href: `#help-${topic.id}` }, [topic.label, icon('chevron', 15)]),
                            ]))),
                        ]) : null,
                        h('section', { class: 'mawrid-support-contact', 'aria-labelledby': 'help-contact-heading' }, [
                            h('h2', { id: 'help-contact-heading' }, page.labels.contactTitle),
                            h('div', { class: 'mawrid-support-contact-options' }, [
                                h('a', { class: 'mawrid-button', href: page.contactUrl }, [page.labels.contact, icon('arrow', 16)]),
                                page.whatsapp ? h('a', { href: `https://wa.me/${page.whatsapp}` }, page.labels.whatsapp) : null,
                                page.email ? h('a', { href: `mailto:${page.email}` }, page.labels.email) : null,
                            ]),
                        ]),
                    ]),
                    h('div', { class: 'mawrid-support-articles' }, visibleTopics.value.length
                        ? visibleTopics.value.map((topic) => h('section', { class: 'mawrid-support-topic', id: `help-${topic.id}`, key: topic.id, 'aria-labelledby': `help-${topic.id}-heading` }, [
                            h('h2', { id: `help-${topic.id}-heading` }, topic.label),
                            h('div', { class: 'mawrid-support-answers' }, topic.articles.map((article) => h('details', { key: article.id }, [
                                h('summary', [h('span', article.title), h('span', { class: 'mawrid-faq-toggle', 'aria-hidden': 'true' })]),
                                h('p', article.text),
                            ]))),
                        ]))
                        : h('p', { class: 'mawrid-support-empty' }, page.labels.empty)),
                ]),
            ]),
        ]);
    },
});
