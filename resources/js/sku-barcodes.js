import { computed, createApp, onMounted, reactive, ref } from 'vue/dist/vue.esm-bundler.js';
import OrderIcon from './components/orders/OrderIcon.js';
import './sku-barcodes.css';

const presets = [[40, 30], [50, 30], [50, 25], [60, 40]];
const toggles = ['show_name', 'show_sku', 'show_logo', 'show_text'];

const Barcode = {
    props: ['symbol', 'sku', 'module', 'height'],
    setup(props) {
        const units = computed(() => props.height ? props.height / props.module : 20);
        const path = computed(() => props.symbol.bars.map(([x, width]) => `M${x} 0h${width}v${units.value}h-${width}Z`).join(''));
        return { units, path };
    },
    template: `
        <svg :viewBox="'0 0 ' + symbol.width + ' ' + units" :width="module ? symbol.width * module + 'mm' : undefined"
            :height="height ? height + 'mm' : undefined" role="img" :aria-label="sku">
            <path :d="path" fill="currentColor"/>
        </svg>`,
};

const Workspace = {
    props: ['config'],
    components: { OrderIcon, Barcode },
    setup({ config }) {
        const labels = config.labels;
        const emptyFilters = () => ({ q: '', category: '', brand: '', status: '' });
        const filters = reactive({ ...emptyFilters(), ...config.filters });
        const applied = ref({ ...filters });
        const rows = ref([]);
        const total = ref(0);
        const page = ref(1);
        const last = ref(1);
        const loading = ref(true);
        const loadError = ref('');
        const actionError = ref('');
        const feedback = ref('');
        const busy = ref(false);
        const selected = reactive(new Map());
        const quantities = reactive({});
        const editor = ref(null);
        const confirmDialog = ref(null);
        const activeProduct = ref(null);
        const formatter = new Intl.NumberFormat(config.locale);
        const tr = (key, replacements = {}) => Object.entries(replacements)
            .reduce((value, [field, replacement]) => value.replace(`{${field}}`, replacement), labels[key]);
        const number = value => formatter.format(value);
        const printable = computed(() => rows.value.filter(row => row.barcode));
        const allChecked = computed(() => printable.value.length > 0 && printable.value.every(row => selected.has(row.id)));
        const someChecked = computed(() => !allChecked.value && printable.value.some(row => selected.has(row.id)));
        const sample = computed(() => activeProduct.value ?? selected.values().next().value ?? printable.value[0]);
        let sequence = 0;

        const settings = reactive({ ...config.defaults });
        const presetMatch = () => presets.find(([w, h]) => w === Number(settings.width) && h === Number(settings.height))?.join('x') ?? 'custom';
        try {
            const stored = JSON.parse(localStorage.getItem(config.preferenceKey) ?? 'null');
            if (stored && typeof stored === 'object') {
                for (const key of Object.keys(config.defaults)) {
                    if (typeof stored[key] === typeof config.defaults[key]) settings[key] = stored[key];
                }
            }
        } catch {
            // Browser storage is optional.
        }
        const preset = ref(presetMatch());
        const moduleSize = computed(() => sample.value?.barcode
            ? Math.min(0.38, (settings.width - 2 * settings.margin) / sample.value.barcode.width)
            : 0);
        const labelHeight = computed(() => 2 * Number(settings.margin) + Number(settings.barcode_height)
            + (settings.show_name ? 7 : 0) + (settings.show_sku ? 4 : 0)
            + (settings.show_logo ? 6 : 0) + (settings.show_text ? 4 : 0));
        const previewStyle = computed(() => ({
            width: settings.width + 'mm', height: settings.height + 'mm', padding: settings.margin + 'mm',
            textAlign: settings.alignment, alignItems: { start: 'flex-start', center: 'center', end: 'flex-end' }[settings.alignment],
        }));

        async function load(target = 1, apply = false) {
            const request = ++sequence;
            const criteria = apply ? { ...filters } : applied.value;
            const url = new URL(config.urls.index);
            for (const [key, value] of Object.entries(criteria)) if (value !== '' && value != null) url.searchParams.set(key, value);
            if (target > 1) url.searchParams.set('page', target);
            loading.value = true;
            loadError.value = '';
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const result = await response.json();
                if (request !== sequence) return;
                if (target > result.last_page) return load(result.last_page, apply);
                rows.value = result.data;
                total.value = result.total;
                page.value = result.current_page;
                last.value = result.last_page;
                applied.value = criteria;
                history.replaceState(history.state, '', url);
            } catch {
                if (request === sequence) loadError.value = labels.request_error;
            } finally {
                if (request === sequence) loading.value = false;
            }
        }

        function reset() {
            Object.assign(filters, emptyFilters());
            load(1, true);
        }

        function toggle(row) {
            if (selected.has(row.id)) {
                selected.delete(row.id);
                delete quantities[row.id];
            } else if (selected.size < config.maxLabels && row.barcode) {
                selected.set(row.id, row);
            }
        }

        function togglePage() {
            const remove = allChecked.value;
            for (const row of printable.value) if (selected.has(row.id) === remove) toggle(row);
        }

        function clear() {
            selected.clear();
            for (const id of Object.keys(quantities)) delete quantities[id];
        }

        function applyPreset() {
            if (preset.value !== 'custom') [settings.width, settings.height] = preset.value.split('x').map(Number);
        }

        function openSettings(row = null) {
            activeProduct.value = row;
            feedback.value = '';
            actionError.value = '';
            editor.value.showModal();
        }

        function saveSettings() {
            if (labelHeight.value > settings.height) {
                feedback.value = labels.height_error;
                return;
            }
            try {
                localStorage.setItem(config.preferenceKey, JSON.stringify(settings));
                feedback.value = labels.saved;
            } catch {
                feedback.value = labels.save_failed;
            }
        }

        async function send(url, payload) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf,
                },
                body: JSON.stringify(payload),
            });
            if (!response.ok) {
                const result = await response.json().catch(() => null);
                throw new Error(Object.values(result?.errors ?? {}).flat()[0] ?? labels.request_error);
            }
            return response;
        }

        async function print(scope = 'selected', row = null) {
            if (busy.value) return;
            const ids = row ? [row.id] : [...selected.keys()];
            if (scope === 'selected' && !ids.length) return;
            actionError.value = '';
            const popup = window.open('', '_blank');
            if (!popup) {
                actionError.value = labels.popup;
                return;
            }
            popup.opener = null;
            popup.document.body.textContent = labels.loading;
            busy.value = true;
            try {
                const payload = { scope, settings: { ...settings } };
                if (scope === 'matching') {
                    payload.filters = applied.value;
                } else {
                    payload.ids = ids;
                    payload.copies = Object.fromEntries(ids.filter(id => quantities[id]).map(id => [id, quantities[id]]));
                    if (!Object.keys(payload.copies).length) delete payload.copies;
                }
                const response = await send(config.urls.print, payload);
                const html = await response.text();
                if (!popup.closed) {
                    popup.document.open();
                    popup.document.write(html);
                    popup.document.close();
                }
            } catch (error) {
                popup.close();
                actionError.value = error.message;
            } finally {
                busy.value = false;
            }
        }

        async function exportSkus() {
            if (busy.value || !selected.size) return;
            actionError.value = '';
            busy.value = true;
            try {
                const response = await send(config.urls.export, { scope: 'selected', ids: [...selected.keys()] });
                const url = URL.createObjectURL(await response.blob());
                const link = document.createElement('a');
                link.href = url;
                link.download = 'mawrid-skus.csv';
                link.click();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
            } catch (error) {
                actionError.value = error.message;
            } finally {
                busy.value = false;
            }
        }

        onMounted(() => load(Math.max(1, Number(new URL(location.href).searchParams.get('page')) || 1)));
        return {
            config, labels, presets, toggles, preset, settings, previewStyle, labelHeight, moduleSize,
            filters, applied, rows, total, page, last, loading, loadError, actionError, feedback, busy,
            selected, quantities, allChecked, someChecked, sample, activeProduct, editor, confirmDialog,
            tr, number, load, reset, toggle, togglePage, clear, applyPreset, openSettings, saveSettings, print, exportSkus,
        };
    },
    template: `
        <div class="sku-workspace" :aria-busy="loading">
            <header class="sku-header">
                <div class="sku-heading">
                    <span class="sku-heading-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4H4v4m13-4h3v4M4 16v4h3m13-4v4h-3M7 8v8m3-8v8m4-8v8m3-8v8"/></svg>
                    </span>
                    <div><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
                </div>
                <div class="sku-actions">
                    <button class="btn sku-outline" type="button" @click="openSettings()"><order-icon name="settings"/> {{ labels.settings }}</button>
                    <button class="btn btn-primary" type="button" :disabled="!selected.size || busy" @click="print()"><order-icon name="print"/> {{ labels.print_selected }}</button>
                </div>
            </header>
            <form class="sku-filters" @submit.prevent="load(1, true)">
                <label class="sku-search"><order-icon name="search"/><input type="search" maxlength="200" v-model="filters.q" :aria-label="labels.search" :placeholder="labels.search"></label>
                <select v-model="filters.category" :aria-label="labels.category"><option value="">{{ labels.category }}</option><option v-for="item in config.categories" :key="item.id" :value="item.id">{{ item.name }}</option></select>
                <select v-model="filters.brand" :aria-label="labels.brand"><option value="">{{ labels.brand }}</option><option v-for="item in config.brands" :key="item.id" :value="item.id">{{ item.name }}</option></select>
                <select v-model="filters.status" :aria-label="labels.status"><option value="">{{ labels.status }}</option><option v-for="(label, key) in config.statuses" :key="key" :value="key">{{ label }}</option></select>
                <button class="btn btn-light" type="button" @click="reset"><order-icon name="refresh"/> {{ labels.reset }}</button>
                <button class="btn btn-primary" type="submit"><order-icon name="filter"/> {{ labels.filter }}</button>
            </form>
            <p v-if="actionError" class="sku-alert" role="alert">{{ actionError }}</p>
            <div class="sku-table">
                <table>
                    <thead>
                        <tr><th><input type="checkbox" :checked="allChecked" :indeterminate.prop="someChecked" :disabled="loading || !rows.some(row => row.barcode)" :aria-label="labels.select_page" @change="togglePage"><span class="sku-mobile-select">{{ labels.select_page }}</span></th>
                            <th>{{ labels.product }}</th><th>{{ labels.sku }}</th><th>{{ labels.barcode }}</th><th>{{ labels.actions }}</th></tr>
                    </thead>
                    <tbody v-if="loading">
                        <tr v-for="n in 6" :key="n" aria-hidden="true"><td v-for="col in 5" :key="col"><span class="sku-skeleton"></span></td></tr>
                    </tbody>
                    <tbody v-else-if="loadError"><tr><td colspan="5" class="sku-empty">
                        <p role="alert">{{ loadError }}</p><button class="btn sku-outline" @click="load(page, true)">{{ labels.retry }}</button>
                    </td></tr></tbody>
                    <tbody v-else>
                        <tr v-for="row in rows" :key="row.id">
                            <td><input type="checkbox" :checked="selected.has(row.id)" :disabled="!row.barcode" :aria-label="labels.select_product + ' ' + row.name" @change="toggle(row)"></td>
                            <td><div class="sku-product"><span class="sku-thumb">
                                <img v-if="row.image" :src="row.image" alt="" width="52" height="44" loading="lazy" @error="row.image = null">
                                <order-icon v-else name="box"/>
                            </span><strong>{{ row.name }}</strong></div></td>
                            <td><bdi v-if="row.sku" class="sku-chip">{{ row.sku }}</bdi><span v-else>—</span></td>
                            <td><div v-if="row.barcode" class="sku-code"><barcode :symbol="row.barcode" :sku="row.sku"/><bdi>{{ row.sku }}</bdi></div><span v-else class="sku-unavailable">{{ labels.unsupported }}</span></td>
                            <td><div class="sku-actions sku-row-actions">
                                <button class="btn sku-outline" type="button" :disabled="!row.barcode || busy" @click="print('selected', row)"><order-icon name="print"/> {{ labels.print }}</button>
                                <button class="btn btn-light" type="button" :disabled="!row.barcode" :aria-label="labels.view + ' ' + row.name" :title="labels.view" @click="openSettings(row)"><order-icon name="eye"/></button>
                            </div></td>
                        </tr>
                        <tr v-if="!rows.length"><td colspan="5" class="sku-empty">{{ labels.empty }}</td></tr>
                    </tbody>
                </table>
            </div>
            <div v-if="!loading && !loadError && total" class="sku-pagination">
                <button class="btn btn-light" :disabled="page <= 1" @click="load(page - 1)">{{ labels.previous }}</button>
                <span>{{ tr('page', { page: number(page), last: number(last) }) }}</span>
                <button class="btn btn-light" :disabled="page >= last" @click="load(page + 1)">{{ labels.next }}</button>
            </div>
            <aside v-if="selected.size" class="sku-bulk">
                <strong aria-live="polite"><order-icon name="check"/> {{ tr('selected', { count: number(selected.size) }) }}</strong>
                <div class="sku-actions">
                    <button class="btn sku-outline" :disabled="busy" @click="print()"><order-icon name="print"/> {{ labels.print_selected }} ({{ number(selected.size) }})</button>
                    <button class="btn sku-outline" :disabled="!total || busy || loading || !!loadError" @click="confirmDialog.showModal()">{{ labels.print_all }} ({{ number(total) }})</button>
                    <button class="btn sku-outline" :disabled="busy" @click="exportSkus"><order-icon name="download"/> {{ labels.export }}</button>
                    <button class="btn sku-clear" @click="clear"><order-icon name="close"/> {{ labels.clear }}</button>
                </div>
            </aside>
            <dialog ref="confirmDialog" class="sku-confirm" aria-labelledby="sku-confirm-title">
                <h2 id="sku-confirm-title">{{ labels.print_all }}</h2>
                <p>{{ tr('confirm_all', { count: number(total) }) }}</p>
                <div class="sku-actions"><button class="btn btn-light" @click="confirmDialog.close()">{{ labels.cancel }}</button>
                    <button class="btn btn-primary" @click="confirmDialog.close(); print('matching')">{{ labels.confirm }}</button></div>
            </dialog>
            <dialog ref="editor" class="sku-drawer" aria-labelledby="sku-settings-title">
                <header><h2 id="sku-settings-title">{{ activeProduct ? labels.view : labels.settings }}</h2>
                    <button type="button" class="btn btn-light" :aria-label="labels.close" @click="editor.close()"><order-icon name="close"/></button></header>
                <form @submit.prevent="saveSettings">
                    <div class="sku-settings-body">
                        <div class="sku-preview">
                            <div v-if="sample && moduleSize >= config.minModule && labelHeight <= settings.height" class="sku-preview-label" :style="previewStyle">
                                <img v-if="settings.show_logo" :src="config.logo" alt="" class="sku-preview-logo">
                                <strong v-if="settings.show_name" class="sku-preview-name">{{ sample.name }}</strong>
                                <bdi v-if="settings.show_sku" class="sku-preview-text">{{ labels.sku }} {{ sample.sku }}</bdi>
                                <barcode :symbol="sample.barcode" :sku="sample.sku" :height="settings.barcode_height" :module="moduleSize"/>
                                <bdi v-if="settings.show_text" class="sku-preview-text">{{ sample.sku }}</bdi>
                            </div>
                            <p v-else>{{ !sample ? labels.no_sample : labelHeight > settings.height ? labels.height_error : labels.fit_preview }}</p>
                        </div>
                        <div class="sku-settings-fields">
                            <label>{{ labels.label_size }}<select v-model="preset" @change="applyPreset"><option v-for="[w,h] in presets" :value="w+'x'+h" :key="w+'x'+h">{{ w }} × {{ h }} mm</option><option value="custom">{{ labels.custom }}</option></select></label>
                            <label>{{ labels.paper }}<select v-model="settings.paper"><option value="a4">{{ labels.a4 }}</option><option value="thermal">{{ labels.thermal }}</option></select></label>
                            <label v-if="preset === 'custom'">{{ labels.width }}<input type="number" required min="25" max="194" step="any" v-model.number="settings.width"></label>
                            <label v-if="preset === 'custom'">{{ labels.height }}<input type="number" required min="20" max="281" step="any" v-model.number="settings.height"></label>
                            <label>{{ labels.barcode_height }}<input type="number" required min="6" max="80" step="any" v-model.number="settings.barcode_height"></label>
                            <label>{{ labels.margin }}<input type="number" required min="0" max="12" step="any" v-model.number="settings.margin"></label>
                            <label>{{ labels.alignment }}<select v-model="settings.alignment"><option v-for="align in ['start','center','end']" :key="align" :value="align">{{ labels[align] }}</option></select></label>
                            <label>{{ labels.copies }}<input type="number" required min="1" max="100" v-model.number="settings.copies"></label>
                        </div>
                        <div class="sku-toggles"><label v-for="key in toggles" :key="key"><input type="checkbox" v-model="settings[key]"> {{ labels[key] }}</label></div>
                        <details v-if="selected.size" class="sku-copies">
                            <summary>{{ labels.individual_copies }}</summary>
                            <label v-for="[id, row] in selected" :key="id"><span>{{ row.name }} <bdi>{{ row.sku }}</bdi></span>
                                <input type="number" min="1" max="100" :placeholder="labels.use_default" v-model.number="quantities[id]"></label>
                        </details>
                        <p v-if="feedback" role="status">{{ feedback }}</p>
                        <p v-if="actionError" class="sku-alert" role="alert">{{ actionError }}</p>
                    </div>
                    <footer class="sku-actions">
                        <button class="btn sku-outline" type="submit">{{ labels.save }}</button>
                        <button v-if="sample" class="btn btn-primary" type="button" :disabled="busy" @click="print('selected', activeProduct || (selected.size ? null : sample))">{{ labels.print_preview }}</button>
                    </footer>
                </form>
            </dialog>
        </div>`,
};

const target = document.getElementById('sku-barcode-workspace');
if (target) {
    target.removeAttribute('aria-busy');
    createApp(Workspace, { config: JSON.parse(document.getElementById('sku-barcode-config').textContent) }).mount(target);
}
