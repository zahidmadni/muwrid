import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import OrderIcon from '../orders/OrderIcon.js';
import { catalogUrl, requestCatalog, requestError } from '../catalog/api.js';
import MarketplaceCart from './MarketplaceCart.js';
import MarketplaceFilterChips from './MarketplaceFilterChips.js';
import MarketplaceFilters from './MarketplaceFilters.js';
import MarketplaceProduct from './MarketplaceProduct.js';
import MarketplaceProductDetails from './MarketplaceProductDetails.js';
import MyListPage from './MyListPage.js';
import { showToast } from './toast.js';
import './marketplace-product-details.css';

const defaults = {
    q: '', category: '', category_id: '', brand: '', source: '', availability: '',
    min: '', max: '', collection: '', sort: 'recommended',
};

export default {
    components: { OrderIcon, MarketplaceCart, MarketplaceFilterChips, MarketplaceFilters, MarketplaceProduct, MarketplaceProductDetails, MyListPage },
    props: { config: { type: Object, required: true } },
    setup({ config }) {
        const { labels } = config;
        const isListing = !config.product && !config.listPage;
        const results = ref(null);
        const listing = ref(config.initial);
        const filters = ref({ ...defaults, ...config.initial?.filters });
        const search = ref(filters.value.q);
        const layout = ref('grid');
        const loading = ref(false);
        const listingError = ref('');
        const cart = ref(config.cart);
        const cartPanel = ref(null);
        const cartBusy = ref(false);
        const cartNotice = ref('');
        const addingProduct = ref(null);
        const addedProduct = ref(null);
        const cartError = ref('');
        const notice = ref('');
        const listIds = ref(new Set(config.myList?.ids));
        const listBusy = ref(new Set());
        const myList = computed(() => config.myList && { labels: config.myList.labels, ids: listIds.value, busy: listBusy.value });
        const quickDialog = ref(null);
        const quickProduct = ref(null);
        let searchTimer;
        let listingRequest;
        let headerCart;
        let addedTimer;

        const numbers = new Intl.NumberFormat(config.locale);
        const currency = new Intl.NumberFormat(config.locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const amountProps = { format: cents => currency.format(cents / 100), symbol: config.currency, label: labels.currency };
        const collections = [
            { id: '', label: labels.all }, { id: 'new', label: labels.new_arrivals }, { id: 'best', label: labels.best_sellers },
        ];
        const sorts = ['recommended', 'name', 'price_low', 'price_high', 'newest'];
        const collectionTitle = computed(() => collections.find(item => item.id === filters.value.collection)?.label ?? labels.all);
        const cartQuantities = computed(() => new Map((cart.value?.lines ?? []).map(line => [line.id, line.quantity])));
        const hasCriteria = computed(() => Object.keys(defaults).some(key =>
            key !== 'collection' && key !== 'sort' && filters.value[key] !== ''
        ));

        function readFilters(params) {
            return Object.fromEntries(Object.keys(defaults).map(key => [key, params.get(key) ?? defaults[key]]));
        }

        async function load(nextFilters, page = 1, historyMode = 'push') {
            clearTimeout(searchTimer);
            listingRequest?.abort();
            const active = new AbortController();
            listingRequest = active;
            filters.value = { ...nextFilters };
            loading.value = true;
            listingError.value = '';
            const url = catalogUrl(config.url, { ...nextFilters, sort: nextFilters.sort === 'recommended' ? '' : nextFilters.sort, page: page > 1 ? page : '' });

            try {
                const response = await requestCatalog(url, { signal: active.signal });
                if (active.signal.aborted) return;
                listing.value = response;
                filters.value = { ...response.filters };
                const pageUrl = new URL(url);
                pageUrl.searchParams.delete('collection');
                if (historyMode && pageUrl.href !== location.href) {
                    history[historyMode === 'replace' ? 'replaceState' : 'pushState'](null, '', pageUrl);
                }
            } catch (error) {
                if (error.name !== 'AbortError') listingError.value = requestError(error, labels);
            } finally {
                if (listingRequest === active) loading.value = false;
            }
        }

        function apply(changes, page = 1) {
            load({ ...filters.value, q: search.value.trim(), ...changes }, page);
        }

        function scheduleSearch() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => load({ ...filters.value, q: search.value.trim() }, 1, 'replace'), 300);
        }

        function clear() {
            search.value = '';
            load({ ...defaults, collection: filters.value.collection, sort: filters.value.sort });
        }

        function clearFilters() {
            const { q, collection, sort } = filters.value;
            load({ ...defaults, q, collection, sort });
        }

        function showCollection(collection) {
            apply({ collection, sort: 'recommended' });
        }

        function showPage(page) {
            apply({}, page);
            results.value?.scrollIntoView({ block: 'start' });
        }

        function goBack() {
            const url = new URL(location.href);
            const previous = readFilters(url.searchParams);
            previous.collection = url.searchParams.get('collection') ?? filters.value.collection;
            search.value = previous.q;
            load(previous, Number(url.searchParams.get('page') || 1), null);
        }

        async function quickView(product) {
            cartError.value = '';
            quickProduct.value = product;
            await nextTick();
            quickDialog.value.showModal();
        }

        function updateHeaderCount() {
            if (!headerCart || !cart.value) return;
            const badge = headerCart.querySelector('.cart-count');
            const count = cart.value.count;
            if (!count) {
                badge?.remove();
                return;
            }
            const target = badge ?? Object.assign(document.createElement('span'), { className: 'cart-count' });
            target.textContent = numbers.format(count);
            if (!badge) headerCart.append(target);
        }

        function showCartFromHeader(event) {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            cartPanel.value?.open();
        }

        async function writeCart(url, method, quantity, message) {
            if (cartBusy.value) return false;
            cartBusy.value = true;
            cartError.value = '';
            try {
                const body = method === 'GET' ? undefined : typeof quantity === 'object' ? quantity : { quantity };
                cart.value = await requestCatalog(url, { method, body, csrfToken: config.csrf });
                if (message) notice.value = { message, id: Date.now() };
                updateHeaderCount();
                return true;
            } catch (failure) {
                cartError.value = requestError(failure, labels);
                return false;
            } finally {
                cartBusy.value = false;
            }
        }

        function animateAdd(thumbnail) {
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const market = document.querySelector('.buyer-marketplace');
            const onScreen = rect => rect.top >= 0 && rect.bottom <= window.innerHeight;
            const target = headerCart;
            const destination = target?.getBoundingClientRect();
            target?.animate([
                { transform: 'scale(1)' }, { transform: 'scale(1.12)' }, { transform: 'scale(1)' },
            ], { duration: 430, delay: thumbnail && destination && onScreen(destination) ? 340 : 0 });

            if (!thumbnail || !destination || !onScreen(destination) || !market) return;
            const { element, rect } = thumbnail;
            const flight = document.createElement('span');
            flight.className = 'bm-cart-flight';
            flight.setAttribute('aria-hidden', 'true');
            flight.style.left = rect.left + rect.width / 2 + 'px';
            flight.style.top = rect.top + rect.height / 2 + 'px';
            flight.append(element);
            market.append(flight);
            const x = destination.left + destination.width / 2 - rect.left - rect.width / 2;
            const y = destination.top + destination.height / 2 - rect.top - rect.height / 2;
            const animation = flight.animate([
                { transform: 'translate(-50%, -50%) scale(1)', opacity: 1 },
                { transform: `translate(calc(-50% + ${x * .55}px), calc(-50% + ${y * .55 - 38}px)) scale(.72)` },
                { transform: `translate(calc(-50% + ${x}px), calc(-50% + ${y}px)) scale(.24)`, opacity: 0 },
            ], { duration: 470, easing: 'cubic-bezier(.35,.05,.23,1)' });
            animation.finished.then(() => flight.remove(), () => flight.remove());
        }

        async function addProduct(product, quantity, button) {
            if (cartBusy.value) return;
            const media = button?.closest('.bm-product, .bmp-hero')?.querySelector('.boc-thumb');
            const thumbnail = media && !quickDialog.value?.open
                ? { element: media.cloneNode(true), rect: media.getBoundingClientRect() }
                : null;
            clearTimeout(addedTimer);
            addedProduct.value = null;
            addingProduct.value = product.id;
            const success = await writeCart(product.add, 'POST', quantity, labels.added);
            addingProduct.value = null;
            if (!success) return;
            addedProduct.value = product.id;
            animateAdd(thumbnail);
            addedTimer = setTimeout(() => { addedProduct.value = null; }, 1600);
        }

        function listToast(message, name, type) {
            showToast(message, { name, type, parent: quickDialog.value?.open ? quickDialog.value : document.body });
        }

        /** Adds the products to My List, or removes them from it. */
        async function saveList(products, listed) {
            const waiting = products.filter(product => !listBusy.value.has(product.id));
            if (!waiting.length) return;
            const ids = waiting.map(product => product.id);
            const name = waiting.length === 1 ? waiting[0].name : labels.results.replace('{count}', numbers.format(waiting.length));
            ids.forEach(id => listBusy.value.add(id));
            cartError.value = '';
            try {
                await requestCatalog(listed ? config.myList.url + '/' + ids[0] : config.myList.url, {
                    method: listed ? 'PUT' : 'DELETE', body: listed ? undefined : { ids }, csrfToken: config.csrf,
                });
                ids.forEach(id => listed ? listIds.value.add(id) : listIds.value.delete(id));
                listToast(listed ? config.myList.labels.added : config.myList.labels.removed, name, listed ? '' : 'removed');
            } catch (failure) {
                cartError.value = requestError(failure, labels);
                listToast(cartError.value, name, 'error');
            } finally {
                ids.forEach(id => listBusy.value.delete(id));
            }
        }

        function toggleList(product) {
            saveList([product], !listIds.value.has(product.id));
        }

        function refreshCart() {
            cartNotice.value = '';
            writeCart(config.cartUrl, 'GET');
        }

        async function updateCart(line, quantity) {
            const amount = Number(quantity);
            if (!Number.isSafeInteger(amount) || quantity === '' || (amount !== 0
                && (!line.product || amount < line.product.minimum || amount > line.product.maximum))) {
                cartError.value = labels.invalid_quantity;
                return;
            }
            cartNotice.value = '';
            if (await writeCart(line.update, 'PATCH', amount)) {
                cartNotice.value = amount ? labels.cart_updated : labels.cart_removed;
            }
        }

        async function removeCartItems(selection) {
            cartNotice.value = '';
            if (await writeCart(config.cartRemoveUrl, 'DELETE', selection)) {
                cartNotice.value = selection.clear ? labels.cart_cleared : labels.cart_selected_removed;
            }
        }

        onMounted(() => {
            const pageUrl = new URL(location.href);
            if (isListing && pageUrl.searchParams.has('collection')) {
                pageUrl.searchParams.delete('collection');
                history.replaceState(history.state, '', pageUrl);
            }
            if (isListing) window.addEventListener('popstate', goBack);
            if (config.canBuy) {
                headerCart = document.querySelector('.buyer-body .workspace-cart-link');
                headerCart?.addEventListener('click', showCartFromHeader);
                updateHeaderCount();
            }
        });
        onUnmounted(() => {
            window.removeEventListener('popstate', goBack);
            headerCart?.removeEventListener('click', showCartFromHeader);
            clearTimeout(searchTimer);
            clearTimeout(addedTimer);
            listingRequest?.abort();
        });

        return {
            labels, results, listing, filters,
            search, layout, loading, listingError, cart, cartPanel, cartBusy, cartNotice, addingProduct, addedProduct, cartError, notice, quickDialog, quickProduct,
            number: numbers.format, amountProps, collections, sorts, collectionTitle,
            cartQuantities, hasCriteria, apply, scheduleSearch, clear, clearFilters,
            showCollection, showPage, quickView, addProduct, refreshCart, updateCart, removeCartItems,
            myList, saveList, toggleList,
        };
    },
    template: `
        <div class="buyer-marketplace">
            <div v-if="config.product">
                <nav class="bmp-breadcrumb" :aria-label="labels.product_breadcrumb">
                    <a class="text-link bm-product-back" :href="config.url"><span aria-hidden="true">←</span>{{ labels.title }}</a>
                    <span v-if="config.product.category"><span class="bmp-breadcrumb-chevron" aria-hidden="true">›</span>{{ config.product.category }}</span>
                    <span v-if="config.product.subcategory"><span class="bmp-breadcrumb-chevron" aria-hidden="true">›</span>{{ config.product.subcategory }}</span>
                    <span aria-current="page"><span class="bmp-breadcrumb-chevron" aria-hidden="true">›</span><bdi>{{ config.product.name }}</bdi></span>
                </nav>
                <marketplace-product-details :product="config.product" :labels="labels" :amount-props="amountProps" :number="number"
                    :in-cart="cartQuantities.get(config.product.id) || 0" :fallback-art="config.art[config.product.illustration]"
                    :busy="cartBusy" :adding="addingProduct === config.product.id" :added="addedProduct === config.product.id"
                    :locale="config.locale" :csrf="config.csrf" :catalog-url="config.url"
                    :error="cartError" :notice="notice" :my-list="myList" @add="addProduct" @list="toggleList" />
                <section v-if="config.related?.length" class="bmp-related">
                    <h2>{{ config.relatedLabel }}</h2>
                    <div class="bm-product-grid">
                        <marketplace-product v-for="product in config.related" :key="product.id" :product="product" :labels="labels"
                            :amount-props="amountProps" :number="number" :fallback-art="config.art[product.illustration]"
                            :in-cart="cartQuantities.get(product.id) || 0" :busy="cartBusy"
                            :adding="addingProduct === product.id" :added="addedProduct === product.id" :my-list="myList" @quick="quickView" @add="addProduct" @list="toggleList" />
                    </div>
                </section>
            </div>
            <my-list-page v-else-if="config.listPage" :page="config.listPage" :my-list="myList" :labels="labels" :number="number"
                :money="amountProps.format" :locale="config.locale" :marketplace-url="config.url" :cart-quantities="cartQuantities"
                :busy="cartBusy" :adding-product="addingProduct" :added-product="addedProduct" :error="cartError"
                @add="addProduct" @remove="saveList(config.listPage.rows.filter(row => $event.includes(row.id)), false)" />
            <template v-else>
            <header class="bm-heading">
                <div><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
            </header>

            <nav class="bm-navigation" :aria-label="labels.title">
                <button v-for="collection in collections" :key="collection.id" type="button" :aria-pressed="filters.collection === collection.id"
                    @click="showCollection(collection.id)">{{ collection.label }}</button>
            </nav>

            <section ref="results" class="bm-results" :aria-label="collectionTitle">
                <div class="bm-toolbar">
                    <form class="bm-search" @submit.prevent="apply({})">
                        <order-icon name="search" />
                        <input v-model="search" type="search" :placeholder="labels.search" :aria-label="labels.search" maxlength="150" @input="scheduleSearch">
                        <button type="submit" class="sr-only">{{ labels.search_button }}</button>
                    </form>
                    <div class="bm-toolbar-actions">
                        <marketplace-filters :filters="filters" :options="config.filterOptions" :labels="labels" @apply="apply" />
                        <label class="bm-sort">{{ labels.sort }}
                            <select :value="filters.sort" @change="apply({ sort: $event.target.value })">
                                <option v-for="sort in sorts" :key="sort" :value="sort">{{ labels[sort] }}</option>
                            </select>
                        </label>
                        <div class="bm-layout-toggle">
                            <button class="icon-button" type="button" :title="labels.grid" :aria-label="labels.grid" :aria-pressed="layout === 'grid'" @click="layout = 'grid'">▦</button>
                            <button class="icon-button" type="button" :title="labels.list" :aria-label="labels.list" :aria-pressed="layout === 'list'" @click="layout = 'list'">☰</button>
                        </div>
                    </div>
                </div>

                <marketplace-filter-chips :filters="filters" :options="config.filterOptions" :labels="labels" :number="number"
                    @change="apply" @clear="clearFilters" />

                <p v-if="listingError" class="alert alert-error" role="alert">{{ listingError }}
                    <button type="button" class="text-link" @click="apply({})">{{ labels.retry }}</button>
                </p>
                <p v-if="cartError" class="alert alert-error" role="alert">{{ cartError }}</p>
                <div v-if="notice" class="bm-notice" role="status" :key="notice.id">
                    <order-icon name="check" />{{ notice.message }}
                    <button class="text-link" type="button" @click="cartPanel.open()">{{ labels.cart }}</button>
                    <button class="icon-button" type="button" :aria-label="labels.close" @click="notice = ''"><order-icon name="close" /></button>
                </div>

                <div class="bm-product-area">
                    <span class="sr-only" role="status">{{ loading ? labels.loading : labels.results.replace('{count}', number(listing.pagination.total)) }}</span>
                    <div class="bm-product-grid" :class="{ 'is-list': layout === 'list' }" :aria-busy="loading">
                        <template v-if="loading"><div v-for="index in 8" :key="index" class="bm-skeleton" aria-hidden="true"><i></i><i></i><i></i></div></template>
                        <marketplace-product v-else v-for="product in listing.products" :key="product.id" :product="product"
                            :labels="labels" :amount-props="amountProps" :number="number" :fallback-art="config.art[product.illustration]"
                            :in-cart="cartQuantities.get(product.id) || 0" :busy="cartBusy"
                            :adding="addingProduct === product.id" :added="addedProduct === product.id" :my-list="myList" @quick="quickView" @add="addProduct" @list="toggleList" />
                    </div>
                    <div v-if="!loading && !listing.products.length" class="bm-empty panel">
                        <order-icon name="search" />
                        <strong>{{ labels.empty }}</strong><p>{{ filters.collection === 'best' && !hasCriteria ? labels.no_best : labels.empty_hint }}</p>
                        <button v-if="hasCriteria" type="button" class="btn btn-light" @click="clear">{{ labels.clear }}</button>
                        <button v-else-if="filters.collection" type="button" class="btn btn-light" @click="showCollection('')">{{ labels.all }}</button>
                    </div>
                    <nav v-if="listing.pagination.last > 1" class="bm-pagination" :aria-label="labels.pagination">
                        <button type="button" class="btn btn-light" :aria-label="labels.previous"
                            :disabled="loading || listing.pagination.page <= 1" @click="showPage(listing.pagination.page - 1)"><span aria-hidden="true">‹</span></button>
                        <span aria-current="page">{{ number(listing.pagination.page) }} / {{ number(listing.pagination.last) }}</span>
                        <button type="button" class="btn btn-light" :aria-label="labels.next"
                            :disabled="loading || listing.pagination.page >= listing.pagination.last" @click="showPage(listing.pagination.page + 1)"><span aria-hidden="true">›</span></button>
                    </nav>
                </div>
            </section>
            </template>

            <dialog ref="quickDialog" class="bm-dialog bm-quick-dialog" :aria-label="labels.quick" @click.self="quickDialog.close()">
                <section v-if="quickProduct">
                    <header class="bm-dialog-head">
                        <h2>{{ labels.quick }}</h2>
                        <button type="button" class="icon-button" :aria-label="labels.close" @click="quickDialog.close()"><order-icon name="close" /></button>
                    </header>
                    <p v-if="cartError" class="alert alert-error" role="alert">{{ cartError }}</p>
                    <p v-else-if="notice" class="bm-quick-notice" role="status">{{ notice.message }}</p>
                    <marketplace-product :key="quickProduct.id" :product="quickProduct" :labels="labels" :amount-props="amountProps"
                        :number="number" :in-cart="cartQuantities.get(quickProduct.id) || 0" :fallback-art="config.art[quickProduct.illustration]"
                        :busy="cartBusy" :adding="addingProduct === quickProduct.id" :added="addedProduct === quickProduct.id" :detail="true" :my-list="myList" @add="addProduct" @list="toggleList" />
                </section>
            </dialog>

            <marketplace-cart v-if="config.canBuy" ref="cartPanel" :cart="cart" :labels="labels" :amount-props="amountProps"
                :number="number" :checkout="config.cartUrl" :marketplace-url="config.url" :busy="cartBusy" :error="cartError"
                :notice="cartNotice" @open="refreshCart" @update="updateCart" @remove-items="removeCartItems" />
        </div>
    `,
};
