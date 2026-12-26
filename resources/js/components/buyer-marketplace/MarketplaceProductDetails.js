import { computed, ref, watch } from 'vue';
import OrderAmount from '../buyer-order-details/OrderAmount.js';
import OrderIcon from '../orders/OrderIcon.js';
import MarketplaceDetailIcon from './MarketplaceDetailIcon.js';
import MarketplaceProductGallery from './MarketplaceProductGallery.js';
import MarketplacePromotionPrice from './MarketplacePromotionPrice.js';
import MarketplaceQuantity from './MarketplaceQuantity.js';
import MyListButton from './MyListButton.js';
import { showToast } from './toast.js';
import { requestCatalog, requestError } from '../catalog/api.js';

export default {
    components: { MarketplacePromotionPrice, OrderAmount, OrderIcon, MarketplaceDetailIcon, MarketplaceProductGallery, MarketplaceQuantity, MyListButton },
    props: ['product', 'labels', 'amountProps', 'number', 'locale', 'inCart', 'busy', 'adding', 'added', 'fallbackArt', 'csrf', 'catalogUrl', 'error', 'notice', 'myList'],
    emits: ['add', 'list'],
    setup(props, { emit }) {
        const { product, labels } = props;
        const pack = ref('each');
        const packSize = computed(() => product.packs[pack.value]);
        const min = computed(() => Math.max(1, Math.ceil((product.minimum - props.inCart) / packSize.value)));
        const max = computed(() => Math.floor((product.maximum - props.inCart) / packSize.value));
        const quantity = ref(max.value < min.value ? min.value : Math.min(max.value, product.minimum));
        const units = computed(() => Number(quantity.value) * packSize.value);
        const eachLabel = product.bottlesPerBox
            ? labels.each_box_of_bottles.replace('{count}', props.number(product.bottlesPerBox))
            : product.unit || labels.each;
        const orderedBoxes = computed(() => (units.value === 1 ? labels.one_box : labels.boxes)
            .replace('{count}', props.number(units.value)));
        const orderedBottles = computed(() => labels.bottles.replace('{count}', props.number(units.value * product.bottlesPerBox)));
        const valid = computed(() => Number.isSafeInteger(Number(quantity.value)) && Number(quantity.value) >= min.value && Number(quantity.value) <= max.value);
        const offerQuote = ref(null);
        watch([units, valid], ([count, available], _, cleanup) => {
            offerQuote.value = null;
            if (!available || !product.promotionQuoteUrl) return;
            const request = new AbortController();
            const timer = setTimeout(async () => {
                try {
                    const quote = await requestCatalog(product.promotionQuoteUrl, {
                        method: 'POST', csrfToken: props.csrf, signal: request.signal,
                        body: { lines: [{ id: product.id, quantity: count }] },
                    });
                    if (!request.signal.aborted && Number.isInteger(quote.lines[0]?.total)) offerQuote.value = quote;
                } catch {
                    // The cart independently validates eligibility and prices.
                }
            }, 180);
            cleanup(() => { clearTimeout(timer); request.abort(); });
        }, { immediate: true });
        const displayProduct = computed(() => ({ ...product, ...(offerQuote.value?.lines[0]?.product ?? {}) }));
        const subtotal = computed(() => valid.value
            ? (offerQuote.value?.totals.subtotal ?? (units.value === product.minimum && product.promotion
                ? product.promotion.net : (product.basePrice ?? product.price) * units.value))
            : 0);
        const vat = computed(() => Math.floor(subtotal.value / 10000) * product.vat
            + Math.floor((subtotal.value % 10000 * product.vat + 5000) / 10000));
        const total = computed(() => subtotal.value + vat.value);
        const percent = new Intl.NumberFormat(props.locale, { style: 'percent', maximumFractionDigits: 2 });
        const rate = percent.format(product.vat / 10000);
        const detailsTabs = [
            product.description && { id: 'description', label: labels.description },
            { id: 'specifications', label: labels.specifications },
            { id: 'packaging', label: labels.packaging },
            product.supplier && { id: 'supplier', label: labels.supplier_info },
        ].filter(Boolean);
        const selectedTab = ref(detailsTabs[0].id);
        const tabList = ref(null);
        const share = ref(null);
        const shareInput = ref(null);
        const shareNotice = ref('');
        const wishlisted = ref(product.wishlisted);
        const wishlistBusy = ref(false);
        const wishlistStatus = ref('');
        const wishlistError = ref('');
        const specs = [
            [labels.sku, product.sku], [labels.brand, product.brand], [labels.barcode, product.barcode],
            [labels.category, product.subcategory || product.category],
            [labels.weight, Number(product.weight) > 0 ? props.number(Number(product.weight)) + ' ' + labels.kg : null],
            ...Object.entries(product.dimensions).map(([key, value]) => [
                labels[key], Number(value) > 0 ? props.number(Number(value)) + ' ' + labels.cm : null,
            ]),
        ].filter(([, value]) => value);
        const packaging = [
            [labels.each, product.bottlesPerBox ? labels.box_of_bottles.replace('{count}', props.number(product.bottlesPerBox)) : product.unit],
            [labels.pack, product.pack ? props.number(product.pack) : null],
            [labels.minimum_quantity, props.number(product.minimum)],
        ].filter(([, value]) => value);
        const highlights = [
            product.pack && { icon: 'pack', label: labels.pack, value: props.number(product.pack) },
            product.unit && { icon: 'unit', label: labels.each, value: product.unit },
            { icon: 'barcode', label: labels.minimum, value: props.number(product.minimum) },
            { icon: 'truck', label: labels.availability, value: product.inStock ? labels.in_stock : labels.available },
        ].filter(Boolean);
        const productFacts = [
            product.brand && { label: labels.brand, value: product.brand, icon: 'bookmark' },
            product.unit && { label: labels.each, value: product.unit, icon: 'box' },
            product.pack && { label: labels.pack, value: props.number(product.pack), icon: 'document' },
            Number(product.weight) > 0 && { label: labels.weight, value: props.number(Number(product.weight)) + ' ' + labels.kg, icon: 'check' },
        ].filter(Boolean);
        const quoteMessage = computed(() => labels.company_quote.replace('{product}', product.name).replace('{sku}', product.sku));

        watch([min, max], ([minimum, maximum]) => {
            if (minimum <= maximum) quantity.value = Math.min(maximum, Math.max(minimum, Number(quantity.value) || minimum));
        });

        function selectPack(next) {
            const currentUnits = units.value || product.minimum;
            pack.value = next;
            quantity.value = Math.max(min.value, Math.min(max.value, Math.ceil(currentUnits / packSize.value)));
        }

        function add(event) {
            if (!valid.value || props.busy) return;
            emit('add', product, {
                quantity: Number(quantity.value), pack: pack.value, pack_size: packSize.value,
                unit_price: product.basePrice ?? product.price, vat_rate: product.vat,
            }, event.currentTarget);
        }

        function selectTab(event) {
            const rtl = document.documentElement.dir === 'rtl';
            const index = detailsTabs.findIndex(tab => tab.id === selectedTab.value);
            const last = detailsTabs.length - 1;
            const offsets = { ArrowLeft: rtl ? 1 : -1, ArrowRight: rtl ? -1 : 1 };
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? last
                : (index + offsets[event.key] + detailsTabs.length) % detailsTabs.length;
            if (!Number.isInteger(next)) return;
            event.preventDefault();
            selectedTab.value = detailsTabs[next].id;
            tabList.value.querySelectorAll('button')[next].focus();
        }

        async function openShare() {
            if (typeof navigator.share === 'function') {
                try {
                    await navigator.share({ title: product.name, url: product.url });
                    return;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                }
            }
            shareNotice.value = '';
            share.value.showModal();
        }

        async function copyLink() {
            try {
                await navigator.clipboard.writeText(product.url);
                shareNotice.value = labels.link_copied;
            } catch {
                shareInput.value.focus();
                shareInput.value.select();
                shareNotice.value = labels.link_selected;
            }
        }

        async function toggleWishlist() {
            if (wishlistBusy.value) return;
            wishlistBusy.value = true;
            wishlistError.value = '';
            wishlistStatus.value = '';
            try {
                const result = await requestCatalog(product.wishlistUrl, {
                    method: 'PUT', body: { saved: !wishlisted.value }, csrfToken: props.csrf,
                });
                wishlisted.value = result.saved;
                wishlistStatus.value = result.saved ? labels.wishlist_saved : labels.wishlist_removed;
                showToast(wishlistStatus.value, { name: product.name, type: result.saved ? '' : 'removed' });
            } catch (error) {
                wishlistError.value = requestError(error, labels);
                showToast(wishlistError.value, { name: product.name, type: 'error' });
            } finally {
                wishlistBusy.value = false;
            }
        }

        return {
            displayProduct,
            pack, min, max, quantity, units, eachLabel, orderedBoxes, orderedBottles, valid, subtotal, vat, total, rate, detailsTabs, selectedTab,
            tabList, share, shareInput, shareNotice, specs, packaging, highlights, productFacts, quoteMessage,
            selectPack, add, selectTab, openShare, copyLink,
            wishlisted, wishlistBusy, wishlistStatus, wishlistError, toggleWishlist,
        };
    },
    template: `
        <div class="bmp-detail">
            <div class="bmp-hero">
                <marketplace-product-gallery :product="product" :labels="labels" :number="number" :fallback-art="fallbackArt" />
                <div class="bmp-summary">
                    <div class="bmp-heading">
                        <div>
                            <p v-if="product.category" class="bmp-category">{{ product.category }}<span v-if="product.subcategory"> / {{ product.subcategory }}</span></p>
                            <h1><bdi>{{ product.name }}</bdi></h1>
                        </div>
                        <div class="bmp-heading-actions">
                            <button v-if="product.wishlistUrl" type="button" class="btn btn-light bmp-share bmp-heart"
                                :aria-pressed="wishlisted" :disabled="wishlistBusy"
                                :aria-label="labels.wishlist_add" :title="wishlisted ? labels.wishlist_remove : labels.wishlist_add"
                                @click="toggleWishlist"><marketplace-detail-icon name="heart" /></button>
                            <button type="button" class="btn btn-light bmp-share" :aria-label="labels.share" :title="labels.share" @click="openShare">
                                <marketplace-detail-icon name="share" />
                            </button>
                        </div>
                    </div>
                    <p v-if="wishlistError" class="alert alert-error" role="alert">{{ wishlistError }}</p>
                    <p v-else-if="wishlistStatus" class="sr-only" role="status">{{ wishlistStatus }}</p>
                    <div class="bmp-meta">
                        <bdi v-if="product.brand">{{ product.brand }}</bdi>
                        <bdi>{{ product.sku }}</bdi>
                        <span class="bm-stock" :class="{ 'is-stock': product.inStock }">{{ product.inStock ? labels.in_stock : labels.available }}</span>
                    </div>
                    <div class="bmp-price"><marketplace-promotion-price :product="displayProduct" :labels="labels" :amount-props="amountProps" :number="number" /></div>
                    <dl class="bmp-highlights">
                        <div v-for="item in highlights" :key="item.label">
                            <marketplace-detail-icon :name="item.icon" />
                            <div><dt>{{ item.label }}</dt><dd>{{ item.value }}</dd></div>
                        </div>
                    </dl>

                    <div v-if="product.add" class="bmp-purchase">
                        <div class="bmp-controls">
                            <label>{{ labels.pack_type }}
                                <select :value="pack" :disabled="busy" @change="selectPack($event.target.value)">
                                    <option value="each">{{ eachLabel }}</option>
                                    <option v-if="product.packs.carton" value="carton">{{ labels.carton_size.replace('{count}', number(product.packs.carton)) }}</option>
                                </select>
                            </label>
                            <div v-if="valid" class="bmp-count">
                                <marketplace-detail-icon name="pack" />
                                <div><strong>{{ labels.order_quantity }}<template v-if="product.bottlesPerBox"> · {{ orderedBoxes }}</template></strong>
                                    <span>{{ product.bottlesPerBox ? '(' + orderedBottles + ')' : labels.order_units.replace('{count}', number(units)) }}</span>
                                </div>
                            </div>
                        </div>
                        <p v-if="max < min" class="bm-product-error" role="status">{{ labels.max_cart }}</p>
                        <p v-else-if="!valid" class="bm-product-error" role="alert">{{ labels.invalid_quantity }}</p>
                        <dl v-if="valid" class="bmp-totals" aria-live="polite">
                            <div><dt>{{ labels.subtotal_excluding_vat }}</dt><dd><order-amount :amount="subtotal" v-bind="amountProps" /></dd></div>
                            <div><dt>{{ labels.vat_rate.replace('{rate}', rate) }}</dt><dd><order-amount :amount="vat" v-bind="amountProps" /></dd></div>
                            <div class="bmp-grand"><dt>{{ labels.total_including_vat }}</dt><dd><order-amount :amount="total" v-bind="amountProps" /></dd></div>
                        </dl>
                    </div>
                    <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>
                    <p v-else-if="notice" class="sr-only" role="status">{{ notice.message }}</p>
                    <div class="bmp-actions">
                        <div v-if="product.add || myList" class="bmp-buy">
                            <div class="bmp-buy-row">
                                <marketplace-quantity v-if="product.add" :value="quantity" :minimum="min" :maximum="max"
                                    :disabled="busy || max < min" :labels="labels" :name="product.name" :live="true" @update="quantity = $event" />
                                <button v-if="product.add" class="btn btn-primary bm-add-button" :class="{ 'is-added': added }" type="button"
                                    :disabled="busy || !valid" :aria-busy="adding" @click="add">
                                    <span v-if="adding" class="bm-add-spinner" aria-hidden="true"></span>
                                    <order-icon v-else-if="added" name="check" />
                                    <marketplace-detail-icon v-else name="cart" />
                                    <span class="bm-add-label">{{ adding ? labels.adding : added ? labels.added : labels.add }}</span>
                                </button>
                                <my-list-button v-if="myList" class="bmp-outline-action" :product="product" :my-list="myList" @list="$emit('list', $event)" />
                            </div>
                        </div>
                        <a v-if="product.editUrl" class="btn btn-primary bmp-admin-edit" :href="product.editUrl">{{ labels.edit_product }}</a>
                        <form :action="product.quoteUrl" method="POST">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="purchase_list" :value="quoteMessage">
                            <button class="btn btn-light bmp-outline-action" type="submit"><marketplace-detail-icon name="quote" />{{ labels.company_price }}</button>
                        </form>
                        <a class="btn btn-light bmp-outline-action" :href="catalogUrl" :aria-label="labels.browse_marketplace_catalog">
                            <marketplace-detail-icon name="catalog" />{{ labels.catalog }}
                        </a>
                    </div>
                </div>
            </div>
            <section class="bmp-info panel">
                <div ref="tabList" class="bmp-tabs" role="tablist" :aria-label="labels.view_product" @keydown="selectTab">
                    <button v-for="tab in detailsTabs" :id="'bmp-tab-' + tab.id" :key="tab.id" role="tab" type="button"
                        :aria-controls="'bmp-panel-' + tab.id" :aria-selected="selectedTab === tab.id"
                        :tabindex="selectedTab === tab.id ? 0 : -1" @click="selectedTab = tab.id">{{ tab.label }}</button>
                </div>
                <div v-for="tab in detailsTabs" v-show="selectedTab === tab.id" :id="'bmp-panel-' + tab.id" :key="tab.id"
                    class="bmp-panel" role="tabpanel" :aria-labelledby="'bmp-tab-' + tab.id" tabindex="0">
                    <div v-if="tab.id === 'description'" class="bmp-description-panel" :class="{ 'has-facts': productFacts.length }">
                        <p class="bmp-description" dir="auto">{{ product.description }}</p>
                        <aside v-if="productFacts.length" class="bmp-facts" :aria-label="labels.product_facts">
                            <h2>{{ labels.product_facts }}</h2>
                            <dl>
                                <div v-for="fact in productFacts" :key="fact.label">
                                    <order-icon :name="fact.icon" />
                                    <dt>{{ fact.label }}</dt><dd><bdi>{{ fact.value }}</bdi></dd>
                                </div>
                            </dl>
                        </aside>
                    </div>
                    <p v-else-if="tab.id === 'supplier'" dir="auto">{{ product.supplier }}</p>
                    <dl v-else class="bmp-specs">
                        <div v-for="[key, value] in tab.id === 'specifications' ? specs : packaging" :key="key">
                            <dt>{{ key }}</dt><dd><bdi>{{ value }}</bdi></dd>
                        </div>
                    </dl>
                </div>
            </section>
            <dialog ref="share" class="bm-dialog bmp-share-dialog" :aria-label="labels.share" @click.self="share.close()">
                <section>
                    <header class="bm-dialog-head">
                        <h2>{{ labels.share }}</h2>
                        <button type="button" class="icon-button" :aria-label="labels.close" @click="share.close()"><order-icon name="close" /></button>
                    </header>
                    <div>
                        <label>{{ labels.share_link }}<input ref="shareInput" :value="product.url" readonly dir="ltr"></label>
                        <button type="button" class="btn btn-primary" @click="copyLink">{{ labels.copy_link }}</button>
                        <p v-if="shareNotice" role="status">{{ shareNotice }}</p>
                    </div>
                </section>
            </dialog>
        </div>
    `,
};
