import"./vue.esm-bundler-tQXDEWSY.js";import{r as ee,c as ve}from"./api-CVzQe9es.js";import{b as fe}from"./buyer-marketplace-BSvsZnGa.js";import{c as ge,w as te,a,b as ye,r as le}from"./runtime-dom.esm-bundler-CR9juz1X.js";import"./OrderAmount-B5ljwQJN.js";import"./OrderIcon-CPVEZr7w.js";import"./ProductThumb-xoe2kOPc.js";const c=JSON.parse(document.getElementById("promotion-config").textContent),m=c.labels,ae=(s="")=>c.url.replace(/\/$/,"")+s,N=(s,p)=>ee(ae(s),{csrfToken:c.csrf,...p}),w=s=>Object.values(s.errors??{}).flat()[0]||m.request_error,K=(s,p,d)=>ee(ve(ae(s),p),{signal:d}),H=()=>({q:"",type:"",status:"",from:"",to:""}),M=()=>({type:"percentage",translations:{en:{name:"",description:""},ar:{name:"",description:""}},starts_at:"",ends_at:"",show_badge:!0,targets:{mode:"selected",products:[],categories:[],brands:[],excluded:[]},audience:{mode:"all",companies:[],groups:[]},rules:{value:null,min_qty:null,min_order:null,max_discount:null,buy_qty:null,free_qty:null,stack:!1,exclude_promoted:!1},priority:0,usage_limit:null,buyer_limit:null,step:1}),he=["details","select_products","discount_rules","review"],_e=new Intl.NumberFormat(c.locale,{style:"currency",currency:"SAR",currencyDisplay:"code"}),se=new Intl.NumberFormat(c.locale),U=c.timezone,we=new Intl.DateTimeFormat(c.locale,{dateStyle:"medium",timeStyle:"short",timeZone:U}),ke=new Intl.DateTimeFormat("en-US",{timeZone:U,hourCycle:"h23",year:"numeric",month:"2-digit",day:"2-digit",hour:"2-digit",minute:"2-digit",second:"2-digit"});function xe(s){const p=new Date(s+"Z"),d=Object.fromEntries(ke.formatToParts(p).map(y=>[y.type,y.value])),v=Date.UTC(d.year,d.month-1,d.day,d.hour,d.minute,d.second)-p.getTime();return new Date(p.getTime()-v)}function X(s){return s?new Intl.DateTimeFormat("sv-SE",{timeZone:U,year:"numeric",month:"2-digit",day:"2-digit",hour:"2-digit",minute:"2-digit"}).format(new Date(s)).replace(" ","T"):""}const E=s=>se.format(s),Y=s=>_e.format(s/100),qe=s=>s?we.format(new Date(s)):"—",Pe={format:s=>se.format(s/100),symbol:c.currency,label:"SAR"},Se={props:["kind","selected","disabled"],emits:["update"],setup(s,{emit:p}){const d=a(""),v=a([]),y=le({}),k=a(1),b=a(!1),n=a(""),f=a(!0);let g=0;async function x(u=1){const h=++g;n.value="",f.value=!0;try{const _=await K("/options",{kind:s.kind,q:d.value.trim(),page:u});if(h!==g)return;v.value=_.data,k.value=u,b.value=!!_.next_page_url;for(const q of v.value)y[q.id]=q.name}catch(_){h===g&&(n.value=w(_))}finally{h===g&&(f.value=!1)}}function T(u){p("update",s.selected.includes(u)?s.selected.filter(h=>h!==u):[...s.selected,u])}return te(()=>s.kind,()=>{d.value="",x()},{immediate:!0}),{labels:m,term:d,rows:v,names:y,page:k,more:b,error:n,loading:f,load:x,toggle:T}},template:`
        <section class="po-picker">
            <h3>{{ labels[kind] }}</h3>
            <div v-if="selected.length" class="po-tags">
                <button v-for="id in selected" :key="id" type="button" :disabled="disabled" @click="toggle(id)">{{ names[id] || id }} <span aria-hidden="true">×</span></button>
            </div>
            <div class="po-search"><input type="search" v-model="term" :aria-label="labels.find_options" :placeholder="labels.find_options" @keydown.enter.prevent="load()">
                <button type="button" class="btn btn-light" @click="load()">{{ labels.filter }}</button></div>
            <p v-if="loading" role="status">{{ labels.loading }}</p>
            <p v-else-if="error" role="alert">{{ error }}</p>
            <div v-else class="po-choices">
                <label v-for="row in rows" :key="row.id"><input type="checkbox" :checked="selected.includes(row.id)" :disabled="disabled" @change="toggle(row.id)"> {{ row.name }}</label>
                <p v-if="!rows.length">{{ labels.no_results }}</p>
            </div>
            <div v-if="page > 1 || more" class="po-actions">
                <button type="button" class="btn btn-light" :disabled="page === 1 || loading" @click="load(page-1)">{{ labels.previous }}</button>
                <button type="button" class="btn btn-light" :disabled="!more || loading" @click="load(page+1)">{{ labels.next }}</button>
            </div>
        </section>`},Ee={components:{Picker:Se,MarketplaceProduct:fe},setup(){const s=le(H()),p=a({}),d=a([]),v=a(1),y=a(1),k=a(!1),b=a(!1),n=a(""),f=a(""),g=a("list"),x=a(!1),T=a(""),u=a([]),h=a(1),_=a(!1),q=a(!1),$=a(""),i=a(M()),O=a(null),I=a(""),P=a(1),D=a({}),L=a(!1),j=a(null),A=a(null),W=["value","min_order","max_discount"],B=ye(()=>u.value.length&&u.value.every(e=>i.value.targets.products.includes(e.id))),V=a({});let z=0,F=0;const oe=(e,t)=>e==="bogo"?t.buy_qty&&t.free_qty?`${E(t.buy_qty)} + ${E(t.free_qty)}`:"—":t.value?["percentage","bulk"].includes(e)?new Intl.NumberFormat(c.locale,{style:"percent",maximumFractionDigits:2}).format(t.value/1e4):Y(t.value):"—",ie=e=>e.mode==="all"?m.eligible_catalog:[[e.products,m.product],[e.categories,m.categories],[e.brands,m.brands]].filter(([t])=>t.length).map(([t,l])=>`${E(t.length)} ${l}`).join(" · ")||"—",re=e=>e.mode==="all"?m.all_buyers:`${m[e.mode]} · ${E(e[e.mode].length)}`;function J(){const e=JSON.parse(JSON.stringify(i.value));delete e.id,delete e.status;for(const t of["starts_at","ends_at"])e[t]=e[t]?xe(e[t]).toISOString():null;for(const t of Object.keys(e.rules)){if(typeof e.rules[t]=="boolean")continue;const l=e.rules[t];e.rules[t]=l===""||l==null?null:W.includes(t)?Math.round(l*100):Number(l)}e.type==="bogo"?e.rules.value=null:e.rules.buy_qty=e.rules.free_qty=null;for(const t of["usage_limit","buyer_limit"])e[t]===""&&(e[t]=null);return e}async function S(e=1,t=!1){const l=++z;k.value=!0,n.value="";const o=t?{...s}:V.value;try{const r=await K("",{...o,page:e});if(l!==z)return;if(e>r.offers.last_page)return S(r.offers.last_page,t);V.value=o,p.value=r.counts,d.value=r.offers.data,v.value=r.offers.current_page,y.value=r.offers.last_page}catch(r){l===z&&(n.value=w(r))}finally{l===z&&(k.value=!1)}}async function R(e=1){const t=++F;q.value=!0,$.value="";try{const l=await K("/products",{q:T.value.trim(),page:e});if(t!==F)return;u.value=l.data,h.value=e,_.value=!!l.next_page_url}catch(l){t===F&&($.value=w(l))}finally{t===F&&(q.value=!1)}}function Q(e,t){const l=i.value.targets[t];l.includes(e)?i.value.targets[t]=l.filter(o=>o!==e):l.length<500&&(i.value.targets[t]=[...l,e])}function ne(){const e=B.value;for(const t of u.value)i.value.targets.products.includes(t.id)===e&&Q(t.id,"products")}function Z(e,t=!1){x.value=t,i.value=e,O.value=null,P.value=1,D.value={},I.value="",n.value="",f.value="",g.value="wizard",window.scrollTo(0,0),e.step===2&&!t&&R()}function de(){let e=M();try{e=JSON.parse(sessionStorage.getItem(c.storageKey+":new"))||e}catch{}Z(e)}async function G(e,t=!1){b.value=!0,n.value="";try{const l=await N("/"+e.id),o=M();o.translations=l.translations;for(const r of["type","targets","audience","priority","show_badge","usage_limit","buyer_limit"])o[r]=l[r];o.rules={...o.rules,...l.rules};for(const r of W)o.rules[r]!=null&&(o.rules[r]/=100);if(o.starts_at=X(l.starts_at),o.ends_at=X(l.ends_at),o.step=t?4:l.status==="draft"?l.step:1,Object.assign(o,{id:l.id,status:l.status,revision:l.revision}),!t)try{const r=JSON.parse(sessionStorage.getItem(c.storageKey+":"+e.id));r?.revision===l.revision&&Object.assign(o,r)}catch{}Z(o,t)}catch(l){n.value=w(l)}finally{b.value=!1}}function ce(e){if(n.value="",e>i.value.step&&i.value.step===1&&(!i.value.translations.en.name||!i.value.translations.ar.name||!i.value.starts_at||!i.value.ends_at||i.value.ends_at<=i.value.starts_at)){n.value=m.required;return}i.value.step=e,P.value=1,e===2&&!u.value.length&&R()}te([i,P],([e],t,l)=>{if(g.value!=="wizard")return;if(!x.value)try{sessionStorage.setItem(c.storageKey+":"+(e.id??"new"),JSON.stringify(e))}catch{}if(e.step===1)return;const o=new AbortController;L.value=!0,I.value="";const r=setTimeout(async()=>{try{const C=await N("/preview",{method:"POST",body:{...J(),page:P.value},signal:o.signal});o.signal.aborted||(O.value=C)}catch(C){o.signal.aborted||(I.value=w(C),O.value=null)}finally{o.signal.aborted||(L.value=!1)}},250);l(()=>{clearTimeout(r),o.abort()})},{deep:!0,flush:"post"});async function ue(e=!1){if(b.value)return;const t=i.value.id;b.value=!0,n.value="",D.value={},f.value="";try{const l=await N(t?"/"+t:"",{method:t?"PUT":"POST",body:{...J(),publish:e}});try{sessionStorage.removeItem(c.storageKey+":"+(t??"new"))}catch{}e?(g.value="list",await S()):(i.value.id=l.id,i.value.status=l.status,i.value.revision=l.revision),f.value=m.saved}catch(l){n.value=w(l),D.value=l.errors??{}}finally{b.value=!1}}function pe(e,t){j.value={row:e,operation:t},A.value.showModal()}async function me(){const{row:e,operation:t}=j.value;A.value.close(),n.value="",b.value=!0;try{const l=t==="delete"?"":"/"+t,o=await N("/"+e.id+l,{method:t==="delete"?"DELETE":"POST",body:{revision:e.revision}});t==="duplicate"?await G(o):await S(v.value),f.value=m.saved}catch(l){n.value=w(l)}finally{b.value=!1}}function be(e){const t=e.promotion?{offers:[e.promotion]}:null;return{...e,price:e.promotionalPrice,basePrice:e.originalPrice,promotion:t,add:!0}}return S(),{config:c,labels:m,steps:he,filters:s,counts:p,rows:d,current:v,last:y,loading:k,busy:b,error:n,notice:f,view:g,readonly:x,productTerm:T,productRows:u,productPage:h,productMore:_,productLoading:q,productError:$,form:i,preview:O,previewError:I,previewLoading:L,previewPage:P,fieldErrors:D,confirmation:A,action:j,allSelected:B,offerValue:oe,selection:ie,audience:re,date:qe,money:Y,number:E,amountProps:Pe,load:S,products:R,toggle:Q,togglePage:ne,create:de,edit:G,go:ce,save:ue,confirm:pe,applyAction:me,emptyFilters:H,card:be,payload:J}},template:`
        <div class="po-workspace">
            <header class="po-title">
                <div><button v-if="view==='wizard'" class="po-back" @click="view='list'; load()">{{ labels.back }}</button>
                    <div class="po-title-text"><span class="po-emblem" aria-hidden="true">%</span>
                    <div><h1>{{ view==='list' ? labels.title : readonly ? labels.view + ' · ' + labels.offer : form.id ? labels.edit + ' · ' + labels.offer : labels.create }}</h1>
                    <p>{{ view==='list' ? labels.intro : labels[['details_help','products_help','rules_help','review_help'][form.step-1]] }}</p></div></div>
                </div>
                <button v-if="view==='list' && config.permissions.create" class="btn btn-primary" @click="create">{{ labels.create }}</button>
            </header>
            <p v-if="error" class="po-alert" role="alert">{{ error }}</p>
            <p v-if="notice" class="po-notice" role="status">{{ notice }}</p>
            <template v-if="view==='list'">
                <div class="po-metrics">
                    <button v-for="status in ['total','active','scheduled','draft','expired']" :key="status" class="po-panel"
                        :class="{ 'po-current': filters.status===status }" @click="filters.status=status==='total'?'':status;load(1,true)">
                        <span>{{ labels[status] }}</span><strong>{{ counts[status] == null ? '—' : number(counts[status]) }}</strong>
                    </button>
                </div>
                <form class="po-filters" @submit.prevent="load(1,true)">
                    <input type="search" v-model="filters.q" maxlength="150" :placeholder="labels.search" :aria-label="labels.search">
                    <select v-model="filters.type" :aria-label="labels.type"><option value="">{{ labels.type }}</option><option v-for="type in config.types" :key="type" :value="type">{{ labels[type] }}</option></select>
                    <select v-model="filters.status" :aria-label="labels.status"><option value="">{{ labels.status }}</option><option v-for="status in config.statuses" :key="status" :value="status">{{ labels[status] }}</option></select>
                    <label>{{ labels.from }}<input type="date" v-model="filters.from"></label>
                    <label>{{ labels.to }}<input type="date" v-model="filters.to"></label>
                    <button class="btn btn-light" type="button" @click="Object.assign(filters,emptyFilters());load(1,true)">{{ labels.reset }}</button>
                    <button class="btn btn-primary" type="submit">{{ labels.filter }}</button>
                </form>
                <div v-if="loading" class="po-panel po-skeleton" :aria-label="labels.loading"><i v-for="n in 5" :key="n"></i></div>
                <div v-else-if="rows.length" class="po-panel po-table">
                    <table><thead><tr><th>{{ labels.offer }}</th><th>{{ labels.type }}</th><th>{{ labels.value }}</th><th>{{ labels.products }}</th>
                        <th>{{ labels.validity }}</th><th>{{ labels.usage }}</th><th>{{ labels.status }}</th><th>{{ labels.actions }}</th></tr></thead>
                    <tbody><tr v-for="row in rows" :key="row.id">
                        <td><strong>{{ row.name || labels.unnamed }}</strong></td><td>{{ labels[row.type] }}</td><td>{{ offerValue(row.type,row.rules) }}</td>
                        <td>{{ selection(row.targets) }}</td><td><small>{{ date(row.starts_at) }}<br>{{ date(row.ends_at) }}</small></td>
                        <td>{{ number(row.usage_count) }} / {{ row.usage_limit ? number(row.usage_limit) : labels.unlimited }}</td>
                        <td><span class="po-status" :class="'po-'+row.status">{{ labels[row.status] }}</span></td>
                        <td><details class="po-row-actions"><summary>{{ labels.actions }}</summary><div>
                            <button @click="edit(row,true)" :disabled="busy">{{ labels.view }}</button>
                            <button v-if="config.permissions.edit" @click="edit(row)" :disabled="busy">{{ labels.edit }}</button>
                            <button v-if="config.permissions.create" @click="confirm(row,'duplicate')" :disabled="busy">{{ labels.duplicate }}</button>
                            <button v-if="config.permissions.publish && row.status==='inactive'" @click="confirm(row,'activate')" :disabled="busy">{{ labels.activate }}</button>
                            <button v-if="config.permissions.publish && ['active','scheduled'].includes(row.status)" @click="confirm(row,'deactivate')" :disabled="busy">{{ labels.deactivate }}</button>
                            <button v-if="config.permissions.delete" @click="confirm(row,'delete')" :disabled="busy">{{ labels.delete }}</button>
                        </div></details></td>
                    </tr></tbody></table>
                </div>
                <div v-else class="po-panel po-empty"><span class="po-emblem" aria-hidden="true">%</span><h2>{{ labels.empty }}</h2>
                    <p>{{ labels.empty_intro }}</p><button v-if="config.permissions.create && !counts.total" class="btn btn-primary" @click="create">{{ labels.first }}</button></div>
                <div v-if="last>1" class="po-actions po-pagination"><button class="btn btn-light" :disabled="current<=1 || loading" @click="load(current-1)">{{ labels.previous }}</button>
                    <span>{{ labels.page }} {{ number(current) }} / {{ number(last) }}</span><button class="btn btn-light" :disabled="current>=last || loading" @click="load(current+1)">{{ labels.next }}</button></div>
            </template>
            <template v-else>
                <nav class="po-steps" :aria-label="labels.create">
                    <button v-for="(step,i) in steps" :key="step" :class="{ 'po-current': form.step===i+1, 'po-done': form.step>i+1 }"
                        :aria-current="form.step===i+1 ? 'step' : undefined" :disabled="readonly || i+1>form.step" @click="go(i+1)">
                        <span>{{ number(i+1) }}</span>{{ labels[step] }}</button>
                </nav>
                <div class="po-wizard">
                    <article class="po-panel po-form">
                        <h2>{{ labels[steps[form.step-1]] }}</h2>
                        <p class="po-muted">{{ labels[['details_help','products_help','rules_help','review_help'][form.step-1]] }}</p>
                        <template v-if="form.step===1">
                            <div class="po-fields">
                                <label>{{ labels.name_en }}<input v-model="form.translations.en.name" maxlength="160"><small v-if="fieldErrors['translations.en.name']" class="po-field-error">{{ fieldErrors['translations.en.name'][0] }}</small></label>
                                <label>{{ labels.name_ar }}<input v-model="form.translations.ar.name" dir="rtl" maxlength="160"></label>
                                <label>{{ labels.description_en }}<textarea v-model="form.translations.en.description" maxlength="2000" rows="3"></textarea></label>
                                <label>{{ labels.description_ar }}<textarea v-model="form.translations.ar.description" dir="rtl" maxlength="2000" rows="3"></textarea></label>
                                <label class="po-wide">{{ labels.type }}<select v-model="form.type"><option v-for="type in config.types" :key="type" :value="type">{{ labels[type] }}</option></select></label>
                                <label>{{ labels.starts_at }}<input type="datetime-local" v-model="form.starts_at"></label>
                                <label>{{ labels.ends_at }}<input type="datetime-local" v-model="form.ends_at"><small v-if="fieldErrors.ends_at" class="po-field-error">{{ fieldErrors.ends_at[0] }}</small></label>
                            </div>
                            <p class="po-muted">{{ labels.timezone }}</p><label class="po-toggle"><input type="checkbox" v-model="form.show_badge">{{ labels.show_badge }}</label>
                        </template>
                        <template v-if="form.step===2">
                            <label class="po-field">{{ labels.target_mode }}<select v-model="form.targets.mode">
                                <option value="selected">{{ labels.selected_scope }}</option><option value="all">{{ labels.eligible_catalog }}</option></select></label>
                            <div v-if="form.targets.mode==='selected'" class="po-fields po-targets">
                                <picker kind="categories" :selected="form.targets.categories" @update="form.targets.categories=$event"/>
                                <picker kind="brands" :selected="form.targets.brands" @update="form.targets.brands=$event"/>
                            </div>
                            <form class="po-search" @submit.prevent="products()"><input type="search" v-model="productTerm" :placeholder="labels.search_product" :aria-label="labels.search_product">
                                <button class="btn btn-light">{{ labels.filter }}</button></form>
                            <p v-if="productLoading" role="status">{{ labels.loading }}</p><p v-else-if="productError" role="alert">{{ productError }}</p>
                            <div v-else class="po-table po-product-table">
                                <table><thead><tr><th v-if="form.targets.mode==='selected'"><input type="checkbox" :checked="allSelected" :aria-label="labels.select_page" @change="togglePage"></th>
                                <th>{{ labels.product }}</th><th>{{ labels.original_price }}</th><th>{{ labels.exclude }}</th></tr></thead>
                                <tbody><tr v-for="product in productRows" :key="product.id">
                                    <td v-if="form.targets.mode==='selected'"><input type="checkbox" :checked="form.targets.products.includes(product.id)" :aria-label="product.name" @change="toggle(product.id,'products')"></td>
                                    <td><div class="po-product"><img v-if="product.image" :src="product.image" loading="lazy" alt="" @error="product.image=null"><div><strong>{{ product.name }}</strong><small><bdi>{{ product.sku }}</bdi></small></div></div></td>
                                    <td>{{ money(product.price) }}</td><td><input type="checkbox" :checked="form.targets.excluded.includes(product.id)" :aria-label="labels.exclude_product+' '+product.name" @change="toggle(product.id,'excluded')"></td></tr></tbody>
                                </table><p v-if="!productRows.length">{{ labels.no_results }}</p>
                            </div>
                            <div class="po-actions po-pagination"><button class="btn btn-light" :disabled="productPage<=1 || productLoading" @click="products(productPage-1)">{{ labels.previous }}</button>
                                <button class="btn btn-light" :disabled="!productMore || productLoading" @click="products(productPage+1)">{{ labels.next }}</button></div>
                        </template>
                        <template v-if="form.step===3">
                            <div class="po-fields">
                                <template v-if="form.type==='bogo'">
                                    <label>{{ labels.buy_qty }}<input type="number" min="1" v-model.number="form.rules.buy_qty"></label>
                                    <label>{{ labels.free_qty }}<input type="number" min="1" v-model.number="form.rules.free_qty"></label>
                                    <p class="po-wide po-muted">{{ labels.bogo_help }}</p>
                                </template>
                                <label v-else>{{ labels.rule_value }} {{ ['bulk','percentage'].includes(form.type) ? '(%)' : '(SAR)' }}
                                    <input type="number" min="0.01" step="0.01" v-model.number="form.rules.value"><small v-if="fieldErrors['rules.value']" class="po-field-error">{{ fieldErrors['rules.value'][0] }}</small></label>
                                <label>{{ labels.min_qty }}<input type="number" :min="form.type==='bulk'?2:1" v-model.number="form.rules.min_qty"></label>
                                <label>{{ labels.min_order }}<input type="number" min="0.01" step="0.01" v-model.number="form.rules.min_order"></label>
                                <label>{{ labels.max_discount }}<input type="number" min="0.01" step="0.01" v-model.number="form.rules.max_discount"></label>
                                <label>{{ labels.usage_limit }}<input type="number" min="1" v-model.number="form.usage_limit"></label>
                                <label>{{ labels.buyer_limit }}<input type="number" min="1" v-model.number="form.buyer_limit"></label>
                                <label>{{ labels.priority }}<input type="number" min="0" max="10000" v-model.number="form.priority"><small v-if="fieldErrors.priority" class="po-field-error">{{ fieldErrors.priority[0] }}</small></label>
                                <label>{{ labels.audience }}<select v-model="form.audience.mode"><option value="all">{{ labels.all_buyers }}</option><option value="companies">{{ labels.companies }}</option><option value="groups">{{ labels.groups }}</option></select></label>
                            </div>
                            <picker v-if="form.audience.mode!=='all'" :kind="form.audience.mode" :selected="form.audience[form.audience.mode]" @update="form.audience[form.audience.mode]=$event"/>
                            <div class="po-toggles"><label class="po-toggle"><input type="checkbox" v-model="form.rules.stack">{{ labels.stack }}</label>
                                <label class="po-toggle"><input type="checkbox" v-model="form.rules.exclude_promoted">{{ labels.exclude_promoted }}</label></div>
                            <p class="po-muted">{{ labels.priority_help }} {{ labels.subtotal_eligibility }}</p>
                        </template>
                        <template v-if="form.step===4">
                            <dl class="po-summary">
                                <div><dt>{{ labels.offer }}</dt><dd>{{ form.translations[config.locale.startsWith('ar')?'ar':'en']?.name || labels.unnamed }}</dd></div>
                                <div><dt>{{ labels.type }}</dt><dd>{{ labels[form.type] }} · {{ offerValue(form.type,payload().rules) }}</dd></div>
                                <div><dt>{{ labels.validity }}</dt><dd>{{ date(payload().starts_at) }} – {{ date(payload().ends_at) }}</dd></div>
                                <div><dt>{{ labels.products }}</dt><dd>{{ selection(form.targets) }}</dd></div>
                                <div><dt>{{ labels.selected_count }}</dt><dd>{{ preview ? number(preview.total) : '—' }}</dd></div>
                                <div><dt>{{ labels.excluded_count }}</dt><dd>{{ number(form.targets.excluded.length) }}</dd></div>
                                <div><dt>{{ labels.audience }}</dt><dd>{{ audience(form.audience) }}</dd></div>
                                <div><dt>{{ labels.min_qty }}</dt><dd>{{ form.rules.min_qty || '—' }}</dd></div>
                                <div><dt>{{ labels.min_order }}</dt><dd>{{ form.rules.min_order ? money(form.rules.min_order*100) : '—' }}</dd></div>
                                <div><dt>{{ labels.max_discount }}</dt><dd>{{ form.rules.max_discount ? money(form.rules.max_discount*100) : '—' }}</dd></div>
                                <div><dt>{{ labels.usage_limit }}</dt><dd>{{ form.usage_limit || labels.unlimited }}</dd></div>
                                <div><dt>{{ labels.buyer_limit }}</dt><dd>{{ form.buyer_limit || labels.unlimited }}</dd></div>
                                <div><dt>{{ labels.priority }}</dt><dd>{{ form.priority }}</dd></div>
                            </dl>
                            <p v-if="form.translations[config.locale.startsWith('ar')?'ar':'en']?.description" class="po-review-description">{{ form.translations[config.locale.startsWith('ar')?'ar':'en'].description }}</p>
                            <p v-if="form.rules.stack">{{ labels.stack }}</p><p v-if="form.rules.exclude_promoted">{{ labels.exclude_promoted }}</p>
                            <p v-if="!readonly && (!form.status || form.status==='draft')" class="po-muted">{{ labels.draft_hint }}</p>
                        </template>
                        <footer v-if="!readonly" class="po-actions po-form-footer">
                            <button v-if="form.step>1" class="btn btn-light" @click="go(form.step-1)">{{ labels.previous }}</button>
                            <button v-if="!form.status || form.status==='draft'" class="btn btn-light" :disabled="busy" @click="save()">{{ labels.save }}</button>
                            <button v-if="form.step<4" class="btn btn-primary" @click="go(form.step+1)">{{ labels.next }}</button>
                            <button v-else-if="config.permissions.publish" class="btn btn-primary" :disabled="busy" @click="save(true)">{{ form.status && form.status!=='draft' ? labels.update : labels.publish }}</button>
                        </footer>
                    </article>
                    <aside class="po-panel po-preview">
                        <header><div><h2>{{ form.step===4 ? labels.buyer_preview : labels.preview }}</h2><p class="po-muted">{{ labels[form.type] }}</p></div>
                            <span class="po-status" :class="'po-'+(form.status || 'draft')">{{ labels[form.status || 'draft'] }}</span></header>
                        <div v-if="form.step===1" class="po-empty po-preview-empty"><span class="po-emblem" aria-hidden="true">%</span><strong>{{ labels.no_products }}</strong><p>{{ labels.no_products_help }}</p></div>
                        <div v-else-if="previewLoading" class="po-skeleton" :aria-label="labels.loading"><i v-for="n in 3" :key="n"></i></div>
                        <p v-else-if="previewError" class="po-alert" role="alert">{{ previewError }}</p>
                        <template v-else-if="preview?.data.length">
                            <p class="po-muted">{{ number(preview.total) }} {{ labels.selected_count }}</p>
                            <div v-if="form.step===4" class="buyer-marketplace po-market-preview">
                                <marketplace-product v-for="item in preview.data" :key="item.id" :product="card(item)" :labels="config.marketLabels"
                                    :amount-props="amountProps" :number="number" :in-cart="0" :busy="true" :preview="true"/>
                            </div>
                            <div v-else v-for="item in preview.data" :key="item.id" class="po-preview-item">
                                <div class="po-product"><img v-if="item.image" :src="item.image" alt="" loading="lazy" @error="item.image=null"><div><strong>{{ item.name }}</strong><small><bdi>{{ item.sku }}</bdi></small></div></div>
                                <div><del v-if="form.step===3 && item.savings">{{ money(item.originalPrice) }}</del><strong>{{ money(form.step===3 ? item.promotionalPrice : item.originalPrice) }}</strong>
                                <small v-if="form.step===3 && item.previewQuantity>1">{{ labels.quantity_preview }} {{ number(item.previewQuantity) }}</small></div>
                            </div>
                            <div v-if="preview.last_page>1" class="po-actions po-pagination">
                                <button class="btn btn-light" :disabled="previewPage<=1" @click="previewPage--">{{ labels.previous }}</button>
                                <button class="btn btn-light" :disabled="previewPage>=preview.last_page" @click="previewPage++">{{ labels.next }}</button>
                            </div>
                        </template>
                        <div v-else class="po-empty po-preview-empty"><strong>{{ labels.no_products }}</strong><p>{{ labels.no_products_help }}</p></div>
                        <dl class="po-summary po-preview-summary">
                            <div><dt>{{ labels.offer_summary }}</dt><dd>{{ labels[form.type] }}</dd></div>
                            <div v-if="form.step>=3"><dt>{{ labels.value }}</dt><dd>{{ offerValue(form.type,payload().rules) }}</dd></div>
                            <div v-if="form.starts_at"><dt>{{ labels.starts_at }}</dt><dd>{{ date(payload().starts_at) }}</dd></div>
                            <div v-if="form.ends_at"><dt>{{ labels.ends_at }}</dt><dd>{{ date(payload().ends_at) }}</dd></div>
                            <div v-if="form.step>=3"><dt>{{ labels.audience }}</dt><dd>{{ audience(form.audience) }}</dd></div>
                        </dl>
                    </aside>
                </div>
            </template>
            <dialog ref="confirmation" class="po-dialog"><h2>{{ labels[action?.operation] }}</h2><p>{{ labels.confirm_action }}</p>
                <div class="po-actions"><button class="btn btn-light" @click="confirmation.close()">{{ labels.cancel }}</button>
                <button class="btn btn-primary" @click="applyAction">{{ labels.confirm }}</button></div></dialog>
        </div>`};ge(Ee).mount("#promotion-workspace");
