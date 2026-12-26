import"./vue.esm-bundler-CeAhnq55.js";import{O as Z}from"./OrderIcon-CPVEZr7w.js";import{r as ce,a as oe,c as Me}from"./api-CVzQe9es.js";import{O as Pe}from"./OrderAmount-B5ljwQJN.js";import{M as ge,P as Te,a as ue,b as Ee,c as Ne,u as Oe,d as Ue}from"./buyer-marketplace-BDJBXqPq.js";import{w as de,r as i,n as pe,c as u,d as $e,f as ze,a as Ae}from"./runtime-dom.esm-bundler-VbUu4wz_.js";import{F as Ie}from"./FilterDrawer-ByT7Jft9.js";import{s as me}from"./toast-D1ExlHhU.js";import{C as je}from"./catalogue-workspace-CeACEf8E.js";const De={components:{OrderAmount:Pe,OrderIcon:Z,MarketplaceDetailIcon:ue,ProductThumb:Te,MarketplaceQuantity:ge},props:["cart","labels","amountProps","number","checkout","marketplaceUrl","busy","error","notice"],emits:["open","update","remove-items"],setup(t,{emit:p,expose:e}){const l=i(null),y=i(null),o=i(null),n=i(!1),m=i(new Set),h=u(()=>t.cart.lines.length>0&&m.value.size===t.cart.lines.length),k=u(()=>Object.keys(t.cart.errors).length>0),x=u(()=>h.value&&!k.value&&!t.busy&&!n.value);de(()=>t.cart.lines,(T,P)=>{const $=new Set(P.map(M=>M.id));m.value=new Set(T.filter(M=>m.value.has(M.id)||!$.has(M.id)).map(M=>M.id))});function s(){l.value.open||(n.value=!1,B(!0),l.value.showModal(),p("open"))}function g(){l.value.close()}function w(T){T.metaKey||T.ctrlKey||T.shiftKey||T.altKey||new URL(t.marketplaceUrl).pathname===location.pathname&&(T.preventDefault(),g())}function B(T){m.value=new Set(T?t.cart.lines.map(P=>P.id):[])}function d(T,P){P?m.value.add(T):m.value.delete(T)}async function v(){n.value=!0,await pe(),o.value?.focus()}async function N(){n.value=!1,await pe(),y.value?.focus()}function U(){t.busy||(n.value=!1,p("remove-items",{clear:!0}))}function F(){!t.busy&&m.value.size>0&&p("remove-items",{ids:[...m.value]})}return e({open:s}),{dialog:l,clearButton:y,cancelClearButton:o,confirmingClear:n,selected:m,allSelected:h,hasErrors:k,canCheckout:x,close:g,continueShopping:w,toggleAll:B,toggleItem:d,confirmClear:v,cancelClear:N,clearCart:U,removeSelected:F}},template:`
        <dialog ref="dialog" class="bm-dialog bm-cart" :aria-label="labels.cart" @click.self="close">
            <section class="bmc-shell">
                <header class="bmc-header">
                    <marketplace-detail-icon name="cart" />
                    <h2>{{ labels.cart }}</h2>
                    <span class="bmc-item-count" aria-live="polite">
                        {{ (cart.count === 1 ? labels.cart_single_item : labels.cart_items_count).replace('{count}', number(cart.count)) }}
                    </span>
                    <button class="btn btn-light bmc-close" type="button" :aria-label="labels.close" @click="close">
                        <order-icon name="close" />
                    </button>
                </header>

                <div class="bmc-market">
                    <marketplace-detail-icon name="truck" />
                    <span>{{ labels.cart_marketplace }}</span>
                    <a class="text-link" :href="marketplaceUrl" @click="continueShopping">
                        {{ labels.continue_shopping }} <span class="bmc-arrow" aria-hidden="true">→</span>
                    </a>
                </div>

                <div class="bm-cart-items" :aria-busy="busy">
                    <div v-if="error" class="alert alert-error bmc-error" role="alert">
                        <span>{{ error }}</span><button class="text-link" type="button" :disabled="busy" @click="$emit('open')">{{ labels.retry }}</button>
                    </div>
                    <p v-if="busy" class="sr-only" role="status">{{ labels.saving }}</p>
                    <p v-else-if="notice" class="sr-only" role="status">{{ notice }}</p>

                    <div v-if="busy && !cart.lines.length" aria-hidden="true" class="bmc-skeletons">
                        <div v-for="row in 2" :key="row" class="bmc-skeleton"><i></i><i></i></div>
                    </div>
                    <div v-else-if="!cart.lines.length" class="bm-empty bmc-empty">
                        <span><marketplace-detail-icon name="cart" /></span>
                        <strong>{{ labels.cart_empty }}</strong><p>{{ labels.cart_empty_hint }}</p>
                        <a class="btn btn-light" :href="marketplaceUrl" @click="continueShopping">{{ labels.continue_shopping }}</a>
                    </div>

                    <article v-for="line in cart.lines" :key="line.id" class="bm-cart-line" :class="{ 'bmc-unavailable': !line.product }">
                        <input type="checkbox" :checked="selected.has(line.id)" :disabled="busy || confirmingClear"
                            :aria-label="labels.cart_select_item.replace('{product}', line.product?.name || labels.cart_unavailable)"
                            @change="toggleItem(line.id, $event.target.checked)">
                        <product-thumb :image="line.product?.image" />
                        <div class="bmc-product">
                            <h3><bdi>{{ line.product?.name || labels.cart_unavailable }}</bdi></h3>
                            <p v-if="line.product" class="bmc-sku">{{ labels.sku }} <bdi>{{ line.product.sku }}</bdi></p>
                            <div v-if="line.product" class="bmc-tags">
                                <span>{{ line.product.unit || labels.each }}</span>
                                <span>{{ labels.cart_moq.replace('{count}', number(line.product.minimum)) }}</span>
                            </div>
                            <p v-if="cart.errors[line.id]" class="bm-product-error">{{ cart.errors[line.id] }}</p>
                        </div>
                        <div class="bm-cart-line-end">
                            <del v-if="line.promotion?.discount"><order-amount :amount="line.product.basePrice * line.quantity" v-bind="amountProps" /></del>
                            <order-amount v-if="line.product" :amount="line.total ?? line.product.price * line.quantity" v-bind="amountProps" />
                            <div class="bmc-item-actions">
                                <marketplace-quantity v-if="line.product" :key="line.id + ':' + (error || '')" :labels="labels"
                                    :name="line.product.name" :value="line.quantity" :minimum="line.product.minimum"
                                    :maximum="line.product.maximum" :disabled="busy || confirmingClear" @update="$emit('update', line, $event)" />
                                <button class="icon-button bmc-remove" type="button" :disabled="busy || confirmingClear"
                                    :aria-label="labels.remove + ' ' + (line.product?.name || labels.cart_unavailable)"
                                    :title="labels.remove" @click="$emit('update', line, 0)">
                                    <marketplace-detail-icon name="trash" />
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <footer v-if="cart.lines.length" class="bmc-footer">
                    <div class="bmc-selection">
                        <label>
                            <input type="checkbox" :checked="allSelected" :indeterminate.prop="selected.size > 0 && !allSelected"
                                :disabled="busy || confirmingClear" @change="toggleAll($event.target.checked)">
                            {{ labels.cart_select_all.replace('{count}', number(cart.lines.length)) }}
                        </label>
                        <div>
                            <button type="button" class="text-link bmc-remove-selected" :disabled="busy || confirmingClear || !selected.size"
                                @click="removeSelected"><marketplace-detail-icon name="trash" />{{ labels.cart_remove_selected }}</button>
                            <button ref="clearButton" type="button" class="text-link bmc-clear" :disabled="busy || confirmingClear"
                                @click="confirmClear"><order-icon name="refresh" />{{ labels.cart_clear }}</button>
                        </div>
                    </div>
                    <div v-if="confirmingClear" class="bmc-confirm" role="group" :aria-label="labels.cart_clear_confirm">
                        <strong>{{ labels.cart_clear_confirm }}</strong>
                        <div>
                            <button ref="cancelClearButton" class="btn btn-light btn-small" type="button" @click="cancelClear">{{ labels.cart_clear_cancel }}</button>
                            <button class="btn btn-danger btn-small" type="button" :disabled="busy" @click="clearCart">{{ labels.cart_clear }}</button>
                        </div>
                    </div>

                    <dl class="bmc-summary">
                        <div><dt>{{ labels.cart_subtotal.replace('{count}', number(cart.count)) }}</dt><dd><order-amount :amount="cart.totals.subtotal" v-bind="amountProps" /></dd></div>
                        <div><dt>{{ labels.vat }}</dt><dd><order-amount :amount="cart.totals.tax" v-bind="amountProps" /></dd></div>
                        <div class="bmc-total"><dt>{{ labels.total }}</dt><dd><order-amount :amount="cart.totals.total" v-bind="amountProps" /></dd></div>
                    </dl>
                    <p v-if="hasErrors" class="bm-product-error">{{ labels.cart_fix }}</p>
                    <p v-else-if="!allSelected" class="bmc-checkout-note">{{ labels.cart_checkout_selection }}</p>
                    <component :is="canCheckout ? 'a' : 'button'" class="btn btn-primary bmc-checkout"
                        :href="canCheckout ? checkout : undefined" :disabled="!canCheckout" :type="canCheckout ? undefined : 'button'">
                        <marketplace-detail-icon name="lock" />{{ labels.checkout }} <span class="bmc-arrow" aria-hidden="true">→</span>
                    </component>
                </footer>
            </section>
        </dialog>
    `},ne=[{key:"category_id",options:"categories",label:"category"},{key:"brand",options:"brands",label:"brand"}],ve=t=>String(t??"").split(",").filter(Boolean),Fe={components:{OrderIcon:Z},props:{filters:{type:Object,required:!0},options:{type:Object,required:!0},labels:{type:Object,required:!0},number:{type:Function,required:!0}},emits:["change","clear"],setup(t){return{chips:u(()=>{const{filters:e,options:l,labels:y,number:o}=t,n=ne.flatMap(m=>{const h=ve(e[m.key]);return h.map(k=>({key:m.key+k,label:l[m.options].find(x=>x.id===k)?.label??y[m.label],changes:{[m.key]:h.filter(x=>x!==k).join(",")}}))});if(e.category&&!e.category_id&&n.push({key:"category",label:e.category,changes:{category:""}}),e.source&&n.push({key:"source",label:e.source==="mawrid"?y.mawrid:y.supplier_catalog,changes:{source:""}}),e.min!==""||e.max!==""){const m=e.min===""?y.price_to:e.max===""?y.price_from:y.price_between;n.push({key:"price",changes:{min:"",max:""},label:m.replace("{min}",o(e.min)).replace("{max}",o(e.max))})}return e.availability&&n.push({key:"availability",label:y.in_stock,changes:{availability:""}}),n})}},template:`
        <div v-if="chips.length" class="bmf-chips">
            <button v-for="chip in chips" :key="chip.key" type="button" :aria-label="labels.remove_filter + ': ' + chip.label"
                @click="$emit('change', chip.changes)"><bdi>{{ chip.label }}</bdi><order-icon name="close" /></button>
            <button type="button" class="text-link" @click="$emit('clear')">{{ labels.clear }}</button>
        </div>
    `},Qe={components:{FilterDrawer:Ie},props:{filters:{type:Object,required:!0},options:{type:Object,required:!0},labels:{type:Object,required:!0}},emits:["apply"],setup(t,{emit:p}){const e=()=>({category_id:[],brand:[],min:"",max:"",stock:!1}),l=i(e()),y=u(()=>ne.map(s=>({...s,items:t.options[s.options]})).filter(s=>s.items.length)),o=u(()=>{const{filters:s}=t;return ne.reduce((g,{key:w})=>g+ve(s[w]).length,0)+[s.category&&!s.category_id,s.source,s.availability,s.min!==""||s.max!==""].filter(Boolean).length});function n(){const{filters:s}=t;l.value={...Object.fromEntries(ne.map(({key:g})=>[g,ve(s[g])])),min:s.min,max:s.max,stock:s.availability==="stock"}}const m=(s,g)=>g.parent!==null&&g.parent!==void 0&&l.value[s.key].includes(g.parent);function h(s,g,w){const B=[g.id,...w?s.items.filter(({parent:v})=>v===g.id).map(({id:v})=>v):[]],d=l.value[s.key].filter(v=>!B.includes(v));l.value[s.key]=w?[...d,g.id]:d}function k(){const{stock:s,min:g,max:w,...B}=l.value,d=[g,w].map(N=>String(N??""));d.every(Boolean)&&Number(d[0])>Number(d[1])&&d.reverse();const v={...Object.fromEntries(Object.entries(B).map(([N,U])=>[N,U.join(",")])),min:d[0],max:d[1],availability:s?"stock":""};v.category_id&&(v.category=""),p("apply",v)}function x(){l.value=e()}return{draft:l,groups:y,activeCount:o,open:n,included:m,toggle:h,apply:k,reset:x}},template:`
        <filter-drawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply" :reset-label="labels.clear"
            :active-count="activeCount" @open="open" @apply="apply" @reset="reset">
            <fieldset v-for="group in groups" :key="group.key" class="bmf-group">
                <legend>{{ labels[group.label] }}</legend>
                <div class="bmf-options">
                    <label v-for="item in group.items" :key="item.id" :class="{ 'is-child': item.parent }">
                        <input type="checkbox" :checked="draft[group.key].includes(item.id) || included(group, item)"
                            :disabled="included(group, item)" @change="toggle(group, item, $event.target.checked)">
                        <bdi>{{ item.label }}</bdi>
                    </label>
                </div>
            </fieldset>
            <fieldset class="bmf-group">
                <legend>{{ labels.price }}</legend>
                <div class="bmf-price">
                    <input v-model="draft.min" type="number" min="0" max="42949672.95" step="0.01" inputmode="decimal" :placeholder="labels.price_from_hint" :aria-label="labels.price_min">
                    <span aria-hidden="true">–</span>
                    <input v-model="draft.max" type="number" min="0" max="42949672.95" step="0.01" inputmode="decimal" :placeholder="labels.price_to_hint" :aria-label="labels.price_max">
                </div>
            </fieldset>
            <fieldset v-if="options.stock || draft.stock" class="bmf-group">
                <legend>{{ labels.availability }}</legend>
                <div class="bmf-options">
                    <label><input v-model="draft.stock" type="checkbox">{{ labels.in_stock }}</label>
                </div>
            </fieldset>
        </filter-drawer>
    `},Re={components:{OrderIcon:Z,MarketplaceDetailIcon:ue},props:["product","labels","fallbackArt","number"],setup(t){const p=i(new Set),e=u(()=>t.product.gallery.filter(d=>!p.value.has(d))),l=i(t.product.gallery[0]),y=u(()=>e.value.includes(l.value)?l.value:e.value[0]),o=i(null),n=i(!1),m=i(!1);function h(d){l.value=d,n.value=!1}function k(d){const N=(e.value.indexOf(y.value)+d+e.value.length)%e.value.length;h(e.value[N])}function x(){n.value=!1,o.value.showModal(),m.value=!0}function s(d){d&&(p.value.add(d),!e.value.length&&o.value?.open&&o.value.close())}const g=i(new Set),w=d=>!g.value.has(d)&&t.product.galleryThumbnails?.[d]||d;function B(d){w(d)===d?s(d):g.value.add(d)}return{images:e,active:y,preview:o,zoomed:n,opened:m,show:x,select:h,step:k,remove:s,thumbnail:w,thumbnailError:B}},template:`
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
    `},Ke={components:{MarketplacePromotionPrice:Ne,OrderAmount:Pe,OrderIcon:Z,MarketplaceDetailIcon:ue,MarketplaceProductGallery:Re,MarketplaceQuantity:ge,MyListButton:Ee},props:["product","labels","amountProps","number","locale","inCart","busy","adding","added","fallbackArt","csrf","catalogUrl","error","notice","myList"],emits:["add","list"],setup(t,{emit:p}){const{product:e,labels:l}=t,y=i("each"),o=u(()=>e.packs[y.value]),n=u(()=>Math.max(1,Math.ceil((e.minimum-t.inCart)/o.value))),m=u(()=>Math.floor((e.maximum-t.inCart)/o.value)),h=i(m.value<n.value?n.value:Math.min(m.value,e.minimum)),k=u(()=>Number(h.value)*o.value),x=e.bottlesPerBox?l.each_box_of_bottles.replace("{count}",t.number(e.bottlesPerBox)):e.unit||l.each,s=u(()=>(k.value===1?l.one_box:l.boxes).replace("{count}",t.number(k.value))),g=u(()=>l.bottles.replace("{count}",t.number(k.value*e.bottlesPerBox))),w=u(()=>Number.isSafeInteger(Number(h.value))&&Number(h.value)>=n.value&&Number(h.value)<=m.value),B=i(null);de([k,w],([r,L],se,J)=>{if(B.value=null,!L||!e.promotionQuoteUrl)return;const V=new AbortController,D=setTimeout(async()=>{try{const X=await ce(e.promotionQuoteUrl,{method:"POST",csrfToken:t.csrf,signal:V.signal,body:{lines:[{id:e.id,quantity:r}]}});!V.signal.aborted&&Number.isInteger(X.lines[0]?.total)&&(B.value=X)}catch{}},180);J(()=>{clearTimeout(D),V.abort()})},{immediate:!0});const d=u(()=>({...e,...B.value?.lines[0]?.product??{}})),v=u(()=>w.value?B.value?.totals.subtotal??(k.value===e.minimum&&e.promotion?e.promotion.net:(e.basePrice??e.price)*k.value):0),N=u(()=>Math.floor(v.value/1e4)*e.vat+Math.floor((v.value%1e4*e.vat+5e3)/1e4)),U=u(()=>v.value+N.value),T=new Intl.NumberFormat(t.locale,{style:"percent",maximumFractionDigits:2}).format(e.vat/1e4),P=[e.description&&{id:"description",label:l.description},{id:"specifications",label:l.specifications},{id:"packaging",label:l.packaging},e.supplier&&{id:"supplier",label:l.supplier_info}].filter(Boolean),$=i(P[0].id),M=i(null),A=i(null),E=i(null),O=i(""),Q=i(e.wishlisted),H=i(!1),I=i(""),R=i(""),ee=[[l.sku,e.sku],[l.brand,e.brand],[l.barcode,e.barcode],[l.category,e.subcategory||e.category],[l.weight,Number(e.weight)>0?t.number(Number(e.weight))+" "+l.kg:null],...Object.entries(e.dimensions).map(([r,L])=>[l[r],Number(L)>0?t.number(Number(L))+" "+l.cm:null])].filter(([,r])=>r),te=[[l.each,e.bottlesPerBox?l.box_of_bottles.replace("{count}",t.number(e.bottlesPerBox)):e.unit],[l.pack,e.pack?t.number(e.pack):null],[l.minimum_quantity,t.number(e.minimum)]].filter(([,r])=>r),ae=[e.pack&&{icon:"pack",label:l.pack,value:t.number(e.pack)},e.unit&&{icon:"unit",label:l.each,value:e.unit},{icon:"barcode",label:l.minimum,value:t.number(e.minimum)},{icon:"truck",label:l.availability,value:e.inStock?l.in_stock:l.available}].filter(Boolean),le=[e.brand&&{label:l.brand,value:e.brand,icon:"bookmark"},e.unit&&{label:l.each,value:e.unit,icon:"box"},e.pack&&{label:l.pack,value:t.number(e.pack),icon:"document"},Number(e.weight)>0&&{label:l.weight,value:t.number(Number(e.weight))+" "+l.kg,icon:"check"}].filter(Boolean),re=u(()=>l.company_quote.replace("{product}",e.name).replace("{sku}",e.sku));de([n,m],([r,L])=>{r<=L&&(h.value=Math.min(L,Math.max(r,Number(h.value)||r)))});function G(r){const L=k.value||e.minimum;y.value=r,h.value=Math.max(n.value,Math.min(m.value,Math.ceil(L/o.value)))}function c(r){!w.value||t.busy||p("add",e,{quantity:Number(h.value),pack:y.value,pack_size:o.value,unit_price:e.basePrice??e.price,vat_rate:e.vat},r.currentTarget)}function q(r){const L=document.documentElement.dir==="rtl",se=P.findIndex(X=>X.id===$.value),J=P.length-1,V={ArrowLeft:L?1:-1,ArrowRight:L?-1:1},D=r.key==="Home"?0:r.key==="End"?J:(se+V[r.key]+P.length)%P.length;Number.isInteger(D)&&(r.preventDefault(),$.value=P[D].id,M.value.querySelectorAll("button")[D].focus())}async function j(){if(typeof navigator.share=="function")try{await navigator.share({title:e.name,url:e.url});return}catch(r){if(r.name==="AbortError")return}O.value="",A.value.showModal()}async function W(){try{await navigator.clipboard.writeText(e.url),O.value=l.link_copied}catch{E.value.focus(),E.value.select(),O.value=l.link_selected}}async function ie(){if(!H.value){H.value=!0,R.value="",I.value="";try{const r=await ce(e.wishlistUrl,{method:"PUT",body:{saved:!Q.value},csrfToken:t.csrf});Q.value=r.saved,I.value=r.saved?l.wishlist_saved:l.wishlist_removed,me(I.value,{name:e.name,type:r.saved?"":"removed"})}catch(r){R.value=oe(r,l),me(R.value,{name:e.name,type:"error"})}finally{H.value=!1}}}return{displayProduct:d,pack:y,min:n,max:m,quantity:h,units:k,eachLabel:x,orderedBoxes:s,orderedBottles:g,valid:w,subtotal:v,vat:N,total:U,rate:T,detailsTabs:P,selectedTab:$,tabList:M,share:A,shareInput:E,shareNotice:O,specs:ee,packaging:te,highlights:ae,productFacts:le,quoteMessage:re,selectPack:G,add:c,selectTab:q,openShare:j,copyLink:W,wishlisted:Q,wishlistBusy:H,wishlistStatus:I,wishlistError:R,toggleWishlist:ie}},template:`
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
    `},He={components:{OrderIcon:Z,MarketplaceQuantity:ge},props:["product","labels","inCart","busy","adding","added"],emits:["add"],setup:(t,{emit:p})=>Oe(t,p),template:`
        <div class="ml-buy">
            <template v-if="maximum >= minimum">
                <marketplace-quantity :labels="labels" :name="product.name" :value="quantity" :minimum="minimum" :maximum="maximum"
                    :disabled="busy" @update="setQuantity" />
                <button class="cw-btn cw-primary bm-add-button" type="button" :disabled="busy" :aria-busy="adding" @click="add">
                    <span v-if="adding" class="bm-add-spinner" aria-hidden="true"></span>
                    <order-icon v-else-if="added" name="check" />
                    {{ adding ? labels.adding : added ? labels.added : labels.add }}
                </button>
                <small v-if="error" class="bm-product-error" role="alert">{{ error }}</small>
            </template>
            <small v-else>{{ labels.max_cart }}</small>
        </div>
    `},_e={product:"name",price:"price",added:"addedAt"},Ge={components:{CatalogueMultiSelect:je,MarketplaceDetailIcon:ue,MyListBuy:He},props:["page","myList","labels","number","money","locale","marketplaceUrl","cartQuantities","busy","addingProduct","addedProduct","error"],emits:["add","remove"],setup(t,{emit:p}){const{copy:e}=t.page,l=i(""),y=i("all"),o=i([]),n=i([]),m=i("table"),h=i({column:"added",direction:"desc"}),k=i(25),x=i(1),s=i([]),g=new Intl.Collator(t.locale,{numeric:!0,sensitivity:"base"}),w=new Intl.DateTimeFormat(t.locale,{dateStyle:"medium"}),B=c=>w.format(new Date(c)),d=[{id:"product",label:e.product},{id:"identifiers",label:e.identifiers},{id:"category",label:e.category},{id:"brand",label:e.brand},{id:"price",label:e.price},{id:"availability",label:e.availability},{id:"added",label:t.myList.labels.added_on}],v=u(()=>t.page.rows.filter(c=>t.myList.ids.has(c.id))),N=u(()=>{const c=v.value.filter(q=>q.inStock).length;return[{id:"all",label:e.all_products,count:v.value.length,tone:"cw-total"},{id:"stock",label:t.labels.in_stock,count:c,tone:"cw-approved"},{id:"order",label:t.labels.available,count:v.value.length-c,tone:""}]}),U=c=>[...new Set(v.value.map(q=>q[c]).filter(Boolean))].sort(g.compare).map(q=>({id:q,name:q})),F=u(()=>U("category")),T=u(()=>U("brand")),P=u(()=>[...o.value.map(c=>({label:e.category,value:c,list:o})),...n.value.map(c=>({label:e.brand,value:c,list:n}))]),$=u(()=>{const c=l.value.trim().toLocaleLowerCase(),{column:q,direction:j}=h.value,W=_e[q],ie=j==="asc"?1:-1;return v.value.filter(r=>(y.value==="all"||r.inStock===(y.value==="stock"))&&(!o.value.length||o.value.includes(r.category))&&(!n.value.length||n.value.includes(r.brand))&&(!c||[r.name,r.sku,r.barcode,r.category,r.subcategory,r.brand].some(L=>L?.toLocaleLowerCase().includes(c)))).sort((r,L)=>ie*(W==="price"?r.price-L.price:g.compare(r[W],L[W])))}),M=u(()=>Math.max(1,Math.ceil($.value.length/k.value))),A=u(()=>Math.min(x.value,M.value)),E=u(()=>(A.value-1)*k.value),O=u(()=>$.value.slice(E.value,E.value+k.value)),Q=u(()=>{const c=Math.max(1,Math.min(A.value-2,M.value-4));return Array.from({length:Math.min(M.value,5)},(q,j)=>c+j)}),H=u(()=>e.results.replace(":first",t.number(E.value+1)).replace(":last",t.number(E.value+O.value.length)).replace(":total",t.number($.value.length))),I=u(()=>s.value.filter(c=>t.myList.ids.has(c))),R=u(()=>O.value.length>0&&O.value.every(c=>I.value.includes(c.id)));de([l,y,o,n,k],()=>{x.value=1,s.value=[]});function ee(c){const q=h.value.column===c&&h.value.direction==="asc";h.value={column:c,direction:q?"desc":"asc"}}function te(c){const q=O.value.map(j=>j.id);s.value=c?[...new Set([...I.value,...q])]:I.value.filter(j=>!q.includes(j))}function ae(c){c.list.value=c.list.value.filter(q=>q!==c.value)}function le(){l.value="",y.value="all",o.value=[],n.value=[]}return{copy:e,query:l,tab:y,tabs:N,categories:o,brands:n,categoryOptions:F,brandOptions:T,chips:P,view:m,sort:h,sorts:_e,columns:d,perPage:k,target:x,current:A,last:M,pageNumbers:Q,summary:H,products:v,matches:$,rows:O,checked:s,selected:I,allPage:R,date:B,sortBy:ee,togglePage:te,removeChip:ae,clear:le,buyProps:c=>({product:c,labels:t.labels,inCart:t.cartQuantities.get(c.id)||0,busy:t.busy,adding:t.addingProduct===c.id,added:t.addedProduct===c.id}),add:(...c)=>p("add",...c)}},template:`
        <section class="cw">
            <header class="cw-heading">
                <h2>{{ myList.labels.title }}</h2>
                <a class="cw-btn cw-primary" :href="marketplaceUrl">{{ myList.labels.browse }}</a>
            </header>

            <p v-if="error" class="cw-error" role="alert">{{ error }}</p>
            <div v-if="!products.length" class="cw-empty"><strong>{{ myList.labels.empty }}</strong></div>
            <template v-else>
                <nav class="cw-tabs" :aria-label="copy.availability">
                    <button v-for="item in tabs" :key="item.id" type="button" :aria-pressed="tab === item.id" @click="tab = item.id">
                        {{ item.label }} <span :class="['cw-count', item.tone]">{{ number(item.count) }}</span>
                    </button>
                </nav>

                <div class="cw-toolbar">
                    <label class="cw-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                        <input v-model="query" type="search" :placeholder="copy.search" :aria-label="copy.search" maxlength="160">
                    </label>
                    <div class="cw-quick-filters">
                        <catalogue-multi-select v-if="categoryOptions.length" v-model="categories" :options="categoryOptions" :label="copy.category" :copy="copy" />
                        <catalogue-multi-select v-if="brandOptions.length" v-model="brands" :options="brandOptions" :label="copy.brand" :copy="copy" />
                    </div>
                    <div class="cw-view-tools">
                        <button class="cw-btn cw-icon" type="button" :aria-label="copy.table" :title="copy.table" :aria-pressed="view === 'table'" @click="view = 'table'"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5h13M8 12h13M8 19h13M3 5h1m-1 7h1m-1 7h1"/></svg></button>
                        <button class="cw-btn cw-icon" type="button" :aria-label="copy.grid" :title="copy.grid" :aria-pressed="view === 'grid'" @click="view = 'grid'"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></button>
                    </div>
                </div>

                <div v-if="chips.length" class="cw-chips">
                    <button v-for="chip in chips" :key="chip.label + chip.value" type="button" class="cw-chip" @click="removeChip(chip)">
                        {{ chip.label }} · {{ chip.value }} <span aria-hidden="true">×</span>
                    </button>
                    <button class="cw-text-button" type="button" @click="clear">{{ copy.clear_all }}</button>
                </div>

                <div v-if="selected.length" class="cw-bulkbar" aria-live="polite">
                    <input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage" :aria-label="copy.select_page" @change="togglePage($event.target.checked)">
                    <strong>{{ copy.selected.replace(':count', number(selected.length)) }}</strong>
                    <button class="cw-btn cw-danger" type="button" @click="$emit('remove', selected)">{{ myList.labels.remove }}</button>
                    <button class="cw-text-button" type="button" @click="checked = []">{{ copy.clear_selection }}</button>
                </div>

                <div v-if="!rows.length" class="cw-empty"><strong>{{ copy.no_results }}</strong><p>{{ copy.empty_hint }}</p>
                    <button class="cw-btn" type="button" @click="clear">{{ copy.clear_all }}</button>
                </div>

                <div v-else-if="view === 'table'" class="cw-table-wrap" role="region" tabindex="0" :aria-label="myList.labels.title">
                    <table class="cw-table">
                        <thead><tr>
                            <th class="cw-selection"><input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage && rows.some(row => selected.includes(row.id))"
                                :aria-label="copy.select_page" @change="togglePage($event.target.checked)"></th>
                            <th v-for="column in columns" :key="column.id" :data-column="column.id"
                                :aria-sort="sort.column === column.id ? (sort.direction === 'asc' ? 'ascending' : 'descending') : undefined">
                                <button v-if="sorts[column.id]" class="cw-head-sort" type="button" @click="sortBy(column.id)">{{ column.label }} <span aria-hidden="true">{{ sort.column === column.id ? (sort.direction === 'asc' ? '↑' : '↓') : '↕' }}</span></button>
                                <template v-else>{{ column.label }}</template>
                            </th>
                            <th>{{ copy.actions }}</th>
                        </tr></thead>
                        <tbody>
                            <tr v-for="product in rows" :key="product.id">
                                <td><input v-model="checked" type="checkbox" :value="product.id" :aria-label="labels.cart_select_item.replace('{product}', product.name)"></td>
                                <td data-column="product"><div class="cw-product-cell">
                                    <div class="cw-thumb">
                                        <img v-if="product.image" :src="product.image" alt="" loading="lazy" @error="$event.target.hidden = true">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                                    </div>
                                    <a class="cw-text-button cw-product-name" :href="product.url" dir="auto">{{ product.name }}</a>
                                </div></td>
                                <td data-column="identifiers"><div class="cw-identifiers"><bdi>{{ product.sku }}</bdi><small v-if="product.barcode" dir="ltr">{{ product.barcode }}</small></div></td>
                                <td data-column="category">{{ product.category || '—' }}<template v-if="product.subcategory"> › {{ product.subcategory }}</template></td>
                                <td data-column="brand">{{ product.brand || '—' }}</td>
                                <td data-column="price"><strong class="cw-price"><bdi>{{ money(product.price) }}</bdi></strong>
                                    <del v-if="product.basePrice > product.price" class="ml-old-price"><bdi>{{ money(product.basePrice) }}</bdi></del></td>
                                <td data-column="availability"><span :class="['cw-tag', { 'cw-approved': product.inStock }]">{{ product.inStock ? labels.in_stock : labels.available }}</span></td>
                                <td data-column="added"><time :datetime="product.addedAt">{{ date(product.addedAt) }}</time></td>
                                <td><div class="cw-row-actions">
                                    <my-list-buy v-if="product.add" v-bind="buyProps(product)" @add="add" />
                                    <button type="button" class="cw-action-icon" :disabled="myList.busy.has(product.id)" :title="myList.labels.remove"
                                        :aria-label="myList.labels.remove + ' ' + product.name" @click="$emit('remove', [product.id])"><marketplace-detail-icon name="trash" /></button>
                                </div></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="cw-grid ml-grid">
                    <article v-for="product in rows" :key="product.id" class="cw-card">
                        <div class="cw-visual">
                            <img v-if="product.image" :src="product.image" alt="" loading="lazy" @error="$event.target.hidden = true">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                            <input v-model="checked" type="checkbox" :value="product.id" :aria-label="labels.cart_select_item.replace('{product}', product.name)">
                            <button type="button" class="cw-action-icon" :disabled="myList.busy.has(product.id)" :title="myList.labels.remove"
                                :aria-label="myList.labels.remove + ' ' + product.name" @click="$emit('remove', [product.id])"><marketplace-detail-icon name="trash" /></button>
                        </div>
                        <div class="cw-card-body">
                            <a class="cw-text-button cw-product-name" :href="product.url" dir="auto">{{ product.name }}</a>
                            <div class="cw-card-fields"><bdi>{{ product.sku }}</bdi><span>{{ product.category }}</span><span v-if="product.brand">{{ product.brand }}</span></div>
                            <div class="cw-card-bottom">
                                <strong class="cw-price"><bdi>{{ money(product.price) }}</bdi></strong>
                                <del v-if="product.basePrice > product.price" class="ml-old-price"><bdi>{{ money(product.basePrice) }}</bdi></del>
                                <span :class="['cw-tag', { 'cw-approved': product.inStock }]">{{ product.inStock ? labels.in_stock : labels.available }}</span>
                            </div>
                            <my-list-buy v-if="product.add" v-bind="buyProps(product)" @add="add" />
                        </div>
                    </article>
                </div>

                <footer v-if="rows.length" class="cw-footer">
                    <p>{{ summary }}</p>
                    <div><label>{{ copy.rows_per_page }} <select v-model.number="perPage"><option v-for="size in [25, 50, 100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
                        <div class="cw-pagination" role="group" :aria-label="labels.pagination">
                            <button class="cw-btn" type="button" :disabled="current === 1" :aria-label="copy.previous" @click="target = current - 1">‹</button>
                            <button v-for="item in pageNumbers" :key="item" :class="['cw-btn', { 'cw-primary': item === current }]" type="button"
                                :aria-current="item === current ? 'page' : undefined" @click="target = item">{{ number(item) }}</button>
                            <button class="cw-btn" type="button" :disabled="current === last" :aria-label="copy.next" @click="target = current + 1">›</button>
                        </div>
                    </div>
                </footer>
            </template>
        </section>
    `},Y={q:"",category:"",category_id:"",brand:"",source:"",availability:"",min:"",max:"",collection:"",sort:"recommended"},Ve={components:{OrderIcon:Z,MarketplaceCart:De,MarketplaceFilterChips:Fe,MarketplaceFilters:Qe,MarketplaceProduct:Ue,MarketplaceProductDetails:Ke,MyListPage:Ge},props:{config:{type:Object,required:!0}},setup({config:t}){const{labels:p}=t,e=!t.product&&!t.listPage,l=i(null),y=i(t.initial),o=i({...Y,...t.initial?.filters}),n=i(o.value.q),m=i("grid"),h=i(!1),k=i(""),x=i(t.cart),s=i(null),g=i(!1),w=i(""),B=i(null),d=i(null),v=i(""),N=i(""),U=i(new Set(t.myList?.ids)),F=i(new Set),T=u(()=>t.myList&&{labels:t.myList.labels,ids:U.value,busy:F.value}),P=i(null),$=i(null);let M,A,E,O;const Q=new Intl.NumberFormat(t.locale),H=new Intl.NumberFormat(t.locale,{minimumFractionDigits:2,maximumFractionDigits:2}),I={format:a=>H.format(a/100),symbol:t.currency,label:p.currency},R=[{id:"",label:p.all},{id:"new",label:p.new_arrivals},{id:"best",label:p.best_sellers}],ee=["recommended","name","price_low","price_high","newest"],te=u(()=>R.find(a=>a.id===o.value.collection)?.label??p.all),ae=u(()=>new Map((x.value?.lines??[]).map(a=>[a.id,a.quantity]))),le=u(()=>Object.keys(Y).some(a=>a!=="collection"&&a!=="sort"&&o.value[a]!==""));function re(a){return Object.fromEntries(Object.keys(Y).map(b=>[b,a.get(b)??Y[b]]))}async function G(a,b=1,f="push"){clearTimeout(M),A?.abort();const C=new AbortController;A=C,o.value={...a},h.value=!0,k.value="";const S=Me(t.url,{...a,sort:a.sort==="recommended"?"":a.sort,page:b>1?b:""});try{const _=await ce(S,{signal:C.signal});if(C.signal.aborted)return;y.value=_,o.value={..._.filters};const z=new URL(S);z.searchParams.delete("collection"),f&&z.href!==location.href&&history[f==="replace"?"replaceState":"pushState"](null,"",z)}catch(_){_.name!=="AbortError"&&(k.value=oe(_,p))}finally{A===C&&(h.value=!1)}}function c(a,b=1){G({...o.value,q:n.value.trim(),...a},b)}function q(){clearTimeout(M),M=setTimeout(()=>G({...o.value,q:n.value.trim()},1,"replace"),300)}function j(){n.value="",G({...Y,collection:o.value.collection,sort:o.value.sort})}function W(){const{q:a,collection:b,sort:f}=o.value;G({...Y,q:a,collection:b,sort:f})}function ie(a){c({collection:a,sort:"recommended"})}function r(a){c({},a),l.value?.scrollIntoView({block:"start"})}function L(){const a=new URL(location.href),b=re(a.searchParams);b.collection=a.searchParams.get("collection")??o.value.collection,n.value=b.q,G(b,Number(a.searchParams.get("page")||1),null)}async function se(a){v.value="",$.value=a,await pe(),P.value.showModal()}function J(){if(!E||!x.value)return;const a=E.querySelector(".cart-count"),b=x.value.count;if(!b){a?.remove();return}const f=a??Object.assign(document.createElement("span"),{className:"cart-count"});f.textContent=Q.format(b),a||E.append(f)}function V(a){a.button!==0||a.metaKey||a.ctrlKey||a.shiftKey||a.altKey||(a.preventDefault(),s.value?.open())}async function D(a,b,f,C){if(g.value)return!1;g.value=!0,v.value="";try{const S=b==="GET"?void 0:typeof f=="object"?f:{quantity:f};return x.value=await ce(a,{method:b,body:S,csrfToken:t.csrf}),C&&(N.value={message:C,id:Date.now()}),J(),!0}catch(S){return v.value=oe(S,p),!1}finally{g.value=!1}}function X(a){if(matchMedia("(prefers-reduced-motion: reduce)").matches)return;const b=document.querySelector(".buyer-marketplace"),f=we=>we.top>=0&&we.bottom<=window.innerHeight,C=E,S=C?.getBoundingClientRect();if(C?.animate([{transform:"scale(1)"},{transform:"scale(1.12)"},{transform:"scale(1)"}],{duration:430,delay:a&&S&&f(S)?340:0}),!a||!S||!f(S)||!b)return;const{element:_,rect:z}=a,K=document.createElement("span");K.className="bm-cart-flight",K.setAttribute("aria-hidden","true"),K.style.left=z.left+z.width/2+"px",K.style.top=z.top+z.height/2+"px",K.append(_),b.append(K);const ye=S.left+S.width/2-z.left-z.width/2,ke=S.top+S.height/2-z.top-z.height/2;K.animate([{transform:"translate(-50%, -50%) scale(1)",opacity:1},{transform:`translate(calc(-50% + ${ye*.55}px), calc(-50% + ${ke*.55-38}px)) scale(.72)`},{transform:`translate(calc(-50% + ${ye}px), calc(-50% + ${ke}px)) scale(.24)`,opacity:0}],{duration:470,easing:"cubic-bezier(.35,.05,.23,1)"}).finished.then(()=>K.remove(),()=>K.remove())}async function qe(a,b,f){if(g.value)return;const C=f?.closest(".bm-product, .bmp-hero")?.querySelector(".boc-thumb"),S=C&&!P.value?.open?{element:C.cloneNode(!0),rect:C.getBoundingClientRect()}:null;clearTimeout(O),d.value=null,B.value=a.id;const _=await D(a.add,"POST",b,p.added);B.value=null,_&&(d.value=a.id,X(S),O=setTimeout(()=>{d.value=null},1600))}function fe(a,b,f){me(a,{name:b,type:f,parent:P.value?.open?P.value:document.body})}async function he(a,b){const f=a.filter(_=>!F.value.has(_.id));if(!f.length)return;const C=f.map(_=>_.id),S=f.length===1?f[0].name:p.results.replace("{count}",Q.format(f.length));C.forEach(_=>F.value.add(_)),v.value="";try{await ce(b?t.myList.url+"/"+C[0]:t.myList.url,{method:b?"PUT":"DELETE",body:b?void 0:{ids:C},csrfToken:t.csrf}),C.forEach(_=>b?U.value.add(_):U.value.delete(_)),fe(b?t.myList.labels.added:t.myList.labels.removed,S,b?"":"removed")}catch(_){v.value=oe(_,p),fe(v.value,S,"error")}finally{C.forEach(_=>F.value.delete(_))}}function Le(a){he([a],!U.value.has(a.id))}function Ce(){w.value="",D(t.cartUrl,"GET")}async function Se(a,b){const f=Number(b);if(!Number.isSafeInteger(f)||b===""||f!==0&&(!a.product||f<a.product.minimum||f>a.product.maximum)){v.value=p.invalid_quantity;return}w.value="",await D(a.update,"PATCH",f)&&(w.value=f?p.cart_updated:p.cart_removed)}async function Be(a){w.value="",await D(t.cartRemoveUrl,"DELETE",a)&&(w.value=a.clear?p.cart_cleared:p.cart_selected_removed)}return $e(()=>{const a=new URL(location.href);e&&a.searchParams.has("collection")&&(a.searchParams.delete("collection"),history.replaceState(history.state,"",a)),e&&window.addEventListener("popstate",L),t.canBuy&&(E=document.querySelector(".buyer-body .workspace-cart-link"),E?.addEventListener("click",V),J())}),ze(()=>{window.removeEventListener("popstate",L),E?.removeEventListener("click",V),clearTimeout(M),clearTimeout(O),A?.abort()}),{labels:p,results:l,listing:y,filters:o,search:n,layout:m,loading:h,listingError:k,cart:x,cartPanel:s,cartBusy:g,cartNotice:w,addingProduct:B,addedProduct:d,cartError:v,notice:N,quickDialog:P,quickProduct:$,number:Q.format,amountProps:I,collections:R,sorts:ee,collectionTitle:te,cartQuantities:ae,hasCriteria:le,apply:c,scheduleSearch:q,clear:j,clearFilters:W,showCollection:ie,showPage:r,quickView:se,addProduct:qe,refreshCart:Ce,updateCart:Se,removeCartItems:Be,myList:T,saveList:he,toggleList:Le}},template:`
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
    `},be=document.getElementById("buyer-marketplace"),xe=document.getElementById("buyer-marketplace-config");if(be&&xe){const t=JSON.parse(xe.textContent),p=Ae(Ve,{config:t});p.config.errorHandler=e=>{console.error(e);const l=Object.assign(document.createElement("p"),{className:"alert alert-error",textContent:t.labels.request_error});l.setAttribute("role","alert"),be.replaceChildren(l)},p.mount(be)}
