import { computed, onMounted, ref } from 'vue';
import { requestCatalog } from '../catalog/api.js';
import OrderAmount from '../buyer-order-details/OrderAmount.js';
import OrderItems from '../buyer-order-details/OrderItems.js';
import OrderIcon from './OrderIcon.js';
import OrderCreateDialog from './OrderCreateDialog.js';
import './order-workspace.css';

const detailIconPaths = {
    card: 'M3 5h18v14H3zM3 10h18m-14 5h3',
    cart: 'M2 4h3l3 11h11l2-8H6m3 13h.01m9 0h.01',
    calendar: 'M4 6h16v15H4zM4 11h16M8 3v6m8-6v6',
    activity: 'M2 12h5l3-8 4 16 3-8h5',
    tag: 'M3 3h8l10 10-8 8L3 11zM7 7h.01',
    pin: 'M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 0 1 16 0ZM12 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z',
    mail: 'M3 5h18v14H3zM3 6l9 7 9-7',
    phone: 'm5 3 4 1 1 5-3 2a14 14 0 0 0 6 6l2-3 5 1 1 4c0 1-1 2-2 2A17 17 0 0 1 3 5c0-1 1-2 2-2Z',
    chevron: 'm6 9 6 6 6-6',
};

const DetailIcon = {
    components: { OrderIcon },
    props: ['name'],
    setup: () => ({ detailIconPaths }),
    template: `<svg v-if="detailIconPaths[name]" viewBox="0 0 24 24" aria-hidden="true"><path :d="detailIconPaths[name]"/></svg>
        <OrderIcon v-else :name="name"/>`,
};

const stageIcons = {
    pending: 'check', approved: 'eye', processing: 'settings', shipped: 'truck',
    delivered: 'check', rejected: 'reject', cancelled: 'reject', on_hold: 'clock', backorder: 'clock',
};

