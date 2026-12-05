import OrderIcon from '../orders/OrderIcon.js';

const columns = [
    { key: 'number', sort: true }, { key: 'buyer', sort: true }, { key: 'department', sort: true },
    { key: 'date', sort: true }, { key: 'amount', sort: true }, { key: 'payment' },
    { key: 'status', sort: true }, { key: 'actions' },
];

export default {
    components: { OrderIcon },
    props: ['orders', 'config', 'filters', 'loading', 'filtered', 'money', 'statusLabel'],
    emits: ['sort', 'view', 'clear'],
    setup({ config }) {
        const date = new Intl.DateTimeFormat(config.locale, {
            day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC', calendar: 'gregory',
        });

        function initials(name) {
            return (name?.trim().split(/\s+/).slice(0, 2) ?? []).map(part => Array.from(part)[0]).join('').toLocaleUpperCase();
        }

        return { columns, date, initials, labels: config.labels };
    },
    template: `
        <div class="buyer-orders-table-wrap" :aria-busy="loading">
            <div class="buyer-orders-mobile-sort">
                <label>{{ labels.sort_by }}
                    <select :value="filters.sort" @change="$emit('sort', $event.target.value)">
                        <option v-for="column in columns.filter(column => column.sort)" :key="column.key" :value="column.key">
                            {{ labels[column.key] }}
                        </option>
                    </select>
                </label>
                <button class="btn btn-light" type="button" :aria-label="filters.direction === 'asc' ? labels.descending : labels.ascending"
                    @click="$emit('sort', filters.sort)">{{ filters.direction === 'asc' ? '↑' : '↓' }}</button>
            </div>
            <table class="buyer-orders-table" role="table">
                <caption class="sr-only">{{ labels.title }}</caption>
                <thead role="rowgroup">
                    <tr role="row">
                        <th v-for="column in columns" :key="column.key" scope="col" role="columnheader"
                            :aria-sort="filters.sort === column.key ? (filters.direction === 'asc' ? 'ascending' : 'descending') : undefined">
                            <button v-if="column.sort" type="button" @click="$emit('sort', column.key)">
                                {{ labels[column.key] }}
                                <span aria-hidden="true">{{ filters.sort === column.key ? (filters.direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                            </button>
                            <template v-else>{{ labels[column.key] }}</template>
                            <span v-if="column.sort" class="buyer-orders-mobile-label">{{ labels[column.key] }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody v-if="loading" aria-hidden="true">
                    <tr v-for="row in 5" :key="row"><td v-for="column in columns" :key="column.key"><span class="buyer-orders-skeleton"></span></td></tr>
                </tbody>
                <tbody v-else-if="orders.length" role="rowgroup">
                    <tr v-for="order in orders" :key="order.id" role="row">
                        <td role="cell"><a :href="order.details_url" class="buyer-orders-order-number"><bdi>{{ order.number }}</bdi></a></td>
                        <td role="cell">
                            <span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.buyer }}</span>
                            <span class="buyer-orders-person">
                                <span class="avatar avatar-tiny" aria-hidden="true">{{ initials(order.buyer) }}</span>
                                <bdi>{{ order.buyer || labels.unknown_buyer }}</bdi>
                            </span>
                        </td>
                        <td role="cell"><span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.department }}</span><span class="buyer-orders-department"><order-icon name="building" /> <bdi>{{ order.department || '—' }}</bdi></span></td>
                        <td role="cell"><span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.date }}</span><time :datetime="order.date">{{ date.format(new Date(order.date + 'T00:00:00Z')) }}</time></td>
                        <td role="cell">
                            <span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.amount }}</span>
                            <strong class="mawrid-riyal-amount" dir="ltr">
                                <img class="mawrid-riyal-symbol" :src="config.currency" :alt="labels.currency">
                                <bdi>{{ money(order.amount) }}</bdi>
                            </strong>
                        </td>
                        <td role="cell"><span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.payment }}</span><span class="buyer-orders-badge status-unrecorded">{{ labels.unrecorded }}</span></td>
                        <td role="cell"><span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.status }}</span><span class="buyer-orders-badge" :class="'status-' + order.status">{{ statusLabel(order.status) }}</span></td>
                        <td role="cell">
                            <div class="buyer-orders-row-actions">
                                <button type="button" class="icon-button" aria-haspopup="dialog" :title="labels.view"
                                    :aria-label="labels.view + ' ' + order.number" @click="$emit('view', order)">
                                    <order-icon name="eye" />
                                </button>
                                <button v-if="order.status === 'shipped' || order.status === 'delivered'" type="button"
                                    class="icon-button" aria-haspopup="dialog" :title="labels.track" :aria-label="labels.track + ' ' + order.number"
                                    @click="$emit('view', order, true)">
                                    <order-icon name="truck" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <div v-if="!loading && !orders.length" class="buyer-orders-empty">
                <span><order-icon :name="filtered ? 'search' : 'document'" /></span>
                <h2>{{ filtered ? labels.no_matches : labels.no_orders }}</h2>
                <p>{{ filtered ? labels.no_matches_help : labels.no_orders_help }}</p>
                <button v-if="filtered" class="btn btn-light" type="button" @click="$emit('clear')">{{ labels.clear }}</button>
                <a v-else-if="config.newOrderUrl" class="btn btn-light" :href="config.newOrderUrl">{{ labels.new_order }}</a>
            </div>
        </div>
    `,
};
