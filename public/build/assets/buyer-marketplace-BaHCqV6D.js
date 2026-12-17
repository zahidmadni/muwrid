import"./vue.esm-bundler-tQXDEWSY.js";import{O as ee}from"./OrderIcon-CPVEZr7w.js";import{r as Y,a as oe,c as ge}from"./api-CVzQe9es.js";import{O as he}from"./OrderAmount-B5ljwQJN.js";import{P as ye}from"./ProductThumb-xoe2kOPc.js";import{M as fe,a as ke,b as we}from"./buyer-marketplace-BSvsZnGa.js";import{w as se,a as r,n as ue,b as m,d as _e,f as Pe,c as xe}from"./runtime-dom.esm-bundler-CR9juz1X.js";const qe={heart:"M20.8 8.8c0 3.9-5.2 7.4-8.8 10.5C8.4 16.2 3.2 12.7 3.2 8.8a4.5 4.5 0 0 1 8.8-1.6 4.5 4.5 0 0 1 8.8 1.6Z",share:"M8.5 10.5l7-4m-7 7 7 4M8.5 12a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm12-7a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm0 14a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z",quote:"M6 3h12a1 1 0 0 1 1 1v17l-3-2-4 2-4-2-3 2V4a1 1 0 0 1 1-1Zm6 3v8m3-7h-3.5a1.5 1.5 0 0 0 0 3h1a1.5 1.5 0 0 1 0 3H9",catalog:"M4 3h3v18H4zM10 3h4v18h-4zM17 3h3v18h-3zM4 16h3m3-9h4m3 9h3",cart:"M2 4h3l3 12h11m-12-4 13-1 2-6m-8-2v6m-3-3h6M10 20a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm9 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z",trash:"M3 6h18m-2 0-1 14H6L5 6m4 0V3h6v3m-5 4v6m4-6v6",lock:"M5 10h14v11H5zm3 0V7a4 4 0 1 1 8 0v3m-4 4v3",pack:"m12 3 9 5v9l-9 5-9-5V8Zm-9 5 9 5 9-5m-9 5v9m-5-16 9 5v3",unit:"m12 2 4 2v5l-4 2-4-2V4Zm-4 2 4 2 4-2m-4 2v5m-5-1 5 2.5v5L7 20l-5-2.5v-5Zm-5 2.5 5 2.5 5-2.5M7 15v5m10-10 5 2.5v5L17 20l-5-2.5v-5Zm-5 2.5 5 2.5 5-2.5M17 15v5",barcode:"M3 5v14m3-14v14m4-14v14m3-14v14m4-14v14m4-14v14",truck:"M2 5h12v12H2zm12 4h4l4 4v4h-3m-5 0h1m3-8v4h4M9 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm10 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z",expand:"M13 11l7-7m-6 0h6v6M11 13l-7 7m6 0H4v-6"},de={props:["name"],setup:()=>({paths:qe}),template:'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path :d="paths[name]"/></svg>'},Ce={components:{OrderAmount:he,OrderIcon:ee,MarketplaceDetailIcon:de,ProductThumb:ye,MarketplaceQuantity:fe},props:["cart","labels","amountProps","number","checkout","marketplaceUrl","busy","error","notice"],emits:["open","update","remove-items"],setup(l,{emit:n,expose:e}){const a=r(null),u=r(null),p=r(null),v=r(!1),s=r(new Set),h=m(()=>l.cart.lines.length>0&&s.value.size===l.cart.lines.length),f=m(()=>Object.keys(l.cart.errors).length>0),U=m(()=>h.value&&!f.value&&!l.busy&&!v.value);se(()=>l.cart.lines,(g,d)=>{const E=new Set(d.map(C=>C.id));s.value=new Set(g.filter(C=>s.value.has(C.id)||!E.has(C.id)).map(C=>C.id))});function q(){a.value.open||(v.value=!1,w(!0),a.value.showModal(),n("open"))}function k(){a.value.close()}function x(g){g.metaKey||g.ctrlKey||g.shiftKey||g.altKey||new URL(l.marketplaceUrl).pathname===location.pathname&&(g.preventDefault(),k())}function w(g){s.value=new Set(g?l.cart.lines.map(d=>d.id):[])}function c(g,d){d?s.value.add(g):s.value.delete(g)}async function S(){v.value=!0,await ue(),p.value?.focus()}async function T(){v.value=!1,await ue(),u.value?.focus()}function O(){l.busy||(v.value=!1,n("remove-items",{clear:!0}))}function z(){!l.busy&&s.value.size>0&&n("remove-items",{ids:[...s.value]})}return e({open:q}),{dialog:a,clearButton:u,cancelClearButton:p,confirmingClear:v,selected:s,allSelected:h,hasErrors:f,canCheckout:U,close:k,continueShopping:x,toggleAll:w,toggleItem:c,confirmClear:S,cancelClear:T,clearCart:O,removeSelected:z}},template:`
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
    `},Me={components:{OrderIcon:ee,MarketplaceDetailIcon:de},props:["product","labels","fallbackArt","number"],setup(l){const n=r(new Set),e=m(()=>l.product.gallery.filter(c=>!n.value.has(c))),a=r(l.product.gallery[0]),u=m(()=>e.value.includes(a.value)?a.value:e.value[0]),p=r(null),v=r(!1),s=r(!1);function h(c){a.value=c,v.value=!1}function f(c){const T=(e.value.indexOf(u.value)+c+e.value.length)%e.value.length;h(e.value[T])}function U(){v.value=!1,p.value.showModal(),s.value=!0}function q(c){c&&(n.value.add(c),!e.value.length&&p.value?.open&&p.value.close())}const k=r(new Set),x=c=>!k.value.has(c)&&l.product.galleryThumbnails?.[c]||c;function w(c){x(c)===c?q(c):k.value.add(c)}return{images:e,active:u,preview:p,zoomed:v,opened:s,show:U,select:h,step:f,remove:q,thumbnail:x,thumbnailError:w}},template:`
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
    `},Se={components:{MarketplacePromotionPrice:ke,OrderAmount:he,OrderIcon:ee,MarketplaceDetailIcon:de,MarketplaceProductGallery:Me,MarketplaceQuantity:fe},props:["product","labels","amountProps","number","locale","inCart","busy","adding","added","fallbackArt","csrf","catalogUrl","error","notice"],emits:["add"],setup(l,{emit:n}){const{product:e,labels:a}=l,u=r("each"),p=m(()=>e.packs[u.value]),v=m(()=>Math.max(1,Math.ceil((e.minimum-l.inCart)/p.value))),s=m(()=>Math.floor((e.maximum-l.inCart)/p.value)),h=r(s.value<v.value?v.value:Math.min(s.value,e.minimum)),f=m(()=>Number(h.value)*p.value),U=e.bottlesPerBox?a.each_box_of_bottles.replace("{count}",l.number(e.bottlesPerBox)):e.unit||a.each,q=m(()=>(f.value===1?a.one_box:a.boxes).replace("{count}",l.number(f.value))),k=m(()=>a.bottles.replace("{count}",l.number(f.value*e.bottlesPerBox))),x=m(()=>Number.isSafeInteger(Number(h.value))&&Number(h.value)>=v.value&&Number(h.value)<=s.value),w=r(null);se([f,x],([i,_],X,R)=>{if(w.value=null,!_||!e.promotionQuoteUrl)return;const I=new AbortController,L=setTimeout(async()=>{try{const t=await Y(e.promotionQuoteUrl,{method:"POST",csrfToken:l.csrf,signal:I.signal,body:{lines:[{id:e.id,quantity:i}]}});!I.signal.aborted&&Number.isInteger(t.lines[0]?.total)&&(w.value=t)}catch{}},180);R(()=>{clearTimeout(L),I.abort()})},{immediate:!0});const c=m(()=>({...e,...w.value?.lines[0]?.product??{}})),S=m(()=>x.value?w.value?.totals.subtotal??(f.value===e.minimum&&e.promotion?e.promotion.net:(e.basePrice??e.price)*f.value):0),T=m(()=>Math.floor(S.value/1e4)*e.vat+Math.floor((S.value%1e4*e.vat+5e3)/1e4)),O=m(()=>S.value+T.value),g=new Intl.NumberFormat(l.locale,{style:"percent",maximumFractionDigits:2}).format(e.vat/1e4),d=[e.description&&{id:"description",label:a.description},{id:"specifications",label:a.specifications},{id:"packaging",label:a.packaging},e.supplier&&{id:"supplier",label:a.supplier_info}].filter(Boolean),E=r(d[0].id),C=r(null),K=r(null),$=r(null),A=r(""),H=r(e.wishlisted),D=r(!1),j=r(""),F=r(""),te=[[a.sku,e.sku],[a.brand,e.brand],[a.barcode,e.barcode],[a.category,e.subcategory||e.category],[a.weight,Number(e.weight)>0?l.number(Number(e.weight))+" "+a.kg:null],...Object.entries(e.dimensions).map(([i,_])=>[a[i],Number(_)>0?l.number(Number(_))+" "+a.cm:null])].filter(([,i])=>i),Z=[[a.each,e.bottlesPerBox?a.box_of_bottles.replace("{count}",l.number(e.bottlesPerBox)):e.unit],[a.pack,e.pack?l.number(e.pack):null],[a.minimum_quantity,l.number(e.minimum)]].filter(([,i])=>i),Q=[e.pack&&{icon:"pack",label:a.pack,value:l.number(e.pack)},e.unit&&{icon:"unit",label:a.each,value:e.unit},{icon:"barcode",label:a.minimum,value:l.number(e.minimum)},{icon:"truck",label:a.availability,value:e.inStock?a.in_stock:a.available}].filter(Boolean),ae=[e.brand&&{label:a.brand,value:e.brand,icon:"bookmark"},e.unit&&{label:a.each,value:e.unit,icon:"box"},e.pack&&{label:a.pack,value:l.number(e.pack),icon:"document"},Number(e.weight)>0&&{label:a.weight,value:l.number(Number(e.weight))+" "+a.kg,icon:"check"}].filter(Boolean),le=m(()=>a.company_quote.replace("{product}",e.name).replace("{sku}",e.sku));se([v,s],([i,_])=>{i<=_&&(h.value=Math.min(_,Math.max(i,Number(h.value)||i)))});function re(i){const _=f.value||e.minimum;u.value=i,h.value=Math.max(v.value,Math.min(s.value,Math.ceil(_/p.value)))}function ie(i){!x.value||l.busy||n("add",e,{quantity:Number(h.value),pack:u.value,pack_size:p.value,unit_price:e.basePrice??e.price,vat_rate:e.vat},i.currentTarget)}function G(i){const _=document.documentElement.dir==="rtl",X=d.findIndex(t=>t.id===E.value),R=d.length-1,I={ArrowLeft:_?1:-1,ArrowRight:_?-1:1},L=i.key==="Home"?0:i.key==="End"?R:(X+I[i.key]+d.length)%d.length;Number.isInteger(L)&&(i.preventDefault(),E.value=d[L].id,C.value.querySelectorAll("button")[L].focus())}async function ce(){if(typeof navigator.share=="function")try{await navigator.share({title:e.name,url:e.url});return}catch(i){if(i.name==="AbortError")return}A.value="",K.value.showModal()}async function W(){try{await navigator.clipboard.writeText(e.url),A.value=a.link_copied}catch{$.value.focus(),$.value.select(),A.value=a.link_selected}}async function J(){if(!D.value){D.value=!0,F.value="",j.value="";try{const i=await Y(e.wishlistUrl,{method:"PUT",body:{saved:!H.value},csrfToken:l.csrf});H.value=i.saved,j.value=i.saved?a.wishlist_saved:a.wishlist_removed}catch(i){F.value=oe(i,a)}finally{D.value=!1}}}return{displayProduct:c,pack:u,min:v,max:s,quantity:h,units:f,eachLabel:U,orderedBoxes:q,orderedBottles:k,valid:x,subtotal:S,vat:T,total:O,rate:g,detailsTabs:d,selectedTab:E,tabList:C,share:K,shareInput:$,shareNotice:A,specs:te,packaging:Z,highlights:Q,productFacts:ae,quoteMessage:le,selectPack:re,add:ie,selectTab:G,openShare:ce,copyLink:W,wishlisted:H,wishlistBusy:D,wishlistStatus:j,wishlistError:F,toggleWishlist:J}},template:`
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
                            <div>
                                <p class="bmp-control-label">{{ labels.quantity }}</p>
                                <marketplace-quantity :value="quantity" :minimum="min" :maximum="max"
                                    :disabled="busy || max < min" :labels="labels" :name="product.name" :live="true" @update="quantity = $event" />
                            </div>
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
                    <div class="bmp-actions" :class="{ 'can-add': product.add }">
                        <a v-if="product.editUrl" class="btn btn-primary bmp-admin-edit" :href="product.editUrl">{{ labels.edit_product }}</a>
                        <form :action="product.quoteUrl" method="POST">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="purchase_list" :value="quoteMessage">
                            <button class="btn btn-light bmp-outline-action" type="submit"><marketplace-detail-icon name="quote" />{{ labels.company_price }}</button>
                        </form>
                        <a class="btn btn-light bmp-outline-action" :href="catalogUrl" :aria-label="labels.browse_marketplace_catalog">
                            <marketplace-detail-icon name="catalog" />{{ labels.catalog }}
                        </a>
                        <button v-if="product.add" class="btn btn-primary bm-add-button" :class="{ 'is-added': added }" type="button"
                            :disabled="busy || !valid" :aria-busy="adding" @click="add">
                            <span v-if="adding" class="bm-add-spinner" aria-hidden="true"></span>
                            <order-icon v-else-if="added" name="check" />
                            <marketplace-detail-icon v-else name="cart" />
                            {{ adding ? labels.adding : added ? labels.added : labels.add }}
                        </button>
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
    `},V={q:"",category:"",category_id:"",brand:"",supplier:"",source:"",availability:"",min:"",max:"",collection:"",sort:"recommended"},Te={components:{OrderIcon:ee,MarketplaceCart:Ce,MarketplaceProduct:we,MarketplaceProductDetails:Se},props:{config:{type:Object,required:!0}},setup({config:l}){const{labels:n}=l,e=r(null),a=r(l.initial),u=r({...V,...l.initial?.filters}),p=r(u.value.q),v=r("grid"),s=r(!1),h=r(""),f=r(l.cart),U=r(null),q=r(!1),k=r(""),x=r(null),w=r(null),c=r(""),S=r(""),T=r(null),O=r(null);let z,g,d,E;const C=new Intl.NumberFormat(l.locale),K=new Intl.NumberFormat(l.locale,{minimumFractionDigits:2,maximumFractionDigits:2}),$={format:t=>K.format(t/100),symbol:l.currency,label:n.currency},A=[{id:"",label:n.all},{id:"new",label:n.new_arrivals},{id:"best",label:n.best_sellers}],H=["recommended","name","price_low","price_high","newest"],D=m(()=>A.find(t=>t.id===u.value.collection)?.label??n.all),j=m(()=>new Map((f.value?.lines??[]).map(t=>[t.id,t.quantity]))),F=m(()=>Object.keys(V).some(t=>t!=="collection"&&t!=="sort"&&u.value[t]!==""));function te(t){return Object.fromEntries(Object.keys(V).map(o=>[o,t.get(o)??V[o]]))}async function Z(t,o=1,b="push"){clearTimeout(z),g?.abort();const P=new AbortController;g=P,u.value={...t},s.value=!0,h.value="";const y=ge(l.url,{...t,sort:t.sort==="recommended"?"":t.sort,page:o>1?o:""});try{const B=await Y(y,{signal:P.signal});if(P.signal.aborted)return;a.value=B,u.value={...B.filters};const M=new URL(y);M.searchParams.delete("collection"),b&&M.href!==location.href&&history[b==="replace"?"replaceState":"pushState"](null,"",M)}catch(B){B.name!=="AbortError"&&(h.value=oe(B,n))}finally{g===P&&(s.value=!1)}}function Q(t,o=1){Z({...u.value,q:p.value.trim(),...t},o)}function ae(){clearTimeout(z),z=setTimeout(()=>Z({...u.value,q:p.value.trim()},1,"replace"),300)}function le(){p.value="",Z({...V,collection:u.value.collection,sort:u.value.sort})}function re(t){Q({collection:t,sort:"recommended"})}function ie(t){Q({},t),e.value?.scrollIntoView({block:"start"})}function G(){const t=new URL(location.href),o=te(t.searchParams);o.collection=t.searchParams.get("collection")??u.value.collection,p.value=o.q,Z(o,Number(t.searchParams.get("page")||1),null)}async function ce(t){c.value="",O.value=t,await ue(),T.value.showModal()}function W(){if(!d||!f.value)return;const t=d.querySelector(".cart-count"),o=f.value.count;if(!o){t?.remove();return}const b=t??Object.assign(document.createElement("span"),{className:"cart-count"});b.textContent=C.format(o),t||d.append(b)}function J(t){t.button!==0||t.metaKey||t.ctrlKey||t.shiftKey||t.altKey||(t.preventDefault(),U.value?.open())}async function i(t,o,b,P){if(q.value)return!1;q.value=!0,c.value="";try{const y=o==="GET"?void 0:typeof b=="object"?b:{quantity:b};return f.value=await Y(t,{method:o,body:y,csrfToken:l.csrf}),P&&(S.value={message:P,id:Date.now()}),W(),!0}catch(y){return c.value=oe(y,n),!1}finally{q.value=!1}}function _(t){if(matchMedia("(prefers-reduced-motion: reduce)").matches)return;const o=document.querySelector(".buyer-marketplace"),b=pe=>pe.top>=0&&pe.bottom<=window.innerHeight,P=d,y=P?.getBoundingClientRect();if(P?.animate([{transform:"scale(1)"},{transform:"scale(1.12)"},{transform:"scale(1)"}],{duration:430,delay:t&&y&&b(y)?340:0}),!t||!y||!b(y)||!o)return;const{element:B,rect:M}=t,N=document.createElement("span");N.className="bm-cart-flight",N.setAttribute("aria-hidden","true"),N.style.left=M.left+M.width/2+"px",N.style.top=M.top+M.height/2+"px",N.append(B),o.append(N);const be=y.left+y.width/2-M.left-M.width/2,me=y.top+y.height/2-M.top-M.height/2;N.animate([{transform:"translate(-50%, -50%) scale(1)",opacity:1},{transform:`translate(calc(-50% + ${be*.55}px), calc(-50% + ${me*.55-38}px)) scale(.72)`},{transform:`translate(calc(-50% + ${be}px), calc(-50% + ${me}px)) scale(.24)`,opacity:0}],{duration:470,easing:"cubic-bezier(.35,.05,.23,1)"}).finished.then(()=>N.remove(),()=>N.remove())}async function X(t,o,b){if(q.value)return;const P=b?.closest(".bm-product, .bmp-hero")?.querySelector(".boc-thumb"),y=P&&!T.value?.open?{element:P.cloneNode(!0),rect:P.getBoundingClientRect()}:null;clearTimeout(E),w.value=null,x.value=t.id;const B=await i(t.add,"POST",o,n.added);x.value=null,B&&(w.value=t.id,_(y),E=setTimeout(()=>{w.value=null},1600))}function R(){k.value="",i(l.cartUrl,"GET")}async function I(t,o){const b=Number(o);if(!Number.isSafeInteger(b)||o===""||b!==0&&(!t.product||b<t.product.minimum||b>t.product.maximum)){c.value=n.invalid_quantity;return}k.value="",await i(t.update,"PATCH",b)&&(k.value=b?n.cart_updated:n.cart_removed)}async function L(t){k.value="",await i(l.cartRemoveUrl,"DELETE",t)&&(k.value=t.clear?n.cart_cleared:n.cart_selected_removed)}return _e(()=>{const t=new URL(location.href);!l.product&&t.searchParams.has("collection")&&(t.searchParams.delete("collection"),history.replaceState(history.state,"",t)),l.product||window.addEventListener("popstate",G),l.canBuy&&(d=document.querySelector(".buyer-body .workspace-cart-link"),d?.addEventListener("click",J),W())}),Pe(()=>{window.removeEventListener("popstate",G),d?.removeEventListener("click",J),clearTimeout(z),clearTimeout(E),g?.abort()}),{labels:n,results:e,listing:a,filters:u,search:p,layout:v,loading:s,listingError:h,cart:f,cartPanel:U,cartBusy:q,cartNotice:k,addingProduct:x,addedProduct:w,cartError:c,notice:S,quickDialog:T,quickProduct:O,number:C.format,amountProps:$,collections:A,sorts:H,collectionTitle:D,cartQuantities:j,hasCriteria:F,apply:Q,scheduleSearch:ae,clear:le,showCollection:re,showPage:ie,quickView:ce,addProduct:X,refreshCart:R,updateCart:I,removeCartItems:L}},template:`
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
                    :error="cartError" :notice="notice" @add="addProduct" />
                <section v-if="config.related?.length" class="bmp-related">
                    <h2>{{ config.relatedLabel }}</h2>
                    <div class="bm-product-grid">
                        <marketplace-product v-for="product in config.related" :key="product.id" :product="product" :labels="labels"
                            :amount-props="amountProps" :number="number" :fallback-art="config.art[product.illustration]"
                            :in-cart="cartQuantities.get(product.id) || 0" :busy="cartBusy"
                            :adding="addingProduct === product.id" :added="addedProduct === product.id" @quick="quickView" @add="addProduct" />
                    </div>
                </section>
            </div>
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
                            :adding="addingProduct === product.id" :added="addedProduct === product.id" @quick="quickView" @add="addProduct" />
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
                        :busy="cartBusy" :adding="addingProduct === quickProduct.id" :added="addedProduct === quickProduct.id" :detail="true" @add="addProduct" />
                </section>
            </dialog>

            <marketplace-cart v-if="config.canBuy" ref="cartPanel" :cart="cart" :labels="labels" :amount-props="amountProps"
                :number="number" :checkout="config.cartUrl" :marketplace-url="config.url" :busy="cartBusy" :error="cartError"
                :notice="cartNotice" @open="refreshCart" @update="updateCart" @remove-items="removeCartItems" />
        </div>
    `},ne=document.getElementById("buyer-marketplace"),ve=document.getElementById("buyer-marketplace-config");if(ne&&ve){const l=JSON.parse(ve.textContent),n=xe(Te,{config:l});n.config.errorHandler=e=>{console.error(e);const a=Object.assign(document.createElement("p"),{className:"alert alert-error",textContent:l.labels.request_error});a.setAttribute("role","alert"),ne.replaceChildren(a)},n.mount(ne)}
