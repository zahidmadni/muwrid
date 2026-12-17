import{O as b}from"./OrderAmount-B5ljwQJN.js";import{O as c}from"./OrderIcon-CPVEZr7w.js";import{w as o,a as l,b as s}from"./runtime-dom.esm-bundler-CR9juz1X.js";const v={props:["image"],components:{OrderIcon:c},setup(e){const u=l(!1);return o(()=>e.image,()=>{u.value=!1}),{failed:u}},template:`
        <span class="boc-thumb">
            <img v-if="image && !failed" :src="image" width="44" height="44" loading="lazy" alt="" @error="failed = true">
            <slot v-else><order-icon name="box" /></slot>
        </span>
    `},f={props:["value","minimum","maximum","disabled","labels","name","live"],emits:["update"],template:`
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
        </div>`},x={components:{MarketplacePromotionPrice:k,OrderIcon:c,ProductThumb:v,MarketplaceQuantity:f},props:["product","labels","amountProps","inCart","busy","adding","added","number","detail","fallbackArt","preview"],emits:["quick","add"],setup(e,{emit:u}){const i=s(()=>Math.max(1,e.product.minimum-e.inCart)),r=s(()=>e.product.maximum-e.inCart),t=l(i.value),m=l("");o(i,a=>{Number(t.value)<a&&(t.value=a)}),o(r,a=>{a>=i.value&&Number(t.value)>a&&(t.value=a)});function n(a){t.value=a;const d=Number(a);m.value=Number.isSafeInteger(d)&&d>=i.value&&d<=r.value?"":e.labels.invalid_quantity}function p(a){n(t.value),!m.value&&!e.busy&&u("add",e.product,Number(t.value),a.currentTarget)}return{minimum:i,maximum:r,quantity:t,error:m,setQuantity:n,add:p}},template:`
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
                <div v-if="product.add" class="bm-buy">
                    <template v-if="maximum >= minimum">
                        <marketplace-quantity :labels="labels" :name="product.name" :value="quantity" :minimum="minimum" :maximum="maximum"
                            :disabled="busy" @update="setQuantity" />
                        <button class="btn btn-primary bm-add-button" :class="{ 'is-added': added }" type="button"
                            :disabled="busy" :aria-busy="adding" @click="add">
                            <span v-if="adding" class="bm-add-spinner" aria-hidden="true"></span>
                            <order-icon v-else-if="added" name="check" />
                            {{ adding ? labels.adding : added ? labels.added : labels.add }}
                        </button>
                    </template>
                    <p v-else>{{ labels.max_cart }}</p>
                </div>
                <p v-if="error && maximum >= minimum" class="bm-product-error" role="alert">{{ error }}</p>
            </div>
        </article>
    `};export{f as M,v as P,k as a,x as b};
