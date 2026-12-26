import"./vue.esm-bundler-CeAhnq55.js";import{C as ie}from"./catalogue-workspace-CeACEf8E.js";import{r as V,a as W}from"./api-CVzQe9es.js";import{s as X}from"./toast-D1ExlHhU.js";import{r as l,w as C,c as d,n as re,a as de}from"./runtime-dom.esm-bundler-VbUu4wz_.js";const O=t=>t===null?"":(t/100).toFixed(2),F=t=>t.replace(/[٠-٩]/g,c=>"٠١٢٣٤٥٦٧٨٩".indexOf(c)).replace("٫",".").trim();function H(t){if(!/^\d{1,6}(?:\.\d{1,2})?$/.test(t))return null;const[c,s=""]=t.split(".");return Number(c)*100+Number(s.padEnd(2,"0"))}const ue={props:["product","config","money"],emits:["saved"],setup(t,{emit:c}){const{labels:s,url:g,csrf:w}=t.config,b=l(O(t.product.agreed)),u=l(!1),i=l(""),x=d(()=>{const n=F(b.value);return n!==""&&(H(n)??-1)!==t.product.agreed});C(b,()=>{i.value=""}),C(()=>t.product.agreed,m);async function p(n){if(!u.value){u.value=!0,i.value="";try{const{agreed:y}=await V(`${g}/${t.product.id}/price`,{method:"PUT",csrfToken:w,body:{price:n}});c("saved",y),b.value=O(y),X(y===null?s.cleared:s.saved,{name:t.product.name})}catch(y){i.value=W(y,s)}finally{u.value=!1}}}function f(){if(!x.value)return;const n=H(F(b.value));n?n<(t.product.cost??0)?i.value=s.below_cost.replace(":price",t.money(t.product.cost)):p(O(n)):i.value=s.invalid}function m(){b.value=O(t.product.agreed)}return{labels:s,value:b,saving:u,error:i,changed:x,save:f,send:p,reset:m,placeholder:O(t.product.price)}},template:`
        <form class="bp-field" novalidate @submit.prevent="save">
            <div>
                <input v-model="value" type="text" inputmode="decimal" dir="ltr" maxlength="9" autocomplete="off" :placeholder="placeholder" :readonly="saving"
                    :aria-label="labels.price + ' ' + product.name" :aria-invalid="Boolean(error)" @keydown.esc="reset">
                <button v-if="changed" class="cw-btn cw-primary cw-icon" type="submit" :disabled="saving" :aria-busy="saving" :title="labels.save"
                    :aria-label="labels.save + ' ' + product.name"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg></button>
                <button v-else-if="product.agreed !== null" class="cw-btn cw-icon" type="button" :disabled="saving" :title="labels.clear"
                    :aria-label="labels.clear + ' ' + product.name" @click="send(null)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h11a5 5 0 0 1 0 10H9M4 9l4-4M4 9l4 4"/></svg></button>
            </div>
            <small v-if="error" role="alert">{{ error }}</small>
        </form>
    `},pe={props:["config","number"],emits:["applied"],setup(t,{emit:c,expose:s}){const{labels:g,url:w,csrf:b}=t.config,u=l(null),i=l(null),x=l("update"),p=l([]),f=l(t.config.rules[0]),m=l(""),n=l(null),y=l(!1),M=l(!1),_=l(""),h=d(()=>x.value==="revert"),E=d(()=>Object.keys(n.value?.changed??{}).length),T=d(()=>{if(!n.value)return[];const k=new Map(n.value.skipped.map(o=>[o.id,o.reason]));return p.value.filter(o=>k.has(o.id)).map(o=>({id:o.id,name:o.name,reason:g.reasons[k.get(o.id)]}))});C([f,m],()=>{n.value=null,_.value=""});async function $(k){M.value=!0,_.value="";try{const o=await V(`${w}/prices`,{method:"PATCH",csrfToken:b,body:{ids:p.value.map(q=>q.id),preview:k,...h.value?{rule:"revert"}:{rule:f.value,value:F(m.value)}}});if(n.value=o,k||(y.value=!0,c("applied",o.changed),T.value.length))return;u.value.close(),X((h.value?g.bulk_reverted:g.bulk_saved).replace(":count",t.number(E.value)))}catch(o){_.value=W(o,g)}finally{M.value=!1}}function S(){if(!M.value){if(n.value)return E.value?$(!1):void 0;!h.value&&H(F(m.value))===null?_.value=g.bulk_invalid:$(!0)}}async function I(k,o){x.value=k,p.value=o,m.value="",n.value=null,y.value=!1,_.value="",u.value.showModal(),await re(),h.value?$(!0):i.value.focus()}return s({open:I}),{labels:g,dialog:u,field:i,action:x,products:p,rule:f,value:m,result:n,done:y,busy:M,error:_,reverting:h,count:E,skipped:T,submit:S}},template:`
        <dialog ref="dialog" class="cw-dialog bp-bulk" aria-labelledby="bp-bulk-title" @cancel="busy && $event.preventDefault()">
            <form novalidate @submit.prevent="submit">
                <div class="cw-dialog-head">
                    <h3 id="bp-bulk-title">{{ reverting ? labels.revert_selected : labels.update_selected }} <span class="cw-count cw-total">{{ number(products.length) }}</span></h3>
                    <button class="cw-btn" type="button" :disabled="busy" @click="dialog.close()">{{ labels.close }}</button>
                </div>
                <div v-if="!reverting && !done" class="bp-rule">
                    <label>{{ labels.set_by }}<select v-model="rule" :disabled="busy"><option v-for="item in config.rules" :key="item" :value="item">{{ labels.rules[item] }}</option></select></label>
                    <label>{{ ['percent_off', 'percent_on', 'cost_percent'].includes(rule) ? labels.percentage : labels.amount }}
                        <input ref="field" v-model="value" type="text" inputmode="decimal" dir="ltr" maxlength="9" autocomplete="off" :readonly="busy" :aria-invalid="Boolean(error)"></label>
                </div>
                <div v-if="result" aria-live="polite">
                    <dl class="bp-counts">
                        <dt>{{ done ? (reverting ? labels.reverted : labels.updated) : (reverting ? labels.to_revert : labels.to_change) }}</dt><dd>{{ number(count) }}</dd>
                        <template v-if="!done && result.unchanged"><dt>{{ reverting ? labels.unchanged_revert : labels.unchanged }}</dt><dd>{{ number(result.unchanged) }}</dd></template>
                        <template v-if="skipped.length"><dt>{{ labels.skipped }}</dt><dd>{{ number(skipped.length) }}</dd></template>
                    </dl>
                    <ul v-if="skipped.length" class="bp-skipped" tabindex="0" :aria-label="labels.skipped">
                        <li v-for="item in skipped" :key="item.id"><bdi>{{ item.name }}</bdi><span class="cw-tag cw-rejected">{{ item.reason }}</span></li>
                    </ul>
                </div>
                <p v-if="error" class="cw-error" role="alert">{{ error }}</p>
                <div v-if="!done" class="cw-filter-actions">
                    <button class="cw-btn" type="button" :disabled="busy" @click="dialog.close()">{{ labels.cancel }}</button>
                    <button class="cw-btn cw-primary" type="submit" :disabled="busy || (result && !count)" :aria-busy="busy">{{ result || reverting ? labels.apply : labels.review }}</button>
                </div>
            </form>
        </dialog>
    `},G={product:"name",price:"price",cost:"cost",agreed:"agreed",stock:"stock",added:"addedAt"},ve={components:{CatalogueMultiSelect:ie,BuyerPriceField:ue,BulkPriceDialog:pe},props:{config:{type:Object,required:!0}},setup({config:t}){const{copy:c,labels:s,locale:g}=t,w=l(t.rows),b=l(""),u=l("all"),i={category:l([]),vendor:l([]),brand:l([])},x=l("table"),p=l({column:"added",direction:"desc"}),f=l(25),m=l(1),n=new Intl.Collator(g,{numeric:!0,sensitivity:"base"}),y=new Intl.NumberFormat(g),M=new Intl.NumberFormat(g,{minimumFractionDigits:2,maximumFractionDigits:2}),_=new Intl.DateTimeFormat(g,{dateStyle:"medium"}),h=e=>y.format(e),E=e=>e===null?"—":M.format(e/100),T=e=>_.format(new Date(e)),$=[{id:"product",label:c.product},{id:"identifiers",label:c.identifiers},{id:"category",label:c.category},{id:"vendor",label:c.vendor},{id:"price",label:c.price},t.showCost&&{id:"cost",label:c.cost},{id:"agreed",label:s.price},{id:"stock",label:c.stock},{id:"added",label:s.added_on}].filter(Boolean),S={all:e=>e.addedAt!==null,priced:e=>e.agreed!==null,unused:e=>e.unused},I=d(()=>[{id:"all",label:c.all_products,tone:"cw-total"},{id:"priced",label:s.with_price,tone:"cw-approved"},{id:"unused",label:s.unused,tone:"cw-rejected"}].map(e=>({...e,count:w.value.filter(S[e.id]).length})).filter(e=>e.id!=="unused"||e.count||u.value==="unused")),k=d(()=>Object.entries(i).map(([e,a])=>({field:e,model:a,label:c[e],options:[...new Set(w.value.map(r=>r[e]).filter(Boolean))].sort(n.compare).map(r=>({id:r,name:r}))})).filter(e=>e.options.length)),o=d(()=>Object.entries(i).flatMap(([e,a])=>a.value.map(r=>({label:c[e],value:r,model:a})))),q=d(()=>{const e=b.value.trim().toLocaleLowerCase(),a=G[p.value.column],r=p.value.direction==="asc"?1:-1;return w.value.filter(v=>S[u.value](v)&&Object.entries(i).every(([B,U])=>!U.value.length||U.value.includes(v[B]))&&(!e||[v.name,v.sku,v.barcode,v.category,v.subcategory,v.brand,v.vendor].some(B=>B?.toLocaleLowerCase().includes(e)))).sort((v,B)=>v[a]===null||B[a]===null?(v[a]===null)-(B[a]===null):r*(typeof v[a]=="number"?v[a]-B[a]:n.compare(v[a],B[a])))}),P=l([]),z=d(()=>new Map(w.value.map(e=>[e.id,e])));C([b,u,...Object.values(i),p],()=>{P.value=q.value.map(e=>e.id),m.value=1},{immediate:!0}),C(f,()=>{m.value=1});const D=d(()=>Math.max(1,Math.ceil(P.value.length/f.value))),A=d(()=>(m.value-1)*f.value),N=d(()=>P.value.slice(A.value,A.value+f.value).map(e=>z.value.get(e))),Y=d(()=>{const e=Math.max(1,Math.min(m.value-2,D.value-4));return Array.from({length:Math.min(D.value,5)},(a,r)=>e+r)}),Z=d(()=>c.results.replace(":first",h(A.value+1)).replace(":last",h(A.value+N.value.length)).replace(":total",h(P.value.length)));function ee(e){const a=p.value.column===e&&p.value.direction==="asc";p.value={column:e,direction:a?"desc":"asc"}}function te(e){e.model.value=e.model.value.filter(a=>a!==e.value)}function ae(){b.value="",u.value="all",Object.values(i).forEach(e=>{e.value=[]})}function J(e,a){e.agreed=a,e.unused=!1}const j=l([]),R=l(null),le=d(()=>N.value.length>0&&N.value.every(e=>j.value.includes(e.id))),ce=d(()=>P.value.some(e=>z.value.get(e).agreed!==null));C([b,u,...Object.values(i)],L);function L(){j.value=[]}function ne(e,a){j.value=a?[...new Set([...j.value,...e])]:j.value.filter(r=>!e.includes(r))}function oe(e,a){R.value.open(e,a.map(r=>z.value.get(r)))}function se(e){for(const[a,r]of Object.entries(e))J(z.value.get(Number(a)),r);L()}return{config:t,copy:c,labels:s,products:w,query:b,tab:u,tabs:I,selects:k,chips:o,view:x,sort:p,sorts:G,columns:$,perPage:f,target:m,last:D,pageNumbers:Y,summary:Z,rows:N,number:h,money:E,date:T,sortBy:ee,removeChip:te,clear:ae,saved:J,stockTone:e=>e===null?"":e===0?"cw-rejected":e<=t.lowStock?"cw-pending":"cw-approved",order:P,selected:j,bulk:R,allPage:le,hasPrices:ce,clearSelection:L,toggle:ne,openBulk:oe,applied:se}},template:`
        <section class="cw">
            <header class="cw-heading">
                <div>
                    <nav class="cw-breadcrumb"><a :href="config.buyer.url"><bdi>{{ config.buyer.name }}</bdi></a></nav>
                    <h2>{{ labels.title }}</h2>
                </div>
                <div v-if="config.canEdit && products.length" class="cw-header-actions">
                    <button class="cw-btn" type="button" :disabled="!hasPrices" @click="openBulk('revert', order)">{{ labels.revert_all }}</button>
                    <button class="cw-btn cw-primary" type="button" :disabled="!order.length" @click="openBulk('update', order)">{{ labels.update_all }}</button>
                </div>
            </header>

            <div v-if="!products.length" class="cw-empty"><strong>{{ labels.empty }}</strong></div>
            <template v-else>
                <nav class="cw-tabs" :aria-label="labels.title">
                    <button v-for="item in tabs" :key="item.id" type="button" :aria-pressed="tab === item.id" @click="tab = item.id">
                        {{ item.label }} <span :class="['cw-count', item.tone]">{{ number(item.count) }}</span>
                    </button>
                </nav>

                <div class="cw-toolbar">
                    <label class="cw-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                        <input v-model="query" type="search" :placeholder="copy.search" :aria-label="copy.search" maxlength="160">
                    </label>
                    <div class="cw-quick-filters">
                        <catalogue-multi-select v-for="select in selects" :key="select.field" v-model="select.model.value" :options="select.options" :label="select.label" :copy="copy" />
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
                    <input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage" :aria-label="copy.select_page" @change="toggle(rows.map(row => row.id), $event.target.checked)">
                    <strong>{{ copy.selected.replace(':count', number(selected.length)) }}</strong>
                    <button class="cw-btn" type="button" @click="openBulk('update', selected)">{{ labels.update_selected }}</button>
                    <button class="cw-btn" type="button" @click="openBulk('revert', selected)">{{ labels.revert_selected }}</button>
                    <button v-if="allPage && order.length > selected.length" class="cw-text-button" type="button" @click="selected = [...order]">{{ copy.select_matching.replace(':count', number(order.length)) }}</button>
                    <button class="cw-text-button" type="button" @click="clearSelection">{{ copy.clear_selection }}</button>
                </div>

                <div v-if="!rows.length" class="cw-empty"><strong>{{ copy.no_results }}</strong><p>{{ copy.empty_hint }}</p>
                    <button class="cw-btn" type="button" @click="clear">{{ copy.clear_all }}</button>
                </div>

                <div v-else-if="view === 'table'" class="cw-table-wrap" role="region" tabindex="0" :aria-label="labels.title">
                    <table class="cw-table bp-table">
                        <thead><tr>
                            <th v-if="config.canEdit" class="cw-selection"><input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage && rows.some(row => selected.includes(row.id))"
                                :aria-label="copy.select_page" @change="toggle(rows.map(row => row.id), $event.target.checked)"></th>
                            <th v-for="column in columns" :key="column.id" :data-column="column.id"
                                :aria-sort="sort.column === column.id ? (sort.direction === 'asc' ? 'ascending' : 'descending') : undefined">
                                <button v-if="sorts[column.id]" class="cw-head-sort" type="button" @click="sortBy(column.id)">{{ column.label }} <span aria-hidden="true">{{ sort.column === column.id ? (sort.direction === 'asc' ? '↑' : '↓') : '↕' }}</span></button>
                                <template v-else>{{ column.label }}</template>
                            </th>
                        </tr></thead>
                        <tbody>
                            <tr v-for="product in rows" :key="product.id">
                                <td v-if="config.canEdit"><input type="checkbox" :checked="selected.includes(product.id)" :aria-label="labels.select_product.replace(':name', product.name)" @change="toggle([product.id], $event.target.checked)"></td>
                                <td data-column="product"><div class="cw-product-cell">
                                    <div class="cw-thumb">
                                        <img v-if="product.image" :src="product.image" alt="" loading="lazy" @error="$event.target.hidden = true">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                                    </div>
                                    <strong class="cw-product-name" dir="auto">{{ product.name }}</strong>
                                </div></td>
                                <td data-column="identifiers"><div class="cw-identifiers"><bdi>{{ product.sku }}</bdi><small v-if="product.barcode" dir="ltr">{{ product.barcode }}</small></div></td>
                                <td data-column="category">{{ product.category || '—' }}<template v-if="product.subcategory"> › {{ product.subcategory }}</template></td>
                                <td data-column="vendor">{{ product.vendor || '—' }}</td>
                                <td data-column="price"><strong class="cw-price"><bdi>{{ money(product.price) }}</bdi></strong></td>
                                <td v-if="config.showCost" data-column="cost"><bdi>{{ money(product.cost) }}</bdi></td>
                                <td data-column="agreed">
                                    <buyer-price-field v-if="config.canEdit" :product="product" :config="config" :money="money" @saved="saved(product, $event)" />
                                    <strong v-else class="cw-price"><bdi>{{ money(product.agreed) }}</bdi></strong>
                                    <span v-if="product.unused" class="cw-tag cw-rejected bp-tag" :title="labels.unused_hint">{{ labels.unused }}</span>
                                </td>
                                <td data-column="stock"><span :class="['cw-tag', stockTone(product.stock)]">{{ product.stock === null ? copy.unknown_stock : number(product.stock) }}</span></td>
                                <td data-column="added"><time v-if="product.addedAt" :datetime="product.addedAt">{{ date(product.addedAt) }}</time><span v-else class="cw-tag">{{ labels.not_listed }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="cw-grid">
                    <article v-for="product in rows" :key="product.id" class="cw-card">
                        <div class="cw-visual">
                            <input v-if="config.canEdit" type="checkbox" :checked="selected.includes(product.id)" :aria-label="labels.select_product.replace(':name', product.name)" @change="toggle([product.id], $event.target.checked)">
                            <img v-if="product.image" :src="product.image" alt="" loading="lazy" @error="$event.target.hidden = true">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                        </div>
                        <div class="cw-card-body">
                            <strong class="cw-product-name" dir="auto">{{ product.name }}</strong>
                            <div class="cw-card-fields"><bdi>{{ product.sku }}</bdi><span>{{ product.category }}</span><span v-if="product.vendor">{{ product.vendor }}</span></div>
                            <dl class="cw-price-lines">
                                <dt>{{ copy.price }}</dt><dd><bdi>{{ money(product.price) }}</bdi></dd>
                                <template v-if="config.showCost"><dt>{{ copy.cost }}</dt><dd><bdi>{{ money(product.cost) }}</bdi></dd></template>
                                <dt>{{ labels.price }}</dt><dd v-if="!config.canEdit"><bdi>{{ money(product.agreed) }}</bdi></dd>
                            </dl>
                            <buyer-price-field v-if="config.canEdit" :product="product" :config="config" :money="money" @saved="saved(product, $event)" />
                            <span v-if="product.unused" class="cw-tag cw-rejected" :title="labels.unused_hint">{{ labels.unused }}</span>
                        </div>
                    </article>
                </div>

                <footer v-if="rows.length" class="cw-footer">
                    <p>{{ summary }}</p>
                    <div><label>{{ copy.rows_per_page }} <select v-model.number="perPage"><option v-for="size in [25, 50, 100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
                        <div v-if="last > 1" class="cw-pagination">
                            <button class="cw-btn" type="button" :disabled="target === 1" :aria-label="copy.previous" @click="target--">‹</button>
                            <button v-for="item in pageNumbers" :key="item" :class="['cw-btn', { 'cw-primary': item === target }]" type="button"
                                :aria-current="item === target ? 'page' : undefined" @click="target = item">{{ number(item) }}</button>
                            <button class="cw-btn" type="button" :disabled="target === last" :aria-label="copy.next" @click="target++">›</button>
                        </div>
                    </div>
                </footer>
                <bulk-price-dialog v-if="config.canEdit" ref="bulk" :config="config" :number="number" @applied="applied" />
            </template>
        </section>
    `},K=document.getElementById("admin-buyer-prices"),Q=document.getElementById("admin-buyer-prices-data");K&&Q&&de(ve,{config:JSON.parse(Q.textContent)}).mount(K);
