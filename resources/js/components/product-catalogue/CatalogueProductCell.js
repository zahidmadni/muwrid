export default {
    props: ['product', 'column', 'copy', 'labels', 'image', 'money', 'quantity', 'date', 'lowStock'],
    emits: ['preview'],
    template: `
        <div v-if="column==='product'" class="cw-product-cell">
            <div class="cw-thumb">
                <img v-if="image" :src="image" alt="" loading="lazy" @error="$event.target.hidden=true">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
            </div>
            <button class="cw-text-button cw-product-name" type="button" @click="$emit('preview',product)" dir="auto">{{ product.label || product.sku }} <span aria-hidden="true">↗</span></button>
        </div>
        <div v-else-if="column==='identifiers'" class="cw-identifiers"><bdi>{{ product.sku }}</bdi><small v-if="product.barcode || product.vendor_sku" dir="ltr">{{ product.barcode || product.vendor_sku }}</small></div>
        <span v-else-if="column==='category'">{{ product.category_name || '—' }}<template v-if="product.subcategory_name"> › {{ product.subcategory_name }}</template></span>
        <span v-else-if="column==='vendor'" class="cw-vendor"><span v-if="product.vendor_name" aria-hidden="true">▣</span> {{ product.vendor_name || '—' }}</span>
        <span v-else-if="column==='brand'">{{ product.brand_name || '—' }}</span>
        <span v-else-if="column==='unit'">{{ product.unit_name || '—' }}</span>
        <strong v-else-if="column==='price'" class="cw-price"><bdi>{{ money(product.price) }}</bdi></strong>
        <span v-else-if="column==='cost'"><bdi>{{ money(product.vendor_cost) }}</bdi></span>
        <span v-else-if="column==='stock'" :class="['cw-tag', product.catalogue_stock===null ? '' : product.catalogue_stock===0 ? 'cw-rejected' : product.catalogue_stock<=lowStock ? 'cw-pending' : 'cw-approved']"
            :title="product.catalogue_stock===null ? copy.unknown_stock : product.catalogue_stock===0 ? copy.out : product.catalogue_stock<=lowStock ? copy.low : copy.in">
            {{ product.catalogue_stock===null ? '—' : quantity(product.catalogue_stock) }}
        </span>
        <span v-else-if="column==='type'">{{ product.variants?.length ? copy.variant_count.replace(':count',quantity(product.variants.length)) : copy.simple }}</span>
        <div v-else-if="column==='status'" class="cw-status-cell">
            <span :class="['cw-tag','cw-'+product.approval_status]"><span class="cw-dot" aria-hidden="true"></span>{{ labels.statuses[product.approval_status] }}</span>
            <small>{{ product.active ? copy.published : copy.unpublished }}<template v-if="product.operational_status!=='active'"> · {{ labels.statuses[product.operational_status] }}</template></small>
        </div>
        <time v-else-if="column==='updated'" :datetime="product.updated_at">{{ date(product.updated_at) }}</time>
    `,
};
