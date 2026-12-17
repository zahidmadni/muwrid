import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { requestCatalog } from '../catalog/api.js';
import FilterDrawer from '../FilterDrawer.js';
import OrderIcon from './OrderIcon.js';
import OrderDetailsDrawer from './OrderDetailsDrawer.js';
import OrderImportDialog from './OrderImportDialog.js';
import OrderCreateDialog from './OrderCreateDialog.js';

const columns = ['order', 'company', 'buyer', 'items', 'total', 'status', 'date'];
const sortByColumn = { order: 'number', total: 'total', status: 'status', date: 'created_at' };
const initialDisplay = { columns, density: 'compact', sort: 'created_at', direction: 'desc', perPage: 10 };
const filterFields = ['q', 'company_id', 'status', 'date_from', 'date_to', 'amount_min', 'amount_max'];
const dateFilters = ['date_from', 'date_to', 'amount_min', 'amount_max'];
const stats = [['total','box'],['pending','clock'],['approved','check'],['delivered','truck'],['rejected','reject'],['value','coins']];

function urlWith(path, parameters) {
    const url = new URL(path, window.location.origin);
    for (const [key,value] of Object.entries(parameters)) {
        if (Array.isArray(value)) value.forEach(item => url.searchParams.append(key+'[]', item));
        else if (value !== '' && value != null) url.searchParams.set(key,value);
    }
    return url;
}

