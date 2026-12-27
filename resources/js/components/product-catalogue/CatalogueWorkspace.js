import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { requestCatalog } from '../catalog/api.js';
import CatalogueImports from './CatalogueImports.js';
import CatalogueMultiSelect from './CatalogueMultiSelect.js';
import CatalogueProductCell from './CatalogueProductCell.js';
import './catalogue-workspace.css';

const DEFAULT_COLUMNS = ['product', 'identifiers', 'category', 'vendor', 'price', 'stock', 'status', 'updated'];
const EXTRA_COLUMNS = ['brand', 'unit', 'cost', 'type'];
const SORTS = { product: 'name', price: 'price', stock: 'stock', status: 'approval_status', updated: 'updated_at' };
const SECTIONS = ['basic', 'pricing', 'inventory', 'vendor', 'features', 'date_status', 'quality'];
const LOOKUPS = { vendor_ids: 'vendors', category_ids: 'categories', subcategory_ids: 'subcategories', brand_ids: 'brands', unit_ids: 'units' };
const DEFAULT_DISPLAY = { view: 'table', columns: DEFAULT_COLUMNS, density: 'compact', gridDensity: 'comfortable', perPage: 25, sort: 'id', direction: 'desc', summaries: true };
const clone = value => JSON.parse(JSON.stringify(value));
const present = value => Array.isArray(value) ? value.length > 0 : value !== null && value !== '' && value !== undefined;

function urlWith(base, params) {
    const url = new URL(base, window.location.origin);
    for (const [field, value] of Object.entries(params)) {
        if (!present(value)) continue;
        if (Array.isArray(value)) value.forEach(item => url.searchParams.append(field + '[]', item));
        else url.searchParams.set(field, value);
    }
    return url;
}

