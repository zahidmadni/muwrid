import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { catalogUrl, requestCatalog, uploadCatalog } from '../catalog/api.js';
import FilterDrawer from '../FilterDrawer.js';
import ProductEditor from './ProductEditor.js';
import CatalogueWorkspace from './CatalogueWorkspace.js';

export default {
    components: { FilterDrawer, ProductEditor, CatalogueWorkspace },
    props: { config: { type: Object, required: true } },
    setup({ config }) {
        const { labels, urls, permissions, mode, vendor } = config;
        const reviewMode = ['approvals', 'changes'].includes(mode);
        const opts = () => ({ status: '' });
        const filters = ref(opts());
        const draft = ref(opts());
        const query = ref('');
        const rows = ref([]);
        const counts = ref({});
        const page = ref(1);
        const last = ref(1);
        const editor = ref(config.editor);
        const options = ref(null);
        const errors = ref({});
        const error = ref('');
        const saved = ref(false);
        const busy = ref(false);
        const uploadProgress = ref(null);
        const loading = ref(false);
        const selected = ref([]);
        const expanded = ref(null);
        const decision = ref('');
        const reason = ref('');
        const messages = ref(null);
        const messagePage = ref(1);
        const messageLast = ref(1);
        let timer;
        let controller;
        const api = (url, settings = {}) => requestCatalog(url, { csrfToken: config.csrf, ...settings });
        const fail = exception => Object.values(exception.errors || {}).flat()[0]
            || (exception.status || exception.endpoint
                ? `${labels.failed} (${exception.status || 'network'}${exception.endpoint ? ` · ${exception.endpoint}` : ''})`
                : labels.failed);
        const success = () => document.dispatchEvent(new CustomEvent('success-toast', { detail: labels.saved }));
        const activeFilters = computed(() => Object.values(filters.value).filter(value => value !== '').length);
        const summaryFields = ['total', 'approved', 'draft', 'pending', 'changes_requested', 'rejected', 'suspended', 'out_of_stock'];

        async function load(target = 1) {
            if (config.editor !== null || !reviewMode) return;
            clearTimeout(timer);
            controller?.abort();
            const request = new AbortController();
            controller = request;
            loading.value = true;
            error.value = '';
            try {
                const response = await api(catalogUrl(urls.list, {
                    q: query.value.trim(), page: target, ...filters.value,
                }), { signal: request.signal });
                if (request.signal.aborted) return;
                if (target > response.last_page) {
                    await load(response.last_page);
                    return;
                }
                rows.value = response.data;
                counts.value = response.counts;
                page.value = response.current_page;
                last.value = response.last_page;
                selected.value = [];
            } catch (exception) {
                if (!request.signal.aborted) error.value = fail(exception);
            } finally {
                if (!request.signal.aborted) loading.value = false;
            }
        }

        async function loadOptions() {
            if (options.value) return;
            try {
                options.value = await api(urls.options);
                error.value = '';
                if (errors.value.options) errors.value = {};
            } catch (exception) {
                error.value = fail(exception);
                if (editor.value) errors.value = { options: [error.value] };
            }
        }

        function openFilters() {
            draft.value = { ...filters.value };
        }

        function applyFilters() {
            filters.value = { ...draft.value };
            load();
        }

        function resetFilters() {
            draft.value = opts();
            applyFilters();
        }

        async function save({ payload, files, draft }) {
            if (busy.value) return;
            busy.value = true;
            errors.value = {};
            const id = editor.value.id;
            try {
                const url = id ? `${urls.index}/${id}` : urls.index;
                let result;
                if (files.length) {
                    const body = new FormData();
                    if (id) body.append('_method', 'PUT');
                    body.append('editor_payload', JSON.stringify(payload));
                    files.forEach(file => body.append('uploads[]', file));
                    uploadProgress.value = 0;
                    result = await uploadCatalog(url, body, config.csrf, value => { uploadProgress.value = value; });
                } else {
                    result = await api(url, { method: id ? 'PUT' : 'POST', body: payload });
                }
                saved.value = true;
                success();
                if (config.editor !== null) {
                    // Let the editor receive the saved flag before the browser fires beforeunload.
                    await nextTick();
                    window.location.assign(draft ? urls.edit.replace('__ID__', result.id) : urls.list);
                    return;
                }
                await load(page.value);
            } catch (exception) {
                errors.value = Object.keys(exception.errors || {}).length ? exception.errors : { product: [fail(exception)] };
            } finally {
                uploadProgress.value = null;
                busy.value = false;
            }
        }

        async function review() {
            if (busy.value) return;
            busy.value = true;
            try {
                await api(urls.review, { method: 'POST', body: { ids: selected.value, decision: decision.value, reason: reason.value } });
                decision.value = '';
                reason.value = '';
                expanded.value = null;
                success();
                await load(page.value);
            } catch (exception) {
                error.value = fail(exception);
            } finally {
                busy.value = false;
            }
        }

        function imageUrl(product, id = product.gallery_ids?.[0]) {
            return id ? (product.gallery_urls?.[id] ?? `${urls.index}/${product.id}/images/${id}`) : product.legacy_image;
        }

        function compareValue(field, value) {
            if (value == null || value === '') return '—';
            if (['price', 'vendor_cost'].includes(field)) return (Number(value) / 100).toFixed(2);
            if (field === 'tags') return value.map(tag => '#' + tag).join('  ');
            if (typeof value === 'boolean') return value ? labels.yes : labels.no;
            return typeof value === 'object' ? JSON.stringify(value) : value;
        }

        async function loadMessages(target = 1) {
            try {
                const data = await api(catalogUrl(urls.notifications, { page: target }));
                messages.value = data.data;
                messagePage.value = data.current_page;
                messageLast.value = data.last_page;
            } catch (exception) {
                error.value = fail(exception);
            }
        }

        onMounted(() => config.editor !== null ? loadOptions() : reviewMode && load());
        onBeforeUnmount(() => {
            clearTimeout(timer);
            controller?.abort();
        });
        watch(query, () => {
            clearTimeout(timer);
            controller?.abort();
            timer = setTimeout(() => load(), 250);
        });

        return {
            config, labels, urls, permissions, mode, vendor, api, reviewMode, query, rows, filters, draft,
            uploadProgress, loadOptions, counts, summaryFields, page, last, loading, editor, options,
            errors, error, busy, saved, selected, expanded, decision, reason, messages, messagePage,
            messageLast, activeFilters, load, openFilters, applyFilters, resetFilters, save,
            review, imageUrl, compareValue, loadMessages,
        };
    },
    template: `
      <template v-if="config.editor !== null">
        <ProductEditor :key="editor?.id ?? 'new'" :record="editor || {}" :options="options" :labels="labels" :permissions="permissions" :vendor="vendor" :saved="saved"
          :errors="errors" :busy="busy" :api="api" :urls="urls" :locale="config.locale" :upload-progress="uploadProgress" @save="save" @load-options="loadOptions" />
      </template>
      <CatalogueWorkspace v-else-if="!reviewMode" :config="config" />
      <template v-else>
        <header class="page-heading catalogue-page-heading">
          <div>
            <span class="eyebrow">{{ labels.catalogue_label }}</span>
            <h2>{{ labels[mode] }}</h2>
            <p>{{ mode === 'approvals' ? labels.approvals_intro : labels.changes_intro }}</p>
          </div>
        </header>
        <section class="panel">
          <div class="catalogue-toolbar">
            <label class="catalogue-search"><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg><input v-model="query" type="search" maxlength="160" :placeholder="labels.search" :aria-label="labels.search"></label>
            <div class="catalogue-actions">
              <FilterDrawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply" :reset-label="labels.reset"
                  :active-count="activeFilters" @open="openFilters" @apply="applyFilters" @reset="resetFilters">
                <label>{{ labels.status }}
                    <select v-model="draft.status">
                        <option value="">{{ labels.statuses.pending }}</option>
                        <option v-for="value in ['approved','rejected','changes_requested']" :key="value" :value="value">{{ labels.statuses[value] }}</option>
                    </select>
                </label>
              </FilterDrawer>
            </div>
          </div>
          <div class="catalogue-summary">
            <span v-for="key in summaryFields" :key="key">{{ labels.statuses[key] ?? labels[key] }} <strong>{{ counts[key] ?? 0 }}</strong></span>
          </div>
          <p v-if="error" class="text-danger panel-body" role="alert">{{ error }}</p>
          <form v-if="selected.length" class="panel-body catalogue-actions" @submit.prevent="review">
              <select v-model="decision" :aria-label="labels.decision" required>
                <option value="">{{ labels.decision }}</option>
                <option v-for="value in ['approved','rejected','changes_requested'].filter(value=>permissions[value])" :key="value" :value="value">{{ labels.statuses[value] }}</option>
              </select>
              <input v-if="decision && decision !== 'approved'" v-model="reason" :placeholder="labels.reason" :aria-label="labels.reason" required maxlength="2000">
              <button class="btn btn-primary" :disabled="busy">{{ labels.apply }}</button>
          </form>
          <div class="table-wrap" :aria-busy="loading">
            <table class="catalogue-table">
              <thead><tr>
                <th v-if="!vendor" scope="col">{{ labels.select }}</th>
                <th scope="col">{{ labels.product }}</th>
                <th>{{ labels.fields.sku }}</th><th>{{ labels.status }}</th><th>{{ labels.reason }}</th><th>{{ labels.actions }}</th>
              </tr></thead>
              <tbody>
                <template v-for="record in rows" :key="record.id">
                  <tr>
                    <td v-if="!vendor"><input v-if="record.status==='pending' && (permissions.approved || permissions.rejected || permissions.changes_requested)" v-model="selected" type="checkbox" :value="record.id" :aria-label="labels.select + ' ' + record.product.sku"></td>
                    <td>{{ record.product.label || '—' }}<small v-if="record.product.vendor_name"> · {{ record.product.vendor_name }}</small></td>
                    <td><bdi>{{ record.product.sku }}</bdi></td><td>{{ labels.statuses[record.status] }}</td><td>{{ record.reason ?? '—' }}</td>
                    <td><button class="btn btn-light btn-small" type="button" @click="expanded=expanded===record.id?null:record.id">{{ labels.compare }}</button></td>
                  </tr>
                  <tr v-if="expanded===record.id"><td :colspan="vendor?5:6">
                    <table class="catalogue-review-table"><thead><tr><th>{{ labels.field }}</th><th>{{ labels.current }}</th><th>{{ labels.proposed }}</th></tr></thead>
                    <tbody><tr v-for="(value,field) in record.proposed" :key="field"><td>{{ labels.fields[field] ?? field }}</td><td><template v-if="field==='gallery_ids'"><img v-for="image in record.existing[field] || []" :key="image" class="catalogue-review-image" :src="imageUrl(record.product,image)" :alt="labels.images"></template><template v-else>{{ compareValue(field,record.existing[field]) }}</template></td>
                        <td><template v-if="field==='gallery_ids'"><img v-for="image in value || []" :key="image" class="catalogue-review-image" :src="imageUrl(record.product,image)" :alt="labels.images"></template><template v-else>{{ compareValue(field,value) }}</template></td></tr></tbody>
                    </table>
                  </td></tr>
                </template>
              </tbody>
            </table>
          </div>
          <p v-if="!rows.length" class="panel-body catalogue-empty" role="status">{{ loading ? labels.loading : labels.empty }}</p>
          <div v-if="last>1" class="catalogue-pagination">
              <button class="btn btn-light" :disabled="page<=1 || loading" @click="load(page-1)">{{ labels.previous }}</button>
              <span>{{ page }} / {{ last }}</span>
              <button class="btn btn-light" :disabled="page>=last || loading" @click="load(page+1)">{{ labels.next }}</button>
          </div>
        </section>
      </template>
      <details v-if="config.editor===null" class="panel panel-body catalogue-feeds" @toggle="$event.target.open && loadMessages()">
            <summary>{{ labels.notifications }}</summary>
            <ul v-if="messages?.length"><li v-for="message in messages" :key="message.id"><a class="text-link" :href="message.url"><bdi>{{ message.sku }}</bdi></a> · {{ labels.statuses[message.event] ?? labels.import_status[message.event] ?? labels[message.event] }}<p v-if="message.reason">{{ message.reason }}</p></li></ul>
            <p v-else>{{ labels.empty }}</p>
            <div v-if="messageLast>1" class="catalogue-pagination"><button class="btn btn-light" :disabled="messagePage<=1" @click="loadMessages(messagePage-1)">{{ labels.previous }}</button><button class="btn btn-light" :disabled="messagePage>=messageLast" @click="loadMessages(messagePage+1)">{{ labels.next }}</button></div>
      </details>
    `,
};
