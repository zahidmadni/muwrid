import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import CatalogBrandProducts from './CatalogBrandProducts.js';
import CatalogBrandQuickForm from './CatalogBrandQuickForm.js';
import CatalogBrandDirectory from './CatalogBrandDirectory.js';
import CatalogForm from './CatalogForm.js';
import CatalogPicker from './CatalogPicker.js';
import { catalogUrl, requestCatalog, requestError } from './api.js';

export default {
    components: { CatalogBrandDirectory, CatalogBrandProducts, CatalogBrandQuickForm, CatalogForm, CatalogPicker },
    props: { config: { type: Object, required: true } },
    setup({ config }) {
        const { kind, labels, permissions, urls } = config;
        const brands = kind === 'brands';
        const products = kind === 'products';
        const isTree = kind === 'categories';
        const units = kind === 'units';
        const directory = brands || isTree || units;
        const directoryLabel = brands ? 'brand' : (isTree ? 'category' : 'unit');
        const parentSeed = ref(null);
        const brandEditing = ref(null);
        const editor = ref(config.initial || (config.mode === 'create' ? {} : null));
        const results = ref([]);
        const statusCounts = ref(null);
        const pendingBrandStatus = reactive(new Map());
        const brandStatusFailure = ref('');
        const brandStatuses = [
            { value: '', label: 'all_statuses', count: 'all' },
            { value: '1', label: 'active', count: 'active' },
            { value: '0', label: 'inactive', count: 'inactive' },
        ];
        const metadata = ref({ current_page: 1, last_page: 1, total: 0 });
        const loading = ref(false);
        const failure = ref('');
        const toasts = ref([]);
        const toastTimers = new Map();
        let toastId = 0;
        const expanded = ref(new Set());
        const selection = ref([]);
        const formRevision = ref(0);
        const bulkFailure = ref('');
        const working = ref(false);
        const removal = ref(null);
        const detail = ref(null);
        const dialog = ref(null);
        const detailDialog = ref(null);
        const removeFailure = ref('');
        const unit = ref([]);
        const brand = ref([]);
        const category = ref([]);
        const search = new URLSearchParams(window.location.search);
        const filters = reactive({ q: search.get('q') || '', active: search.get('active') || '', sort: search.get('sort') || (brands ? 'newest' : '') });
        const format = new Intl.NumberFormat(config.locale);
        const money = new Intl.NumberFormat(config.locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const number = (value) => format.format(value);
        let controller;
        let timer;
        let lastTrigger;
        let pendingBrandFocus;

        const treeRows = computed(() => {
            const rows = [];
            const visit = (records, depth, parent = null) => {
                records.forEach((record) => {
                    rows.push({ record, depth, parent });
                    if (record.children?.length && expanded.value.has(record.id)) visit(record.children, depth + 1, record);
                });
            };
            visit(results.value, 1);
            return rows;
        });

        function expandAll() {
            const ids = new Set();
            const visit = (records) => records.forEach((entry) => {
                if (!entry.children?.length) return;
                ids.add(entry.id);
                visit(entry.children);
            });
            visit(results.value);
            expanded.value = ids;
        }

        function toggle(id) {
            if (expanded.value.has(id)) expanded.value.delete(id);
            else expanded.value.add(id);
        }

        function dismissToast(id) {
            clearTimeout(toastTimers.get(id));
            toastTimers.delete(id);
            toasts.value = toasts.value.filter((toast) => toast.id !== id);
        }

        function notify(message) {
            const id = ++toastId;
            toasts.value.push({ id, message });
            toastTimers.set(id, setTimeout(() => dismissToast(id), 2000));
        }

        async function load(page = 1) {
            clearTimeout(timer);
            if (!permissions.view) return;
            controller?.abort();
            controller = new AbortController();
            const { signal } = controller;
            loading.value = true;
            failure.value = '';
            selection.value = [];
            bulkFailure.value = '';
            try {
                const result = await requestCatalog(catalogUrl(urls.index, {
                    ...filters, page, brand_id: brand.value[0]?.id, category_id: category.value[0]?.id, unit_id: unit.value[0]?.id,
                }), { signal });
                if (signal.aborted) return;
                results.value = result.data;
                metadata.value = result.meta;
                if (directory) statusCounts.value = result.status_counts;
                if (page > result.meta.last_page) {
                    await load(result.meta.last_page);
                    return;
                }
                if (isTree && (filters.q || filters.active)) expandAll();
            } catch (error) {
                if (!signal.aborted) failure.value = requestError(error, labels);
            } finally {
                if (!signal.aborted) loading.value = false;
            }
        }

        function openEditor(record, parent) {
            if (!permissions[record.id ? 'edit' : 'create']) return;
            lastTrigger = document.activeElement;
            editor.value = { ...record, parentChoice: parent ? { id: parent.id, name: parent.name } : null };
            nextTick(() => document.querySelector('.catalog-editor-heading button')?.focus());
        }

        function closeEditor() {
            if (config.mode && permissions.view) window.history.replaceState(null, '', urls.index);
            editor.value = null;
            nextTick(() => {
                if (lastTrigger?.isConnected) lastTrigger.focus();
                else document.querySelector('#admin-catalog')?.focus();
            });
        }

        function saved(record) {
            if (config.standalone && permissions.view) {
                window.location.assign(urls.index);
                return;
            }
            if (!permissions.view) {
                if (config.mode === 'create') editor.value = {};
                else editor.value = { ...record, parentChoice: editor.value.parentChoice };
                formRevision.value++;
                notify(labels.saved);
                return;
            }
            closeEditor();
            notify(labels.saved);
            load(metadata.value.current_page);
        }

        function togglePage(event) {
            selection.value = event.target.checked ? results.value.map(({ id }) => id) : [];
        }

        async function bulkStatus(active) {
            if (!permissions.edit || !selection.value.length) return;
            working.value = true;
            bulkFailure.value = '';
            try {
                await requestCatalog(urls.index + '/bulk-status', { method: 'PATCH', body: { ids: selection.value, active } });
                notify(labels.saved);
                await load(metadata.value.current_page);
            } catch (error) {
                bulkFailure.value = requestError(error, labels);
            } finally {
                working.value = false;
            }
        }

        function confirmRemove(record) {
            if (!permissions.delete) return;
            removal.value = record;
            removeFailure.value = '';
            dialog.value.showModal();
        }

        async function setBrandStatus(record, active) {
            if (!permissions.edit || pendingBrandStatus.has(record.id)) return;
            pendingBrandStatus.set(record.id, active);
            brandStatusFailure.value = '';
            try {
                await requestCatalog(urls.index + '/bulk-status', { method: 'PATCH', body: { ids: [record.id], active } });
                const stillListed = isTree ? treeRows.value.some(row => row.record === record) : results.value.includes(record);
                if (filters.active !== '' || !stillListed) {
                    await load(metadata.value.current_page);
                } else {
                    if (record.active !== active && statusCounts.value) {
                        statusCounts.value.active += active ? 1 : -1;
                        statusCounts.value.inactive += active ? -1 : 1;
                    }
                    record.active = active;
                }
                notify(labels.saved);
            } catch (error) {
                brandStatusFailure.value = requestError(error, labels);
            } finally {
                pendingBrandStatus.delete(record.id);
            }
        }

        function editBrand(record, parent) {
            if (!permissions.edit) return;
            pendingBrandFocus = null;
            parentSeed.value = null;
            brandEditing.value = isTree ? { ...record, parentChoice: parent ? { id: parent.id, name: parent.name } : null } : record;
            nextTick(() => document.querySelector('#quick-brand-en')?.focus());
        }

        function addChild(record) {
            if (!permissions.create) return;
            parentSeed.value = { id: record.id, name: record.name };
            nextTick(() => document.querySelector('#quick-brand-en')?.focus());
        }

        function restoreBrandFocus() {
            if (pendingBrandFocus == null) return;
            const target = document.getElementById('catalog-brand-edit-' + pendingBrandFocus)
                || document.querySelector('.catalog-brand-search input');
            if (!target) return;
            pendingBrandFocus = null;
            target.focus();
        }

        function focusBrandRow(id) {
            pendingBrandFocus = id;
            nextTick(restoreBrandFocus);
        }

        function closeBrandEditor() {
            const id = brandEditing.value.id;
            brandEditing.value = null;
            focusBrandRow(id);
        }

        async function brandUpdated() {
            const id = brandEditing.value.id;
            brandEditing.value = null;
            notify(labels.saved);
            await load(metadata.value.current_page);
            focusBrandRow(id);
        }

        function brandAdded() {
            notify(labels.saved);
            load();
        }

        async function destroy() {
            working.value = true;
            removeFailure.value = '';
            try {
                await requestCatalog(urls.index + '/' + removal.value.id, { method: 'DELETE' });
                dialog.value.close();
                notify(labels.deleted);
                load(metadata.value.current_page);
            } catch (error) {
                removeFailure.value = requestError(error, labels);
            } finally {
                working.value = false;
            }
        }

        function openDetail(record) {
            detail.value = record;
            nextTick(() => detailDialog.value.showModal());
        }

        const pageText = computed(() => labels.pagination
            .replace(':page', number(metadata.value.current_page))
            .replace(':last', number(metadata.value.last_page))
            .replace(':total', number(metadata.value.total)));
        const brandPages = computed(() => {
            const { current_page: page, last_page: last } = metadata.value;
            const pages = [...new Set([1, page - 1, page, page + 1, last])].filter(n => n >= 1 && n <= last).sort((a, b) => a - b);
            return pages.flatMap((n, index) => index > 0 && n - pages[index - 1] > 1 ? ['gap-' + n, n] : [n]);
        });
        const brandRange = computed(() => labels[directoryLabel + '_range']
            .replace(':from', number(metadata.value.from || 0))
            .replace(':to', number(metadata.value.to || 0))
            .replace(':total', number(metadata.value.total)));
        const sortOptions = products ? ['newest', 'name', 'price_low', 'price_high'] : ['order', 'name', 'newest'];

        watch([filters, brand, category, unit], () => {
            clearTimeout(timer);
            controller?.abort();
            loading.value = true;
            timer = setTimeout(() => load(), 240);
        });
        onMounted(() => {
            if (permissions.view && !config.standalone) load();
            if (config.saved) notify(labels.saved);
        });
        onBeforeUnmount(() => {
            clearTimeout(timer);
            toastTimers.forEach((timer) => clearTimeout(timer));
            controller?.abort();
        });

        return { kind, labels, permissions, products, brands, units, directory, directoryLabel, parentSeed, addChild, statusCounts, brandStatuses, isTree, editor, results, metadata, loading, failure, toasts, dismissToast,
            filters, sortOptions, brand, category, unit, expanded, selection, working, removal, dialog, detail, detailDialog,
            removeFailure, pageText, treeRows, number, money, load, openEditor, closeEditor, saved, confirmRemove, destroy,
            openDetail, toggle, expandAll, togglePage, bulkStatus, bulkFailure, formRevision, brandAdded, brandPages, brandRange, brandEditing, editBrand, closeBrandEditor, brandUpdated, pendingBrandStatus, brandStatusFailure, setBrandStatus, restoreBrandFocus };
    },
    template: `
        <div class="catalog-workspace" :class="{ 'catalog-brands': directory }">
            <catalog-form v-if="editor" :key="(editor.id || 'new') + '-' + formRevision" :config="config" :record="editor" @saved="saved" @cancel="closeEditor"></catalog-form>
            <div v-if="!config.standalone" v-show="!editor && permissions.view">
                <div v-if="!directory" class="catalog-list-controls">
                    <form class="catalog-filters" role="search" @submit.prevent="load()">
                        <label><span class="sr-only">{{ products ? labels.search : labels.search_entries }}</span>
                            <input v-model="filters.q" type="search" maxlength="200" :placeholder="products ? labels.search : labels.search_entries">
                        </label>
                        <label><span class="sr-only">{{ labels.status }}</span>
                            <select v-model="filters.active"><option value="">{{ labels.all_statuses }}</option><option value="1">{{ labels.active }}</option><option value="0">{{ labels.inactive }}</option></select>
                        </label>
                        <label><span class="sr-only">{{ labels.sort }}</span>
                            <select v-model="filters.sort">
                                <option value="">{{ labels.sort }}</option>
                                <option v-for="option in sortOptions" :value="option" :key="option">{{ labels[option] }}</option>
                            </select>
                        </label>
                        <button type="submit" hidden></button>
                    </form>
                    <button v-if="permissions.create" type="button" class="btn btn-primary" @click="openEditor({})">{{ labels.new[kind] }}</button>
                </div>
                <div v-if="products" class="catalog-relation-filters">
                    <catalog-picker id="filter-category" :label="labels.category_ids" :placeholder="labels.all_categories" :labels="labels"
                        :url="config.urls.categories" v-model="category"></catalog-picker>
                    <catalog-picker id="filter-brand" :label="labels.brand_id" :placeholder="labels.all_brands" :labels="labels"
                        :url="config.urls.brands" v-model="brand"></catalog-picker>
                    <catalog-picker id="filter-unit" :label="labels.unit_id" :placeholder="labels.all_units" :labels="labels"
                        :url="config.urls.units" v-model="unit"></catalog-picker>
                </div>
                <div :class="{ 'catalog-brand-management': directory, 'catalog-brand-management-single': directory && !permissions.create && !brandEditing }">
                    <catalog-brand-quick-form v-if="directory && (permissions.create || brandEditing)"
                        :key="brandEditing?.id || 'new-' + (parentSeed?.id || 0)" :kind="kind" :parent-seed="parentSeed"
                        :parent-url="config.urls.categories" :record="brandEditing" :labels="labels" :url="config.urls.index"
                        @saved="brandEditing ? brandUpdated() : brandAdded()" @cancel="closeBrandEditor"></catalog-brand-quick-form>
                    <Transition name="catalog-brand-panel" mode="out-in" :css="directory" @after-enter="restoreBrandFocus">
                        <catalog-brand-products v-if="directory && brandEditing && config.relatedProducts" :key="brandEditing.id"
                            :brand-id="brands ? brandEditing.id : null" :category-id="isTree ? brandEditing.id : null" :unit-id="units ? brandEditing.id : null" :labels="labels" :url="config.relatedProducts.url"
                            :riyal-symbol="config.riyalSymbol" :locale="config.locale" :number="number"></catalog-brand-products>
                        <section v-else :class="{ 'panel catalog-brand-listing': directory }">
                            <header v-if="directory" class="catalog-brand-listing-header">
                                <h2>{{ labels['all_' + kind + '_heading'] }}</h2>
                            </header>
                            <form v-if="directory" class="catalog-brand-search" role="search" @submit.prevent="load()">
                                <label><span class="sr-only">{{ labels.search_entries }}</span>
                                    <input v-model="filters.q" type="search" maxlength="200" :placeholder="labels.search_entries">
                                </label>
                                <label class="catalog-brand-status-filter"><span class="sr-only">{{ labels.status }}</span>
                                    <select v-model="filters.active">
                                        <option v-for="status in brandStatuses" :key="status.count" :value="status.value">
                                            {{ labels[status.label] }}{{ statusCounts ? ' (' + number(statusCounts[status.count]) + ')' : '' }}
                                        </option>
                                    </select>
                                </label>
                            </form>
                            <div v-if="isTree && results.length && !loading" class="catalog-tree-controls">
                                <button type="button" class="text-link catalog-link-button" @click="expandAll">{{ labels.expand_all }}</button>
                                <button type="button" class="text-link catalog-link-button" @click="expanded = new Set()">{{ labels.collapse_all }}</button>
                            </div>
                            <div v-if="selection.length && permissions.edit" class="catalog-bulk">
                                <span>{{ labels.selection }} · {{ number(selection.length) }}</span>
                                <button type="button" class="btn btn-light" :disabled="working" @click="bulkStatus(true)">{{ labels.activate }}</button>
                                <button type="button" class="btn btn-light" :disabled="working" @click="bulkStatus(false)">{{ labels.deactivate }}</button>
                                <p v-if="bulkFailure" role="alert" class="catalog-error">{{ bulkFailure }}</p>
                            </div>
                            <p v-if="directory && brandStatusFailure" role="alert" class="catalog-error">{{ brandStatusFailure }}</p>
                            <div :aria-busy="loading" class="catalog-list" :class="{ panel: !directory || failure || (!loading && !results.length) }">
                                <div v-if="loading && directory" class="table-wrap catalog-brand-table catalog-brand-skeleton" role="status">
                                    <span class="sr-only">{{ labels.loading }}</span>
                                    <table aria-hidden="true">
                                        <thead><tr>
                                            <th v-if="permissions.edit || permissions.delete"><i class="catalog-brand-skeleton-box"></i></th>
                                            <th><i class="catalog-brand-skeleton-number"></i></th>
                                            <th>{{ labels[directoryLabel + '_name_en'] }}</th>
                                            <th>{{ labels[directoryLabel + '_name_ar'] }}</th>
                                            <th>{{ labels.status }}</th>
                                            <th v-if="permissions.edit || permissions.delete || (isTree && permissions.create)">{{ labels.actions }}</th>
                                        </tr></thead>
                                        <tbody><tr v-for="row in 5" :key="row" :style="{ '--brand-skeleton-delay': row * 65 + 'ms' }">
                                            <td v-if="permissions.edit || permissions.delete"><i class="catalog-brand-skeleton-box"></i></td>
                                            <td><i class="catalog-brand-skeleton-number"></i></td>
                                            <td><i :class="{ 'catalog-brand-skeleton-short': row % 2 === 0 }"></i></td>
                                            <td><i :class="{ 'catalog-brand-skeleton-short': row % 2 !== 0 }"></i></td>
                                            <td><i class="catalog-brand-skeleton-switch"></i></td>
                                            <td v-if="permissions.edit || permissions.delete">
                                                <div class="catalog-row-actions">
                                                    <i v-if="permissions.edit" class="catalog-brand-skeleton-action"></i>
                                                    <i v-if="permissions.delete" class="catalog-brand-skeleton-action"></i>
                                                </div>
                                            </td>
                                        </tr></tbody>
                                    </table>
                                </div>
                                <div v-else-if="loading" role="status" class="catalog-skeleton">
                                    <span class="sr-only">{{ labels.loading }}</span>
                                    <i v-for="index in 5" :key="index"></i>
                                </div>
                                <p v-else-if="failure" class="catalog-state" role="alert">
                                    {{ failure }} <button type="button" class="text-link catalog-link-button" @click="load()">{{ labels.retry }}</button>
                                </p>
                                <div v-else-if="!results.length" class="catalog-state"><strong>{{ directory && !filters.q && !filters.active ? labels['empty_' + kind] : labels.empty }}</strong></div>
                                <catalog-brand-directory v-else-if="directory" :records="isTree ? treeRows : results" :labels="labels" :permissions="permissions"
                                    v-model:selection="selection" :working="working" :number="number" :first="metadata.from || 1"
                                    :hierarchy="isTree" :name-prefix="directoryLabel" :expanded="expanded" :pending-status="pendingBrandStatus" @set-status="setBrandStatus"
                                    @toggle="toggle" @child="addChild" @edit="editBrand" @remove="confirmRemove"></catalog-brand-directory>
                                <div v-else class="table-wrap">
                                    <table>
                                        <thead><tr>
                                            <th v-if="permissions.edit" scope="col"><input type="checkbox" :aria-label="labels.select_page"
                                                :checked="results.length === selection.length" :disabled="working" @change="togglePage"></th>
                                            <th scope="col">{{ labels.name }}</th>
                                            <template v-if="products"><th scope="col">{{ labels.brand_id }}</th><th scope="col">{{ labels.category_ids }}</th><th scope="col">{{ labels.price }}</th><th scope="col">{{ labels.unit_id }}</th></template>
                                            <template v-else><th scope="col">{{ labels.product_count }}</th><th scope="col">{{ labels.sort_order }}</th></template>
                                            <th scope="col">{{ labels.status }}</th><th scope="col">{{ labels.actions }}</th>
                                        </tr></thead>
                                        <tbody><tr v-for="record in results" :key="record.id">
                                            <td v-if="permissions.edit"><input type="checkbox" :aria-label="labels.selection + ' ' + record.name" v-model="selection" :value="record.id" :disabled="working"></td>
                                            <td><div class="catalog-cell-name">
                                                <img v-if="record.image_url" :src="record.image_url" alt="" class="catalog-thumbnail">
                                                <div>
                                                    <button type="button" class="text-link catalog-link-button" @click="openDetail(record)">{{ record.name }}</button>
                                                    <small v-if="products || record.slug" dir="auto">{{ products ? record.sku : record.slug }}</small>
                                                </div>
                                            </div></td>
                                            <template v-if="products">
                                                <td>{{ record.brand?.name || labels.unchosen }}</td>
                                                <td><div class="catalog-category-tags">
                                                    <span v-for="item in record.categories" :key="item.id">{{ item.name }}</span>
                                                    <span v-if="!record.categories.length">{{ record.category || labels.unchosen }}</span>
                                                </div></td>
                                                <td><span class="mawrid-riyal-amount" dir="ltr"><img class="mawrid-riyal-symbol" :src="config.riyalSymbol" width="18" height="20" :alt="labels.saudi_riyal"><bdi>{{ money.format(record.price) }}</bdi></span></td>
                                                <td>{{ record.catalog_unit?.name || record.unit || labels.unchosen }}</td>
                                            </template>
                                            <template v-else><td>{{ number(record.products_count) }}</td><td>{{ number(record.sort_order) }}</td></template>
                                            <td><span class="catalog-badge" :data-inactive="!record.active">{{ record.active ? labels.active : labels.inactive }}</span></td>
                                            <td><div class="catalog-row-actions">
                                                <button v-if="permissions.edit" type="button" class="text-link catalog-link-button" @click="openEditor(record)">{{ labels.edit }}</button>
                                                <button v-if="permissions.delete" type="button" class="text-link catalog-link-button" @click="confirmRemove(record)">{{ labels.delete }}</button>
                                                <span v-if="!permissions.edit && !permissions.delete">{{ labels.unchosen }}</span>
                                            </div></td>
                                        </tr></tbody>
                                    </table>
                                </div>
                            </div>
                            <nav v-if="metadata.total && !failure" class="catalog-pagination" :aria-label="pageText">
                                <span role="status">{{ directory ? brandRange : pageText }}</span>
                                <button class="btn btn-light" type="button" :disabled="loading || metadata.current_page <= 1" @click="load(metadata.current_page - 1)">{{ labels.previous }}</button>
                                <template v-for="page in (directory ? brandPages : [])" :key="page">
                                    <button v-if="typeof page === 'number'" class="btn" :class="page === metadata.current_page ? 'btn-primary' : 'btn-light'" type="button"
                                        :aria-current="page === metadata.current_page ? 'page' : undefined" :disabled="loading" @click="page !== metadata.current_page && load(page)">{{ number(page) }}</button>
                                    <span v-else class="catalog-brand-pagination-gap" aria-hidden="true">…</span>
                                </template>
                                <button class="btn btn-light" type="button" :disabled="loading || metadata.current_page >= metadata.last_page" @click="load(metadata.current_page + 1)">{{ labels.next }}</button>
                            </nav>
                        </section>
                    </Transition>
                </div>
            </div>
            <div class="sr-only" aria-live="polite" aria-relevant="additions">
                <div v-for="toast in toasts" :key="toast.id">{{ toast.message }}</div>
            </div>
            <div v-if="toasts.length" class="success-toast-stack">
                <div v-for="toast in toasts" :key="toast.id" class="success-toast" data-visible="true">
                    <span class="success-toast-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"></path></svg>
                    </span>
                    <strong aria-hidden="true">{{ toast.message }}</strong>
                    <button class="success-toast-close" type="button" :aria-label="labels.dismiss" @click="dismissToast(toast.id)">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"></path></svg>
                    </button>
                </div>
            </div>
            <dialog ref="dialog" class="catalog-dialog" aria-labelledby="catalog-delete-title" @cancel="working && $event.preventDefault()">
                <h2 id="catalog-delete-title">{{ labels.delete_title }}</h2>
                <p v-if="removal">{{ (directory ? labels[directoryLabel + '_delete_confirm'] : labels.delete_confirm).replace(':name', removal.name) }}</p>
                <p v-if="removeFailure" class="catalog-error" role="alert">{{ removeFailure }}</p>
                <div class="catalog-dialog-actions">
                    <button type="button" class="btn btn-light" autofocus :disabled="working" @click="dialog.close()">{{ labels.cancel }}</button>
                    <button type="button" class="btn catalog-danger" :disabled="working" @click="destroy">{{ working ? labels.saving : labels.delete }}</button>
                </div>
            </dialog>
            <dialog ref="detailDialog" class="catalog-dialog" aria-labelledby="catalog-detail-title">
                <template v-if="detail">
                    <h2 id="catalog-detail-title">{{ detail.name }}</h2>
                    <img v-if="detail.image_url" :src="detail.image_url" alt="" class="catalog-image-preview">
                    <p v-if="detail.description" class="catalog-detail-description">{{ detail.description }}</p>
                    <span class="catalog-badge" :data-inactive="!detail.active">{{ detail.active ? labels.active : labels.inactive }}</span>
                    <div class="catalog-dialog-actions">
                        <button type="button" class="btn btn-light" autofocus @click="detailDialog.close()">{{ labels.back }}</button>
                    </div>
                </template>
            </dialog>
        </div>
    `,
};
