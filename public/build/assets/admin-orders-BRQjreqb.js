import"./vue.esm-bundler-tQXDEWSY.js";import{r as ne,u as vt}from"./api-CVzQe9es.js";import{F as ft}from"./FilterDrawer-HI-m9mgc.js";import{O as ke}from"./OrderIcon-CPVEZr7w.js";import{w as fe,d as st,a as l,o as Fe,n as _e,b as k,r as yt,c as gt}from"./runtime-dom.esm-bundler-CR9juz1X.js";const ht={components:{OrderIcon:ke},props:["order","loading","error","labels","currency","date","number","money","statusName"],emits:["close","retry","status","copy"],template:`
        <aside class="ow-drawer" aria-labelledby="ow-drawer-title">
            <header class="ow-drawer-header">
                <h3 id="ow-drawer-title"><OrderIcon name="document"/> {{ labels.details }}</h3>
                <button class="ow-icon-button" type="button" :aria-label="labels.close" @click="$emit('close')"><OrderIcon name="close"/></button>
            </header>
            <p v-if="loading && !order" class="ow-feedback" role="status">{{ labels.loading }}</p>
            <p v-else-if="error && !order" class="ow-feedback ow-error" role="alert">{{ error }} <button type="button" class="ow-text" @click="$emit('retry')">{{ labels.refresh }}</button></p>
            <template v-if="order">
                <div class="ow-drawer-body">
                    <section class="ow-order-hero">
                        <div><strong><bdi>{{ order.number }}</bdi></strong><small v-if="order.reference">{{ labels.reference }} <bdi>{{ order.reference }}</bdi></small><small>{{ date(order.created_at) }}</small></div>
                        <div><button type="button" class="ow-icon-button" :aria-label="labels.copy" :title="labels.copy" @click="$emit('copy',order.number)"><OrderIcon name="copy"/></button>
                            <span :class="['ow-status','ow-'+order.status]">{{ statusName(order.status) }}</span></div>
                    </section>
                    <section class="ow-drawer-section">
                        <h4><OrderIcon name="building"/> {{ labels.organization }}</h4>
                        <div class="ow-detail-grid">
                            <div><OrderIcon name="building"/><span><small>{{ labels.company }}</small><strong>{{ order.company || '—' }}</strong></span></div>
                            <div><OrderIcon name="user"/><span><small>{{ labels.buyer }}</small><strong>{{ order.buyer || '—' }}</strong></span></div>
                        </div>
                    </section>
                    <div class="ow-detail-grid ow-detail-totals">
                        <div><OrderIcon name="box"/><span><small>{{ labels.items }}</small><strong>{{ number(order.item_count) }}</strong></span></div>
                        <div><OrderIcon name="coins"/><span><small>{{ labels.total }}</small><strong class="ow-money"><img :src="currency" alt=""><bdi>{{ money(order.total) }}</bdi></strong></span></div>
                    </div>
                    <section v-if="order.origin && order.origin.source !== 'buyer'" class="ow-drawer-section ow-origin">
                        <h4><OrderIcon name="upload"/> {{ labels.activity.origin }}</h4>
                        <p><strong>{{ labels.activity.source[order.origin.source] || order.origin.source }}</strong>
                            <span v-if="order.origin.by">{{ ' ' + labels.activity.by.replace(':name', order.origin.by) }}</span></p>
                        <p v-if="order.origin.file"><small>{{ labels.activity.from_file.replace(':file', order.origin.file) }}</small></p>
                        <a v-if="order.origin.activity" class="ow-text" :href="order.origin.activity">{{ labels.activity.view_activity }}</a>
                    </section>
                    <section class="ow-drawer-section">
                        <h4><OrderIcon name="truck"/> {{ labels.timeline }}</h4>
                        <ol class="ow-timeline">
                            <li><span aria-hidden="true">✓</span><strong>{{ labels.placed }}</strong><time>{{ date(order.created_at) }}</time></li>
                            <li v-for="event in order.timeline" :key="event.status" :class="'ow-timeline-'+event.state"
                                :aria-current="event.state==='current'?'step':undefined">
                                <span aria-hidden="true">{{ event.state==='completed' ? '✓' : event.state==='current' ? '●' : '' }}</span>
                                <strong>{{ statusName(event.status) }}</strong>
                                <time v-if="event.at" :datetime="event.at">{{ date(event.at) }}</time>
                                <small v-else>{{ labels.timeline_states[event.state] }}</small>
                            </li>
                        </ol>
                    </section>
                    <section class="ow-drawer-section">
                        <h4><OrderIcon name="box"/> {{ labels.items }} ({{ number(order.item_count) }})</h4>
                        <ul class="ow-items">
                            <li v-for="item in order.items" :key="item.id">
                                <div class="ow-item-image"><OrderIcon name="box"/><img v-if="item.image" :src="item.image" alt="" @error="$event.target.hidden=true"></div>
                                <div><strong>{{ item.name }}</strong><small v-if="item.sku" dir="ltr">{{ item.sku }}</small></div>
                                <div class="ow-item-price"><small>{{ number(item.quantity) }} × {{ money(item.price) }}</small><strong>{{ money(item.total ?? item.price * item.quantity) }}</strong></div>
                            </li>
                        </ul>
                    </section>
                    <section v-if="order.notes || order.delivery_address" class="ow-drawer-section">
                        <template v-if="order.delivery_address"><h4>{{ labels.address }}</h4><p class="ow-note">{{ order.delivery_address }}</p></template>
                        <template v-if="order.notes"><h4>{{ labels.notes }}</h4><p class="ow-note">{{ order.notes }}</p></template>
                    </section>
                </div>
                <footer class="ow-drawer-footer">
                    <a class="ow-btn" :href="order.url"><OrderIcon name="eye"/> {{ labels.full_order }}</a>
                    <a class="ow-btn" :href="order.url+'?print=1'" target="_blank" rel="noopener"><OrderIcon name="print"/> {{ labels.print }}</a>
                    <button v-if="order.next_statuses.length" class="ow-btn ow-primary" type="button" @click="$emit('status',order)">{{ labels.update_status }} ⌄</button>
                </footer>
            </template>
        </aside>
    `},Ze={inheritAttrs:!1,props:{modelValue:{type:String,default:""},placeholder:{type:String,default:""},label:{type:String,default:""},invalid:Boolean,disabled:Boolean,dir:{type:String,default:null},inputmode:{type:String,default:null},maxlength:{type:Number,default:null},cell:{type:String,default:null},role:{type:String,default:"textbox"},multiline:Boolean},emits:["update:modelValue","input","enter","keydown","focus","blur"],setup(d,{emit:b,expose:h,attrs:f}){const m=l(null);let y=!1;const x=i=>{const g=d.multiline?i.replace(/\r\n?/g,`
`):i.replace(/[\r\n]+/g," ");return d.maxlength?g.slice(0,d.maxlength):g};function q(){const i=document.createRange();i.selectNodeContents(m.value),i.collapse(!1);const g=window.getSelection();g.removeAllRanges(),g.addRange(i)}function w(i){if(!m.value||y||m.value.textContent===i)return;const g=document.activeElement===m.value;m.value.textContent=i,g&&q()}fe(()=>d.modelValue,i=>w(i??"")),st(()=>w(d.modelValue??""));function _(){if(y)return;let i=m.value.textContent;i===""&&m.value.innerHTML!==""&&(m.value.innerHTML="");const g=x(i);g!==i&&(m.value.textContent=g,q(),i=g),b("update:modelValue",i),b("input",i)}function C(i){i.preventDefault();const g=x(i.clipboardData?.getData("text/plain")??"");document.execCommand("insertText",!1,g)}function P(i){if(i.key==="Enter"&&!i.isComposing&&!d.multiline){i.preventDefault(),b("keydown",i),b("enter",i);return}b("keydown",i)}function V(){y=!1,_()}function z(){m.value&&(m.value.focus({preventScroll:!0}),q())}return h({focus:z,el:m,set:w}),{el:m,typed:_,paste:C,key:P,composed:V,attrs:f,onCompositionStart:()=>{y=!0}}},template:`
      <div ref="el" v-bind="attrs" class="et" :class="{ 'et-multiline': multiline }" :contenteditable="disabled ? 'false' : 'plaintext-only'" :role="role" :tabindex="disabled ? -1 : 0"
        :data-cell="cell" :data-placeholder="placeholder" :aria-placeholder="placeholder || null" :title="label || null" :aria-label="label || null"
        :aria-invalid="invalid" :aria-disabled="disabled || null" :aria-multiline="multiline ? 'true' : 'false'" :dir="dir" :inputmode="inputmode" spellcheck="false"
        @input="typed" @paste="paste" @keydown="key" @compositionstart="onCompositionStart" @compositionend="composed"
        @focus="$emit('focus', $event)" @blur="$emit('blur', $event)"></div>
    `},He={components:{EditableText:Ze},inheritAttrs:!1,props:{modelValue:{type:String,default:""},search:{type:Function,required:!0},itemKey:{type:Function,required:!0},label:{type:String,default:""},placeholder:{type:String,default:""},emptyText:{type:String,default:""},loadingText:{type:String,default:""},invalid:Boolean,disabled:Boolean,clearOnPick:Boolean,inputClass:{type:[String,Array,Object],default:""},cell:{type:String,default:null},minWidth:{type:Number,default:320},delay:{type:Number,default:200}},emits:["update:modelValue","pick","input","enter","focus","blur"],setup(d,{emit:b,expose:h}){const f=l(null),m=()=>f.value?.el,y=l(!1),x=l([]),q=l(!1),w=l(0),_=l({top:0,left:0,width:d.minWidth}),C="cb-"+Math.random().toString(36).slice(2,9);let P,V,z=!1;function i(){if(!m())return;const u=m().getBoundingClientRect(),n=Math.max(u.width,d.minWidth),O=Math.max(8,Math.min(u.left,window.innerWidth-n-8));_.value={top:u.bottom+4,left:O,width:n}}function g(u){const n=u?"addEventListener":"removeEventListener";window[n]("scroll",i,!0),window[n]("resize",i)}function p(u){clearTimeout(P),q.value=!0,P=setTimeout(async()=>{V?.abort();const n=new AbortController;V=n;try{const O=await d.search(u.trim(),n.signal);if(n.signal.aborted)return;x.value=O??[],w.value=0,q.value=!1,z&&(z=!1,x.value[0]&&D(x.value[0]))}catch{n.signal.aborted||(x.value=[],q.value=!1)}},d.delay)}function S(){d.disabled||(i(),y.value||g(!0),y.value=!0,p(d.clearOnPick?m()?.textContent??"":d.modelValue))}function T(){y.value&&g(!1),y.value=!1,z=!1,clearTimeout(P),V?.abort()}function D(u){u&&(b("pick",u),d.clearOnPick&&b("update:modelValue",""),T(),_e(()=>f.value?.set(d.clearOnPick?"":d.modelValue)))}function E(u){b("update:modelValue",u),b("input",u),y.value||(i(),g(!0),y.value=!0),p(u)}function X(u){if(u.key==="ArrowDown"||u.key==="ArrowUp"){if(u.preventDefault(),!y.value){S();return}const n=x.value.length;n&&(w.value=(w.value+(u.key==="ArrowDown"?1:-1)+n)%n)}else if(u.key==="Enter"){u.preventDefault(),y.value&&q.value?z=!0:y.value&&x.value[w.value]?D(x.value[w.value]):b("enter",u);return}else u.key==="Escape"&&y.value?(u.preventDefault(),u.stopPropagation(),T()):u.key==="Tab"&&T()}function j(u){b("focus",u),S()}function K(u){b("blur",u),T()}return Fe(T),h({focus:()=>f.value?.focus()}),{field:f,open:y,items:x,loading:q,active:w,place:_,listId:C,pick:D,typed:E,key:X,focus:j,blur:K}},template:`
      <EditableText ref="field" :model-value="modelValue" :class="inputClass" :cell="cell" :label="label" :placeholder="placeholder" :disabled="disabled" :invalid="invalid"
        role="combobox" aria-autocomplete="list" :aria-expanded="open" :aria-controls="listId"
        @input="typed" @focus="focus" @blur="blur" @keydown="key"/>
      <ul v-if="open" :id="listId" class="boi-picker" role="listbox" :style="{ top: place.top+'px', left: place.left+'px', width: place.width+'px' }" @mousedown.prevent>
        <li v-if="loading && !items.length" class="boi-picker-empty">{{ loadingText }}</li>
        <li v-else-if="!items.length" class="boi-picker-empty">{{ emptyText }}</li>
        <li v-for="(item, position) in items" :key="itemKey(item)" role="option" :aria-selected="position===active"
          :class="{ 'boi-picker-active': position===active }" @mouseenter="active=position" @mousedown.prevent="pick(item)">
          <slot :item="item"/>
        </li>
      </ul>
    `},ot={components:{ComboInput:He,OrderIcon:ke},props:{modelValue:{type:Object,default:null},url:{type:String,required:!0},labels:{type:Object,required:!0},disabled:Boolean,invalid:Boolean},emits:["update:modelValue"],setup(d,{emit:b}){const h=l(""),f=l(!1),m=l(null);async function y(_,C){const P=new URL(d.url,window.location.origin);return _&&P.searchParams.set("q",_),ne(P,{signal:C})}function x(){f.value=!0,h.value="",_e(()=>m.value?.focus())}function q(_){b("update:modelValue",_),f.value=!1,document.activeElement?.blur()}function w(){b("update:modelValue",null),x()}return{query:h,editing:f,combo:m,search:y,edit:x,choose:q,clear:w}},template:`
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
    `},wt={components:{OrderIcon:ke,BuyerPicker:ot,ComboInput:He,EditableText:Ze},props:["config"],emits:["done","close","busy"],setup({config:d},{emit:b}){const{labels:h,urls:f,csrf:m,companies:y,columns:x,required:q,locale:w,orderFields:_=[],warehouses:C=[]}=d,P=new Intl.NumberFormat(w),V=e=>P.format(e??0),z=(e,a=h.error)=>[401,419].includes(e?.status)?h.session_expired:Object.values(e?.errors||{}).flat()[0]??a,i=(e,a)=>{const s=e.split("|");return(a===1?s[0]:s[s.length-1]).replace(/^(\{\d+\}|\[[^\]]*\])\s*/,"").replace(":count",V(a))},g=(e,a)=>Object.entries(a).reduce((s,[M,ue])=>s.replace(":"+M,ue),e),p=l(null),S=l(null),T=k(()=>p.value?.id??""),D=l(null),E=l(null),X=l(!1),j=l(!1),K=l(0),u=l([]),n=l([]),O=l({}),A=l(!1),Z=l(!1),L=l(""),Y=l(""),U=l("all"),R=l(1),G=l(25);let Q,le,se=0,oe=0;const F=l([]),$=e=>O.value[e]??null,ae=k(()=>n.value.reduce((e,a,s)=>e+($(s)?1:0),0)),me=k(()=>Object.values(O.value).reduce((e,a)=>e+Object.keys(a).length,0)),ye=k(()=>n.value.length-ae.value),ge=k(()=>new Set(n.value.map(e=>e.values.order_reference.trim().toLowerCase()).filter(Boolean)).size),re=l(new Set);function ee(e){re.value.has(e.key)||(re.value=new Set([...re.value,e.key])),de()}const N=k(()=>{const e=Y.value.trim().toLowerCase();return n.value.map((a,s)=>({row:a,index:s})).filter(({row:a,index:s})=>re.value.has(a.key)?!0:U.value==="valid"&&$(s)||U.value==="invalid"&&!$(s)?!1:!e||String(a.line).includes(e)||x.some(M=>a.values[M].toLowerCase().includes(e)))}),J=k(()=>Math.max(1,Math.ceil(N.value.length/G.value))),ie=k(()=>N.value.slice((R.value-1)*G.value,R.value*G.value)),r=k(()=>{const e=Math.max(1,Math.min(R.value-2,J.value-4));return Array.from({length:Math.min(5,J.value)},(a,s)=>e+s)}),c=k(()=>{const e=new Set;return n.value.map(a=>{const s=a.values.order_reference.trim().toLowerCase();return!s||e.has(s)?!1:(e.add(s),!0)})}),I=e=>x.filter(a=>$(e)?.[a]),H=(e,a)=>!c.value[e]&&_.includes(a)?h.same_as_order:a==="order_date"?h.today_default:"";function te(e,a){const s=document.querySelector(`[data-cell="${e}:${a}"]`);s&&(s.scrollIntoView({block:"nearest",inline:"center"}),s.focus({preventScroll:!0}))}function ce(e,a){const s=ie.value[e+1];s&&te(s.row.key,a)}const pe=k(()=>n.value.length?3:T.value?2:1),xe=k(()=>n.value.length>0&&me.value===0&&!A.value&&!Z.value&&!!T.value);fe([Y,U,G],()=>{R.value=1,re.value=new Set}),fe([Z,()=>n.value.length],([e,a])=>b("busy",e||a>0)),fe(J,e=>{R.value>e&&(R.value=e)});function Oe(e){if(u.value=[],!!e){if(!/\.xlsx$/i.test(e.name)){u.value=[h.wrong_type];return}E.value=e}}function Ve(e){Oe(e.target.files[0]??null)}function Ie(e){X.value=!1,Oe(e.dataTransfer?.files?.[0]??null)}function he(){E.value=null,u.value=[],D.value&&(D.value.value="")}function ve(e){return e>=1048576?(e/1048576).toFixed(1)+" MB":Math.max(1,Math.round(e/1024))+" KB"}async function Ne(){if(!E.value||j.value)return;j.value=!0,K.value=0,u.value=[],L.value="";const e=new FormData;e.append("file",E.value);try{const a=await vt(f.preview,e,m,s=>{K.value=s});S.value=E.value?.name??null,n.value=a.rows.map(s=>({key:oe++,line:s.line,values:{...s.values}})),O.value=a.errors??{},Y.value="",U.value=Object.keys(O.value).length?"invalid":"all",R.value=1}catch(a){const s=[401,419].includes(a.status)?[]:Object.values(a.errors||{}).flat();u.value=s.length?s:[z(a)]}finally{j.value=!1}}function Ce(){clearTimeout(le),Q?.abort(),se++,A.value=!1,n.value=[],O.value={},F.value=[],E.value=null,L.value="",D.value&&(D.value.value="")}function we(){return n.value.map(e=>({line:e.line,values:e.values}))}function de(e=350){A.value=!0,clearTimeout(le),le=setTimeout(Me,e)}async function Me(){if(Q?.abort(),!n.value.length){O.value={},A.value=!1;return}const e=new AbortController;Q=e;const a=++se;try{const s=await ne(f.validate,{method:"POST",body:{rows:we()},csrfToken:m,signal:e.signal});a===se&&(O.value=s.errors??{})}catch(s){e.signal.aborted||(L.value=z(s))}finally{a===se&&(A.value=!1)}}const W=k(()=>new Set(F.value)),Se=k(()=>N.value.length>0&&N.value.every(({row:e})=>W.value.has(e.key))),Be=k(()=>N.value.some(({row:e})=>W.value.has(e.key)));function ze(e,a){F.value=a?[...F.value,e]:F.value.filter(s=>s!==e)}function Ae(e){const a=N.value.map(({row:s})=>s.key);F.value=e?[...new Set([...F.value,...a])]:F.value.filter(s=>!a.includes(s))}function De(e){const a=new Map;for(const s of n.value){const M=s.values.order_reference.trim().toLowerCase();if(M){if(!a.has(M))a.set(M,{values:{...s.values},moved:e.has(s.key)});else if(!e.has(s.key)){const ue=a.get(M);ue.moved&&(_.forEach(be=>{s.values[be].trim()||(s.values[be]=ue.values[be])}),ue.moved=!1)}}}n.value=n.value.filter(s=>!e.has(s.key)),F.value=F.value.filter(s=>!e.has(s)),O.value={},de(0)}function Le(){const e=W.value;De(new Set(e))}function Ee(){const e=N.value.findIndex(({index:M})=>$(M)),a=e>=0?N.value[e]:null;if(!a)return U.value="invalid",_e(Ee);R.value=Math.floor(e/G.value)+1;const s=x.find(M=>$(a.index)?.[M]);_e(()=>te(a.row.key,s))}async function qe(e,a){const s=new URL(f.products,window.location.origin);return s.searchParams.set("q",e),ne(s,{signal:a})}function Te(e){const a=e.toLowerCase();return C.filter(s=>!a||s.code.toLowerCase().includes(a)||s.name.toLowerCase().includes(a)).slice(0,30)}function Re(e,a){e.values.sku=a.sku,e.values.unit_price||(e.values.unit_price=a.price),ee(e),de(0)}function $e(e,a){e.values.warehouse_code=a.code,ee(e),de(0)}const We=(e,a,s)=>[h.row+" "+e.line+" · "+h.columns[s],$(a)?.[s]].filter(Boolean).join(" — ");function Ue(e){De(new Set([n.value[e].key]))}async function Xe(){if(xe.value){Z.value=!0,L.value="";try{const e=await ne(f.submit,{method:"POST",csrfToken:m,body:{company_id:p.value.company_id,buyer_id:p.value.id,file_name:S.value,rows:we()}});Ce(),Z.value=!1,b("done",e.message)}catch(e){const a=e.errors??{},s=Object.keys(a).every(M=>/^\d+$/.test(M));e.status===422&&s&&Object.keys(a).length?(O.value=a,U.value="invalid",L.value=h.still_invalid):L.value=z(e),Z.value=!1}}}return Fe(()=>{clearTimeout(le),Q?.abort()}),{labels:h,urls:f,companies:y,columns:x,required:q,number:V,fill:g,buyer:p,buyerId:T,fileInput:D,file:E,uploading:j,progress:K,fileErrors:u,rows:n,errors:O,pending:A,submitting:Z,notice:L,search:Y,filter:U,page:R,perPage:G,rowErrors:$,invalidRows:ae,errorCells:me,validRows:ye,orderCount:ge,visible:N,lastPage:J,pageRows:ie,pages:r,canSubmit:xe,dragging:X,step:pe,placeholder:H,issueColumns:I,focusCell:te,moveDown:ce,choice:i,selected:F,selectedSet:W,allVisibleSelected:Se,someVisibleSelected:Be,toggleRow:ze,toggleAll:Ae,deleteSelected:Le,nextError:Ee,touch:ee,searchProducts:qe,searchWarehouses:Te,pickProduct:Re,pickWarehouse:$e,cellLabel:We,pick:Ve,drop:Ie,clearFile:he,size:ve,upload:Ne,reset:Ce,schedule:de,removeRow:Ue,submit:Xe}},template:`
      <div :class="['boi', { 'boi-wide': rows.length }]">
        <header class="boi-head">
          <span class="boi-head-icon"><OrderIcon name="upload"/></span>
          <div class="boi-head-copy"><h2>{{ labels.title }}</h2><p>{{ labels.intro }}</p></div>
          <button type="button" class="boi-x" :aria-label="labels.close" :title="labels.close" :disabled="submitting" @click="$emit('close')"><OrderIcon name="close"/></button>
        </header>

        <ol class="boi-steps">
          <li v-for="(name, index) in [labels.step_customer, labels.step_upload, labels.step_review]" :key="index"
            :class="{ 'boi-step-done': step > index + 1, 'boi-step-current': step === index + 1 }" :aria-current="step === index + 1 ? 'step' : undefined">
            <span class="boi-step-dot"><OrderIcon v-if="step > index + 1" name="check"/><template v-else>{{ number(index + 1) }}</template></span>{{ name }}
          </li>
        </ol>

        <div class="boi-body">
          <template v-if="!rows.length">
            <section class="boi-card">
              <h3>{{ labels.step_customer }}</h3>
              <p class="boi-muted">{{ labels.customer_hint }}</p>
              <div class="boi-field">
                <span class="boi-field-label">{{ labels.buyer }}</span>
                <BuyerPicker v-model="buyer" :url="urls.buyers" :labels="labels"/>
              </div>
            </section>

            <section class="boi-card">
              <h3>{{ labels.step_upload }}</h3>
              <label v-if="!file" :class="['boi-drop', { 'boi-dragging': dragging }]" @dragenter.prevent="dragging=true" @dragover.prevent="dragging=true" @dragleave.prevent="dragging=false" @drop.prevent="drop">
                <input ref="fileInput" class="boi-file-input" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" @change="pick">
                <span class="boi-drop-icon"><OrderIcon name="upload"/></span>
                <strong>{{ labels.drop_title }}</strong>
                <span>{{ labels.drop_or }} <span class="boi-link">{{ labels.browse }}</span></span>
                <small>{{ labels.drop_hint }}</small>
              </label>
              <div v-else class="boi-file-chip">
                <span class="boi-file-icon"><OrderIcon name="document"/></span>
                <div><strong><bdi>{{ file.name }}</bdi></strong><small>{{ size(file.size) }}</small></div>
                <button type="button" class="boi-x" :aria-label="labels.remove_file" :title="labels.remove_file" :disabled="uploading" @click="clearFile"><OrderIcon name="close"/></button>
              </div>
              <div v-if="uploading" class="boi-progress" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100"><span :style="{ width: progress+'%' }"></span></div>
              <div v-if="fileErrors.length" class="boi-alert" role="alert"><ul><li v-for="(message,index) in fileErrors" :key="index">{{ message }}</li></ul></div>
              <p class="boi-template">{{ labels.template_hint }} <a :href="urls.template"><OrderIcon name="download"/> {{ labels.template }}</a></p>
            </section>
          </template>

          <template v-else>
            <div class="boi-customer-bar">
              <strong>{{ labels.importing_for }}</strong>
              <BuyerPicker v-model="buyer" :url="urls.buyers" :labels="labels" :disabled="submitting"/>
              <button type="button" class="ow-btn boi-replace" :disabled="submitting" @click="reset"><OrderIcon name="refresh"/> {{ labels.replace_file }}</button>
            </div>

            <div class="boi-metrics">
              <div class="boi-metric boi-metric-valid"><span class="boi-metric-icon"><OrderIcon name="check"/></span><div><strong>{{ number(validRows) }}</strong><span>{{ labels.valid_rows }}</span></div></div>
              <div :class="['boi-metric', errorCells ? 'boi-metric-error' : 'boi-metric-clear']"><span class="boi-metric-icon"><OrderIcon name="reject"/></span><div><strong>{{ number(errorCells) }}</strong><span>{{ labels.error_cells }}</span></div></div>
              <div class="boi-metric"><span class="boi-metric-icon"><OrderIcon name="box"/></span><div><strong>{{ number(rows.length) }}</strong><span>{{ labels.total_rows }} · {{ fill(labels.orders_in_file, { count: number(orderCount) }) }}</span></div></div>
            </div>

            <div class="boi-toolbar">
              <div class="ow-search boi-grid-search"><OrderIcon name="search"/><EditableText v-model="search" :placeholder="labels.search" :label="labels.search" role="searchbox"/></div>
              <div class="boi-segment" role="group">
                <button v-for="key in ['all','valid','invalid']" :key="key" type="button" :aria-pressed="filter===key" @click="filter=key">
                  {{ labels['filter_'+key] }}<span class="boi-count">{{ number(key==='all' ? rows.length : key==='valid' ? validRows : invalidRows) }}</span>
                </button>
              </div>
              <span v-if="pending" class="boi-checking" role="status"><span class="boi-spinner"></span>{{ labels.validating }}</span>
            </div>
            <div v-if="notice" class="boi-alert" role="alert">{{ notice }}</div>
            <div v-if="selected.length" class="boi-bulk" role="region" :aria-label="labels.delete_selected">
              <strong>{{ fill(labels.selected, { count: number(selected.length) }) }}</strong>
              <button type="button" class="ow-btn ow-danger" :disabled="submitting" @click="deleteSelected"><OrderIcon name="close"/> {{ labels.delete_selected }}</button>
              <button type="button" class="ow-btn" @click="selected = []">{{ labels.clear_selection }}</button>
            </div>

            <div class="boi-grid-wrap" role="region" :aria-label="labels.title" tabindex="0">
              <table class="boi-grid">
                <thead><tr>
                  <th class="boi-sticky boi-check"><input type="checkbox" :checked="allVisibleSelected" :indeterminate.prop="!allVisibleSelected && someVisibleSelected"
                    :aria-label="labels.select_all" :title="labels.select_all" :disabled="submitting || !visible.length" @change="toggleAll($event.target.checked)"></th>
                  <th class="boi-sticky boi-sticky-row">{{ labels.row }}</th><th>{{ labels.status }}</th><th>{{ labels.issues }}</th>
                  <th v-for="column in columns" :key="column">{{ labels.columns[column] }}<span v-if="required.includes(column)" class="boi-required" aria-hidden="true">*</span></th>
                  <th><span class="boi-sr">{{ labels.remove_row }}</span></th>
                </tr></thead>
                <tbody>
                   <tr v-for="({ row, index }, position) in pageRows" :key="row.key" :class="{ 'boi-row-invalid': rowErrors(index), 'boi-row-selected': selectedSet.has(row.key) }">
                    <td class="boi-sticky boi-check"><input type="checkbox" :checked="selectedSet.has(row.key)" :aria-label="fill(labels.select_row, { row: row.line })" :disabled="submitting" @change="toggleRow(row.key, $event.target.checked)"></td>
                    <th class="boi-sticky boi-sticky-row" scope="row">{{ number(row.line) }}</th>
                    <td><span :class="['boi-status', rowErrors(index) ? 'boi-status-error' : 'boi-status-valid']">{{ rowErrors(index) ? labels.invalid : labels.valid }}</span></td>
                    <td class="boi-issues"><div class="boi-issue-list">
                      <button v-for="column in issueColumns(index).slice(0, 3)" :key="column" type="button" class="boi-issue" :title="rowErrors(index)[column]" @click="focusCell(row.key, column)">{{ labels.columns[column] }}</button>
                      <button v-if="issueColumns(index).length > 3" type="button" class="boi-issue boi-issue-more" :title="issueColumns(index).slice(3).map(column => labels.columns[column]).join(', ')"
                        @click="focusCell(row.key, issueColumns(index)[3])">+{{ number(issueColumns(index).length - 3) }}</button>
                      <span v-if="!rowErrors(index)" class="boi-dash">—</span>
                    </div></td>
                    <td v-for="column in columns" :key="column" :class="['boi-cell', { 'boi-cell-invalid': rowErrors(index)?.[column], 'boi-cell-wide': ['delivery_address','warehouse_code','notes'].includes(column) }]">
                      <ComboInput v-if="column==='sku'" v-model="row.values.sku" :cell="row.key+':sku'" :search="searchProducts" :item-key="item => item.sku"
                        :label="cellLabel(row, index, 'sku')" :placeholder="labels.search_products" :invalid="!!rowErrors(index)?.sku" :disabled="submitting"
                        :empty-text="labels.no_products" :loading-text="labels.validating" @input="touch(row)" @pick="item => pickProduct(row, item)" @enter="moveDown(position, 'sku')"
                        v-slot="{ item }">
                        <img v-if="item.image" :src="item.image" alt=""><span v-else class="boi-picker-blank"><OrderIcon name="box"/></span>
                        <span class="boi-picker-copy"><strong>{{ item.name }}</strong><small><bdi>{{ item.sku }}</bdi> · {{ item.price }}<template v-if="item.stock !== null"> · {{ fill(labels.stock, { count: number(item.stock) }) }}</template></small></span>
                      </ComboInput>
                      <ComboInput v-else-if="column==='warehouse_code'" v-model="row.values.warehouse_code" :cell="row.key+':warehouse_code'" :search="searchWarehouses" :item-key="item => item.code"
                        :label="cellLabel(row, index, 'warehouse_code')" :placeholder="placeholder(index, column) || labels.search_warehouses" :invalid="!!rowErrors(index)?.warehouse_code" :disabled="submitting"
                        :empty-text="labels.no_warehouses" :loading-text="labels.validating" :delay="0" @input="touch(row)" @pick="item => pickWarehouse(row, item)" @enter="moveDown(position, 'warehouse_code')"
                        v-slot="{ item }">
                        <span class="boi-picker-blank"><OrderIcon name="building"/></span>
                        <span class="boi-picker-copy"><strong>{{ item.name }}</strong><small><bdi>{{ item.code }}</bdi></small></span>
                      </ComboInput>
                      <EditableText v-else v-model="row.values[column]" :cell="row.key+':'+column" :placeholder="placeholder(index, column)" :label="cellLabel(row, index, column)"
                        :invalid="!!rowErrors(index)?.[column]" :disabled="submitting" @input="touch(row)" @enter="moveDown(position, column)"/>
                      <small v-if="rowErrors(index)?.[column]">{{ rowErrors(index)[column] }}</small>
                    </td>
                    <td><button type="button" class="boi-row-remove" :aria-label="labels.remove_row" :title="labels.remove_row" :disabled="submitting" @click="removeRow(index)"><OrderIcon name="close"/></button></td>
                  </tr>
                </tbody>
              </table>
              <p v-if="!visible.length" class="boi-empty">{{ labels.no_matches }}</p>
            </div>


            <div class="boi-pagination">
              <p>{{ fill(labels.results, { first: number(visible.length ? (page-1)*perPage+1 : 0), last: number(Math.min(page*perPage, visible.length)), total: number(visible.length) }) }}</p>
              <div class="ow-tools">
                <select v-model.number="perPage" :aria-label="labels.per_page"><option v-for="size in [25,50,100]" :key="size" :value="size">{{ number(size) }} {{ labels.per_page }}</option></select>
                <button type="button" class="ow-btn" :aria-label="labels.previous" :disabled="page<=1" @click="page--">‹</button>
                <button v-for="target in pages" :key="target" type="button" :class="['ow-btn',{'ow-primary':target===page}]" :aria-current="target===page?'page':undefined" @click="page=target">{{ number(target) }}</button>
                <button type="button" class="ow-btn" :aria-label="labels.next" :disabled="page>=lastPage" @click="page++">›</button>
              </div>
            </div>
          </template>
        </div>

        <footer class="boi-foot">
          <div v-if="rows.length" class="boi-foot-status" role="status">
            <template v-if="pending"><span class="boi-spinner"></span>{{ labels.validating }}</template>
            <template v-else-if="errorCells">
              <span class="boi-dot boi-dot-error"></span><strong>{{ choice(labels.cells_to_fix, errorCells) }}</strong>
              <button type="button" class="ow-btn boi-next-error" @click="nextError">{{ labels.next_error }}</button>
            </template>
            <template v-else-if="!buyerId"><span class="boi-dot boi-dot-warn"></span>{{ labels.submit_hint_buyer }}</template>
            <template v-else><span class="boi-dot boi-dot-ok"></span><strong>{{ fill(labels.all_valid, { count: number(rows.length) }) }}</strong></template>
          </div>
          <button type="button" class="ow-btn" :disabled="submitting" @click="$emit('close')">{{ labels.cancel }}</button>
          <button v-if="!rows.length" type="button" class="ow-btn ow-primary" :disabled="!file || uploading" @click="upload">
            <OrderIcon name="upload"/> {{ uploading ? labels.uploading+' '+progress+'%' : labels.upload }}
          </button>
          <button v-else type="button" class="ow-btn ow-primary" :disabled="!canSubmit" @click="submit">
            <OrderIcon name="check"/> {{ submitting ? labels.submitting : fill(labels.submit, { count: number(orderCount) }) }}
          </button>
        </footer>
      </div>
    `},_t={components:{BulkOrderImport:wt},props:["config"],emits:["imported"],setup(d,{emit:b,expose:h}){const f=l(null),m=()=>f.value.showModal(),y=l(!1),x=()=>f.value.close(),q=_=>{y.value&&_.preventDefault()};function w(_){x(),b("imported",_)}return h({open:m}),{dialog:f,close:x,done:w,guard:q,busy:y}},template:`
      <dialog ref="dialog" class="ow-dialog boi-dialog" :aria-label="config.labels.title" @cancel="guard">
        <BulkOrderImport :config="config" @close="close" @done="done" @busy="value => busy = value"/>
      </dialog>
    `},kt=d=>new Intl.DateTimeFormat("en-CA",{timeZone:d,year:"numeric",month:"2-digit",day:"2-digit"}).format(new Date),Ge=d=>({order_date:kt(d),reference:"",warehouse_code:"",expected_delivery_date:"",receiver_name:"",receiver_mobile:"",delivery_address:"",notes:"",payment_type:"paid",payment_method:"cash",payment_within_days:"30",delivery_charges:"",cod_amount:""}),Pe=d=>{const b=/^\s*(\d{1,8})(?:\.(\d{1,2}))?\s*$/.exec(String(d??""));return b?Number(b[1])*100+Number((b[2]??"").padEnd(2,"0")):0},xt={components:{OrderIcon:ke,BuyerPicker:ot,ComboInput:He,EditableText:Ze},props:["config"],emits:["created"],setup(d,{emit:b,expose:h}){const{labels:f,urls:m,csrf:y,companies:x,warehouses:q,locale:w,currency:_}=d.config,C=new Intl.NumberFormat(w,{minimumFractionDigits:2,maximumFractionDigits:2}),P=new Intl.NumberFormat(w),V=r=>C.format(r/100),z=(r,c)=>{const I=r.split("|");return(I.find(te=>te.startsWith("{"+c+"}"))??I[I.length-1]).replace(/^(\{\d+\}|\[[^\]]*\])\s*/,"").replace(":count",P.format(c))},i=(r,c)=>Object.entries(c).reduce((I,[H,te])=>I.replace(":"+H,te),r),g=l(null),p=yt(Ge(d.config.timezone)),S=l([]),T=l(null),D=l({}),E=l({}),X=l(""),j=l(!1),K=l(!1),u=l("");let n=0,O,A;const Z=k(()=>S.value.reduce((r,c)=>r+Math.round(Pe(c.price)*(Number(c.quantity)||0)),0)),L=k(()=>{const r={};return S.value.forEach(c=>{r[c.vat]=(r[c.vat]??0)+Math.round(Pe(c.price)*(Number(c.quantity)||0))}),Object.entries(r).reduce((c,[I,H])=>c+Math.floor((H*Number(I)+5e3)/1e4),0)}),Y=k(()=>Pe(p.delivery_charges)),U=k(()=>Z.value+L.value+Y.value),R=k(()=>S.value.reduce((r,c)=>r+(Number(c.quantity)||0),0)),G=k(()=>Object.keys(D.value).length>0||Object.keys(E.value).length>0),Q=r=>D.value[r]??"",le=(r,c)=>E.value[r]?.[c]??"";function se(){g.value.showModal()}function oe(){j.value||g.value.close()}function F(r){j.value&&r.preventDefault()}function $(){Object.assign(p,Ge(d.config.timezone)),S.value=[],T.value=null,D.value={},E.value={},X.value="",K.value=!1,u.value=""}function ae(r){return[401,419].includes(r?.status)?f.session_expired:Object.values(r?.errors||{}).flat().find(c=>typeof c=="string")??f.error}async function me(r,c){const I=new URL(m.products,window.location.origin);return I.searchParams.set("q",r),ne(I,{signal:c})}function ye(r){const c=S.value.find(I=>I.sku.toLowerCase()===r.sku.toLowerCase());c?c.quantity=String((Number(c.quantity)||0)+1):S.value.push({key:n++,sku:r.sku,name:r.name,image:r.image,stock:r.stock,minimum:r.minimum??1,vat:r.vat??0,quantity:String(r.minimum??1),price:r.price})}function ge(r){S.value.splice(r,1),E.value={}}function re(){p.cod_amount=(U.value/100).toFixed(2)}function ee(){const r={order_date:p.order_date,warehouse_code:p.warehouse_code,receiver_name:p.receiver_name,receiver_mobile:p.receiver_mobile,delivery_address:p.delivery_address,expected_delivery_date:p.expected_delivery_date,payment_type:p.payment_type,payment_method:p.payment_type==="paid"?p.payment_method:"",payment_within_days:p.payment_type==="credit"?String(p.payment_within_days):"",delivery_charges:p.delivery_charges,cod_amount:p.cod_amount,notes:p.notes};return(S.value.length?S.value:[{sku:"",quantity:"1",price:"0"}]).map((I,H)=>({line:H+1,values:{order_reference:p.reference,sku:I.sku,quantity:String(I.quantity),unit_price:String(I.price),...H===0?r:{}}}))}function N(r){const c={},I={};Object.entries(r).forEach(([H,te])=>{Object.entries(te).forEach(([ce,pe])=>{["sku","quantity","unit_price"].includes(ce)?S.value.length&&((I[H]??={})[ce]=pe):c[ce]??=pe})}),T.value||(c.buyer_id=f.required),S.value.length||(c.lines=f.add_product),D.value=c,E.value=I}async function J(){A?.abort();const r=new AbortController;A=r;try{const c=await ne(m.validate,{method:"POST",csrfToken:y,body:{rows:ee()},signal:r.signal});N(c.errors??{})}catch(c){r.signal.aborted||(X.value=ae(c))}}async function ie(){if(!j.value){if(K.value=!0,X.value="",!S.value.length||!T.value){await J();return}j.value=!0;try{const r=await ne(m.submit,{method:"POST",csrfToken:y,body:{source:"manual",company_id:T.value.company_id,buyer_id:T.value.id,rows:ee()}});j.value=!1,g.value.close(),$(),b("created",r.message)}catch(r){j.value=!1;const c=r.errors??{};r.status===422&&Object.keys(c).length&&Object.keys(c).every(I=>/^\d+$/.test(I))?N(c):c.buyer_id?D.value={...D.value,buyer_id:c.buyer_id[0]}:X.value=ae(r)}}}return fe([p,S,T],()=>{!K.value||j.value||(clearTimeout(O),O=setTimeout(J,400))},{deep:!0}),Fe(()=>{clearTimeout(O),A?.abort()}),h({open:se}),{labels:f,urls:m,companies:x,warehouses:q,currency:_,money:V,choice:z,fill:i,integers:P,dialog:g,form:p,lines:S,buyer:T,fieldErrors:D,lineErrors:E,notice:X,submitting:j,search:u,searchProducts:me,subtotal:Z,vat:L,delivery:Y,total:U,itemCount:R,hasErrors:G,error:Q,lineError:le,halalas:Pe,close:oe,guard:F,addProduct:ye,removeLine:ge,useTotal:re,submit:ie}},template:`
      <dialog ref="dialog" class="ow-dialog boi-dialog oc-dialog" :aria-label="labels.title" @cancel="guard">
        <div class="boi oc">
          <header class="boi-head">
            <span class="boi-head-icon"><OrderIcon name="document"/></span>
            <div class="boi-head-copy"><h2>{{ labels.title }}</h2><p>{{ labels.intro }}</p></div>
            <button type="button" class="boi-x" :aria-label="labels.close" :title="labels.close" :disabled="submitting" @click="close"><OrderIcon name="close"/></button>
          </header>

          <form id="oc-form" class="boi-body oc-body" autocomplete="off" novalidate @submit.prevent="submit">
            <div class="oc-main">
              <section class="boi-card">
                <h3>{{ labels.order_details }}</h3>
                <div class="oc-grid">
                  <label :class="{ 'oc-invalid': error('order_reference') }">{{ labels.reference }} <span class="boi-required">*</span>
                    <EditableText v-model="form.reference" class="oc-text" :maxlength="64" :placeholder="labels.reference_hint" :label="labels.reference" :invalid="!!error('order_reference')"/>
                    <small v-if="error('order_reference')">{{ error('order_reference') }}</small>
                  </label>
                  <label :class="{ 'oc-invalid': error('order_date') }">{{ labels.order_date }} <span class="boi-required">*</span>
                    <input v-model="form.order_date" type="date" :aria-invalid="!!error('order_date')">
                    <small v-if="error('order_date')">{{ error('order_date') }}</small>
                  </label>
                  <div :class="['oc-field', 'oc-span', { 'oc-invalid': error('buyer_id') }]">
                    <span class="oc-label">{{ labels.buyer }} <span class="boi-required">*</span></span>
                    <BuyerPicker v-model="buyer" :url="urls.buyers" :labels="labels" :invalid="!!error('buyer_id')"/>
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
                <div class="oc-search ow-search"><OrderIcon name="search"/>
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
                        <td :class="{ 'oc-invalid': lineError(index, 'quantity') }"><input v-model="line.quantity" class="oc-qty" type="number" min="1" step="1" inputmode="numeric" :aria-label="labels.quantity+' '+line.name">
                          <small v-if="lineError(index, 'quantity')">{{ lineError(index, 'quantity') }}</small></td>
                        <td :class="{ 'oc-invalid': lineError(index, 'unit_price') }"><EditableText v-model="line.price" class="oc-text oc-price" inputmode="decimal" dir="ltr" :label="labels.unit_price+' '+line.name"/>
                          <small v-if="lineError(index, 'unit_price')">{{ lineError(index, 'unit_price') }}</small></td>
                        <td class="oc-num"><bdi>{{ money(Math.round(halalas(line.price) * (Number(line.quantity) || 0))) }}</bdi></td>
                        <td><button type="button" class="boi-row-remove" :aria-label="labels.remove" :title="labels.remove" @click="removeLine(index)"><OrderIcon name="close"/></button></td>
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
                <label v-else class="oc-field" :class="{ 'oc-invalid': error('payment_within_days') }">{{ labels.payment_within }}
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
    `},je=["order","company","buyer","items","total","status","date"],Qe={order:"number",total:"total",status:"status",date:"created_at"},et={columns:je,density:"compact",sort:"created_at",direction:"desc",perPage:10},Ke=["q","company_id","status","date_from","date_to","amount_min","amount_max"],Ot=["date_from","date_to","amount_min","amount_max"],It=[["total","box"],["pending","clock"],["approved","check"],["delivered","truck"],["rejected","reject"],["value","coins"]];function tt(d,b){const h=new URL(d,window.location.origin);for(const[f,m]of Object.entries(b))Array.isArray(m)?m.forEach(y=>h.searchParams.append(f+"[]",y)):m!==""&&m!=null&&h.searchParams.set(f,m);return h}const Ct={components:{FilterDrawer:ft,OrderIcon:ke,OrderDetailsDrawer:ht,OrderImportDialog:_t,OrderCreateDialog:xt},props:["config"],setup({config:d}){const{labels:b,locale:h,urls:f,csrf:m,companies:y,currency:x}=d,q=`mawrid:admin-orders:${d.user}`;let w={};try{w=JSON.parse(localStorage.getItem(q)??"{}")??{}}catch{}const _=t=>({...et,...t,columns:["order",...(t?.columns??je).filter(o=>o!=="order"&&je.includes(o))]}),C=l(_(w.display)),P=l(_(w.display)),V=l(Array.isArray(w.views)?w.views:[]),z=l(""),i=l(Object.fromEntries(Ke.map(t=>[t,d.filters[t]??""]))),g=l({...i.value}),p=l([]),S=l({}),T=l(null),D=l(1),E=l(1),X=l(0),j=l({first:0,last:0}),K=l(!0),u=l(""),n=l([]),O=l(null),A=l(!1),Z=l(null),L=l(null),Y=l(!1),U=l(""),R=l(null),G=l(null),Q=l(null),le=l(null),se=l(null),oe=l([]),F=l(""),$=l(""),ae=l(!1),me=l(null),ye=d.import??null,ge=l(null),re=d.create??null;let ee,N,J;const ie=(t,o={})=>ne(t,{csrfToken:m,...o}),r=new Intl.NumberFormat(h),c=new Intl.NumberFormat(h,{minimumFractionDigits:2,maximumFractionDigits:2}),I=new Intl.DateTimeFormat(h,{dateStyle:"medium",timeStyle:"short",timeZone:d.timezone}),H=new Intl.DateTimeFormat(h,{dateStyle:"medium",timeZone:d.timezone}),te=new Intl.DateTimeFormat(h,{timeStyle:"short",timeZone:d.timezone}),ce=t=>r.format(t??0),pe=t=>c.format(Number(t??0)/100),xe=t=>t?I.format(new Date(t)):"—",Oe=t=>t?H.format(new Date(t)):"—",Ve=t=>t?te.format(new Date(t)):"",Ie=t=>b.statuses[t]??t??"—",he=(t,o=b.error)=>Object.values(t.errors||{}).flat()[0]??o,ve=k(()=>Object.fromEntries(Ke.map(t=>[t,t==="q"?i.value[t].trim():i.value[t]]))),Ne=k(()=>p.value.length>0&&p.value.every(t=>n.value.some(o=>t.id===o.id))),Ce=k(()=>n.value[0]?.next_statuses.filter(t=>n.value.every(o=>o.next_statuses.includes(t)))??[]),we=k(()=>oe.value[0]?.next_statuses.filter(t=>oe.value.every(o=>o.next_statuses.includes(t)))??[]),de=k(()=>{const t=Math.max(1,Math.min(D.value-1,E.value-2));return Array.from({length:Math.min(3,E.value)},(o,v)=>t+v)}),Me=k(()=>Object.entries(ve.value).filter(([,t])=>t!=="").map(([t,o])=>{const v={q:b.search.split("…")[0],company_id:b.company,status:b.status}[t]??b[t];return t==="company_id"&&(o=y.find(B=>String(B.id)===String(o))?.name??o),t==="status"&&(o=Ie(o)),{key:t,field:v,value:o}}));async function W(t=1){clearTimeout(J),ee?.abort();const o=new AbortController;ee=o,K.value=!0,u.value="";try{const v=await ie(tt(f.index,{...ve.value,page:t,sort:C.value.sort,direction:C.value.direction,per_page:C.value.perPage}),{signal:o.signal});if(o.signal.aborted)return;if(t>v.last_page)return W(v.last_page);p.value=v.data,S.value=v.counts,T.value=v.summary,D.value=v.current_page,E.value=v.last_page,X.value=v.total,j.value={first:v.from,last:v.to}}catch(v){o.signal.aborted||(u.value=he(v))}finally{o.signal.aborted||(K.value=!1)}}function Se(){return Object.fromEntries(Ke.map(t=>[t,""]))}function Be(){i.value=Se()}function ze(){g.value={...i.value}}function Ae(){i.value={...g.value}}function De(){g.value=Se()}function Le(t){i.value={...i.value,status:t}}function Ee(t){const v=new Intl.DateTimeFormat("en-CA",{timeZone:d.timezone,year:"numeric",month:"2-digit",day:"2-digit"}).format(new Date),B=new Date(v+"T00:00:00Z");B.setUTCDate(B.getUTCDate()-t+1),g.value={...g.value,date_from:B.toISOString().slice(0,10),date_to:v}}async function qe(t){N?.abort();const o=new AbortController;N=o;const v=L.value?.id!==t.id;L.value=t,Y.value=!0,U.value="",v&&(Z.value=null),O.value.open||(A.value=!0,O.value.showModal(),_e(()=>O.value.querySelector(".ow-drawer-header button")?.focus()));try{const B=await ie(t.url,{signal:o.signal});o.signal.aborted||(Z.value=B)}catch(B){o.signal.aborted||(U.value=he(B,b.details_error))}finally{o.signal.aborted||(Y.value=!1)}}function Te(){O.value.close()}function Re(){O.value.open||(N?.abort(),A.value=!1)}function $e(t){const{left:o,right:v,top:B,bottom:pt}=O.value.getBoundingClientRect();(t.clientX<o||t.clientX>v||t.clientY<B||t.clientY>pt)&&Te()}function We(t,o){n.value=o?[...n.value,t]:n.value.filter(v=>v.id!==t.id)}function Ue(t){const o=new Set(p.value.map(B=>B.id)),v=n.value.filter(B=>!o.has(B.id));n.value=t?[...v,...p.value]:v}function Xe(t){const o=Qe[t];C.value.direction=C.value.sort===o&&C.value.direction==="asc"?"desc":"asc",C.value.sort=o,W()}function e(t){C.value.perPage=Number(t),W()}function a(t,o=""){t.length&&(Q.value.open&&Q.value.close(),oe.value=t,F.value=o,$.value="",le.value.showModal())}async function s(){if(!(ae.value||!we.value.includes(F.value))){ae.value=!0,$.value="";try{const t=oe.value.map(v=>v.id);await ie(f.bulk,{method:"PATCH",body:{ids:t,status:F.value}}),n.value=n.value.filter(v=>!t.includes(v.id)),le.value.close(),document.dispatchEvent(new CustomEvent("success-toast",{detail:b.updated}));const o=L.value;await Promise.all([W(D.value),A.value&&o&&t.includes(o.id)?qe(o):null])}catch(t){$.value=he(t)}finally{ae.value=!1}}}function M(t){se.value=t,Q.value.showModal()}function ue(t=!1){return tt(f.export,t?{ids:n.value.map(o=>o.id)}:ve.value)}function be(t=w.display){w={display:t,views:V.value};try{localStorage.setItem(q,JSON.stringify(w))}catch{}}function rt(){P.value=_(C.value),R.value.showModal()}function it(){C.value=_(P.value),be(C.value),R.value.close(),W()}function nt(){P.value=_(et)}function ct(){const t=z.value.trim();if(!t)return;const o={name:t,filters:{...i.value},display:_(C.value)},v=V.value.filter(B=>B.name!==t);V.value=[...v,o].slice(-25),be(),z.value=""}function dt(t){C.value=_(t.display),i.value={...t.filters},G.value.close()}function ut(t){V.value=V.value.filter(o=>o.name!==t),be()}function bt(t){navigator.clipboard?.writeText?navigator.clipboard.writeText(t).then(Ye).catch(()=>Je(t)):Je(t)}function Je(t){const o=document.createElement("textarea");o.value=t,o.style.position="fixed",o.style.opacity="0",document.body.append(o),o.select(),document.execCommand("copy")&&Ye(),o.remove()}function mt(t){W(1),document.dispatchEvent(new CustomEvent("success-toast",{detail:t}))}function Ye(){document.dispatchEvent(new CustomEvent("success-toast",{detail:b.copied}))}return fe(ve,(t,o)=>{n.value=[],ee?.abort(),clearTimeout(J),t.q!==o.q?J=setTimeout(()=>W(),250):W()},{flush:"sync"}),st(()=>W()),Fe(()=>{clearTimeout(J),ee?.abort(),N?.abort()}),{labels:b,companies:y,currency:x,filters:i,filterDraft:g,rows:p,counts:S,summary:T,page:D,last:E,total:X,range:j,loading:K,error:u,selected:n,allSelected:Ne,commonStatuses:Ce,detailsDialog:O,detailOpen:A,detail:Z,detailOrder:L,detailLoading:Y,detailError:U,settings:R,views:G,actions:Q,changeDialog:le,actionOrder:se,targets:oe,nextStatus:F,actionError:$,busy:ae,choices:we,display:C,displayDraft:P,savedViews:V,viewName:z,pages:de,chips:Me,columns:je,sortByColumn:Qe,dateFilters:Ot,stats:It,load:W,clear:Be,openFilters:ze,applyFilters:Ae,resetFilterDraft:De,changeTab:Le,quickDate:Ee,openDetail:qe,closeDetail:Te,detailClosed:Re,dismissDetailBackdrop:$e,toggleOrder:We,togglePage:Ue,changeSort:Xe,pageSize:e,startChange:a,submitChange:s,openActions:M,exportUrl:ue,openSettings:rt,saveSettings:it,resetSettings:nt,importer:me,orderImport:ye,imported:mt,creator:ge,orderCreate:re,addView:ct,applyView:dt,removeView:ut,copyOrder:bt,number:ce,money:pe,date:xe,calendarDate:Oe,time:Ve,statusName:Ie}},template:`
      <section :class="['ow', 'ow-'+display.density]">
        <main class="ow-main">
          <header class="ow-heading">
            <div class="ow-heading-copy"><OrderIcon name="box"/><div><h2>{{ labels.title }}</h2><p>{{ labels.intro }}</p></div></div>
            <div class="ow-tools">
              <a class="ow-btn ow-export" :href="exportUrl()"><OrderIcon name="download"/> {{ labels.export }}</a>
              <button v-if="orderImport" type="button" class="ow-btn ow-import" @click="importer.open()"><OrderIcon name="upload"/> {{ labels.import }}</button>
              <button v-if="orderCreate" type="button" class="ow-btn ow-create" @click="creator.open()"><OrderIcon name="plus"/> {{ labels.create }}</button>
              <a v-if="labels.activity_url" class="ow-btn ow-activity" :href="labels.activity_url"><OrderIcon name="clock"/> {{ labels.activity.button }}</a>
              <button type="button" class="ow-btn ow-primary" :disabled="loading" @click="load(page)"><OrderIcon name="refresh"/> {{ labels.refresh }}</button>
            </div>
          </header>

          <div class="ow-summary">
            <template v-for="[key,icon] in stats" :key="key">
              <article v-if="key==='value'" class="ow-metric ow-value">
                <OrderIcon :name="icon"/><div><span>{{ labels.total_value }}</span><strong v-if="summary" class="ow-money"><img :src="currency" alt=""><bdi>{{ money(summary.value) }}</bdi></strong><strong v-else>—</strong></div>
              </article>
              <button v-else type="button" :class="['ow-metric','ow-metric-'+key]" :aria-pressed="(filters.status || 'total')===key" @click="changeTab(key==='total'?'':key)">
                <OrderIcon :name="icon"/><span><span>{{ key==='total'?labels.total_orders:statusName(key) }}</span><strong>{{ summary?number(key==='total'?summary.total:counts[key]):'—' }}</strong></span>
              </button>
            </template>
          </div>

          <div class="ow-filter-row">
            <label class="ow-search"><OrderIcon name="search"/><input v-model="filters.q" type="search" maxlength="160" :placeholder="labels.search" :aria-label="labels.search"></label>
            <select v-model="filters.company_id" :aria-label="labels.company"><option value="">{{ labels.all_companies }}</option><option v-for="company in companies" :key="company.id" :value="company.id">{{ company.name }}</option></select>
            <select v-model="filters.status" :aria-label="labels.status"><option value="">{{ labels.all_statuses }}</option><option v-for="(name,status) in labels.statuses" :key="status" :value="status">{{ name }}</option></select>
            <div class="ow-filter-pair">
              <input v-model="filters.date_from" type="date" :title="labels.date_from" :aria-label="labels.date_from">
              <input v-model="filters.date_to" type="date" :title="labels.date_to" :aria-label="labels.date_to">
            </div>
            <div class="ow-filter-pair ow-amounts">
              <input v-model="filters.amount_min" :placeholder="labels.amount_min" :aria-label="labels.amount_min" inputmode="decimal">
              <input v-model="filters.amount_max" :placeholder="labels.amount_max" :aria-label="labels.amount_max" inputmode="decimal">
            </div>
          </div>
          <div class="ow-filter-meta">
            <div class="ow-chips" v-if="chips.length"><strong>{{ labels.active_filters }}</strong>
              <button v-for="chip in chips" :key="chip.key" type="button" class="ow-chip" @click="filters[chip.key]=''">{{ chip.field }} · {{ chip.value }} <span aria-hidden="true">×</span></button>
              <button class="ow-text" type="button" @click="clear">{{ labels.clear }}</button>
            </div>
            <div class="ow-tools">
              <button type="button" class="ow-btn" @click="views.showModal()"><OrderIcon name="bookmark"/> {{ labels.saved_views }}</button>
              <FilterDrawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply" :reset-label="labels.clear"
                :active-count="chips.length" @open="openFilters" @apply="applyFilters" @reset="resetFilterDraft">
                <label>{{ labels.search }}<input v-model="filterDraft.q" type="search" maxlength="160"></label>
                <label>{{ labels.company }}<select v-model="filterDraft.company_id"><option value="">{{ labels.all_companies }}</option>
                  <option v-for="company in companies" :key="company.id" :value="company.id">{{ company.name }}</option>
                </select></label>
                <label>{{ labels.status }}<select v-model="filterDraft.status"><option value="">{{ labels.all_statuses }}</option>
                  <option v-for="(name,status) in labels.statuses" :key="status" :value="status">{{ name }}</option>
                </select></label>
                <div class="ow-drawer-filter-grid">
                  <label v-for="field in dateFilters" :key="field">{{ labels[field] }}
                    <input v-model="filterDraft[field]" :type="field.startsWith('date_')?'date':'text'" :inputmode="field.startsWith('amount_')?'decimal':undefined">
                  </label>
                </div>
                <div class="ow-quick-filters">
                  <button type="button" class="ow-btn" @click="quickDate(7)">{{ labels.last_week }}</button>
                  <button type="button" class="ow-btn" @click="quickDate(30)">{{ labels.last_month }}</button>
                  <button v-for="status in ['pending','processing','shipped']" :key="status" type="button" class="ow-btn"
                    :aria-pressed="filterDraft.status===status" @click="filterDraft.status=status">{{ statusName(status) }}</button>
                </div>
              </FilterDrawer>
              <button type="button" class="ow-icon-button ow-settings" :aria-label="labels.display" :title="labels.display" @click="openSettings"><OrderIcon name="settings"/></button>
            </div>
          </div>

          <div v-if="selected.length" class="ow-bulk">
            <input type="checkbox" :checked="allSelected" :aria-label="labels.select_page" @change="togglePage($event.target.checked)">
            <strong>{{ labels.selected.replace(':count',number(selected.length)) }}</strong>
            <button class="ow-btn ow-primary" type="button" :disabled="!commonStatuses.includes('approved')" @click="startChange(selected,'approved')"><OrderIcon name="check"/> {{ labels.approve }}</button>
            <button class="ow-btn ow-danger" type="button" :disabled="!commonStatuses.includes('rejected')" @click="startChange(selected,'rejected')"><OrderIcon name="reject"/> {{ labels.reject }}</button>
            <button class="ow-btn" type="button" :disabled="!commonStatuses.includes('delivered')" @click="startChange(selected,'delivered')"><OrderIcon name="truck"/> {{ labels.deliver }}</button>
            <button class="ow-btn" type="button" :disabled="!commonStatuses.length" @click="startChange(selected)">{{ labels.more_actions }} ⌄</button>
            <a v-if="selected.length<=500" class="ow-btn" :href="exportUrl(true)"><OrderIcon name="download"/> {{ labels.export_selected }}</a>
          </div>
          <p v-if="error" class="ow-feedback ow-error" role="alert">{{ error }} <button type="button" class="ow-text" @click="load(page)">{{ labels.refresh }}</button></p>
          <p v-if="!rows.length && loading" class="ow-feedback" role="status">{{ labels.loading }}</p>
          <p v-else-if="!rows.length && !error" class="ow-feedback">{{ chips.length?labels.empty:labels.no_orders }}</p>
          <div v-if="rows.length" class="ow-table-wrap" :aria-busy="loading" :aria-label="labels.all_orders" role="region" tabindex="0">
            <table class="ow-table">
              <thead><tr>
                <th><input type="checkbox" :checked="allSelected" :indeterminate.prop="!allSelected && rows.some(row=>selected.some(order=>order.id===row.id))"
                  :aria-label="labels.select_page" @change="togglePage($event.target.checked)"></th>
                <th v-for="column in display.columns" :key="column" :aria-sort="sortByColumn[column]===display.sort ? (display.direction==='asc'?'ascending':'descending') : undefined">
                  <button v-if="sortByColumn[column]" type="button" @click="changeSort(column)">{{ labels[column] }} <span aria-hidden="true">{{ sortByColumn[column]===display.sort ? (display.direction==='asc'?'↑':'↓'):'↕' }}</span></button>
                  <template v-else>{{ labels[column] }}</template>
                </th>
                <th>{{ labels.actions }}</th>
              </tr></thead>
              <tbody><tr v-for="order in rows" :key="order.id" :class="{'ow-selected':selected.some(item=>item.id===order.id),'ow-current':detailOpen && detailOrder?.id===order.id}">
                <td><input type="checkbox" :checked="selected.some(item=>item.id===order.id)" :aria-label="labels.order+' '+order.number" @change="toggleOrder(order,$event.target.checked)"></td>
                <td v-for="column in display.columns" :key="column" :data-column="column">
                  <button v-if="column==='order'" class="ow-text ow-number" type="button" @click="openDetail(order)"><bdi>{{ order.number }}</bdi></button>
                  <small v-if="column==='order' && order.reference" class="ow-reference">{{ labels.reference }} <bdi>{{ order.reference }}</bdi></small>
                  <span v-else-if="column==='company'" class="ow-cell-label"><OrderIcon name="building"/> {{ order.company || '—' }}</span>
                  <span v-else-if="column==='buyer'" class="ow-cell-label"><OrderIcon name="user"/> {{ order.buyer || '—' }}</span>
                  <span v-else-if="column==='items'">{{ number(order.item_count) }}</span>
                  <strong v-else-if="column==='total'" class="ow-money"><img :src="currency" alt=""><bdi>{{ money(order.total) }}</bdi></strong>
                  <span v-else-if="column==='status'" :class="['ow-status','ow-'+order.status]">{{ statusName(order.status) }}</span>
                  <time v-else-if="column==='date'" class="ow-date" :datetime="order.created_at">{{ calendarDate(order.created_at) }}<small>{{ time(order.created_at) }}</small></time>
                </td>
                <td><div class="ow-row-actions">
                  <button type="button" class="ow-icon-button" :aria-label="labels.details" :title="labels.details" @click="openDetail(order)"><OrderIcon name="eye"/></button>
                  <a class="ow-icon-button" :href="order.url" :aria-label="labels.full_order" :title="labels.full_order"><OrderIcon name="document"/></a>
                  <a class="ow-icon-button" :href="order.url+'?print=1'" target="_blank" rel="noopener" :aria-label="labels.print" :title="labels.print"><OrderIcon name="print"/></a>
                  <button type="button" class="ow-icon-button ow-ellipsis" :aria-label="labels.more_actions" :title="labels.more_actions" @click="openActions(order)">⋮</button>
                </div></td>
              </tr></tbody>
            </table>
          </div>
          <footer v-if="total" class="ow-pagination">
            <p>{{ labels.results.replace(':first',number(range.first)).replace(':last',number(range.last)).replace(':total',number(total)) }}</p>
            <div class="ow-tools">
              <select :value="display.perPage" :aria-label="labels.per_page" @change="pageSize($event.target.value)"><option v-for="size in [10,25,50,100]" :key="size" :value="size">{{ number(size) }} {{ labels.per_page }}</option></select>
              <button type="button" class="ow-btn ow-page-arrow" :aria-label="labels.previous" :disabled="page<=1 || loading" @click="load(page-1)">‹</button>
              <button v-for="target in pages" :key="target" type="button" :class="['ow-btn',{'ow-primary':target===page}]" :aria-current="target===page?'page':undefined" @click="load(target)">{{ number(target) }}</button>
              <button type="button" class="ow-btn ow-page-arrow" :aria-label="labels.next" :disabled="page>=last || loading" @click="load(page+1)">›</button>
            </div>
          </footer>
        </main>

        <dialog ref="detailsDialog" class="dashboard-filter-drawer ow-details-dialog" :aria-label="labels.details"
          @click.self="dismissDetailBackdrop" @close="detailClosed">
          <OrderDetailsDrawer v-if="detailOrder" :order="detail" :loading="detailLoading" :error="detailError" :labels="labels" :currency="currency"
            :number="number" :money="money" :date="date" :status-name="statusName" @retry="openDetail(detailOrder)" @close="closeDetail" @copy="copyOrder" @status="startChange([$event])"/>
        </dialog>

        <OrderImportDialog v-if="orderImport" ref="importer" :config="orderImport" @imported="imported"/>
        <OrderCreateDialog v-if="orderCreate" ref="creator" :config="orderCreate" @created="imported"/>

        <dialog ref="views" class="ow-dialog">
          <header><h3>{{ labels.saved_views }}</h3><button type="button" class="ow-btn" @click="views.close()">{{ labels.close }}</button></header>
          <form class="ow-form" @submit.prevent="addView">
            <label>{{ labels.name }}<input v-model="viewName" maxlength="80" required></label>
            <button type="submit" class="ow-btn ow-primary">{{ labels.save_view }}</button>
          </form>
          <p v-if="!savedViews.length">{{ labels.empty_views }}</p>
          <div v-for="view in savedViews" :key="view.name" class="ow-saved-row">
            <button type="button" class="ow-text" @click="applyView(view)">{{ view.name }}</button><button type="button" class="ow-btn" @click="removeView(view.name)">{{ labels.delete }}</button>
          </div>
        </dialog>
        <dialog ref="settings" class="ow-dialog">
          <header><h3>{{ labels.display }}</h3><button type="button" class="ow-btn" @click="settings.close()">{{ labels.close }}</button></header>
          <form @submit.prevent="saveSettings">
            <div class="ow-preferences">
              <label>{{ labels.density }}<select v-model="displayDraft.density"><option v-for="key in ['compact','comfortable']" :key="key" :value="key">{{ labels[key] }}</option></select></label>
              <label>{{ labels.per_page }}<select v-model.number="displayDraft.perPage"><option v-for="size in [10,25,50,100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
              <label>{{ labels.sorting }}<select v-model="displayDraft.sort"><option v-for="(sort,column) in sortByColumn" :key="sort" :value="sort">{{ labels[column] }}</option></select></label>
              <label>{{ labels.sorting }}<select v-model="displayDraft.direction"><option value="asc">{{ labels.ascending }}</option><option value="desc">{{ labels.descending }}</option></select></label>
            </div>
            <fieldset><legend>{{ labels.columns }}</legend>
              <label v-for="column in columns.filter(column=>column!=='order')" :key="column" class="ow-check"><input v-model="displayDraft.columns" type="checkbox" :value="column"> {{ labels[column] }}</label>
            </fieldset>
            <div class="ow-dialog-actions"><button class="ow-btn" type="button" @click="resetSettings">{{ labels.reset }}</button><button class="ow-btn ow-primary" type="submit">{{ labels.save }}</button></div>
          </form>
        </dialog>
        <dialog ref="actions" class="ow-dialog ow-actions-dialog">
          <header><h3><bdi>{{ actionOrder?.number }}</bdi></h3><button type="button" class="ow-btn" @click="actions.close()">{{ labels.close }}</button></header>
          <div v-if="actionOrder" class="ow-tools">
            <a class="ow-btn" :href="actionOrder.url">{{ labels.full_order }}</a>
            <a class="ow-btn" :href="actionOrder.url+'?print=1'" target="_blank" rel="noopener">{{ labels.print }}</a>
            <button v-if="actionOrder.next_statuses.includes('approved')" type="button" class="ow-btn ow-primary" @click="startChange([actionOrder],'approved')">{{ labels.approve }}</button>
            <button v-if="actionOrder.next_statuses.includes('rejected')" type="button" class="ow-btn ow-danger" @click="startChange([actionOrder],'rejected')">{{ labels.reject }}</button>
            <button v-if="actionOrder.next_statuses.length" type="button" class="ow-btn" @click="startChange([actionOrder])">{{ labels.update_status }}</button>
          </div>
        </dialog>
        <dialog ref="changeDialog" class="ow-dialog">
          <header><h3>{{ labels.update_status }}</h3><button type="button" class="ow-btn" :disabled="busy" @click="changeDialog.close()">{{ labels.close }}</button></header>
          <form @submit.prevent="submitChange">
            <label>{{ labels.choose_status }}<select v-model="nextStatus" required><option value="">{{ labels.choose_status }}</option><option v-for="status in choices" :key="status" :value="status">{{ statusName(status) }}</option></select></label>
            <p v-if="nextStatus">{{ labels.confirm_status.replace(':count',number(targets.length)).replace(':status',statusName(nextStatus)) }}</p>
            <p v-if="actionError" class="ow-feedback ow-error" role="alert">{{ actionError }}</p>
            <div class="ow-dialog-actions"><button class="ow-btn ow-primary" type="submit" :disabled="busy || !nextStatus">{{ labels.confirm }}</button></div>
          </form>
        </dialog>
      </section>
    `},lt=document.getElementById("admin-orders-workspace"),at=document.getElementById("admin-orders-config");lt&&at&&gt(Ct,{config:JSON.parse(at.textContent)}).mount(lt);
