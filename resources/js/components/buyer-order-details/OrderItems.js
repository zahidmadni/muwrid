import { reactive } from 'vue';
import OrderIcon from '../orders/OrderIcon.js';
import OrderAmount from './OrderAmount.js';

export default {
    props: ['order', 'labels', 'amountProps', 'formatNumber', 'productCount'],
    components: { OrderIcon, OrderAmount },
    setup() {
        const unavailableImages = reactive(new Set());

        return { unavailableImages };
    },
    template: `
        <section class="panel bod-panel bod-items" aria-labelledby="bod-items-title">
            <header>
                <slot name="heading">
                    <h2 id="bod-items-title"><order-icon name="box" />{{ labels.items }}</h2><span>{{ productCount }}</span>
                </slot>
            </header>
            <div class="bod-table-wrap">
                <table class="bod-table" v-if="order.items.length" role="table">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">{{ labels.product }}</th>
                            <th scope="col" role="columnheader">{{ labels.sku }}</th>
                            <th scope="col" role="columnheader">{{ labels.qty }}</th>
                            <th scope="col" role="columnheader">{{ labels.unit_price }}</th>
                            <th scope="col" role="columnheader">{{ labels.line_total }}</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <tr v-for="item in order.items" :key="item.id" role="row">
                            <td role="cell">
                                <div class="bod-product">
                                    <span class="bod-product-image">
                                        <img v-if="item.image && !unavailableImages.has(item.id)" :src="item.image" alt="" loading="lazy"
                                            width="44" height="44" @error="unavailableImages.add(item.id)">
                                        <order-icon v-else name="box" />
                                    </span>
                                    <bdi>{{ item.name }}</bdi>
                                </div>
                            </td>
                            <td role="cell"><span class="bod-mobile-label" aria-hidden="true">{{ labels.sku }}</span>
                                <bdi v-if="item.sku" class="bod-sku">{{ item.sku }}</bdi><span v-else aria-hidden="true">—</span></td>
                            <td role="cell"><span class="bod-mobile-label" aria-hidden="true">{{ labels.qty }}</span><span class="bod-quantity">{{ formatNumber(item.quantity) }}</span></td>
                            <td role="cell"><span class="bod-mobile-label" aria-hidden="true">{{ labels.unit_price }}</span>
                                <order-amount :amount="item.unitPrice" v-bind="amountProps" /></td>
                            <td role="cell"><span class="bod-mobile-label" aria-hidden="true">{{ labels.line_total }}</span>
                                <order-amount :amount="item.total" v-bind="amountProps" /></td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="bod-no-items">{{ labels.zero_products }}</p>
            </div>
            <div v-if="$slots.summary" class="bod-summary-note"><slot name="summary" /></div>
            <dl class="bod-totals">
                <div><dt>{{ labels.subtotal }}</dt><dd><order-amount :amount="order.subtotal" v-bind="amountProps" /></dd></div>
                <div><dt>{{ labels.vat }}</dt><dd><order-amount :amount="order.tax" v-bind="amountProps" /></dd></div>
                <div v-if="order.delivery_charges"><dt>{{ labels.delivery_charges }}</dt><dd><order-amount :amount="order.delivery_charges" v-bind="amountProps" /></dd></div>
                <div class="bod-grand-total"><dt>{{ labels.grand_total }}</dt><dd><order-amount :amount="order.total" v-bind="amountProps" /></dd></div>
            </dl>
        </section>
    `,
};
