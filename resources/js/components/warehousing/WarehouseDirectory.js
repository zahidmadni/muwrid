import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { catalogUrl, requestCatalog, requestError } from '../catalog/api.js';
import FilterDrawer from '../FilterDrawer.js';
import WarehouseForm from './WarehouseForm.js';
import WarehousePagination from './WarehousePagination.js';

export default {
    components: { FilterDrawer, WarehouseForm, WarehousePagination },
    props: { config: { type: Object, required: true } },
    setup({ config }) {
        const { columns, filterFields, labels, canManage, urls, icons } = config;
        const dataColumns = Object.fromEntries(Object.entries(columns).filter(([column]) => column !== 'name'));
        const initial = new URLSearchParams(window.location.search);
        const query = ref(initial.get('q') ?? '');
        const emptyFilters = { active: '', ...Object.fromEntries(filterFields.map(field => [field.key, ''])) };
        const filters = reactive({ ...emptyFilters });
        const draftFilters = reactive({ ...filters });
        const sort = ref(Object.hasOwn(columns, initial.get('sort')) ? initial.get('sort') : 'name');
        const direction = ref(initial.get('direction') === 'desc' ? 'desc' : 'asc');
        const rows = ref([]);
        const meta = ref({ current_page: 1, last_page: 1, from: 1 });
        const loading = ref(true);
        const listError = ref('');
        const actionError = ref('');
        const changing = reactive(new Set());
        const editor = ref(config.editor);
        const options = ref(null);
        const optionError = ref('');
        const formErrors = ref({});
        const saving = ref(false);
        const search = computed(() => [...query.value.trim()].length >= 3 ? query.value.trim() : '');
        const filterCount = computed(() => Object.values(filters).filter(value => value !== '').length);
        const filterOptions = field => (options.value?.[field.options] ?? []).filter(option =>
            !field.dependsOn || !draftFilters[field.dependsOn] || String(option[field.dependsOn]) === String(draftFilters[field.dependsOn])
        );
        let request;
        let optionsRequest;
        let timer;
        let loadedSearch = null;
        let requestedPage = 1;

        const params = (page, term = search.value) => ({
            q: term,
            sort: sort.value === 'name' && direction.value === 'asc' ? '' : sort.value,
            direction: direction.value === 'asc' ? '' : direction.value,
            page: page > 1 ? page : '',
        });

        const showSuccess = message => document.dispatchEvent(new CustomEvent('success-toast', { detail: message }));
        const recordUrl = id => `${urls.index.replace(/\/$/, '')}/${id}`;
        const api = (url, settings = {}) => requestCatalog(url, { csrfToken: config.csrf, ...settings });
        const syncUrl = () => {
            const page = filterCount.value || (loadedSearch ?? search.value) ? 1 : meta.value.current_page;
            window.history.replaceState(window.history.state, '', catalogUrl(urls.index, params(page, '')));
        };

        async function load(page) {
            requestedPage = page;
            clearTimeout(timer);
            request?.abort();
            const controller = new AbortController();
            request = controller;
            const term = search.value;
            loading.value = true;
            listError.value = '';

            try {
                const response = await api(catalogUrl(urls.index, { ...params(page, term), ...filters }), { signal: controller.signal });
                if (controller.signal.aborted) return;
                if (page > response.meta.last_page) {
                    await load(response.meta.last_page);
                    return;
                }
                rows.value = response.data;
                meta.value = response.meta;
                loadedSearch = term;
                if (!editor.value) syncUrl();
            } catch (error) {
                if (!controller.signal.aborted) listError.value = requestError(error, labels);
            } finally {
                if (!controller.signal.aborted) loading.value = false;
            }
        }

        watch(search, term => {
            clearTimeout(timer);
            request?.abort();
            if (term === loadedSearch && !loading.value && !listError.value) return;
            requestedPage = 1;
            listError.value = '';
            loading.value = true;
            timer = setTimeout(() => load(1), 250);
        });

        function orderBy(column) {
            direction.value = sort.value === column && direction.value === 'asc' ? 'desc' : 'asc';
            sort.value = column;
            load(1);
        }

        function openFilters() {
            Object.assign(draftFilters, filters);
            loadOptions();
        }

        function changeFilter(field) {
            for (const dependent of filterFields.filter(item => item.dependsOn === field.key)) {
                if (!filterOptions(dependent).some(option => String(option.id) === String(draftFilters[dependent.key]))) {
                    draftFilters[dependent.key] = '';
                }
            }
        }

        function applyFilters() {
            if (Object.keys(filters).every(key => filters[key] === draftFilters[key])) return;
            Object.assign(filters, draftFilters);
            load(1);
        }

        function resetFilters() {
            Object.assign(draftFilters, emptyFilters);
            applyFilters();
        }

        function loadOptions() {
            if (options.value || optionsRequest) return;
            optionError.value = '';
            optionsRequest = api(urls.options)
                .then(result => { options.value = result; })
                .catch(error => { optionError.value = requestError(error, labels); })
                .finally(() => { optionsRequest = null; });
        }

        function startEditing(record = {}) {
            formErrors.value = {};
            actionError.value = '';
            editor.value = record;
            loadOptions();
        }

        function closeEditor() {
            editor.value = null;
            formErrors.value = {};
            if (config.editor) syncUrl();
        }

        async function save(fields) {
            if (saving.value) return;
            saving.value = true;
            formErrors.value = {};
            const id = editor.value.id;

            try {
                await api(id ? recordUrl(id) : urls.index, { method: id ? 'PUT' : 'POST', body: fields });
                closeEditor();
                showSuccess(labels.saved);
                await load(id ? requestedPage : 1);
            } catch (error) {
                formErrors.value = error.status === 422 && Object.keys(error.errors).length
                    ? error.errors
                    : { form: [requestError(error, labels)] };
            } finally {
                saving.value = false;
            }
        }

        async function changeStatus(row) {
            if (changing.has(row.id)) return;
            changing.add(row.id);
            actionError.value = '';

            try {
                const { data } = await api(`${recordUrl(row.id)}/status`, { method: 'PATCH', body: { active: !row.active } });
                const current = rows.value.find(item => item.id === data.id);
                if (current) current.active = data.active;
                showSuccess(labels.saved);
                await load(requestedPage);
            } catch (error) {
                actionError.value = requestError(error, labels);
            } finally {
                changing.delete(row.id);
            }
        }

        async function remove(row) {
            if (changing.has(row.id) || !window.confirm(labels.confirm_delete.replace(':name', () => row.name))) return;
            changing.add(row.id);
            actionError.value = '';

            try {
                await api(recordUrl(row.id), { method: 'DELETE' });
                showSuccess(labels.deleted);
                await load(requestedPage);
            } catch (error) {
                actionError.value = requestError(error, labels);
            } finally {
                changing.delete(row.id);
            }
        }

        onMounted(() => {
            load(Math.max(1, Number.parseInt(initial.get('page'), 10) || 1));
            if (editor.value) loadOptions();
        });
        onBeforeUnmount(() => {
            request?.abort();
            clearTimeout(timer);
        });

        return {
            labels, icons, canManage, columns, dataColumns, query, search, sort, direction, rows, meta, loading, listError,
            actionError, changing, editor, options, optionError, formErrors, saving, draftFilters, filterCount, filterFields, filterOptions,
            load, orderBy, openFilters, changeFilter, applyFilters, resetFilters, startEditing, closeEditor, loadOptions, save, changeStatus, remove,
        };
    },
    template: `
        <section class="panel warehouse-directory" :aria-label="labels.title">
            <div class="warehouse-toolbar">
                <form class="warehouse-search" role="search" @submit.prevent="load(1)">
                    <input v-model="query" type="search" name="q" minlength="3" maxlength="160" :placeholder="labels.search_table" :aria-label="labels.search_table">
                </form>
                <div class="warehouse-filters">
                    <FilterDrawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply_filters"
                        :reset-label="labels.reset" :active-count="filterCount" @open="openFilters" @apply="applyFilters" @reset="resetFilters">
                        <p v-if="optionError" role="alert" class="text-danger">{{ optionError }}
                            <button class="btn btn-light btn-small" type="button" @click="loadOptions">{{ labels.retry }}</button>
                        </p>
                        <label>
                            {{ labels.status }}
                            <select v-model="draftFilters.active">
                                <option value="">{{ labels.all_statuses }}</option>
                                <option value="1">{{ labels.active }}</option>
                                <option value="0">{{ labels.inactive }}</option>
                            </select>
                        </label>
                        <label v-for="field in filterFields" :key="field.key">
                            {{ labels[field.label] }}
                            <select v-model="draftFilters[field.key]" :disabled="!options" @change="changeFilter(field)">
                                <option value="">{{ labels[field.all] }}</option>
                                <option v-for="option in filterOptions(field)" :key="option.id" :value="option.id">{{ option.label }}</option>
                            </select>
                        </label>
                    </FilterDrawer>
                    <button v-if="canManage" class="btn btn-primary warehouse-create" type="button" @click="startEditing()"><span class="warehouse-create-icon" aria-hidden="true" v-html="icons.plus"></span> {{ labels.create }}</button>
                </div>
            </div>
            <p v-if="actionError || listError" class="warehouse-message text-danger" role="alert">{{ actionError || listError }}
                <button v-if="listError" class="btn btn-light btn-small" type="button" @click="load(meta.current_page)">{{ labels.retry }}</button>
            </p>
            <div class="table-wrap" :aria-busy="loading">
                <table class="warehouse-table" :class="'warehouse-table--' + config.section">
                    <colgroup>
                        <col class="warehouse-column-number">
                        <col v-for="(_, column) in columns" :key="column" :class="'warehouse-column-' + column">
                        <col class="warehouse-column-status">
                        <col v-if="canManage" class="warehouse-column-actions">
                    </colgroup>
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th v-for="(_, column) in columns" :key="column" scope="col" :aria-sort="column === sort ? (direction === 'asc' ? 'ascending' : 'descending') : undefined">
                                <button class="warehouse-sort" type="button" @click="orderBy(column)">
                                    <span>{{ labels['table_' + column] }}</span><span class="warehouse-sort-icon" v-html="icons.sort"></span>
                                </button>
                            </th>
                            <th scope="col">{{ labels.status }}</th>
                            <th v-if="canManage" scope="col">{{ labels.actions }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, index) in rows" :key="row.id">
                            <td>{{ meta.from + index }}</td>
                            <th scope="row"><bdi class="warehouse-cell-value" :title="row.name">{{ row.name }}</bdi></th>
                            <td v-for="(key, column) in dataColumns" :key="column"><bdi class="warehouse-cell-value" :title="row[key] ?? undefined">{{ row[key] ?? '—' }}</bdi></td>
                            <td>
                                <button v-if="canManage" class="warehouse-switch" type="button" role="switch" :aria-checked="row.active"
                                    :aria-label="labels.status_for.replace(':name', () => row.name)" :disabled="changing.has(row.id)" @click="changeStatus(row)"></button>
                                <template v-else>{{ row.active ? labels.active : labels.inactive }}</template>
                            </td>
                            <td v-if="canManage">
                                <div class="warehouse-actions">
                                    <button class="icon-button warehouse-edit" type="button" :aria-label="labels.edit" :title="labels.edit" :disabled="changing.has(row.id)" @click="startEditing(row)" v-html="icons.pencil"></button>
                                    <button class="icon-button warehouse-delete" type="button" :aria-label="labels.delete" :title="labels.delete" :disabled="changing.has(row.id)" @click="remove(row)" v-html="icons.trash"></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!rows.length"><td :colspan="Object.keys(columns).length + (canManage ? 3 : 2)">{{ loading ? labels.loading : !listError ? (search || filterCount ? labels.no_matches : labels.empty) : '' }}</td></tr>
                    </tbody>
                </table>
            </div>
            <WarehousePagination :meta="meta" :labels="labels" :loading="loading" @change="load" />
        </section>
        <WarehouseForm v-if="editor" :record="editor" :form-fields="config.formFields" :warehouse-create-url="config.urls.warehouseCreate"
            :labels="labels" :icons="icons" :options="options" :option-error="optionError"
            :errors="formErrors" :saving="saving" @close="closeEditor" @retry="loadOptions" @save="save" />
    `,
};
