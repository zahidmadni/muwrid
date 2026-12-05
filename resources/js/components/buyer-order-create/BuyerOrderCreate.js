import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
import { requestCatalog, requestError } from '../catalog/api.js';
import OrderAmount from '../buyer-order-details/OrderAmount.js';
import OrderIcon from '../orders/OrderIcon.js';
import OrderCreateLines from './OrderCreateLines.js';
import OrderProductPicker from './OrderProductPicker.js';

export default {
    props: { config: { type: Object, required: true } },
    components: { OrderAmount, OrderIcon, OrderCreateLines, OrderProductPicker },
    setup({ config }) {
        const labels = config.labels;
        const details = ref(Object.fromEntries(Object.entries(config.details).map(([key, value]) => [key, value ?? ''])));
        const lines = ref(config.quote.lines);
        const quote = ref(config.quote);
        const step = ref(config.step);
        const picker = ref(null);
        const upload = ref(null);
        const heading = ref(null);
        const pendingQuote = ref(false);
        const busy = ref('');
        const error = ref([]);
        const quoteError = ref('');
        const notice = ref(config.saved ? labels.resumed : '');
        const numberFormat = new Intl.NumberFormat(config.locale);
        const monetary = new Intl.NumberFormat(config.locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const amountProps = { symbol: config.currency, label: labels.currency, format: amount => monetary.format(amount / 100) };
        const existing = computed(() => new Set(lines.value.map(line => line.id)));
        const selection = computed(() => lines.value.map(line => ({ id: line.id, quantity: Number(line.quantity) })));
        const selectionKey = computed(() => JSON.stringify(selection.value));
        const validNumbers = computed(() => selection.value.every(line => Number.isSafeInteger(line.quantity) && line.quantity >= 1 && line.quantity <= 1000000));
        const totalQuantity = computed(() => selection.value.reduce((total, line) => total + (line.quantity || 0), 0));
        const lineErrors = computed(() => Object.fromEntries(lines.value.flatMap(line => {
            if (!line.product) return [[line.id, labels.unavailable]];
            const quantity = Number(line.quantity);
            if (!Number.isSafeInteger(quantity) || quantity < line.product.minimum || quantity > line.product.maximum) {
                return [[line.id, labels.invalid_lines]];
            }
            return [];
        })));
        const validQuote = computed(() => !pendingQuote.value && !quoteError.value && validNumbers.value
            && Object.keys(lineErrors.value).length === 0 && Object.keys(quote.value.errors).length === 0 && lines.value.length > 0);
        const steps = [
            { title: labels.details, hint: labels.details_hint },
            { title: labels.products, hint: labels.products_hint },
            { title: labels.review, hint: labels.review_hint },
        ];
        const detailFields = [
            ['department', labels.department], ['address', labels.address], ['priority', labels.priority],
            ['required_date', labels.required_date], ['notes', labels.notes],
        ];
        let debounce;
        let quoteRequest;

        const call = (url, method, body, signal) => requestCatalog(url, { method, body, signal, csrfToken: config.csrf });
        const draftBody = () => ({ token: config.token, details: { ...details.value }, lines: selection.value, step: step.value });

        function setError(failure) {
            const messages = Object.values(failure.errors || {}).flat();
            error.value = messages.length ? messages : [requestError(failure, labels)];
        }

        function changed() {
            notice.value = '';
            error.value = [];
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

        function setQuantity(id, quantity) {
            changed();
            lines.value.find(line => line.id === id).quantity = quantity;
        }

        function remove(id) {
            changed();
            lines.value = lines.value.filter(line => line.id !== id);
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

        function addProducts(products) {
            changed();
            mergeLines(products.filter(product => !existing.value.has(product.id)).map(product => ({
                id: product.id, product, quantity: product.minimum,
            })));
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

        function validDetails() {
            return details.value.department.trim() && details.value.address.trim()
                && (!details.value.required_date || details.value.required_date >= config.today);
        }

        async function go(target) {
            error.value = [];
            if (target > 1 && !validDetails()) {
                error.value = [labels.required_fields];
                target = 1;
            } else if (target === 3 && !validQuote.value) {
                error.value = [labels.fix_lines];
                target = 2;
            }

            step.value = target;
            await nextTick();
            heading.value?.focus();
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
            if (!validDetails()) return go(1);
            if (!validQuote.value || busy.value) return;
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
            labels, details, lines, quote, step, picker, upload, heading, pendingQuote, busy, error, quoteError, notice,
            amountProps, existing, lineErrors, validQuote, validNumbers, totalQuantity, steps, detailFields,
            number: numberFormat.format, changed, refreshQuote, setQuantity, remove, addProducts, importFile, go, saveDraft, submit,
        };
    },
    template: `
        <div class="buyer-order-create">
            <header class="boc-heading">
                <a class="text-link boc-back" :href="config.urls.orders"><span aria-hidden="true">←</span>{{ labels.back }}</a>
                <div>
                    <span class="boc-heading-icon"><order-icon name="box" /></span>
                    <div><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
                </div>
            </header>

            <nav :aria-label="labels.review" class="boc-progress">
                <ol>
                    <li v-for="(item, index) in steps" :key="item.title" :class="{ 'is-complete': index + 1 < step }">
                        <button type="button" :aria-current="step === index + 1 ? 'step' : undefined" :disabled="!!busy || index + 1 > step + 1"
                            @click="go(index + 1)">
                            <span class="boc-progress-icon">{{ number(index + 1) }}</span>
                            <span><strong>{{ item.title }}</strong><small>{{ item.hint }}</small></span>
                        </button>
                    </li>
                </ol>
            </nav>

            <div v-if="notice" class="alert alert-success boc-feedback" role="status">{{ notice }}</div>
            <ul v-if="error.length" class="alert alert-error boc-feedback boc-errors" role="alert">
                <li v-for="(message, index) in error" :key="index">{{ message }}</li>
            </ul>

            <div class="boc-layout">
                <div class="boc-primary" aria-labelledby="boc-step-title">
                    <section v-if="step === 1" class="panel boc-panel">
                        <h2 id="boc-step-title" ref="heading" tabindex="-1"><order-icon name="document" />{{ labels.details }}</h2>
                        <div class="boc-fields">
                            <label>{{ labels.department }} <span aria-hidden="true">*</span>
                                <input v-model="details.department" @input="changed" list="boc-departments" required
                                    maxlength="100" :placeholder="labels.department_hint" :disabled="!!busy">
                                <datalist id="boc-departments"><option v-for="department in config.departments" :key="department" :value="department"></option></datalist>
                            </label>
                            <label>{{ labels.priority }}
                                <select v-model="details.priority" @change="changed" :disabled="!!busy">
                                    <option v-for="priority in config.priorities" :key="priority" :value="priority">{{ labels[priority] }}</option>
                                </select>
                            </label>
                            <label>{{ labels.address }} <span aria-hidden="true">*</span>
                                <textarea v-model="details.address" @input="changed" required rows="2"
                                    maxlength="1000" :placeholder="labels.address_hint" :disabled="!!busy"></textarea>
                            </label>
                            <label>{{ labels.required_date }} <small>{{ labels.optional }}</small>
                                <input type="date" v-model="details.required_date" @change="changed" :min="config.today" :disabled="!!busy">
                            </label>
                            <label class="boc-full">{{ labels.notes }} <small>{{ labels.optional }}</small>
                                <textarea v-model="details.notes" @input="changed" rows="3" maxlength="2000" :placeholder="labels.notes_hint" :disabled="!!busy"></textarea>
                            </label>
                        </div>
                    </section>

                    <section v-if="step === 3" class="panel boc-panel">
                        <h2 id="boc-step-title" ref="heading" tabindex="-1"><order-icon name="check" />{{ labels.review }}</h2>
                        <dl class="boc-review">
                            <div v-for="[field, label] in detailFields" :key="field">
                                <template v-if="details[field]">
                                    <dt>{{ label }}</dt><dd dir="auto">{{ field === 'priority' ? labels[details[field]] : details[field] }}</dd>
                                </template>
                            </div>
                        </dl>
                    </section>

                    <section class="panel boc-panel">
                        <header class="boc-products-head">
                            <h2 :id="step === 2 ? 'boc-step-title' : undefined" :ref="element => { if (step === 2) heading = element; }" tabindex="-1">
                                <order-icon name="box" />{{ step === 3 ? labels.selected_count : labels.products }}
                            </h2>
                            <div v-if="step !== 3">
                                <button class="btn btn-light" type="button" :disabled="!!busy" aria-haspopup="dialog" @click="picker.open()">
                                    <span aria-hidden="true">+</span>{{ labels.open_catalog }}
                                </button>
                                <button class="btn btn-light" type="button" :disabled="!!busy" @click="upload.click()">
                                    <order-icon name="download" />{{ busy === 'import' ? labels.loading : labels.import }}
                                </button>
                                <input ref="upload" type="file" hidden accept=".xlsx" @change="importFile">
                            </div>
                        </header>
                        <div v-if="step !== 3" class="boc-template">
                            <a class="text-link" :href="config.urls.template" :title="labels.file_instructions">{{ labels.template }}</a>
                        </div>

                        <order-create-lines v-if="lines.length" :lines="lines" :labels="labels" :amount-props="amountProps"
                            :errors="{ ...quote.errors, ...lineErrors }" :editable="step !== 3" :number="number" :busy="!!busy"
                            @quantity="setQuantity" @remove="remove" />
                        <div v-else class="boc-empty">
                            <span><order-icon name="box" /></span>
                            <strong>{{ labels.no_products }}</strong>
                            <p>{{ labels.no_products_hint }}</p>
                        </div>
                    </section>
                </div>

                <aside class="panel boc-panel boc-summary" :aria-label="labels.summary">
                    <h2><order-icon name="document" />{{ labels.summary }}</h2>
                    <dl>
                        <div><dt>{{ labels.selected_count }}</dt><dd>{{ number(lines.length) }}</dd></div>
                        <div><dt>{{ labels.quantity_total }}</dt><dd>{{ number(totalQuantity) }}</dd></div>
                        <div><dt>{{ labels.subtotal }}</dt><dd><order-amount :amount="quote.totals.subtotal" v-bind="amountProps" /></dd></div>
                        <div><dt>{{ labels.vat }}</dt><dd><order-amount :amount="quote.totals.tax" v-bind="amountProps" /></dd></div>
                        <div class="boc-total"><dt>{{ labels.total }}</dt><dd><order-amount :amount="quote.totals.total" v-bind="amountProps" /></dd></div>
                    </dl>
                    <p v-if="pendingQuote" class="boc-summary-status" role="status">{{ labels.pricing }}</p>
                    <div v-if="quoteError || quote.errors.total" class="boc-summary-status" role="alert">
                        {{ quoteError || quote.errors.total }}
                        <button v-if="quoteError" type="button" class="btn btn-light btn-small" @click="refreshQuote">{{ labels.refresh_quote }}</button>
                    </div>
                    <div class="boc-approval">
                        <order-icon name="clock" /><div><strong>{{ labels.approval }}</strong><p>{{ labels.approval_hint }}</p></div>
                    </div>
                    <div class="boc-summary-actions">
                        <button v-if="step === 1" class="btn btn-primary" type="button" :disabled="!!busy" @click="go(2)">{{ labels.next_products }}</button>
                        <button v-else-if="step === 2" class="btn btn-primary" type="button" :disabled="!!busy || pendingQuote" @click="go(3)">{{ labels.next_review }}</button>
                        <button v-else class="btn btn-primary" type="button" :disabled="!!busy || !validQuote" @click="submit">
                            {{ busy === 'submit' ? labels.submitting : labels.submit }}
                        </button>
                        <button class="btn btn-light" type="button" :disabled="!!busy || !validNumbers" @click="saveDraft">
                            {{ busy === 'save' ? labels.loading : labels.save }}
                        </button>
                        <button v-if="step > 1" class="btn btn-light" type="button" :disabled="!!busy" @click="go(step - 1)">{{ labels.previous }}</button>
                    </div>
                </aside>
            </div>
            <order-product-picker ref="picker" :config="config" :existing="existing" :amount-props="amountProps" @add="addProducts" />
        </div>
    `,
};
