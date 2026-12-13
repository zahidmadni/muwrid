import { computed, defineComponent, h, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const iconPaths = {
    chart: ['M4 19V5', 'M4 19h17', 'M8 16v-4', 'M13 16V8', 'M18 16V4'],
    people: ['M16 20v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V20', 'M9.5 10.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z', 'M17 11a3 3 0 1 0-1-5.8', 'M17 14.5a4 4 0 0 1 4 4V20'],
    trial: ['M12 8v4l2.5 1.5', 'M20 12a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z'],
    alert: ['M12 9v4', 'M12 17h.01', 'M10.3 4.9 2.8 18a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13a2 2 0 0 0-3.4 0Z'],
    receipt: ['M5 3v18l3-2 4 2 4-2 3 2V3l-3 2-4-2-4 2-3-2Z', 'M9 9h6', 'M9 13h6'],
    percent: ['M19 5 5 19', 'M7 7h.01', 'M17 17h.01', 'M8.5 7a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z', 'M18.5 17a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z'],
    wallet: ['M4 7.5h15a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h13', 'M21 11h-5a2 2 0 0 0 0 4h5', 'M16 13h.01'],
    arrow: ['M5 12h14', 'm13 6 6 6-6 6'],
    bottle: ['M9 3h6v3l2 2v12a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V8l2-2V3Z', 'M9 6h6', 'M8 12h8'],
    coffee: ['M5 8h12v11H5z', 'M17 10h2a2 2 0 0 1 0 4h-2', 'M8 4c-1 1 1 2 0 3', 'M12 4c-1 1 1 2 0 3'],
};

function icon(name, size = 18) {
    return h('svg', { class: 'bd-icon', width: size, height: size, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 1.7, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' },
        (iconPaths[name] || []).map((d) => h('path', { d })),
    );
}

export default defineComponent({
    name: 'AdminBusinessDashboard',
    props: {
        bestSellersOnly: Boolean,
        initialData: { type: Object, required: true },
        dataUrl: { type: String, required: true },
        riyalSymbol: { type: String, required: true },
        currencyLabel: { type: String, required: true },
    },
    setup(props) {
        const data = ref(props.initialData);
        const loading = ref(false);
        const error = ref(false);
        const period = ref(data.value.period);
        const selectedDate = ref(data.value.date);
        const hovered = ref(null);
        const showOrders = ref(true);
        const showSubscriptions = ref(true);
        const locale = document.documentElement.lang || 'en';
        const money = (minor) => new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format((minor || 0) / 100);
        const currencyValue = (minor) => h('span', { class: 'mawrid-riyal-amount', dir: 'ltr' }, [
            h('img', { class: 'mawrid-riyal-symbol', src: props.riyalSymbol, alt: props.currencyLabel, width: 18, height: 20 }),
            h('bdi', money(minor)),
        ]);
        function fulfillmentRow() {
            return h('div', { class: 'bd-fulfillment-row' }, [
                dailyChart('orderChart', ['received', 'delivered'], true),
                operationsSection('orders', [
                    ['monthSales', 'green', 'wallet', 'salesNote', true],
                    ['monthOrders', 'mint', 'receipt'],
                    ['monthBackOrders', 'gold', 'receipt', 'backOrderNote'],
                    ['totalOrders', 'mint', 'chart'],
                    ['over24', 'gold', 'trial'],
                    ['over48', 'rose', 'alert'],
                ], data.value.operations.month),
            ]);
        }

        if (data.value.vendorDashboard) {
            return props.bestSellersOnly ? bestSellingProductsSection : fulfillmentRow;
        }

        const periodTotal = computed(() => data.value.chart.reduce((sum, slot) => sum + slot.orders, 0));
        const animatedTotal = ref(0);
        const isAnimatingTotal = ref(false);
        const ordersLegendLabel = computed(() => data.value.ordersChartIsDemo ? data.value.labels.chartOrdersSample : data.value.labels.chartOrders);
        const subscriptionsLegendLabel = computed(() => data.value.subscriptionChartIsDemo ? data.value.labels.chartSubscriptionsSample : data.value.labels.chartSubscriptions);
        let controller;
        let refreshTimer;
        let totalAnimationFrame;

        watch(periodTotal, (target) => {
            cancelAnimationFrame(totalAnimationFrame);
            const from = animatedTotal.value;
            if (from === target || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                animatedTotal.value = target;
                isAnimatingTotal.value = false;
                return;
            }

            isAnimatingTotal.value = true;
            const startedAt = performance.now();
            const animate = (now) => {
                const progress = Math.min((now - startedAt) / 800, 1);
                animatedTotal.value = from + (target - from) * (1 - Math.pow(1 - progress, 3));
                if (progress < 1) totalAnimationFrame = requestAnimationFrame(animate);
                else {
                    animatedTotal.value = target;
                    isAnimatingTotal.value = false;
                }
            };
            totalAnimationFrame = requestAnimationFrame(animate);
        }, { immediate: true });

        async function refresh() {
            controller?.abort();
            controller = new AbortController();
            loading.value = true;
            error.value = false;
            const url = new URL(props.dataUrl, window.location.origin);
            url.searchParams.set('period', period.value);
            url.searchParams.set('date', selectedDate.value);
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!response.ok) throw new Error('Dashboard data request failed');
                data.value = await response.json();
            } catch (failure) {
                if (!controller.signal.aborted) error.value = true;
            } finally {
                if (!controller.signal.aborted) loading.value = false;
            }
        }

        function choosePeriod(value) {
            period.value = value;
            refresh();
        }

        function setDate(value) {
            selectedDate.value = value;
            refresh();
        }

        function setMonth(value) {
            if (value) setDate(`${value}-01`);
        }

        function renderDateControl() {
            const today = data.value.today || selectedDate.value;
            const yearStart = `${today.slice(0, 4)}-01-01`;
            if (period.value === 'year') {
                return h('div', { class: 'bd-date-filter' }, [
                    h('span', { class: 'sr-only' }, data.value.labels.selectDate),
                    h('span', { class: 'bd-year-chip', 'aria-label': `${data.value.labels.periods.year} ${today.slice(0, 4)}` }, today.slice(0, 4)),
                ]);
            }

            if (period.value === 'month') {
                return h('label', { class: 'bd-date-filter' }, [
                    h('span', { class: 'sr-only' }, data.value.labels.selectDate),
                    h('input', { type: 'month', value: selectedDate.value.slice(0, 7), min: `${today.slice(0, 4)}-01`, max: today.slice(0, 7), onChange: (event) => setMonth(event.target.value) }),
                ]);
            }

            return h('label', { class: 'bd-date-filter' }, [
                h('span', { class: 'sr-only' }, data.value.labels.selectDate),
                h('input', { type: 'date', value: selectedDate.value, min: yearStart, max: today, onChange: (event) => setDate(event.target.value) }),
            ]);
        }

        onMounted(() => { refreshTimer = window.setInterval(refresh, 60000); });
        onBeforeUnmount(() => { window.clearInterval(refreshTimer); controller?.abort(); cancelAnimationFrame(totalAnimationFrame); });

        function metricCard(label, value, tone, symbol, note = '') {
            return h('article', { class: ['bd-metric', `bd-metric-${tone}`] }, [
                h('span', { class: 'bd-metric-emblem', 'aria-hidden': 'true' }, icon(symbol, 58)),
                h('div', { class: 'bd-metric-top' }, [h('span', { class: 'bd-metric-symbol' }, [icon(symbol)]), h('span', label)]),
                h('strong', { class: 'bd-metric-value' }, value),
                note ? h('small', note) : null,
            ]);
        }

        function productThumbnail(product) {
            if (product.image) return h('img', { class: 'bd-product-image', src: product.image, alt: '', loading: 'lazy' });

            const bottle = product.illustration === 'bottle';
            return h('span', { class: 'bd-product-image bd-product-image-fallback', style: { backgroundColor: product.color || '#f1f3ed' } }, [
                h('svg', { viewBox: '0 0 76 76', 'aria-hidden': 'true' }, [
                    h('ellipse', { cx: 38, cy: 63, rx: 18, ry: 3, fill: '#26372e', opacity: '.1' }),
                    bottle ? [
                        h('path', { d: 'M33 12h10v9l5 5v30q0 4-4 4H32q-4 0-4-4V26l5-5z', fill: '#c99b5b', stroke: '#a77b44', 'stroke-width': '1.2' }),
                        h('path', { d: 'M33 12h10v6H33z', fill: '#e7d8bd', stroke: '#b8a27d', 'stroke-width': '1' }),
                        h('rect', { x: 30, y: 33, width: 16, height: 16, rx: 2, fill: '#f8f2e6' }),
                        h('path', { d: 'M33 39h10M35 42h6', stroke: '#99764f', 'stroke-width': '1' }),
                    ] : [
                        h('path', { d: 'm26 25 4-8h16l4 8 4 32H22z', fill: '#c7a77c', stroke: '#a88962', 'stroke-width': '1.2' }),
                        h('path', { d: 'M27 29h22l2 20H25z', fill: '#f4ead7' }),
                        h('path', { d: 'M34 35c-4 4-1 10 4 10 5-4 2-10-4-10Zm3 1-2 8', fill: '#876347', stroke: '#876347', 'stroke-width': '1' }),
                        h('path', { d: 'M32 53h12', stroke: '#a88962', 'stroke-width': '1' }),
                    ],
                ]),
            ]);
        }

        function recentOrdersSection() {
            const orders = data.value.recentOrders || [];
            const statusLabels = data.value.statuses || {};
            return h('section', { class: 'bd-panel bd-recent-orders' }, [
                h('div', { class: 'bd-recent-heading' }, [
                    h('div', [
                        h('span', { class: 'bd-product-overline' }, data.value.labels.recentOrderActivityLabel),
                        h('h2', data.value.labels.recentOrders),
                        h('p', data.value.labels.recentOrderActivity),
                    ]),
                    data.value.recentOrdersIsDemo ? h('span', { class: 'bd-sample-tag' }, data.value.labels.sampleOrders) : null,
                ]),
                orders.length ? h('div', { class: 'bd-recent-table-wrap' }, [
                    h('table', { class: 'bd-recent-table' }, [
                        h('thead', [h('tr', [
                            h('th', data.value.labels.orderNumber),
                            h('th', data.value.labels.company),
                            h('th', data.value.labels.status),
                            h('th', { class: 'is-amount' }, data.value.labels.amount),
                        ])]),
                        h('tbody', orders.map((order) => h('tr', { key: order.id }, [
                            h('td', { class: 'bd-recent-order-number' }, [h('strong', order.number), h('small', order.date)]),
                            h('td', { class: 'bd-recent-company', title: order.company }, order.company),
                            h('td', [h('span', { class: ['bd-order-status', `status-${order.status}`] }, statusLabels[order.status] || order.status)]),
                            h('td', { class: 'is-amount' }, currencyValue(order.total)),
                        ]))),
                    ]),
                ]) : h('p', { class: 'bd-products-empty' }, data.value.labels.noOrders),
            ]);
        }

        function bestSellingProductsSection() {
            const products = data.value.bestSellingProducts || [];
            return h('section', { class: 'bd-panel bd-best-products' }, [
                h('div', { class: 'bd-best-products-heading' }, [
                    h('div', [
                        h('span', { class: 'bd-product-overline' }, data.value.labels.productPerformance),
                        h('h2', data.value.labels.bestSellingProducts),
                    ]),
                    h('span', { class: 'bd-month-chip' }, new Date(`${selectedDate.value}T12:00:00`).toLocaleDateString(locale, { month: 'short', year: 'numeric' })),
                ]),
                h('p', { class: 'bd-product-description' }, data.value.labels.rankedByUnitsSold),
                products.length ? h('div', { class: 'bd-product-list', role: 'list', 'aria-label': data.value.labels.bestSellingProducts }, products.map((product, index) => h('div', { class: 'bd-product-row', role: 'listitem', key: product.id }, [
                        h('div', { class: 'bd-product-identity', role: 'cell' }, [
                            h('span', { class: ['bd-product-rank', { 'is-top': index === 0 }] }, String(index + 1)),
                            productThumbnail(product),
                            h('div', { class: 'bd-product-copy' }, [h('strong', product.name), h('small', product.sku)]),
                        ]),
                        h('div', { class: 'bd-product-stats' }, [
                            h('div', [h('strong', product.unitsSold.toLocaleString(locale)), h('span', data.value.labels.unitsSold)]),
                            h('small', `${product.orderCount.toLocaleString(locale)} ${data.value.labels.productOrders}`),
                        ]),
                    ]))) : h('p', { class: 'bd-products-empty' }, data.value.labels.noBestSellingProducts),
                data.value.bestSellingProductsIsDemo ? h('span', { class: 'bd-product-demo-note' }, data.value.labels.sampleProducts) : null,
            ]);
        }

        function renderChart() {
            const count = data.value.chart.length;
            const plotLeft = 58;
            const plotWidth = 942;
            const slotWidth = plotWidth / count;
            const barWidth = Math.min(25, slotWidth * 0.34);
            const visiblePeak = Math.max(1, ...data.value.chart.map((slot) => Math.max(showOrders.value ? slot.orders : 0, showSubscriptions.value ? slot.subscriptions : 0)));
            const tickCount = Math.min(5, visiblePeak + 1);
            const ticks = Array.from({ length: tickCount }, (_, index) => Math.round(visiblePeak * (tickCount - 1 - index) / (tickCount - 1)));
            const compact = (value) => new Intl.NumberFormat(locale, { notation: 'compact', maximumFractionDigits: 1 }).format(value);
            const grid = ticks.map((value, index) => {
                const y = 242 - (value / visiblePeak) * 205;
                return h('g', { key: `tick-${index}` }, [
                    h('line', { class: 'bd-chart-gridline', x1: plotLeft, x2: 1000, y1: y, y2: y }),
                    h('text', { class: 'bd-chart-y-label', x: plotLeft - 8, y: y + 3, 'text-anchor': 'end' }, compact(value)),
                ]);
            });
            const bars = data.value.chart.map((slot, index) => {
                const ordersHeight = Math.max(slot.orders > 0 ? 2 : 0, (slot.orders / visiblePeak) * 205);
                const subscriptionsHeight = Math.max(slot.subscriptions > 0 ? 2 : 0, (slot.subscriptions / visiblePeak) * 205);
                const center = plotLeft + (index + 0.5) * slotWidth;
                const gap = Math.min(5, slotWidth * 0.07);
                const key = `${period.value}-${selectedDate.value}-${slot.title}`;
                const setFocus = (series, value, x, height, event) => {
                    const visual = event?.currentTarget?.closest('.bd-chart-visual');
                    const bounds = visual?.getBoundingClientRect();
                    const svgBounds = visual?.querySelector('.bd-chart-svg')?.getBoundingClientRect();
                    if (bounds && svgBounds) {
                        const center = svgBounds.left - bounds.left + ((x + barWidth / 2) / 1000) * svgBounds.width;
                        const barHalfWidth = (barWidth / 1000) * svgBounds.width / 2;
                        const sideGap = 12;
                        const rightSpace = bounds.width - center - barHalfWidth - sideGap - 8;
                        const leftSpace = center - barHalfWidth - sideGap - 8;
                        const placeRight = rightSpace >= leftSpace;
                        const tooltipWidth = Math.max(96, Math.min(210, placeRight ? rightSpace : leftSpace));
                        const tooltipLeft = placeRight ? center + barHalfWidth + sideGap : center - barHalfWidth - sideGap - tooltipWidth;
                        const barTop = svgBounds.top - bounds.top + ((242 - height) / 270) * svgBounds.height;
                        const followsPointer = event.type === 'mouseenter' || event.type === 'mousemove';
                        const tooltipTop = followsPointer ? event.clientY - bounds.top - 78 : barTop - 78;
                        hovered.value = {
                            slot, series, value, index,
                            left: Math.max(8, tooltipLeft),
                            width: tooltipWidth,
                            top: Math.max(8, Math.min(tooltipTop, bounds.height - 78)),
                        };
                    } else {
                        hovered.value = { slot, series, value, index, left: `${((x + barWidth / 2) / 1000) * 100}%`, width: 210, top: 8 };
                    }
                };
                const clearFocus = () => { hovered.value = null; };
                const bar = (series, value, x, height, colorClass) => h('g', { class: 'bd-bar-column' }, [
                    h('path', {
                        class: ['bd-chart-bar', colorClass],
                        d: (() => {
                            const y = 242 - height;
                            const radius = Math.min(4, barWidth / 2, height / 2);
                            return `M ${x} ${y + height} L ${x} ${y + radius} Q ${x} ${y} ${x + radius} ${y} L ${x + barWidth - radius} ${y} Q ${x + barWidth} ${y} ${x + barWidth} ${y + radius} L ${x + barWidth} ${y + height} Z`;
                        })(),
                        tabindex: 0, role: 'graphics-symbol',
                        'aria-label': `${slot.title}: ${series === 'orders' ? ordersLegendLabel.value : subscriptionsLegendLabel.value} ${value}`,
                        onMouseenter: (event) => setFocus(series, value, x, height, event),
                        onMousemove: (event) => setFocus(series, value, x, height, event),
                        onMouseleave: clearFocus,
                        onFocus: (event) => setFocus(series, value, x, height, event),
                        onBlur: clearFocus,
                    }),
                    value > 0 ? h('text', { class: ['bd-chart-value-label', series === 'orders' ? 'label-orders' : 'label-subscriptions'], x: x + barWidth / 2, y: Math.max(13, 242 - height - 7), 'text-anchor': 'middle' }, compact(value)) : null,
                ]);
                return h('g', {
                    key, class: 'bd-bar-set',
                }, [
                    showOrders.value ? bar('orders', slot.orders, center - barWidth - gap / 2, ordersHeight, 'bd-chart-orders') : null,
                    showSubscriptions.value ? bar('subscriptions', slot.subscriptions, center + gap / 2, subscriptionsHeight, 'bd-chart-subscriptions') : null,
                ]);
            });
            return h('div', { class: 'bd-chart-visual', role: 'group', 'aria-label': `${data.value.labels.chartTitle}: ${periodTotal.value} ${ordersLegendLabel.value}` }, [
                h('svg', { class: 'bd-chart-svg', viewBox: '0 0 1000 270', preserveAspectRatio: 'none' }, [
                    ...grid,
                    ...bars,
                ]),
                hovered.value ? h('div', { class: 'bd-chart-tooltip', style: { left: typeof hovered.value.left === 'number' ? `${hovered.value.left}px` : hovered.value.left, width: `${hovered.value.width}px`, maxWidth: `${hovered.value.width}px`, top: `${hovered.value.top}px` }, role: 'status' }, [
                    h('strong', hovered.value.slot.title),
                    h('span', [h('i', { class: hovered.value.series === 'orders' ? 'bd-tip-orders' : 'bd-tip-subscriptions' }), hovered.value.series === 'orders' ? ordersLegendLabel.value : subscriptionsLegendLabel.value, h('b', hovered.value.value.toLocaleString(locale))]),
                ]) : null,
                h('div', { class: 'bd-chart-labels', style: { gridTemplateColumns: `repeat(${count}, minmax(0, 1fr))`, paddingLeft: `${plotLeft / 10}%` } }, data.value.chart.map((slot, index) =>
                    h('span', { key: `label-${index}`, title: slot.title }, slot.label),
                )),
            ]);
        }

        function operationsSection(title, cards, month) {
            const { metrics } = data.value.operations;
            const labels = data.value.operationsLabels;

            return h('section', { class: 'bd-operations-section' }, [
                h('div', { class: 'bd-section-title' }, [
                    h('h2', labels[title]),
                    month ? h('span', { class: 'bd-month-chip' }, month) : null,
                ]),
                h('div', { class: 'bd-operations-grid' }, cards.map(([key, tone, symbol, note, isMoney]) => {
                    const value = metrics[key];
                    return metricCard(labels[key], value == null
                        ? h('span', { class: 'bd-metric-unavailable' }, labels.unavailable)
                        : isMoney ? currencyValue(value) : value.toLocaleString(locale),
                    tone, symbol, labels[note]);
                })),
            ]);
        }

        function dailyChart(title, series, isMoney = false) {
            const { days, month } = data.value.operations;
            const labels = data.value.operationsLabels;
            const peak = Math.max(1, ...days.flatMap((day) => series.map((key) => day[key])));
            const format = (value) => isMoney ? currencyValue(value) : value.toLocaleString(locale);
            const barClass = (index) => index ? 'is-secondary' : 'is-primary';

            return h('section', { class: 'bd-panel bd-daily-panel' }, [
                h('div', { class: 'bd-panel-heading' }, [
                    h('div', [h('h2', labels[title]), h('p', labels[title + 'Note'])]),
                    h('span', { class: 'bd-month-chip' }, month),
                ]),
                h('ul', { class: 'bd-daily-legend' }, series.map((key, index) =>
                    h('li', [
                        h('i', { class: barClass(index) }),
                        labels[key],
                        h('strong', [format(days.reduce((total, day) => total + day[key], 0))]),
                    ]),
                )),
                h('div', { class: 'bd-daily-scroll' }, [
                    h('div', { class: 'bd-daily-chart', style: { '--daily-columns': days.length }, 'aria-hidden': 'true' }, days.map((day) =>
                        h('div', { class: 'bd-daily-column', key: day.day }, [
                            h('div', { class: 'bd-daily-bars' }, series.map((key, index) =>
                                h('span', {
                                    class: barClass(index),
                                    style: { height: (100 * day[key] / peak) + '%' },
                                    title: day.label + ' · ' + labels[key] + ' · ' + (isMoney
                                        ? money(day[key]) + ' ' + props.currencyLabel
                                        : day[key].toLocaleString(locale)),
                                }),
                            )),
                            h('span', day.day.toLocaleString(locale)),
                        ]),
                    )),
                ]),
                h('details', { class: 'bd-daily-details' }, [
                    h('summary', labels.viewValues),
                    h('div', { class: 'bd-recent-table-wrap' }, [
                        h('table', { class: 'bd-recent-table' }, [
                            h('thead', [h('tr', [h('th', { scope: 'col' }, labels.date), ...series.map((key) => h('th', { scope: 'col', class: 'is-amount' }, labels[key]))])]),
                            h('tbody', days.map((day) => h('tr', { key: day.day }, [
                                h('th', { scope: 'row' }, day.label),
                                ...series.map((key) => h('td', { class: 'is-amount' }, format(day[key]))),
                            ]))),
                        ]),
                    ]),
                ]),
            ]);
        }

        return () => h('div', { class: 'business-dashboard' }, [
            h('header', { class: 'bd-header' }, [
                h('div', [
                    h('h1', data.value.labels.heading),
                    h('p', data.value.labels.subtitle),
                ]),
            ]),
            h('div', { class: 'bd-overview-grid' }, [
                h('section', { class: 'bd-panel bd-sales-panel' }, [
                    h('div', { class: 'bd-panel-heading' }, [
                        h('div', [h('span', { class: 'bd-overline' }, data.value.labels.bigPicture), h('h2', data.value.labels.chartTitle), h('p', data.value.labels.chartDescription)]),
                        h('div', { class: 'bd-chart-toolbar' }, [
                            h('div', { class: 'bd-period-control', role: 'group', 'aria-label': data.value.labels.choosePeriod }, Object.entries(data.value.labels.periods).map(([key, label]) =>
                                h('button', { type: 'button', class: { active: period.value === key }, 'aria-pressed': String(period.value === key), onClick: () => choosePeriod(key) }, label),
                            )),
                            renderDateControl(),
                        ]),
                    ]),
                    h('div', { class: 'bd-sales-meta' }, [
                        h('div', [h('span', { class: 'bd-muted-label' }, data.value.labels.totalOrderValue), h('strong', { class: ['bd-sales-total', { 'is-counting': isAnimatingTotal.value }] }, new Intl.NumberFormat(locale, { maximumFractionDigits: 0 }).format(Math.round(animatedTotal.value)))]),
                    ]),
                    h('div', { class: 'bd-chart-legend', role: 'group', 'aria-label': data.value.labels.chartTitle }, [
                        h('button', { type: 'button', class: { active: showOrders.value }, 'aria-pressed': String(showOrders.value), onClick: () => { showOrders.value = !showOrders.value; } }, [h('i', { class: 'bd-legend-orders' }), ordersLegendLabel.value]),
                        h('button', { type: 'button', class: { active: showSubscriptions.value }, 'aria-pressed': String(showSubscriptions.value), onClick: () => { showSubscriptions.value = !showSubscriptions.value; } }, [h('i', { class: 'bd-legend-subscriptions' }), subscriptionsLegendLabel.value]),
                    ]),
                    renderChart(),
                    data.value.ordersChartIsDemo || data.value.subscriptionChartIsDemo ? h('p', { class: 'bd-chart-note' }, data.value.labels.sampleChartData) : null,
                    period.value === 'week' ? h('p', { class: 'bd-chart-note' }, data.value.labels.weekStartsSunday) : null,
                ]),
                h('aside', { class: 'bd-insight-rail' }, [
                    h('section', { class: 'bd-subscription-section' }, [
                        h('div', { class: 'bd-section-title' }, [h('div', [h('h2', data.value.labels.subscriptions)]), h('span', { class: 'bd-date-chip' }, data.value.date)]),
                        h('div', { class: 'bd-subscription-cards' }, [
                            h('article', { class: 'bd-subscription-card bd-paid' }, [h('span', { class: 'bd-card-emblem', 'aria-hidden': 'true' }, icon('people', 66)), h('span', { class: 'bd-subscription-icon' }, icon('people')), h('span', { class: 'bd-card-label' }, data.value.labels.paid), h('strong', data.value.summary.paid.toLocaleString(locale)), h('small', data.value.labels.activeStatus)]),
                            h('article', { class: 'bd-subscription-card bd-trial' }, [h('span', { class: 'bd-card-emblem', 'aria-hidden': 'true' }, icon('trial', 66)), h('span', { class: 'bd-subscription-icon' }, icon('trial')), h('span', { class: 'bd-card-label' }, data.value.labels.trials), h('strong', data.value.summary.trials.toLocaleString(locale)), h('small', data.value.labels.trialStatus)]),
                        ]),
                        h('div', { class: 'bd-subscription-foot' }, [h('span', { class: 'bd-live-indicator' }), `${data.value.summary.newWorkspaces.toLocaleString(locale)} ${data.value.labels.newWorkspaces}`]),
                    ]),
                    h('section', { class: 'bd-finance-section' }, [
                        h('div', { class: 'bd-section-title' }, [h('div', [h('h2', data.value.labels.financialTitle)]), h('span', { class: 'bd-month-chip' }, new Date(`${selectedDate.value}T12:00:00`).toLocaleDateString(locale, { month: 'short', year: 'numeric' }))]),
                        h('div', { class: 'bd-finance-grid' }, [
                            metricCard(data.value.labels.gross, currencyValue(data.value.summary.monthGross), 'green', 'receipt', `${data.value.summary.monthOrderCount.toLocaleString(locale)} ${data.value.labels.monthOrders}`),
                            metricCard(data.value.labels.vat, currencyValue(data.value.summary.monthVat), 'teal', 'percent', data.value.labels.taxRecorded),
                            metricCard(data.value.labels.net, currencyValue(data.value.summary.monthNet), 'gold', 'wallet', data.value.labels.exVat),
                            metricCard(data.value.labels.attention, data.value.summary.attention.toLocaleString(locale), 'rose', 'alert', data.value.labels.accountsNeedReview),
                        ]),
                    ]),
                ]),
            ]),
            h('div', { class: 'bd-performance-grid' }, [recentOrdersSection(), bestSellingProductsSection()]),
            fulfillmentRow(),
            operationsSection('inventory', [
                ['activeProducts', 'green', 'receipt'],
                ['zeroStock', 'rose', 'alert'],
                ['nearExpiry', 'gold', 'trial', 'expiryNote'],
                ['expired', 'rose', 'alert', 'expiryNote'],
                ['inventoryCost', 'teal', 'wallet', 'costNote', true],
                ['unsold', 'gold', 'chart', 'unsoldNote'],
            ]),
            operationsSection('accounts', [
                ['activeCustomers', 'green', 'people'],
                ['inactiveCustomers', 'rose', 'people'],
                ['activeVendors', 'teal', 'people'],
                ['inactiveVendors', 'gold', 'people', 'vendorNote'],
            ]),

        ]);
    },
});
