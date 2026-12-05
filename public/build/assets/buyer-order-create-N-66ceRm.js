import"./vue.esm-bundler-tQXDEWSY.js";import{r as H,c as ae,a as A}from"./api-CVzQe9es.js";import{O as D}from"./OrderAmount-B5ljwQJN.js";import{O as $}from"./OrderIcon-D5NFyBJY.js";import{P as K}from"./ProductThumb-cU52atuM.js";import{f as R,a as s,w as le,b as q,n as se,c as ie}from"./runtime-dom.esm-bundler-CR9juz1X.js";const ne={props:["lines","labels","amountProps","errors","editable","number","busy"],emits:["quantity","remove"],components:{OrderAmount:D,OrderIcon:$,ProductThumb:K},template:`
        <div class="boc-lines">
            <div class="boc-lines-heading" aria-hidden="true">
                <span>{{ labels.product }}</span><span>{{ labels.unit_price }}</span><span>{{ labels.quantity }}</span>
                <span>{{ labels.line_total }}</span><span></span>
            </div>
            <div class="boc-line" v-for="line in lines" :key="line.id">
                <div class="boc-line-product">
                    <product-thumb :image="line.product?.image" />
                    <div><strong><bdi>{{ line.product?.name || labels.unavailable }}</bdi></strong>
                        <small v-if="line.product"><bdi>{{ line.product.sku }}</bdi><span v-if="line.product.unit"> · {{ line.product.unit }}</span></small>
                    </div>
                </div>
                <div><span class="boc-mobile-label">{{ labels.unit_price }}</span>
                    <order-amount v-if="line.product" :amount="line.product.price" v-bind="amountProps" />
                </div>
                <div><span class="boc-mobile-label">{{ labels.quantity }}</span>
                    <div v-if="editable && line.product" class="boc-qty">
                        <button type="button" :aria-label="labels.decrease" :disabled="busy || Number(line.quantity) <= line.product.minimum"
                            @click="$emit('quantity', line.id, Number(line.quantity) - 1)">−</button>
                        <input type="number" inputmode="numeric" :aria-label="labels.quantity + ' ' + line.product.name" step="1"
                            :min="line.product.minimum" :max="line.product.maximum" :value="line.quantity" :disabled="busy"
                            :aria-invalid="!!errors[line.id]" @input="$emit('quantity', line.id, $event.target.value)">
                        <button type="button" :aria-label="labels.increase" :disabled="busy || Number(line.quantity) >= line.product.maximum"
                            @click="$emit('quantity', line.id, Math.max(line.product.minimum, Number(line.quantity) + 1))">+</button>
                    </div>
                    <span v-else>{{ number(Number(line.quantity)) }}</span>
                </div>
                <div><span class="boc-mobile-label">{{ labels.line_total }}</span>
                    <order-amount v-if="line.product && Number.isSafeInteger(Number(line.quantity)) && Number(line.quantity) > 0"
                        :amount="line.total ?? line.product.price * Number(line.quantity)" v-bind="amountProps" />
                </div>
                <button v-if="editable" class="icon-button boc-remove" type="button" :disabled="busy"
                    :aria-label="labels.remove + (line.product ? ' ' + line.product.name : '')" @click="$emit('remove', line.id)">
                    <order-icon name="close" />
                </button><span v-else></span>
                <p v-if="errors[line.id]" class="boc-line-error">{{ errors[line.id] }}</p>
            </div>
        </div>
    `},re={props:["config","existing","amountProps"],components:{OrderAmount:D,OrderIcon:$,ProductThumb:K},emits:["add"],setup({config:l},{emit:a,expose:c}){const n=l.labels,v=s(null),f=s(""),y=s(new Map),k=s([]),_=s(1),b=s(!1),r=s(!1),u=s(""),x=new Intl.NumberFormat(l.locale);let p,O="";async function P(d=1){p?.abort();const o=new AbortController;p=o,r.value=!0,u.value="",d===1&&(k.value=[],O=f.value.trim());try{const m=await H(ae(l.urls.products,{q:O,page:d}),{signal:o.signal});if(o.signal.aborted)return;k.value=d===1?m.products:[...k.value,...m.products],b.value=m.more,_.value=m.page}catch(m){m.name!=="AbortError"&&(u.value=A(m,n))}finally{p===o&&(r.value=!1)}}function T(){y.value.clear(),f.value="",v.value.showModal(),P()}function E(d,o){o?y.value.set(d.id,d):y.value.delete(d.id)}function h(){a("add",[...y.value.values()]),v.value.close()}return R(()=>p?.abort()),c({open:T}),{labels:n,dialog:v,search:f,selected:y,products:k,page:_,more:b,loading:r,error:u,load:P,toggle:E,add:h,number:x.format}},template:`
        <dialog ref="dialog" class="boc-picker" :aria-label="labels.catalog" @click.self="dialog.close()">
            <section>
                <header class="boc-picker-head">
                    <h2><order-icon name="box" />{{ labels.catalog }}</h2>
                    <button type="button" class="icon-button" :aria-label="labels.close" @click="dialog.close()"><order-icon name="close" /></button>
                </header>
                <form class="boc-picker-search" @submit.prevent="load()">
                    <input v-model="search" type="search" maxlength="100" :placeholder="labels.search" :aria-label="labels.search" autofocus>
                    <button class="btn btn-light" type="submit"><order-icon name="search" />{{ labels.search_action }}</button>
                </form>
                <div class="boc-picker-results" :aria-busy="loading">
                    <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>
                    <p v-else-if="!loading && !products.length" class="boc-picker-empty">{{ labels.no_matches }}</p>
                    <div v-if="loading && !products.length" class="boc-picker-loading" role="status">
                        <span class="sr-only">{{ labels.loading }}</span>
                        <i v-for="row in 6" :key="row" aria-hidden="true"></i>
                    </div>
                    <label v-for="product in products" :key="product.id" class="boc-picker-product">
                        <input type="checkbox" :checked="existing.has(product.id) || selected.has(product.id)"
                            :disabled="existing.has(product.id) || product.maximum < product.minimum" @change="toggle(product, $event.target.checked)">
                        <product-thumb :image="product.image" />
                        <span class="boc-picker-label">
                            <strong><bdi>{{ product.name }}</bdi></strong>
                            <small><bdi>{{ product.sku }}</bdi><span v-if="product.unit"> · {{ product.unit }}</span></small>
                            <small v-if="existing.has(product.id)">{{ labels.selected }}</small>
                            <small v-else-if="product.maximum >= product.minimum">{{ labels.available }} · {{ labels.minimum }} {{ number(product.minimum) }}</small>
                            <small v-else>{{ labels.unavailable }}</small>
                        </span>
                        <order-amount :amount="product.price" v-bind="amountProps" />
                    </label>
                    <button v-if="more && products.length" type="button" class="btn btn-light boc-picker-more" :disabled="loading"
                        @click="load(page + 1)">{{ loading ? labels.loading : labels.more }}</button>
                </div>
                <footer>
                    <button class="btn btn-primary" type="button" :disabled="!selected.size" @click="add">
                        {{ labels.add_selected }} ({{ number(selected.size) }})
                    </button>
                </footer>
            </section>
        </dialog>
    `},oe={props:{config:{type:Object,required:!0}},components:{OrderAmount:D,OrderIcon:$,OrderCreateLines:ne,OrderProductPicker:re},setup({config:l}){const a=l.labels,c=s(Object.fromEntries(Object.entries(l.details).map(([e,t])=>[e,t??""]))),n=s(l.quote.lines),v=s(l.quote),f=s(l.step),y=s(null),k=s(null),_=s(null),b=s(!1),r=s(""),u=s([]),x=s(""),p=s(l.saved?a.resumed:""),O=new Intl.NumberFormat(l.locale),P=new Intl.NumberFormat(l.locale,{minimumFractionDigits:2,maximumFractionDigits:2}),T={symbol:l.currency,label:a.currency,format:e=>P.format(e/100)},E=q(()=>new Set(n.value.map(e=>e.id))),h=q(()=>n.value.map(e=>({id:e.id,quantity:Number(e.quantity)}))),d=q(()=>JSON.stringify(h.value)),o=q(()=>h.value.every(e=>Number.isSafeInteger(e.quantity)&&e.quantity>=1&&e.quantity<=1e6)),m=q(()=>h.value.reduce((e,t)=>e+(t.quantity||0),0)),M=q(()=>Object.fromEntries(n.value.flatMap(e=>{if(!e.product)return[[e.id,a.unavailable]];const t=Number(e.quantity);return!Number.isSafeInteger(t)||t<e.product.minimum||t>e.product.maximum?[[e.id,a.invalid_lines]]:[]}))),S=q(()=>!b.value&&!x.value&&o.value&&Object.keys(M.value).length===0&&Object.keys(v.value.errors).length===0&&n.value.length>0),G=[{title:a.details,hint:a.details_hint},{title:a.products,hint:a.products_hint},{title:a.review,hint:a.review_hint}],V=[["department",a.department],["address",a.address],["priority",a.priority],["required_date",a.required_date],["notes",a.notes]];let F,w;const Q=(e,t,i,N)=>H(e,{method:t,body:i,signal:N,csrfToken:l.csrf}),B=()=>({token:l.token,details:{...c.value},lines:h.value,step:f.value});function I(e){const t=Object.values(e.errors||{}).flat();u.value=t.length?t:[A(e,a)]}function g(){p.value="",u.value=[]}async function j(){clearTimeout(F),w?.abort();const e=new AbortController;if(w=e,x.value="",!o.value){b.value=!1;return}b.value=!0;const t=d.value;try{const i=await Q(l.urls.quote,"POST",{lines:h.value},e.signal);if(e.signal.aborted||t!==d.value)return;v.value=i,n.value=i.lines}catch(i){i.name!=="AbortError"&&(x.value=A(i,a))}finally{w===e&&(b.value=!1)}}le(d,()=>{w?.abort(),clearTimeout(F),b.value=o.value,o.value&&(F=setTimeout(j,180))},{flush:"sync"});function W(e,t){g(),n.value.find(i=>i.id===e).quantity=t}function X(e){g(),n.value=n.value.filter(t=>t.id!==e)}function z(e){const t=new Map(n.value.map(i=>[i.id,i]));return e.forEach(i=>t.set(i.id,{...t.get(i.id),...i})),t.size>l.maxLines?(u.value=[a.max_lines],!1):(n.value=[...t.values()],!0)}function Y(e){g(),z(e.filter(t=>!E.value.has(t.id)).map(t=>({id:t.id,product:t,quantity:t.minimum})))}async function Z(e){const t=e.target.files[0];if(e.target.value="",!t||r.value)return;g(),r.value="import";const i=new FormData;i.append("file",t);try{const N=await Q(l.urls.import,"POST",i);z(N.lines)&&(p.value=a.file_done)}catch(N){I(N)}finally{r.value=""}}function L(){return c.value.department.trim()&&c.value.address.trim()&&(!c.value.required_date||c.value.required_date>=l.today)}async function U(e){u.value=[],e>1&&!L()?(u.value=[a.required_fields],e=1):e===3&&!S.value&&(u.value=[a.fix_lines],e=2),f.value=e,await se(),_.value?.focus()}async function ee(){if(!r.value){g(),r.value="save";try{await Q(l.urls.draft,"PUT",B()),p.value=a.saved}catch(e){I(e)}finally{r.value=""}}}async function te(){if(!L())return U(1);if(!(!S.value||r.value)){g(),r.value="submit";try{const e=await Q(l.urls.submit,"POST",{...B(),fingerprint:v.value.fingerprint});window.location.assign(e.url)}catch(e){r.value="",I(e),e.errors?.lines&&await j()}}}return R(()=>{clearTimeout(F),w?.abort()}),{labels:a,details:c,lines:n,quote:v,step:f,picker:y,upload:k,heading:_,pendingQuote:b,busy:r,error:u,quoteError:x,notice:p,amountProps:T,existing:E,lineErrors:M,validQuote:S,validNumbers:o,totalQuantity:m,steps:G,detailFields:V,number:O.format,changed:g,refreshQuote:j,setQuantity:W,remove:X,addProducts:Y,importFile:Z,go:U,saveDraft:ee,submit:te}},template:`
        <div class="buyer-order-create">
            <header class="boc-heading">
                <a class="text-link boc-back" :href="config.urls.orders"><span aria-hidden="true">←</span>{{ labels.back }}</a>
                <div>
                    <span class="boc-heading-icon"><order-icon name="box" /></span>
                    <div><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
                </div>
            </header>

            <nav :aria-label="labels.review" class="boc-progress">
                <ol>
                    <li v-for="(item, index) in steps" :key="item.title" :class="{ 'is-complete': index + 1 < step }">
                        <button type="button" :aria-current="step === index + 1 ? 'step' : undefined" :disabled="!!busy || index + 1 > step + 1"
                            @click="go(index + 1)">
                            <span class="boc-progress-icon">{{ number(index + 1) }}</span>
                            <span><strong>{{ item.title }}</strong><small>{{ item.hint }}</small></span>
                        </button>
                    </li>
                </ol>
            </nav>

            <div v-if="notice" class="alert alert-success boc-feedback" role="status">{{ notice }}</div>
            <ul v-if="error.length" class="alert alert-error boc-feedback boc-errors" role="alert">
                <li v-for="(message, index) in error" :key="index">{{ message }}</li>
            </ul>

            <div class="boc-layout">
                <div class="boc-primary" aria-labelledby="boc-step-title">
                    <section v-if="step === 1" class="panel boc-panel">
                        <h2 id="boc-step-title" ref="heading" tabindex="-1"><order-icon name="document" />{{ labels.details }}</h2>
                        <div class="boc-fields">
                            <label>{{ labels.department }} <span aria-hidden="true">*</span>
                                <input v-model="details.department" @input="changed" list="boc-departments" required
                                    maxlength="100" :placeholder="labels.department_hint" :disabled="!!busy">
                                <datalist id="boc-departments"><option v-for="department in config.departments" :key="department" :value="department"></option></datalist>
                            </label>
                            <label>{{ labels.priority }}
                                <select v-model="details.priority" @change="changed" :disabled="!!busy">
                                    <option v-for="priority in config.priorities" :key="priority" :value="priority">{{ labels[priority] }}</option>
                                </select>
                            </label>
                            <label>{{ labels.address }} <span aria-hidden="true">*</span>
                                <textarea v-model="details.address" @input="changed" required rows="2"
                                    maxlength="1000" :placeholder="labels.address_hint" :disabled="!!busy"></textarea>
                            </label>
                            <label>{{ labels.required_date }} <small>{{ labels.optional }}</small>
                                <input type="date" v-model="details.required_date" @change="changed" :min="config.today" :disabled="!!busy">
                            </label>
                            <label class="boc-full">{{ labels.notes }} <small>{{ labels.optional }}</small>
                                <textarea v-model="details.notes" @input="changed" rows="3" maxlength="2000" :placeholder="labels.notes_hint" :disabled="!!busy"></textarea>
                            </label>
                        </div>
                    </section>

                    <section v-if="step === 3" class="panel boc-panel">
                        <h2 id="boc-step-title" ref="heading" tabindex="-1"><order-icon name="check" />{{ labels.review }}</h2>
                        <dl class="boc-review">
                            <div v-for="[field, label] in detailFields" :key="field">
                                <template v-if="details[field]">
                                    <dt>{{ label }}</dt><dd dir="auto">{{ field === 'priority' ? labels[details[field]] : details[field] }}</dd>
                                </template>
                            </div>
                        </dl>
                    </section>

                    <section class="panel boc-panel">
                        <header class="boc-products-head">
                            <h2 :id="step === 2 ? 'boc-step-title' : undefined" :ref="element => { if (step === 2) heading = element; }" tabindex="-1">
                                <order-icon name="box" />{{ step === 3 ? labels.selected_count : labels.products }}
                            </h2>
                            <div v-if="step !== 3">
                                <button class="btn btn-light" type="button" :disabled="!!busy" aria-haspopup="dialog" @click="picker.open()">
                                    <span aria-hidden="true">+</span>{{ labels.open_catalog }}
                                </button>
                                <button class="btn btn-light" type="button" :disabled="!!busy" @click="upload.click()">
                                    <order-icon name="download" />{{ busy === 'import' ? labels.loading : labels.import }}
                                </button>
                                <input ref="upload" type="file" hidden accept=".xlsx" @change="importFile">
                            </div>
                        </header>
                        <div v-if="step !== 3" class="boc-template">
                            <a class="text-link" :href="config.urls.template" :title="labels.file_instructions">{{ labels.template }}</a>
                        </div>

                        <order-create-lines v-if="lines.length" :lines="lines" :labels="labels" :amount-props="amountProps"
                            :errors="{ ...quote.errors, ...lineErrors }" :editable="step !== 3" :number="number" :busy="!!busy"
                            @quantity="setQuantity" @remove="remove" />
                        <div v-else class="boc-empty">
                            <span><order-icon name="box" /></span>
                            <strong>{{ labels.no_products }}</strong>
                            <p>{{ labels.no_products_hint }}</p>
                        </div>
                    </section>
                </div>

                <aside class="panel boc-panel boc-summary" :aria-label="labels.summary">
                    <h2><order-icon name="document" />{{ labels.summary }}</h2>
                    <dl>
                        <div><dt>{{ labels.selected_count }}</dt><dd>{{ number(lines.length) }}</dd></div>
                        <div><dt>{{ labels.quantity_total }}</dt><dd>{{ number(totalQuantity) }}</dd></div>
                        <div><dt>{{ labels.subtotal }}</dt><dd><order-amount :amount="quote.totals.subtotal" v-bind="amountProps" /></dd></div>
                        <div><dt>{{ labels.vat }}</dt><dd><order-amount :amount="quote.totals.tax" v-bind="amountProps" /></dd></div>
                        <div class="boc-total"><dt>{{ labels.total }}</dt><dd><order-amount :amount="quote.totals.total" v-bind="amountProps" /></dd></div>
                    </dl>
                    <p v-if="pendingQuote" class="boc-summary-status" role="status">{{ labels.pricing }}</p>
                    <div v-if="quoteError || quote.errors.total" class="boc-summary-status" role="alert">
                        {{ quoteError || quote.errors.total }}
                        <button v-if="quoteError" type="button" class="btn btn-light btn-small" @click="refreshQuote">{{ labels.refresh_quote }}</button>
                    </div>
                    <div class="boc-approval">
                        <order-icon name="clock" /><div><strong>{{ labels.approval }}</strong><p>{{ labels.approval_hint }}</p></div>
                    </div>
                    <div class="boc-summary-actions">
                        <button v-if="step === 1" class="btn btn-primary" type="button" :disabled="!!busy" @click="go(2)">{{ labels.next_products }}</button>
                        <button v-else-if="step === 2" class="btn btn-primary" type="button" :disabled="!!busy || pendingQuote" @click="go(3)">{{ labels.next_review }}</button>
                        <button v-else class="btn btn-primary" type="button" :disabled="!!busy || !validQuote" @click="submit">
                            {{ busy === 'submit' ? labels.submitting : labels.submit }}
                        </button>
                        <button class="btn btn-light" type="button" :disabled="!!busy || !validNumbers" @click="saveDraft">
                            {{ busy === 'save' ? labels.loading : labels.save }}
                        </button>
                        <button v-if="step > 1" class="btn btn-light" type="button" :disabled="!!busy" @click="go(step - 1)">{{ labels.previous }}</button>
                    </div>
                </aside>
            </div>
            <order-product-picker ref="picker" :config="config" :existing="existing" :amount-props="amountProps" @add="addProducts" />
        </div>
    `},C=document.getElementById("buyer-order-create"),J=document.getElementById("buyer-order-create-config");if(C&&J){const l=JSON.parse(J.textContent),a=ie(oe,{config:l});a.config.errorHandler=c=>{console.error(c);const n=Object.assign(document.createElement("p"),{className:"alert alert-error",textContent:l.labels.request_error});n.setAttribute("role","alert"),C.replaceChildren(n)},a.mount(C)}
