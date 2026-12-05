import { computed, ref, watch } from 'vue';
import MarketplacePromotionPrice from './MarketplacePromotionPrice.js';
import OrderIcon from '../orders/OrderIcon.js';
import ProductThumb from '../buyer-order-create/ProductThumb.js';
import MarketplaceQuantity from './MarketplaceQuantity.js';

export default {
    components: { MarketplacePromotionPrice, OrderIcon, ProductThumb, MarketplaceQuantity },
    props: ['product', 'labels', 'amountProps', 'inCart', 'busy', 'adding', 'added', 'number', 'detail', 'fallbackArt', 'preview'],
    emits: ['quick', 'add'],
    setup(props, { emit }) {
        const minimum = computed(() => Math.max(1, props.product.minimum - props.inCart));
        const maximum = computed(() => props.product.maximum - props.inCart);
        const quantity = ref(minimum.value);
        const error = ref('');
        watch(minimum, value => { if (Number(quantity.value) < value) quantity.value = value; });
        watch(maximum, value => { if (value >= minimum.value && Number(quantity.value) > value) quantity.value = value; });

        function setQuantity(value) {
            quantity.value = value;
            const numeric = Number(value);
            error.value = Number.isSafeInteger(numeric) && numeric >= minimum.value && numeric <= maximum.value
                ? '' : props.labels.invalid_quantity;
        }

        function add(event) {
            setQuantity(quantity.value);
            if (!error.value && !props.busy) emit('add', props.product, Number(quantity.value), event.currentTarget);
        }

        return { minimum, maximum, quantity, error, setQuantity, add };
    },
    template: `
        <article class="bm-product" :class="{ 'bm-product-detail': detail }">
            <div class="bm-product-media">
                <component :is="detail || preview ? 'div' : 'a'" class="bm-product-image"
                    :href="detail || preview ? undefined : product.url" :aria-label="detail || preview ? undefined : labels.view_product + ' ' + product.name">
                    <product-thumb v-if="fallbackArt" :image="product.image">
                        <span class="bm-product-art" aria-hidden="true" v-html="fallbackArt"></span>
                    </product-thumb>
                    <product-thumb v-else :image="product.image" />
                </component>
                <span class="bm-stock" :class="{ 'is-stock': product.inStock }">{{ product.inStock ? labels.in_stock : labels.available }}</span>
                <button v-if="!detail" :disabled="preview" class="bm-quick" type="button" :aria-label="labels.quick + ' ' + product.name"
                    @click="$emit('quick', product)">{{ labels.quick }}</button>
            </div>
            <div class="bm-product-content">
                <span class="bm-product-brand" v-if="product.brand || product.supplier">{{ product.brand || product.supplier }}</span>
                <h3 :title="product.name"><bdi>{{ product.name }}</bdi></h3>
                <span class="bm-sku" :title="labels.sku"><bdi>{{ product.sku }}</bdi></span>
                <p v-if="detail && product.description" class="bm-description" dir="auto">{{ product.description }}</p>
                <div class="bm-product-price">
                    <marketplace-promotion-price :product="product" :labels="labels" :amount-props="amountProps" :number="number" />
                </div>
                <p class="bm-product-pack">
                    <span v-if="product.minimum > 1">{{ labels.minimum }} {{ number(product.minimum) }}</span>
                    <span v-if="product.pack">{{ labels.pack }} {{ number(product.pack) }}</span>
                    <span v-else-if="product.unit">{{ product.unit }}</span>
                </p>
                <div v-if="product.add" class="bm-buy">
                    <template v-if="maximum >= minimum">
                        <marketplace-quantity :labels="labels" :name="product.name" :value="quantity" :minimum="minimum" :maximum="maximum"
                            :disabled="busy" @update="setQuantity" />
                        <button class="btn btn-primary bm-add-button" :class="{ 'is-added': added }" type="button"
                            :disabled="busy" :aria-busy="adding" @click="add">
                            <span v-if="adding" class="bm-add-spinner" aria-hidden="true"></span>
                            <order-icon v-else-if="added" name="check" />
                            {{ adding ? labels.adding : added ? labels.added : labels.add }}
                        </button>
                    </template>
                    <p v-else>{{ labels.max_cart }}</p>
                </div>
                <p v-if="error && maximum >= minimum" class="bm-product-error" role="alert">{{ error }}</p>
            </div>
        </article>
    `,
};
