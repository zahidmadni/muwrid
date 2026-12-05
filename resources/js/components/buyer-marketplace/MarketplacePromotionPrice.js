import OrderAmount from '../buyer-order-details/OrderAmount.js';

export default {
    components: { OrderAmount },
    props: ['product', 'labels', 'amountProps', 'number'],
    template: `
        <div class="bm-price-values">
            <order-amount :amount="product.price" v-bind="amountProps" />
            <del v-if="product.promotion && product.basePrice > product.price"><order-amount :amount="product.basePrice" v-bind="amountProps" /></del>
            <small v-if="product.promotion && product.basePrice > product.price">
                {{ labels.savings }} <order-amount :amount="product.basePrice - product.price" v-bind="amountProps" />
            </small>
            <span v-if="product.promotion?.offers?.some(offer => offer.badge)" class="bm-promotion-badge">{{ labels.promotion_badge }}</span>
            <small v-else-if="product.promotionHint" :title="product.promotionHint.name">{{ labels.promotion_quantity.replace('{count}', number(product.promotionHint.quantity)) }}</small>
        </div>`,
};
