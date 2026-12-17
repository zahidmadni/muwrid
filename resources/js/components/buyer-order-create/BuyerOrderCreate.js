import { computed, onUnmounted, ref, watch } from 'vue';
import { requestCatalog, requestError } from '../catalog/api.js';
import OrderIcon from '../orders/OrderIcon.js';
import ComboInput from '../orders/ComboInput.js';
import EditableText from '../orders/EditableText.js';
import ReferenceField from '../orders/ReferenceField.js';

/**
 * The buyer's "Create order" page. Same layout and fields as the admin Create order popup, shown as a page
 * and without the buyer picker: the signed-in buyer is the customer. Prices, VAT and promotions come from the
 * server's quote; admin-only fields (warehouse, payment, delivery charges, unit prices) are not offered.
 */
export default {
    props: { config: { type: Object, required: true } },
    components: { OrderIcon, ComboInput, EditableText, ReferenceField },
    setup({ config }) {
        const labels = config.labels;
        const details = ref(Object.fromEntries(Object.entries(config.details).map(([key, value]) => [key, value ?? ''])));
        const lines = ref(config.quote.lines);
        const quote = ref(config.quote);
        const upload = ref(null);
        const search = ref('');
        const pendingQuote = ref(false);
        const busy = ref('');
        const error = ref([]);
        const errorFields = ref({});
        const quoteError = ref('');
        const notice = ref(config.saved ? labels.resumed : '');
        const attempted = ref(false);
        const integers = new Intl.NumberFormat(config.locale);
        const amounts = new Intl.NumberFormat(config.locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const money = amount => amounts.format((amount ?? 0) / 100);
        const choice = (text, count) => {
            const parts = text.split('|');
            const part = parts.find(item => item.startsWith('{'+count+'}')) ?? parts[parts.length - 1];
            return part.replace(/^(\{\d+\}|\[[^\]]*\])\s*/, '').replace(':count', integers.format(count));
        };
        const fill = (text, values) => Object.entries(values).reduce((result, [key, value]) => result.replace(':'+key, value), text);

        const selection = computed(() => lines.value.map(line => ({ id: line.id, quantity: Number(line.quantity) })));
        const selectionKey = computed(() => JSON.stringify(selection.value));
        const validNumbers = computed(() => selection.value.every(line => Number.isSafeInteger(line.quantity) && line.quantity >= 1 && line.quantity <= 1000000));
        const lineErrors = computed(() => {
            const found = { ...quote.value.errors };
            lines.value.forEach(line => {
                const quantity = Number(line.quantity);
                if (!line.product) found[line.id] = labels.unavailable;
                else if (!Number.isSafeInteger(quantity) || quantity < line.product.minimum || quantity > line.product.maximum) found[line.id] ??= labels.invalid_lines;
            });
            delete found.total;
            return found;
        });
        const validQuote = computed(() => !pendingQuote.value && !quoteError.value && validNumbers.value && lines.value.length > 0
            && Object.keys(lineErrors.value).length === 0 && !quote.value.errors.total);
        const fieldErrors = computed(() => {
            if (!attempted.value) return {};
            const found = {};
            if (!details.value.department.trim()) found.department = labels.required;
            if (!details.value.address.trim()) found.address = labels.required;
            if (details.value.required_date && details.value.required_date < config.today) found.required_date = labels.required_fields;
            if (!lines.value.length) found.lines = labels.add_product;
            return found;
        });
        const fieldError = field => fieldErrors.value[field] ?? '';
        const hasErrors = computed(() => Object.keys(fieldErrors.value).length > 0 || (attempted.value && Object.keys(lineErrors.value).length > 0));
        let debounce;
        let quoteRequest;

        const call = (url, method, body, signal) => requestCatalog(url, { method, body, signal, csrfToken: config.csrf });
        const draftBody = () => ({ token: config.token, details: { ...details.value }, lines: selection.value, step: 1 });

        function setError(failure) {
            errorFields.value = failure.errors || {};
            const messages = Object.values(failure.errors || {}).flat();
            error.value = messages.length ? messages : [requestError(failure, labels)];
        }
        function changed() {
            notice.value = '';
            error.value = [];
            errorFields.value = {};
        }

        async function refreshQuote() {
            clearTimeout(debounce);
            quoteRequest?.abort();
            const active = new AbortController();
            quoteRequest = active;
            quoteError.value = '';
            if (!validNumbers.value) {
                pendingQuote.value = false;
                return;
            }
            pendingQuote.value = true;
            const captured = selectionKey.value;
            try {
                const result = await call(config.urls.quote, 'POST', { lines: selection.value }, active.signal);
                if (active.signal.aborted || captured !== selectionKey.value) return;
                quote.value = result;
                lines.value = result.lines;
            } catch (failure) {
                if (failure.name !== 'AbortError') quoteError.value = requestError(failure, labels);
            } finally {
                if (quoteRequest === active) pendingQuote.value = false;
            }
        }
        watch(selectionKey, () => {
            quoteRequest?.abort();
            clearTimeout(debounce);
            pendingQuote.value = validNumbers.value;
            if (validNumbers.value) debounce = setTimeout(refreshQuote, 180);
        }, { flush: 'sync' });
        watch(details, changed, { deep: true });

        // Only products the buyer can order, at the buyer's prices.
        async function searchProducts(term, signal) {
            const url = new URL(config.urls.products, window.location.origin);
            if (term) url.searchParams.set('q', term);
            return (await requestCatalog(url, { signal })).products;
        }
        function mergeLines(incoming) {
            const merged = new Map(lines.value.map(line => [line.id, line]));
            incoming.forEach(line => merged.set(line.id, { ...merged.get(line.id), ...line }));
            if (merged.size > config.maxLines) {
                error.value = [labels.max_lines];
                return false;
            }
            lines.value = [...merged.values()];
            return true;
        }
        function addProduct(product) {
            changed();
            const existing = lines.value.find(line => line.id === product.id);
            if (existing) existing.quantity = Math.min(product.maximum, (Number(existing.quantity) || 0) + 1);
            else mergeLines([{ id: product.id, product, quantity: product.minimum }]);
        }
        function setQuantity(line, value) {
            changed();
            line.quantity = value;
        }
        function remove(id) {
            changed();
            lines.value = lines.value.filter(line => line.id !== id);
        }
        async function importFile(event) {
            const file = event.target.files[0];
            event.target.value = '';
            if (!file || busy.value) return;
            changed();
            busy.value = 'import';
            const form = new FormData();
            form.append('file', file);
            try {
                const result = await call(config.urls.import, 'POST', form);
                if (mergeLines(result.lines)) notice.value = labels.file_done;
            } catch (failure) {
                setError(failure);
            } finally {
                busy.value = '';
            }
        }

        async function saveDraft() {
            if (busy.value) return;
            changed();
            busy.value = 'save';
            try {
                await call(config.urls.draft, 'PUT', draftBody());
                notice.value = labels.saved;
            } catch (failure) {
                setError(failure);
            } finally {
                busy.value = '';
            }
        }
        async function submit() {
            attempted.value = true;
            if (busy.value || Object.keys(fieldErrors.value).length || !validQuote.value) return;
            changed();
            busy.value = 'submit';
            try {
                const result = await call(config.urls.submit, 'POST', { ...draftBody(), fingerprint: quote.value.fingerprint });
                window.location.assign(result.url);
            } catch (failure) {
                busy.value = '';
                setError(failure);
                if (failure.errors?.lines) await refreshQuote();
            }
        }

        onUnmounted(() => {
            clearTimeout(debounce);
            quoteRequest?.abort();
        });

        return {
            config, labels, details, lines, quote, upload, search, pendingQuote, busy, error, errorFields, quoteError, notice, integers,
            money, choice, fill, lineErrors, validQuote, validNumbers, fieldError, hasErrors,
            refreshQuote, searchProducts, addProduct, setQuantity, remove, importFile, saveDraft, submit,
        };
    },
    template: `
      <div class="ow boc-page">
        <a class="text-link boc-back" :href="config.urls.orders"><span aria-hidden="true">←</span>{{ labels.back }}</a>
        <div class="boi oc oc-page">
          <header class="boi-head">
            <span class="boi-head-icon"><OrderIcon name="document"/></span>
            <div class="boi-head-copy"><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
          </header>

          <form id="boc-form" class="boi-body oc-body" autocomplete="off" novalidate @submit.prevent="submit">
            <div class="oc-main">
              <section class="boi-card">
                <h3>{{ labels.order_details }}</h3>
                <div class="oc-grid">
                  <label :class="{ 'oc-invalid': fieldError('department') }">{{ labels.department }} <span class="boi-required">*</span>
                    <ComboInput v-model="details.department" input-class="oc-text" :search="term => config.departments.filter(name => name.toLowerCase().includes(term.toLowerCase()))"
                      :item-key="name => name" :label="labels.department" :placeholder="labels.department_hint" :empty-text="labels.department_hint" :invalid="!!fieldError('department')" :min-width="0"
                      :disabled="!!busy" @pick="name => details.department = name" v-slot="{ item }">{{ item }}</ComboInput>
                    <small v-if="fieldError('department')">{{ fieldError('department') }}</small>
                  </label>
                  <label :class="{ 'oc-invalid': error.length && errorFields.reference }">{{ labels.reference }}
                    <ReferenceField v-model="details.reference" :url="config.urls.reference" :labels="labels" :placeholder="labels.reference_hint" :disabled="!!busy" :invalid="error.length > 0 && !!errorFields.reference"/>
                  </label>
                  <label>{{ labels.priority }}
                    <select v-model="details.priority" :disabled="!!busy">
                      <option v-for="priority in config.priorities" :key="priority" :value="priority">{{ labels[priority] }}</option>
                    </select>
                  </label>
                  <label :class="{ 'oc-invalid': fieldError('required_date') }">{{ labels.expected_delivery }}
                    <input v-model="details.required_date" type="date" :min="config.today" :disabled="!!busy" :aria-invalid="!!fieldError('required_date')">
                    <small v-if="fieldError('required_date')">{{ fieldError('required_date') }}</small>
                  </label>
                </div>
              </section>

              <section class="boi-card">
                <h3>{{ labels.delivery }}</h3>
                <div class="oc-grid">
                  <!-- Free-text fields are EditableText, not <input>s: browsers never autofill or restore them. -->
                  <label>{{ labels.receiver_name }}
                    <EditableText v-model="details.receiver_name" class="oc-text" :label="labels.receiver_name" :maxlength="120" :disabled="!!busy"/>
                  </label>
                  <label>{{ labels.receiver_mobile }}
                    <EditableText v-model="details.receiver_mobile" class="oc-text" :label="labels.receiver_mobile" dir="ltr" inputmode="tel" :maxlength="20" placeholder="05XXXXXXXX" :disabled="!!busy"/>
                  </label>
                  <label class="oc-span" :class="{ 'oc-invalid': fieldError('address') }">{{ labels.delivery_address }} <span class="boi-required">*</span>
                    <EditableText v-model="details.address" class="oc-text oc-area" multiline :maxlength="1000" :placeholder="labels.address_hint" :label="labels.delivery_address" :invalid="!!fieldError('address')" :disabled="!!busy"/>
                    <small v-if="fieldError('address')">{{ fieldError('address') }}</small>
                  </label>
                  <label class="oc-span">{{ labels.notes }}
                    <EditableText v-model="details.notes" class="oc-text oc-area" multiline :maxlength="2000" :placeholder="labels.notes_hint" :label="labels.notes" :disabled="!!busy"/>
                  </label>
                </div>
              </section>

              <section class="boi-card">
                <div class="boc-products-head">
                  <h3>{{ labels.products }} <span class="boi-required">*</span></h3>
                  <span class="boc-file">
                    <a class="boi-link" :href="config.urls.template" :title="labels.file_instructions">{{ labels.template }}</a>
                    <button type="button" class="ow-btn" :disabled="!!busy" @click="upload.click()"><OrderIcon name="upload"/>{{ busy === 'import' ? labels.loading : labels.import }}</button>
                    <input ref="upload" type="file" hidden accept=".xlsx" @change="importFile">
                  </span>
                </div>
                <div class="oc-search ow-search"><OrderIcon name="search"/>
                  <ComboInput v-model="search" :search="searchProducts" :item-key="product => product.id" clear-on-pick :label="labels.search_products" :disabled="!!busy"
                    :placeholder="labels.search_products" :empty-text="labels.no_matches" :loading-text="labels.searching" @pick="addProduct" v-slot="{ item: product }">
                    <img v-if="product.image" :src="product.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                    <span class="boi-picker-copy"><strong>{{ product.name }}</strong><small><bdi>{{ product.sku }}</bdi> · <bdi>{{ money(product.price) }}</bdi><template v-if="product.unit"> · {{ product.unit }}</template></small></span>
                  </ComboInput>
                </div>
                <p v-if="!lines.length" :class="['oc-empty', { 'oc-empty-error': fieldError('lines') }]"><OrderIcon name="box"/>{{ fieldError('lines') || labels.no_products_hint }}</p>
                <div v-else class="oc-lines-wrap">
                  <table class="oc-lines">
                    <thead><tr><th>{{ labels.product }}</th><th>{{ labels.quantity }}</th><th class="oc-num">{{ labels.unit_price }}</th><th class="oc-num">{{ labels.line_total }}</th><th><span class="boi-sr">{{ labels.remove }}</span></th></tr></thead>
                    <tbody>
                      <tr v-for="line in lines" :key="line.id">
                        <td><div class="oc-product">
                          <img v-if="line.product?.image" :src="line.product.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                          <span><strong><bdi>{{ line.product?.name || labels.unavailable }}</bdi></strong>
                            <small v-if="line.product"><bdi>{{ line.product.sku }}</bdi><template v-if="line.product.unit"> · {{ line.product.unit }}</template><template v-if="line.product.minimum > 1"> · {{ fill(labels.min, { count: integers.format(line.product.minimum) }) }}</template></small>
                            <small v-if="lineErrors[line.id]" class="oc-line-error">{{ lineErrors[line.id] }}</small></span>
                        </div></td>
                        <td :class="{ 'oc-invalid': lineErrors[line.id] }"><input v-if="line.product" :value="line.quantity" class="oc-qty" type="number" step="1" inputmode="numeric"
                          :min="line.product.minimum" :max="line.product.maximum" :disabled="!!busy" :aria-label="labels.quantity+' '+line.product.name" @input="setQuantity(line, $event.target.value)"></td>
                        <td class="oc-num"><bdi v-if="line.product">{{ money(line.product.price) }}</bdi></td>
                        <td class="oc-num"><bdi v-if="line.product && Number(line.quantity) > 0">{{ money(line.total ?? line.product.price * Number(line.quantity)) }}</bdi></td>
                        <td><button type="button" class="boi-row-remove" :aria-label="labels.remove" :title="labels.remove" :disabled="!!busy" @click="remove(line.id)"><OrderIcon name="close"/></button></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </section>
            </div>

            <aside class="oc-side">
              <section class="boi-card oc-summary">
                <h3>{{ labels.summary }}</h3>
                <dl>
                  <div><dt>{{ choice(labels.items_count, lines.length) }}</dt><dd></dd></div>
                  <div><dt>{{ labels.subtotal }}</dt><dd><img :src="config.currency" :alt="labels.currency"><bdi>{{ money(quote.totals.subtotal) }}</bdi></dd></div>
                  <div><dt>{{ labels.vat }}</dt><dd><img :src="config.currency" :alt="labels.currency"><bdi>{{ money(quote.totals.tax) }}</bdi></dd></div>
                  <div class="oc-total"><dt>{{ labels.total }}</dt><dd><img :src="config.currency" :alt="labels.currency"><bdi>{{ money(quote.totals.total) }}</bdi></dd></div>
                </dl>
                <p v-if="pendingQuote" class="boc-status" role="status">{{ labels.pricing }}</p>
                <div v-if="quoteError || quote.errors.total" class="boc-status boc-status-error" role="alert">
                  {{ quoteError || quote.errors.total }}
                  <button v-if="quoteError" type="button" class="ow-btn" @click="refreshQuote">{{ labels.refresh_quote }}</button>
                </div>
              </section>
              <section class="boi-card boc-approval">
                <OrderIcon name="clock"/><div><strong>{{ labels.approval }}</strong><p>{{ labels.approval_hint }}</p></div>
              </section>
            </aside>
          </form>

          <footer class="boi-foot">
            <div class="boi-foot-status" role="status" aria-live="polite">
              <template v-if="error.length"><span class="boi-dot boi-dot-error"></span><span>{{ error.join(' ') }}</span></template>
              <template v-else-if="hasErrors"><span class="boi-dot boi-dot-error"></span>{{ labels.fix_lines }}</template>
              <template v-else-if="notice"><span class="boi-dot boi-dot-ok"></span>{{ notice }}</template>
            </div>
            <button type="button" class="ow-btn" :disabled="!!busy || !validNumbers" @click="saveDraft">{{ busy === 'save' ? labels.loading : labels.save }}</button>
            <button type="submit" form="boc-form" class="ow-btn ow-primary" :disabled="!!busy || pendingQuote">
              <span v-if="busy === 'submit'" class="boi-spinner"></span><OrderIcon v-else name="check"/> {{ busy === 'submit' ? labels.submitting : labels.submit }}
            </button>
          </footer>
        </div>
      </div>
    `,
};
