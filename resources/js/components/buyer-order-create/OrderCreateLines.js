import OrderAmount from '../buyer-order-details/OrderAmount.js';
import OrderIcon from '../orders/OrderIcon.js';
import ProductThumb from './ProductThumb.js';

export default {
    props: ['lines', 'labels', 'amountProps', 'errors', 'editable', 'number', 'busy'],
    emits: ['quantity', 'remove'],
    components: { OrderAmount, OrderIcon, ProductThumb },
    template: `
        <div class="boc-lines">
            <div class="boc-lines-heading" aria-hidden="true">
                <span>{{ labels.product }}</span><span>{{ labels.unit_price }}</span><span>{{ labels.quantity }}</span>
                <span>{{ labels.line_total }}</span><span></span>
            </div>
            <div class="boc-line" v-for="line in lines" :key="line.id">
                <div class="boc-line-product">
                    <product-thumb :image="line.product?.image" />
                    <div><strong><bdi>{{ line.product?.name || labels.unavailable }}</bdi></strong>
                        <small v-if="line.product"><bdi>{{ line.product.sku }}</bdi><span v-if="line.product.unit"> · {{ line.product.unit }}</span></small>
                    </div>
                </div>
                <div><span class="boc-mobile-label">{{ labels.unit_price }}</span>
                    <order-amount v-if="line.product" :amount="line.product.price" v-bind="amountProps" />
                </div>
                <div><span class="boc-mobile-label">{{ labels.quantity }}</span>
                    <div v-if="editable && line.product" class="boc-qty">
                        <button type="button" :aria-label="labels.decrease" :disabled="busy || Number(line.quantity) <= line.product.minimum"
                            @click="$emit('quantity', line.id, Number(line.quantity) - 1)">−</button>
                        <input type="number" inputmode="numeric" :aria-label="labels.quantity + ' ' + line.product.name" step="1"
                            :min="line.product.minimum" :max="line.product.maximum" :value="line.quantity" :disabled="busy"
                            :aria-invalid="!!errors[line.id]" @input="$emit('quantity', line.id, $event.target.value)">
                        <button type="button" :aria-label="labels.increase" :disabled="busy || Number(line.quantity) >= line.product.maximum"
                            @click="$emit('quantity', line.id, Math.max(line.product.minimum, Number(line.quantity) + 1))">+</button>
                    </div>
                    <span v-else>{{ number(Number(line.quantity)) }}</span>
                </div>
                <div><span class="boc-mobile-label">{{ labels.line_total }}</span>
                    <order-amount v-if="line.product && Number.isSafeInteger(Number(line.quantity)) && Number(line.quantity) > 0"
                        :amount="line.total ?? line.product.price * Number(line.quantity)" v-bind="amountProps" />
                </div>
                <button v-if="editable" class="icon-button boc-remove" type="button" :disabled="busy"
                    :aria-label="labels.remove + (line.product ? ' ' + line.product.name : '')" @click="$emit('remove', line.id)">
                    <order-icon name="close" />
                </button><span v-else></span>
                <p v-if="errors[line.id]" class="boc-line-error">{{ errors[line.id] }}</p>
            </div>
        </div>
    `,
};
