import { computed, ref, watch } from 'vue';
import CatalogueMultiSelect from '../product-catalogue/CatalogueMultiSelect.js';
import MarketplaceDetailIcon from './MarketplaceDetailIcon.js';
import MyListBuy from './MyListBuy.js';
import '../product-catalogue/catalogue-workspace.css';
import './my-list.css';

const SORTS = { product: 'name', price: 'price', added: 'addedAt' };

/** A buyer's saved products, laid out like the admin product listing. */
export default {
    components: { CatalogueMultiSelect, MarketplaceDetailIcon, MyListBuy },
    props: ['page', 'myList', 'labels', 'number', 'money', 'locale', 'marketplaceUrl', 'cartQuantities', 'busy', 'addingProduct', 'addedProduct', 'error'],
    emits: ['add', 'remove'],
    setup(props, { emit }) {
        const { copy } = props.page;
        const query = ref('');
        const tab = ref('all');
        const categories = ref([]);
        const brands = ref([]);
        const view = ref('table');
        const sort = ref({ column: 'added', direction: 'desc' });
        const perPage = ref(25);
        const target = ref(1);
        const checked = ref([]);
        const collator = new Intl.Collator(props.locale, { numeric: true, sensitivity: 'base' });
        const dates = new Intl.DateTimeFormat(props.locale, { dateStyle: 'medium' });
        const date = value => dates.format(new Date(value));
        const columns = [
            { id: 'product', label: copy.product }, { id: 'identifiers', label: copy.identifiers },
            { id: 'category', label: copy.category }, { id: 'brand', label: copy.brand },
            { id: 'price', label: copy.price }, { id: 'availability', label: copy.availability },
            { id: 'added', label: props.myList.labels.added_on },
        ];

        const products = computed(() => props.page.rows.filter(product => props.myList.ids.has(product.id)));
        const tabs = computed(() => {
            const inStock = products.value.filter(product => product.inStock).length;
            return [
                { id: 'all', label: copy.all_products, count: products.value.length, tone: 'cw-total' },
                { id: 'stock', label: props.labels.in_stock, count: inStock, tone: 'cw-approved' },
                { id: 'order', label: props.labels.available, count: products.value.length - inStock, tone: '' },
            ];
        });
        const optionsFor = field => [...new Set(products.value.map(product => product[field]).filter(Boolean))]
            .sort(collator.compare).map(name => ({ id: name, name }));
        const categoryOptions = computed(() => optionsFor('category'));
        const brandOptions = computed(() => optionsFor('brand'));
        const chips = computed(() => [
            ...categories.value.map(value => ({ label: copy.category, value, list: categories })),
            ...brands.value.map(value => ({ label: copy.brand, value, list: brands })),
        ]);

        const matches = computed(() => {
            const term = query.value.trim().toLocaleLowerCase();
            const { column, direction } = sort.value;
            const field = SORTS[column];
            const order = direction === 'asc' ? 1 : -1;
            return products.value.filter(product => (tab.value === 'all' || product.inStock === (tab.value === 'stock'))
                && (!categories.value.length || categories.value.includes(product.category))
                && (!brands.value.length || brands.value.includes(product.brand))
                && (!term || [product.name, product.sku, product.barcode, product.category, product.subcategory, product.brand]
                    .some(value => value?.toLocaleLowerCase().includes(term))))
                .sort((a, b) => order * (field === 'price' ? a.price - b.price : collator.compare(a[field], b[field])));
        });
        const last = computed(() => Math.max(1, Math.ceil(matches.value.length / perPage.value)));
        const current = computed(() => Math.min(target.value, last.value));
        const offset = computed(() => (current.value - 1) * perPage.value);
        const rows = computed(() => matches.value.slice(offset.value, offset.value + perPage.value));
        const pageNumbers = computed(() => {
            const first = Math.max(1, Math.min(current.value - 2, last.value - 4));
            return Array.from({ length: Math.min(last.value, 5) }, (_, index) => first + index);
        });
        const summary = computed(() => copy.results.replace(':first', props.number(offset.value + 1))
            .replace(':last', props.number(offset.value + rows.value.length)).replace(':total', props.number(matches.value.length)));
        const selected = computed(() => checked.value.filter(id => props.myList.ids.has(id)));
        const allPage = computed(() => rows.value.length > 0 && rows.value.every(row => selected.value.includes(row.id)));

        watch([query, tab, categories, brands, perPage], () => {
            target.value = 1;
            checked.value = [];
        });

        function sortBy(column) {
            const ascending = sort.value.column === column && sort.value.direction === 'asc';
            sort.value = { column, direction: ascending ? 'desc' : 'asc' };
        }

        function togglePage(on) {
            const ids = rows.value.map(row => row.id);
            checked.value = on ? [...new Set([...selected.value, ...ids])] : selected.value.filter(id => !ids.includes(id));
        }

        function removeChip(chip) {
            chip.list.value = chip.list.value.filter(value => value !== chip.value);
        }

        function clear() {
            query.value = '';
            tab.value = 'all';
            categories.value = [];
            brands.value = [];
        }

        const buyProps = product => ({
            product, labels: props.labels, inCart: props.cartQuantities.get(product.id) || 0, busy: props.busy,
            adding: props.addingProduct === product.id, added: props.addedProduct === product.id,
        });
        const add = (...details) => emit('add', ...details);

        return {
            copy, query, tab, tabs, categories, brands, categoryOptions, brandOptions, chips, view, sort, sorts: SORTS, columns,
            perPage, target, current, last, pageNumbers, summary, products, matches, rows, checked, selected, allPage,
            date, sortBy, togglePage, removeChip, clear, buyProps, add,
        };
    },
    template: `
        <section class="cw">
            <header class="cw-heading">
                <h2>{{ myList.labels.title }}</h2>
                <a class="cw-btn cw-primary" :href="marketplaceUrl">{{ myList.labels.browse }}</a>
            </header>

            <p v-if="error" class="cw-error" role="alert">{{ error }}</p>
            <div v-if="!products.length" class="cw-empty"><strong>{{ myList.labels.empty }}</strong></div>
            <template v-else>
                <nav class="cw-tabs" :aria-label="copy.availability">
                    <button v-for="item in tabs" :key="item.id" type="button" :aria-pressed="tab === item.id" @click="tab = item.id">
                        {{ item.label }} <span :class="['cw-count', item.tone]">{{ number(item.count) }}</span>
                    </button>
                </nav>

                <div class="cw-toolbar">
                    <label class="cw-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                        <input v-model="query" type="search" :placeholder="copy.search" :aria-label="copy.search" maxlength="160">
                    </label>
                    <div class="cw-quick-filters">
                        <catalogue-multi-select v-if="categoryOptions.length" v-model="categories" :options="categoryOptions" :label="copy.category" :copy="copy" />
                        <catalogue-multi-select v-if="brandOptions.length" v-model="brands" :options="brandOptions" :label="copy.brand" :copy="copy" />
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
                    <input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage" :aria-label="copy.select_page" @change="togglePage($event.target.checked)">
                    <strong>{{ copy.selected.replace(':count', number(selected.length)) }}</strong>
                    <button class="cw-btn cw-danger" type="button" @click="$emit('remove', selected)">{{ myList.labels.remove }}</button>
                    <button class="cw-text-button" type="button" @click="checked = []">{{ copy.clear_selection }}</button>
                </div>

                <div v-if="!rows.length" class="cw-empty"><strong>{{ copy.no_results }}</strong><p>{{ copy.empty_hint }}</p>
                    <button class="cw-btn" type="button" @click="clear">{{ copy.clear_all }}</button>
                </div>

                <div v-else-if="view === 'table'" class="cw-table-wrap" role="region" tabindex="0" :aria-label="myList.labels.title">
                    <table class="cw-table">
                        <thead><tr>
                            <th class="cw-selection"><input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage && rows.some(row => selected.includes(row.id))"
                                :aria-label="copy.select_page" @change="togglePage($event.target.checked)"></th>
                            <th v-for="column in columns" :key="column.id" :data-column="column.id"
                                :aria-sort="sort.column === column.id ? (sort.direction === 'asc' ? 'ascending' : 'descending') : undefined">
                                <button v-if="sorts[column.id]" class="cw-head-sort" type="button" @click="sortBy(column.id)">{{ column.label }} <span aria-hidden="true">{{ sort.column === column.id ? (sort.direction === 'asc' ? '↑' : '↓') : '↕' }}</span></button>
                                <template v-else>{{ column.label }}</template>
                            </th>
                            <th>{{ copy.actions }}</th>
                        </tr></thead>
                        <tbody>
                            <tr v-for="product in rows" :key="product.id">
                                <td><input v-model="checked" type="checkbox" :value="product.id" :aria-label="labels.cart_select_item.replace('{product}', product.name)"></td>
                                <td data-column="product"><div class="cw-product-cell">
                                    <div class="cw-thumb">
                                        <img v-if="product.image" :src="product.image" alt="" loading="lazy" @error="$event.target.hidden = true">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                                    </div>
                                    <a class="cw-text-button cw-product-name" :href="product.url" dir="auto">{{ product.name }}</a>
                                </div></td>
                                <td data-column="identifiers"><div class="cw-identifiers"><bdi>{{ product.sku }}</bdi><small v-if="product.barcode" dir="ltr">{{ product.barcode }}</small></div></td>
                                <td data-column="category">{{ product.category || '—' }}<template v-if="product.subcategory"> › {{ product.subcategory }}</template></td>
                                <td data-column="brand">{{ product.brand || '—' }}</td>
                                <td data-column="price"><strong class="cw-price"><bdi>{{ money(product.price) }}</bdi></strong>
                                    <del v-if="product.basePrice > product.price" class="ml-old-price"><bdi>{{ money(product.basePrice) }}</bdi></del></td>
                                <td data-column="availability"><span :class="['cw-tag', { 'cw-approved': product.inStock }]">{{ product.inStock ? labels.in_stock : labels.available }}</span></td>
                                <td data-column="added"><time :datetime="product.addedAt">{{ date(product.addedAt) }}</time></td>
                                <td><div class="cw-row-actions">
                                    <my-list-buy v-if="product.add" v-bind="buyProps(product)" @add="add" />
                                    <button type="button" class="cw-action-icon" :disabled="myList.busy.has(product.id)" :title="myList.labels.remove"
                                        :aria-label="myList.labels.remove + ' ' + product.name" @click="$emit('remove', [product.id])"><marketplace-detail-icon name="trash" /></button>
                                </div></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="cw-grid ml-grid">
                    <article v-for="product in rows" :key="product.id" class="cw-card">
                        <div class="cw-visual">
                            <img v-if="product.image" :src="product.image" alt="" loading="lazy" @error="$event.target.hidden = true">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                            <input v-model="checked" type="checkbox" :value="product.id" :aria-label="labels.cart_select_item.replace('{product}', product.name)">
                            <button type="button" class="cw-action-icon" :disabled="myList.busy.has(product.id)" :title="myList.labels.remove"
                                :aria-label="myList.labels.remove + ' ' + product.name" @click="$emit('remove', [product.id])"><marketplace-detail-icon name="trash" /></button>
                        </div>
                        <div class="cw-card-body">
                            <a class="cw-text-button cw-product-name" :href="product.url" dir="auto">{{ product.name }}</a>
                            <div class="cw-card-fields"><bdi>{{ product.sku }}</bdi><span>{{ product.category }}</span><span v-if="product.brand">{{ product.brand }}</span></div>
                            <div class="cw-card-bottom">
                                <strong class="cw-price"><bdi>{{ money(product.price) }}</bdi></strong>
                                <del v-if="product.basePrice > product.price" class="ml-old-price"><bdi>{{ money(product.basePrice) }}</bdi></del>
                                <span :class="['cw-tag', { 'cw-approved': product.inStock }]">{{ product.inStock ? labels.in_stock : labels.available }}</span>
                            </div>
                            <my-list-buy v-if="product.add" v-bind="buyProps(product)" @add="add" />
                        </div>
                    </article>
                </div>

                <footer v-if="rows.length" class="cw-footer">
                    <p>{{ summary }}</p>
                    <div><label>{{ copy.rows_per_page }} <select v-model.number="perPage"><option v-for="size in [25, 50, 100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
                        <div class="cw-pagination" role="group" :aria-label="labels.pagination">
                            <button class="cw-btn" type="button" :disabled="current === 1" :aria-label="copy.previous" @click="target = current - 1">‹</button>
                            <button v-for="item in pageNumbers" :key="item" :class="['cw-btn', { 'cw-primary': item === current }]" type="button"
                                :aria-current="item === current ? 'page' : undefined" @click="target = item">{{ number(item) }}</button>
                            <button class="cw-btn" type="button" :disabled="current === last" :aria-label="copy.next" @click="target = current + 1">›</button>
                        </div>
                    </div>
                </footer>
            </template>
        </section>
    `,
};
