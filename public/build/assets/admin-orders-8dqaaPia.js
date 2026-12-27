import"./vue.esm-bundler-CeAhnq55.js";import{r as ne,u as pt}from"./api-CVzQe9es.js";import{F as vt}from"./FilterDrawer-ByT7Jft9.js";import{O as Oe}from"./OrderIcon-CPVEZr7w.js";import{C as Ke,R as ft}from"./order-create-Bpur6Eky.js";import{n as Fe,r as s,w as he,o as Ze,c as b,b as yt,d as gt,a as ht}from"./runtime-dom.esm-bundler-VbUu4wz_.js";import{E as at}from"./order-workspace-DctsGq6t.js";const wt={components:{OrderIcon:Oe},props:["order","loading","error","labels","currency","date","number","money","statusName"],emits:["close","retry","status","copy"],template:`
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
    `},st={components:{ComboInput:Ke,OrderIcon:Oe},props:{modelValue:{type:Object,default:null},url:{type:String,required:!0},labels:{type:Object,required:!0},disabled:Boolean,invalid:Boolean},emits:["update:modelValue"],setup(m,{emit:p}){const v=s(""),f=s(!1),g=s(null);async function L(_,x){const W=new URL(m.url,window.location.origin);return _&&W.searchParams.set("q",_),ne(W,{signal:x})}function R(){f.value=!0,v.value="",Fe(()=>g.value?.focus())}function Q(_){p("update:modelValue",_),f.value=!1,document.activeElement?.blur()}function S(){p("update:modelValue",null),R()}return{query:v,editing:f,combo:g,search:L,edit:R,choose:Q,clear:S}},template:`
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
    `},_t={components:{OrderIcon:Oe,BuyerPicker:st,ComboInput:Ke,EditableText:at},props:["config"],emits:["done","close","busy"],setup({config:m},{emit:p}){const{labels:v,urls:f,csrf:g,companies:L,columns:R,required:Q,locale:S,orderFields:_=[],warehouses:x=[]}=m,W=new Intl.NumberFormat(S),Z=e=>W.format(e??0),le=(e,l=v.error)=>[401,419].includes(e?.status)?v.session_expired:Object.values(e?.errors||{}).flat()[0]??l,j=(e,l)=>{const a=e.split("|");return(l===1?a[0]:a[a.length-1]).replace(/^(\{\d+\}|\[[^\]]*\])\s*/,"").replace(":count",Z(l))},A=(e,l)=>Object.entries(l).reduce((a,[D,be])=>a.replace(":"+D,be),e),d=s(null),y=s(null),k=b(()=>d.value?.id??""),I=s(null),O=s(null),X=s(!1),q=s(!1),J=s(0),U=s([]),c=s([]),h=s({}),F=s(!1),V=s(!1),N=s(""),Y=s(""),B=s("all"),T=s(1),K=s(25);let H,ee,ae=0,se=0;const C=s([]),M=e=>h.value[e]??null,oe=b(()=>c.value.reduce((e,l,a)=>e+(M(a)?1:0),0)),pe=b(()=>Object.values(h.value).reduce((e,l)=>e+Object.keys(l).length,0)),de=b(()=>c.value.length-oe.value),we=b(()=>new Set(c.value.map(e=>e.values.order_reference.trim().toLowerCase()).filter(Boolean)).size),re=s(new Set);function te(e){re.value.has(e.key)||(re.value=new Set([...re.value,e.key])),ue()}const P=b(()=>{const e=Y.value.trim().toLowerCase();return c.value.map((l,a)=>({row:l,index:a})).filter(({row:l,index:a})=>re.value.has(l.key)?!0:B.value==="valid"&&M(a)||B.value==="invalid"&&!M(a)?!1:!e||String(l.line).includes(e)||R.some(D=>l.values[D].toLowerCase().includes(e)))}),G=b(()=>Math.max(1,Math.ceil(P.value.length/K.value))),ie=b(()=>P.value.slice((T.value-1)*K.value,T.value*K.value)),ve=b(()=>{const e=Math.max(1,Math.min(T.value-2,G.value-4));return Array.from({length:Math.min(5,G.value)},(l,a)=>e+a)}),fe=b(()=>{const e=new Set;return c.value.map(l=>{const a=l.values.order_reference.trim().toLowerCase();return!a||e.has(a)?!1:(e.add(a),!0)})}),_e=e=>R.filter(l=>M(e)?.[l]),r=(e,l)=>!fe.value[e]&&_.includes(l)?v.same_as_order:l==="order_date"?v.today_default:"";function i(e,l){const a=document.querySelector(`[data-cell="${e}:${l}"]`);a&&(a.scrollIntoView({block:"nearest",inline:"center"}),a.focus({preventScroll:!0}))}function u(e,l){const a=ie.value[e+1];a&&i(a.row.key,l)}const w=b(()=>c.value.length?3:k.value?2:1),$=b(()=>c.value.length>0&&pe.value===0&&!F.value&&!V.value&&!!k.value);he([Y,B,K],()=>{T.value=1,re.value=new Set}),he([V,()=>c.value.length],([e,l])=>p("busy",e||l>0)),he(G,e=>{T.value>e&&(T.value=e)});function ce(e){if(U.value=[],!!e){if(!/\.xlsx$/i.test(e.name)){U.value=[v.wrong_type];return}O.value=e}}function ye(e){ce(e.target.files[0]??null)}function Ie(e){X.value=!1,ce(e.dataTransfer?.files?.[0]??null)}function ke(){O.value=null,U.value=[],I.value&&(I.value.value="")}function ge(e){return e>=1048576?(e/1048576).toFixed(1)+" MB":Math.max(1,Math.round(e/1024))+" KB"}async function Ne(){if(!O.value||q.value)return;q.value=!0,J.value=0,U.value=[],N.value="";const e=new FormData;e.append("file",O.value);try{const l=await pt(f.preview,e,g,a=>{J.value=a});y.value=O.value?.name??null,c.value=l.rows.map(a=>({key:se++,line:a.line,values:{...a.values}})),h.value=l.errors??{},Y.value="",B.value=Object.keys(h.value).length?"invalid":"all",T.value=1}catch(l){const a=[401,419].includes(l.status)?[]:Object.values(l.errors||{}).flat();U.value=a.length?a:[le(l)]}finally{q.value=!1}}function Ce(){clearTimeout(ee),H?.abort(),ae++,F.value=!1,c.value=[],h.value={},C.value=[],O.value=null,N.value="",I.value&&(I.value.value="")}function xe(){return c.value.map(e=>({line:e.line,values:e.values}))}function ue(e=350){F.value=!0,clearTimeout(ee),ee=setTimeout(Me,e)}async function Me(){if(H?.abort(),!c.value.length){h.value={},F.value=!1;return}const e=new AbortController;H=e;const l=++ae;try{const a=await ne(f.validate,{method:"POST",body:{rows:xe()},csrfToken:g,signal:e.signal});l===ae&&(h.value=a.errors??{})}catch(a){e.signal.aborted||(N.value=le(a))}finally{l===ae&&(F.value=!1)}}const z=b(()=>new Set(C.value)),Se=b(()=>P.value.length>0&&P.value.every(({row:e})=>z.value.has(e.key))),ze=b(()=>P.value.some(({row:e})=>z.value.has(e.key)));function Le(e,l){C.value=l?[...C.value,e]:C.value.filter(a=>a!==e)}function Re(e){const l=P.value.map(({row:a})=>a.key);C.value=e?[...new Set([...C.value,...l])]:C.value.filter(a=>!l.includes(a))}function De(e){const l=new Map;for(const a of c.value){const D=a.values.order_reference.trim().toLowerCase();if(D){if(!l.has(D))l.set(D,{values:{...a.values},moved:e.has(a.key)});else if(!e.has(a.key)){const be=l.get(D);be.moved&&(_.forEach(me=>{a.values[me].trim()||(a.values[me]=be.values[me])}),be.moved=!1)}}}c.value=c.value.filter(a=>!e.has(a.key)),C.value=C.value.filter(a=>!e.has(a)),h.value={},ue(0)}function Ve(){const e=z.value;De(new Set(e))}function Ee(){const e=P.value.findIndex(({index:D})=>M(D)),l=e>=0?P.value[e]:null;if(!l)return B.value="invalid",Fe(Ee);T.value=Math.floor(e/K.value)+1;const a=R.find(D=>M(l.index)?.[D]);Fe(()=>i(l.row.key,a))}async function qe(e,l){const a=new URL(f.products,window.location.origin);return a.searchParams.set("q",e),k.value&&a.searchParams.set("buyer_id",k.value),ne(a,{signal:l})}function Te(e){const l=e.toLowerCase();return x.filter(a=>!l||a.code.toLowerCase().includes(l)||a.name.toLowerCase().includes(l)).slice(0,30)}function Be(e,l){e.values.sku=l.sku,e.values.unit_price||(e.values.unit_price=l.price),te(e),ue(0)}function $e(e,l){e.values.warehouse_code=l.code,te(e),ue(0)}const Ae=(e,l,a)=>[v.row+" "+e.line+" · "+v.columns[a],M(l)?.[a]].filter(Boolean).join(" — ");function Ue(e){De(new Set([c.value[e].key]))}async function We(){if($.value){V.value=!0,N.value="";try{const e=await ne(f.submit,{method:"POST",csrfToken:g,body:{company_id:d.value.company_id,buyer_id:d.value.id,file_name:y.value,rows:xe()}});Ce(),V.value=!1,p("done",e.message)}catch(e){const l=e.errors??{},a=Object.keys(l).every(D=>/^\d+$/.test(D));e.status===422&&a&&Object.keys(l).length?(h.value=l,B.value="invalid",N.value=v.still_invalid):N.value=le(e),V.value=!1}}}return Ze(()=>{clearTimeout(ee),H?.abort()}),{labels:v,urls:f,companies:L,columns:R,required:Q,number:Z,fill:A,buyer:d,buyerId:k,fileInput:I,file:O,uploading:q,progress:J,fileErrors:U,rows:c,errors:h,pending:F,submitting:V,notice:N,search:Y,filter:B,page:T,perPage:K,rowErrors:M,invalidRows:oe,errorCells:pe,validRows:de,orderCount:we,visible:P,lastPage:G,pageRows:ie,pages:ve,canSubmit:$,dragging:X,step:w,placeholder:r,issueColumns:_e,focusCell:i,moveDown:u,choice:j,selected:C,selectedSet:z,allVisibleSelected:Se,someVisibleSelected:ze,toggleRow:Le,toggleAll:Re,deleteSelected:Ve,nextError:Ee,touch:te,searchProducts:qe,searchWarehouses:Te,pickProduct:Be,pickWarehouse:$e,cellLabel:Ae,pick:ye,drop:Ie,clearFile:ke,size:ge,upload:Ne,reset:Ce,schedule:ue,removeRow:Ue,submit:We}},template:`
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
    `},kt={components:{BulkOrderImport:_t},props:["config"],emits:["imported"],setup(m,{emit:p,expose:v}){const f=s(null),g=()=>f.value.showModal(),L=s(!1),R=()=>f.value.close(),Q=_=>{L.value&&_.preventDefault()};function S(_){R(),p("imported",_)}return v({open:g}),{dialog:f,close:R,done:S,guard:Q,busy:L}},template:`
      <dialog ref="dialog" class="ow-dialog boi-dialog" :aria-label="config.labels.title" @cancel="guard">
        <BulkOrderImport :config="config" @close="close" @done="done" @busy="value => busy = value"/>
      </dialog>
    `},xt=m=>new Intl.DateTimeFormat("en-CA",{timeZone:m,year:"numeric",month:"2-digit",day:"2-digit"}).format(new Date),He=m=>({order_date:xt(m),reference:"",warehouse_code:"",expected_delivery_date:"",receiver_name:"",receiver_mobile:"",delivery_address:"",notes:"",payment_type:"paid",payment_method:"cash",payment_within_days:"30",delivery_charges:"",cod_amount:""}),Pe=m=>{const p=/^\s*(\d{1,8})(?:\.(\d{1,2}))?\s*$/.exec(String(m??""));return p?Number(p[1])*100+Number((p[2]??"").padEnd(2,"0")):0},Ot={components:{OrderIcon:Oe,BuyerPicker:st,ComboInput:Ke,EditableText:at,ReferenceField:ft},props:["config"],emits:["created"],setup(m,{emit:p,expose:v}){const{labels:f,urls:g,csrf:L,companies:R,warehouses:Q,locale:S,currency:_}=m.config,x=new Intl.NumberFormat(S,{minimumFractionDigits:2,maximumFractionDigits:2}),W=new Intl.NumberFormat(S),Z=r=>x.format(r/100),le=(r,i)=>{const u=r.split("|");return(u.find($=>$.startsWith("{"+i+"}"))??u[u.length-1]).replace(/^(\{\d+\}|\[[^\]]*\])\s*/,"").replace(":count",W.format(i))},j=(r,i)=>Object.entries(i).reduce((u,[w,$])=>u.replace(":"+w,$),r),A=s(null),d=yt(He(m.config.timezone)),y=s([]),k=s(null),I=s({}),O=s({}),X=s(""),q=s(!1),J=s(!1),U=s("");let c=0,h,F,V,N;const Y=b(()=>y.value.reduce((r,i)=>r+Math.round(Pe(i.price)*(Number(i.quantity)||0)),0)),B=b(()=>{const r={};return y.value.forEach(i=>{r[i.vat]=(r[i.vat]??0)+Math.round(Pe(i.price)*(Number(i.quantity)||0))}),Object.entries(r).reduce((i,[u,w])=>i+Math.floor((w*Number(u)+5e3)/1e4),0)}),T=b(()=>Pe(d.delivery_charges)),K=b(()=>Y.value+B.value+T.value),H=b(()=>y.value.reduce((r,i)=>r+(Number(i.quantity)||0),0)),ee=b(()=>Object.keys(I.value).length>0||Object.keys(O.value).length>0),ae=r=>I.value[r]??"",se=(r,i)=>O.value[r]?.[i]??"";function C(){A.value.showModal()}function M(){q.value||A.value.close()}function oe(r){q.value&&r.preventDefault()}function pe(){Object.assign(d,He(m.config.timezone)),y.value=[],k.value=null,I.value={},O.value={},X.value="",J.value=!1,U.value=""}function de(r){return[401,419].includes(r?.status)?f.session_expired:Object.values(r?.errors||{}).flat().find(i=>typeof i=="string")??f.error}async function we(r,i){const u=new URL(g.products,window.location.origin);return u.searchParams.set("q",r),k.value&&u.searchParams.set("buyer_id",k.value.id),ne(u,{signal:i})}async function re(){if(V?.abort(),!y.value.length)return;const r=new AbortController;V=r;const i=new URL(g.products,window.location.origin);y.value.forEach(u=>i.searchParams.append("skus[]",u.sku)),k.value&&i.searchParams.set("buyer_id",k.value.id);try{const u=new Map((await ne(i,{signal:r.signal})).map(w=>[w.sku,w.price]));y.value.forEach(w=>{const $=u.get(w.sku);$===void 0||w.price!==w.filledPrice||(w.price=$,w.filledPrice=$)})}catch(u){r.signal.aborted||(X.value=de(u))}}function te(r){const i=y.value.find(u=>u.sku.toLowerCase()===r.sku.toLowerCase());i?i.quantity=String((Number(i.quantity)||0)+1):y.value.push({key:c++,sku:r.sku,name:r.name,image:r.image,stock:r.stock,minimum:r.minimum??1,vat:r.vat??0,quantity:String(r.minimum??1),price:r.price,filledPrice:r.price})}function P(r){y.value.splice(r,1),O.value={}}function G(){d.cod_amount=(K.value/100).toFixed(2)}function ie(){const r={order_date:d.order_date,warehouse_code:d.warehouse_code,receiver_name:d.receiver_name,receiver_mobile:d.receiver_mobile,delivery_address:d.delivery_address,expected_delivery_date:d.expected_delivery_date,payment_type:d.payment_type,payment_method:d.payment_type==="paid"?d.payment_method:"",payment_within_days:d.payment_type==="credit"?String(d.payment_within_days):"",delivery_charges:d.delivery_charges,cod_amount:d.cod_amount,notes:d.notes};return(y.value.length?y.value:[{sku:"",quantity:"1",price:"0"}]).map((u,w)=>({line:w+1,values:{order_reference:d.reference,sku:u.sku,quantity:String(u.quantity),unit_price:String(u.price),...w===0?r:{}}}))}function ve(r){const i={},u={};Object.entries(r).forEach(([w,$])=>{Object.entries($).forEach(([ce,ye])=>{["sku","quantity","unit_price"].includes(ce)?y.value.length&&((u[w]??={})[ce]=ye):i[ce]??=ye})}),k.value||(i.buyer_id=f.required),y.value.length||(i.lines=f.add_product),I.value=i,O.value=u}async function fe(){F?.abort();const r=new AbortController;F=r;try{const i=await ne(g.validate,{method:"POST",csrfToken:L,body:{source:"manual",rows:ie()},signal:r.signal});ve(i.errors??{})}catch(i){r.signal.aborted||(X.value=de(i))}}async function _e(){if(!q.value){if(J.value=!0,X.value="",!y.value.length||!k.value){await fe();return}q.value=!0,await N;try{const r=await ne(g.submit,{method:"POST",csrfToken:L,body:{source:"manual",company_id:k.value.company_id,buyer_id:k.value.id,rows:ie()}});q.value=!1,A.value.close(),pe(),p("created",r.message)}catch(r){q.value=!1;const i=r.errors??{};r.status===422&&Object.keys(i).length&&Object.keys(i).every(u=>/^\d+$/.test(u))?ve(i):i.buyer_id?I.value={...I.value,buyer_id:i.buyer_id[0]}:X.value=de(r)}}}return he(()=>k.value?.id,()=>{N=re()}),he([d,y,k],()=>{!J.value||q.value||(clearTimeout(h),h=setTimeout(fe,400))},{deep:!0}),Ze(()=>{clearTimeout(h),F?.abort(),V?.abort()}),v({open:C}),{labels:f,urls:g,companies:R,warehouses:Q,currency:_,money:Z,choice:le,fill:j,integers:W,dialog:A,form:d,lines:y,buyer:k,fieldErrors:I,lineErrors:O,notice:X,submitting:q,search:U,searchProducts:we,subtotal:Y,vat:B,delivery:T,total:K,itemCount:H,hasErrors:ee,error:ae,lineError:se,halalas:Pe,close:M,guard:oe,addProduct:te,removeLine:P,useTotal:G,submit:_e}},template:`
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
                    <ReferenceField v-model="form.reference" :url="urls.reference" :labels="labels" :placeholder="labels.reference_hint" :invalid="!!error('order_reference')"/>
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
    `},je=["order","company","buyer","items","total","status","date"],Ge={order:"number",total:"total",status:"status",date:"created_at"},Qe={columns:je,density:"compact",sort:"created_at",direction:"desc",perPage:10},Xe=["q","company_id","status","date_from","date_to","amount_min","amount_max"],It=["date_from","date_to","amount_min","amount_max"],Ct=[["total","box"],["pending","clock"],["approved","check"],["delivered","truck"],["rejected","reject"],["value","coins"]];function et(m,p){const v=new URL(m,window.location.origin);for(const[f,g]of Object.entries(p))Array.isArray(g)?g.forEach(L=>v.searchParams.append(f+"[]",L)):g!==""&&g!=null&&v.searchParams.set(f,g);return v}const St={components:{FilterDrawer:vt,OrderIcon:Oe,OrderDetailsDrawer:wt,OrderImportDialog:kt,OrderCreateDialog:Ot},props:["config"],setup({config:m}){const{labels:p,locale:v,urls:f,csrf:g,companies:L,currency:R}=m,Q=`mawrid:admin-orders:${m.user}`;let S={};try{S=JSON.parse(localStorage.getItem(Q)??"{}")??{}}catch{}const _=t=>({...Qe,...t,columns:["order",...(t?.columns??je).filter(o=>o!=="order"&&je.includes(o))]}),x=s(_(S.display)),W=s(_(S.display)),Z=s(Array.isArray(S.views)?S.views:[]),le=s(""),j=s(Object.fromEntries(Xe.map(t=>[t,m.filters[t]??""]))),A=s({...j.value}),d=s([]),y=s({}),k=s(null),I=s(1),O=s(1),X=s(0),q=s({first:0,last:0}),J=s(!0),U=s(""),c=s([]),h=s(null),F=s(!1),V=s(null),N=s(null),Y=s(!1),B=s(""),T=s(null),K=s(null),H=s(null),ee=s(null),ae=s(null),se=s([]),C=s(""),M=s(""),oe=s(!1),pe=s(null),de=m.import??null,we=s(null),re=m.create??null;let te,P,G;const ie=(t,o={})=>ne(t,{csrfToken:g,...o}),ve=new Intl.NumberFormat(v),fe=new Intl.NumberFormat(v,{minimumFractionDigits:2,maximumFractionDigits:2}),_e=new Intl.DateTimeFormat(v,{dateStyle:"medium",timeStyle:"short",timeZone:m.timezone}),r=new Intl.DateTimeFormat(v,{dateStyle:"medium",timeZone:m.timezone}),i=new Intl.DateTimeFormat(v,{timeStyle:"short",timeZone:m.timezone}),u=t=>ve.format(t??0),w=t=>fe.format(Number(t??0)/100),$=t=>t?_e.format(new Date(t)):"—",ce=t=>t?r.format(new Date(t)):"—",ye=t=>t?i.format(new Date(t)):"",Ie=t=>p.statuses[t]??t??"—",ke=(t,o=p.error)=>Object.values(t.errors||{}).flat()[0]??o,ge=b(()=>Object.fromEntries(Xe.map(t=>[t,t==="q"?j.value[t].trim():j.value[t]]))),Ne=b(()=>d.value.length>0&&d.value.every(t=>c.value.some(o=>t.id===o.id))),Ce=b(()=>c.value[0]?.next_statuses.filter(t=>c.value.every(o=>o.next_statuses.includes(t)))??[]),xe=b(()=>se.value[0]?.next_statuses.filter(t=>se.value.every(o=>o.next_statuses.includes(t)))??[]),ue=b(()=>{const t=Math.max(1,Math.min(I.value-1,O.value-2));return Array.from({length:Math.min(3,O.value)},(o,n)=>t+n)}),Me=b(()=>Object.entries(ge.value).filter(([,t])=>t!=="").map(([t,o])=>{const n={q:p.search.split("…")[0],company_id:p.company,status:p.status}[t]??p[t];return t==="company_id"&&(o=L.find(E=>String(E.id)===String(o))?.name??o),t==="status"&&(o=Ie(o)),{key:t,field:n,value:o}}));async function z(t=1){clearTimeout(G),te?.abort();const o=new AbortController;te=o,J.value=!0,U.value="";try{const n=await ie(et(f.index,{...ge.value,page:t,sort:x.value.sort,direction:x.value.direction,per_page:x.value.perPage}),{signal:o.signal});if(o.signal.aborted)return;if(t>n.last_page)return z(n.last_page);d.value=n.data,y.value=n.counts,k.value=n.summary,I.value=n.current_page,O.value=n.last_page,X.value=n.total,q.value={first:n.from,last:n.to}}catch(n){o.signal.aborted||(U.value=ke(n))}finally{o.signal.aborted||(J.value=!1)}}function Se(){return Object.fromEntries(Xe.map(t=>[t,""]))}function ze(){j.value=Se()}function Le(){A.value={...j.value}}function Re(){j.value={...A.value}}function De(){A.value=Se()}function Ve(t){j.value={...j.value,status:t}}function Ee(t){const n=new Intl.DateTimeFormat("en-CA",{timeZone:m.timezone,year:"numeric",month:"2-digit",day:"2-digit"}).format(new Date),E=new Date(n+"T00:00:00Z");E.setUTCDate(E.getUTCDate()-t+1),A.value={...A.value,date_from:E.toISOString().slice(0,10),date_to:n}}async function qe(t){P?.abort();const o=new AbortController;P=o;const n=N.value?.id!==t.id;N.value=t,Y.value=!0,B.value="",n&&(V.value=null),h.value.open||(F.value=!0,h.value.showModal(),Fe(()=>h.value.querySelector(".ow-drawer-header button")?.focus()));try{const E=await ie(t.url,{signal:o.signal});o.signal.aborted||(V.value=E)}catch(E){o.signal.aborted||(B.value=ke(E,p.details_error))}finally{o.signal.aborted||(Y.value=!1)}}function Te(){h.value.close()}function Be(){h.value.open||(P?.abort(),F.value=!1)}function $e(t){const{left:o,right:n,top:E,bottom:mt}=h.value.getBoundingClientRect();(t.clientX<o||t.clientX>n||t.clientY<E||t.clientY>mt)&&Te()}function Ae(t,o){c.value=o?[...c.value,t]:c.value.filter(n=>n.id!==t.id)}function Ue(t){const o=new Set(d.value.map(E=>E.id)),n=c.value.filter(E=>!o.has(E.id));c.value=t?[...n,...d.value]:n}function We(t){const o=Ge[t];x.value.direction=x.value.sort===o&&x.value.direction==="asc"?"desc":"asc",x.value.sort=o,z()}function e(t){x.value.perPage=Number(t),z()}function l(t,o=""){t.length&&(H.value.open&&H.value.close(),se.value=t,C.value=o,M.value="",ee.value.showModal())}async function a(){if(!(oe.value||!xe.value.includes(C.value))){oe.value=!0,M.value="";try{const t=se.value.map(n=>n.id);await ie(f.bulk,{method:"PATCH",body:{ids:t,status:C.value}}),c.value=c.value.filter(n=>!t.includes(n.id)),ee.value.close(),document.dispatchEvent(new CustomEvent("success-toast",{detail:p.updated}));const o=N.value;await Promise.all([z(I.value),F.value&&o&&t.includes(o.id)?qe(o):null])}catch(t){M.value=ke(t)}finally{oe.value=!1}}}function D(t){ae.value=t,H.value.showModal()}function be(t=!1){return et(f.export,t?{ids:c.value.map(o=>o.id)}:ge.value)}function me(t=S.display){S={display:t,views:Z.value};try{localStorage.setItem(Q,JSON.stringify(S))}catch{}}function ot(){W.value=_(x.value),T.value.showModal()}function rt(){x.value=_(W.value),me(x.value),T.value.close(),z()}function it(){W.value=_(Qe)}function nt(){const t=le.value.trim();if(!t)return;const o={name:t,filters:{...j.value},display:_(x.value)},n=Z.value.filter(E=>E.name!==t);Z.value=[...n,o].slice(-25),me(),le.value=""}function ct(t){x.value=_(t.display),j.value={...t.filters},K.value.close()}function dt(t){Z.value=Z.value.filter(o=>o.name!==t),me()}function ut(t){navigator.clipboard?.writeText?navigator.clipboard.writeText(t).then(Ye).catch(()=>Je(t)):Je(t)}function Je(t){const o=document.createElement("textarea");o.value=t,o.style.position="fixed",o.style.opacity="0",document.body.append(o),o.select(),document.execCommand("copy")&&Ye(),o.remove()}function bt(t){z(1),document.dispatchEvent(new CustomEvent("success-toast",{detail:t}))}function Ye(){document.dispatchEvent(new CustomEvent("success-toast",{detail:p.copied}))}return he(ge,(t,o)=>{c.value=[],te?.abort(),clearTimeout(G),t.q!==o.q?G=setTimeout(()=>z(),250):z()},{flush:"sync"}),gt(()=>z()),Ze(()=>{clearTimeout(G),te?.abort(),P?.abort()}),{labels:p,companies:L,currency:R,filters:j,filterDraft:A,rows:d,counts:y,summary:k,page:I,last:O,total:X,range:q,loading:J,error:U,selected:c,allSelected:Ne,commonStatuses:Ce,detailsDialog:h,detailOpen:F,detail:V,detailOrder:N,detailLoading:Y,detailError:B,settings:T,views:K,actions:H,changeDialog:ee,actionOrder:ae,targets:se,nextStatus:C,actionError:M,busy:oe,choices:xe,display:x,displayDraft:W,savedViews:Z,viewName:le,pages:ue,chips:Me,columns:je,sortByColumn:Ge,dateFilters:It,stats:Ct,load:z,clear:ze,openFilters:Le,applyFilters:Re,resetFilterDraft:De,changeTab:Ve,quickDate:Ee,openDetail:qe,closeDetail:Te,detailClosed:Be,dismissDetailBackdrop:$e,toggleOrder:Ae,togglePage:Ue,changeSort:We,pageSize:e,startChange:l,submitChange:a,openActions:D,exportUrl:be,openSettings:ot,saveSettings:rt,resetSettings:it,importer:pe,orderImport:de,imported:bt,creator:we,orderCreate:re,addView:nt,applyView:ct,removeView:dt,copyOrder:ut,number:u,money:w,date:$,calendarDate:ce,time:ye,statusName:Ie}},template:`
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
    `},tt=document.getElementById("admin-orders-workspace"),lt=document.getElementById("admin-orders-config");tt&&lt&&ht(St,{config:JSON.parse(lt.textContent)}).mount(tt);
