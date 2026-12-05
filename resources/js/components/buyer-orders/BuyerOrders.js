import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import FilterDrawer from '../FilterDrawer.js';
import OrderIcon from '../orders/OrderIcon.js';
import BuyerOrderTable from './BuyerOrderTable.js';

const filterFields = ['q', 'from', 'to', 'department', 'payment', 'status'];
const advancedFields = ['department', 'payment', 'status'];

export default {
    components: { BuyerOrderTable, FilterDrawer, OrderIcon },
    props: { config: { type: Object, required: true } },
    setup({ config }) {
        const labels = config.labels;
        const payload = ref(config.initial);
        const draft = ref({ ...payload.value.filters });
        const advanced = ref({});
        const pending = ref(false);
        const error = ref('');
        const detail = ref(null);
        const detailsDialog = ref(null);
        let request;
        let failedUrl;
        let failedHistory;

        const number = new Intl.NumberFormat(config.locale);
        const currency = new Intl.NumberFormat(config.locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const money = amount => currency.format(amount / 100);
        const active = computed(() => payload.value.filters);
        const pagination = computed(() => payload.value.pagination);
        const statusLabel = status => labels.statuses[status] ?? labels.unknown_status;

        const summaries = computed(() => {
            const none = { count: 0, amount: 0 };
            const all = payload.value.summary;
            const rejected = all.rejected ?? none;
            const cancelled = all.cancelled ?? none;

            return {
                ...all,
                closed: { count: rejected.count + cancelled.count, amount: rejected.amount + cancelled.amount },
            };
        });
        const totalFor = status => summaries.value[status || 'all']?.count ?? 0;
        const cards = [
            { id: 'all', label: labels.total_orders, icon: 'box', status: '' },
            { id: 'pending', label: labels.pending_approval, icon: 'clock', status: 'pending' },
            { id: 'approved', label: statusLabel('approved'), icon: 'check', status: 'approved' },
            { id: 'shipped', label: statusLabel('shipped'), icon: 'truck', status: 'shipped' },
            { id: 'delivered', label: statusLabel('delivered'), icon: 'check', status: 'delivered' },
            { id: 'closed', label: labels.closed, icon: 'reject', status: 'closed' },
            { id: 'value', label: labels.total_value, icon: 'coins', status: '' },
        ];
        const tabs = [
            { status: '', label: labels.all },
            { status: 'pending', label: labels.waiting },
            ...config.statuses.filter(status => status !== 'pending').map(status => ({ status, label: statusLabel(status) })),
        ];
        const advancedCount = computed(() => advancedFields.filter(field => active.value[field]).length);
        const hasFilters = computed(() => filterFields.some(field => active.value[field]));
        const hasDraft = computed(() => filterFields.some(field => draft.value[field]));
        const chips = computed(() => [
            ['department', active.value.department],
            ['payment', active.value.payment && labels.unrecorded],
            ['status', active.value.status === 'closed' && labels.closed],
        ].filter(([, label]) => label));
        const range = computed(() => labels.range
            .replace('{from}', number.format(pagination.value.from ?? 0))
            .replace('{to}', number.format(pagination.value.to ?? 0))
            .replace('{total}', number.format(pagination.value.total)));

        function urlFor(filters, page, perPage) {
            const url = new URL(config.url);
            Object.entries({ ...filters, page, per_page: perPage }).forEach(([key, value]) => {
                if (value !== '' && value != null) url.searchParams.set(key, value);
            });
            return url;
        }

        const exportUrl = computed(() => {
            const url = urlFor(active.value);
            url.searchParams.set('export', 'csv');
            return url.href;
        });

        async function load(url, updateHistory = true) {
            request?.abort();
            const current = new AbortController();
            request = current;
            pending.value = true;
            error.value = '';

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: current.signal });
                if (response.status === 422) {
                    const invalid = await response.json();
                    error.value = invalid.message || labels.invalid_filters;
                    return;
                }
                if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) {
                    throw new Error('Unexpected order listing response');
                }

                const data = await response.json();
                if (current.signal.aborted) return;
                payload.value = data;
                draft.value = { ...data.filters };
                if (updateHistory) {
                    const canonical = urlFor(data.filters, data.pagination.page, data.pagination.per_page);
                    if (canonical.href !== window.location.href) history.pushState(null, '', canonical);
                }
            } catch (failure) {
                if (failure.name !== 'AbortError') {
                    error.value = labels.failed;
                    failedUrl = url;
                    failedHistory = updateHistory;
                }
            } finally {
                if (request === current) pending.value = false;
            }
        }

        function retry() {
            load(failedUrl, failedHistory);
        }

        function change(changes = {}, page = 1, perPage = pagination.value.per_page) {
            load(urlFor({ ...active.value, ...changes }, page, perPage));
        }

        function search() {
            const { q, from, to } = draft.value;
            change({ q: q.trim(), from, to });
        }

        function clear() {
            change(Object.fromEntries(filterFields.map(field => [field, ''])));
        }

        function openFilters() {
            advanced.value = Object.fromEntries(advancedFields.map(field => [field, active.value[field]]));
        }

        function resetAdvanced() {
            advanced.value = Object.fromEntries(advancedFields.map(field => [field, '']));
        }

        function sortBy(sort) {
            change({ sort, direction: active.value.sort === sort && active.value.direction === 'asc' ? 'desc' : 'asc' });
        }

        function useCard(card) {
            if (card.id === 'value') change({ status: '', sort: 'amount', direction: 'desc' });
            else change({ status: card.status });
        }

        async function showDetails(order, shipment = false) {
            detail.value = { order, shipment };
            await nextTick();
            if (!detailsDialog.value.open) detailsDialog.value.showModal();
        }

        const onHistory = () => load(window.location.href, false);
        onMounted(() => window.addEventListener('popstate', onHistory));
        onUnmounted(() => {
            window.removeEventListener('popstate', onHistory);
            request?.abort();
        });

        return {
            labels, payload, draft, advanced, pending, error, detail, detailsDialog, number, money,
            active, pagination, summaries, totalFor, statusLabel, cards, tabs, advancedCount,
            hasFilters, hasDraft, chips, range, exportUrl, change, search, clear, openFilters, resetAdvanced,
            sortBy, useCard, showDetails, retry,
        };
    },
    template: `
        <div class="buyer-orders">
            <header class="buyer-orders-heading">
                <div class="buyer-orders-title">
                    <span class="buyer-orders-title-icon"><order-icon name="box" /></span>
                    <div><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
                </div>
                <div class="buyer-orders-header-actions">
                    <a class="btn btn-light buyer-orders-export" :href="exportUrl" download>
                        <order-icon name="download" />{{ labels.export }}
                    </a>
                    <a v-if="config.newOrderUrl" class="btn btn-primary" :href="config.newOrderUrl">
                        <span class="buyer-orders-plus" aria-hidden="true">+</span>{{ labels.new_order }}
                    </a>
                </div>
            </header>

            <section class="buyer-orders-stats" :aria-label="labels.summary">
                <button v-for="card in cards" :key="card.id" type="button" class="buyer-orders-stat"
                    :class="'is-' + card.id" @click="useCard(card)">
                    <span class="buyer-orders-stat-icon"><order-icon :name="card.icon" /></span>
                    <span class="buyer-orders-stat-content">
                        <span class="buyer-orders-stat-label">{{ card.label }}</span>
                        <strong v-if="card.id !== 'value'" class="buyer-orders-stat-count">{{ number.format(totalFor(card.status)) }}</strong>
                        <span class="mawrid-riyal-amount" :class="{ 'buyer-orders-stat-count': card.id === 'value' }" dir="ltr">
                            <img class="mawrid-riyal-symbol" :src="config.currency" :alt="labels.currency">
                            <bdi>{{ money(summaries[card.status || 'all']?.amount ?? 0) }}</bdi>
                        </span>
                    </span>
                </button>
            </section>

            <section class="buyer-orders-panel panel" :aria-label="labels.title">
                <nav class="buyer-orders-tabs" :aria-label="labels.status_filters">
                    <button v-for="tab in tabs" :key="tab.status" type="button" :aria-pressed="active.status === tab.status"
                        @click="change({ status: tab.status })">
                        <order-icon v-if="tab.status === 'pending'" name="clock" />
                        {{ tab.label }} <span>{{ number.format(totalFor(tab.status)) }}</span>
                    </button>
                </nav>

                <div class="buyer-orders-toolbar">
                    <form class="buyer-orders-search-form" @submit.prevent="search">
                        <label class="buyer-orders-search">
                            <span class="sr-only">{{ labels.search }}</span>
                            <order-icon name="search" />
                            <input v-model="draft.q" type="search" maxlength="100" :placeholder="labels.search">
                        </label>
                        <label class="buyer-orders-date">{{ labels.from }}
                            <input v-model="draft.from" type="date" :max="draft.to || undefined">
                        </label>
                        <label class="buyer-orders-date">{{ labels.to }}
                            <input v-model="draft.to" type="date" :min="draft.from || undefined">
                        </label>
                        <button class="btn btn-light buyer-orders-search-button" type="submit">{{ labels.search_button }}</button>
                    </form>
                    <filter-drawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply"
                        :reset-label="labels.reset" :active-count="advancedCount"
                        @open="openFilters" @apply="change(advanced)" @reset="resetAdvanced">
                        <label>{{ labels.department }}
                            <select v-model="advanced.department">
                                <option value="">{{ labels.all_departments }}</option>
                                <option v-for="department in config.departments" :key="department" :value="department">{{ department }}</option>
                            </select>
                        </label>
                        <label>{{ labels.status }}
                            <select v-model="advanced.status">
                                <option value="">{{ labels.all_statuses }}</option>
                                <option v-for="status in config.statuses" :key="status" :value="status">{{ statusLabel(status) }}</option>
                                <option value="closed">{{ labels.closed }}</option>
                            </select>
                        </label>
                        <label>{{ labels.payment }}
                            <select v-model="advanced.payment">
                                <option value="">{{ labels.all_statuses }}</option>
                                <option value="unrecorded">{{ labels.unrecorded }}</option>
                            </select>
                        </label>
                    </filter-drawer>
                </div>
                <div v-if="hasFilters || hasDraft" class="buyer-orders-chips">
                    <button v-for="[field, label] in chips" :key="field" class="buyer-orders-chip" type="button"
                        @click="change({ [field]: '' })">
                        {{ label }} <order-icon name="close" />
                    </button>
                    <button type="button" class="text-link" @click="clear">{{ labels.clear }}</button>
                </div>

                <div v-if="error" class="buyer-orders-error alert alert-error" role="alert">
                    {{ error }} <button v-if="error === labels.failed" type="button" class="text-link" @click="retry">{{ labels.retry }}</button>
                </div>
                <div class="sr-only" role="status">{{ pending ? labels.loading : range }}</div>
                <buyer-order-table :orders="payload.orders" :config="config" :filters="active" :loading="pending"
                    :filtered="hasFilters" :money="money" :status-label="statusLabel"
                    @sort="sortBy" @view="showDetails" @clear="clear" />

                <footer class="buyer-orders-footer">
                    <span>{{ range }}</span>
                    <div>
                        <label>{{ labels.per_page }}
                            <select :value="pagination.per_page" @change="change({}, 1, Number($event.target.value))">
                                <option v-for="size in config.pageSizes" :key="size" :value="size">{{ number.format(size) }}</option>
                            </select>
                        </label>
                        <nav :aria-label="labels.pagination">
                            <button type="button" class="btn btn-light" :aria-label="labels.previous"
                                :disabled="pagination.page <= 1 || pending" @click="change({}, pagination.page - 1)">
                                <span aria-hidden="true">‹</span>
                            </button>
                            <span class="buyer-orders-current-page" aria-current="page">{{ number.format(pagination.page) }}</span>
                            <button type="button" class="btn btn-light" :aria-label="labels.next"
                                :disabled="pagination.page >= pagination.last_page || pending" @click="change({}, pagination.page + 1)">
                                <span aria-hidden="true">›</span>
                            </button>
                        </nav>
                    </div>
                </footer>
            </section>

            <dialog ref="detailsDialog" class="buyer-orders-details" :aria-label="detail?.shipment ? labels.track : labels.details"
                @click.self="$event.target.close()">
                <article v-if="detail">
                    <header>
                        <h2><order-icon :name="detail.shipment ? 'truck' : 'document'" /> {{ detail.shipment ? labels.track : labels.details }}</h2>
                        <button type="button" class="icon-button" :aria-label="labels.close" @click="detailsDialog.close()"><order-icon name="close" /></button>
                    </header>
                    <div class="buyer-orders-detail-identity">
                        <bdi>{{ detail.order.number }}</bdi>
                        <span class="buyer-orders-badge" :class="'status-' + detail.order.status">{{ statusLabel(detail.order.status) }}</span>
                    </div>
                    <div v-if="detail.shipment" class="buyer-orders-shipment">
                        <h3>{{ labels.shipment_status }}</h3>
                        <strong>{{ statusLabel(detail.order.status) }}</strong>
                        <p>{{ labels.shipment_note }}</p>
                    </div>
                    <dl v-else class="buyer-orders-detail-fields">
                        <div><dt>{{ labels.buyer }}</dt><dd><bdi>{{ detail.order.buyer || labels.unknown_buyer }}</bdi></dd></div>
                        <div><dt>{{ labels.department }}</dt><dd><bdi>{{ detail.order.department }}</bdi></dd></div>
                        <div><dt>{{ labels.amount }}</dt><dd dir="ltr" class="mawrid-riyal-amount"><img class="mawrid-riyal-symbol"
                            :src="config.currency" :alt="labels.currency"><bdi>{{ money(detail.order.amount) }}</bdi></dd></div>
                        <div><dt>{{ labels.payment }}</dt><dd>{{ labels.unrecorded }}</dd></div>
                    </dl>
                    <footer><a class="btn btn-primary" :href="detail.order.details_url">{{ labels.view }}</a></footer>
                </article>
            </dialog>
        </div>
    `,
};
