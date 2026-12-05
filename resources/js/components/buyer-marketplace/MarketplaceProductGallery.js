import { computed, ref } from 'vue';
import OrderIcon from '../orders/OrderIcon.js';
import MarketplaceDetailIcon from './MarketplaceDetailIcon.js';

export default {
    components: { OrderIcon, MarketplaceDetailIcon },
    props: ['product', 'labels', 'fallbackArt', 'number'],
    setup(props) {
        const failed = ref(new Set());
        const images = computed(() => props.product.gallery.filter(url => !failed.value.has(url)));
        const selected = ref(props.product.gallery[0]);
        const active = computed(() => images.value.includes(selected.value) ? selected.value : images.value[0]);
        const preview = ref(null);
        const zoomed = ref(false);
        const opened = ref(false);

        function select(url) {
            selected.value = url;
            zoomed.value = false;
        }

        function step(direction) {
            const index = images.value.indexOf(active.value);
            const next = (index + direction + images.value.length) % images.value.length;
            select(images.value[next]);
        }

        function show() {
            zoomed.value = false;
            preview.value.showModal();
            opened.value = true;
        }

        function remove(url) {
            if (!url) return;
            failed.value.add(url);
            if (!images.value.length && preview.value?.open) preview.value.close();
        }

        const failedThumbnails = ref(new Set());
        const thumbnail = url => (!failedThumbnails.value.has(url) && props.product.galleryThumbnails?.[url]) || url;
        function thumbnailError(url) {
            if (thumbnail(url) === url) {
                remove(url);
            } else {
                failedThumbnails.value.add(url);
            }
        }

        return { images, active, preview, zoomed, opened, show, select, step, remove, thumbnail, thumbnailError };
    },
    template: `
        <section class="bmp-gallery" :class="{ 'has-thumbnails': images.length }" :aria-label="labels.gallery">
            <div v-if="images.length" class="bmp-thumbnails">
                <button v-for="(url, index) in images" :key="url" type="button"
                    :aria-label="labels.image_number.replace('{number}', number(index + 1))"
                    :aria-pressed="active === url" @click="select(url)">
                    <img :src="thumbnail(url)" alt="" width="68" height="68" loading="lazy" @error="thumbnailError(url)">
                </button>
            </div>
            <div class="bmp-primary">
                <button v-if="active" class="bmp-primary-button" type="button" :aria-label="labels.preview_image"
                    aria-haspopup="dialog" @click="show">
                    <span class="boc-thumb bmp-image-content">
                        <img :key="active" :src="active" :alt="product.name" width="520" height="500"
                            fetchpriority="high" @error="remove(active)">
                    </span>
                </button>
                <span v-else class="boc-thumb bmp-image-content">
                    <span v-if="fallbackArt" class="bm-product-art" aria-hidden="true" v-html="fallbackArt"></span>
                    <order-icon v-else name="box" />
                </span>
                <button v-if="active" type="button" class="btn btn-light bmp-expand" :aria-label="labels.fullscreen"
                    :title="labels.fullscreen" aria-haspopup="dialog" @click="show"><marketplace-detail-icon name="expand" /></button>
            </div>
            <dialog ref="preview" class="bm-dialog bmp-preview" :aria-label="labels.fullscreen"
                @close="opened = false" @click.self="preview.close()" @keydown.left.prevent="step(-1)" @keydown.right.prevent="step(1)">
                <section>
                    <header class="bm-dialog-head">
                        <h2><bdi>{{ product.name }}</bdi></h2>
                        <button type="button" class="icon-button" :aria-label="labels.close" @click="preview.close()"><order-icon name="close" /></button>
                    </header>
                    <div v-if="active" class="bmp-preview-image" :class="{ 'is-zoomed': zoomed }">
                        <img v-if="opened" :src="active" :alt="product.name" @error="remove(active)">
                    </div>
                    <footer>
                        <button v-if="images.length > 1" type="button" class="btn btn-light" @click="step(-1)">{{ labels.previous_image }}</button>
                        <button type="button" class="btn btn-light" @click="zoomed = !zoomed">{{ zoomed ? labels.zoom_out : labels.zoom_in }}</button>
                        <button v-if="images.length > 1" type="button" class="btn btn-light" @click="step(1)">{{ labels.next_image }}</button>
                    </footer>
                </section>
            </dialog>
        </section>
    `,
};
