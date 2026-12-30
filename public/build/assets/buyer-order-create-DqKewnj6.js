import"./vue.esm-bundler-CeAhnq55.js";import{a as X,r as S}from"./api-CVzQe9es.js";import{O as ee}from"./OrderIcon-B_zOds8o.js";import{R as te,C as le}from"./order-create-CR8L3Ix6.js";import{E as ae}from"./order-workspace-DctsGq6t.js";import{r as i,w as D,f as re,c as u,a as se}from"./runtime-dom.esm-bundler-VbUu4wz_.js";const ie={props:{config:{type:Object,required:!0}},components:{OrderIcon:ee,ComboInput:le,EditableText:ae,ReferenceField:te},setup({config:a}){const r=a.labels,n=i(Object.fromEntries(Object.entries(a.details).map(([e,t])=>[e,t??""]))),s=i(a.quote.lines),m=i(a.quote),R=i(null),A=i(""),b=i(!1),o=i(""),f=i([]),_=i({}),y=i(""),h=i(a.saved?r.resumed:""),x=i(!1),F=new Intl.NumberFormat(a.locale),B=new Intl.NumberFormat(a.locale,{minimumFractionDigits:2,maximumFractionDigits:2}),U=e=>B.format((e??0)/100),J=(e,t)=>{const l=e.split("|");return(l.find(C=>C.startsWith("{"+t+"}"))??l[l.length-1]).replace(/^(\{\d+\}|\[[^\]]*\])\s*/,"").replace(":count",F.format(t))},M=(e,t)=>Object.entries(t).reduce((l,[d,C])=>l.replace(":"+d,C),e),g=u(()=>s.value.map(e=>({id:e.id,quantity:Number(e.quantity)}))),k=u(()=>JSON.stringify(g.value)),p=u(()=>g.value.every(e=>Number.isSafeInteger(e.quantity)&&e.quantity>=1&&e.quantity<=1e6)),w=u(()=>{const e={...m.value.errors};return s.value.forEach(t=>{const l=Number(t.quantity);t.product?(!Number.isSafeInteger(l)||l<t.product.minimum||l>t.product.maximum)&&(e[t.id]??=r.invalid_lines):e[t.id]=r.unavailable}),delete e.total,e}),j=u(()=>!b.value&&!y.value&&p.value&&s.value.length>0&&Object.keys(w.value).length===0&&!m.value.errors.total),O=u(()=>{if(!x.value)return{};const e={};return n.value.department.trim()||(e.department=r.required),n.value.address.trim()||(e.address=r.required),n.value.required_date&&n.value.required_date<a.today&&(e.required_date=r.required_fields),s.value.length||(e.lines=r.add_product),e}),z=e=>O.value[e]??"",H=u(()=>Object.keys(O.value).length>0||x.value&&Object.keys(w.value).length>0);let q,v;const E=(e,t,l,d)=>S(e,{method:t,body:l,signal:d,csrfToken:a.csrf}),P=()=>({token:a.token,details:{...n.value},lines:g.value,step:1});function I(e){_.value=e.errors||{};const t=Object.values(e.errors||{}).flat();f.value=t.length?t:[X(e,r)]}function c(){h.value="",f.value=[],_.value={}}async function T(){clearTimeout(q),v?.abort();const e=new AbortController;if(v=e,y.value="",!p.value){b.value=!1;return}b.value=!0;const t=k.value;try{const l=await E(a.urls.quote,"POST",{lines:g.value},e.signal);if(e.signal.aborted||t!==k.value)return;m.value=l,s.value=l.lines}catch(l){l.name!=="AbortError"&&(y.value=X(l,r))}finally{v===e&&(b.value=!1)}}D(k,()=>{v?.abort(),clearTimeout(q),b.value=p.value,p.value&&(q=setTimeout(T,180))},{flush:"sync"}),D(n,c,{deep:!0});async function K(e,t){const l=new URL(a.urls.products,window.location.origin);return e&&l.searchParams.set("q",e),(await S(l,{signal:t})).products}function Q(e){const t=new Map(s.value.map(l=>[l.id,l]));return e.forEach(l=>t.set(l.id,{...t.get(l.id),...l})),t.size>a.maxLines?(f.value=[r.max_lines],!1):(s.value=[...t.values()],!0)}function W(e){c();const t=s.value.find(l=>l.id===e.id);t?t.quantity=Math.min(e.maximum,(Number(t.quantity)||0)+1):Q([{id:e.id,product:e,quantity:e.minimum}])}function $(e,t){c(),e.quantity=t}function G(e){c(),s.value=s.value.filter(t=>t.id!==e)}async function V(e){const t=e.target.files[0];if(e.target.value="",!t||o.value)return;c(),o.value="import";const l=new FormData;l.append("file",t);try{const d=await E(a.urls.import,"POST",l);Q(d.lines)&&(h.value=r.file_done)}catch(d){I(d)}finally{o.value=""}}async function Y(){if(!o.value){c(),o.value="save";try{await E(a.urls.draft,"PUT",P()),h.value=r.saved}catch(e){I(e)}finally{o.value=""}}}async function Z(){if(x.value=!0,!(o.value||Object.keys(O.value).length||!j.value)){c(),o.value="submit";try{const e=await E(a.urls.submit,"POST",{...P(),fingerprint:m.value.fingerprint});window.location.assign(e.url)}catch(e){o.value="",I(e),e.errors?.lines&&await T()}}}return re(()=>{clearTimeout(q),v?.abort()}),{config:a,labels:r,details:n,lines:s,quote:m,upload:R,search:A,pendingQuote:b,busy:o,error:f,errorFields:_,quoteError:y,notice:h,integers:F,money:U,choice:J,fill:M,lineErrors:w,validQuote:j,validNumbers:p,fieldError:z,hasErrors:H,refreshQuote:T,searchProducts:K,addProduct:W,setQuantity:$,remove:G,importFile:V,saveDraft:Y,submit:Z}},template:`
      <div class="ow boc-page">
        <a class="text-link boc-back" :href="config.urls.orders"><span aria-hidden="true">←</span>{{ labels.back }}</a>
        <div class="boi oc oc-page">
          <header class="boi-head">
            <span class="boi-head-icon"><OrderIcon name="document"/></span>
            <div class="boi-head-copy"><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
          </header>

          <form id="boc-form" class="boi-body oc-body" autocomplete="off" novalidate @submit.prevent="submit">
            <div class="oc-main">
              <section class="boi-card">
                <h3>{{ labels.order_details }}</h3>
                <div class="oc-grid">
                  <label :class="{ 'oc-invalid': fieldError('department') }">{{ labels.department }} <span class="boi-required">*</span>
                    <ComboInput v-model="details.department" input-class="oc-text" :search="term => config.departments.filter(name => name.toLowerCase().includes(term.toLowerCase()))"
                      :item-key="name => name" :label="labels.department" :placeholder="labels.department_hint" :empty-text="labels.department_hint" :invalid="!!fieldError('department')" :min-width="0"
                      :disabled="!!busy" @pick="name => details.department = name" v-slot="{ item }">{{ item }}</ComboInput>
                    <small v-if="fieldError('department')">{{ fieldError('department') }}</small>
                  </label>
                  <label :class="{ 'oc-invalid': error.length && errorFields.reference }">{{ labels.reference }}
                    <ReferenceField v-model="details.reference" :url="config.urls.reference" :labels="labels" :placeholder="labels.reference_hint" :disabled="!!busy" :invalid="error.length > 0 && !!errorFields.reference"/>
                  </label>
                  <label>{{ labels.priority }}
                    <select v-model="details.priority" :disabled="!!busy">
                      <option v-for="priority in config.priorities" :key="priority" :value="priority">{{ labels[priority] }}</option>
                    </select>
                  </label>
                  <label :class="{ 'oc-invalid': fieldError('required_date') }">{{ labels.expected_delivery }}
                    <input v-model="details.required_date" type="date" :min="config.today" :disabled="!!busy" :aria-invalid="!!fieldError('required_date')">
                    <small v-if="fieldError('required_date')">{{ fieldError('required_date') }}</small>
                  </label>
                </div>
              </section>

              <section class="boi-card">
                <h3>{{ labels.delivery }}</h3>
                <div class="oc-grid">
                  <!-- Free-text fields are EditableText, not <input>s: browsers never autofill or restore them. -->
                  <label>{{ labels.receiver_name }}
                    <EditableText v-model="details.receiver_name" class="oc-text" :label="labels.receiver_name" :maxlength="120" :disabled="!!busy"/>
                  </label>
                  <label>{{ labels.receiver_mobile }}
                    <EditableText v-model="details.receiver_mobile" class="oc-text" :label="labels.receiver_mobile" dir="ltr" inputmode="tel" :maxlength="20" placeholder="05XXXXXXXX" :disabled="!!busy"/>
                  </label>
                  <label class="oc-span" :class="{ 'oc-invalid': fieldError('address') }">{{ labels.delivery_address }} <span class="boi-required">*</span>
                    <EditableText v-model="details.address" class="oc-text oc-area" multiline :maxlength="1000" :placeholder="labels.address_hint" :label="labels.delivery_address" :invalid="!!fieldError('address')" :disabled="!!busy"/>
                    <small v-if="fieldError('address')">{{ fieldError('address') }}</small>
                  </label>
                  <label class="oc-span">{{ labels.notes }}
                    <EditableText v-model="details.notes" class="oc-text oc-area" multiline :maxlength="2000" :placeholder="labels.notes_hint" :label="labels.notes" :disabled="!!busy"/>
                  </label>
                </div>
              </section>

              <section class="boi-card">
                <div class="boc-products-head">
                  <h3>{{ labels.products }} <span class="boi-required">*</span></h3>
                  <span class="boc-file">
                    <a class="boi-link" :href="config.urls.template" :title="labels.file_instructions">{{ labels.template }}</a>
                    <button type="button" class="ow-btn" :disabled="!!busy" @click="upload.click()"><OrderIcon name="upload"/>{{ busy === 'import' ? labels.loading : labels.import }}</button>
                    <input ref="upload" type="file" hidden accept=".xlsx" @change="importFile">
                  </span>
                </div>
                <div class="oc-search ow-search"><OrderIcon name="search"/>
                  <ComboInput v-model="search" :search="searchProducts" :item-key="product => product.id" clear-on-pick :label="labels.search_products" :disabled="!!busy"
                    :placeholder="labels.search_products" :empty-text="labels.no_matches" :loading-text="labels.searching" @pick="addProduct" v-slot="{ item: product }">
                    <img v-if="product.image" :src="product.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                    <span class="boi-picker-copy"><strong>{{ product.name }}</strong><small><bdi>{{ product.sku }}</bdi> · <bdi>{{ money(product.price) }}</bdi><template v-if="product.unit"> · {{ product.unit }}</template></small></span>
                  </ComboInput>
                </div>
                <p v-if="!lines.length" :class="['oc-empty', { 'oc-empty-error': fieldError('lines') }]"><OrderIcon name="box"/>{{ fieldError('lines') || labels.no_products_hint }}</p>
                <div v-else class="oc-lines-wrap">
                  <table class="oc-lines">
                    <thead><tr><th>{{ labels.product }}</th><th>{{ labels.quantity }}</th><th class="oc-num">{{ labels.unit_price }}</th><th class="oc-num">{{ labels.line_total }}</th><th><span class="boi-sr">{{ labels.remove }}</span></th></tr></thead>
                    <tbody>
                      <tr v-for="line in lines" :key="line.id">
                        <td><div class="oc-product">
                          <img v-if="line.product?.image" :src="line.product.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                          <span><strong><bdi>{{ line.product?.name || labels.unavailable }}</bdi></strong>
                            <small v-if="line.product"><bdi>{{ line.product.sku }}</bdi><template v-if="line.product.unit"> · {{ line.product.unit }}</template><template v-if="line.product.minimum > 1"> · {{ fill(labels.min, { count: integers.format(line.product.minimum) }) }}</template></small>
                            <small v-if="lineErrors[line.id]" class="oc-line-error">{{ lineErrors[line.id] }}</small></span>
                        </div></td>
                        <td :class="{ 'oc-invalid': lineErrors[line.id] }"><input v-if="line.product" :value="line.quantity" class="oc-qty" type="number" step="1" inputmode="numeric"
                          :min="line.product.minimum" :max="line.product.maximum" :disabled="!!busy" :aria-label="labels.quantity+' '+line.product.name" @input="setQuantity(line, $event.target.value)"></td>
                        <td class="oc-num"><bdi v-if="line.product">{{ money(line.product.price) }}</bdi></td>
                        <td class="oc-num"><bdi v-if="line.product && Number(line.quantity) > 0">{{ money(line.total ?? line.product.price * Number(line.quantity)) }}</bdi></td>
                        <td><button type="button" class="boi-row-remove" :aria-label="labels.remove" :title="labels.remove" :disabled="!!busy" @click="remove(line.id)"><OrderIcon name="close"/></button></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </section>
            </div>

            <aside class="oc-side">
              <section class="boi-card oc-summary">
                <h3>{{ labels.summary }}</h3>
                <dl>
                  <div><dt>{{ choice(labels.items_count, lines.length) }}</dt><dd></dd></div>
                  <div><dt>{{ labels.subtotal }}</dt><dd><img :src="config.currency" :alt="labels.currency"><bdi>{{ money(quote.totals.subtotal) }}</bdi></dd></div>
                  <div><dt>{{ labels.vat }}</dt><dd><img :src="config.currency" :alt="labels.currency"><bdi>{{ money(quote.totals.tax) }}</bdi></dd></div>
                  <div class="oc-total"><dt>{{ labels.total }}</dt><dd><img :src="config.currency" :alt="labels.currency"><bdi>{{ money(quote.totals.total) }}</bdi></dd></div>
                </dl>
                <p v-if="pendingQuote" class="boc-status" role="status">{{ labels.pricing }}</p>
                <div v-if="quoteError || quote.errors.total" class="boc-status boc-status-error" role="alert">
                  {{ quoteError || quote.errors.total }}
                  <button v-if="quoteError" type="button" class="ow-btn" @click="refreshQuote">{{ labels.refresh_quote }}</button>
                </div>
              </section>
              <section class="boi-card boc-approval">
                <OrderIcon name="clock"/><div><strong>{{ labels.approval }}</strong><p>{{ labels.approval_hint }}</p></div>
              </section>
            </aside>
          </form>

          <footer class="boi-foot">
            <div class="boi-foot-status" role="status" aria-live="polite">
              <template v-if="error.length"><span class="boi-dot boi-dot-error"></span><span>{{ error.join(' ') }}</span></template>
              <template v-else-if="hasErrors"><span class="boi-dot boi-dot-error"></span>{{ labels.fix_lines }}</template>
              <template v-else-if="notice"><span class="boi-dot boi-dot-ok"></span>{{ notice }}</template>
            </div>
            <button type="button" class="ow-btn" :disabled="!!busy || !validNumbers" @click="saveDraft">{{ busy === 'save' ? labels.loading : labels.save }}</button>
            <button type="submit" form="boc-form" class="ow-btn ow-primary" :disabled="!!busy || pendingQuote">
              <span v-if="busy === 'submit'" class="boi-spinner"></span><OrderIcon v-else name="check"/> {{ busy === 'submit' ? labels.submitting : labels.submit }}
            </button>
          </footer>
        </div>
      </div>
    `},N=document.getElementById("buyer-order-create"),L=document.getElementById("buyer-order-create-config");if(N&&L){const a=JSON.parse(L.textContent),r=se(ie,{config:a});r.config.errorHandler=n=>{console.error(n);const s=Object.assign(document.createElement("p"),{className:"alert alert-error",textContent:a.labels.request_error});s.setAttribute("role","alert"),N.replaceChildren(s)},r.mount(N)}
