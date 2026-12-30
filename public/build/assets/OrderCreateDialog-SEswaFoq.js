import{r as w}from"./api-CVzQe9es.js";import{O as re}from"./OrderIcon-B_zOds8o.js";import{C as te,R as Oe}from"./order-create-De9OQTya.js";import{n as Te,r as n,b as Ie,w as M,o as Pe,c as y}from"./runtime-dom.esm-bundler-VbUu4wz_.js";import{E as Ce}from"./order-workspace-DctsGq6t.js";const je={components:{ComboInput:te,OrderIcon:re},props:{modelValue:{type:Object,default:null},url:{type:String,required:!0},labels:{type:Object,required:!0},disabled:Boolean,invalid:Boolean},emits:["update:modelValue"],setup(c,{emit:b}){const E=n(""),u=n(!1),m=n(null);async function x(_,i){const I=new URL(c.url,window.location.origin);return _&&I.searchParams.set("q",_),w(I,{signal:i})}function O(){u.value=!0,E.value="",Te(()=>m.value?.focus())}function S(_){b("update:modelValue",_),u.value=!1,document.activeElement?.blur()}function T(){b("update:modelValue",null),O()}return{query:E,editing:u,combo:m,search:x,edit:O,choose:S,clear:T}},template:`
      <div :class="['boi-buyer', { 'boi-buyer-invalid': invalid }]">
        <span class="boi-buyer-icon"><OrderIcon name="user"/></span>
        <button v-if="modelValue && !editing" type="button" class="boi-buyer-chosen" :disabled="disabled" :title="labels.buyer" @click="edit">
          <strong>{{ modelValue.name }}</strong><span v-if="modelValue.company">· {{ modelValue.company }}</span>
        </button>
        <ComboInput v-else ref="combo" v-model="query" input-class="boi-buyer-input" :search="search" :item-key="buyer => buyer.id" clear-on-pick
          :label="labels.buyer" :placeholder="labels.choose_buyer" :empty-text="labels.no_buyers" :loading-text="labels.loading_buyers"
          :invalid="invalid" :disabled="disabled" :min-width="0" @pick="choose" @blur="editing = false" v-slot="{ item }">
          <span class="boi-buyer-avatar">{{ (item.name || '?').trim().charAt(0).toUpperCase() }}</span>
          <span class="boi-picker-copy"><strong>{{ item.name }}</strong><small><template v-if="item.company">{{ item.company }}</template><template v-if="item.company && item.email"> · </template><bdi v-if="item.email">{{ item.email }}</bdi></small></span>
        </ComboInput>
        <button v-if="modelValue && !editing && !disabled" type="button" class="boi-buyer-clear" :aria-label="labels.clear_buyer" :title="labels.clear_buyer" @click="clear"><OrderIcon name="close"/></button>
      </div>
    `},Ne=c=>new Intl.DateTimeFormat("en-CA",{timeZone:c,year:"numeric",month:"2-digit",day:"2-digit"}).format(new Date),le=c=>({order_date:Ne(c),reference:"",warehouse_code:"",expected_delivery_date:"",receiver_name:"",receiver_mobile:"",delivery_address:"",notes:"",payment_type:"paid",payment_method:"cash",payment_within_days:"30",delivery_charges:"",cod_amount:""}),f=c=>{const b=/^\s*(\d{1,8})(?:\.(\d{1,2}))?\s*$/.exec(String(c??""));return b?Number(b[1])*100+Number((b[2]??"").padEnd(2,"0")):0},Re={components:{OrderIcon:re,BuyerPicker:je,ComboInput:te,EditableText:Ce,ReferenceField:Oe},props:["config"],emits:["created"],setup(c,{emit:b,expose:E}){const{labels:u,urls:m,csrf:x,companies:O,warehouses:S,locale:T,currency:_,edit:i}=c.config,I=new Intl.NumberFormat(T,{minimumFractionDigits:2,maximumFractionDigits:2}),U=new Intl.NumberFormat(T),ie=e=>I.format(e/100),se=(e,a)=>{const l=e.split("|");return(l.find(d=>d.startsWith("{"+a+"}"))??l[l.length-1]).replace(/^(\{\d+\}|\[[^\]]*\])\s*/,"").replace(":count",U.format(a))},oe=(e,a)=>Object.entries(a).reduce((l,[s,d])=>l.replace(":"+s,d),e),P=n(null),r=Ie(le(c.config.timezone)),t=n([]),o=n(null),v=n({}),h=n({}),g=n(""),p=n(!1),F=n(!1),A=n("");let z=0,C,k,D,$;const K=e=>{const a=Number(e.quantity)||0;return e.discount?Math.min(f(e.price)*a,Math.floor((2*e.discount*a+e.ordered)/(2*e.ordered))):0},L=e=>Math.round(f(e.price)*(Number(e.quantity)||0))-K(e),W=y(()=>!!i&&t.value.length===i.lines.length&&t.value.every((e,a)=>e.id===i.lines[a].id&&Number(e.quantity)===Number(i.lines[a].quantity)&&f(e.price)===f(i.lines[a].price))),G=!!i?.items_locked,H=y(()=>W.value?i.subtotal:t.value.reduce((e,a)=>e+L(a),0)),J=y(()=>{if(W.value)return i.tax;const e={};return t.value.forEach(a=>{e[a.vat]=(e[a.vat]??0)+L(a)}),Object.entries(e).reduce((a,[l,s])=>a+Math.floor((s*Number(l)+5e3)/1e4),0)}),Q=y(()=>f(r.delivery_charges)),V=y(()=>H.value+J.value+Q.value),ne=y(()=>t.value.reduce((e,a)=>e+(Number(a.quantity)||0),0)),ce=y(()=>Object.keys(v.value).length>0||Object.keys(h.value).length>0),de=e=>v.value[e]??"",ue=(e,a)=>h.value[e]?.[a]??"";function me(){i&&ve(),P.value.showModal()}function be(){p.value||P.value.close()}function pe(e){p.value&&e.preventDefault()}function Y(){Object.assign(r,le(c.config.timezone)),t.value=[],o.value=null,v.value={},h.value={},g.value="",F.value=!1,A.value=""}function ve(){Y(),Object.assign(r,i.fields,{order_date:i.order_date}),t.value=i.lines.map(e=>({...e,key:z++,ordered:Number(e.quantity)||1,filledPrice:null})),o.value=i.buyer}function R(e){return[401,419].includes(e?.status)?u.session_expired:Object.values(e?.errors||{}).flat().find(a=>typeof a=="string")??u.error}async function ye(e,a){const l=new URL(m.products,window.location.origin);return l.searchParams.set("q",e),o.value&&l.searchParams.set("buyer_id",o.value.id),w(l,{signal:a})}async function fe(){if(D?.abort(),i||!t.value.length)return;const e=new AbortController;D=e;const a=new URL(m.products,window.location.origin);t.value.forEach(l=>a.searchParams.append("skus[]",l.sku)),o.value&&a.searchParams.set("buyer_id",o.value.id);try{const l=new Map((await w(a,{signal:e.signal})).map(s=>[s.sku,s.price]));t.value.forEach(s=>{const d=l.get(s.sku);d===void 0||s.price!==s.filledPrice||(s.price=d,s.filledPrice=d)})}catch(l){e.signal.aborted||(g.value=R(l))}}function _e(e){const a=t.value.find(l=>(l.sku??"").toLowerCase()===e.sku.toLowerCase());a?a.quantity=String((Number(a.quantity)||0)+1):t.value.push({key:z++,sku:e.sku,name:e.name,image:e.image,stock:e.stock,minimum:e.minimum??1,vat:e.vat??0,quantity:String(e.minimum??1),price:e.price,filledPrice:e.price})}function he(e){G||(t.value.splice(e,1),h.value={})}function ge(){r.cod_amount=(V.value/100).toFixed(2)}function Z(){const e={order_date:r.order_date,warehouse_code:r.warehouse_code,receiver_name:r.receiver_name,receiver_mobile:r.receiver_mobile,delivery_address:r.delivery_address,expected_delivery_date:r.expected_delivery_date,payment_type:r.payment_type,payment_method:r.payment_type==="paid"?r.payment_method:"",payment_within_days:r.payment_type==="credit"?String(r.payment_within_days):"",delivery_charges:r.delivery_charges,cod_amount:r.cod_amount,notes:r.notes};return(t.value.length?t.value:[{sku:"",quantity:"1",price:"0"}]).map((l,s)=>({line:s+1,values:{order_reference:r.reference,sku:l.sku,quantity:String(l.quantity),unit_price:String(l.price),...s===0?e:{}}}))}function X(e){const a={},l={};Object.entries(e).forEach(([s,d])=>{Object.entries(d).forEach(([q,j])=>{["sku","quantity","unit_price"].includes(q)?t.value.length&&((l[s]??={})[q]=j):a[q]??=j})}),o.value||(a.buyer_id=u.required),t.value.length||(a.lines=u.add_product),v.value=a,h.value=l}function ke(e){const{reference:a,warehouse_code:l,expected_delivery_date:s,receiver_name:d,receiver_mobile:q,delivery_address:j,notes:xe,payment_type:B,delivery_charges:qe,cod_amount:Ee}=r;return{version:i.version,check:e,fields:{reference:a,warehouse_code:l,expected_delivery_date:s,receiver_name:d,receiver_mobile:q,delivery_address:j,notes:xe,payment_type:B,payment_method:B==="paid"?r.payment_method:"",payment_within_days:B==="credit"?String(r.payment_within_days):"",delivery_charges:qe,cod_amount:Ee},lines:t.value.map(N=>({id:N.id??null,sku:N.sku,quantity:String(N.quantity),unit_price:String(N.price)}))}}const ee=e=>i?w(m.save,{method:"PUT",csrfToken:x,body:ke(e),signal:e?k.signal:void 0}):e?w(m.validate,{method:"POST",csrfToken:x,body:{source:"manual",rows:Z()},signal:k.signal}):w(m.submit,{method:"POST",csrfToken:x,body:{source:"manual",company_id:o.value.company_id,buyer_id:o.value.id,rows:Z()}});async function ae(){k?.abort();const e=new AbortController;if(k=e,i&&!t.value.length){X({});return}try{const a=await ee(!0);X(a.errors??{})}catch(a){e.signal.aborted||(g.value=R(a))}}async function we(){if(!p.value){if(F.value=!0,g.value="",!t.value.length||!o.value){await ae();return}p.value=!0,clearTimeout(C),k?.abort(),await $;try{const e=await ee(!1);p.value=!1,P.value.close(),Y(),b("created",e.message)}catch(e){p.value=!1;const a=e.errors??{};e.status===422&&Object.keys(a).length&&Object.keys(a).every(l=>/^\d+$/.test(l))?X(a):a.buyer_id?v.value={...v.value,buyer_id:a.buyer_id[0]}:g.value=R(e)}}}return M(()=>o.value?.id,()=>{$=fe()}),M(V,(e,a)=>{i&&a>0&&r.cod_amount!==""&&f(r.cod_amount)===a&&(r.cod_amount=(e/100).toFixed(2))}),M([r,t,o],()=>{!F.value||p.value||(clearTimeout(C),C=setTimeout(ae,400))},{deep:!0}),Pe(()=>{clearTimeout(C),k?.abort(),D?.abort()}),E({open:me}),{edit:i,locked:G,lineDiscount:K,lineTotal:L,labels:u,urls:m,companies:O,warehouses:S,currency:_,money:ie,choice:se,fill:oe,integers:U,dialog:P,form:r,lines:t,buyer:o,fieldErrors:v,lineErrors:h,notice:g,submitting:p,search:A,searchProducts:ye,subtotal:H,vat:J,delivery:Q,total:V,itemCount:ne,hasErrors:ce,error:de,lineError:ue,halalas:f,close:be,guard:pe,addProduct:_e,removeLine:he,useTotal:ge,submit:we}},template:`
      <dialog ref="dialog" class="ow-dialog boi-dialog oc-dialog" :aria-label="labels.title" @cancel="guard">
        <div class="boi oc">
          <header class="boi-head">
            <span class="boi-head-icon"><OrderIcon :name="edit ? 'edit' : 'document'"/></span>
            <div class="boi-head-copy"><h2>{{ labels.title }}</h2><p>{{ labels.intro }}</p></div>
            <button type="button" class="boi-x" :aria-label="labels.close" :title="labels.close" :disabled="submitting" @click="close"><OrderIcon name="close"/></button>
          </header>

          <form id="oc-form" class="boi-body oc-body" autocomplete="off" novalidate @submit.prevent="submit">
            <div class="oc-main">
              <section class="boi-card">
                <h3>{{ labels.order_details }}</h3>
                <div class="oc-grid">
                  <label :class="{ 'oc-invalid': error('order_reference') }">{{ labels.reference }} <span v-if="!edit || edit.fields.reference" class="boi-required">*</span>
                    <ReferenceField v-model="form.reference" :url="urls.reference" :labels="labels" :placeholder="labels.reference_hint" :invalid="!!error('order_reference')"/>
                    <small v-if="error('order_reference')">{{ error('order_reference') }}</small>
                  </label>
                  <label :class="{ 'oc-invalid': error('order_date') }">{{ labels.order_date }} <span class="boi-required">*</span>
                    <input v-model="form.order_date" type="date" :disabled="!!edit" :aria-invalid="!!error('order_date')">
                    <small v-if="error('order_date')">{{ error('order_date') }}</small>
                  </label>
                  <div :class="['oc-field', 'oc-span', { 'oc-invalid': error('buyer_id') }]">
                    <span class="oc-label">{{ labels.buyer }} <span v-if="!edit" class="boi-required">*</span></span>
                    <p v-if="edit" class="oc-fixed"><OrderIcon name="user"/><bdi>{{ edit.buyer.name || '—' }}</bdi><template v-if="edit.buyer.company"> · <bdi>{{ edit.buyer.company }}</bdi></template></p>
                    <BuyerPicker v-else v-model="buyer" :url="urls.buyers" :labels="labels" :invalid="!!error('buyer_id')"/>
                    <small v-if="error('buyer_id')">{{ error('buyer_id') }}</small>
                  </div>
                  <label :class="{ 'oc-invalid': error('warehouse_code') }">{{ labels.warehouse }}
                    <select v-model="form.warehouse_code" :aria-invalid="!!error('warehouse_code')"><option value="">{{ labels.choose_warehouse }}</option>
                      <option v-for="warehouse in warehouses" :key="warehouse.code" :value="warehouse.code">{{ warehouse.name }} ({{ warehouse.code }})</option>
                    </select>
                    <small v-if="error('warehouse_code')">{{ error('warehouse_code') }}</small>
                  </label>
                  <label :class="{ 'oc-invalid': error('expected_delivery_date') }">{{ labels.expected_delivery }}
                    <input v-model="form.expected_delivery_date" type="date" :min="form.order_date" :aria-invalid="!!error('expected_delivery_date')">
                    <small v-if="error('expected_delivery_date')">{{ error('expected_delivery_date') }}</small>
                  </label>
                </div>
              </section>

              <section class="boi-card">
                <h3>{{ labels.delivery }}</h3>
                <div class="oc-grid">
                  <!-- Free-text fields are EditableText, not <input>s: browsers never autofill or restore them. -->
                  <label :class="{ 'oc-invalid': error('receiver_name') }">{{ labels.receiver_name }}
                    <EditableText v-model="form.receiver_name" class="oc-text" :label="labels.receiver_name" :maxlength="120" :invalid="!!error('receiver_name')"/>
                    <small v-if="error('receiver_name')">{{ error('receiver_name') }}</small>
                  </label>
                  <label :class="{ 'oc-invalid': error('receiver_mobile') }">{{ labels.receiver_mobile }}
                    <EditableText v-model="form.receiver_mobile" class="oc-text" :label="labels.receiver_mobile" dir="ltr" inputmode="tel" :maxlength="20" placeholder="05XXXXXXXX" :invalid="!!error('receiver_mobile')"/>
                    <small v-if="error('receiver_mobile')">{{ error('receiver_mobile') }}</small>
                  </label>
                  <label class="oc-span" :class="{ 'oc-invalid': error('delivery_address') }">{{ labels.delivery_address }}
                    <EditableText v-model="form.delivery_address" class="oc-text oc-area" multiline :maxlength="1000" :label="labels.delivery_address" :invalid="!!error('delivery_address')"/>
                    <small v-if="error('delivery_address')">{{ error('delivery_address') }}</small>
                  </label>
                  <label class="oc-span" :class="{ 'oc-invalid': error('notes') }">{{ labels.notes }}
                    <EditableText v-model="form.notes" class="oc-text oc-area" multiline :maxlength="2000" :placeholder="labels.notes_placeholder" :label="labels.notes"/>
                  </label>
                </div>
              </section>

              <section class="boi-card">
                <h3>{{ labels.products }} <span class="boi-required">*</span></h3>
                <p v-if="locked" class="oc-locked">{{ labels.items_locked_hint }}</p>
                <div v-else class="oc-search ow-search"><OrderIcon name="search"/>
                  <ComboInput v-model="search" :search="searchProducts" :item-key="product => product.sku" clear-on-pick :label="labels.search_products"
                    :placeholder="labels.search_products" :empty-text="labels.no_products" :loading-text="labels.searching" @pick="addProduct" v-slot="{ item: product }">
                    <img v-if="product.image" :src="product.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                    <span class="boi-picker-copy"><strong>{{ product.name }}</strong><small><bdi>{{ product.sku }}</bdi> · {{ product.price }}<template v-if="product.stock !== null"> · {{ fill(labels.stock, { count: integers.format(product.stock) }) }}</template></small></span>
                  </ComboInput>
                </div>
                <p v-if="!lines.length" :class="['oc-empty', { 'oc-empty-error': error('lines') }]"><OrderIcon name="box"/>{{ error('lines') || labels.empty_lines }}</p>
                <div v-else class="oc-lines-wrap">
                  <table class="oc-lines">
                    <thead><tr><th>{{ labels.product }}</th><th>{{ labels.quantity }}</th><th>{{ labels.unit_price }}</th><th class="oc-num">{{ labels.line_total }}</th><th><span class="boi-sr">{{ labels.remove }}</span></th></tr></thead>
                    <tbody>
                      <tr v-for="(line, index) in lines" :key="line.key">
                        <td><div class="oc-product">
                          <img v-if="line.image" :src="line.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                          <span><strong>{{ line.name }}</strong><small><bdi>{{ line.sku }}</bdi><template v-if="line.stock !== null"> · {{ fill(labels.stock, { count: integers.format(line.stock) }) }}</template><template v-if="line.minimum > 1"> · {{ fill(labels.min, { count: integers.format(line.minimum) }) }}</template></small>
                          <small v-if="lineError(index, 'sku')" class="oc-line-error">{{ lineError(index, 'sku') }}</small></span>
                        </div></td>
                        <td :class="{ 'oc-invalid': lineError(index, 'quantity') }"><input v-model="line.quantity" class="oc-qty" :disabled="locked" type="number" min="1" step="1" inputmode="numeric" :aria-label="labels.quantity+' '+line.name">
                          <small v-if="lineError(index, 'quantity')">{{ lineError(index, 'quantity') }}</small></td>
                        <td :class="{ 'oc-invalid': lineError(index, 'unit_price') }"><EditableText v-model="line.price" class="oc-text oc-price" inputmode="decimal" dir="ltr" :label="labels.unit_price+' '+line.name"/>
                          <small v-if="lineError(index, 'unit_price')">{{ lineError(index, 'unit_price') }}</small></td>
                        <td class="oc-num"><bdi>{{ money(lineTotal(line)) }}</bdi><small v-if="lineDiscount(line)">{{ fill(labels.discount, { amount: money(lineDiscount(line)) }) }}</small></td>
                        <td><button v-if="!locked" type="button" class="boi-row-remove" :aria-label="labels.remove" :title="labels.remove" @click="removeLine(index)"><OrderIcon name="close"/></button></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </section>
            </div>

            <aside class="oc-side">
              <section class="boi-card">
                <h3>{{ labels.payment }}</h3>
                <div class="oc-field">
                  <span class="oc-label">{{ labels.payment_type }}</span>
                  <div class="boi-segment oc-segment" role="radiogroup" :aria-label="labels.payment_type">
                    <button v-for="type in ['paid','credit']" :key="type" type="button" role="radio" :aria-checked="form.payment_type===type" :aria-pressed="form.payment_type===type" @click="form.payment_type=type">{{ labels[type] }}</button>
                  </div>
                </div>
                <div v-if="form.payment_type==='paid'" class="oc-field" :class="{ 'oc-invalid': error('payment_method') }">
                  <span class="oc-label">{{ labels.payment_method }}</span>
                  <div class="boi-segment oc-segment" role="radiogroup" :aria-label="labels.payment_method">
                    <button v-for="method in ['cash','pos','bank_transfer']" :key="method" type="button" role="radio" :aria-checked="form.payment_method===method" :aria-pressed="form.payment_method===method" @click="form.payment_method=method">{{ labels[method] }}</button>
                  </div>
                  <small v-if="error('payment_method')">{{ error('payment_method') }}</small>
                </div>
                <label v-else-if="form.payment_type==='credit'" class="oc-field" :class="{ 'oc-invalid': error('payment_within_days') }">{{ labels.payment_within }}
                  <input v-model="form.payment_within_days" type="number" min="1" max="365" inputmode="numeric">
                  <small v-if="error('payment_within_days')">{{ error('payment_within_days') }}</small>
                </label>
                <label class="oc-field" :class="{ 'oc-invalid': error('delivery_charges') }">{{ labels.delivery_charges }}
                  <span class="oc-money-input"><img :src="currency" alt=""><EditableText v-model="form.delivery_charges" class="oc-text" inputmode="decimal" dir="ltr" placeholder="0.00" :label="labels.delivery_charges"/></span>
                  <small v-if="error('delivery_charges')">{{ error('delivery_charges') }}</small>
                </label>
                <label class="oc-field" :class="{ 'oc-invalid': error('cod_amount') }">
                  <span class="oc-label-row">{{ labels.cod_amount }}<button type="button" class="boi-link oc-use-total" :disabled="!total" @click="useTotal">{{ labels.use_total }}</button></span>
                  <span class="oc-money-input"><img :src="currency" alt=""><EditableText v-model="form.cod_amount" class="oc-text" inputmode="decimal" dir="ltr" placeholder="0.00" :label="labels.cod_amount"/></span>
                  <small v-if="error('cod_amount')">{{ error('cod_amount') }}</small>
                </label>
              </section>

              <section class="boi-card oc-summary">
                <h3>{{ labels.summary }}</h3>
                <dl>
                  <div><dt>{{ choice(labels.items_count, lines.length) }}</dt><dd></dd></div>
                  <div><dt>{{ labels.subtotal }}</dt><dd><img :src="currency" alt=""><bdi>{{ money(subtotal) }}</bdi></dd></div>
                  <div><dt>{{ labels.vat }}</dt><dd><img :src="currency" alt=""><bdi>{{ money(vat) }}</bdi></dd></div>
                  <div><dt>{{ labels.delivery_charges }}</dt><dd><img :src="currency" alt=""><bdi>{{ money(delivery) }}</bdi></dd></div>
                  <div class="oc-total"><dt>{{ labels.total }}</dt><dd><img :src="currency" alt=""><bdi>{{ money(total) }}</bdi></dd></div>
                </dl>
              </section>
            </aside>
          </form>

          <footer class="boi-foot">
            <div class="boi-foot-status" role="status">
              <template v-if="notice"><span class="boi-dot boi-dot-error"></span>{{ notice }}</template>
              <template v-else-if="hasErrors"><span class="boi-dot boi-dot-error"></span>{{ labels.fix_errors }}</template>
            </div>
            <button type="button" class="ow-btn" :disabled="submitting" @click="close">{{ labels.cancel }}</button>
            <button type="submit" form="oc-form" class="ow-btn ow-primary" :disabled="submitting">
              <span v-if="submitting" class="boi-spinner"></span><OrderIcon v-else name="check"/> {{ submitting ? labels.submitting : labels.submit }}
            </button>
          </footer>
        </div>
      </dialog>
    `};export{je as B,Re as O};
