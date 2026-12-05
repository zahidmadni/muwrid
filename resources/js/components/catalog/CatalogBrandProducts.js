import { onBeforeUnmount, onMounted, ref } from 'vue';
import { catalogUrl, requestCatalog, requestError } from './api.js';

export default {
    props: ['brandId', 'categoryId', 'unitId', 'labels', 'url', 'number', 'locale', 'riyalSymbol'],
    setup(props) {
        const priceFormat = new Intl.NumberFormat(props.locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const price = (amount) => priceFormat.format(amount);
        const products = ref([]);
        const page = ref(1);
        const lastPage = ref(1);
        const total = ref(0);
        const loading = ref(true);
        const failure = ref('');
        let controller;

        async function load(next = 1) {
            controller?.abort();
            controller = new AbortController();
            const { signal } = controller;
            loading.value = true;
            failure.value = '';
            try {
                const result = await requestCatalog(catalogUrl(props.url, { brand_id: props.brandId, category_id: props.categoryId, unit_id: props.unitId, related: 1, page: next }), { signal });
                if (signal.aborted) return;
                products.value = result.data;
                page.value = result.meta.current_page;
                lastPage.value = result.meta.last_page;
                total.value = result.meta.total;
            } catch (error) {
                if (!signal.aborted) failure.value = requestError(error, props.labels);
            } finally {
                if (!signal.aborted) loading.value = false;
            }
        }

        onMounted(() => load());
        onBeforeUnmount(() => controller?.abort());

        return { products, page, lastPage, total, loading, failure, load, price };
    },
    template: `
        <section class="panel catalog-brand-products" :aria-busy="loading">
            <header>
                <h2>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                        stroke-width="1.7" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 3 9 5v8l-9 5-9-5V8Zm-9 5 9 5 9-5m-9 5v8M7.5 5.5l9 5"></path>
                    </svg>
                    {{ labels.brand_related_products }}
                </h2>
                <span v-if="!loading && !failure" class="catalog-badge">{{ number(total) }}</span>
            </header>
            <p v-if="loading" class="catalog-brand-products-message" role="status">{{ labels.loading }}</p>
            <p v-else-if="failure" class="catalog-brand-products-message" role="alert">
                {{ failure }} <button class="text-link catalog-link-button" type="button" @click="load(page)">{{ labels.retry }}</button>
            </p>
            <p v-else-if="!products.length" class="catalog-brand-products-message">{{ unitId ? labels.unit_no_products : (categoryId ? labels.category_no_products : labels.brand_no_products) }}</p>
            <ul v-else>
                <li v-for="product in products" :key="product.id" class="catalog-brand-product-tile">
                    <a class="catalog-brand-product-link" :href="url + '/' + product.id" :aria-label="product.name">
                        <div class="catalog-brand-product-visual">
                            <img v-if="product.thumbnail_url" :src="product.thumbnail_url" alt="" loading="lazy">
                            <span class="catalog-badge catalog-brand-product-status" :data-inactive="!product.active">
                                {{ product.active ? labels.active : labels.inactive }}
                            </span>
                        </div>
                        <div class="catalog-brand-product-content">
                            <div class="catalog-brand-product-title">
                                <h3><bdi>{{ product.name }}</bdi></h3>
                                <span class="catalog-brand-product-arrow" aria-hidden="true">↗</span>
                            </div>
                            <dl class="catalog-brand-product-facts">
                                <div>
                                    <dt>{{ labels.sku }}</dt><dd><bdi>{{ product.sku }}</bdi></dd>
                                </div>
                                <div class="catalog-brand-product-qty">
                                    <dt>{{ labels.stock }}</dt>
                                    <dd :data-stock-unknown="product.stock_quantity == null">
                                        {{ product.stock_quantity == null ? labels.unchosen : number(product.stock_quantity) }}
                                    </dd>
                                </div>
                                <div class="catalog-brand-product-price">
                                    <dt>{{ labels.brand_card_price }}</dt>
                                    <dd dir="ltr">
                                        <img :src="riyalSymbol" width="12" height="13" :alt="labels.saudi_riyal">
                                        <bdi>{{ price(product.price) }}</bdi>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </a>
                </li>
            </ul>
            <nav v-if="total > 0 && !failure" class="catalog-brand-products-pagination" :aria-label="labels.brand_related_products">
                <button type="button" class="btn btn-light" :aria-label="labels.previous" :disabled="loading || page === 1" @click="load(page - 1)">
                    <span aria-hidden="true" class="catalog-brand-products-chevron">‹</span>
                </button>
                <span>{{ labels.brand_product_page.replace(':page', number(page)).replace(':last', number(lastPage)) }}</span>
                <button type="button" class="btn btn-light" :aria-label="labels.next" :disabled="loading || page === lastPage" @click="load(page + 1)">
                    <span aria-hidden="true" class="catalog-brand-products-chevron">›</span>
                </button>
            </nav>
        </section>
    `,
};
