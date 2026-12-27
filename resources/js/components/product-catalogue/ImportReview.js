import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { requestCatalog } from '../catalog/api.js';
import OrderIcon from '../orders/OrderIcon.js';
import EditableText from '../orders/EditableText.js';

const wide = ['name_en', 'name_ar', 'description_en', 'description_ar', 'vendor_remarks'];

/**
 * Review step of a new-product import. Works like the order import grid: every cell is editable, each
 * change is checked on the server by itself, and rows can be filtered, removed and stepped through by error.
 */
export default {
    components: { OrderIcon, EditableText },
    props: ['config', 'batch', 'initial', 'url', 'message', 'error', 'submitting', 'closable'],
    emits: ['submit', 'replace', 'close'],
    setup(props, { emit }) {
        const { config } = props;
        const { editor, labels } = config;
        const grid = editor.labels;
        const ui = labels.import_ui;
        const int = new Intl.NumberFormat(document.documentElement.lang || 'en');
        const number = value => int.format(value ?? 0);
        const fill = (text, values) => text.replace(/:([a-z]+)/g, (match, key) => values[key] ?? match);
        // Picks the right branch of a Laravel-style "{1} one|[2,*] many" string.
        const choice = (text, count) => {
            const parts = text.split('|');
            return parts[count === 1 ? 0 : parts.length - 1].replace(/^(\{\d+\}|\[[^\]]*\])\s*/, '').replace(':count', number(count));
        };
        const failure = exception => [401, 419].includes(exception?.status) ? grid.session_expired
            : (Object.values(exception?.errors || {}).flat()[0] ?? labels.failed);

        // Columns that need fixing come first, so they are in view without scrolling; the rest follow the template.
        const fields = [...editor.fields, ...(props.initial.some(row => row.input.available !== undefined) ? ['available'] : [])];
        const broken = fields.filter(field => props.initial.some(row => row.errors[field]));
        const columns = [...broken, ...fields.filter(field => !broken.includes(field))];
        const values = input => Object.fromEntries(columns.map(column => [column, String(input[column] ?? '')]));
        const rows = ref(props.initial.filter(row => row.status !== 'applied').map(row => ({
            id: row.id, line: row.number, status: row.status, errors: { ...row.errors }, values: values(row.input), saved: values(row.input), checking: false,
        })));

        const invalid = row => row.status === 'invalid';
        const invalidRows = computed(() => rows.value.filter(invalid).length);
        const validRows = computed(() => rows.value.length - invalidRows.value);
        const errorCells = computed(() => rows.value.reduce((count, row) => count + Object.keys(row.errors).length, 0));
        const issueColumns = row => columns.filter(column => row.errors[column]);
        const otherIssues = row => Object.keys(row.errors).filter(field => !columns.includes(field)).flatMap(field => row.errors[field]);
        const notice = ref('');

        // Filters and pages. Rows edited under a filter stay listed until the filter changes, so a row never vanishes while it is being fixed.
        const search = ref('');
        const filter = ref(invalidRows.value ? 'invalid' : 'all');
        const page = ref(1);
        const perPage = ref(25);
        const kept = ref(new Set());
        const visible = computed(() => {
            const term = search.value.trim().toLowerCase();
            return rows.value.filter(row => {
                if (kept.value.has(row.id)) return true;
                if (filter.value === 'valid' && invalid(row) || filter.value === 'invalid' && !invalid(row)) return false;
                return !term || String(row.line).includes(term) || columns.some(column => shown(row, column).toLowerCase().includes(term));
            });
        });
        const lastPage = computed(() => Math.max(1, Math.ceil(visible.value.length / perPage.value)));
        const pageRows = computed(() => visible.value.slice((page.value - 1) * perPage.value, page.value * perPage.value));
        watch([search, filter, perPage], () => { page.value = 1; kept.value = new Set(); });
        watch(lastPage, last => { if (page.value > last) page.value = last; });

        const lists = { primary_category_id: editor.categories, brand_id: editor.brands, unit_id: editor.units, subcategory_id: editor.subcategories,
            available: [{ id: '1', name: labels.yes }, { id: '0', name: labels.no }] };
        function options(row, column) {
            const list = column === 'subcategory_id' ? lists[column].filter(option => option.parent === row.values.primary_category_id) : lists[column];
            const current = row.values[column];
            return current !== '' && !list.some(option => option.id === current) ? [{ id: current, name: fill(ui.unknown, { id: current }) }, ...list] : list;
        }
        const shown = (row, column) => lists[column]?.find(option => option.id === row.values[column])?.name ?? row.values[column];

        // Checking: shortly after typing stops, or at once after a dropdown choice.
        const timers = new Map();
        const checks = new Map();
        const waiting = ref(0);
        const changed = row => columns.some(column => row.values[column] !== row.saved[column]);
        const pending = computed(() => waiting.value > 0 || rows.value.some(row => row.checking));
        const listed = row => rows.value.some(entry => entry.id === row.id);
        let closed = false;
        function clearTimer(id) {
            clearTimeout(timers.get(id));
            timers.delete(id);
            waiting.value = timers.size;
        }
        function touch(row, delay = 350) {
            if (!kept.value.has(row.id)) kept.value = new Set([...kept.value, row.id]);
            clearTimer(row.id);
            timers.set(row.id, setTimeout(() => check(row), delay));
            waiting.value = timers.size;
        }
        // Correcting or removing a row can also settle the rows that repeated its SKU or barcode.
        function settle(rechecked) {
            (rechecked ?? []).forEach(result => {
                const row = rows.value.find(entry => entry.id === result.id);
                if (row) Object.assign(row, { status: result.status, errors: { ...result.errors } });
            });
        }
        function check(row, force = false) {
            clearTimer(row.id);
            if (checks.has(row.id)) return checks.get(row.id);
            if (closed || !listed(row) || !force && !changed(row)) return Promise.resolve();
            const input = { ...row.values };
            row.checking = true;
            const request = requestCatalog(`${props.url}/rows/${row.id}`, { method: 'POST', body: { input }, csrfToken: config.csrf }).then(result => {
                notice.value = '';
                Object.assign(row, { saved: input, status: result.row.status, errors: { ...result.row.errors } });
                settle(result.rechecked);
            }).catch(exception => { notice.value = failure(exception); }).finally(() => {
                row.checking = false;
                checks.delete(row.id);
                // Typing went on while this was being checked.
                if (!closed && !notice.value && listed(row) && changed(row) && !timers.has(row.id)) touch(row);
            });
            checks.set(row.id, request);
            return request;
        }
        onBeforeUnmount(() => { closed = true; timers.forEach(clearTimeout); });

        const removing = ref(false);
        const locked = computed(() => props.submitting || removing.value);
        const selected = ref([]);
        const allVisibleSelected = computed(() => visible.value.length > 0 && visible.value.every(row => selected.value.includes(row.id)));
        const someVisibleSelected = computed(() => visible.value.some(row => selected.value.includes(row.id)));
        function toggleRow(id, checked) {
            selected.value = checked ? [...selected.value, id] : selected.value.filter(item => item !== id);
        }
        function toggleAll(checked) {
            const ids = visible.value.map(row => row.id);
            selected.value = checked ? [...new Set([...selected.value, ...ids])] : selected.value.filter(id => !ids.includes(id));
        }
        async function remove(ids) {
            if (locked.value || !ids.length) return;
            removing.value = true;
            notice.value = '';
            try {
                ids.forEach(clearTimer);
                await Promise.all(ids.map(id => checks.get(id)));
                const result = await requestCatalog(`${props.url}/remove-rows`, { method: 'POST', body: { ids }, csrfToken: config.csrf });
                rows.value = rows.value.filter(row => !ids.includes(row.id));
                selected.value = selected.value.filter(id => !ids.includes(id));
                settle(result.rechecked);
                if (!rows.value.length) emit('replace');
            } catch (exception) {
                notice.value = failure(exception);
            } finally {
                removing.value = false;
            }
        }

        function focusCell(id, column) {
            const cell = document.querySelector(`[data-cell="${id}:${column}"]`);
            if (!cell) return;
            cell.scrollIntoView({ block: 'nearest', inline: 'center' });
            cell.focus({ preventScroll: true });
        }
        function moveDown(position, column) {
            const next = pageRows.value[position + 1];
            if (next) focusCell(next.id, column);
        }
        function nextError() {
            const position = visible.value.findIndex(invalid);
            if (position < 0) {
                search.value = '';
                filter.value = 'invalid';
                if (invalidRows.value) nextTick(nextError);
                return;
            }
            page.value = Math.floor(position / perPage.value) + 1;
            const row = visible.value[position];
            nextTick(() => focusCell(row.id, issueColumns(row)[0] ?? columns[0]));
        }
        async function submit() {
            if (locked.value) return;
            const open = rows.value.filter(row => row.checking || changed(row));
            for (const row of open) {
                await checks.get(row.id);
                await check(row);
                if (notice.value) return;
            }
            if (open.some(invalid)) {
                notice.value = ui.still_errors;
                return;
            }
            emit('submit');
        }

        return {
            labels, grid, ui, number, fill, choice, columns, wide, lists, rows, invalid, invalidRows, validRows, errorCells, issueColumns, otherIssues, notice,
            search, filter, page, perPage, visible, lastPage, pageRows, options, touch, check, pending, locked, selected, allVisibleSelected, someVisibleSelected,
            toggleRow, toggleAll, remove, focusCell, moveDown, nextError, submit,
        };
    },
    template: `
      <div class="boi-body">
        <div class="boi-customer-bar"><OrderIcon name="document"/><strong><bdi>{{ batch.filename }}</bdi></strong><span v-if="batch.target_vendor_name">{{ labels.fields.vendor_id }}: <bdi>{{ batch.target_vendor_name }}</bdi></span>
          <span class="pim-links"><template v-if="config.download"><a :href="url+'/original'">{{ labels.original_file }}</a><a v-if="invalidRows" :href="url+'/errors'">{{ labels.error_report }}</a></template></span>
          <button type="button" class="ow-btn" :disabled="locked" @click="$emit('replace')"><OrderIcon name="refresh"/> {{ grid.replace_file }}</button></div>

        <div class="boi-metrics">
          <div class="boi-metric boi-metric-valid"><span class="boi-metric-icon"><OrderIcon name="check"/></span><div><strong>{{ number(validRows) }}</strong><span>{{ grid.valid_rows }}</span></div></div>
          <div :class="['boi-metric', errorCells ? 'boi-metric-error' : 'boi-metric-clear']"><span class="boi-metric-icon"><OrderIcon name="reject"/></span><div><strong>{{ number(errorCells) }}</strong><span>{{ grid.error_cells }}</span></div></div>
          <div class="boi-metric"><span class="boi-metric-icon"><OrderIcon name="box"/></span><div><strong>{{ number(rows.length) }}</strong><span>{{ grid.total_rows }}</span></div></div>
        </div>

        <div class="boi-toolbar">
          <div class="ow-search boi-grid-search"><OrderIcon name="search"/><EditableText v-model="search" :placeholder="grid.search" :label="grid.search" role="searchbox"/></div>
          <div class="boi-segment" role="group">
            <button v-for="key in ['all','valid','invalid']" :key="key" type="button" :aria-pressed="filter===key" @click="filter=key">
              {{ grid['filter_'+key] }}<span class="boi-count">{{ number(key==='all' ? rows.length : key==='valid' ? validRows : invalidRows) }}</span></button>
          </div>
          <span v-if="pending" class="boi-checking" role="status"><span class="boi-spinner"></span>{{ grid.validating }}</span>
        </div>
        <div v-if="notice || error || message" class="boi-alert" role="alert">{{ notice || error || message }}</div>
        <div v-if="selected.length" class="boi-bulk" role="region" :aria-label="grid.delete_selected">
          <strong>{{ fill(grid.selected, { count: number(selected.length) }) }}</strong>
          <button type="button" class="ow-btn ow-danger" :disabled="locked" @click="remove([...selected])"><OrderIcon name="close"/> {{ grid.delete_selected }}</button>
          <button type="button" class="ow-btn" @click="selected = []">{{ grid.clear_selection }}</button>
        </div>

        <div class="boi-grid-wrap" role="region" :aria-label="ui.step_review" tabindex="0">
          <table class="boi-grid">
            <thead><tr>
              <th class="boi-sticky boi-check"><input type="checkbox" :checked="allVisibleSelected" :indeterminate.prop="!allVisibleSelected && someVisibleSelected"
                :aria-label="grid.select_all" :title="grid.select_all" :disabled="locked || !visible.length" @change="toggleAll($event.target.checked)"></th>
              <th class="boi-sticky boi-sticky-row">{{ grid.row }}</th><th>{{ grid.status }}</th><th>{{ grid.issues }}</th>
              <th v-for="column in columns" :key="column">{{ labels.fields[column] ?? column }}</th>
              <th><span class="boi-sr">{{ grid.remove_row }}</span></th>
            </tr></thead>
            <tbody>
              <tr v-for="(row, position) in pageRows" :key="row.id" :class="{ 'boi-row-invalid': invalid(row), 'boi-row-selected': selected.includes(row.id) }">
                <td class="boi-sticky boi-check"><input type="checkbox" :checked="selected.includes(row.id)" :aria-label="fill(grid.select_row, { row: row.line })" :disabled="locked" @change="toggleRow(row.id, $event.target.checked)"></td>
                <th class="boi-sticky boi-sticky-row" scope="row">{{ number(row.line) }}</th>
                <td><span :class="['boi-status', invalid(row) ? 'boi-status-error' : 'boi-status-valid']">{{ invalid(row) ? grid.invalid : grid.valid }}</span></td>
                <td class="boi-issues"><div class="boi-issue-list">
                  <button v-for="column in issueColumns(row).slice(0, 3)" :key="column" type="button" class="boi-issue" :title="row.errors[column].join(' · ')" @click="focusCell(row.id, column)">{{ labels.fields[column] ?? column }}</button>
                  <button v-if="issueColumns(row).length > 3" type="button" class="boi-issue boi-issue-more" @click="focusCell(row.id, issueColumns(row)[3])">+{{ number(issueColumns(row).length - 3) }}</button>
                  <template v-if="otherIssues(row).length"><small class="pim-error">{{ otherIssues(row).join(' · ') }}</small><button type="button" class="boi-issue" :disabled="locked" @click="check(row, true)">{{ ui.check_again }}</button></template>
                  <span v-if="!invalid(row)" class="boi-dash">—</span>
                </div></td>
                <td v-for="column in columns" :key="column" :class="['boi-cell', { 'boi-cell-invalid': row.errors[column], 'boi-cell-wide': wide.includes(column) }]">
                  <select v-if="lists[column]" v-model="row.values[column]" :data-cell="row.id+':'+column" :disabled="locked" :aria-label="grid.row+' '+row.line+' · '+(labels.fields[column] ?? column)" :aria-invalid="!!row.errors[column]" @change="touch(row, 0)">
                    <option value="">{{ ui.none }}</option><option v-for="option in options(row, column)" :key="option.id" :value="option.id">{{ option.name }}</option></select>
                  <EditableText v-else v-model="row.values[column]" :cell="row.id+':'+column" :label="grid.row+' '+row.line+' · '+(labels.fields[column] ?? column)" :invalid="!!row.errors[column]" :disabled="locked" @input="touch(row)" @enter="moveDown(position, column)"/>
                  <small v-if="row.errors[column]">{{ row.errors[column].join(' · ') }}</small>
                </td>
                <td><button type="button" class="boi-row-remove" :aria-label="grid.remove_row" :title="grid.remove_row" :disabled="locked" @click="remove([row.id])"><OrderIcon name="close"/></button></td>
              </tr>
            </tbody>
          </table>
          <p v-if="!visible.length" class="boi-empty">{{ grid.no_matches }}</p>
        </div>

        <div class="boi-pagination">
          <p>{{ fill(grid.results, { first: number(visible.length ? (page-1)*perPage+1 : 0), last: number(Math.min(page*perPage, visible.length)), total: number(visible.length) }) }}</p>
          <div class="ow-tools">
            <select v-model.number="perPage" :aria-label="grid.per_page"><option v-for="size in [25,50,100]" :key="size" :value="size">{{ number(size) }} {{ grid.per_page }}</option></select>
            <button type="button" class="ow-btn" :aria-label="grid.previous" :disabled="page<=1" @click="page--">‹</button>
            <button v-for="target in lastPage" :key="target" type="button" :class="['ow-btn',{'ow-primary':target===page}]" :aria-current="target===page?'page':undefined" @click="page=target">{{ number(target) }}</button>
            <button type="button" class="ow-btn" :aria-label="grid.next" :disabled="page>=lastPage" @click="page++">›</button>
          </div>
        </div>
      </div>
      <footer class="boi-foot">
        <div class="boi-foot-status" role="status">
          <template v-if="pending"><span class="boi-spinner"></span>{{ grid.validating }}</template>
          <template v-else-if="errorCells"><span class="boi-dot boi-dot-error"></span><strong>{{ choice(grid.cells_to_fix, errorCells) }}</strong>
            <button type="button" class="ow-btn boi-next-error" @click="nextError">{{ grid.next_error }}</button><span v-if="validRows" class="pim-skip">{{ ui.skip_note }}</span></template>
          <template v-else><span class="boi-dot boi-dot-ok"></span><strong>{{ fill(ui.all_valid, { count: number(rows.length) }) }}</strong></template>
        </div>
        <button v-if="closable" type="button" class="ow-btn" :disabled="submitting" @click="$emit('close')">{{ labels.cancel }}</button>
        <button type="button" class="ow-btn ow-primary" :disabled="locked || pending || !validRows" @click="submit"><OrderIcon name="check"/> {{ submitting ? ui.importing : fill(ui.add, { count: number(validRows) }) }}</button>
      </footer>
    `,
};
