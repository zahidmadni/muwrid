import OrderIcon from '../orders/OrderIcon.js';
import MarketplaceQuantity from './MarketplaceQuantity.js';
import { useCartQuantity } from './cart-quantity.js';

export default {
    components: { OrderIcon, MarketplaceQuantity },
    props: ['product', 'labels', 'inCart', 'busy', 'adding', 'added'],
    emits: ['add'],
    setup: (props, { emit }) => useCartQuantity(props, emit),
    template: `
        <div class="ml-buy">
            <template v-if="maximum >= minimum">
                <marketplace-quantity :labels="labels" :name="product.name" :value="quantity" :minimum="minimum" :maximum="maximum"
                    :disabled="busy" @update="setQuantity" />
                <button class="cw-btn cw-primary bm-add-button" type="button" :disabled="busy" :aria-busy="adding" @click="add">
                    <span v-if="adding" class="bm-add-spinner" aria-hidden="true"></span>
                    <order-icon v-else-if="added" name="check" />
                    {{ adding ? labels.adding : added ? labels.added : labels.add }}
                </button>
                <small v-if="error" class="bm-product-error" role="alert">{{ error }}</small>
            </template>
            <small v-else>{{ labels.max_cart }}</small>
        </div>
    `,
};
