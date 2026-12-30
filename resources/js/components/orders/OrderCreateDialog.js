import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { requestCatalog } from '../catalog/api.js';
import OrderIcon from './OrderIcon.js';
import BuyerPicker from './BuyerPicker.js';
import ComboInput from './ComboInput.js';
import EditableText from './EditableText.js';
import ReferenceField from './ReferenceField.js';
import './bulk-order-import.css';
import './order-create.css';

// Today in the server's business time zone, not the browser's.
const today = timeZone => new Intl.DateTimeFormat('en-CA', { timeZone, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
const blankForm = timeZone => ({
    order_date: today(timeZone), reference: '', warehouse_code: '', expected_delivery_date: '',
    receiver_name: '', receiver_mobile: '', delivery_address: '', notes: '',
    payment_type: 'paid', payment_method: 'cash', payment_within_days: '30', delivery_charges: '', cod_amount: '',
});
// Amounts are typed in SAR; work in halalas to avoid floating point drift.
const halalas = value => {
    const match = /^\s*(\d{1,8})(?:\.(\d{1,2}))?\s*$/.exec(String(value ?? ''));
    return match ? Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0')) : 0;
};

/**
 * Manual order entry for admins. The form is sent as import rows (one per product, order details on the first),
 * so it shares the bulk import's validation, pricing and order creation on the server.
 * With config.edit it corrects an existing order instead: same form, filled in, saved to urls.save.
 */
export default {
    components: { OrderIcon, BuyerPicker, ComboInput, EditableText, ReferenceField },
    props: ['config'],
    emits: ['created'],
    setup(props, { emit, expose }) {
        const { labels, urls, csrf, companies, warehouses, locale, currency, edit } = props.config;
        const amounts = new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const integers = new Intl.NumberFormat(locale);
        const money = value => amounts.format(value / 100);
        const choice = (text, count) => {
            const parts = text.split('|');
            const part = parts.find(item => item.startsWith('{'+count+'}')) ?? parts[parts.length - 1];
            return part.replace(/^(\{\d+\}|\[[^\]]*\])\s*/, '').replace(':count', integers.format(count));
        };
        const fill = (text, values) => Object.entries(values).reduce((result, [key, value]) => result.replace(':'+key, value), text);

        const dialog = ref(null);
        const form = reactive(blankForm(props.config.timezone));
        const lines = ref([]);
        const buyer = ref(null);
        const fieldErrors = ref({});
        const lineErrors = ref({});
        const notice = ref('');
        const submitting = ref(false);
        const attempted = ref(false);
        const search = ref('');
        let nextKey = 0;
        let validateTimer;
        let validateRequest;
        let pricing;
        let repricing;

        // A buyer's discount follows the quantity, rounded the way the server does.
        const lineDiscount = line => {
            const quantity = Number(line.quantity) || 0;
            return line.discount ? Math.min(halalas(line.price) * quantity, Math.floor((2 * line.discount * quantity + line.ordered) / (2 * line.ordered))) : 0;
        };
        const lineTotal = line => Math.round(halalas(line.price) * (Number(line.quantity) || 0)) - lineDiscount(line);
        // The saved subtotal and VAT stand until a product line changes.
        const untouched = computed(() => !!edit && lines.value.length === edit.lines.length
            && lines.value.every((line, index) => line.id === edit.lines[index].id && Number(line.quantity) === Number(edit.lines[index].quantity)
                && halalas(line.price) === halalas(edit.lines[index].price)));
        const locked = !!edit?.items_locked;
        const subtotal = computed(() => untouched.value ? edit.subtotal : lines.value.reduce((sum, line) => sum + lineTotal(line), 0));
        const vat = computed(() => {
            if (untouched.value) return edit.tax;
            const byRate = {};
            lines.value.forEach(line => { byRate[line.vat] = (byRate[line.vat] ?? 0) + lineTotal(line); });
            return Object.entries(byRate).reduce((sum, [rate, net]) => sum + Math.floor((net * Number(rate) + 5000) / 10000), 0);
        });
        const delivery = computed(() => halalas(form.delivery_charges));
        const total = computed(() => subtotal.value + vat.value + delivery.value);
        const itemCount = computed(() => lines.value.reduce((sum, line) => sum + (Number(line.quantity) || 0), 0));
        const hasErrors = computed(() => Object.keys(fieldErrors.value).length > 0 || Object.keys(lineErrors.value).length > 0);
        const error = field => fieldErrors.value[field] ?? '';
        const lineError = (index, field) => lineErrors.value[index]?.[field] ?? '';

        function open() {
            if (edit) load();
            dialog.value.showModal();
        }
        function close() {
            if (!submitting.value) dialog.value.close();
        }
        function guard(event) {
            if (submitting.value) event.preventDefault();
        }
        function reset() {
            Object.assign(form, blankForm(props.config.timezone));
            lines.value = [];
            buyer.value = null;
            fieldErrors.value = {};
            lineErrors.value = {};
            notice.value = '';
            attempted.value = false;
            search.value = '';
        }
        function load() {
            reset();
            Object.assign(form, edit.fields, { order_date: edit.order_date });
            lines.value = edit.lines.map(line => ({ ...line, key: nextKey++, ordered: Number(line.quantity) || 1, filledPrice: null }));
            buyer.value = edit.buyer;
        }
        function failure(exception) {
            if ([401, 419].includes(exception?.status)) return labels.session_expired;
            return Object.values(exception?.errors || {}).flat().find(message => typeof message === 'string') ?? labels.error;
        }

        async function searchProducts(term, signal) {
            const url = new URL(urls.products, window.location.origin);
            url.searchParams.set('q', term);
            if (buyer.value) url.searchParams.set('buyer_id', buyer.value.id);
            return requestCatalog(url, { signal });
        }
        // Another customer may have other prices. Prices the admin typed are left alone.
        async function repriceLines() {
            pricing?.abort();
            if (edit || !lines.value.length) return;
            const request = new AbortController();
            pricing = request;
            const url = new URL(urls.products, window.location.origin);
            lines.value.forEach(line => url.searchParams.append('skus[]', line.sku));
            if (buyer.value) url.searchParams.set('buyer_id', buyer.value.id);
            try {
                const prices = new Map((await requestCatalog(url, { signal: request.signal })).map(product => [product.sku, product.price]));
                lines.value.forEach(line => {
                    const price = prices.get(line.sku);
                    if (price === undefined || line.price !== line.filledPrice) return;
                    line.price = price;
                    line.filledPrice = price;
                });
            } catch (exception) {
                if (!request.signal.aborted) notice.value = failure(exception);
            }
        }
        function addProduct(product) {
            const existing = lines.value.find(line => (line.sku ?? '').toLowerCase() === product.sku.toLowerCase());
            if (existing) existing.quantity = String((Number(existing.quantity) || 0) + 1);
            else lines.value.push({ key: nextKey++, sku: product.sku, name: product.name, image: product.image, stock: product.stock,
                minimum: product.minimum ?? 1, vat: product.vat ?? 0, quantity: String(product.minimum ?? 1), price: product.price, filledPrice: product.price });
        }
        function removeLine(index) {
            if (locked) return;
            lines.value.splice(index, 1);
            lineErrors.value = {};
        }
        function useTotal() {
            form.cod_amount = (total.value / 100).toFixed(2);
        }

        function rows() {
            const header = {
                order_date: form.order_date, warehouse_code: form.warehouse_code, receiver_name: form.receiver_name,
                receiver_mobile: form.receiver_mobile, delivery_address: form.delivery_address, expected_delivery_date: form.expected_delivery_date,
                payment_type: form.payment_type, payment_method: form.payment_type === 'paid' ? form.payment_method : '',
                payment_within_days: form.payment_type === 'credit' ? String(form.payment_within_days) : '',
                delivery_charges: form.delivery_charges, cod_amount: form.cod_amount, notes: form.notes,
            };
            const source = lines.value.length ? lines.value : [{ sku: '', quantity: '1', price: '0' }];
            return source.map((line, index) => ({ line: index + 1, values: {
                order_reference: form.reference, sku: line.sku, quantity: String(line.quantity), unit_price: String(line.price),
                ...(index === 0 ? header : {}),
            } }));
        }
        // Server errors arrive per row and column: order details on row 0, product fields on each line's row.
        function applyErrors(found) {
            const fields = {};
            const perLine = {};
            Object.entries(found).forEach(([index, cells]) => {
                Object.entries(cells).forEach(([column, message]) => {
                    if (['sku', 'quantity', 'unit_price'].includes(column)) {
                        if (lines.value.length) (perLine[index] ??= {})[column] = message;
                    } else {
                        fields[column] ??= message;
                    }
                });
            });
            if (!buyer.value) fields.buyer_id = labels.required;
            if (!lines.value.length) fields.lines = labels.add_product;
            fieldErrors.value = fields;
            lineErrors.value = perLine;
        }
        function editBody(check) {
            const { reference, warehouse_code, expected_delivery_date, receiver_name, receiver_mobile, delivery_address, notes,
                payment_type, delivery_charges, cod_amount } = form;
            return {
                version: edit.version, check,
                fields: { reference, warehouse_code, expected_delivery_date, receiver_name, receiver_mobile, delivery_address, notes, payment_type,
                    payment_method: payment_type === 'paid' ? form.payment_method : '',
                    payment_within_days: payment_type === 'credit' ? String(form.payment_within_days) : '', delivery_charges, cod_amount },
                lines: lines.value.map(line => ({ id: line.id ?? null, sku: line.sku, quantity: String(line.quantity), unit_price: String(line.price) })),
            };
        }
        const send = check => edit
            ? requestCatalog(urls.save, { method: 'PUT', csrfToken: csrf, body: editBody(check), signal: check ? validateRequest.signal : undefined })
            : check ? requestCatalog(urls.validate, { method: 'POST', csrfToken: csrf, body: { source: 'manual', rows: rows() }, signal: validateRequest.signal })
                : requestCatalog(urls.submit, {
                    method: 'POST', csrfToken: csrf,
                    body: { source: 'manual', company_id: buyer.value.company_id, buyer_id: buyer.value.id, rows: rows() },
                });
        async function validate() {
            validateRequest?.abort();
            const request = new AbortController();
            validateRequest = request;
            if (edit && !lines.value.length) {
                applyErrors({});
                return;
            }
            try {
                const result = await send(true);
                applyErrors(result.errors ?? {});
            } catch (exception) {
                if (!request.signal.aborted) notice.value = failure(exception);
            }
        }
        async function submit() {
            if (submitting.value) return;
            attempted.value = true;
            notice.value = '';
            if (!lines.value.length || !buyer.value) {
                await validate();
                return;
            }
            submitting.value = true;
            clearTimeout(validateTimer);
            validateRequest?.abort();
            await repricing;
            try {
                const result = await send(false);
                submitting.value = false;
                dialog.value.close();
                reset();
                emit('created', result.message);
            } catch (exception) {
                submitting.value = false;
                const found = exception.errors ?? {};
                if (exception.status === 422 && Object.keys(found).length && Object.keys(found).every(key => /^\d+$/.test(key))) applyErrors(found);
                else if (found.buyer_id) fieldErrors.value = { ...fieldErrors.value, buyer_id: found.buyer_id[0] };
                else notice.value = failure(exception);
            }
        }
        watch(() => buyer.value?.id, () => { repricing = repriceLines(); });
        // An order collected in full on delivery stays collected in full when its total moves.
        watch(total, (now, before) => {
            if (edit && before > 0 && form.cod_amount !== '' && halalas(form.cod_amount) === before) form.cod_amount = (now / 100).toFixed(2);
        });
        // After the first attempt, keep errors in step with what the admin fixes.
        watch([form, lines, buyer], () => {
            if (!attempted.value || submitting.value) return;
            clearTimeout(validateTimer);
            validateTimer = setTimeout(validate, 400);
        }, { deep: true });
        onBeforeUnmount(() => {
            clearTimeout(validateTimer);
            validateRequest?.abort();
            pricing?.abort();
        });
        expose({ open });

        return {
            edit, locked, lineDiscount, lineTotal, labels, urls, companies, warehouses, currency, money, choice, fill, integers, dialog, form, lines, buyer,
            fieldErrors, lineErrors, notice, submitting, search, searchProducts, subtotal, vat, delivery, total,
            itemCount, hasErrors, error, lineError, halalas, close, guard, addProduct, removeLine, useTotal, submit,
        };
    },
    template: `
      <dialog ref="dialog" class="ow-dialog boi-dialog oc-dialog" :aria-label="labels.title" @cancel="guard">
        <div class="boi oc">
          <header class="boi-head">
            <span class="boi-head-icon"><OrderIcon :name="edit ? 'edit' : 'document'"/></span>
            <div class="boi-head-copy"><h2>{{ labels.title }}</h2><p>{{ labels.intro }}</p></div>
            <button type="button" class="boi-x" :aria-label="labels.close" :title="labels.close" :disabled="submitting" @click="close"><OrderIcon name="close"/></button>
          </header>

          <form id="oc-form" class="boi-body oc-body" autocomplete="off" novalidate @submit.prevent="submit">
            <div class="oc-main">
              <section class="boi-card">
                <h3>{{ labels.order_details }}</h3>
                <div class="oc-grid">
                  <label :class="{ 'oc-invalid': error('order_reference') }">{{ labels.reference }} <span v-if="!edit || edit.fields.reference" class="boi-required">*</span>
                    <ReferenceField v-model="form.reference" :url="urls.reference" :labels="labels" :placeholder="labels.reference_hint" :invalid="!!error('order_reference')"/>
                    <small v-if="error('order_reference')">{{ error('order_reference') }}</small>
                  </label>
                  <label :class="{ 'oc-invalid': error('order_date') }">{{ labels.order_date }} <span class="boi-required">*</span>
                    <input v-model="form.order_date" type="date" :disabled="!!edit" :aria-invalid="!!error('order_date')">
                    <small v-if="error('order_date')">{{ error('order_date') }}</small>
                  </label>
                  <div :class="['oc-field', 'oc-span', { 'oc-invalid': error('buyer_id') }]">
                    <span class="oc-label">{{ labels.buyer }} <span v-if="!edit" class="boi-required">*</span></span>
                    <p v-if="edit" class="oc-fixed"><OrderIcon name="user"/><bdi>{{ edit.buyer.name || '—' }}</bdi><template v-if="edit.buyer.company"> · <bdi>{{ edit.buyer.company }}</bdi></template></p>
                    <BuyerPicker v-else v-model="buyer" :url="urls.buyers" :labels="labels" :invalid="!!error('buyer_id')"/>
                    <small v-if="error('buyer_id')">{{ error('buyer_id') }}</small>
                  </div>
                  <label :class="{ 'oc-invalid': error('warehouse_code') }">{{ labels.warehouse }}
                    <select v-model="form.warehouse_code" :aria-invalid="!!error('warehouse_code')"><option value="">{{ labels.choose_warehouse }}</option>
                      <option v-for="warehouse in warehouses" :key="warehouse.code" :value="warehouse.code">{{ warehouse.name }} ({{ warehouse.code }})</option>
                    </select>
                    <small v-if="error('warehouse_code')">{{ error('warehouse_code') }}</small>
                  </label>
                  <label :class="{ 'oc-invalid': error('expected_delivery_date') }">{{ labels.expected_delivery }}
                    <input v-model="form.expected_delivery_date" type="date" :min="form.order_date" :aria-invalid="!!error('expected_delivery_date')">
                    <small v-if="error('expected_delivery_date')">{{ error('expected_delivery_date') }}</small>
                  </label>
                </div>
              </section>

              <section class="boi-card">
                <h3>{{ labels.delivery }}</h3>
                <div class="oc-grid">
                  <!-- Free-text fields are EditableText, not <input>s: browsers never autofill or restore them. -->
                  <label :class="{ 'oc-invalid': error('receiver_name') }">{{ labels.receiver_name }}
                    <EditableText v-model="form.receiver_name" class="oc-text" :label="labels.receiver_name" :maxlength="120" :invalid="!!error('receiver_name')"/>
                    <small v-if="error('receiver_name')">{{ error('receiver_name') }}</small>
                  </label>
                  <label :class="{ 'oc-invalid': error('receiver_mobile') }">{{ labels.receiver_mobile }}
                    <EditableText v-model="form.receiver_mobile" class="oc-text" :label="labels.receiver_mobile" dir="ltr" inputmode="tel" :maxlength="20" placeholder="05XXXXXXXX" :invalid="!!error('receiver_mobile')"/>
                    <small v-if="error('receiver_mobile')">{{ error('receiver_mobile') }}</small>
                  </label>
                  <label class="oc-span" :class="{ 'oc-invalid': error('delivery_address') }">{{ labels.delivery_address }}
                    <EditableText v-model="form.delivery_address" class="oc-text oc-area" multiline :maxlength="1000" :label="labels.delivery_address" :invalid="!!error('delivery_address')"/>
                    <small v-if="error('delivery_address')">{{ error('delivery_address') }}</small>
                  </label>
                  <label class="oc-span" :class="{ 'oc-invalid': error('notes') }">{{ labels.notes }}
                    <EditableText v-model="form.notes" class="oc-text oc-area" multiline :maxlength="2000" :placeholder="labels.notes_placeholder" :label="labels.notes"/>
                  </label>
                </div>
              </section>

              <section class="boi-card">
                <h3>{{ labels.products }} <span class="boi-required">*</span></h3>
                <p v-if="locked" class="oc-locked">{{ labels.items_locked_hint }}</p>
                <div v-else class="oc-search ow-search"><OrderIcon name="search"/>
                  <ComboInput v-model="search" :search="searchProducts" :item-key="product => product.sku" clear-on-pick :label="labels.search_products"
                    :placeholder="labels.search_products" :empty-text="labels.no_products" :loading-text="labels.searching" @pick="addProduct" v-slot="{ item: product }">
                    <img v-if="product.image" :src="product.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                    <span class="boi-picker-copy"><strong>{{ product.name }}</strong><small><bdi>{{ product.sku }}</bdi> · {{ product.price }}<template v-if="product.stock !== null"> · {{ fill(labels.stock, { count: integers.format(product.stock) }) }}</template></small></span>
                  </ComboInput>
                </div>
                <p v-if="!lines.length" :class="['oc-empty', { 'oc-empty-error': error('lines') }]"><OrderIcon name="box"/>{{ error('lines') || labels.empty_lines }}</p>
                <div v-else class="oc-lines-wrap">
                  <table class="oc-lines">
                    <thead><tr><th>{{ labels.product }}</th><th>{{ labels.quantity }}</th><th>{{ labels.unit_price }}</th><th class="oc-num">{{ labels.line_total }}</th><th><span class="boi-sr">{{ labels.remove }}</span></th></tr></thead>
                    <tbody>
                      <tr v-for="(line, index) in lines" :key="line.key">
                        <td><div class="oc-product">
                          <img v-if="line.image" :src="line.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                          <span><strong>{{ line.name }}</strong><small><bdi>{{ line.sku }}</bdi><template v-if="line.stock !== null"> · {{ fill(labels.stock, { count: integers.format(line.stock) }) }}</template><template v-if="line.minimum > 1"> · {{ fill(labels.min, { count: integers.format(line.minimum) }) }}</template></small>
                          <small v-if="lineError(index, 'sku')" class="oc-line-error">{{ lineError(index, 'sku') }}</small></span>
                        </div></td>
                        <td :class="{ 'oc-invalid': lineError(index, 'quantity') }"><input v-model="line.quantity" class="oc-qty" :disabled="locked" type="number" min="1" step="1" inputmode="numeric" :aria-label="labels.quantity+' '+line.name">
                          <small v-if="lineError(index, 'quantity')">{{ lineError(index, 'quantity') }}</small></td>
                        <td :class="{ 'oc-invalid': lineError(index, 'unit_price') }"><EditableText v-model="line.price" class="oc-text oc-price" inputmode="decimal" dir="ltr" :label="labels.unit_price+' '+line.name"/>
                          <small v-if="lineError(index, 'unit_price')">{{ lineError(index, 'unit_price') }}</small></td>
                        <td class="oc-num"><bdi>{{ money(lineTotal(line)) }}</bdi><small v-if="lineDiscount(line)">{{ fill(labels.discount, { amount: money(lineDiscount(line)) }) }}</small></td>
                        <td><button v-if="!locked" type="button" class="boi-row-remove" :aria-label="labels.remove" :title="labels.remove" @click="removeLine(index)"><OrderIcon name="close"/></button></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </section>
            </div>

            <aside class="oc-side">
              <section class="boi-card">
                <h3>{{ labels.payment }}</h3>
                <div class="oc-field">
                  <span class="oc-label">{{ labels.payment_type }}</span>
                  <div class="boi-segment oc-segment" role="radiogroup" :aria-label="labels.payment_type">
                    <button v-for="type in ['paid','credit']" :key="type" type="button" role="radio" :aria-checked="form.payment_type===type" :aria-pressed="form.payment_type===type" @click="form.payment_type=type">{{ labels[type] }}</button>
                  </div>
                </div>
                <div v-if="form.payment_type==='paid'" class="oc-field" :class="{ 'oc-invalid': error('payment_method') }">
                  <span class="oc-label">{{ labels.payment_method }}</span>
                  <div class="boi-segment oc-segment" role="radiogroup" :aria-label="labels.payment_method">
                    <button v-for="method in ['cash','pos','bank_transfer']" :key="method" type="button" role="radio" :aria-checked="form.payment_method===method" :aria-pressed="form.payment_method===method" @click="form.payment_method=method">{{ labels[method] }}</button>
                  </div>
                  <small v-if="error('payment_method')">{{ error('payment_method') }}</small>
                </div>
                <label v-else-if="form.payment_type==='credit'" class="oc-field" :class="{ 'oc-invalid': error('payment_within_days') }">{{ labels.payment_within }}
                  <input v-model="form.payment_within_days" type="number" min="1" max="365" inputmode="numeric">
                  <small v-if="error('payment_within_days')">{{ error('payment_within_days') }}</small>
                </label>
                <label class="oc-field" :class="{ 'oc-invalid': error('delivery_charges') }">{{ labels.delivery_charges }}
                  <span class="oc-money-input"><img :src="currency" alt=""><EditableText v-model="form.delivery_charges" class="oc-text" inputmode="decimal" dir="ltr" placeholder="0.00" :label="labels.delivery_charges"/></span>
                  <small v-if="error('delivery_charges')">{{ error('delivery_charges') }}</small>
                </label>
                <label class="oc-field" :class="{ 'oc-invalid': error('cod_amount') }">
                  <span class="oc-label-row">{{ labels.cod_amount }}<button type="button" class="boi-link oc-use-total" :disabled="!total" @click="useTotal">{{ labels.use_total }}</button></span>
                  <span class="oc-money-input"><img :src="currency" alt=""><EditableText v-model="form.cod_amount" class="oc-text" inputmode="decimal" dir="ltr" placeholder="0.00" :label="labels.cod_amount"/></span>
                  <small v-if="error('cod_amount')">{{ error('cod_amount') }}</small>
                </label>
              </section>

              <section class="boi-card oc-summary">
                <h3>{{ labels.summary }}</h3>
                <dl>
                  <div><dt>{{ choice(labels.items_count, lines.length) }}</dt><dd></dd></div>
                  <div><dt>{{ labels.subtotal }}</dt><dd><img :src="currency" alt=""><bdi>{{ money(subtotal) }}</bdi></dd></div>
                  <div><dt>{{ labels.vat }}</dt><dd><img :src="currency" alt=""><bdi>{{ money(vat) }}</bdi></dd></div>
                  <div><dt>{{ labels.delivery_charges }}</dt><dd><img :src="currency" alt=""><bdi>{{ money(delivery) }}</bdi></dd></div>
                  <div class="oc-total"><dt>{{ labels.total }}</dt><dd><img :src="currency" alt=""><bdi>{{ money(total) }}</bdi></dd></div>
                </dl>
              </section>
            </aside>
          </form>

          <footer class="boi-foot">
            <div class="boi-foot-status" role="status">
              <template v-if="notice"><span class="boi-dot boi-dot-error"></span>{{ notice }}</template>
              <template v-else-if="hasErrors"><span class="boi-dot boi-dot-error"></span>{{ labels.fix_errors }}</template>
            </div>
            <button type="button" class="ow-btn" :disabled="submitting" @click="close">{{ labels.cancel }}</button>
            <button type="submit" form="oc-form" class="ow-btn ow-primary" :disabled="submitting">
              <span v-if="submitting" class="boi-spinner"></span><OrderIcon v-else name="check"/> {{ submitting ? labels.submitting : labels.submit }}
            </button>
          </footer>
        </div>
      </dialog>
    `,
};
