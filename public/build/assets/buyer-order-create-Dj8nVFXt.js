import"./vue.esm-bundler-tQXDEWSY.js";import{a as Q,r as X}from"./api-CVzQe9es.js";import{O as Z}from"./OrderIcon-CPVEZr7w.js";import{E as ee,C as te}from"./order-workspace-C1RANiM2.js";import{a as i,w as S,f as ae,b as u,c as le}from"./runtime-dom.esm-bundler-CR9juz1X.js";const se={props:{config:{type:Object,required:!0}},components:{OrderIcon:Z,ComboInput:te,EditableText:ee},setup({config:l}){const s=l.labels,n=i(Object.fromEntries(Object.entries(l.details).map(([e,t])=>[e,t??""]))),r=i(l.quote.lines),m=i(l.quote),L=i(null),A=i(""),b=i(!1),o=i(""),f=i([]),y=i(""),h=i(l.saved?s.resumed:""),x=i(!1),N=new Intl.NumberFormat(l.locale),B=new Intl.NumberFormat(l.locale,{minimumFractionDigits:2,maximumFractionDigits:2}),U=e=>B.format((e??0)/100),J=(e,t)=>{const a=e.split("|");return(a.find(T=>T.startsWith("{"+t+"}"))??a[a.length-1]).replace(/^(\{\d+\}|\[[^\]]*\])\s*/,"").replace(":count",N.format(t))},M=(e,t)=>Object.entries(t).reduce((a,[d,T])=>a.replace(":"+d,T),e),g=u(()=>r.value.map(e=>({id:e.id,quantity:Number(e.quantity)}))),_=u(()=>JSON.stringify(g.value)),p=u(()=>g.value.every(e=>Number.isSafeInteger(e.quantity)&&e.quantity>=1&&e.quantity<=1e6)),k=u(()=>{const e={...m.value.errors};return r.value.forEach(t=>{const a=Number(t.quantity);t.product?(!Number.isSafeInteger(a)||a<t.product.minimum||a>t.product.maximum)&&(e[t.id]??=s.invalid_lines):e[t.id]=s.unavailable}),delete e.total,e}),j=u(()=>!b.value&&!y.value&&p.value&&r.value.length>0&&Object.keys(k.value).length===0&&!m.value.errors.total),w=u(()=>{if(!x.value)return{};const e={};return n.value.department.trim()||(e.department=s.required),n.value.address.trim()||(e.address=s.required),n.value.required_date&&n.value.required_date<l.today&&(e.required_date=s.required_fields),r.value.length||(e.lines=s.add_product),e}),R=e=>w.value[e]??"",z=u(()=>Object.keys(w.value).length>0||x.value&&Object.keys(k.value).length>0);let q,v;const E=(e,t,a,d)=>X(e,{method:t,body:a,signal:d,csrfToken:l.csrf}),P=()=>({token:l.token,details:{...n.value},lines:g.value,step:1});function O(e){const t=Object.values(e.errors||{}).flat();f.value=t.length?t:[Q(e,s)]}function c(){h.value="",f.value=[]}async function I(){clearTimeout(q),v?.abort();const e=new AbortController;if(v=e,y.value="",!p.value){b.value=!1;return}b.value=!0;const t=_.value;try{const a=await E(l.urls.quote,"POST",{lines:g.value},e.signal);if(e.signal.aborted||t!==_.value)return;m.value=a,r.value=a.lines}catch(a){a.name!=="AbortError"&&(y.value=Q(a,s))}finally{v===e&&(b.value=!1)}}S(_,()=>{v?.abort(),clearTimeout(q),b.value=p.value,p.value&&(q=setTimeout(I,180))},{flush:"sync"}),S(n,c,{deep:!0});async function H(e,t){const a=new URL(l.urls.products,window.location.origin);return e&&a.searchParams.set("q",e),(await X(a,{signal:t})).products}function F(e){const t=new Map(r.value.map(a=>[a.id,a]));return e.forEach(a=>t.set(a.id,{...t.get(a.id),...a})),t.size>l.maxLines?(f.value=[s.max_lines],!1):(r.value=[...t.values()],!0)}function K(e){c();const t=r.value.find(a=>a.id===e.id);t?t.quantity=Math.min(e.maximum,(Number(t.quantity)||0)+1):F([{id:e.id,product:e,quantity:e.minimum}])}function W(e,t){c(),e.quantity=t}function $(e){c(),r.value=r.value.filter(t=>t.id!==e)}async function G(e){const t=e.target.files[0];if(e.target.value="",!t||o.value)return;c(),o.value="import";const a=new FormData;a.append("file",t);try{const d=await E(l.urls.import,"POST",a);F(d.lines)&&(h.value=s.file_done)}catch(d){O(d)}finally{o.value=""}}async function V(){if(!o.value){c(),o.value="save";try{await E(l.urls.draft,"PUT",P()),h.value=s.saved}catch(e){O(e)}finally{o.value=""}}}async function Y(){if(x.value=!0,!(o.value||Object.keys(w.value).length||!j.value)){c(),o.value="submit";try{const e=await E(l.urls.submit,"POST",{...P(),fingerprint:m.value.fingerprint});window.location.assign(e.url)}catch(e){o.value="",O(e),e.errors?.lines&&await I()}}}return ae(()=>{clearTimeout(q),v?.abort()}),{config:l,labels:s,details:n,lines:r,quote:m,upload:L,search:A,pendingQuote:b,busy:o,error:f,quoteError:y,notice:h,integers:N,money:U,choice:J,fill:M,lineErrors:k,validQuote:j,validNumbers:p,fieldError:R,hasErrors:z,refreshQuote:I,searchProducts:H,addProduct:K,setQuantity:W,remove:$,importFile:G,saveDraft:V,submit:Y}},template:`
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
                  <label>{{ labels.reference }}
                    <EditableText v-model="details.reference" class="oc-text" :maxlength="64" :placeholder="labels.reference_hint" :label="labels.reference" :disabled="!!busy"/>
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
    `},C=document.getElementById("buyer-order-create"),D=document.getElementById("buyer-order-create-config");if(C&&D){const l=JSON.parse(D.textContent),s=le(se,{config:l});s.config.errorHandler=n=>{console.error(n);const r=Object.assign(document.createElement("p"),{className:"alert alert-error",textContent:l.labels.request_error});r.setAttribute("role","alert"),C.replaceChildren(r)},s.mount(C)}
