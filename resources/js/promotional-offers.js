import { computed, createApp, reactive, ref, watch } from 'vue/dist/vue.esm-bundler.js';
import { requestCatalog, catalogUrl } from './components/catalog/api.js';
import MarketplaceProduct from './components/buyer-marketplace/MarketplaceProduct.js';
import './components/buyer-marketplace/buyer-marketplace.css';
import './promotional-offers.css';

const config = JSON.parse(document.getElementById('promotion-config').textContent);
const labels = config.labels;
const endpoint = (path = '') => config.url.replace(/\/$/, '') + path;
const api = (path, settings) => requestCatalog(endpoint(path), { csrfToken: config.csrf, ...settings });
const message = error => Object.values(error.errors ?? {}).flat()[0] || labels.request_error;
const query = (path, filters, signal) => requestCatalog(catalogUrl(endpoint(path), filters), { signal });
const emptyFilters = () => ({ q: '', type: '', status: '', from: '', to: '' });
const blank = () => ({
    type: 'percentage', translations: { en: { name: '', description: '' }, ar: { name: '', description: '' } },
    starts_at: '', ends_at: '', show_badge: true, targets: { mode: 'selected', products: [], categories: [], brands: [], excluded: [] },
    audience: { mode: 'all', companies: [], groups: [] },
    rules: { value: null, min_qty: null, min_order: null, max_discount: null, buy_qty: null, free_qty: null, stack: false, exclude_promoted: false },
    priority: 0, usage_limit: null, buyer_limit: null, step: 1,
});
const steps = ['details', 'select_products', 'discount_rules', 'review'];
const currency = new Intl.NumberFormat(config.locale, { style: 'currency', currency: 'SAR', currencyDisplay: 'code' });
const numbers = new Intl.NumberFormat(config.locale);
const timeZone = config.timezone;
const dates = new Intl.DateTimeFormat(config.locale, { dateStyle: 'medium', timeStyle: 'short', timeZone });
const zoneParts = new Intl.DateTimeFormat('en-US', { timeZone, hourCycle: 'h23', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' });
// A datetime-local value ("2026-12-20T10:00") read as wall time in config.timezone.
function zonedInstant(value) {
    const guess = new Date(value + 'Z');
    const p = Object.fromEntries(zoneParts.formatToParts(guess).map(part => [part.type, part.value]));
    const offset = Date.UTC(p.year, p.month - 1, p.day, p.hour, p.minute, p.second) - guess.getTime();
    return new Date(guess.getTime() - offset);
}
function localDate(value) {
    return value ? new Intl.DateTimeFormat('sv-SE', { timeZone, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' })
        .format(new Date(value)).replace(' ', 'T') : '';
}
const number = value => numbers.format(value);
const money = cents => currency.format(cents / 100);
const date = value => value ? dates.format(new Date(value)) : '—';
const amountProps = { format: cents => numbers.format(cents / 100), symbol: config.currency, label: 'SAR' };

const Picker = {
    props: ['kind', 'selected', 'disabled'],
    emits: ['update'],
    setup(props, { emit }) {
        const term = ref('');
        const rows = ref([]);
        const names = reactive({});
        const page = ref(1);
        const more = ref(false);
        const error = ref('');
        const loading = ref(true);
        let sequence = 0;
        async function load(target = 1) {
            const request = ++sequence;
            error.value = '';
            loading.value = true;
            try {
                const result = await query('/options', { kind: props.kind, q: term.value.trim(), page: target });
                if (request !== sequence) return;
                rows.value = result.data;
                page.value = target;
                more.value = Boolean(result.next_page_url);
                for (const row of rows.value) names[row.id] = row.name;
            } catch (exception) {
                if (request === sequence) error.value = message(exception);
            } finally {
                if (request === sequence) loading.value = false;
            }
        }
        function toggle(id) {
            emit('update', props.selected.includes(id) ? props.selected.filter(value => value !== id) : [...props.selected, id]);
        }
        watch(() => props.kind, () => { term.value = ''; load(); }, { immediate: true });
        return { labels, term, rows, names, page, more, error, loading, load, toggle };
    },
    template: `
        <section class="po-picker">
            <h3>{{ labels[kind] }}</h3>
            <div v-if="selected.length" class="po-tags">
                <button v-for="id in selected" :key="id" type="button" :disabled="disabled" @click="toggle(id)">{{ names[id] || id }} <span aria-hidden="true">×</span></button>
            </div>
            <div class="po-search"><input type="search" v-model="term" :aria-label="labels.find_options" :placeholder="labels.find_options" @keydown.enter.prevent="load()">
                <button type="button" class="btn btn-light" @click="load()">{{ labels.filter }}</button></div>
            <p v-if="loading" role="status">{{ labels.loading }}</p>
            <p v-else-if="error" role="alert">{{ error }}</p>
            <div v-else class="po-choices">
                <label v-for="row in rows" :key="row.id"><input type="checkbox" :checked="selected.includes(row.id)" :disabled="disabled" @change="toggle(row.id)"> {{ row.name }}</label>
                <p v-if="!rows.length">{{ labels.no_results }}</p>
            </div>
            <div v-if="page > 1 || more" class="po-actions">
                <button type="button" class="btn btn-light" :disabled="page === 1 || loading" @click="load(page-1)">{{ labels.previous }}</button>
                <button type="button" class="btn btn-light" :disabled="!more || loading" @click="load(page+1)">{{ labels.next }}</button>
            </div>
        </section>`,
};

const Workspace = {
    components: { Picker, MarketplaceProduct },
    setup() {
        const filters = reactive(emptyFilters());
        const counts = ref({});
        const rows = ref([]);
        const current = ref(1);
        const last = ref(1);
        const loading = ref(false);
        const busy = ref(false);
        const error = ref('');
        const notice = ref('');
        const view = ref('list');
        const readonly = ref(false);
        const productTerm = ref('');
        const productRows = ref([]);
        const productPage = ref(1);
        const productMore = ref(false);
        const productLoading = ref(false);
        const productError = ref('');
        const form = ref(blank());
        const preview = ref(null);
        const previewError = ref('');
        const previewPage = ref(1);
        const fieldErrors = ref({});
        const previewLoading = ref(false);
        const action = ref(null);
        const confirmation = ref(null);
        const currencyFields = ['value', 'min_order', 'max_discount'];
        const allSelected = computed(() => productRows.value.length && productRows.value.every(row => form.value.targets.products.includes(row.id)));
        const applied = ref({});
        let listVersion = 0;
        let productVersion = 0;
        const offerValue = (type, rules) => {
            if (type === 'bogo') return rules.buy_qty && rules.free_qty ? `${number(rules.buy_qty)} + ${number(rules.free_qty)}` : '—';
            if (!rules.value) return '—';
            return ['percentage','bulk'].includes(type) ? new Intl.NumberFormat(config.locale, { style: 'percent', maximumFractionDigits: 2 }).format(rules.value / 10000) : money(rules.value);
        };
        const selection = target => target.mode === 'all' ? labels.eligible_catalog : [
            [target.products, labels.product], [target.categories, labels.categories], [target.brands, labels.brands],
        ].filter(([ids]) => ids.length).map(([ids, name]) => `${number(ids.length)} ${name}`).join(' · ') || '—';
        const audience = value => value.mode === 'all' ? labels.all_buyers : `${labels[value.mode]} · ${number(value[value.mode].length)}`;

        function payload() {
            const data = JSON.parse(JSON.stringify(form.value));
            delete data.id;
            delete data.status;
            for (const key of ['starts_at', 'ends_at']) {
                data[key] = data[key] ? zonedInstant(data[key]).toISOString() : null;
            }
            for (const key of Object.keys(data.rules)) {
                if (typeof data.rules[key] === 'boolean') continue;
                const value = data.rules[key];
                data.rules[key] = value === '' || value == null ? null
                    : currencyFields.includes(key) ? Math.round(value * 100) : Number(value);
            }
            if (data.type === 'bogo') data.rules.value = null;
            else data.rules.buy_qty = data.rules.free_qty = null;
            for (const key of ['usage_limit', 'buyer_limit']) if (data[key] === '') data[key] = null;
            return data;
        }

        async function load(page = 1, apply = false) {
            const request = ++listVersion;
            loading.value = true;
            error.value = '';
            const criteria = apply ? { ...filters } : applied.value;
            try {
                const result = await query('', { ...criteria, page });
                if (request !== listVersion) return;
                if (page > result.offers.last_page) return load(result.offers.last_page, apply);
                applied.value = criteria;
                counts.value = result.counts;
                rows.value = result.offers.data;
                current.value = result.offers.current_page;
                last.value = result.offers.last_page;
            } catch (exception) {
                if (request === listVersion) error.value = message(exception);
            } finally {
                if (request === listVersion) loading.value = false;
            }
        }

        async function products(page = 1) {
            const request = ++productVersion;
            productLoading.value = true;
            productError.value = '';
            try {
                const result = await query('/products', { q: productTerm.value.trim(), page });
                if (request !== productVersion) return;
                productRows.value = result.data;
                productPage.value = page;
                productMore.value = Boolean(result.next_page_url);
            } catch (exception) {
                if (request === productVersion) productError.value = message(exception);
            } finally {
                if (request === productVersion) productLoading.value = false;
            }
        }

        function toggle(id, key) {
            const items = form.value.targets[key];
            if (items.includes(id)) form.value.targets[key] = items.filter(value => value !== id);
            else if (items.length < 500) form.value.targets[key] = [...items, id];
        }

        function togglePage() {
            const remove = allSelected.value;
            for (const row of productRows.value) if (form.value.targets.products.includes(row.id) === remove) toggle(row.id, 'products');
        }

        function open(data, asView = false) {
            readonly.value = asView;
            form.value = data;
            preview.value = null;
            previewPage.value = 1;
            fieldErrors.value = {};
            previewError.value = '';
            error.value = '';
            notice.value = '';
            view.value = 'wizard';
            window.scrollTo(0, 0);
            if (data.step === 2 && !asView) products();
        }

        function create() {
            let data = blank();
            try { data = JSON.parse(sessionStorage.getItem(config.storageKey + ':new')) || data; } catch {}
            open(data);
        }

        async function edit(row, asView = false) {
            busy.value = true;
            error.value = '';
            try {
                const data = await api('/' + row.id);
                const fields = blank();
                fields.translations = data.translations;
                for (const key of ['type','targets','audience','priority','show_badge','usage_limit','buyer_limit']) fields[key] = data[key];
                fields.rules = { ...fields.rules, ...data.rules };
                for (const key of currencyFields) if (fields.rules[key] != null) fields.rules[key] /= 100;
                fields.starts_at = localDate(data.starts_at);
                fields.ends_at = localDate(data.ends_at);
                fields.step = asView ? 4 : data.status === 'draft' ? data.step : 1;
                Object.assign(fields, { id: data.id, status: data.status, revision: data.revision });
                if (!asView) {
                    try {
                        const saved = JSON.parse(sessionStorage.getItem(config.storageKey + ':' + row.id));
                        if (saved?.revision === data.revision) Object.assign(fields, saved);
                    } catch {}
                }
                open(fields, asView);
            } catch (exception) { error.value = message(exception); }
            finally { busy.value = false; }
        }

        function go(step) {
            error.value = '';
            if (step > form.value.step && form.value.step === 1
                && (!form.value.translations.en.name || !form.value.translations.ar.name || !form.value.starts_at || !form.value.ends_at
                    || form.value.ends_at <= form.value.starts_at)) {
                error.value = labels.required;
                return;
            }
            form.value.step = step;
            previewPage.value = 1;
            if (step === 2 && !productRows.value.length) products();
        }

        watch([form, previewPage], ([data], _, cleanup) => {
            if (view.value !== 'wizard') return;
            if (!readonly.value) {
                try { sessionStorage.setItem(config.storageKey + ':' + (data.id ?? 'new'), JSON.stringify(data)); } catch {}
            }
            if (data.step === 1) return;
            const request = new AbortController();
            previewLoading.value = true;
            previewError.value = '';
            const timer = setTimeout(async () => {
                try {
                    const result = await api('/preview', { method: 'POST', body: { ...payload(), page: previewPage.value }, signal: request.signal });
                    if (!request.signal.aborted) preview.value = result;
                } catch (exception) {
                    if (!request.signal.aborted) { previewError.value = message(exception); preview.value = null; }
                } finally {
                    if (!request.signal.aborted) previewLoading.value = false;
                }
            }, 250);
            cleanup(() => { clearTimeout(timer); request.abort(); });
        }, { deep: true, flush: 'post' });

        async function save(publish = false) {
            if (busy.value) return;
            const id = form.value.id;
            busy.value = true;
            error.value = '';
            fieldErrors.value = {};
            notice.value = '';
            try {
                const result = await api(id ? '/' + id : '', { method: id ? 'PUT' : 'POST', body: { ...payload(), publish } });
                try { sessionStorage.removeItem(config.storageKey + ':' + (id ?? 'new')); } catch {}
                if (publish) {
                    view.value = 'list';
                    await load();
                } else {
                    form.value.id = result.id;
                    form.value.status = result.status;
                    form.value.revision = result.revision;
                }
                notice.value = labels.saved;
            } catch (exception) {
                error.value = message(exception);
                fieldErrors.value = exception.errors ?? {};
            } finally { busy.value = false; }
        }

        function confirm(row, operation) {
            action.value = { row, operation };
            confirmation.value.showModal();
        }

        async function applyAction() {
            const { row, operation } = action.value;
            confirmation.value.close();
            error.value = '';
            busy.value = true;
            try {
                const suffix = operation === 'delete' ? '' : '/' + operation;
                const result = await api('/' + row.id + suffix, {
                    method: operation === 'delete' ? 'DELETE' : 'POST', body: { revision: row.revision },
                });
                if (operation === 'duplicate') await edit(result);
                else await load(current.value);
                notice.value = labels.saved;
            } catch (exception) { error.value = message(exception); }
            finally { busy.value = false; }
        }

        function card(product) {
            const promotion = product.promotion ? { offers: [product.promotion] } : null;
            return { ...product, price: product.promotionalPrice, basePrice: product.originalPrice, promotion, add: true };
        }

        load();
        return {
            config, labels, steps, filters, counts, rows, current, last, loading, busy, error, notice, view, readonly,
            productTerm, productRows, productPage, productMore, productLoading, productError, form, preview, previewError,
            previewLoading, previewPage, fieldErrors, confirmation, action, allSelected, offerValue, selection, audience, date, money, number,
            amountProps, load, products, toggle, togglePage, create, edit, go, save, confirm, applyAction, emptyFilters, card, payload,
        };
    },
    template: `
        <div class="po-workspace">
            <header class="po-title">
                <div><button v-if="view==='wizard'" class="po-back" @click="view='list'; load()">{{ labels.back }}</button>
                    <div class="po-title-text"><span class="po-emblem" aria-hidden="true">%</span>
                    <div><h1>{{ view==='list' ? labels.title : readonly ? labels.view + ' · ' + labels.offer : form.id ? labels.edit + ' · ' + labels.offer : labels.create }}</h1>
                    <p>{{ view==='list' ? labels.intro : labels[['details_help','products_help','rules_help','review_help'][form.step-1]] }}</p></div></div>
                </div>
                <button v-if="view==='list' && config.permissions.create" class="btn btn-primary" @click="create">{{ labels.create }}</button>
            </header>
            <p v-if="error" class="po-alert" role="alert">{{ error }}</p>
            <p v-if="notice" class="po-notice" role="status">{{ notice }}</p>
            <template v-if="view==='list'">
                <div class="po-metrics">
                    <button v-for="status in ['total','active','scheduled','draft','expired']" :key="status" class="po-panel"
                        :class="{ 'po-current': filters.status===status }" @click="filters.status=status==='total'?'':status;load(1,true)">
                        <span>{{ labels[status] }}</span><strong>{{ counts[status] == null ? '—' : number(counts[status]) }}</strong>
                    </button>
                </div>
                <form class="po-filters" @submit.prevent="load(1,true)">
                    <input type="search" v-model="filters.q" maxlength="150" :placeholder="labels.search" :aria-label="labels.search">
                    <select v-model="filters.type" :aria-label="labels.type"><option value="">{{ labels.type }}</option><option v-for="type in config.types" :key="type" :value="type">{{ labels[type] }}</option></select>
                    <select v-model="filters.status" :aria-label="labels.status"><option value="">{{ labels.status }}</option><option v-for="status in config.statuses" :key="status" :value="status">{{ labels[status] }}</option></select>
                    <label>{{ labels.from }}<input type="date" v-model="filters.from"></label>
                    <label>{{ labels.to }}<input type="date" v-model="filters.to"></label>
                    <button class="btn btn-light" type="button" @click="Object.assign(filters,emptyFilters());load(1,true)">{{ labels.reset }}</button>
                    <button class="btn btn-primary" type="submit">{{ labels.filter }}</button>
                </form>
                <div v-if="loading" class="po-panel po-skeleton" :aria-label="labels.loading"><i v-for="n in 5" :key="n"></i></div>
                <div v-else-if="rows.length" class="po-panel po-table">
                    <table><thead><tr><th>{{ labels.offer }}</th><th>{{ labels.type }}</th><th>{{ labels.value }}</th><th>{{ labels.products }}</th>
                        <th>{{ labels.validity }}</th><th>{{ labels.usage }}</th><th>{{ labels.status }}</th><th>{{ labels.actions }}</th></tr></thead>
                    <tbody><tr v-for="row in rows" :key="row.id">
                        <td><strong>{{ row.name || labels.unnamed }}</strong></td><td>{{ labels[row.type] }}</td><td>{{ offerValue(row.type,row.rules) }}</td>
                        <td>{{ selection(row.targets) }}</td><td><small>{{ date(row.starts_at) }}<br>{{ date(row.ends_at) }}</small></td>
                        <td>{{ number(row.usage_count) }} / {{ row.usage_limit ? number(row.usage_limit) : labels.unlimited }}</td>
                        <td><span class="po-status" :class="'po-'+row.status">{{ labels[row.status] }}</span></td>
                        <td><details class="po-row-actions"><summary>{{ labels.actions }}</summary><div>
                            <button @click="edit(row,true)" :disabled="busy">{{ labels.view }}</button>
                            <button v-if="config.permissions.edit" @click="edit(row)" :disabled="busy">{{ labels.edit }}</button>
                            <button v-if="config.permissions.create" @click="confirm(row,'duplicate')" :disabled="busy">{{ labels.duplicate }}</button>
                            <button v-if="config.permissions.publish && row.status==='inactive'" @click="confirm(row,'activate')" :disabled="busy">{{ labels.activate }}</button>
                            <button v-if="config.permissions.publish && ['active','scheduled'].includes(row.status)" @click="confirm(row,'deactivate')" :disabled="busy">{{ labels.deactivate }}</button>
                            <button v-if="config.permissions.delete" @click="confirm(row,'delete')" :disabled="busy">{{ labels.delete }}</button>
                        </div></details></td>
                    </tr></tbody></table>
                </div>
                <div v-else class="po-panel po-empty"><span class="po-emblem" aria-hidden="true">%</span><h2>{{ labels.empty }}</h2>
                    <p>{{ labels.empty_intro }}</p><button v-if="config.permissions.create && !counts.total" class="btn btn-primary" @click="create">{{ labels.first }}</button></div>
                <div v-if="last>1" class="po-actions po-pagination"><button class="btn btn-light" :disabled="current<=1 || loading" @click="load(current-1)">{{ labels.previous }}</button>
                    <span>{{ labels.page }} {{ number(current) }} / {{ number(last) }}</span><button class="btn btn-light" :disabled="current>=last || loading" @click="load(current+1)">{{ labels.next }}</button></div>
            </template>
            <template v-else>
                <nav class="po-steps" :aria-label="labels.create">
                    <button v-for="(step,i) in steps" :key="step" :class="{ 'po-current': form.step===i+1, 'po-done': form.step>i+1 }"
                        :aria-current="form.step===i+1 ? 'step' : undefined" :disabled="readonly || i+1>form.step" @click="go(i+1)">
                        <span>{{ number(i+1) }}</span>{{ labels[step] }}</button>
                </nav>
                <div class="po-wizard">
                    <article class="po-panel po-form">
                        <h2>{{ labels[steps[form.step-1]] }}</h2>
                        <p class="po-muted">{{ labels[['details_help','products_help','rules_help','review_help'][form.step-1]] }}</p>
                        <template v-if="form.step===1">
                            <div class="po-fields">
                                <label>{{ labels.name_en }}<input v-model="form.translations.en.name" maxlength="160"><small v-if="fieldErrors['translations.en.name']" class="po-field-error">{{ fieldErrors['translations.en.name'][0] }}</small></label>
                                <label>{{ labels.name_ar }}<input v-model="form.translations.ar.name" dir="rtl" maxlength="160"></label>
                                <label>{{ labels.description_en }}<textarea v-model="form.translations.en.description" maxlength="2000" rows="3"></textarea></label>
                                <label>{{ labels.description_ar }}<textarea v-model="form.translations.ar.description" dir="rtl" maxlength="2000" rows="3"></textarea></label>
                                <label class="po-wide">{{ labels.type }}<select v-model="form.type"><option v-for="type in config.types" :key="type" :value="type">{{ labels[type] }}</option></select></label>
                                <label>{{ labels.starts_at }}<input type="datetime-local" v-model="form.starts_at"></label>
                                <label>{{ labels.ends_at }}<input type="datetime-local" v-model="form.ends_at"><small v-if="fieldErrors.ends_at" class="po-field-error">{{ fieldErrors.ends_at[0] }}</small></label>
                            </div>
                            <p class="po-muted">{{ labels.timezone }}</p><label class="po-toggle"><input type="checkbox" v-model="form.show_badge">{{ labels.show_badge }}</label>
                        </template>
                        <template v-if="form.step===2">
                            <label class="po-field">{{ labels.target_mode }}<select v-model="form.targets.mode">
                                <option value="selected">{{ labels.selected_scope }}</option><option value="all">{{ labels.eligible_catalog }}</option></select></label>
                            <div v-if="form.targets.mode==='selected'" class="po-fields po-targets">
                                <picker kind="categories" :selected="form.targets.categories" @update="form.targets.categories=$event"/>
                                <picker kind="brands" :selected="form.targets.brands" @update="form.targets.brands=$event"/>
                            </div>
                            <form class="po-search" @submit.prevent="products()"><input type="search" v-model="productTerm" :placeholder="labels.search_product" :aria-label="labels.search_product">
                                <button class="btn btn-light">{{ labels.filter }}</button></form>
                            <p v-if="productLoading" role="status">{{ labels.loading }}</p><p v-else-if="productError" role="alert">{{ productError }}</p>
                            <div v-else class="po-table po-product-table">
                                <table><thead><tr><th v-if="form.targets.mode==='selected'"><input type="checkbox" :checked="allSelected" :aria-label="labels.select_page" @change="togglePage"></th>
                                <th>{{ labels.product }}</th><th>{{ labels.original_price }}</th><th>{{ labels.exclude }}</th></tr></thead>
                                <tbody><tr v-for="product in productRows" :key="product.id">
                                    <td v-if="form.targets.mode==='selected'"><input type="checkbox" :checked="form.targets.products.includes(product.id)" :aria-label="product.name" @change="toggle(product.id,'products')"></td>
                                    <td><div class="po-product"><img v-if="product.image" :src="product.image" loading="lazy" alt="" @error="product.image=null"><div><strong>{{ product.name }}</strong><small><bdi>{{ product.sku }}</bdi></small></div></div></td>
                                    <td>{{ money(product.price) }}</td><td><input type="checkbox" :checked="form.targets.excluded.includes(product.id)" :aria-label="labels.exclude_product+' '+product.name" @change="toggle(product.id,'excluded')"></td></tr></tbody>
                                </table><p v-if="!productRows.length">{{ labels.no_results }}</p>
                            </div>
                            <div class="po-actions po-pagination"><button class="btn btn-light" :disabled="productPage<=1 || productLoading" @click="products(productPage-1)">{{ labels.previous }}</button>
                                <button class="btn btn-light" :disabled="!productMore || productLoading" @click="products(productPage+1)">{{ labels.next }}</button></div>
                        </template>
                        <template v-if="form.step===3">
                            <div class="po-fields">
                                <template v-if="form.type==='bogo'">
                                    <label>{{ labels.buy_qty }}<input type="number" min="1" v-model.number="form.rules.buy_qty"></label>
                                    <label>{{ labels.free_qty }}<input type="number" min="1" v-model.number="form.rules.free_qty"></label>
                                    <p class="po-wide po-muted">{{ labels.bogo_help }}</p>
                                </template>
                                <label v-else>{{ labels.rule_value }} {{ ['bulk','percentage'].includes(form.type) ? '(%)' : '(SAR)' }}
                                    <input type="number" min="0.01" step="0.01" v-model.number="form.rules.value"><small v-if="fieldErrors['rules.value']" class="po-field-error">{{ fieldErrors['rules.value'][0] }}</small></label>
                                <label>{{ labels.min_qty }}<input type="number" :min="form.type==='bulk'?2:1" v-model.number="form.rules.min_qty"></label>
                                <label>{{ labels.min_order }}<input type="number" min="0.01" step="0.01" v-model.number="form.rules.min_order"></label>
                                <label>{{ labels.max_discount }}<input type="number" min="0.01" step="0.01" v-model.number="form.rules.max_discount"></label>
                                <label>{{ labels.usage_limit }}<input type="number" min="1" v-model.number="form.usage_limit"></label>
                                <label>{{ labels.buyer_limit }}<input type="number" min="1" v-model.number="form.buyer_limit"></label>
                                <label>{{ labels.priority }}<input type="number" min="0" max="10000" v-model.number="form.priority"><small v-if="fieldErrors.priority" class="po-field-error">{{ fieldErrors.priority[0] }}</small></label>
                                <label>{{ labels.audience }}<select v-model="form.audience.mode"><option value="all">{{ labels.all_buyers }}</option><option value="companies">{{ labels.companies }}</option><option value="groups">{{ labels.groups }}</option></select></label>
                            </div>
                            <picker v-if="form.audience.mode!=='all'" :kind="form.audience.mode" :selected="form.audience[form.audience.mode]" @update="form.audience[form.audience.mode]=$event"/>
                            <div class="po-toggles"><label class="po-toggle"><input type="checkbox" v-model="form.rules.stack">{{ labels.stack }}</label>
                                <label class="po-toggle"><input type="checkbox" v-model="form.rules.exclude_promoted">{{ labels.exclude_promoted }}</label></div>
                            <p class="po-muted">{{ labels.priority_help }} {{ labels.subtotal_eligibility }}</p>
                        </template>
                        <template v-if="form.step===4">
                            <dl class="po-summary">
                                <div><dt>{{ labels.offer }}</dt><dd>{{ form.translations[config.locale.startsWith('ar')?'ar':'en']?.name || labels.unnamed }}</dd></div>
                                <div><dt>{{ labels.type }}</dt><dd>{{ labels[form.type] }} · {{ offerValue(form.type,payload().rules) }}</dd></div>
                                <div><dt>{{ labels.validity }}</dt><dd>{{ date(payload().starts_at) }} – {{ date(payload().ends_at) }}</dd></div>
                                <div><dt>{{ labels.products }}</dt><dd>{{ selection(form.targets) }}</dd></div>
                                <div><dt>{{ labels.selected_count }}</dt><dd>{{ preview ? number(preview.total) : '—' }}</dd></div>
                                <div><dt>{{ labels.excluded_count }}</dt><dd>{{ number(form.targets.excluded.length) }}</dd></div>
                                <div><dt>{{ labels.audience }}</dt><dd>{{ audience(form.audience) }}</dd></div>
                                <div><dt>{{ labels.min_qty }}</dt><dd>{{ form.rules.min_qty || '—' }}</dd></div>
                                <div><dt>{{ labels.min_order }}</dt><dd>{{ form.rules.min_order ? money(form.rules.min_order*100) : '—' }}</dd></div>
                                <div><dt>{{ labels.max_discount }}</dt><dd>{{ form.rules.max_discount ? money(form.rules.max_discount*100) : '—' }}</dd></div>
                                <div><dt>{{ labels.usage_limit }}</dt><dd>{{ form.usage_limit || labels.unlimited }}</dd></div>
                                <div><dt>{{ labels.buyer_limit }}</dt><dd>{{ form.buyer_limit || labels.unlimited }}</dd></div>
                                <div><dt>{{ labels.priority }}</dt><dd>{{ form.priority }}</dd></div>
                            </dl>
                            <p v-if="form.translations[config.locale.startsWith('ar')?'ar':'en']?.description" class="po-review-description">{{ form.translations[config.locale.startsWith('ar')?'ar':'en'].description }}</p>
                            <p v-if="form.rules.stack">{{ labels.stack }}</p><p v-if="form.rules.exclude_promoted">{{ labels.exclude_promoted }}</p>
                            <p v-if="!readonly && (!form.status || form.status==='draft')" class="po-muted">{{ labels.draft_hint }}</p>
                        </template>
                        <footer v-if="!readonly" class="po-actions po-form-footer">
                            <button v-if="form.step>1" class="btn btn-light" @click="go(form.step-1)">{{ labels.previous }}</button>
                            <button v-if="!form.status || form.status==='draft'" class="btn btn-light" :disabled="busy" @click="save()">{{ labels.save }}</button>
                            <button v-if="form.step<4" class="btn btn-primary" @click="go(form.step+1)">{{ labels.next }}</button>
                            <button v-else-if="config.permissions.publish" class="btn btn-primary" :disabled="busy" @click="save(true)">{{ form.status && form.status!=='draft' ? labels.update : labels.publish }}</button>
                        </footer>
                    </article>
                    <aside class="po-panel po-preview">
                        <header><div><h2>{{ form.step===4 ? labels.buyer_preview : labels.preview }}</h2><p class="po-muted">{{ labels[form.type] }}</p></div>
                            <span class="po-status" :class="'po-'+(form.status || 'draft')">{{ labels[form.status || 'draft'] }}</span></header>
                        <div v-if="form.step===1" class="po-empty po-preview-empty"><span class="po-emblem" aria-hidden="true">%</span><strong>{{ labels.no_products }}</strong><p>{{ labels.no_products_help }}</p></div>
                        <div v-else-if="previewLoading" class="po-skeleton" :aria-label="labels.loading"><i v-for="n in 3" :key="n"></i></div>
                        <p v-else-if="previewError" class="po-alert" role="alert">{{ previewError }}</p>
                        <template v-else-if="preview?.data.length">
                            <p class="po-muted">{{ number(preview.total) }} {{ labels.selected_count }}</p>
                            <div v-if="form.step===4" class="buyer-marketplace po-market-preview">
                                <marketplace-product v-for="item in preview.data" :key="item.id" :product="card(item)" :labels="config.marketLabels"
                                    :amount-props="amountProps" :number="number" :in-cart="0" :busy="true" :preview="true"/>
                            </div>
                            <div v-else v-for="item in preview.data" :key="item.id" class="po-preview-item">
                                <div class="po-product"><img v-if="item.image" :src="item.image" alt="" loading="lazy" @error="item.image=null"><div><strong>{{ item.name }}</strong><small><bdi>{{ item.sku }}</bdi></small></div></div>
                                <div><del v-if="form.step===3 && item.savings">{{ money(item.originalPrice) }}</del><strong>{{ money(form.step===3 ? item.promotionalPrice : item.originalPrice) }}</strong>
                                <small v-if="form.step===3 && item.previewQuantity>1">{{ labels.quantity_preview }} {{ number(item.previewQuantity) }}</small></div>
                            </div>
                            <div v-if="preview.last_page>1" class="po-actions po-pagination">
                                <button class="btn btn-light" :disabled="previewPage<=1" @click="previewPage--">{{ labels.previous }}</button>
                                <button class="btn btn-light" :disabled="previewPage>=preview.last_page" @click="previewPage++">{{ labels.next }}</button>
                            </div>
                        </template>
                        <div v-else class="po-empty po-preview-empty"><strong>{{ labels.no_products }}</strong><p>{{ labels.no_products_help }}</p></div>
                        <dl class="po-summary po-preview-summary">
                            <div><dt>{{ labels.offer_summary }}</dt><dd>{{ labels[form.type] }}</dd></div>
                            <div v-if="form.step>=3"><dt>{{ labels.value }}</dt><dd>{{ offerValue(form.type,payload().rules) }}</dd></div>
                            <div v-if="form.starts_at"><dt>{{ labels.starts_at }}</dt><dd>{{ date(payload().starts_at) }}</dd></div>
                            <div v-if="form.ends_at"><dt>{{ labels.ends_at }}</dt><dd>{{ date(payload().ends_at) }}</dd></div>
                            <div v-if="form.step>=3"><dt>{{ labels.audience }}</dt><dd>{{ audience(form.audience) }}</dd></div>
                        </dl>
                    </aside>
                </div>
            </template>
            <dialog ref="confirmation" class="po-dialog"><h2>{{ labels[action?.operation] }}</h2><p>{{ labels.confirm_action }}</p>
                <div class="po-actions"><button class="btn btn-light" @click="confirmation.close()">{{ labels.cancel }}</button>
                <button class="btn btn-primary" @click="applyAction">{{ labels.confirm }}</button></div></dialog>
        </div>`,
};

createApp(Workspace).mount('#promotion-workspace');