export default {
    components: { CatalogueImports, CatalogueMultiSelect, CatalogueProductCell },
    props: ['config'],
    setup({ config }) {
        const { labels, urls, permissions, locale, vendor, lowStock } = config;
        const copy = labels.workspace;
        const baseColumns = [...DEFAULT_COLUMNS, ...EXTRA_COLUMNS].filter(field => !(field === 'cost' && !permissions.see_cost) && !(field === 'vendor' && vendor));
        const sanitizeDisplay = display => {
            const settings = { ...DEFAULT_DISPLAY, ...display };
            settings.columns = ['product', ...settings.columns.filter(column => baseColumns.includes(column) && column !== 'product')];
            return settings;
        };
        const scrubFilters = filters => Object.fromEntries(Object.entries(filters ?? {}).filter(([field, value]) =>
            present(value) && !(!permissions.see_cost && /^(cost|margin)_/.test(field)) && !(vendor && /^vendor_ids?$/.test(field))));
        const storedDisplay = ref(sanitizeDisplay(config.preferences?.display));
        const savedViews = ref(config.preferences?.views ?? []);
        const defaultView = ref(config.preferences?.defaultView ?? null);
        const headerSearch = vendor ? new URLSearchParams(window.location.search).get('q') : null;
        const startingView = headerSearch === null ? savedViews.value.find(view => view.id === defaultView.value) : null;
        const display = ref(sanitizeDisplay(startingView?.display ?? storedDisplay.value));
        const preferencesDraft = ref(clone(display.value));
        const preferenceOrder = computed(() => [...preferencesDraft.value.columns, ...baseColumns.filter(column => !preferencesDraft.value.columns.includes(column))]);
        const activeView = ref(startingView?.id ?? null);
        const initialFilters = scrubFilters(startingView?.filters);
        const { q: startingQuery, ...rest } = initialFilters;
        const filters = ref(rest);
        const filterDraft = ref(clone(filters.value));
        const query = ref(headerSearch ?? startingQuery ?? '');
        const panel = ref('');
        const section = ref('basic');
        const options = ref(null);
        const rows = ref([]);
        const counts = ref({});
        const page = ref(1);
        const last = ref(1);
        const total = ref(0);
        const first = ref(0);
        const end = ref(0);
        const loading = ref(true);
        const error = ref('');
        const dialogError = ref('');
        const busy = ref(false);
        const selected = ref([]);
        const allMatching = ref(false);
        const expanded = ref([]);
        const currentProduct = ref(null);
        const activityRows = ref([]);
        const activityPage = ref(0);
        const activityLast = ref(0);
        const activityLoading = ref(false);
        const importMode = ref('new');
        const importRun = ref(0);
        const importBusy = ref(false);
        const guardImport = event => { if (importBusy.value) event.preventDefault(); };
        const importDialog = ref(null);
        const importMenu = ref(null);
        const settingsDialog = ref(null);
        const viewsDialog = ref(null);
        const previewDialog = ref(null);
        const activityDialog = ref(null);
        const bulkDialog = ref(null);
        const menuDialog = ref(null);
        const menuProduct = ref(null);
        const viewName = ref('');
        const renameId = ref(null);
        const bulkAction = ref('');
        const bulkValue = ref('');
        const bulkReason = ref('');
        let timer;
        let pending;
        let optionRequest;
        let viewSequence = 0;
        const api = (url, settings = {}) => requestCatalog(url, { csrfToken: config.csrf, ...settings });
        const message = exception => Object.values(exception.errors || {}).flat()[0] || labels.failed;
        const quantity = new Intl.NumberFormat(locale);
        const currency = new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const timestamp = new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' });
        const number = value => quantity.format(value ?? 0);
        const money = value => present(value) ? currency.format(Number(value)) : '—';
        const date = value => value ? timestamp.format(new Date(value)) : '—';
        const image = product => product.thumbnail_url ?? (product.gallery_ids?.[0] ? `${urls.index}/${product.id}/images/${product.gallery_ids[0]}` : product.legacy_image);
        const editUrl = product => urls.edit.replace('__ID__', product.id);
        const duplicateUrl = product => urls.create + '?duplicate=' + product.id;
        const columns = computed(() => display.value.columns.filter(column => baseColumns.includes(column)));
        const tabKeys = ['total', 'approved', 'pending', 'rejected', 'draft', 'out_of_stock', 'changes_requested', 'suspended', 'inactive'];
        const tabs = computed(() => tabKeys.filter((key, index) => index < 6 || counts.value[key] || filters.value.status === key));
        const activeTab = computed(() => filters.value.stock_state === 'out' ? 'out_of_stock' : filters.value.status || 'total');
        const tabName = key => key === 'total' ? copy.all_products : key === 'out_of_stock' ? copy.out : labels.statuses[key];
        const stockStates = computed(() => ['in', 'low', 'out'].map(key => ({ id: key, name: copy[key] })));
        const statuses = computed(() => Object.keys(labels.statuses).filter(key => key !== 'active').map(key => ({ id: key, name: labels.statuses[key] })));
        const displaySorts = ['id', 'name', 'price', 'stock', 'approval_status', 'updated_at'];
        const sortName = sort => ({ id: copy.newest, name: copy.product, price: copy.price, stock: copy.stock, approval_status: copy.status, updated_at: copy.updated })[sort];
        const activeImport = computed(() => ({ ...config.imports, mode: importMode.value }));
        const criteria = computed(() => scrubFilters({ ...filters.value, q: query.value.trim() }));
        const allPage = computed(() => rows.value.length > 0 && (allMatching.value || rows.value.every(row => selected.value.includes(row.id))));
        const selectionCount = computed(() => allMatching.value ? total.value : selected.value.length);
        const pageNumbers = computed(() => {
            const first = Math.max(1, Math.min(page.value - 2, last.value - 4));
            return Array.from({ length: Math.min(last.value, 5) }, (_, offset) => first + offset);
        });
        const statusActions = computed(() => [
            ...(permissions.publish ? ['publish', 'unpublish'] : []),
            ...(permissions.suspend ? ['suspend', 'deactivate', 'reactivate'] : []),
        ]);
        const bulkActions = computed(() => [
            ...['approved', 'rejected', 'changes_requested'].filter(action => permissions[action]),
            ...statusActions.value,
            ...(permissions.bulk_edit ? [...(permissions.price ? ['price'] : []), ...(permissions.stock ? ['stock'] : []), 'category', 'brand'] : []),
        ]);
        const actionName = action => ({ approved: copy.approve, rejected: copy.reject, changes_requested: copy.request_changes,
            price: copy.update_price, stock: copy.update_stock, category: copy.assign_category, brand: copy.assign_brand })[action] ?? copy[action];
        const bulkField = computed(() => ({ price: 'price', stock: 'stock_quantity', category: 'primary_category_id', brand: 'brand_id' })[bulkAction.value]);
        const needsReason = computed(() => ['rejected', 'changes_requested'].includes(bulkAction.value));

        const lookup = field => ({
            vendor_ids: options.value?.vendors, category_ids: options.value?.categories.filter(item => !item.parent_id),
            subcategory_ids: options.value?.categories.filter(item => item.parent_id && (!filterDraft.value.category_ids?.length || filterDraft.value.category_ids.includes(item.parent_id))),
            brand_ids: options.value?.brands, unit_ids: options.value?.units,
        })[field] ?? [];
        function fieldName(field) {
            return ({ vendor_ids: copy.vendor, category_ids: copy.category, subcategory_ids: labels.fields.subcategory_id,
                brand_ids: copy.brand, unit_ids: copy.unit, q: copy.product_name, name: copy.product_name, sku: labels.fields.sku,
                vendor_sku: labels.fields.vendor_sku, barcode: labels.fields.barcode, stock_state: copy.stock_state,
                available: copy.availability, published: copy.publication })[field] ?? copy[field] ?? field;
        }
        function chipValue(field, value) {
            if (LOOKUPS[field]) return value.map(id => lookup(field).find(option => option.id === id)?.name ?? id).join(', ');
            if (field === 'status') return labels.statuses[value];
            if (field === 'published') return value === '1' ? copy.published : copy.unpublished;
            if (field === 'available') return value === '1' ? copy.available : copy.unavailable;
            if (['type', 'stock_state', 'quality'].includes(field)) return copy[value];
            return value;
        }
        const chips = computed(() => Object.entries(criteria.value).map(([field, value]) => ({ field, label: fieldName(field), value: chipValue(field, value) })));

        async function loadOptions() {
            if (options.value) return;
            optionRequest ??= api(urls.filterOptions).then(result => { options.value = result; })
                .catch(exception => { error.value = message(exception); }).finally(() => { optionRequest = null; });
            await optionRequest;
        }
        function clearSelection() {
            selected.value = [];
            allMatching.value = false;
        }
        async function load(target = 1) {
            clearTimeout(timer);
            pending?.abort();
            const request = new AbortController();
            pending = request;
            loading.value = true;
            error.value = '';
            try {
                const result = await api(urlWith(urls.index, { ...criteria.value, page: target, per_page: display.value.perPage,
                    sort: display.value.sort, direction: display.value.direction }), { signal: request.signal });
                if (request.signal.aborted) return;
                if (target > result.last_page) return load(result.last_page);
                rows.value = result.data;
                counts.value = result.counts;
                total.value = result.total;
                page.value = result.current_page;
                last.value = result.last_page;
                first.value = result.from ?? 0;
                end.value = result.to ?? 0;
            } catch (exception) {
                if (!request.signal.aborted) error.value = message(exception);
            } finally {
                if (!request.signal.aborted) loading.value = false;
            }
        }
        function changeFilters(next) {
            filters.value = scrubFilters(next);
            filterDraft.value = clone(filters.value);
            clearSelection();
            load();
        }
        function openPanel(name, tab = name) {
            if (panel.value === name && section.value === tab) {
                panel.value = '';
                return;
            }
            panel.value = name;
            section.value = tab;
            filterDraft.value = clone(filters.value);
            loadOptions();
        }
        function applyFilters() {
            changeFilters(filterDraft.value);
            panel.value = '';
        }
        function clearFilters() {
            query.value = '';
            changeFilters({});
        }
        function removeChip(field) {
            if (field === 'q') {
                query.value = '';
                return;
            }
            const next = { ...filters.value };
            delete next[field];
            changeFilters(next);
        }
        function activateTab(key) {
            const next = { ...filters.value };
            delete next.status;
            delete next.stock_state;
            if (key === 'out_of_stock') next.stock_state = 'out';
            else if (key !== 'total') next.status = key;
            changeFilters(next);
        }
        function sortBy(column) {
            const sort = SORTS[column];
            if (!sort) return;
            display.value.direction = display.value.sort === sort && display.value.direction === 'asc' ? 'desc' : 'asc';
            display.value.sort = sort;
            load();
        }
        function setPageSize(size) {
            display.value.perPage = Number(size);
            load();
        }
        function togglePage(checked) {
            if (allMatching.value) clearSelection();
            const ids = new Set(selected.value);
            for (const row of rows.value) checked ? ids.add(row.id) : ids.delete(row.id);
            selected.value = [...ids];
        }
        function toggleProduct(id, checked) {
            if (allMatching.value) {
                allMatching.value = false;
                selected.value = rows.value.map(row => row.id);
            }
            selected.value = checked ? [...new Set([...selected.value, id])] : selected.value.filter(value => value !== id);
        }
        function selectMatching() {
            allMatching.value = true;
            selected.value = [];
        }
        function toggleVariants(id) {
            expanded.value = expanded.value.includes(id) ? expanded.value.filter(value => value !== id) : [...expanded.value, id];
        }
        function openImport(mode) {
            importMode.value = mode;
            importDialog.value.showModal();
        }
        function preview(product) {
            currentProduct.value = product;
            previewDialog.value.showModal();
        }
        async function activity(product, target = 1) {
            if (activityLoading.value) return;
            if (target === 1) {
                currentProduct.value = product;
                activityRows.value = [];
                dialogError.value = '';
                activityDialog.value.showModal();
            }
            activityLoading.value = true;
            try {
                const result = await api(urlWith(`${urls.index}/${product.id}/activity`, { page: target }));
                activityRows.value = target === 1 ? result.data : [...activityRows.value, ...result.data];
                activityPage.value = result.current_page;
                activityLast.value = result.last_page;
            } catch (exception) {
                dialogError.value = message(exception);
            } finally {
                activityLoading.value = false;
            }
        }
        function openBulk(action = '') {
            bulkAction.value = action;
            bulkValue.value = '';
            bulkReason.value = '';
            dialogError.value = '';
            if (!bulkDialog.value.open) bulkDialog.value.showModal();
            if (['category', 'brand'].includes(action)) loadOptions();
        }
        async function commitBulk() {
            if (busy.value || !selectionCount.value) return;
            const limit = bulkAction.value === 'delete' ? 100 : 50;
            if (selectionCount.value > limit) {
                dialogError.value = copy.bulk_limit.replace(':max', number(limit));
                return;
            }
            busy.value = true;
            dialogError.value = '';
            try {
                const selection = allMatching.value ? { matching: criteria.value } : { ids: selected.value };
                if (bulkAction.value === 'delete') {
                    await api(urls.bulkDelete, { method: 'DELETE', body: selection });
                } else {
                    await api(urls.bulk, { method: 'PATCH', body: { ...selection, action: bulkAction.value, reason: bulkReason.value,
                        ...(bulkField.value ? { [bulkField.value]: bulkValue.value === '' ? null : bulkValue.value } : {}) } });
                }
                bulkDialog.value.close();
                clearSelection();
                document.dispatchEvent(new CustomEvent('success-toast', { detail: labels.saved }));
                await load(page.value);
            } catch (exception) {
                dialogError.value = message(exception);
            } finally {
                busy.value = false;
            }
        }
        function exportUrl(selection = false) {
            return urlWith(urls.export, selection && !allMatching.value ? { ids: selected.value } : criteria.value);
        }
        function openSettings() {
            preferencesDraft.value = clone(display.value);
            dialogError.value = '';
            settingsDialog.value.showModal();
        }
        async function persist(nextDisplay, views, defaultId) {
            dialogError.value = '';
            busy.value = true;
            try {
                await api(urls.preferences, { method: 'PUT', body: { display: nextDisplay, views, defaultView: defaultId } });
                storedDisplay.value = nextDisplay;
                savedViews.value = views;
                defaultView.value = defaultId;
                return true;
            } catch (exception) {
                dialogError.value = message(exception);
                return false;
            } finally {
                busy.value = false;
            }
        }
        function setColumn(field, shown) {
            const current = preferencesDraft.value.columns;
            preferencesDraft.value.columns = shown ? [...current, field] : current.filter(value => value !== field);
        }
        function moveColumn(field, offset) {
            const list = [...preferencesDraft.value.columns];
            const index = list.indexOf(field);
            const destination = index + offset;
            if (index < 1 || destination < 1 || destination >= list.length) return;
            list.splice(index, 1);
            list.splice(destination, 0, field);
            preferencesDraft.value.columns = list;
        }
        async function savePreferences() {
            const next = sanitizeDisplay(preferencesDraft.value);
            if (await persist(next, savedViews.value, defaultView.value)) {
                display.value = next;
                settingsDialog.value.close();
                load();
            }
        }
        function resetPreferences() {
            preferencesDraft.value = sanitizeDisplay(DEFAULT_DISPLAY);
        }
        function openViews() {
            viewName.value = '';
            renameId.value = null;
            dialogError.value = '';
            viewsDialog.value.showModal();
        }
        async function saveView() {
            const name = viewName.value.trim();
            if (!name) return;
            const id = renameId.value ?? `view-${Date.now()}-${++viewSequence}`;
            const list = renameId.value ? savedViews.value.map(view => view.id === id ? { ...view, name } : view)
                : [...savedViews.value, { id, name, filters: clone(criteria.value), display: clone(display.value) }];
            if (await persist(storedDisplay.value, list, defaultView.value)) {
                viewName.value = '';
                renameId.value = null;
            }
        }
        function applyView(view) {
            const { q, ...next } = scrubFilters(view.filters);
            query.value = q ?? '';
            display.value = sanitizeDisplay(view.display);
            activeView.value = view.id;
            changeFilters(next);
            if (Object.keys(next).some(field => LOOKUPS[field])) loadOptions();
            viewsDialog.value.close();
        }
        function beginRename(view) {
            renameId.value = view.id;
            viewName.value = view.name;
        }
        async function updateView(view) {
            const list = savedViews.value.map(item => item.id === view.id ? { ...item, filters: clone(criteria.value), display: clone(display.value) } : item);
            await persist(storedDisplay.value, list, defaultView.value);
        }
        async function deleteView(view) {
            if (!window.confirm(copy.delete_view + ' · ' + view.name + '?')) return;
            if (await persist(storedDisplay.value, savedViews.value.filter(item => item.id !== view.id), defaultView.value === view.id ? null : defaultView.value)) {
                if (activeView.value === view.id) activeView.value = null;
            }
        }
        function setDefault(view) {
            return persist(storedDisplay.value, savedViews.value, defaultView.value === view.id ? null : view.id);
        }
        function openMenu(product) {
            menuProduct.value = product;
            menuDialog.value.showModal();
        }
        function fromMenu(action) {
            const product = menuProduct.value;
            menuDialog.value.close();
            action(product);
        }
        function formatAudit(record) {
            const field = labels.fields[record.field] ?? copy[record.field] ?? record.field;
            const render = value => value === null ? '—' : ['price', 'vendor_cost'].includes(record.field) ? money(Number(value) / 100)
                : typeof value === 'object' ? JSON.stringify(value) : (labels.statuses[value] ?? value);
            return `${field} · ${render(record.old_value)} → ${render(record.new_value)}`;
        }
        watch(query, () => {
            clearSelection();
            clearTimeout(timer);
            pending?.abort();
            timer = setTimeout(() => load(), 250);
        }, { flush: 'sync' });
        function dismissImportMenu(event) {
            const menu = importMenu.value;
            if (menu?.open && !menu.contains(event.target)) menu.open = false;
        }
        function closeImportMenuFromKeyboard() {
            const menu = importMenu.value;
            if (!menu?.open) return;
            menu.open = false;
            menu.querySelector('summary')?.focus();
        }
        onMounted(() => {
            document.addEventListener('pointerdown', dismissImportMenu, true);
            load();
            if (Object.keys(filters.value).some(field => LOOKUPS[field])) loadOptions();
        });
        onBeforeUnmount(() => {
            document.removeEventListener('pointerdown', dismissImportMenu, true);
            clearTimeout(timer);
            pending?.abort();
        });

        return {
            labels, urls, permissions, vendor, copy, lowStock, filters, filterDraft, criteria, query, panel, section, options, rows, counts,
            page, last, first, end, total, loading, error, dialogError, busy, columns, display, displaySorts, sortName, sortColumns: SORTS,
            tabs, activeTab, tabName, stockStates, statuses, chips, sections: SECTIONS, lookupFields: LOOKUPS, fieldName, lookup,
            number, money, date, image, editUrl, duplicateUrl, load, loadOptions, openPanel, applyFilters, clearFilters, removeChip,
            activateTab, sortBy, setPageSize, allMatching, allPage, selected, selectionCount, pageNumbers, clearSelection, togglePage,
            toggleProduct, selectMatching, expanded, toggleVariants, importDialog, importMenu, closeImportMenuFromKeyboard, importMode, importRun, importBusy, guardImport, activeImport, openImport, previewDialog,
            activityDialog, currentProduct, preview, activity, activityRows, activityPage, activityLast, activityLoading, formatAudit,
            bulkDialog, bulkAction, bulkValue, bulkReason, bulkActions, statusActions, bulkField, needsReason, actionName, openBulk, commitBulk, exportUrl,
            settingsDialog, preferencesDraft, preferenceOrder, openSettings, setColumn, moveColumn, savePreferences, resetPreferences,
            viewsDialog, savedViews, defaultView, activeView, viewName, renameId, openViews, saveView, applyView, beginRename,
            updateView, deleteView, setDefault, menuDialog, menuProduct, openMenu, fromMenu,
        };
    },
    template: `
      <section class="cw" :class="['cw-table-'+display.density,'cw-grid-'+display.gridDensity]">
        <header class="cw-heading">
            <div>
                <nav class="cw-breadcrumb" :aria-label="labels.catalogue_label"><span>{{ labels.catalogue_label }}</span><span aria-hidden="true">›</span><span>{{ copy.all_products }}</span></nav>
                <h2>{{ copy.title }}</h2><p>{{ copy.intro }}</p>
            </div>
            <div class="cw-header-actions">
                <details ref="importMenu" class="cw-dropdown" @keydown.esc.stop="closeImportMenuFromKeyboard">
                    <summary>↥ {{ copy.import_export }} <span aria-hidden="true">⌄</span></summary>
                    <div class="cw-menu">
                        <button v-if="permissions.import_new" type="button" @click="$event.target.closest('details').open=false; openImport('new')">{{ labels.import_new }}</button>
                        <button v-if="permissions.import_bulk" type="button" @click="$event.target.closest('details').open=false; openImport('bulk')">{{ labels.import_bulk }}</button>
                        <button v-if="permissions.import_history" type="button" @click="$event.target.closest('details').open=false; openImport('history')">{{ copy.import_history }}</button>
                        <a :href="exportUrl()" @click="$event.target.closest('details').open=false">{{ copy.export }}</a>
                    </div>
                </details>
                <button v-if="bulkActions.length" class="cw-btn" type="button" :disabled="!selectionCount" :title="!selectionCount?copy.select_first:undefined" @click="openBulk()">▤ {{ copy.bulk_actions }} <span aria-hidden="true">⌄</span></button>
                <a v-if="permissions.create" class="cw-btn cw-primary" :href="urls.create"><span aria-hidden="true">＋</span> {{ labels.create }}</a>
            </div>
        </header>

        <nav class="cw-tabs" :aria-label="copy.status">
            <button v-for="key in tabs" :key="key" type="button" :aria-pressed="activeTab===key" @click="activateTab(key)">
                {{ tabName(key) }}
                <span v-if="display.summaries" :class="['cw-count','cw-'+key]">{{ loading && !Object.hasOwn(counts,'total') ? '—' : number(counts[key] ?? 0) }}</span>
            </button>
        </nav>

        <div class="cw-toolbar">
            <label class="cw-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                <input v-model="query" type="search" :placeholder="copy.search" :aria-label="copy.search" maxlength="160">
            </label>
            <div class="cw-quick-filters">
                <button v-for="[key,label,area] in [
                    ...(!vendor?[['vendor',copy.vendor,'vendor']]:[]), ['category',copy.category,'basic'],
                    ['brand',copy.brand,'basic'], ['status',copy.status,'date_status'], ['availability',copy.availability,'inventory'],
                    ['price',copy.price.replace(/ \(.*\)$/, ''),'pricing'],
                ]" :key="key" type="button" class="cw-btn" :aria-expanded="panel===key" aria-controls="catalogue-inline-filters" @click="openPanel(key,area)">{{ label }} <span aria-hidden="true">⌄</span></button>
                <button type="button" class="cw-btn" :aria-expanded="panel==='more'" aria-controls="catalogue-inline-filters" @click="openPanel('more','basic')">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h7m4 0h7M3 12h12m4 0h2M3 18h3m4 0h11M10 4v4m5 2v4m-9 2v4"/></svg>
                    {{ copy.more_filters }}<span v-if="chips.length" class="cw-count">{{ chips.length }}</span>
                </button>
            </div>
            <div class="cw-view-tools">
                <button class="cw-btn cw-icon" type="button" :aria-label="copy.table" :title="copy.table" :aria-pressed="display.view==='table'" @click="display.view='table'"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5h13M8 12h13M8 19h13M3 5h1m-1 7h1m-1 7h1"/></svg></button>
                <button class="cw-btn cw-icon" type="button" :aria-label="copy.grid" :title="copy.grid" :aria-pressed="display.view==='grid'" @click="display.view='grid'"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></button>
                <button class="cw-btn cw-icon" type="button" :aria-label="copy.show_settings" :title="copy.settings" @click="openSettings"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 3h4l1 3 3 1 3 1v4l-2 2v2l-1 3-4 2-2-2h-2l-3 1-3-3 1-3-2-2V8l3-1 2-1z"/><circle cx="12" cy="12" r="3"/></svg></button>
                <button class="cw-btn cw-views" type="button" @click="openViews">{{ copy.saved_views }}</button>
            </div>
        </div>

        <form v-if="panel" id="catalogue-inline-filters" class="cw-filter-panel" @submit.prevent="applyFilters">
            <nav v-if="panel==='more'" class="cw-filter-tabs" :aria-label="copy.more_filters">
                <button v-for="area in sections.filter(item=>!vendor || item!=='vendor')" :key="area" class="cw-btn" :aria-pressed="section===area" type="button" @click="section=area">{{ copy[area] }}</button>
            </nav>
            <div class="cw-filter-grid">
                <template v-if="section==='basic'">
                    <label v-for="field in ['name','sku','vendor_sku','barcode'].filter(()=>panel==='more')" :key="field">{{ fieldName(field) }}<input v-model="filterDraft[field]" maxlength="160"></label>
                    <CatalogueMultiSelect v-for="field in (panel==='category'?['category_ids','subcategory_ids']:panel==='brand'?['brand_ids']:['category_ids','subcategory_ids','brand_ids'])"
                        :key="field" v-model="filterDraft[field]" :options="lookup(field)" :label="fieldName(field)" :copy="copy" @open="loadOptions" />
                    <label v-if="panel==='more'">{{ copy.type }}<select v-model="filterDraft.type"><option value="">{{ labels.all }}</option><option value="simple">{{ copy.simple }}</option><option value="variants">{{ copy.variants }}</option></select></label>
                </template>
                <template v-if="section==='pricing'">
                    <label v-for="field in ['price_min','price_max',...(panel==='more'?(permissions.see_cost?['cost_min','cost_max','margin_min','margin_max','vat']:['vat']):[])]"
                        :key="field">{{ copy[field] }}<input v-model="filterDraft[field]" inputmode="decimal" dir="ltr"></label>
                </template>
                <template v-if="section==='inventory'">
                    <label>{{ copy.stock_state }}<select v-model="filterDraft.stock_state"><option value="">{{ labels.all }}</option><option v-for="item in stockStates" :key="item.id" :value="item.id">{{ item.name }}</option></select></label>
                    <label>{{ copy.availability }}<select v-model="filterDraft.available"><option value="">{{ labels.all }}</option><option value="1">{{ copy.available }}</option><option value="0">{{ copy.unavailable }}</option></select></label>
                    <label v-if="panel==='more'" v-for="field in ['stock_min','stock_max']" :key="field">{{ copy[field] }}<input v-model="filterDraft[field]" inputmode="numeric" dir="ltr"></label>
                </template>
                <CatalogueMultiSelect v-if="section==='vendor'" v-model="filterDraft.vendor_ids" :options="lookup('vendor_ids')" :label="copy.vendor" :copy="copy" @open="loadOptions" />
                <template v-if="section==='features'">
                    <CatalogueMultiSelect v-model="filterDraft.unit_ids" :options="lookup('unit_ids')" :label="copy.unit" :copy="copy" @open="loadOptions" />
                    <label>{{ copy.attribute }}<input v-model="filterDraft.attribute" maxlength="160"></label>
                </template>
                <template v-if="section==='date_status'">
                    <label>{{ copy.status }}<select v-model="filterDraft.status"><option value="">{{ labels.all }}</option><option v-for="item in statuses" :key="item.id" :value="item.id">{{ item.name }}</option></select></label>
                    <label>{{ copy.publication }}<select v-model="filterDraft.published"><option value="">{{ labels.all }}</option><option value="1">{{ copy.published }}</option><option value="0">{{ copy.unpublished }}</option></select></label>
                    <label v-if="panel==='more'" v-for="field in ['created_from','created_to','updated_from','updated_to']" :key="field">{{ copy[field] }}<input v-model="filterDraft[field]" type="date"></label>
                </template>
                <label v-if="section==='quality'">{{ copy.quality }}<select v-model="filterDraft.quality"><option value="">{{ labels.all }}</option>
                    <option v-for="field in ['with_images','without_images','with_barcode','without_barcode','incomplete']" :key="field" :value="field">{{ copy[field] }}</option>
                </select></label>
            </div>
            <div class="cw-filter-actions"><button type="button" class="cw-btn" @click="panel=''">{{ labels.close }}</button><button type="submit" class="cw-btn cw-primary">{{ labels.apply }}</button></div>
        </form>

        <div v-if="chips.length" class="cw-chips">
            <button v-for="chip in chips" :key="chip.field" type="button" class="cw-chip" @click="removeChip(chip.field)">
                {{ chip.label }} · {{ chip.value }} <span aria-hidden="true">×</span>
            </button>
            <button class="cw-text-button" type="button" @click="clearFilters">{{ copy.clear_all }}</button>
        </div>

        <div v-if="selectionCount" class="cw-bulkbar" aria-live="polite">
            <input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage && selectionCount>0" :aria-label="copy.select_page" @change="togglePage($event.target.checked)">
            <strong>{{ copy.selected.replace(':count',number(selectionCount)) }}</strong>
            <button v-if="permissions.approved" class="cw-btn cw-green" type="button" @click="openBulk('approved')">✓ {{ copy.approve }}</button>
            <button v-if="permissions.rejected" class="cw-btn cw-danger" type="button" @click="openBulk('rejected')">× {{ copy.reject }}</button>
            <button v-if="statusActions.length || permissions.changes_requested" class="cw-btn" type="button" @click="openBulk()">{{ copy.change_status }} ⌄</button>
            <button v-if="permissions.bulk_edit && permissions.price" class="cw-btn" type="button" @click="openBulk('price')">{{ copy.update_price }}</button>
            <button v-if="permissions.bulk_edit && permissions.stock" class="cw-btn" type="button" @click="openBulk('stock')">{{ copy.update_stock }}</button>
            <a v-if="allMatching || selectionCount<=500" class="cw-btn" :href="exportUrl(true)">↓ {{ copy.export_selected }}</a>
            <button v-if="permissions.delete && !allMatching" class="cw-btn cw-danger" type="button" @click="openBulk('delete')">{{ copy.delete }}</button>
            <button v-if="!allMatching && allPage && total>selectionCount" class="cw-text-button" type="button" @click="selectMatching">{{ copy.select_matching.replace(':count',number(total)) }}</button>
            <button class="cw-text-button" type="button" @click="clearSelection">{{ copy.clear_selection }}</button>
        </div>

        <p v-if="error" class="cw-error" role="alert">{{ error }} <button class="cw-text-button" type="button" @click="load(page)">{{ copy.retry }}</button></p>
        <p v-if="loading && !rows.length" class="cw-empty" role="status">{{ copy.loading }}</p>
        <div v-else-if="!rows.length && !error" class="cw-empty"><strong>{{ copy.no_results }}</strong><p>{{ copy.empty_hint }}</p>
            <button v-if="chips.length" class="cw-btn" type="button" @click="clearFilters">{{ copy.clear_all }}</button>
        </div>

        <div v-if="rows.length && display.view==='table'" class="cw-table-wrap" :aria-busy="loading" role="region" tabindex="0" :aria-label="copy.table">
            <table class="cw-table">
                <thead><tr><th class="cw-selection"><input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage && rows.some(row=>selected.includes(row.id))"
                    :aria-label="copy.select_page" @change="togglePage($event.target.checked)"></th>
                    <th v-for="column in columns" :key="column" :data-column="column"
                        :aria-sort="display.sort===sortColumns[column] ? (display.direction==='asc'?'ascending':'descending') : undefined">
                        <button v-if="sortColumns[column]" class="cw-head-sort" type="button" @click="sortBy(column)">{{ copy[column] }} <span aria-hidden="true">{{ display.sort===sortColumns[column] ? (display.direction==='asc'?'↑':'↓') : '↕' }}</span></button>
                        <template v-else>{{ copy[column] }}</template>
                    </th><th>{{ copy.actions }}</th>
                </tr></thead>
                <tbody>
                    <template v-for="product in rows" :key="product.id">
                        <tr>
                            <td><input type="checkbox" :checked="allMatching || selected.includes(product.id)" :aria-label="labels.select_product.replace(':name',product.label || product.sku)" @change="toggleProduct(product.id,$event.target.checked)"></td>
                            <td v-for="column in columns" :key="column" :data-column="column">
                                <CatalogueProductCell :product="product" :column="column" :copy="copy" :labels="labels" :image="image(product)" :money="money" :quantity="number" :date="date" :low-stock="lowStock" @preview="preview"/>
                                <button v-if="column==='product' && product.variants?.length" type="button" class="cw-text-button cw-variant-toggle" :aria-expanded="expanded.includes(product.id)" @click="toggleVariants(product.id)">
                                    {{ copy.variant_count.replace(':count',number(product.variants.length)) }} {{ expanded.includes(product.id) ? '⌃' : '⌄' }}
                                </button>
                            </td>
                            <td><div class="cw-row-actions">
                                <a v-if="permissions.edit" :href="editUrl(product)" :aria-label="labels.edit" :title="labels.edit" class="cw-action-icon">✎</a>
                                <button type="button" class="cw-action-icon" :aria-label="copy.more" :title="copy.more" @click="openMenu(product)">⋮</button>
                            </div></td>
                        </tr>
                        <tr v-if="expanded.includes(product.id)" class="cw-variant-row"><td :colspan="columns.length+2">
                            <table class="cw-variants"><thead><tr><th>{{ copy.variant }}</th><th>{{ copy.identifiers }}</th><th>{{ copy.price }}</th><th v-if="permissions.see_cost">{{ copy.cost }}</th><th>{{ copy.stock }}</th><th>{{ copy.availability }}</th></tr></thead>
                                <tbody><tr v-for="variant in product.variants" :key="variant.id">
                                    <td>{{ variant.options.map(option=>option.value).join(' / ') }}</td><td>{{ variant.sku }}<small v-if="variant.barcode"> · {{ variant.barcode }}</small></td>
                                    <td>{{ money(variant.price) }}</td><td v-if="permissions.see_cost">{{ money(variant.vendor_cost) }}</td>
                                    <td>{{ product.variant_stock?.[variant.id] == null ? '—' : number(product.variant_stock[variant.id]) }}</td><td>{{ variant.enabled ? copy.available : copy.unavailable }}</td>
                                </tr></tbody>
                            </table>
                        </td></tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div v-if="rows.length && display.view==='grid'" class="cw-grid" :aria-busy="loading">
            <article v-for="product in rows" :key="product.id" class="cw-card">
                <div class="cw-visual">
                    <img v-if="image(product)" :src="image(product)" :alt="product.label" loading="lazy" @error="$event.target.hidden=true">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                    <input type="checkbox" :checked="allMatching || selected.includes(product.id)" :aria-label="labels.select_product.replace(':name',product.label || product.sku)" @change="toggleProduct(product.id,$event.target.checked)">
                    <button class="cw-action-icon" type="button" :aria-label="copy.more" @click="openMenu(product)">⋮</button>
                </div>
                <div class="cw-card-body">
                    <button class="cw-text-button cw-product-name" type="button" dir="auto" @click="preview(product)">{{ product.label || product.sku }}</button>
                    <div class="cw-card-fields">
                        <CatalogueProductCell v-for="field in columns.filter(column=>!['product','updated','stock','price','status'].includes(column))"
                            :key="field" :product="product" :column="field" :copy="copy" :labels="labels" :money="money" :quantity="number" :date="date" :low-stock="lowStock"/>
                        <small v-if="!columns.includes('type')">{{ product.variants?.length ? copy.variant_count.replace(':count',number(product.variants.length)) : copy.simple }}</small>
                    </div>
                    <div class="cw-card-bottom">
                        <CatalogueProductCell v-for="field in ['price','stock','status'].filter(column=>columns.includes(column))"
                            :key="field" :product="product" :column="field" :copy="copy" :labels="labels" :money="money" :quantity="number" :date="date" :low-stock="lowStock"/>
                    </div>
                    <a v-if="permissions.edit" class="cw-text-button" :href="editUrl(product)">{{ labels.edit }}</a>
                </div>
            </article>
        </div>

        <footer class="cw-footer" v-if="total">
            <p>{{ copy.results.replace(':first',number(first)).replace(':last',number(end)).replace(':total',number(total)) }}</p>
            <div><label>{{ copy.rows_per_page }} <select :value="display.perPage" @change="setPageSize($event.target.value)"><option v-for="size in [25,50,100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
                <div class="cw-pagination" role="group" :aria-label="copy.rows_per_page">
                    <button class="cw-btn" type="button" :disabled="page===1 || loading" :aria-label="copy.previous" @click="load(page-1)">‹</button>
                    <button v-for="target in pageNumbers" :key="target" :class="['cw-btn',{'cw-primary':target===page}]" type="button" :aria-current="target===page?'page':undefined" @click="load(target)">{{ number(target) }}</button>
                    <template v-if="pageNumbers.at(-1)<last"><span aria-hidden="true">…</span><button class="cw-btn" type="button" @click="load(last)">{{ number(last) }}</button></template>
                    <button class="cw-btn" type="button" :disabled="page===last || loading" :aria-label="copy.next" @click="load(page+1)">›</button>
                </div>
            </div>
        </footer>

        <dialog ref="importDialog" class="pim-dialog" :aria-label="importMode==='new'?labels.import_new:importMode==='bulk'?labels.import_bulk:copy.import_history" @cancel="guardImport" @close="importRun++; importBusy=false">
            <CatalogueImports :key="importMode+importRun" :config="activeImport" closable @busy="value => importBusy = value" @close="importDialog.close()" @imported="load(page)" />
        </dialog>
        <dialog ref="settingsDialog" class="cw-dialog" aria-labelledby="cw-settings-title">
            <form @submit.prevent="savePreferences">
                <div class="cw-dialog-head"><h3 id="cw-settings-title">{{ copy.settings }}</h3><button class="cw-btn" type="button" @click="settingsDialog.close()">{{ labels.close }}</button></div>
                <div class="cw-filter-grid">
                    <label>{{ copy.default_view }}<select v-model="preferencesDraft.view"><option value="table">{{ copy.table }}</option><option value="grid">{{ copy.grid }}</option></select></label>
                    <label>{{ copy.table_density }}<select v-model="preferencesDraft.density"><option v-for="value in ['compact','comfortable']" :key="value" :value="value">{{ copy[value] }}</option></select></label>
                    <label>{{ copy.grid_density }}<select v-model="preferencesDraft.gridDensity"><option v-for="value in ['compact','comfortable']" :key="value" :value="value">{{ copy[value] }}</option></select></label>
                    <label>{{ copy.rows_per_page }}<select v-model.number="preferencesDraft.perPage"><option v-for="size in [25,50,100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
                    <label>{{ copy.sort }}<select v-model="preferencesDraft.sort"><option v-for="sort in displaySorts" :key="sort" :value="sort">{{ sortName(sort) }}</option></select></label>
                    <label>{{ copy.sort }}<select v-model="preferencesDraft.direction"><option value="asc">{{ copy.ascending }}</option><option value="desc">{{ copy.descending }}</option></select></label>
                </div>
                <label class="cw-check"><input type="checkbox" v-model="preferencesDraft.summaries"> {{ copy.show_summaries }}</label>
                <h4>{{ copy.visible_fields }}</h4>
                <div v-for="field in preferenceOrder" :key="field" class="cw-preference-row">
                    <label class="cw-check"><input type="checkbox" :disabled="field==='product'" :checked="preferencesDraft.columns.includes(field)" @change="setColumn(field,$event.target.checked)"> {{ copy[field] }}</label>
                    <div v-if="field!=='product' && preferencesDraft.columns.includes(field)">
                        <button class="cw-btn cw-icon" type="button" :disabled="preferencesDraft.columns.indexOf(field)<=1" :aria-label="copy.move_up+' · '+copy[field]" @click="moveColumn(field,-1)">↑</button>
                        <button class="cw-btn cw-icon" type="button" :disabled="preferencesDraft.columns.at(-1)===field" :aria-label="copy.move_down+' · '+copy[field]" @click="moveColumn(field,1)">↓</button>
                    </div>
                </div>
                <p v-if="dialogError" class="cw-error" role="alert">{{ dialogError }}</p>
                <div class="cw-filter-actions"><button class="cw-btn" type="button" @click="resetPreferences">{{ copy.reset }}</button><button class="cw-btn cw-primary" type="submit" :disabled="busy">{{ labels.save }}</button></div>
            </form>
        </dialog>

        <dialog ref="viewsDialog" class="cw-dialog" aria-labelledby="cw-views-title">
            <div class="cw-dialog-head"><h3 id="cw-views-title">{{ copy.saved_views }}</h3><button class="cw-btn" type="button" @click="viewsDialog.close()">{{ labels.close }}</button></div>
            <form class="cw-save-view" @submit.prevent="saveView">
                <label>{{ copy.view_name }}<input v-model="viewName" maxlength="80"></label>
                <button type="submit" class="cw-btn cw-primary" :disabled="busy || !viewName.trim()">{{ renameId ? copy.rename : copy.save_view }}</button>
                <button v-if="renameId" type="button" class="cw-btn" @click="renameId=null; viewName=''">{{ labels.close }}</button>
            </form>
            <p v-if="!savedViews.length">{{ copy.empty_views }}</p>
            <div v-for="view in savedViews" :key="view.id" class="cw-saved-row">
                <button class="cw-text-button" type="button" :aria-current="activeView===view.id?'true':undefined" @click="applyView(view)">{{ view.name }}</button>
                <span v-if="view.id===defaultView" class="cw-count">{{ copy.default_label }}</span>
                <div>
                    <button type="button" class="cw-btn" :disabled="busy" @click="beginRename(view)">{{ copy.rename }}</button>
                    <button type="button" class="cw-btn" :disabled="busy" @click="updateView(view)">{{ copy.update_view }}</button>
                    <button type="button" class="cw-btn" :disabled="busy" @click="setDefault(view)">{{ defaultView===view.id ? copy.remove_default : copy.set_default }}</button>
                    <button type="button" class="cw-btn cw-danger" :disabled="busy" @click="deleteView(view)">{{ copy.delete }}</button>
                </div>
            </div>
            <p v-if="dialogError" class="cw-error" role="alert">{{ dialogError }}</p>
        </dialog>

        <dialog ref="bulkDialog" class="cw-dialog" aria-labelledby="cw-bulk-title">
            <form @submit.prevent="commitBulk">
                <div class="cw-dialog-head"><h3 id="cw-bulk-title">{{ actionName(bulkAction) || copy.bulk_actions }}</h3><button class="cw-btn" type="button" @click="bulkDialog.close()">{{ labels.close }}</button></div>
                <label v-if="bulkAction!=='delete'">{{ copy.choose_action }}<select :value="bulkAction" required @change="openBulk($event.target.value)">
                    <option value="">{{ labels.none }}</option><option v-for="action in bulkActions" :key="action" :value="action">{{ actionName(action) }}</option>
                </select></label>
                <label v-if="needsReason">{{ copy.reason }}<textarea v-model="bulkReason" required maxlength="2000"></textarea></label>
                <label v-if="['price','stock'].includes(bulkAction)">{{ copy[bulkAction] }}<input v-model="bulkValue" required :inputmode="bulkAction==='price'?'decimal':'numeric'"></label>
                <label v-if="['category','brand'].includes(bulkAction)">{{ copy[bulkAction] }}<select v-model="bulkValue" :required="bulkAction==='category'">
                    <option value="">{{ labels.none }}</option><option v-for="item in lookup(bulkAction+'_ids')" :key="item.id" :value="item.id">{{ item.name }}</option>
                </select></label>
                <p>{{ copy.confirm_bulk.replace(':count',number(selectionCount)) }}</p><p v-if="dialogError" class="cw-error" role="alert">{{ dialogError }}</p>
                <div class="cw-filter-actions"><button class="cw-btn cw-primary" type="submit" :disabled="busy || !bulkAction">{{ copy.confirm }}</button></div>
            </form>
        </dialog>
        <dialog ref="menuDialog" class="cw-dialog cw-context" aria-labelledby="cw-menu-title">
            <div class="cw-dialog-head"><h3 id="cw-menu-title">{{ menuProduct?.label || copy.more }}</h3><button class="cw-btn" type="button" @click="menuDialog.close()">{{ labels.close }}</button></div>
            <template v-if="menuProduct"><button class="cw-btn" type="button" @click="fromMenu(preview)">{{ copy.preview }}</button>
                <a v-if="permissions.edit" class="cw-btn" :href="editUrl(menuProduct)">{{ labels.edit }}</a>
                <a v-if="permissions.create" class="cw-btn" :href="duplicateUrl(menuProduct)">{{ copy.duplicate }}</a>
                <button v-if="permissions.audit" class="cw-btn" type="button" @click="fromMenu(activity)">{{ copy.activity }}</button>
            </template>
        </dialog>
        <dialog ref="previewDialog" class="cw-dialog" aria-labelledby="cw-preview-title">
            <div class="cw-dialog-head"><h3 id="cw-preview-title">{{ currentProduct?.label || copy.preview }}</h3><button class="cw-btn" type="button" @click="previewDialog.close()">{{ labels.close }}</button></div>
            <template v-if="currentProduct">
                <img v-if="image(currentProduct)" class="cw-preview-image" :src="image(currentProduct)" :alt="currentProduct.label">
                <div class="cw-filter-grid">
                    <div v-for="field in ['identifiers','category','vendor','brand','price','stock','status','type']" :key="field">
                        <strong>{{ copy[field] }}</strong><CatalogueProductCell :product="currentProduct" :column="field" :copy="copy" :labels="labels" :money="money" :quantity="number" :date="date" :low-stock="lowStock" />
                    </div>
                </div>
                <p class="cw-description" dir="auto">{{ (config?.locale==='ar'?currentProduct.description_ar:currentProduct.description_en) || currentProduct.description_en || currentProduct.description_ar }}</p>
            </template>
        </dialog>
        <dialog ref="activityDialog" class="cw-dialog" aria-labelledby="cw-activity-title">
            <div class="cw-dialog-head"><h3 id="cw-activity-title">{{ copy.activity }} · {{ currentProduct?.label }}</h3><button class="cw-btn" type="button" @click="activityDialog.close()">{{ labels.close }}</button></div>
            <p v-if="dialogError" class="cw-error" role="alert">{{ dialogError }}</p>
            <p v-else-if="activityLoading">{{ labels.loading }}</p>
            <p v-else-if="!activityRows.length">{{ copy.empty_activity }}</p>
            <div v-for="entry in activityRows" :key="entry.id" class="cw-activity-entry"><time>{{ date(entry.created_at) }}</time><p>{{ formatAudit(entry) }}</p></div>
            <button v-if="activityPage<activityLast" class="cw-btn" type="button" :disabled="activityLoading" @click="activity(currentProduct,activityPage+1)">{{ copy.next }}</button>
        </dialog>
      </section>
    `,
};
