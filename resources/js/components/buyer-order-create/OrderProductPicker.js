import { onUnmounted, ref } from 'vue';
import { catalogUrl, requestCatalog, requestError } from '../catalog/api.js';
import OrderAmount from '../buyer-order-details/OrderAmount.js';
import OrderIcon from '../orders/OrderIcon.js';
import ProductThumb from './ProductThumb.js';

export default {
    props: ['config', 'existing', 'amountProps'],
    components: { OrderAmount, OrderIcon, ProductThumb },
    emits: ['add'],
    setup({ config }, { emit, expose }) {
        const labels = config.labels;
        const dialog = ref(null);
        const search = ref('');
        const selected = ref(new Map());
        const products = ref([]);
        const page = ref(1);
        const more = ref(false);
        const loading = ref(false);
        const error = ref('');
        const numbers = new Intl.NumberFormat(config.locale);
        let controller;
        let appliedSearch = '';

        async function load(nextPage = 1) {
            controller?.abort();
            const active = new AbortController();
            controller = active;
            loading.value = true;
            error.value = '';
            if (nextPage === 1) {
                products.value = [];
                appliedSearch = search.value.trim();
            }
            try {
                const response = await requestCatalog(catalogUrl(config.urls.products, { q: appliedSearch, page: nextPage }), {
                    signal: active.signal,
                });
                if (active.signal.aborted) return;
                products.value = nextPage === 1 ? response.products : [...products.value, ...response.products];
                more.value = response.more;
                page.value = response.page;
            } catch (failure) {
                if (failure.name !== 'AbortError') error.value = requestError(failure, labels);
            } finally {
                if (controller === active) loading.value = false;
            }
        }

        function open() {
            selected.value.clear();
            search.value = '';
            dialog.value.showModal();
            load();
        }

        function toggle(product, checked) {
            if (checked) selected.value.set(product.id, product);
            else selected.value.delete(product.id);
        }

        function add() {
            emit('add', [...selected.value.values()]);
            dialog.value.close();
        }

        onUnmounted(() => controller?.abort());
        expose({ open });

        return { labels, dialog, search, selected, products, page, more, loading, error, load, toggle, add, number: numbers.format };
    },
    template: `
        <dialog ref="dialog" class="boc-picker" :aria-label="labels.catalog" @click.self="dialog.close()">
            <section>
                <header class="boc-picker-head">
                    <h2><order-icon name="box" />{{ labels.catalog }}</h2>
                    <button type="button" class="icon-button" :aria-label="labels.close" @click="dialog.close()"><order-icon name="close" /></button>
                </header>
                <form class="boc-picker-search" @submit.prevent="load()">
                    <input v-model="search" type="search" maxlength="100" :placeholder="labels.search" :aria-label="labels.search" autofocus>
                    <button class="btn btn-light" type="submit"><order-icon name="search" />{{ labels.search_action }}</button>
                </form>
                <div class="boc-picker-results" :aria-busy="loading">
                    <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>
                    <p v-else-if="!loading && !products.length" class="boc-picker-empty">{{ labels.no_matches }}</p>
                    <div v-if="loading && !products.length" class="boc-picker-loading" role="status">
                        <span class="sr-only">{{ labels.loading }}</span>
                        <i v-for="row in 6" :key="row" aria-hidden="true"></i>
                    </div>
                    <label v-for="product in products" :key="product.id" class="boc-picker-product">
                        <input type="checkbox" :checked="existing.has(product.id) || selected.has(product.id)"
                            :disabled="existing.has(product.id) || product.maximum < product.minimum" @change="toggle(product, $event.target.checked)">
                        <product-thumb :image="product.image" />
                        <span class="boc-picker-label">
                            <strong><bdi>{{ product.name }}</bdi></strong>
                            <small><bdi>{{ product.sku }}</bdi><span v-if="product.unit"> · {{ product.unit }}</span></small>
                            <small v-if="existing.has(product.id)">{{ labels.selected }}</small>
                            <small v-else-if="product.maximum >= product.minimum">{{ labels.available }} · {{ labels.minimum }} {{ number(product.minimum) }}</small>
                            <small v-else>{{ labels.unavailable }}</small>
                        </span>
                        <order-amount :amount="product.price" v-bind="amountProps" />
                    </label>
                    <button v-if="more && products.length" type="button" class="btn btn-light boc-picker-more" :disabled="loading"
                        @click="load(page + 1)">{{ loading ? labels.loading : labels.more }}</button>
                </div>
                <footer>
                    <button class="btn btn-primary" type="button" :disabled="!selected.size" @click="add">
                        {{ labels.add_selected }} ({{ number(selected.size) }})
                    </button>
                </footer>
            </section>
        </dialog>
    `,
};
