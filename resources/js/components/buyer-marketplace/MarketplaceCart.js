import { computed, nextTick, ref, watch } from 'vue';
import OrderAmount from '../buyer-order-details/OrderAmount.js';
import ProductThumb from '../buyer-order-create/ProductThumb.js';
import OrderIcon from '../orders/OrderIcon.js';
import MarketplaceDetailIcon from './MarketplaceDetailIcon.js';
import MarketplaceQuantity from './MarketplaceQuantity.js';
import './marketplace-cart.css';

export default {
    components: { OrderAmount, OrderIcon, MarketplaceDetailIcon, ProductThumb, MarketplaceQuantity },
    props: ['cart', 'labels', 'amountProps', 'number', 'checkout', 'marketplaceUrl', 'busy', 'error', 'notice'],
    emits: ['open', 'update', 'remove-items'],
    setup(props, { emit, expose }) {
        const dialog = ref(null);
        const clearButton = ref(null);
        const cancelClearButton = ref(null);
        const confirmingClear = ref(false);
        const selected = ref(new Set());
        const allSelected = computed(() => props.cart.lines.length > 0 && selected.value.size === props.cart.lines.length);
        const hasErrors = computed(() => Object.keys(props.cart.errors).length > 0);
        const canCheckout = computed(() => allSelected.value && !hasErrors.value && !props.busy && !confirmingClear.value);

        watch(() => props.cart.lines, (lines, previous) => {
            const priorIds = new Set(previous.map(line => line.id));
            selected.value = new Set(lines.filter(line => selected.value.has(line.id) || !priorIds.has(line.id)).map(line => line.id));
        });

        function open() {
            if (dialog.value.open) return;
            confirmingClear.value = false;
            toggleAll(true);
            dialog.value.showModal();
            emit('open');
        }

        function close() {
            dialog.value.close();
        }

        function continueShopping(event) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            if (new URL(props.marketplaceUrl).pathname !== location.pathname) return;
            event.preventDefault();
            close();
        }

        function toggleAll(checked) {
            selected.value = new Set(checked ? props.cart.lines.map(line => line.id) : []);
        }

        function toggleItem(id, checked) {
            if (checked) selected.value.add(id);
            else selected.value.delete(id);
        }

        async function confirmClear() {
            confirmingClear.value = true;
            await nextTick();
            cancelClearButton.value?.focus();
        }

        async function cancelClear() {
            confirmingClear.value = false;
            await nextTick();
            clearButton.value?.focus();
        }

        function clearCart() {
            if (props.busy) return;
            confirmingClear.value = false;
            emit('remove-items', { clear: true });
        }

        function removeSelected() {
            if (!props.busy && selected.value.size > 0) emit('remove-items', { ids: [...selected.value] });
        }

        expose({ open });
        return {
            dialog, clearButton, cancelClearButton, confirmingClear, selected, allSelected, hasErrors, canCheckout,
            close, continueShopping, toggleAll, toggleItem, confirmClear, cancelClear, clearCart, removeSelected,
        };
    },
    template: `
        <dialog ref="dialog" class="bm-dialog bm-cart" :aria-label="labels.cart" @click.self="close">
            <section class="bmc-shell">
                <header class="bmc-header">
                    <marketplace-detail-icon name="cart" />
                    <h2>{{ labels.cart }}</h2>
                    <span class="bmc-item-count" aria-live="polite">
                        {{ (cart.count === 1 ? labels.cart_single_item : labels.cart_items_count).replace('{count}', number(cart.count)) }}
                    </span>
                    <button class="btn btn-light bmc-close" type="button" :aria-label="labels.close" @click="close">
                        <order-icon name="close" />
                    </button>
                </header>

                <div class="bmc-market">
                    <marketplace-detail-icon name="truck" />
                    <span>{{ labels.cart_marketplace }}</span>
                    <a class="text-link" :href="marketplaceUrl" @click="continueShopping">
                        {{ labels.continue_shopping }} <span class="bmc-arrow" aria-hidden="true">→</span>
                    </a>
                </div>

                <div class="bm-cart-items" :aria-busy="busy">
                    <div v-if="error" class="alert alert-error bmc-error" role="alert">
                        <span>{{ error }}</span><button class="text-link" type="button" :disabled="busy" @click="$emit('open')">{{ labels.retry }}</button>
                    </div>
                    <p v-if="busy" class="sr-only" role="status">{{ labels.saving }}</p>
                    <p v-else-if="notice" class="sr-only" role="status">{{ notice }}</p>

                    <div v-if="busy && !cart.lines.length" aria-hidden="true" class="bmc-skeletons">
                        <div v-for="row in 2" :key="row" class="bmc-skeleton"><i></i><i></i></div>
                    </div>
                    <div v-else-if="!cart.lines.length" class="bm-empty bmc-empty">
                        <span><marketplace-detail-icon name="cart" /></span>
                        <strong>{{ labels.cart_empty }}</strong><p>{{ labels.cart_empty_hint }}</p>
                        <a class="btn btn-light" :href="marketplaceUrl" @click="continueShopping">{{ labels.continue_shopping }}</a>
                    </div>

                    <article v-for="line in cart.lines" :key="line.id" class="bm-cart-line" :class="{ 'bmc-unavailable': !line.product }">
                        <input type="checkbox" :checked="selected.has(line.id)" :disabled="busy || confirmingClear"
                            :aria-label="labels.cart_select_item.replace('{product}', line.product?.name || labels.cart_unavailable)"
                            @change="toggleItem(line.id, $event.target.checked)">
                        <product-thumb :image="line.product?.image" />
                        <div class="bmc-product">
                            <h3><bdi>{{ line.product?.name || labels.cart_unavailable }}</bdi></h3>
                            <p v-if="line.product" class="bmc-sku">{{ labels.sku }} <bdi>{{ line.product.sku }}</bdi></p>
                            <div v-if="line.product" class="bmc-tags">
                                <span>{{ line.product.unit || labels.each }}</span>
                                <span>{{ labels.cart_moq.replace('{count}', number(line.product.minimum)) }}</span>
                            </div>
                            <p v-if="cart.errors[line.id]" class="bm-product-error">{{ cart.errors[line.id] }}</p>
                        </div>
                        <div class="bm-cart-line-end">
                            <del v-if="line.promotion?.discount"><order-amount :amount="line.product.basePrice * line.quantity" v-bind="amountProps" /></del>
                            <order-amount v-if="line.product" :amount="line.total ?? line.product.price * line.quantity" v-bind="amountProps" />
                            <div class="bmc-item-actions">
                                <marketplace-quantity v-if="line.product" :key="line.id + ':' + (error || '')" :labels="labels"
                                    :name="line.product.name" :value="line.quantity" :minimum="line.product.minimum"
                                    :maximum="line.product.maximum" :disabled="busy || confirmingClear" @update="$emit('update', line, $event)" />
                                <button class="icon-button bmc-remove" type="button" :disabled="busy || confirmingClear"
                                    :aria-label="labels.remove + ' ' + (line.product?.name || labels.cart_unavailable)"
                                    :title="labels.remove" @click="$emit('update', line, 0)">
                                    <marketplace-detail-icon name="trash" />
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <footer v-if="cart.lines.length" class="bmc-footer">
                    <div class="bmc-selection">
                        <label>
                            <input type="checkbox" :checked="allSelected" :indeterminate.prop="selected.size > 0 && !allSelected"
                                :disabled="busy || confirmingClear" @change="toggleAll($event.target.checked)">
                            {{ labels.cart_select_all.replace('{count}', number(cart.lines.length)) }}
                        </label>
                        <div>
                            <button type="button" class="text-link bmc-remove-selected" :disabled="busy || confirmingClear || !selected.size"
                                @click="removeSelected"><marketplace-detail-icon name="trash" />{{ labels.cart_remove_selected }}</button>
                            <button ref="clearButton" type="button" class="text-link bmc-clear" :disabled="busy || confirmingClear"
                                @click="confirmClear"><order-icon name="refresh" />{{ labels.cart_clear }}</button>
                        </div>
                    </div>
                    <div v-if="confirmingClear" class="bmc-confirm" role="group" :aria-label="labels.cart_clear_confirm">
                        <strong>{{ labels.cart_clear_confirm }}</strong>
                        <div>
                            <button ref="cancelClearButton" class="btn btn-light btn-small" type="button" @click="cancelClear">{{ labels.cart_clear_cancel }}</button>
                            <button class="btn btn-danger btn-small" type="button" :disabled="busy" @click="clearCart">{{ labels.cart_clear }}</button>
                        </div>
                    </div>

                    <dl class="bmc-summary">
                        <div><dt>{{ labels.cart_subtotal.replace('{count}', number(cart.count)) }}</dt><dd><order-amount :amount="cart.totals.subtotal" v-bind="amountProps" /></dd></div>
                        <div><dt>{{ labels.vat }}</dt><dd><order-amount :amount="cart.totals.tax" v-bind="amountProps" /></dd></div>
                        <div class="bmc-total"><dt>{{ labels.total }}</dt><dd><order-amount :amount="cart.totals.total" v-bind="amountProps" /></dd></div>
                    </dl>
                    <p v-if="hasErrors" class="bm-product-error">{{ labels.cart_fix }}</p>
                    <p v-else-if="!allSelected" class="bmc-checkout-note">{{ labels.cart_checkout_selection }}</p>
                    <component :is="canCheckout ? 'a' : 'button'" class="btn btn-primary bmc-checkout"
                        :href="canCheckout ? checkout : undefined" :disabled="!canCheckout" :type="canCheckout ? undefined : 'button'">
                        <marketplace-detail-icon name="lock" />{{ labels.checkout }} <span class="bmc-arrow" aria-hidden="true">→</span>
                    </component>
                </footer>
            </section>
        </dialog>
    `,
};
