import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { requestCatalog, uploadCatalog } from '../catalog/api.js';
import OrderIcon from './OrderIcon.js';
import BuyerPicker from './BuyerPicker.js';
import ComboInput from './ComboInput.js';
import EditableText from './EditableText.js';

/**
 * Bulk order upload: read an Excel file, show every row in an editable grid, re-validate on the server
 * after each edit, and create the orders once every cell is valid.
 */
export default {
    components: { OrderIcon, BuyerPicker, ComboInput, EditableText },
    props: ['config'],
    emits: ['done', 'close', 'busy'],
    setup({ config }, { emit }) {
        const { labels, urls, csrf, companies, columns, required, locale, orderFields = [], warehouses = [] } = config;
        const int = new Intl.NumberFormat(locale);
        const number = value => int.format(value ?? 0);
        const failure = (exception, fallback = labels.error) => [401, 419].includes(exception?.status) ? labels.session_expired
            : (Object.values(exception?.errors || {}).flat()[0] ?? fallback);
        // Picks the right branch of a Laravel-style "{1} one|[2,*] many" string.
        const choice = (text, count) => {
            const parts = text.split('|');
            const part = count === 1 ? parts[0] : parts[parts.length - 1];
            return part.replace(/^(\{\d+\}|\[[^\]]*\])\s*/, '').replace(':count', number(count));
        };
        const fill = (text, values) => Object.entries(values).reduce((result, [key, value]) => result.replace(':'+key, value), text);

        const buyer = ref(null);
        const fileName = ref(null);   // name of the uploaded workbook, recorded on the imported orders
        const buyerId = computed(() => buyer.value?.id ?? '');
        const fileInput = ref(null);
        const file = ref(null);
        const dragging = ref(false);
        const uploading = ref(false);
        const progress = ref(0);
        const fileErrors = ref([]);
        const rows = ref([]);
        const errors = ref({});
        const pending = ref(false);
        const submitting = ref(false);
        const notice = ref('');
        const search = ref('');
        const filter = ref('all');
        const page = ref(1);
        const perPage = ref(25);
        let validateRequest;
        let timer;
        let sequence = 0;
        let nextKey = 0;
        const selected = ref([]);

        const rowErrors = index => errors.value[index] ?? null;
        const invalidRows = computed(() => rows.value.reduce((count, row, index) => count + (rowErrors(index) ? 1 : 0), 0));
        const errorCells = computed(() => Object.values(errors.value).reduce((count, cells) => count + Object.keys(cells).length, 0));
        const validRows = computed(() => rows.value.length - invalidRows.value);
        const orderCount = computed(() => new Set(rows.value.map(row => row.values.order_reference.trim().toLowerCase()).filter(Boolean)).size);
        // Rows edited under the current filter stay listed until the filter or search changes, so a row
        // never vanishes (and the next one slides into its place) the moment its last error is fixed.
        const kept = ref(new Set());
        function touch(row) {
            if (!kept.value.has(row.key)) kept.value = new Set([...kept.value, row.key]);
            schedule();
        }
        const visible = computed(() => {
            const term = search.value.trim().toLowerCase();
            return rows.value.map((row, index) => ({ row, index })).filter(({ row, index }) => {
                if (kept.value.has(row.key)) return true;
                if (filter.value === 'valid' && rowErrors(index)) return false;
                if (filter.value === 'invalid' && !rowErrors(index)) return false;
                return !term || String(row.line).includes(term) || columns.some(column => row.values[column].toLowerCase().includes(term));
            });
        });
        const lastPage = computed(() => Math.max(1, Math.ceil(visible.value.length / perPage.value)));
        const pageRows = computed(() => visible.value.slice((page.value - 1) * perPage.value, page.value * perPage.value));
        const pages = computed(() => {
            const start = Math.max(1, Math.min(page.value - 2, lastPage.value - 4));
            return Array.from({ length: Math.min(5, lastPage.value) }, (_, index) => start + index);
        });
        // Rows after the first of each order may leave order-level fields blank; show that as a hint.
        const firstOfOrder = computed(() => {
            const seen = new Set();
            return rows.value.map(row => {
                const reference = row.values.order_reference.trim().toLowerCase();
                if (!reference || seen.has(reference)) return false;
                seen.add(reference);
                return true;
            });
        });
        const issueColumns = index => columns.filter(column => rowErrors(index)?.[column]);
        const placeholder = (index, column) => !firstOfOrder.value[index] && orderFields.includes(column) ? labels.same_as_order
            : (column === 'order_date' ? labels.today_default : '');
        function focusCell(key, column) {
            const input = document.querySelector(`[data-cell="${key}:${column}"]`);
            if (!input) return;
            input.scrollIntoView({ block: 'nearest', inline: 'center' });
            input.focus({ preventScroll: true });
        }
        function moveDown(position, column) {
            const next = pageRows.value[position + 1];
            if (next) focusCell(next.row.key, column);
        }
        const step = computed(() => rows.value.length ? 3 : (buyerId.value ? 2 : 1));
        const canSubmit = computed(() => rows.value.length > 0 && errorCells.value === 0 && !pending.value && !submitting.value && !!buyerId.value);

        watch([search, filter, perPage], () => { page.value = 1; kept.value = new Set(); });
        // Esc must not close the popup while orders are being created or while there are rows that would be lost.
        watch([submitting, () => rows.value.length], ([sending, count]) => emit('busy', sending || count > 0));
        watch(lastPage, last => { if (page.value > last) page.value = last; });

        function choose(candidate) {
            fileErrors.value = [];
            if (!candidate) return;
            if (!/\.xlsx$/i.test(candidate.name)) {
                fileErrors.value = [labels.wrong_type];
                return;
            }
            file.value = candidate;
        }
        function pick(event) {
            choose(event.target.files[0] ?? null);
        }
        function drop(event) {
            dragging.value = false;
            choose(event.dataTransfer?.files?.[0] ?? null);
        }
        function clearFile() {
            file.value = null;
            fileErrors.value = [];
            if (fileInput.value) fileInput.value.value = '';
        }
        function size(bytes) {
            return bytes >= 1048576 ? (bytes / 1048576).toFixed(1)+' MB' : Math.max(1, Math.round(bytes / 1024))+' KB';
        }
        async function upload() {
            if (!file.value || uploading.value) return;
            uploading.value = true;
            progress.value = 0;
            fileErrors.value = [];
            notice.value = '';
            const body = new FormData();
            body.append('file', file.value);
            try {
                const result = await uploadCatalog(urls.preview, body, csrf, value => { progress.value = value; });
                fileName.value = file.value?.name ?? null;
                rows.value = result.rows.map(row => ({ key: nextKey++, line: row.line, values: { ...row.values } }));
                errors.value = result.errors ?? {};
                search.value = '';
                filter.value = Object.keys(errors.value).length ? 'invalid' : 'all';
                page.value = 1;
            } catch (exception) {
                const messages = [401, 419].includes(exception.status) ? [] : Object.values(exception.errors || {}).flat();
                fileErrors.value = messages.length ? messages : [failure(exception)];
            } finally {
                uploading.value = false;
            }
        }
        function reset() {
            clearTimeout(timer);
            validateRequest?.abort();
            sequence++;
            pending.value = false;
            rows.value = [];
            errors.value = {};
            selected.value = [];
            file.value = null;
            notice.value = '';
            if (fileInput.value) fileInput.value.value = '';
        }
        function payload() {
            return rows.value.map(row => ({ line: row.line, values: row.values }));
        }
        function schedule(delay = 350) {
            pending.value = true;
            clearTimeout(timer);
            timer = setTimeout(revalidate, delay);
        }
        async function revalidate() {
            validateRequest?.abort();
            if (!rows.value.length) {
                errors.value = {};
                pending.value = false;
                return;
            }
            const request = new AbortController();
            validateRequest = request;
            const current = ++sequence;
            try {
                const result = await requestCatalog(urls.validate, { method: 'POST', body: { rows: payload() }, csrfToken: csrf, signal: request.signal });
                if (current === sequence) errors.value = result.errors ?? {};
            } catch (exception) {
                if (!request.signal.aborted) notice.value = failure(exception);
            } finally {
                if (current === sequence) pending.value = false;
            }
        }
        const selectedSet = computed(() => new Set(selected.value));
        const allVisibleSelected = computed(() => visible.value.length > 0 && visible.value.every(({ row }) => selectedSet.value.has(row.key)));
        const someVisibleSelected = computed(() => visible.value.some(({ row }) => selectedSet.value.has(row.key)));
        function toggleRow(key, checked) {
            selected.value = checked ? [...selected.value, key] : selected.value.filter(item => item !== key);
        }
        function toggleAll(checked) {
            const keys = visible.value.map(({ row }) => row.key);
            selected.value = checked ? [...new Set([...selected.value, ...keys])] : selected.value.filter(key => !keys.includes(key));
        }
        /**
         * Order-level fields live on the first row of each order. Before removing rows, hand any of those
         * values to the next remaining row of the same order so it does not suddenly look incomplete.
         */
        function removeKeys(remove) {
            const heads = new Map();
            for (const row of rows.value) {
                const reference = row.values.order_reference.trim().toLowerCase();
                if (!reference) continue;
                if (!heads.has(reference)) heads.set(reference, { values: { ...row.values }, moved: remove.has(row.key) });
                else if (!remove.has(row.key)) {
                    const head = heads.get(reference);
                    if (head.moved) {
                        orderFields.forEach(field => { if (!row.values[field].trim()) row.values[field] = head.values[field]; });
                        head.moved = false;
                    }
                }
            }
            rows.value = rows.value.filter(row => !remove.has(row.key));
            selected.value = selected.value.filter(key => !remove.has(key));
            errors.value = {};
            schedule(0);
        }
        function deleteSelected() {
            const remove = selectedSet.value;
            removeKeys(new Set(remove));
        }
        function nextError() {
            const position = visible.value.findIndex(({ index }) => rowErrors(index));
            const target = position >= 0 ? visible.value[position] : null;
            if (!target) {
                filter.value = 'invalid';
                return nextTick(nextError);
            }
            page.value = Math.floor(position / perPage.value) + 1;
            const column = columns.find(name => rowErrors(target.index)?.[name]);
            nextTick(() => focusCell(target.row.key, column));
        }

        // Lookups for the SKU and warehouse cells; ComboInput owns the dropdown itself.
        async function searchProducts(term, signal) {
            const url = new URL(urls.products, window.location.origin);
            url.searchParams.set('q', term);
            if (buyerId.value) url.searchParams.set('buyer_id', buyerId.value);
            return requestCatalog(url, { signal });
        }
        // Warehouses are few and already on the page, so they are filtered here rather than on the server.
        function searchWarehouses(term) {
            const needle = term.toLowerCase();
            return warehouses.filter(item => !needle || item.code.toLowerCase().includes(needle) || item.name.toLowerCase().includes(needle)).slice(0, 30);
        }
        function pickProduct(row, item) {
            row.values.sku = item.sku;
            if (!row.values.unit_price) row.values.unit_price = item.price;
            touch(row);
            schedule(0);
        }
        function pickWarehouse(row, item) {
            row.values.warehouse_code = item.code;
            touch(row);
            schedule(0);
        }
        const cellLabel = (row, index, column) => [labels.row+' '+row.line+' · '+labels.columns[column], rowErrors(index)?.[column]].filter(Boolean).join(' — ');

        function removeRow(index) {
            removeKeys(new Set([rows.value[index].key]));
        }
        async function submit() {
            if (!canSubmit.value) return;
            submitting.value = true;
            notice.value = '';
            try {
                const result = await requestCatalog(urls.submit, {
                    method: 'POST', csrfToken: csrf, body: { company_id: buyer.value.company_id, buyer_id: buyer.value.id, file_name: fileName.value, rows: payload() },
                });
                reset();
                submitting.value = false;
                emit('done', result.message);
            } catch (exception) {
                const found = exception.errors ?? {};
                const cells = Object.keys(found).every(key => /^\d+$/.test(key));
                if (exception.status === 422 && cells && Object.keys(found).length) {
                    errors.value = found;
                    filter.value = 'invalid';
                    notice.value = labels.still_invalid;
                } else {
                    notice.value = failure(exception);
                }
                submitting.value = false;
            }
        }
        onBeforeUnmount(() => {
            clearTimeout(timer);
            validateRequest?.abort();
        });

        return {
            labels, urls, companies, columns, required, number, fill, buyer, buyerId, fileInput, file,
            uploading, progress, fileErrors, rows, errors, pending, submitting, notice, search, filter, page, perPage, rowErrors,
            invalidRows, errorCells, validRows, orderCount, visible, lastPage, pageRows, pages, canSubmit,
            dragging, step, placeholder, issueColumns, focusCell, moveDown, choice, selected, selectedSet, allVisibleSelected, someVisibleSelected,
            toggleRow, toggleAll, deleteSelected, nextError, touch, searchProducts, searchWarehouses, pickProduct, pickWarehouse, cellLabel, pick, drop, clearFile, size, upload, reset, schedule, removeRow, submit,
        };
    },
    template: `
      <div :class="['boi', { 'boi-wide': rows.length }]">
        <header class="boi-head">
          <span class="boi-head-icon"><OrderIcon name="upload"/></span>
          <div class="boi-head-copy"><h2>{{ labels.title }}</h2><p>{{ labels.intro }}</p></div>
          <button type="button" class="boi-x" :aria-label="labels.close" :title="labels.close" :disabled="submitting" @click="$emit('close')"><OrderIcon name="close"/></button>
        </header>

        <ol class="boi-steps">
          <li v-for="(name, index) in [labels.step_customer, labels.step_upload, labels.step_review]" :key="index"
            :class="{ 'boi-step-done': step > index + 1, 'boi-step-current': step === index + 1 }" :aria-current="step === index + 1 ? 'step' : undefined">
            <span class="boi-step-dot"><OrderIcon v-if="step > index + 1" name="check"/><template v-else>{{ number(index + 1) }}</template></span>{{ name }}
          </li>
        </ol>

        <div class="boi-body">
          <template v-if="!rows.length">
            <section class="boi-card">
              <h3>{{ labels.step_customer }}</h3>
              <p class="boi-muted">{{ labels.customer_hint }}</p>
              <div class="boi-field">
                <span class="boi-field-label">{{ labels.buyer }}</span>
                <BuyerPicker v-model="buyer" :url="urls.buyers" :labels="labels"/>
              </div>
            </section>

            <section class="boi-card">
              <h3>{{ labels.step_upload }}</h3>
              <label v-if="!file" :class="['boi-drop', { 'boi-dragging': dragging }]" @dragenter.prevent="dragging=true" @dragover.prevent="dragging=true" @dragleave.prevent="dragging=false" @drop.prevent="drop">
                <input ref="fileInput" class="boi-file-input" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" @change="pick">
                <span class="boi-drop-icon"><OrderIcon name="upload"/></span>
                <strong>{{ labels.drop_title }}</strong>
                <span>{{ labels.drop_or }} <span class="boi-link">{{ labels.browse }}</span></span>
                <small>{{ labels.drop_hint }}</small>
              </label>
              <div v-else class="boi-file-chip">
                <span class="boi-file-icon"><OrderIcon name="document"/></span>
                <div><strong><bdi>{{ file.name }}</bdi></strong><small>{{ size(file.size) }}</small></div>
                <button type="button" class="boi-x" :aria-label="labels.remove_file" :title="labels.remove_file" :disabled="uploading" @click="clearFile"><OrderIcon name="close"/></button>
              </div>
              <div v-if="uploading" class="boi-progress" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100"><span :style="{ width: progress+'%' }"></span></div>
              <div v-if="fileErrors.length" class="boi-alert" role="alert"><ul><li v-for="(message,index) in fileErrors" :key="index">{{ message }}</li></ul></div>
              <p class="boi-template">{{ labels.template_hint }} <a :href="urls.template"><OrderIcon name="download"/> {{ labels.template }}</a></p>
            </section>
          </template>

          <template v-else>
            <div class="boi-customer-bar">
              <strong>{{ labels.importing_for }}</strong>
              <BuyerPicker v-model="buyer" :url="urls.buyers" :labels="labels" :disabled="submitting"/>
              <button type="button" class="ow-btn boi-replace" :disabled="submitting" @click="reset"><OrderIcon name="refresh"/> {{ labels.replace_file }}</button>
            </div>

            <div class="boi-metrics">
              <div class="boi-metric boi-metric-valid"><span class="boi-metric-icon"><OrderIcon name="check"/></span><div><strong>{{ number(validRows) }}</strong><span>{{ labels.valid_rows }}</span></div></div>
              <div :class="['boi-metric', errorCells ? 'boi-metric-error' : 'boi-metric-clear']"><span class="boi-metric-icon"><OrderIcon name="reject"/></span><div><strong>{{ number(errorCells) }}</strong><span>{{ labels.error_cells }}</span></div></div>
              <div class="boi-metric"><span class="boi-metric-icon"><OrderIcon name="box"/></span><div><strong>{{ number(rows.length) }}</strong><span>{{ labels.total_rows }} · {{ fill(labels.orders_in_file, { count: number(orderCount) }) }}</span></div></div>
            </div>

            <div class="boi-toolbar">
              <div class="ow-search boi-grid-search"><OrderIcon name="search"/><EditableText v-model="search" :placeholder="labels.search" :label="labels.search" role="searchbox"/></div>
              <div class="boi-segment" role="group">
                <button v-for="key in ['all','valid','invalid']" :key="key" type="button" :aria-pressed="filter===key" @click="filter=key">
                  {{ labels['filter_'+key] }}<span class="boi-count">{{ number(key==='all' ? rows.length : key==='valid' ? validRows : invalidRows) }}</span>
                </button>
              </div>
              <span v-if="pending" class="boi-checking" role="status"><span class="boi-spinner"></span>{{ labels.validating }}</span>
            </div>
            <div v-if="notice" class="boi-alert" role="alert">{{ notice }}</div>
            <div v-if="selected.length" class="boi-bulk" role="region" :aria-label="labels.delete_selected">
              <strong>{{ fill(labels.selected, { count: number(selected.length) }) }}</strong>
              <button type="button" class="ow-btn ow-danger" :disabled="submitting" @click="deleteSelected"><OrderIcon name="close"/> {{ labels.delete_selected }}</button>
              <button type="button" class="ow-btn" @click="selected = []">{{ labels.clear_selection }}</button>
            </div>

            <div class="boi-grid-wrap" role="region" :aria-label="labels.title" tabindex="0">
              <table class="boi-grid">
                <thead><tr>
                  <th class="boi-sticky boi-check"><input type="checkbox" :checked="allVisibleSelected" :indeterminate.prop="!allVisibleSelected && someVisibleSelected"
                    :aria-label="labels.select_all" :title="labels.select_all" :disabled="submitting || !visible.length" @change="toggleAll($event.target.checked)"></th>
                  <th class="boi-sticky boi-sticky-row">{{ labels.row }}</th><th>{{ labels.status }}</th><th>{{ labels.issues }}</th>
                  <th v-for="column in columns" :key="column">{{ labels.columns[column] }}<span v-if="required.includes(column)" class="boi-required" aria-hidden="true">*</span></th>
                  <th><span class="boi-sr">{{ labels.remove_row }}</span></th>
                </tr></thead>
                <tbody>
                   <tr v-for="({ row, index }, position) in pageRows" :key="row.key" :class="{ 'boi-row-invalid': rowErrors(index), 'boi-row-selected': selectedSet.has(row.key) }">
                    <td class="boi-sticky boi-check"><input type="checkbox" :checked="selectedSet.has(row.key)" :aria-label="fill(labels.select_row, { row: row.line })" :disabled="submitting" @change="toggleRow(row.key, $event.target.checked)"></td>
                    <th class="boi-sticky boi-sticky-row" scope="row">{{ number(row.line) }}</th>
                    <td><span :class="['boi-status', rowErrors(index) ? 'boi-status-error' : 'boi-status-valid']">{{ rowErrors(index) ? labels.invalid : labels.valid }}</span></td>
                    <td class="boi-issues"><div class="boi-issue-list">
                      <button v-for="column in issueColumns(index).slice(0, 3)" :key="column" type="button" class="boi-issue" :title="rowErrors(index)[column]" @click="focusCell(row.key, column)">{{ labels.columns[column] }}</button>
                      <button v-if="issueColumns(index).length > 3" type="button" class="boi-issue boi-issue-more" :title="issueColumns(index).slice(3).map(column => labels.columns[column]).join(', ')"
                        @click="focusCell(row.key, issueColumns(index)[3])">+{{ number(issueColumns(index).length - 3) }}</button>
                      <span v-if="!rowErrors(index)" class="boi-dash">—</span>
                    </div></td>
                    <td v-for="column in columns" :key="column" :class="['boi-cell', { 'boi-cell-invalid': rowErrors(index)?.[column], 'boi-cell-wide': ['delivery_address','warehouse_code','notes'].includes(column) }]">
                      <ComboInput v-if="column==='sku'" v-model="row.values.sku" :cell="row.key+':sku'" :search="searchProducts" :item-key="item => item.sku"
                        :label="cellLabel(row, index, 'sku')" :placeholder="labels.search_products" :invalid="!!rowErrors(index)?.sku" :disabled="submitting"
                        :empty-text="labels.no_products" :loading-text="labels.validating" @input="touch(row)" @pick="item => pickProduct(row, item)" @enter="moveDown(position, 'sku')"
                        v-slot="{ item }">
                        <img v-if="item.image" :src="item.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                        <span class="boi-picker-copy"><strong>{{ item.name }}</strong><small><bdi>{{ item.sku }}</bdi> · {{ item.price }}<template v-if="item.stock !== null"> · {{ fill(labels.stock, { count: number(item.stock) }) }}</template></small></span>
                      </ComboInput>
                      <ComboInput v-else-if="column==='warehouse_code'" v-model="row.values.warehouse_code" :cell="row.key+':warehouse_code'" :search="searchWarehouses" :item-key="item => item.code"
                        :label="cellLabel(row, index, 'warehouse_code')" :placeholder="placeholder(index, column) || labels.search_warehouses" :invalid="!!rowErrors(index)?.warehouse_code" :disabled="submitting"
                        :empty-text="labels.no_warehouses" :loading-text="labels.validating" :delay="0" @input="touch(row)" @pick="item => pickWarehouse(row, item)" @enter="moveDown(position, 'warehouse_code')"
                        v-slot="{ item }">
                        <span class="boi-picker-blank"><OrderIcon name="building"/></span>
                        <span class="boi-picker-copy"><strong>{{ item.name }}</strong><small><bdi>{{ item.code }}</bdi></small></span>
                      </ComboInput>
                      <EditableText v-else v-model="row.values[column]" :cell="row.key+':'+column" :placeholder="placeholder(index, column)" :label="cellLabel(row, index, column)"
                        :invalid="!!rowErrors(index)?.[column]" :disabled="submitting" @input="touch(row)" @enter="moveDown(position, column)"/>
                      <small v-if="rowErrors(index)?.[column]">{{ rowErrors(index)[column] }}</small>
                    </td>
                    <td><button type="button" class="boi-row-remove" :aria-label="labels.remove_row" :title="labels.remove_row" :disabled="submitting" @click="removeRow(index)"><OrderIcon name="close"/></button></td>
                  </tr>
                </tbody>
              </table>
              <p v-if="!visible.length" class="boi-empty">{{ labels.no_matches }}</p>
            </div>


            <div class="boi-pagination">
              <p>{{ fill(labels.results, { first: number(visible.length ? (page-1)*perPage+1 : 0), last: number(Math.min(page*perPage, visible.length)), total: number(visible.length) }) }}</p>
              <div class="ow-tools">
                <select v-model.number="perPage" :aria-label="labels.per_page"><option v-for="size in [25,50,100]" :key="size" :value="size">{{ number(size) }} {{ labels.per_page }}</option></select>
                <button type="button" class="ow-btn" :aria-label="labels.previous" :disabled="page<=1" @click="page--">‹</button>
                <button v-for="target in pages" :key="target" type="button" :class="['ow-btn',{'ow-primary':target===page}]" :aria-current="target===page?'page':undefined" @click="page=target">{{ number(target) }}</button>
                <button type="button" class="ow-btn" :aria-label="labels.next" :disabled="page>=lastPage" @click="page++">›</button>
              </div>
            </div>
          </template>
        </div>

        <footer class="boi-foot">
          <div v-if="rows.length" class="boi-foot-status" role="status">
            <template v-if="pending"><span class="boi-spinner"></span>{{ labels.validating }}</template>
            <template v-else-if="errorCells">
              <span class="boi-dot boi-dot-error"></span><strong>{{ choice(labels.cells_to_fix, errorCells) }}</strong>
              <button type="button" class="ow-btn boi-next-error" @click="nextError">{{ labels.next_error }}</button>
            </template>
            <template v-else-if="!buyerId"><span class="boi-dot boi-dot-warn"></span>{{ labels.submit_hint_buyer }}</template>
            <template v-else><span class="boi-dot boi-dot-ok"></span><strong>{{ fill(labels.all_valid, { count: number(rows.length) }) }}</strong></template>
          </div>
          <button type="button" class="ow-btn" :disabled="submitting" @click="$emit('close')">{{ labels.cancel }}</button>
          <button v-if="!rows.length" type="button" class="ow-btn ow-primary" :disabled="!file || uploading" @click="upload">
            <OrderIcon name="upload"/> {{ uploading ? labels.uploading+' '+progress+'%' : labels.upload }}
          </button>
          <button v-else type="button" class="ow-btn ow-primary" :disabled="!canSubmit" @click="submit">
            <OrderIcon name="check"/> {{ submitting ? labels.submitting : fill(labels.submit, { count: number(orderCount) }) }}
          </button>
        </footer>
      </div>
    `,
};
