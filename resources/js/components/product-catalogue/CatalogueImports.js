import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { catalogUrl, requestCatalog } from '../catalog/api.js';

const running = ['uploaded', 'validating', 'queued', 'processing'];

export default {
    props: { config: { type: Object, required: true } },
    setup({ config }) {
        const { labels, urls, mode } = config;
        const kind = ref(mode === 'bulk' ? 'light' : 'new');
        const file = ref(null);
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
        const progress = computed(() => {
            const record = batch.value;
            return record && record.total ? Math.floor(100 * (record.successful + record.failed + record.skipped) / record.total) : 0;
        });
        const fail = exception => Object.values(exception.errors || {}).flat()[0] || labels.failed;

        function attach(event) {
            file.value = event.target.files?.[0] ?? event.dataTransfer?.files?.[0] ?? null;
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
                batch.value = result.batch;
                rows.value = result.rows;
                if (isRunning.value) timer = setTimeout(() => show(id, page), 1800);
            } catch (exception) {
                if (sequence === generation) error.value = fail(exception);
            }
        }

        function clearBatch() {
            generation++;
            clearTimeout(timer);
            batch.value = null;
            rows.value = null;
            file.value = null;
            error.value = '';
            if (mode === 'history') loadHistory();
        }

        async function upload() {
            if (!file.value || busy.value) return;
            busy.value = true;
            error.value = '';
            const body = new FormData();
            body.append('kind', kind.value);
            body.append('file', file.value);
            try {
                const record = await api(urls.store, { method: 'POST', body });
                await show(record.id);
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

        async function cancel() {
            try {
                await api(`${urls.index}/${batch.value.id}/cancel`, { method: 'POST' });
                await show(batch.value.id);
            } catch (exception) {
                error.value = fail(exception);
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
            labels, urls, config, mode, kind, file, batch, history, rows, execution, busy, error, templateUrl,
            atomicAvailable, isRunning, progress, attach, loadHistory, show, clearBatch, upload, confirm, cancel, value,
        };
    },
    template: `
        <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>
        <form v-if="mode !== 'history' && !batch" class="panel panel-body form-stack" @submit.prevent="upload">
            <label v-if="mode === 'bulk'">{{ labels.template }}
                <select v-model="kind"><option value="light">{{ labels.light_template }}</option><option value="extended">{{ labels.extended_template }}</option></select>
            </label>
            <div><a :href="templateUrl" class="btn btn-light">{{ labels.download_template }}</a></div>
            <label class="catalogue-upload" @dragover.prevent @drop.prevent="attach">
                {{ labels.upload_file }} <input type="file" accept=".xlsx" @change="attach">
                <span v-if="file">{{ file.name }}</span>
            </label>
            <div><button class="btn btn-primary" :disabled="busy || !file">{{ busy ? labels.loading : labels.validate_file }}</button></div>
        </form>
        <section v-if="mode === 'history' && !batch" class="panel table-wrap">
            <table><thead><tr><th>ID</th><th>{{ labels.filename }}</th><th>{{ labels.template }}</th><th>{{ labels.status }}</th><th>{{ labels.date }}</th><th>{{ labels.actions }}</th></tr></thead>
                <tbody><tr v-for="entry in history?.data" :key="entry.id"><td>{{ entry.id }}</td><td>{{ entry.filename }}</td><td>{{ entry.kind }} · {{ entry.version }}</td>
                    <td>{{ labels.import_status[entry.status] }}</td><td>{{ new Date(entry.created_at).toLocaleString() }}</td>
                    <td><button class="btn btn-light btn-small" @click="show(entry.id)">{{ labels.view }}</button></td></tr></tbody>
            </table>
            <p v-if="!history?.data.length" class="panel-body">{{ history ? labels.empty : labels.loading }}</p>
            <div v-if="history?.last_page>1" class="catalogue-pagination">
                <button class="btn btn-light" :disabled="history.current_page<=1" @click="loadHistory(history.current_page-1)">{{ labels.previous }}</button>
                <button class="btn btn-light" :disabled="history.current_page>=history.last_page" @click="loadHistory(history.current_page+1)">{{ labels.next }}</button>
            </div>
        </section>
        <section v-if="batch" class="panel panel-body form-stack">
            <div class="catalogue-toolbar">
                <div><h2>{{ batch.filename }}</h2><p>{{ labels.import_status[batch.status] }} · #{{ batch.id }}</p></div>
                <button class="btn btn-light" @click="clearBatch">{{ labels.back }}</button>
            </div>
            <p v-if="batch.processing_error" class="text-danger" role="alert">{{ batch.processing_error }}</p>
            <div class="catalogue-summary">
                <span>{{ labels.total }} <strong>{{ batch.total }}</strong></span>
                <span>{{ labels.successful }} <strong>{{ batch.successful }}</strong></span>
                <span>{{ labels.failed_rows }} <strong>{{ batch.failed }}</strong></span>
                <span>{{ labels.skipped }} <strong>{{ batch.skipped }}</strong></span>
                <span v-if="batch.created_products">{{ labels.created_products }} <strong>{{ batch.created_products }}</strong></span>
                <span v-if="batch.updated_products">{{ labels.updated_products }} <strong>{{ batch.updated_products }}</strong></span>
                <span v-if="batch.change_requests">{{ labels.changes }} <strong>{{ batch.change_requests }}</strong></span>
            </div>
            <progress v-if="isRunning" :value="batch.status==='processing' ? progress : undefined" max="100" :aria-label="labels.import_status[batch.status]"></progress>
            <form v-if="batch.status === 'ready' && mode !== 'history'" class="catalogue-actions" @submit.prevent="confirm">
                <label>{{ labels.execution }} <select v-model="execution"><option value="partial">{{ labels.partial_mode }}</option>
                    <option value="atomic" :disabled="!atomicAvailable">{{ labels.atomic_mode }} ({{ config.atomicLimit }})</option></select></label>
                <button class="btn btn-primary" :disabled="busy">{{ labels.confirm_import }}</button>
                <button class="btn btn-light" type="button" :disabled="busy" @click="cancel">{{ labels.cancel_import }}</button>
            </form>
            <div v-if="config.download" class="catalogue-actions">
                <a class="btn btn-light" :href="urls.index+'/'+batch.id+'/original'">{{ labels.original_file }}</a>
                <a v-if="batch.failed" class="btn btn-light" :href="urls.index+'/'+batch.id+'/errors'">{{ labels.error_report }}</a>
            </div>
            <div v-if="rows?.data.length" class="table-wrap">
                <table class="catalogue-table"><thead><tr><th>{{ labels.row_number }}</th><th>{{ labels.status }}</th><th>{{ labels.field }}</th><th>{{ labels.current }}</th><th>{{ labels.proposed }}</th><th>{{ labels.actions }}</th></tr></thead>
                    <tbody><template v-for="row in rows.data" :key="row.id">
                        <tr v-for="(messages,field) in row.errors" :key="'error-'+field"><td>{{ row.number }}</td><td>{{ labels.row_status[row.status] }}</td>
                            <td>{{ labels.fields[field] ?? field }}</td><td>—</td><td><bdi>{{ row.input[field] }}</bdi></td><td class="text-danger">{{ messages.join(' · ') }}</td></tr>
                        <tr v-for="(change,field) in row.comparison" :key="field"><td>{{ row.number }}</td><td>{{ labels.row_status[row.status] }}</td>
                            <td>{{ labels.fields[field] ?? field }}</td><td><bdi>{{ value(field,change.old) }}</bdi></td>
                            <td><bdi>{{ value(field,change.new) }}</bdi></td><td>{{ labels.row_status[change.action] }}</td></tr>
                    </template></tbody>
                </table>
            </div>
            <div v-if="rows?.last_page>1" class="catalogue-pagination">
                <button class="btn btn-light" :disabled="rows.current_page<=1" @click="show(batch.id,rows.current_page-1)">{{ labels.previous }}</button>
                <button class="btn btn-light" :disabled="rows.current_page>=rows.last_page" @click="show(batch.id,rows.current_page+1)">{{ labels.next }}</button>
            </div>
        </section>
    `,
};