export default {
    components: { FilterDrawer, OrderIcon, OrderDetailsDrawer, OrderImportDialog, OrderCreateDialog },
    props: ['config'],
    setup({ config }) {
        const { labels, locale, urls, csrf, companies, currency } = config;
        const storageKey = `mawrid:admin-orders:${config.user}`;
        let saved = {};
        try { saved = JSON.parse(localStorage.getItem(storageKey) ?? '{}') ?? {}; } catch {}
        const sanitize = display => ({
            ...initialDisplay, ...display,
            columns: ['order', ...(display?.columns ?? columns).filter(column => column !== 'order' && columns.includes(column))],
        });
        const display = ref(sanitize(saved.display));
        const displayDraft = ref(sanitize(saved.display));
        const savedViews = ref(Array.isArray(saved.views) ? saved.views : []);
        const viewName = ref('');
        const filters = ref(Object.fromEntries(filterFields.map(field => [field, config.filters[field] ?? ''])));
        const filterDraft = ref({ ...filters.value });
        const rows = ref([]);
        const counts = ref({});
        const summary = ref(null);
        const page = ref(1);
        const last = ref(1);
        const total = ref(0);
        const range = ref({ first: 0, last: 0 });
        const loading = ref(true);
        const error = ref('');
        const selected = ref([]);
        const detailsDialog = ref(null);
        const detailOpen = ref(false);
        const detail = ref(null);
        const detailOrder = ref(null);
        const detailLoading = ref(false);
        const detailError = ref('');
        const settings = ref(null);
        const views = ref(null);
        const actions = ref(null);
        const changeDialog = ref(null);
        const actionOrder = ref(null);
        const targets = ref([]);
        const nextStatus = ref('');
        const actionError = ref('');
        const busy = ref(false);
        const importer = ref(null);
        const orderImport = config.import ?? null;
        const creator = ref(null);
        const orderCreate = config.create ?? null;
        let queryRequest;
        let detailRequest;
        let timer;

        const api = (url, options = {}) => requestCatalog(url, { csrfToken: csrf, ...options });
        const int = new Intl.NumberFormat(locale);
        const amounts = new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const dates = new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short', timeZone: config.timezone });
        const day = new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeZone: config.timezone });
        const times = new Intl.DateTimeFormat(locale, { timeStyle: 'short', timeZone: config.timezone });
        const number = value => int.format(value ?? 0);
        const money = value => amounts.format(Number(value ?? 0) / 100);
        const date = value => value ? dates.format(new Date(value)) : '—';
        const calendarDate = value => value ? day.format(new Date(value)) : '—';
        const time = value => value ? times.format(new Date(value)) : '';
        const statusName = status => labels.statuses[status] ?? status ?? '—';
        const getError = (exception, fallback = labels.error) => Object.values(exception.errors || {}).flat()[0] ?? fallback;
        const criteria = computed(() => Object.fromEntries(filterFields.map(key => [key, key === 'q' ? filters.value[key].trim() : filters.value[key]])));
        const allSelected = computed(() => rows.value.length > 0 && rows.value.every(row => selected.value.some(order => row.id === order.id)));
        const commonStatuses = computed(() => selected.value[0]?.next_statuses.filter(status => selected.value.every(order => order.next_statuses.includes(status))) ?? []);
        const choices = computed(() => targets.value[0]?.next_statuses.filter(status => targets.value.every(order => order.next_statuses.includes(status))) ?? []);
        const pages = computed(() => {
            const start = Math.max(1, Math.min(page.value - 1, last.value - 2));
            return Array.from({ length: Math.min(3, last.value) }, (_, index) => start + index);
        });
        const chips = computed(() => Object.entries(criteria.value).filter(([, value]) => value !== '').map(([key,value]) => {
            const field = { q: labels.search.split('…')[0], company_id: labels.company, status: labels.status }[key] ?? labels[key];
            if (key === 'company_id') value = companies.find(company => String(company.id) === String(value))?.name ?? value;
            if (key === 'status') value = statusName(value);
            return { key, field, value };
        }));

        async function load(target = 1) {
            clearTimeout(timer);
            queryRequest?.abort();
            const request = new AbortController();
            queryRequest = request;
            loading.value = true;
            error.value = '';
            try {
                const result = await api(urlWith(urls.index, { ...criteria.value, page: target, sort: display.value.sort,
                    direction: display.value.direction, per_page: display.value.perPage }), { signal: request.signal });
                if (request.signal.aborted) return;
                if (target > result.last_page) return load(result.last_page);
                rows.value = result.data;
                counts.value = result.counts;
                summary.value = result.summary;
                page.value = result.current_page;
                last.value = result.last_page;
                total.value = result.total;
                range.value = { first: result.from, last: result.to };
            } catch (exception) {
                if (!request.signal.aborted) error.value = getError(exception);
            } finally {
                if (!request.signal.aborted) loading.value = false;
            }
        }
        function emptyFilters() {
            return Object.fromEntries(filterFields.map(field => [field, '']));
        }
        function clear() {
            filters.value = emptyFilters();
        }
        function openFilters() {
            filterDraft.value = { ...filters.value };
        }
        function applyFilters() {
            filters.value = { ...filterDraft.value };
        }
        function resetFilterDraft() {
            filterDraft.value = emptyFilters();
        }
        function changeTab(status) {
            filters.value = { ...filters.value, status };
        }
        function quickDate(days) {
            // Days are counted in the server's business time zone, not the browser's.
            const serverDay = new Intl.DateTimeFormat('en-CA', { timeZone: config.timezone, year: 'numeric', month: '2-digit', day: '2-digit' });
            const end = serverDay.format(new Date());
            const start = new Date(end + 'T00:00:00Z');
            start.setUTCDate(start.getUTCDate() - days + 1);
            filterDraft.value = { ...filterDraft.value, date_from: start.toISOString().slice(0, 10), date_to: end };
        }
        async function openDetail(order) {
            detailRequest?.abort();
            const request = new AbortController();
            detailRequest = request;
            const changed = detailOrder.value?.id !== order.id;
            detailOrder.value = order;
            detailLoading.value = true;
            detailError.value = '';
            if (changed) detail.value = null;
            if (!detailsDialog.value.open) {
                detailOpen.value = true;
                detailsDialog.value.showModal();
                nextTick(() => detailsDialog.value.querySelector('.ow-drawer-header button')?.focus());
            }
            try {
                const result = await api(order.url, { signal: request.signal });
                if (!request.signal.aborted) detail.value = result;
            } catch (exception) {
                if (!request.signal.aborted) detailError.value = getError(exception, labels.details_error);
            } finally {
                if (!request.signal.aborted) detailLoading.value = false;
            }
        }
        function closeDetail() {
            detailsDialog.value.close();
        }
        function detailClosed() {
            if (detailsDialog.value.open) return;
            detailRequest?.abort();
            detailOpen.value = false;
        }
        function dismissDetailBackdrop(event) {
            const { left, right, top, bottom } = detailsDialog.value.getBoundingClientRect();
            if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) {
                closeDetail();
            }
        }
        function toggleOrder(order, checked) {
            selected.value = checked ? [...selected.value, order] : selected.value.filter(item => item.id !== order.id);
        }
        function togglePage(checked) {
            const pageIds = new Set(rows.value.map(order => order.id));
            const siblings = selected.value.filter(order => !pageIds.has(order.id));
            selected.value = checked ? [...siblings, ...rows.value] : siblings;
        }
        function changeSort(column) {
            const sort = sortByColumn[column];
            display.value.direction = display.value.sort === sort && display.value.direction === 'asc' ? 'desc' : 'asc';
            display.value.sort = sort;
            load();
        }
        function pageSize(value) {
            display.value.perPage = Number(value);
            load();
        }
        function startChange(orders, status = '') {
            if (!orders.length) return;
            if (actions.value.open) actions.value.close();
            targets.value = orders;
            nextStatus.value = status;
            actionError.value = '';
            changeDialog.value.showModal();
        }
        async function submitChange() {
            if (busy.value || !choices.value.includes(nextStatus.value)) return;
            busy.value = true;
            actionError.value = '';
            try {
                const ids = targets.value.map(order => order.id);
                await api(urls.bulk, { method: 'PATCH', body: { ids, status: nextStatus.value } });
                selected.value = selected.value.filter(order => !ids.includes(order.id));
                changeDialog.value.close();
                document.dispatchEvent(new CustomEvent('success-toast', { detail: labels.updated }));
                const activeOrder = detailOrder.value;
                await Promise.all([load(page.value), detailOpen.value && activeOrder && ids.includes(activeOrder.id) ? openDetail(activeOrder) : null]);
            } catch (exception) {
                actionError.value = getError(exception);
            } finally {
                busy.value = false;
            }
        }
        function openActions(order) {
            actionOrder.value = order;
            actions.value.showModal();
        }
        function exportUrl(onlySelected = false) {
            return urlWith(urls.export, onlySelected ? { ids: selected.value.map(order => order.id) } : criteria.value);
        }
        function persist(preferences = saved.display) {
            saved = { display: preferences, views: savedViews.value };
            try { localStorage.setItem(storageKey, JSON.stringify(saved)); } catch {}
        }
        function openSettings() {
            displayDraft.value = sanitize(display.value);
            settings.value.showModal();
        }
        function saveSettings() {
            display.value = sanitize(displayDraft.value);
            persist(display.value);
            settings.value.close();
            load();
        }
        function resetSettings() {
            displayDraft.value = sanitize(initialDisplay);
        }
        function addView() {
            const name = viewName.value.trim();
            if (!name) return;
            const entry = { name, filters: { ...filters.value }, display: sanitize(display.value) };
            const list = savedViews.value.filter(view => view.name !== name);
            savedViews.value = [...list, entry].slice(-25);
            persist();
            viewName.value = '';
        }
        function applyView(view) {
            display.value = sanitize(view.display);
            filters.value = { ...view.filters };
            views.value.close();
        }
        function removeView(name) {
            savedViews.value = savedViews.value.filter(view => view.name !== name);
            persist();
        }
        function copyOrder(value) {
            if (navigator.clipboard?.writeText) {
                navigator.clipboard.writeText(value).then(showCopied).catch(() => copyWithSelection(value));
            } else {
                copyWithSelection(value);
            }
        }
        function copyWithSelection(value) {
            const input = document.createElement('textarea');
            input.value = value;
            input.style.position = 'fixed';
            input.style.opacity = '0';
            document.body.append(input);
            input.select();
            if (document.execCommand('copy')) showCopied();
            input.remove();
        }
        function imported(message) {
            load(1);
            document.dispatchEvent(new CustomEvent('success-toast', { detail: message }));
        }
        function showCopied() {
            document.dispatchEvent(new CustomEvent('success-toast', { detail: labels.copied }));
        }
        watch(criteria, (value, old) => {
            selected.value = [];
            queryRequest?.abort();
            clearTimeout(timer);
            const searchChanged = value.q !== old.q;
            if (searchChanged) timer = setTimeout(() => load(), 250);
            else load();
        }, { flush: 'sync' });
        onMounted(() => load());
        onBeforeUnmount(() => {
            clearTimeout(timer);
            queryRequest?.abort();
            detailRequest?.abort();
        });

        return {
            labels, companies, currency, filters, filterDraft, rows, counts, summary, page, last, total, range, loading, error, selected,
            allSelected, commonStatuses, detailsDialog, detailOpen, detail, detailOrder, detailLoading, detailError, settings, views, actions, changeDialog, actionOrder,
            targets, nextStatus, actionError, busy, choices, display, displayDraft, savedViews, viewName, pages, chips,
            columns, sortByColumn, dateFilters, stats, load, clear, openFilters, applyFilters, resetFilterDraft, changeTab, quickDate, openDetail, closeDetail, detailClosed, dismissDetailBackdrop, toggleOrder, togglePage,
            changeSort, pageSize, startChange, submitChange, openActions, exportUrl, openSettings, saveSettings, resetSettings,
            importer, orderImport, imported, creator, orderCreate,
            addView, applyView, removeView, copyOrder, number, money, date, calendarDate, time, statusName,
        };
    },
    template: `
      <section :class="['ow', 'ow-'+display.density]">
        <main class="ow-main">
          <header class="ow-heading">
            <div class="ow-heading-copy"><OrderIcon name="box"/><div><h2>{{ labels.title }}</h2><p>{{ labels.intro }}</p></div></div>
            <div class="ow-tools">
              <a class="ow-btn ow-export" :href="exportUrl()"><OrderIcon name="download"/> {{ labels.export }}</a>
              <button v-if="orderImport" type="button" class="ow-btn ow-import" @click="importer.open()"><OrderIcon name="upload"/> {{ labels.import }}</button>
              <button v-if="orderCreate" type="button" class="ow-btn ow-create" @click="creator.open()"><OrderIcon name="plus"/> {{ labels.create }}</button>
              <a v-if="labels.activity_url" class="ow-btn ow-activity" :href="labels.activity_url"><OrderIcon name="clock"/> {{ labels.activity.button }}</a>
              <button type="button" class="ow-btn ow-primary" :disabled="loading" @click="load(page)"><OrderIcon name="refresh"/> {{ labels.refresh }}</button>
            </div>
          </header>

          <div class="ow-summary">
            <template v-for="[key,icon] in stats" :key="key">
              <article v-if="key==='value'" class="ow-metric ow-value">
                <OrderIcon :name="icon"/><div><span>{{ labels.total_value }}</span><strong v-if="summary" class="ow-money"><img :src="currency" alt=""><bdi>{{ money(summary.value) }}</bdi></strong><strong v-else>—</strong></div>
              </article>
              <button v-else type="button" :class="['ow-metric','ow-metric-'+key]" :aria-pressed="(filters.status || 'total')===key" @click="changeTab(key==='total'?'':key)">
                <OrderIcon :name="icon"/><span><span>{{ key==='total'?labels.total_orders:statusName(key) }}</span><strong>{{ summary?number(key==='total'?summary.total:counts[key]):'—' }}</strong></span>
              </button>
            </template>
          </div>

          <div class="ow-filter-row">
            <label class="ow-search"><OrderIcon name="search"/><input v-model="filters.q" type="search" maxlength="160" :placeholder="labels.search" :aria-label="labels.search"></label>
            <select v-model="filters.company_id" :aria-label="labels.company"><option value="">{{ labels.all_companies }}</option><option v-for="company in companies" :key="company.id" :value="company.id">{{ company.name }}</option></select>
            <select v-model="filters.status" :aria-label="labels.status"><option value="">{{ labels.all_statuses }}</option><option v-for="(name,status) in labels.statuses" :key="status" :value="status">{{ name }}</option></select>
            <div class="ow-filter-pair">
              <input v-model="filters.date_from" type="date" :title="labels.date_from" :aria-label="labels.date_from">
              <input v-model="filters.date_to" type="date" :title="labels.date_to" :aria-label="labels.date_to">
            </div>
            <div class="ow-filter-pair ow-amounts">
              <input v-model="filters.amount_min" :placeholder="labels.amount_min" :aria-label="labels.amount_min" inputmode="decimal">
              <input v-model="filters.amount_max" :placeholder="labels.amount_max" :aria-label="labels.amount_max" inputmode="decimal">
            </div>
          </div>
          <div class="ow-filter-meta">
            <div class="ow-chips" v-if="chips.length"><strong>{{ labels.active_filters }}</strong>
              <button v-for="chip in chips" :key="chip.key" type="button" class="ow-chip" @click="filters[chip.key]=''">{{ chip.field }} · {{ chip.value }} <span aria-hidden="true">×</span></button>
              <button class="ow-text" type="button" @click="clear">{{ labels.clear }}</button>
            </div>
            <div class="ow-tools">
              <button type="button" class="ow-btn" @click="views.showModal()"><OrderIcon name="bookmark"/> {{ labels.saved_views }}</button>
              <FilterDrawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply" :reset-label="labels.clear"
                :active-count="chips.length" @open="openFilters" @apply="applyFilters" @reset="resetFilterDraft">
                <label>{{ labels.search }}<input v-model="filterDraft.q" type="search" maxlength="160"></label>
                <label>{{ labels.company }}<select v-model="filterDraft.company_id"><option value="">{{ labels.all_companies }}</option>
                  <option v-for="company in companies" :key="company.id" :value="company.id">{{ company.name }}</option>
                </select></label>
                <label>{{ labels.status }}<select v-model="filterDraft.status"><option value="">{{ labels.all_statuses }}</option>
                  <option v-for="(name,status) in labels.statuses" :key="status" :value="status">{{ name }}</option>
                </select></label>
                <div class="ow-drawer-filter-grid">
                  <label v-for="field in dateFilters" :key="field">{{ labels[field] }}
                    <input v-model="filterDraft[field]" :type="field.startsWith('date_')?'date':'text'" :inputmode="field.startsWith('amount_')?'decimal':undefined">
                  </label>
                </div>
                <div class="ow-quick-filters">
                  <button type="button" class="ow-btn" @click="quickDate(7)">{{ labels.last_week }}</button>
                  <button type="button" class="ow-btn" @click="quickDate(30)">{{ labels.last_month }}</button>
                  <button v-for="status in ['pending','processing','shipped']" :key="status" type="button" class="ow-btn"
                    :aria-pressed="filterDraft.status===status" @click="filterDraft.status=status">{{ statusName(status) }}</button>
                </div>
              </FilterDrawer>
              <button type="button" class="ow-icon-button ow-settings" :aria-label="labels.display" :title="labels.display" @click="openSettings"><OrderIcon name="settings"/></button>
            </div>
          </div>

          <div v-if="selected.length" class="ow-bulk">
            <input type="checkbox" :checked="allSelected" :aria-label="labels.select_page" @change="togglePage($event.target.checked)">
            <strong>{{ labels.selected.replace(':count',number(selected.length)) }}</strong>
            <button class="ow-btn ow-primary" type="button" :disabled="!commonStatuses.includes('approved')" @click="startChange(selected,'approved')"><OrderIcon name="check"/> {{ labels.approve }}</button>
            <button class="ow-btn ow-danger" type="button" :disabled="!commonStatuses.includes('rejected')" @click="startChange(selected,'rejected')"><OrderIcon name="reject"/> {{ labels.reject }}</button>
            <button class="ow-btn" type="button" :disabled="!commonStatuses.includes('delivered')" @click="startChange(selected,'delivered')"><OrderIcon name="truck"/> {{ labels.deliver }}</button>
            <button class="ow-btn" type="button" :disabled="!commonStatuses.length" @click="startChange(selected)">{{ labels.more_actions }} ⌄</button>
            <a v-if="selected.length<=500" class="ow-btn" :href="exportUrl(true)"><OrderIcon name="download"/> {{ labels.export_selected }}</a>
          </div>
          <p v-if="error" class="ow-feedback ow-error" role="alert">{{ error }} <button type="button" class="ow-text" @click="load(page)">{{ labels.refresh }}</button></p>
          <p v-if="!rows.length && loading" class="ow-feedback" role="status">{{ labels.loading }}</p>
          <p v-else-if="!rows.length && !error" class="ow-feedback">{{ chips.length?labels.empty:labels.no_orders }}</p>
          <div v-if="rows.length" class="ow-table-wrap" :aria-busy="loading" :aria-label="labels.all_orders" role="region" tabindex="0">
            <table class="ow-table">
              <thead><tr>
                <th><input type="checkbox" :checked="allSelected" :indeterminate.prop="!allSelected && rows.some(row=>selected.some(order=>order.id===row.id))"
                  :aria-label="labels.select_page" @change="togglePage($event.target.checked)"></th>
                <th v-for="column in display.columns" :key="column" :aria-sort="sortByColumn[column]===display.sort ? (display.direction==='asc'?'ascending':'descending') : undefined">
                  <button v-if="sortByColumn[column]" type="button" @click="changeSort(column)">{{ labels[column] }} <span aria-hidden="true">{{ sortByColumn[column]===display.sort ? (display.direction==='asc'?'↑':'↓'):'↕' }}</span></button>
                  <template v-else>{{ labels[column] }}</template>
                </th>
                <th>{{ labels.actions }}</th>
              </tr></thead>
              <tbody><tr v-for="order in rows" :key="order.id" :class="{'ow-selected':selected.some(item=>item.id===order.id),'ow-current':detailOpen && detailOrder?.id===order.id}">
                <td><input type="checkbox" :checked="selected.some(item=>item.id===order.id)" :aria-label="labels.order+' '+order.number" @change="toggleOrder(order,$event.target.checked)"></td>
                <td v-for="column in display.columns" :key="column" :data-column="column">
                  <button v-if="column==='order'" class="ow-text ow-number" type="button" @click="openDetail(order)"><bdi>{{ order.number }}</bdi></button>
                  <small v-if="column==='order' && order.reference" class="ow-reference">{{ labels.reference }} <bdi>{{ order.reference }}</bdi></small>
                  <span v-else-if="column==='company'" class="ow-cell-label"><OrderIcon name="building"/> {{ order.company || '—' }}</span>
                  <span v-else-if="column==='buyer'" class="ow-cell-label"><OrderIcon name="user"/> {{ order.buyer || '—' }}</span>
                  <span v-else-if="column==='items'">{{ number(order.item_count) }}</span>
                  <strong v-else-if="column==='total'" class="ow-money"><img :src="currency" alt=""><bdi>{{ money(order.total) }}</bdi></strong>
                  <span v-else-if="column==='status'" :class="['ow-status','ow-'+order.status]">{{ statusName(order.status) }}</span>
                  <time v-else-if="column==='date'" class="ow-date" :datetime="order.created_at">{{ calendarDate(order.created_at) }}<small>{{ time(order.created_at) }}</small></time>
                </td>
                <td><div class="ow-row-actions">
                  <button type="button" class="ow-icon-button" :aria-label="labels.details" :title="labels.details" @click="openDetail(order)"><OrderIcon name="eye"/></button>
                  <a class="ow-icon-button" :href="order.url" :aria-label="labels.full_order" :title="labels.full_order"><OrderIcon name="document"/></a>
                  <a class="ow-icon-button" :href="order.url+'?print=1'" target="_blank" rel="noopener" :aria-label="labels.print" :title="labels.print"><OrderIcon name="print"/></a>
                  <button type="button" class="ow-icon-button ow-ellipsis" :aria-label="labels.more_actions" :title="labels.more_actions" @click="openActions(order)">⋮</button>
                </div></td>
              </tr></tbody>
            </table>
          </div>
          <footer v-if="total" class="ow-pagination">
            <p>{{ labels.results.replace(':first',number(range.first)).replace(':last',number(range.last)).replace(':total',number(total)) }}</p>
            <div class="ow-tools">
              <select :value="display.perPage" :aria-label="labels.per_page" @change="pageSize($event.target.value)"><option v-for="size in [10,25,50,100]" :key="size" :value="size">{{ number(size) }} {{ labels.per_page }}</option></select>
              <button type="button" class="ow-btn ow-page-arrow" :aria-label="labels.previous" :disabled="page<=1 || loading" @click="load(page-1)">‹</button>
              <button v-for="target in pages" :key="target" type="button" :class="['ow-btn',{'ow-primary':target===page}]" :aria-current="target===page?'page':undefined" @click="load(target)">{{ number(target) }}</button>
              <button type="button" class="ow-btn ow-page-arrow" :aria-label="labels.next" :disabled="page>=last || loading" @click="load(page+1)">›</button>
            </div>
          </footer>
        </main>

        <dialog ref="detailsDialog" class="dashboard-filter-drawer ow-details-dialog" :aria-label="labels.details"
          @click.self="dismissDetailBackdrop" @close="detailClosed">
          <OrderDetailsDrawer v-if="detailOrder" :order="detail" :loading="detailLoading" :error="detailError" :labels="labels" :currency="currency"
            :number="number" :money="money" :date="date" :status-name="statusName" @retry="openDetail(detailOrder)" @close="closeDetail" @copy="copyOrder" @status="startChange([$event])"/>
        </dialog>

        <OrderImportDialog v-if="orderImport" ref="importer" :config="orderImport" @imported="imported"/>
        <OrderCreateDialog v-if="orderCreate" ref="creator" :config="orderCreate" @created="imported"/>

        <dialog ref="views" class="ow-dialog">
          <header><h3>{{ labels.saved_views }}</h3><button type="button" class="ow-btn" @click="views.close()">{{ labels.close }}</button></header>
          <form class="ow-form" @submit.prevent="addView">
            <label>{{ labels.name }}<input v-model="viewName" maxlength="80" required></label>
            <button type="submit" class="ow-btn ow-primary">{{ labels.save_view }}</button>
          </form>
          <p v-if="!savedViews.length">{{ labels.empty_views }}</p>
          <div v-for="view in savedViews" :key="view.name" class="ow-saved-row">
            <button type="button" class="ow-text" @click="applyView(view)">{{ view.name }}</button><button type="button" class="ow-btn" @click="removeView(view.name)">{{ labels.delete }}</button>
          </div>
        </dialog>
        <dialog ref="settings" class="ow-dialog">
          <header><h3>{{ labels.display }}</h3><button type="button" class="ow-btn" @click="settings.close()">{{ labels.close }}</button></header>
          <form @submit.prevent="saveSettings">
            <div class="ow-preferences">
              <label>{{ labels.density }}<select v-model="displayDraft.density"><option v-for="key in ['compact','comfortable']" :key="key" :value="key">{{ labels[key] }}</option></select></label>
              <label>{{ labels.per_page }}<select v-model.number="displayDraft.perPage"><option v-for="size in [10,25,50,100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
              <label>{{ labels.sorting }}<select v-model="displayDraft.sort"><option v-for="(sort,column) in sortByColumn" :key="sort" :value="sort">{{ labels[column] }}</option></select></label>
              <label>{{ labels.sorting }}<select v-model="displayDraft.direction"><option value="asc">{{ labels.ascending }}</option><option value="desc">{{ labels.descending }}</option></select></label>
            </div>
            <fieldset><legend>{{ labels.columns }}</legend>
              <label v-for="column in columns.filter(column=>column!=='order')" :key="column" class="ow-check"><input v-model="displayDraft.columns" type="checkbox" :value="column"> {{ labels[column] }}</label>
            </fieldset>
            <div class="ow-dialog-actions"><button class="ow-btn" type="button" @click="resetSettings">{{ labels.reset }}</button><button class="ow-btn ow-primary" type="submit">{{ labels.save }}</button></div>
          </form>
        </dialog>
        <dialog ref="actions" class="ow-dialog ow-actions-dialog">
          <header><h3><bdi>{{ actionOrder?.number }}</bdi></h3><button type="button" class="ow-btn" @click="actions.close()">{{ labels.close }}</button></header>
          <div v-if="actionOrder" class="ow-tools">
            <a class="ow-btn" :href="actionOrder.url">{{ labels.full_order }}</a>
            <a class="ow-btn" :href="actionOrder.url+'?print=1'" target="_blank" rel="noopener">{{ labels.print }}</a>
            <button v-if="actionOrder.next_statuses.includes('approved')" type="button" class="ow-btn ow-primary" @click="startChange([actionOrder],'approved')">{{ labels.approve }}</button>
            <button v-if="actionOrder.next_statuses.includes('rejected')" type="button" class="ow-btn ow-danger" @click="startChange([actionOrder],'rejected')">{{ labels.reject }}</button>
            <button v-if="actionOrder.next_statuses.length" type="button" class="ow-btn" @click="startChange([actionOrder])">{{ labels.update_status }}</button>
          </div>
        </dialog>
        <dialog ref="changeDialog" class="ow-dialog">
          <header><h3>{{ labels.update_status }}</h3><button type="button" class="ow-btn" :disabled="busy" @click="changeDialog.close()">{{ labels.close }}</button></header>
          <form @submit.prevent="submitChange">
            <label>{{ labels.choose_status }}<select v-model="nextStatus" required><option value="">{{ labels.choose_status }}</option><option v-for="status in choices" :key="status" :value="status">{{ statusName(status) }}</option></select></label>
            <p v-if="nextStatus">{{ labels.confirm_status.replace(':count',number(targets.length)).replace(':status',statusName(nextStatus)) }}</p>
            <p v-if="actionError" class="ow-feedback ow-error" role="alert">{{ actionError }}</p>
            <div class="ow-dialog-actions"><button class="ow-btn ow-primary" type="submit" :disabled="busy || !nextStatus">{{ labels.confirm }}</button></div>
          </form>
        </dialog>
      </section>
    `,
};
