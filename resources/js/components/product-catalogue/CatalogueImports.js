import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { catalogUrl, requestCatalog } from '../catalog/api.js';
import OrderIcon from '../orders/OrderIcon.js';
import '../orders/order-workspace.css';
import '../orders/bulk-order-import.css';
import './catalogue-imports.css';

const running = ['uploaded', 'validating', 'queued', 'processing'];

export default {
    components: { OrderIcon },
    props: { config: { type: Object, required: true }, closable: Boolean },
    emits: ['imported', 'close'],
    setup({ config }, { emit }) {
        const { labels, urls, mode } = config;
        const kind = ref(mode === 'bulk' ? 'light' : 'new');
        const file = ref(null);
        const needsVendor = mode === 'new' && Array.isArray(config.vendors);
        const vendorId = ref('');
        const batch = ref(null);
        const history = ref(null);
        const rows = ref(null);
        const execution = ref('partial');
        const busy = ref(false);
        const error = ref('');
        let timer;
        let generation = 0;

        const api = (url, opts = {}) => requestCatalog(url, { ...opts, csrfToken: config.csrf });
        const templateUrl = computed(() => catalogUrl(urls.template, { kind: kind.value }).toString());
        const atomicAvailable = computed(() => batch.value && batch.value.failed === 0 && batch.value.total <= config.atomicLimit);
        const isRunning = computed(() => running.includes(batch.value?.status));
        const isNew = computed(() => batch.value?.kind === 'new');
        const showCost = computed(() => rows.value?.data.some(row => row.input.vendor_cost !== undefined));
        const message = computed(() => {
            const record = batch.value;
            const text = isNew.value && !record.processing_error && labels.import_message[record.status];
            if (!text) return '';
            const values = { ready: record.total - record.failed - record.skipped, total: record.total, added: record.successful, failed: record.failed };
            return text.replace(/:(ready|total|added|failed)/g, (match, key) => values[key]);
        });
        const productName = row => (document.documentElement.lang === 'ar' ? row.input.name_ar || row.input.name_en : row.input.name_en || row.input.name_ar) || '—';
        const amount = input => input === undefined || Number.isNaN(Number(input)) ? input ?? '—' : Number(input).toFixed(2);
        const fail = exception => Object.values(exception.errors || {}).flat()[0] || labels.failed;

        const ui = labels.import_ui;
        const fill = (text, values) => text.replace(/:([a-z]+)/g, (match, key) => values[key] ?? match);
        const title = labels[mode === 'new' ? 'import_new' : mode === 'bulk' ? 'import_bulk' : 'import_history'];
        const steps = [...(mode === 'bulk' ? [ui.step_type] : needsVendor ? [ui.step_vendor] : []), ui.step_upload, ui.step_review];
        const step = computed(() => batch.value ? steps.length : needsVendor && !vendorId.value ? 1 : steps.length - 1);
        const hint = computed(() => {
            const vendorMissing = needsVendor && !vendorId.value;
            return vendorMissing && !file.value ? ui.need_both : vendorMissing ? ui.need_vendor : !file.value ? ui.need_file : ui.ready_check;
        });
        const ready = computed(() => batch.value ? batch.value.total - batch.value.failed - batch.value.skipped : 0);
        const invalidIds = ref([]);
        const selected = ref([]);
        const canRemove = computed(() => mode !== 'history' && isNew.value && ['ready', 'validation_failed'].includes(batch.value.status));
        const has = ids => ids.length > 0 && ids.every(id => selected.value.includes(id));
        const pageIds = computed(() => rows.value?.data.map(row => row.id) ?? []);
        const toggle = (ids, checked) => {
            const rest = selected.value.filter(id => !ids.includes(id));
            selected.value = checked ? [...rest, ...ids] : rest;
        };
        const dragging = ref(false);
        const size = bytes => bytes < 1048576 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1048576).toFixed(1)} MB`;

        function attach(event) {
            dragging.value = false;
            error.value = '';
            const chosen = event.target.files?.[0] ?? event.dataTransfer?.files?.[0] ?? null;
            if (!chosen) return;
            if (!/\.xlsx$/i.test(chosen.name)) error.value = ui.not_excel;
            else if (chosen.size > config.limits.mb * 1048576) error.value = fill(ui.too_large, config.limits);
            else file.value = chosen;
        }

        async function loadHistory(page = 1) {
            try {
                history.value = await api(catalogUrl(urls.index, { page }));
            } catch (exception) {
                error.value = fail(exception);
            }
        }

        async function show(id, page = 1) {
            clearTimeout(timer);
            const sequence = ++generation;
            try {
                const result = await api(catalogUrl(`${urls.index}/${id}`, { page }));
                if (sequence !== generation) return;
                const finished = batch.value?.id === result.batch.id && !batch.value.finished_at && result.batch.finished_at;
                batch.value = result.batch;
                rows.value = result.rows;
                invalidIds.value = result.invalid_ids ?? [];
                if (isRunning.value) timer = setTimeout(() => show(id, page), 1800);
                else if (finished && result.batch.successful) emit('imported');
            } catch (exception) {
                if (sequence === generation) error.value = fail(exception);
            }
        }

        function clearBatch() {
            generation++;
            clearTimeout(timer);
            batch.value = null;
            selected.value = [];
            rows.value = null;
            file.value = null;
            error.value = '';
            if (mode === 'history') loadHistory();
        }

        async function upload() {
            if (!file.value || busy.value || (needsVendor && !vendorId.value)) return;
            busy.value = true;
            error.value = '';
            const body = new FormData();
            body.append('kind', kind.value);
            body.append('file', file.value);
            if (needsVendor) body.append('vendor_id', vendorId.value);
            try {
                const record = await api(urls.store, { method: 'POST', body });
                await show(record.id);
            } catch (exception) {
                error.value = fail(exception);
            } finally {
                busy.value = false;
            }
        }

        async function removeSelected() {
            if (busy.value || !selected.value.length) return;
            busy.value = true;
            error.value = '';
            try {
                const record = await api(`${urls.index}/${batch.value.id}/remove-rows`, { method: 'POST', body: { ids: selected.value } });
                selected.value = [];
                if (record.total) await show(record.id);
                else clearBatch();
            } catch (exception) {
                error.value = fail(exception);
            } finally {
                busy.value = false;
            }
        }

        async function confirm() {
            if (busy.value) return;
            busy.value = true;
            error.value = '';
            try {
                await api(`${urls.index}/${batch.value.id}/confirm`, { method: 'POST', body: { mode: execution.value } });
                await show(batch.value.id);
            } catch (exception) {
                error.value = fail(exception);
            } finally {
                busy.value = false;
            }
        }

        function value(field, current) {
            if (current === null || current === undefined || current === '') return '—';
            if (['vendor_cost', 'price'].includes(field)) return (Number(current) / 100).toFixed(2);
            if (typeof current === 'boolean') return current ? labels.yes : labels.no;
            return current;
        }

        onMounted(() => { if (mode === 'history') loadHistory(); });
        onBeforeUnmount(() => { generation++; clearTimeout(timer); });

        return {
            labels, urls, config, mode, kind, needsVendor, vendorId, file, batch, history, rows, execution, busy, error, templateUrl,
            invalidIds, selected, canRemove, has, pageIds, toggle, removeSelected, ui, fill, title, steps, step, hint, ready, dragging, size, isNew, showCost, message, productName, amount, atomicAvailable, isRunning, attach, loadHistory, show, clearBatch, upload, confirm, value,
        };
    },
    template: `
      <div class="ow boi pim">
        <header class="boi-head">
          <span class="boi-head-icon"><OrderIcon :name="mode === 'history' ? 'clock' : 'upload'"/></span>
          <div class="boi-head-copy"><h2>{{ title }}</h2><p>{{ ui['intro_'+mode] }}</p></div>
          <button v-if="closable" type="button" class="boi-x" :aria-label="labels.close" :title="labels.close" @click="$emit('close')"><OrderIcon name="close"/></button>
        </header>
        <ol v-if="mode !== 'history'" class="boi-steps">
          <li v-for="(name,index) in steps" :key="name" :class="{ 'boi-step-done': step > index+1, 'boi-step-current': step === index+1 }" :aria-current="step === index+1 ? 'step' : undefined">
            <span class="boi-step-dot"><OrderIcon v-if="step > index+1" name="check"/><template v-else>{{ index+1 }}</template></span>{{ name }}</li>
        </ol>

        <form v-if="mode !== 'history' && !batch" class="pim-form" @submit.prevent="upload">
          <div class="boi-body">
            <section v-if="needsVendor" class="boi-card">
              <h3><label for="pim-vendor">{{ labels.import_vendor }}</label></h3><p class="boi-muted">{{ labels.import_vendor_hint }}</p>
              <select id="pim-vendor" v-model="vendorId" class="pim-select" required><option value="" disabled>{{ labels.import_vendor_choose }}</option>
                <option v-for="vendor in config.vendors" :key="vendor.id" :value="vendor.id">{{ vendor.name }}</option></select>
            </section>
            <section v-if="mode === 'bulk'" class="boi-card">
              <h3><label for="pim-kind">{{ ui.step_type }}</label></h3>
              <select id="pim-kind" v-model="kind" class="pim-select"><option value="light">{{ labels.light_template }}</option><option value="extended">{{ labels.extended_template }}</option></select>
            </section>
            <section class="boi-card">
              <h3>{{ ui.step_upload }}</h3>
              <p class="boi-template pim-template">{{ ui.template_hint }} <a :href="templateUrl"><OrderIcon name="download"/> {{ labels.download_template }}</a></p>
              <label v-if="!file" :class="['boi-drop', { 'boi-dragging': dragging }]" @dragenter.prevent="dragging=true" @dragover.prevent="dragging=true" @dragleave.prevent="dragging=false" @drop.prevent="attach">
                <input class="boi-file-input" type="file" accept=".xlsx" :aria-label="labels.upload_file" @change="attach">
                <span class="boi-drop-icon"><OrderIcon name="upload"/></span><strong>{{ ui.drop_title }}</strong>
                <span>{{ ui.drop_or }} <span class="boi-link">{{ ui.browse }}</span></span><small>{{ fill(ui.drop_hint, config.limits) }}</small>
              </label>
              <div v-else class="boi-file-chip"><span class="boi-file-icon"><OrderIcon name="document"/></span>
                <div><strong><bdi>{{ file.name }}</bdi></strong><small dir="ltr">{{ size(file.size) }}</small></div>
                <button type="button" class="boi-x" :aria-label="ui.remove_file" :title="ui.remove_file" :disabled="busy" @click="file=null"><OrderIcon name="close"/></button></div>
              <div v-if="error" class="boi-alert" role="alert">{{ error }}</div>
            </section>
          </div>
          <footer class="boi-foot"><span class="boi-foot-hint" role="status">{{ hint }}</span>
            <button v-if="closable" type="button" class="ow-btn" @click="$emit('close')">{{ labels.cancel }}</button>
            <button class="ow-btn ow-primary" :disabled="busy || !file || (needsVendor && !vendorId)"><span v-if="busy" class="boi-spinner"></span>{{ busy ? ui.uploading : ui.check }}</button></footer>
        </form>

        <div v-else-if="!batch" class="boi-body">
          <div v-if="error" class="boi-alert" role="alert">{{ error }}</div>
          <p v-if="!history?.data.length" class="boi-card">{{ history ? labels.empty : labels.loading }}</p>
          <div v-else class="pim-table-wrap"><table class="pim-table"><thead><tr><th>{{ labels.filename }}</th><th>{{ labels.status }}</th><th>{{ labels.date }}</th><th></th></tr></thead>
            <tbody><tr v-for="entry in history.data" :key="entry.id"><td><bdi>{{ entry.filename }}</bdi></td><td>{{ labels.import_status[entry.status] }}</td><td>{{ new Date(entry.created_at).toLocaleString() }}</td>
              <td><button type="button" class="ow-btn" @click="show(entry.id)">{{ labels.view }}</button></td></tr></tbody></table></div>
          <div v-if="history?.last_page>1" class="boi-pagination"><button type="button" class="ow-btn" :disabled="history.current_page<=1" @click="loadHistory(history.current_page-1)">{{ labels.previous }}</button>
            <button type="button" class="ow-btn" :disabled="history.current_page>=history.last_page" @click="loadHistory(history.current_page+1)">{{ labels.next }}</button></div>
        </div>

        <template v-else>
          <div class="boi-body">
            <div class="boi-customer-bar"><OrderIcon name="document"/><strong><bdi>{{ batch.filename }}</bdi></strong><span v-if="batch.target_vendor_name">{{ labels.fields.vendor_id }}: <bdi>{{ batch.target_vendor_name }}</bdi></span>
              <span class="pim-links" v-if="config.download"><a :href="urls.index+'/'+batch.id+'/original'">{{ labels.original_file }}</a><a v-if="batch.failed" :href="urls.index+'/'+batch.id+'/errors'">{{ labels.error_report }}</a></span></div>
            <div v-if="isRunning" class="boi-card pim-wait" role="status"><span class="boi-spinner"></span>{{ ['queued','processing'].includes(batch.status) ? ui.importing : ui.checking }}</div>
            <template v-else>
              <div v-if="error || batch.processing_error" class="boi-alert" role="alert">{{ error || batch.processing_error }}</div>
              <p v-if="message" :class="batch.failed && batch.status !== 'ready' ? 'boi-alert' : 'pim-success'" role="status">{{ message }}<template v-if="batch.status === 'ready' && batch.failed">{{ ' ' }}{{ ui.skip_note }}</template></p>
              <div class="boi-metrics" v-if="batch.total">
                <div class="boi-metric boi-metric-valid"><span class="boi-metric-icon"><OrderIcon name="check"/></span><div><strong>{{ batch.status === 'ready' ? ready : batch.successful }}</strong><span>{{ !isNew ? labels.successful : batch.status === 'ready' ? ui.to_add : ui.added }}</span></div></div>
                <div :class="['boi-metric', { 'boi-metric-error': batch.failed }]"><span class="boi-metric-icon"><OrderIcon name="reject"/></span><div><strong>{{ batch.failed }}</strong><span>{{ ui.errors }}</span></div></div>
                <div class="boi-metric"><span class="boi-metric-icon"><OrderIcon name="box"/></span><div><strong>{{ batch.total }}</strong><span>{{ ui.total }}</span></div></div>
              </div>
            </template>
            <div v-if="canRemove && (invalidIds.length || selected.length)" class="boi-bulk pim-remove">
              <label v-if="invalidIds.length"><input type="checkbox" :checked="has(invalidIds)" :disabled="busy" @change="toggle(invalidIds, $event.target.checked)"> {{ fill(ui.select_errors, { count: invalidIds.length }) }}</label>
              <button type="button" class="ow-btn ow-danger" :disabled="busy || !selected.length" @click="removeSelected">{{ fill(ui.remove_selected, { count: selected.length }) }}</button>
              <small>{{ ui.remove_hint }}</small>
            </div>
            <div v-if="isNew && rows?.data.length" class="pim-table-wrap"><table class="pim-table"><thead><tr><th v-if="canRemove"><input type="checkbox" :checked="has(pageIds)" :disabled="busy" :aria-label="ui.select_page" :title="ui.select_page" @change="toggle(pageIds, $event.target.checked)"></th><th>{{ labels.row_number }}</th><th>{{ labels.import_product }}</th><th>{{ labels.import_result }}</th><th>{{ labels.fields.primary_category_id }}</th><th>{{ labels.fields.unit_id }}</th>
              <th v-if="showCost">{{ labels.fields.vendor_cost }}</th><th>{{ labels.fields.price }}</th><th>{{ labels.fields.stock_quantity }}</th></tr></thead>
              <tbody><tr v-for="row in rows.data" :key="row.id"><td v-if="canRemove"><input type="checkbox" :checked="selected.includes(row.id)" :disabled="busy" :aria-label="fill(ui.select_row, { row: row.number })" @change="toggle([row.id], $event.target.checked)"></td><td>{{ row.number }}</td><td class="pim-wide"><strong><bdi>{{ productName(row) }}</bdi></strong><small><bdi>{{ row.input.sku || row.input.vendor_sku }}</bdi></small></td>
                <td :class="{ 'pim-wide': row.status === 'invalid' }"><span :class="['boi-status', row.status === 'invalid' ? 'boi-status-error' : 'boi-status-valid']">{{ labels.import_row_result[row.status] }}</span>
                  <small v-for="(messages,field) in row.errors" :key="field" class="pim-error"><template v-if="field !== '_row'">{{ labels.fields[field] ?? field }}: </template>{{ messages.join(' · ') }}</small></td>
                <td>{{ row.category_name ?? '—' }}</td><td>{{ row.unit_name ?? '—' }}</td><td v-if="showCost">{{ amount(row.input.vendor_cost) }}</td><td>{{ amount(row.input.price) }}</td><td>{{ row.input.stock_quantity ?? '—' }}</td></tr></tbody></table></div>
            <div v-else-if="rows?.data.length" class="pim-table-wrap"><table class="pim-table"><thead><tr><th>{{ labels.row_number }}</th><th>{{ labels.status }}</th><th>{{ labels.field }}</th><th>{{ labels.current }}</th><th>{{ labels.proposed }}</th><th>{{ labels.actions }}</th></tr></thead>
              <tbody><template v-for="row in rows.data" :key="row.id">
                <tr v-for="(messages,field) in row.errors" :key="'error-'+field"><td>{{ row.number }}</td><td>{{ labels.row_status[row.status] }}</td><td>{{ labels.fields[field] ?? field }}</td><td>—</td><td><bdi>{{ row.input[field] }}</bdi></td><td class="pim-error">{{ messages.join(' · ') }}</td></tr>
                <tr v-for="(change,field) in row.comparison" :key="field"><td>{{ row.number }}</td><td>{{ labels.row_status[row.status] }}</td><td>{{ labels.fields[field] ?? field }}</td><td><bdi>{{ value(field,change.old) }}</bdi></td><td><bdi>{{ value(field,change.new) }}</bdi></td><td>{{ labels.row_status[change.action] }}</td></tr>
              </template></tbody></table></div>
            <div v-if="rows?.last_page>1" class="boi-pagination"><button type="button" class="ow-btn" :disabled="rows.current_page<=1" @click="show(batch.id,rows.current_page-1)">{{ labels.previous }}</button>
              <button type="button" class="ow-btn" :disabled="rows.current_page>=rows.last_page" @click="show(batch.id,rows.current_page+1)">{{ labels.next }}</button></div>
          </div>
          <footer class="boi-foot">
            <label v-if="batch.status === 'ready' && !isNew && mode !== 'history'" class="boi-foot-hint">{{ labels.execution }} <select v-model="execution"><option value="partial">{{ labels.partial_mode }}</option><option value="atomic" :disabled="!atomicAvailable">{{ labels.atomic_mode }} ({{ config.atomicLimit }})</option></select></label>
            <button v-if="mode === 'history' || !isRunning" type="button" class="ow-btn" :disabled="busy" @click="clearBatch">{{ mode === 'history' ? labels.back : ui.replace }}</button>
            <button v-if="batch.status === 'ready' && mode !== 'history'" type="button" class="ow-btn ow-primary" :disabled="busy" @click="confirm">{{ isNew ? fill(ui.add, { count: ready }) : labels.confirm_import }}</button>
            <button v-else-if="closable && !isRunning" type="button" class="ow-btn ow-primary" @click="$emit('close')">{{ ui.done }}</button>
          </footer>
        </template>
      </div>
    `,
};