export default {
    components: { OrderAmount, OrderCreateDialog, OrderIcon: DetailIcon, OrderItems },
    props: ['config'],
    setup({ config }) {
        const { labels, workspace, details, locale, urls, csrf, canUpdate, buyer } = config;
        const order = ref(null);
        const status = ref('');
        const busy = ref(false);
        const stale = ref(false);
        const loadError = ref('');
        const actionError = ref('');
        const notice = ref('');
        const numbers = new Intl.NumberFormat(locale);
        const money = new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const dates = new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short', timeZone: config.timezone });
        const shortDates = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', timeZone: config.timezone });
        const formatShortDate = value => shortDates.format(new Date(value));
        const formatNumber = value => numbers.format(value);
        const formatDate = value => value ? dates.format(new Date(value)) : '—';
        const statusName = value => workspace.statuses[value] ?? value;
        const amountProps = {
            format: value => money.format(value / 100),
            symbol: config.currency,
            label: config.currencyLabel,
        };
        const stageName = value => value === 'pending' ? labels.placed : statusName(value);
        const progress = computed(() => order.value ? [{
            status: 'pending', at: order.value.created_at,
            state: order.value.status === 'pending' ? 'current' : 'completed',
        }, ...order.value.timeline] : []);
        // The real log: when the order was created, then every recorded status change with who made it.
        const activity = computed(() => order.value ? [
            { key: 'created', status: 'pending', at: order.value.created_at },
            ...(order.value.history ?? []).map(event => ({ key: 'event-' + event.id, ...event, status: event.to ?? 'edited' })),
        ] : []);
        const changedBy = step => step.by ? step.by + ' · ' + details.admin_role : details.admin_role;
        const origin = computed(() => order.value?.origin ?? { source: 'buyer' });
        const createdText = computed(() => {
            const source = origin.value.source;
            const number = order.value?.number ?? '';
            if (source === 'admin_import') {
                return (origin.value.file ? details.imported_file_description.replace(':file', origin.value.file) : details.imported_description).replace(':number', number);
            }
            if (source === 'admin_manual') return details.manual_description.replace(':number', number);
            return details.created_description.replace(':number', number);
        });
        const createdBy = computed(() => origin.value.source !== 'buyer'
            ? (origin.value.by ? origin.value.by + ' · ' + details.admin_role : details.admin_role)
            : order.value?.buyer);
        const shipment = computed(() => order.value?.timeline.find(step => step.status === 'shipped')?.at);
        const delivery = computed(() => order.value?.timeline.find(step => step.status === 'delivered')?.at);

        const days = new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeZone: 'UTC' });
        const payments = config.payments;
        const summaries = computed(() => {
            const { payment_type: type, payment_method: method, payment_within_days: within, expected_delivery: expected } = order.value ?? {};
            return [
                { icon: 'card', title: labels.payment_method, value: payments[method] ?? details.unavailable },
                { icon: 'coins', title: details.payment_status, value: !type ? details.unavailable
                    : type === 'credit' && within ? payments.credit + ' · ' + payments.payment_within + ': ' + formatNumber(within) : payments[type] },
                { icon: 'truck', title: details.delivery_method, value: details.unavailable },
                { icon: 'calendar', title: details.expected_delivery, value: expected ? days.format(new Date(expected + 'T00:00:00Z')) : '—' },
            ];
        });

        // The popup starts from what the order holds now, so it is rebuilt whenever the order is fetched again.
        const editor = ref(null);
        const editConfig = computed(() => {
            const edit = order.value?.edit;
            return edit && config.edit ? {
                ...config.edit, edit, warehouses: edit.warehouses,
                labels: { ...config.edit.labels, title: config.edit.labels.title.replace(':number', order.value.number) },
            } : null;
        });
        // Stock, vendor and delivery sections below are drawn by the server, so show them fresh.
        const edited = () => window.location.reload();

        async function fetchOrder() {
            const result = await requestCatalog(urls.show);
            order.value = {
                ...result,
                items: result.items.map(item => ({ ...item, unitPrice: item.price })),
            };
            stale.value = false;
            status.value = '';
        }

        async function refresh() {
            if (busy.value) return;

            busy.value = true;
            loadError.value = '';
            actionError.value = '';
            notice.value = '';
            try {
                await fetchOrder();
            } catch {
                loadError.value = labels.failed;
            } finally {
                busy.value = false;
            }
        }

        async function updateStatus() {
            if (busy.value || stale.value || !canUpdate || !order.value.next_statuses.includes(status.value)) return;

            busy.value = true;
            actionError.value = '';
            loadError.value = '';
            notice.value = '';
            try {
                await requestCatalog(urls.update, { method: 'PATCH', csrfToken: csrf, body: { status: status.value } });
                stale.value = true;
                await fetchOrder();
                notice.value = workspace.updated;
            } catch (error) {
                actionError.value = stale.value ? details.refresh_failed
                    : Object.values(error.errors ?? {}).flat()[0] ?? details.update_failed;
                if (error.status === 422) {
                    stale.value = true;
                    try {
                        await fetchOrder();
                    } catch {
                        loadError.value = labels.failed;
                    }
                }
            } finally {
                busy.value = false;
            }
        }

        async function copyNumber() {
            try {
                if (navigator.clipboard) {
                    await navigator.clipboard.writeText(order.value.number);
                } else {
                    const field = document.createElement('textarea');
                    const focused = document.activeElement;
                    field.value = order.value.number;
                    field.style.position = 'fixed';
                    field.style.opacity = '0';
                    document.body.append(field);
                    field.select();
                    try {
                        if (!document.execCommand('copy')) throw new Error();
                    } finally {
                        field.remove();
                        focused?.focus();
                    }
                }
                notice.value = workspace.copied;
            } catch {
                notice.value = details.copy_failed;
            }
        }

        onMounted(refresh);

        return {
            editor, editConfig, edited, payments, labels, workspace, details, urls, buyer, summaries, canUpdate, order, status, busy, stale, loadError, actionError, notice,
            formatNumber, formatDate, formatShortDate, amountProps, stageName, statusName, stageIcons, progress, activity,
            createdText, createdBy, changedBy, shipment, delivery, refresh, updateStatus, copyNumber,
        };
    },
    template: `
        <article class="buyer-order-detail admin-order-detail" :aria-label="labels.title">
            <div class="bod-back">
                <a class="text-link" :href="urls.index"><span aria-hidden="true">←</span> {{ labels.all_orders }}</a>
            </div>
            <p v-if="busy && !order" role="status">{{ labels.loading }}</p>
            <p v-if="loadError" class="aod-feedback aod-error" role="alert">
                {{ loadError }}
                <button type="button" class="btn" :disabled="busy" @click="refresh">{{ workspace.refresh }}</button>
            </p>
            <template v-if="order">
                <header class="bod-heading">
                    <div class="bod-heading-copy">
                        <div class="bod-title">
                            <h1><bdi>{{ order.number }}</bdi></h1>
                            <button type="button" class="aod-copy" :title="workspace.copy" :aria-label="workspace.copy" @click="copyNumber">
                                <OrderIcon name="copy"/>
                            </button>
                            <span :class="['bod-status', 'status-' + order.status]">
                                <OrderIcon :name="order.status === 'pending' ? 'clock' : stageIcons[order.status] || 'document'"/>
                                {{ statusName(order.status) }}
                            </span>
                        </div>
                        <ul class="bod-meta">
                            <li v-if="order.company"><OrderIcon name="building"/><bdi>{{ order.company }}</bdi></li>
                            <li v-if="order.buyer"><OrderIcon name="user"/><bdi>{{ order.buyer }}</bdi></li>
                            <li><OrderIcon name="calendar"/><time :datetime="order.created_at">{{ formatDate(order.created_at) }}</time></li>
                            <li><OrderIcon name="cart"/>{{ config.itemCount }}</li>
                        </ul>
                    </div>
                    <div class="bod-actions">
                        <button v-if="editConfig" type="button" class="btn" :disabled="busy" @click="editor.open()"><OrderIcon name="edit"/>{{ editConfig.labels.button }}</button>
                        <a class="btn" :href="urls.print" target="_blank" rel="noopener"><OrderIcon name="print"/>{{ workspace.print }}</a>
                        <a class="btn" :href="urls.print" target="_blank" rel="noopener"><OrderIcon name="download"/>{{ details.save_pdf }}</a>
                        <details class="bod-more">
                            <summary class="btn">{{ labels.more }} <OrderIcon name="chevron"/></summary>
                            <button class="btn" type="button" :disabled="busy" @click="refresh(); $event.currentTarget.closest('details').open = false">
                                <OrderIcon name="refresh"/>{{ workspace.refresh }}
                            </button>
                        </details>
                    </div>
                </header>
                <p v-if="notice" class="aod-feedback" role="status">{{ notice }}</p>

                <div class="bod-layout">
                    <div class="bod-primary">
                        <section class="panel bod-panel bod-progress aod-progress" :aria-label="labels.progress">
                            <ol :style="{ '--stage-count': progress.length }">
                                <li v-for="step in progress" :key="step.status" :class="['stage-' + step.state, 'stage-' + step.status]"
                                    :aria-current="step.state === 'current' ? 'step' : undefined">
                                    <span class="bod-stage-icon"><OrderIcon :name="step.state === 'completed' ? 'check' : stageIcons[step.status]"/></span>
                                    <strong>{{ stageName(step.status) }}</strong>
                                    <time v-if="step.at" :datetime="step.at">{{ formatShortDate(step.at) }}</time>
                                    <small v-else-if="step.state === 'skipped'">{{ workspace.timeline_states.skipped }}</small>
                                </li>
                            </ol>
                        </section>
                        <OrderItems :order="order" :labels="labels" :amount-props="amountProps" :format-number="formatNumber">
                            <template #heading>
                                <h2 id="bod-items-title"><OrderIcon name="box"/>{{ labels.items }} ({{ formatNumber(order.item_count) }})</h2>
                            </template>
                            <template #summary>
                                <OrderIcon name="tag"/>
                                <div><h3>{{ details.order_note }}</h3><p class="bod-preserve" dir="auto">{{ order.notes || '—' }}</p></div>
                            </template>
                        </OrderItems>
                        <div class="aod-summaries">
                            <section v-for="summary in summaries" :key="summary.icon" class="panel aod-summary">
                                <OrderIcon :name="summary.icon"/>
                                <div><h2>{{ summary.title }}</h2><p>{{ summary.value }}</p></div>
                            </section>
                        </div>
                    </div>

                    <div class="bod-sidebar">
                        <section class="panel bod-panel aod-status" aria-labelledby="aod-status-title">
                            <header><h2 id="aod-status-title"><OrderIcon name="cart"/>{{ details.order_status }}</h2></header>
                            <div class="aod-status-body">
                                <form v-if="canUpdate && order.next_statuses.length" class="aod-status-form" @submit.prevent="updateStatus">
                                    <label for="aod-next-status">{{ workspace.update_status }}</label>
                                    <select id="aod-next-status" v-model="status" :disabled="busy || stale" required>
                                        <option value="" disabled>{{ statusName(order.status) }}</option>
                                        <option v-for="next in order.next_statuses" :key="next" :value="next">{{ statusName(next) }}</option>
                                    </select>
                                    <button class="btn btn-primary" :disabled="busy || stale || !status" type="submit">
                                        {{ workspace.update_status }} <OrderIcon name="check"/>
                                    </button>
                                </form>
                                <p v-else class="aod-hint">{{ statusName(order.status) }} · {{ details.workflow_complete }}</p>
                                <p v-if="actionError" class="aod-error aod-feedback" role="alert">
                                    {{ actionError }}
                                    <button v-if="stale" type="button" class="btn" :disabled="busy" @click="refresh">{{ workspace.refresh }}</button>
                                </p>
                            </div>
                        </section>
                        <section class="panel bod-panel" aria-labelledby="aod-buyer-title">
                            <header><h2 id="aod-buyer-title"><OrderIcon name="user"/>{{ details.buyer_information }}</h2></header>
                            <dl class="aod-buyer-fields">
                                <div><dt><OrderIcon name="building"/>{{ workspace.company }}</dt><dd>
                                    <a v-if="urls.company" class="text-link" :href="urls.company"><bdi>{{ order.company }}</bdi></a>
                                    <bdi v-else>{{ order.company || '—' }}</bdi>
                                </dd></div>
                                <div><dt><OrderIcon name="building"/>{{ details.department }}</dt><dd><bdi>{{ order.department || '—' }}</bdi></dd></div>
                                <div><dt><OrderIcon name="pin"/>{{ labels.address }}</dt><dd class="bod-preserve" dir="auto">{{ order.delivery_address || '—' }}</dd></div>
                                <div><dt><OrderIcon name="user"/>{{ details.buyer }}</dt><dd class="aod-contact">
                                    <bdi>{{ order.buyer || '—' }}</bdi>
                                    <a v-if="buyer.mobile" :href="'tel:' + buyer.mobile"><OrderIcon name="phone"/><bdi>{{ buyer.mobile }}</bdi></a>
                                    <a v-if="buyer.email" :href="'mailto:' + buyer.email"><OrderIcon name="mail"/><bdi>{{ buyer.email }}</bdi></a>
                                </dd></div>
                                <div v-if="order.receiver_name || order.receiver_mobile"><dt><OrderIcon name="user"/>{{ payments.receiver_name }}</dt><dd class="aod-contact">
                                    <bdi v-if="order.receiver_name">{{ order.receiver_name }}</bdi>
                                    <a v-if="order.receiver_mobile" :href="'tel:' + order.receiver_mobile"><OrderIcon name="phone"/><bdi>{{ order.receiver_mobile }}</bdi></a>
                                </dd></div>
                                <div v-if="shipment"><dt><OrderIcon name="truck"/>{{ labels.shipped_on }}</dt><dd><time :datetime="shipment">{{ formatDate(shipment) }}</time></dd></div>
                                <div v-if="delivery"><dt><OrderIcon name="check"/>{{ labels.delivered_on }}</dt><dd><time :datetime="delivery">{{ formatDate(delivery) }}</time></dd></div>
                            </dl>
                        </section>
                        <section class="panel bod-panel" aria-labelledby="aod-activity-title">
                            <header><h2 id="aod-activity-title"><OrderIcon name="activity"/>{{ details.activity }}</h2></header>
                            <ol class="aod-activity">
                                <li v-for="step in activity" :key="step.key">
                                    <span class="aod-activity-dot" aria-hidden="true"></span>
                                    <div>
                                        <strong>{{ step.key === 'created' ? details.created : step.edits ? details.edited : statusName(step.status) }}</strong>
                                        <p v-if="step.key === 'created'">{{ createdText }}</p>
                                        <template v-else-if="step.edits"><p v-for="(line, index) in step.edits" :key="index" dir="auto">{{ line }}</p></template>
                                        <p v-else-if="step.from">{{ details.status_changed_description.replace(':from', statusName(step.from)).replace(':to', statusName(step.to)) }}</p>
                                        <p v-else>{{ details.status_description.replace(':status', statusName(step.status)) }}</p>
                                    </div>
                                    <div class="aod-activity-meta">
                                        <time :datetime="step.at">{{ formatDate(step.at) }}</time>
                                        <bdi v-if="step.key === 'created' && createdBy">{{ createdBy }}</bdi>
                                        <bdi v-else-if="step.key !== 'created'">{{ changedBy(step) }}</bdi>
                                    </div>
                                </li>
                            </ol>
                        </section>
                    </div>
                </div>
            </template>
        </article>
        <div v-if="editConfig" class="ow"><OrderCreateDialog ref="editor" :key="order.edit.version" :config="editConfig" @created="edited"/></div>
    `,
};
