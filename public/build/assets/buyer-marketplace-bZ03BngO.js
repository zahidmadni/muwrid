import{O as b}from"./OrderAmount-B5ljwQJN.js";import{O as n}from"./OrderIcon-B_zOds8o.js";import{w as r,r as u,c as o}from"./runtime-dom.esm-bundler-VbUu4wz_.js";const v={props:["image"],components:{OrderIcon:n},setup(a){const i=u(!1);return r(()=>a.image,()=>{i.value=!1}),{failed:i}},template:`
        <span class="boc-thumb">
            <img v-if="image && !failed" :src="image" width="44" height="44" loading="lazy" alt="" @error="failed = true">
            <slot v-else><order-icon name="box" /></slot>
        </span>
    `},h={heart:"M20.8 8.8c0 3.9-5.2 7.4-8.8 10.5C8.4 16.2 3.2 12.7 3.2 8.8a4.5 4.5 0 0 1 8.8-1.6 4.5 4.5 0 0 1 8.8 1.6Z",share:"M8.5 10.5l7-4m-7 7 7 4M8.5 12a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm12-7a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm0 14a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z",quote:"M6 3h12a1 1 0 0 1 1 1v17l-3-2-4 2-4-2-3 2V4a1 1 0 0 1 1-1Zm6 3v8m3-7h-3.5a1.5 1.5 0 0 0 0 3h1a1.5 1.5 0 0 1 0 3H9",catalog:"M4 3h3v18H4zM10 3h4v18h-4zM17 3h3v18h-3zM4 16h3m3-9h4m3 9h3",cart:"M2 4h3l3 12h11m-12-4 13-1 2-6m-8-2v6m-3-3h6M10 20a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm9 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z",trash:"M3 6h18m-2 0-1 14H6L5 6m4 0V3h6v3m-5 4v6m4-6v6",lock:"M5 10h14v11H5zm3 0V7a4 4 0 1 1 8 0v3m-4 4v3",pack:"m12 3 9 5v9l-9 5-9-5V8Zm-9 5 9 5 9-5m-9 5v9m-5-16 9 5v3",unit:"m12 2 4 2v5l-4 2-4-2V4Zm-4 2 4 2 4-2m-4 2v5m-5-1 5 2.5v5L7 20l-5-2.5v-5Zm-5 2.5 5 2.5 5-2.5M7 15v5m10-10 5 2.5v5L17 20l-5-2.5v-5Zm-5 2.5 5 2.5 5-2.5M17 15v5",barcode:"M3 5v14m3-14v14m4-14v14m3-14v14m4-14v14m4-14v14",truck:"M2 5h12v12H2zm12 4h4l4 4v4h-3m-5 0h1m3-8v4h4M9 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm10 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z",expand:"M13 11l7-7m-6 0h6v6M11 13l-7 7m6 0H4v-6"},f={props:["name"],setup:()=>({paths:h}),template:'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path :d="paths[name]"/></svg>'},y={props:["value","minimum","maximum","disabled","labels","name","live"],emits:["update"],template:`
        <div class="bm-quantity">
            <button type="button" :aria-label="labels.decrease" :disabled="disabled || Number(value) <= minimum"
                @click="$emit('update', Math.max(minimum, Number(value) - 1))">−</button>
            <input type="number" inputmode="numeric" :min="minimum" :max="maximum" step="1" :value="value" :disabled="disabled"
                :aria-label="labels.quantity + ' ' + name" @input="live && $emit('update', $event.target.value)"
                @change="!live && $emit('update', $event.target.value)">
            <button type="button" :aria-label="labels.increase" :disabled="disabled || Number(value) >= maximum"
                @click="$emit('update', Math.min(maximum, Math.max(minimum, Number(value) + 1)))">+</button>
        </div>
    `},k={components:{OrderAmount:b},props:["product","labels","amountProps","number"],template:`
        <div class="bm-price-values">
            <order-amount :amount="product.price" v-bind="amountProps" />
            <del v-if="product.promotion && product.basePrice > product.price"><order-amount :amount="product.basePrice" v-bind="amountProps" /></del>
            <small v-if="product.promotion && product.basePrice > product.price">
                {{ labels.savings }} <order-amount :amount="product.basePrice - product.price" v-bind="amountProps" />
            </small>
            <span v-if="product.promotion?.offers?.some(offer => offer.badge)" class="bm-promotion-badge">{{ labels.promotion_badge }}</span>
            <small v-else-if="product.promotionHint" :title="product.promotionHint.name">{{ labels.promotion_quantity.replace('{count}', number(product.promotionHint.quantity)) }}</small>
        </div>`},g={components:{OrderIcon:n},props:["product","myList"],emits:["list"],setup(a){return{listed:o(()=>a.myList.ids.has(a.product.id))}},template:`
        <button type="button" class="btn btn-light" :class="{ 'is-listed': listed }" :aria-pressed="listed"
            :aria-label="myList.labels.add + ' ' + product.name" :title="listed ? myList.labels.remove : myList.labels.add"
            :disabled="myList.busy.has(product.id)" @click="$emit('list', product)">
            <order-icon :name="listed ? 'check' : 'bookmark'" /><span>{{ listed ? myList.labels.listed : myList.labels.add }}</span>
        </button>
    `};function M(a,i){const m=o(()=>Math.max(1,a.product.minimum-a.inCart)),s=o(()=>a.product.maximum-a.inCart),e=u(m.value),l=u("");r(m,t=>{Number(e.value)<t&&(e.value=t)}),r(s,t=>{t>=m.value&&Number(e.value)>t&&(e.value=t)});function c(t){e.value=t;const d=Number(t);l.value=Number.isSafeInteger(d)&&d>=m.value&&d<=s.value?"":a.labels.invalid_quantity}function p(t){c(e.value),!l.value&&!a.busy&&i("add",a.product,Number(e.value),t.currentTarget)}return{minimum:m,maximum:s,quantity:e,error:l,setQuantity:c,add:p}}const q={components:{MarketplacePromotionPrice:k,OrderIcon:n,ProductThumb:v,MarketplaceDetailIcon:f,MarketplaceQuantity:y,MyListButton:g},props:["product","labels","amountProps","inCart","busy","adding","added","number","detail","fallbackArt","preview","myList"],emits:["quick","add","list"],setup:(a,{emit:i})=>M(a,i),template:`
        <article class="bm-product" :class="{ 'bm-product-detail': detail }">
            <div class="bm-product-media">
                <component :is="detail || preview ? 'div' : 'a'" class="bm-product-image"
                    :href="detail || preview ? undefined : product.url" :aria-label="detail || preview ? undefined : labels.view_product + ' ' + product.name">
                    <product-thumb v-if="fallbackArt" :image="product.image">
                        <span class="bm-product-art" aria-hidden="true" v-html="fallbackArt"></span>
                    </product-thumb>
                    <product-thumb v-else :image="product.image" />
                </component>
                <span class="bm-stock" :class="{ 'is-stock': product.inStock }">{{ product.inStock ? labels.in_stock : labels.available }}</span>
                <button v-if="!detail" :disabled="preview" class="bm-quick" type="button" :aria-label="labels.quick + ' ' + product.name"
                    @click="$emit('quick', product)">{{ labels.quick }}</button>
            </div>
            <div class="bm-product-content">
                <span class="bm-product-brand" v-if="product.brand || product.supplier">{{ product.brand || product.supplier }}</span>
                <h3 :title="product.name"><bdi>{{ product.name }}</bdi></h3>
                <span class="bm-sku" :title="labels.sku"><bdi>{{ product.sku }}</bdi></span>
                <p v-if="detail && product.description" class="bm-description" dir="auto">{{ product.description }}</p>
                <div class="bm-product-price">
                    <marketplace-promotion-price :product="product" :labels="labels" :amount-props="amountProps" :number="number" />
                </div>
                <p class="bm-product-pack">
                    <span v-if="product.minimum > 1">{{ labels.minimum }} {{ number(product.minimum) }}</span>
                    <span v-if="product.pack">{{ labels.pack }} {{ number(product.pack) }}</span>
                    <span v-else-if="product.unit">{{ product.unit }}</span>
                </p>
                <div v-if="product.add || myList" class="bm-buy" :class="{ 'has-list': myList }">
                    <template v-if="product.add && maximum >= minimum">
                        <marketplace-quantity :labels="labels" :name="product.name" :value="quantity" :minimum="minimum" :maximum="maximum"
                            :disabled="busy" @update="setQuantity" />
                        <button class="btn btn-primary bm-add-button" :class="{ 'is-added': added }" type="button"
                            :disabled="busy" :aria-busy="adding" :title="myList ? labels.add : undefined" @click="add">
                            <span v-if="adding" class="bm-add-spinner" aria-hidden="true"></span>
                            <order-icon v-else-if="added" name="check" />
                            <marketplace-detail-icon v-else-if="myList" class="bm-add-icon" name="cart" />
                            <span class="bm-add-label">{{ adding ? labels.adding : added ? labels.added : labels.add }}</span>
                        </button>
                    </template>
                    <p v-else-if="product.add">{{ labels.max_cart }}</p>
                    <my-list-button v-if="myList" class="bm-list-button" :product="product" :my-list="myList" @list="$emit('list', $event)" />
                </div>
                <p v-if="error && product.add && maximum >= minimum" class="bm-product-error" role="alert">{{ error }}</p>
            </div>
        </article>
    `};export{y as M,v as P,f as a,g as b,k as c,q as d,M as u};
