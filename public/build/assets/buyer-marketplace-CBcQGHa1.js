import{O as p}from"./OrderAmount-B5ljwQJN.js";import{O as b}from"./OrderIcon-D5NFyBJY.js";import{P as v}from"./ProductThumb-cU52atuM.js";import{a as o,w as l,b as n}from"./runtime-dom.esm-bundler-CR9juz1X.js";const f={props:["value","minimum","maximum","disabled","labels","name","live"],emits:["update"],template:`
        <div class="bm-quantity">
            <button type="button" :aria-label="labels.decrease" :disabled="disabled || Number(value) <= minimum"
                @click="$emit('update', Math.max(minimum, Number(value) - 1))">−</button>
            <input type="number" inputmode="numeric" :min="minimum" :max="maximum" step="1" :value="value" :disabled="disabled"
                :aria-label="labels.quantity + ' ' + name" @input="live && $emit('update', $event.target.value)"
                @change="!live && $emit('update', $event.target.value)">
            <button type="button" :aria-label="labels.increase" :disabled="disabled || Number(value) >= maximum"
                @click="$emit('update', Math.min(maximum, Math.max(minimum, Number(value) + 1)))">+</button>
        </div>
    `},k={components:{OrderAmount:p},props:["product","labels","amountProps","number"],template:`
        <div class="bm-price-values">
            <order-amount :amount="product.price" v-bind="amountProps" />
            <del v-if="product.promotion && product.basePrice > product.price"><order-amount :amount="product.basePrice" v-bind="amountProps" /></del>
            <small v-if="product.promotion && product.basePrice > product.price">
                {{ labels.savings }} <order-amount :amount="product.basePrice - product.price" v-bind="amountProps" />
            </small>
            <span v-if="product.promotion?.offers?.some(offer => offer.badge)" class="bm-promotion-badge">{{ labels.promotion_badge }}</span>
            <small v-else-if="product.promotionHint" :title="product.promotionHint.name">{{ labels.promotion_quantity.replace('{count}', number(product.promotionHint.quantity)) }}</small>
        </div>`},P={components:{MarketplacePromotionPrice:k,OrderIcon:b,ProductThumb:v,MarketplaceQuantity:f},props:["product","labels","amountProps","inCart","busy","adding","added","number","detail","fallbackArt","preview"],emits:["quick","add"],setup(t,{emit:s}){const i=n(()=>Math.max(1,t.product.minimum-t.inCart)),u=n(()=>t.product.maximum-t.inCart),e=o(i.value),r=o("");l(i,a=>{Number(e.value)<a&&(e.value=a)}),l(u,a=>{a>=i.value&&Number(e.value)>a&&(e.value=a)});function d(a){e.value=a;const m=Number(a);r.value=Number.isSafeInteger(m)&&m>=i.value&&m<=u.value?"":t.labels.invalid_quantity}function c(a){d(e.value),!r.value&&!t.busy&&s("add",t.product,Number(e.value),a.currentTarget)}return{minimum:i,maximum:u,quantity:e,error:r,setQuantity:d,add:c}},template:`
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
    `};export{f as M,k as a,P as b};
