import { computed, ref, watch } from 'vue';
import CatalogueMultiSelect from '../product-catalogue/CatalogueMultiSelect.js';
import BuyerPriceField from './BuyerPriceField.js';
import BulkPriceDialog from './BulkPriceDialog.js';
import '../product-catalogue/catalogue-workspace.css';
import './buyer-prices.css';

const SORTS = { product: 'name', price: 'price', cost: 'cost', agreed: 'agreed', stock: 'stock', added: 'addedAt' };

/** One buyer's My List for staff, laid out like the product listing, with the price only that buyer pays. */
export default {
    components: { CatalogueMultiSelect, BuyerPriceField, BulkPriceDialog },
    props: { config: { type: Object, required: true } },
    setup({ config }) {
        const { copy, labels, locale } = config;
        const products = ref(config.rows);
        const query = ref('');
        const tab = ref('all');
        const filters = { category: ref([]), vendor: ref([]), brand: ref([]) };
        const view = ref('table');
        const sort = ref({ column: 'added', direction: 'desc' });
        const perPage = ref(25);
        const target = ref(1);
        const collator = new Intl.Collator(locale, { numeric: true, sensitivity: 'base' });
        const integers = new Intl.NumberFormat(locale);
        const amounts = new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const dates = new Intl.DateTimeFormat(locale, { dateStyle: 'medium' });
        const number = value => integers.format(value);
        const money = cents => cents === null ? '—' : amounts.format(cents / 100);
        const date = value => dates.format(new Date(value));
        const columns = [
            { id: 'product', label: copy.product }, { id: 'identifiers', label: copy.identifiers },
            { id: 'category', label: copy.category }, { id: 'vendor', label: copy.vendor },
            { id: 'price', label: copy.price }, config.showCost && { id: 'cost', label: copy.cost },
            { id: 'agreed', label: labels.price }, { id: 'stock', label: copy.stock }, { id: 'added', label: labels.added_on },
        ].filter(Boolean);

        const inTab = {
            all: product => product.addedAt !== null,
            priced: product => product.agreed !== null,
            unused: product => product.unused,
        };
        const tabs = computed(() => [
            { id: 'all', label: copy.all_products, tone: 'cw-total' },
            { id: 'priced', label: labels.with_price, tone: 'cw-approved' },
            { id: 'unused', label: labels.unused, tone: 'cw-rejected' },
        ].map(item => ({ ...item, count: products.value.filter(inTab[item.id]).length }))
            .filter(item => item.id !== 'unused' || item.count || tab.value === 'unused'));
        const selects = computed(() => Object.entries(filters).map(([field, model]) => ({
            field, model, label: copy[field],
            options: [...new Set(products.value.map(product => product[field]).filter(Boolean))].sort(collator.compare).map(name => ({ id: name, name })),
        })).filter(select => select.options.length));
        const chips = computed(() => Object.entries(filters).flatMap(([field, model]) => model.value.map(value => ({ label: copy[field], value, model }))));

        const matches = computed(() => {
            const term = query.value.trim().toLocaleLowerCase();
            const field = SORTS[sort.value.column];
            const order = sort.value.direction === 'asc' ? 1 : -1;
            return products.value.filter(product => inTab[tab.value](product)
                && Object.entries(filters).every(([name, model]) => !model.value.length || model.value.includes(product[name]))
                && (!term || [product.name, product.sku, product.barcode, product.category, product.subcategory, product.brand, product.vendor]
                    .some(value => value?.toLocaleLowerCase().includes(term))))
                .sort((a, b) => {
                    // Products without a value always come last.
                    if (a[field] === null || b[field] === null) return (a[field] === null) - (b[field] === null);
                    return order * (typeof a[field] === 'number' ? a[field] - b[field] : collator.compare(a[field], b[field]));
                });
        });
        // Saving a price must not move its row or drop it from the tab, so the order stays until the view changes.
        const order = ref([]);
        const byId = computed(() => new Map(products.value.map(product => [product.id, product])));
        watch([query, tab, ...Object.values(filters), sort], () => {
            order.value = matches.value.map(product => product.id);
            target.value = 1;
        }, { immediate: true });
        watch(perPage, () => { target.value = 1; });
        const last = computed(() => Math.max(1, Math.ceil(order.value.length / perPage.value)));
        const offset = computed(() => (target.value - 1) * perPage.value);
        const rows = computed(() => order.value.slice(offset.value, offset.value + perPage.value).map(id => byId.value.get(id)));
        const pageNumbers = computed(() => {
            const first = Math.max(1, Math.min(target.value - 2, last.value - 4));
            return Array.from({ length: Math.min(last.value, 5) }, (_, index) => first + index);
        });
        const summary = computed(() => copy.results.replace(':first', number(offset.value + 1))
            .replace(':last', number(offset.value + rows.value.length)).replace(':total', number(order.value.length)));

        function sortBy(column) {
            const ascending = sort.value.column === column && sort.value.direction === 'asc';
            sort.value = { column, direction: ascending ? 'desc' : 'asc' };
        }
        function removeChip(chip) {
            chip.model.value = chip.model.value.filter(value => value !== chip.value);
        }
        function clear() {
            query.value = '';
            tab.value = 'all';
            Object.values(filters).forEach(model => { model.value = []; });
        }
        function saved(product, agreed) {
            product.agreed = agreed;
            product.unused = false;
        }

        // Selection covers every page, and starts over when the filters change.
        const selected = ref([]);
        const bulk = ref(null);
        const allPage = computed(() => rows.value.length > 0 && rows.value.every(product => selected.value.includes(product.id)));
        const hasPrices = computed(() => order.value.some(id => byId.value.get(id).agreed !== null));
        watch([query, tab, ...Object.values(filters)], clearSelection);
        function clearSelection() {
            selected.value = [];
        }
        function toggle(ids, checked) {
            selected.value = checked ? [...new Set([...selected.value, ...ids])] : selected.value.filter(id => !ids.includes(id));
        }
        function openBulk(action, ids) {
            bulk.value.open(action, ids.map(id => byId.value.get(id)));
        }
        function applied(changed) {
            for (const [id, agreed] of Object.entries(changed)) saved(byId.value.get(Number(id)), agreed);
            clearSelection();
        }
        const stockTone = stock => stock === null ? '' : stock === 0 ? 'cw-rejected' : stock <= config.lowStock ? 'cw-pending' : 'cw-approved';

        return {
            config, copy, labels, products, query, tab, tabs, selects, chips, view, sort, sorts: SORTS, columns, perPage, target, last,
            pageNumbers, summary, rows, number, money, date, sortBy, removeChip, clear, saved, stockTone,
            order, selected, bulk, allPage, hasPrices, clearSelection, toggle, openBulk, applied,
        };
    },
    template: `
        <section class="cw">
            <header class="cw-heading">
                <div>
                    <nav class="cw-breadcrumb"><a :href="config.buyer.url"><bdi>{{ config.buyer.name }}</bdi></a></nav>
                    <h2>{{ labels.title }}</h2>
                </div>
                <div v-if="config.canEdit && products.length" class="cw-header-actions">
                    <button class="cw-btn" type="button" :disabled="!hasPrices" @click="openBulk('revert', order)">{{ labels.revert_all }}</button>
                    <button class="cw-btn cw-primary" type="button" :disabled="!order.length" @click="openBulk('update', order)">{{ labels.update_all }}</button>
                </div>
            </header>

            <div v-if="!products.length" class="cw-empty"><strong>{{ labels.empty }}</strong></div>
            <template v-else>
                <nav class="cw-tabs" :aria-label="labels.title">
                    <button v-for="item in tabs" :key="item.id" type="button" :aria-pressed="tab === item.id" @click="tab = item.id">
                        {{ item.label }} <span :class="['cw-count', item.tone]">{{ number(item.count) }}</span>
                    </button>
                </nav>

                <div class="cw-toolbar">
                    <label class="cw-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                        <input v-model="query" type="search" :placeholder="copy.search" :aria-label="copy.search" maxlength="160">
                    </label>
                    <div class="cw-quick-filters">
                        <catalogue-multi-select v-for="select in selects" :key="select.field" v-model="select.model.value" :options="select.options" :label="select.label" :copy="copy" />
                    </div>
                    <div class="cw-view-tools">
                        <button class="cw-btn cw-icon" type="button" :aria-label="copy.table" :title="copy.table" :aria-pressed="view === 'table'" @click="view = 'table'"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5h13M8 12h13M8 19h13M3 5h1m-1 7h1m-1 7h1"/></svg></button>
                        <button class="cw-btn cw-icon" type="button" :aria-label="copy.grid" :title="copy.grid" :aria-pressed="view === 'grid'" @click="view = 'grid'"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></button>
                    </div>
                </div>

                <div v-if="chips.length" class="cw-chips">
                    <button v-for="chip in chips" :key="chip.label + chip.value" type="button" class="cw-chip" @click="removeChip(chip)">
                        {{ chip.label }} · {{ chip.value }} <span aria-hidden="true">×</span>
                    </button>
                    <button class="cw-text-button" type="button" @click="clear">{{ copy.clear_all }}</button>
                </div>

                <div v-if="selected.length" class="cw-bulkbar" aria-live="polite">
                    <input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage" :aria-label="copy.select_page" @change="toggle(rows.map(row => row.id), $event.target.checked)">
                    <strong>{{ copy.selected.replace(':count', number(selected.length)) }}</strong>
                    <button class="cw-btn" type="button" @click="openBulk('update', selected)">{{ labels.update_selected }}</button>
                    <button class="cw-btn" type="button" @click="openBulk('revert', selected)">{{ labels.revert_selected }}</button>
                    <button v-if="allPage && order.length > selected.length" class="cw-text-button" type="button" @click="selected = [...order]">{{ copy.select_matching.replace(':count', number(order.length)) }}</button>
                    <button class="cw-text-button" type="button" @click="clearSelection">{{ copy.clear_selection }}</button>
                </div>

                <div v-if="!rows.length" class="cw-empty"><strong>{{ copy.no_results }}</strong><p>{{ copy.empty_hint }}</p>
                    <button class="cw-btn" type="button" @click="clear">{{ copy.clear_all }}</button>
                </div>

                <div v-else-if="view === 'table'" class="cw-table-wrap" role="region" tabindex="0" :aria-label="labels.title">
                    <table class="cw-table bp-table">
                        <thead><tr>
                            <th v-if="config.canEdit" class="cw-selection"><input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage && rows.some(row => selected.includes(row.id))"
                                :aria-label="copy.select_page" @change="toggle(rows.map(row => row.id), $event.target.checked)"></th>
                            <th v-for="column in columns" :key="column.id" :data-column="column.id"
                                :aria-sort="sort.column === column.id ? (sort.direction === 'asc' ? 'ascending' : 'descending') : undefined">
                                <button v-if="sorts[column.id]" class="cw-head-sort" type="button" @click="sortBy(column.id)">{{ column.label }} <span aria-hidden="true">{{ sort.column === column.id ? (sort.direction === 'asc' ? '↑' : '↓') : '↕' }}</span></button>
                                <template v-else>{{ column.label }}</template>
                            </th>
                        </tr></thead>
                        <tbody>
                            <tr v-for="product in rows" :key="product.id">
                                <td v-if="config.canEdit"><input type="checkbox" :checked="selected.includes(product.id)" :aria-label="labels.select_product.replace(':name', product.name)" @change="toggle([product.id], $event.target.checked)"></td>
                                <td data-column="product"><div class="cw-product-cell">
                                    <div class="cw-thumb">
                                        <img v-if="product.image" :src="product.image" alt="" loading="lazy" @error="$event.target.hidden = true">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                                    </div>
                                    <strong class="cw-product-name" dir="auto">{{ product.name }}</strong>
                                </div></td>
                                <td data-column="identifiers"><div class="cw-identifiers"><bdi>{{ product.sku }}</bdi><small v-if="product.barcode" dir="ltr">{{ product.barcode }}</small></div></td>
                                <td data-column="category">{{ product.category || '—' }}<template v-if="product.subcategory"> › {{ product.subcategory }}</template></td>
                                <td data-column="vendor">{{ product.vendor || '—' }}</td>
                                <td data-column="price"><strong class="cw-price"><bdi>{{ money(product.price) }}</bdi></strong></td>
                                <td v-if="config.showCost" data-column="cost"><bdi>{{ money(product.cost) }}</bdi></td>
                                <td data-column="agreed">
                                    <buyer-price-field v-if="config.canEdit" :product="product" :config="config" :money="money" @saved="saved(product, $event)" />
                                    <strong v-else class="cw-price"><bdi>{{ money(product.agreed) }}</bdi></strong>
                                    <span v-if="product.unused" class="cw-tag cw-rejected bp-tag" :title="labels.unused_hint">{{ labels.unused }}</span>
                                </td>
                                <td data-column="stock"><span :class="['cw-tag', stockTone(product.stock)]">{{ product.stock === null ? copy.unknown_stock : number(product.stock) }}</span></td>
                                <td data-column="added"><time v-if="product.addedAt" :datetime="product.addedAt">{{ date(product.addedAt) }}</time><span v-else class="cw-tag">{{ labels.not_listed }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="cw-grid">
                    <article v-for="product in rows" :key="product.id" class="cw-card">
                        <div class="cw-visual">
                            <input v-if="config.canEdit" type="checkbox" :checked="selected.includes(product.id)" :aria-label="labels.select_product.replace(':name', product.name)" @change="toggle([product.id], $event.target.checked)">
                            <img v-if="product.image" :src="product.image" alt="" loading="lazy" @error="$event.target.hidden = true">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                        </div>
                        <div class="cw-card-body">
                            <strong class="cw-product-name" dir="auto">{{ product.name }}</strong>
                            <div class="cw-card-fields"><bdi>{{ product.sku }}</bdi><span>{{ product.category }}</span><span v-if="product.vendor">{{ product.vendor }}</span></div>
                            <dl class="cw-price-lines">
                                <dt>{{ copy.price }}</dt><dd><bdi>{{ money(product.price) }}</bdi></dd>
                                <template v-if="config.showCost"><dt>{{ copy.cost }}</dt><dd><bdi>{{ money(product.cost) }}</bdi></dd></template>
                                <dt>{{ labels.price }}</dt><dd v-if="!config.canEdit"><bdi>{{ money(product.agreed) }}</bdi></dd>
                            </dl>
                            <buyer-price-field v-if="config.canEdit" :product="product" :config="config" :money="money" @saved="saved(product, $event)" />
                            <span v-if="product.unused" class="cw-tag cw-rejected" :title="labels.unused_hint">{{ labels.unused }}</span>
                        </div>
                    </article>
                </div>

                <footer v-if="rows.length" class="cw-footer">
                    <p>{{ summary }}</p>
                    <div><label>{{ copy.rows_per_page }} <select v-model.number="perPage"><option v-for="size in [25, 50, 100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
                        <div v-if="last > 1" class="cw-pagination">
                            <button class="cw-btn" type="button" :disabled="target === 1" :aria-label="copy.previous" @click="target--">‹</button>
                            <button v-for="item in pageNumbers" :key="item" :class="['cw-btn', { 'cw-primary': item === target }]" type="button"
                                :aria-current="item === target ? 'page' : undefined" @click="target = item">{{ number(item) }}</button>
                            <button class="cw-btn" type="button" :disabled="target === last" :aria-label="copy.next" @click="target++">›</button>
                        </div>
                    </div>
                </footer>
                <bulk-price-dialog v-if="config.canEdit" ref="bulk" :config="config" :number="number" @applied="applied" />
            </template>
        </section>
    `,
};
