import"./vue.esm-bundler-CeAhnq55.js";import{r as he,u as ct}from"./api-CVzQe9es.js";import{F as ut}from"./FilterDrawer-ByT7Jft9.js";import{O as Ue}from"./OrderIcon-B_zOds8o.js";import{B as dt,O as bt}from"./OrderCreateDialog-CtecFYuN.js";import{C as mt}from"./order-create-CR8L3Ix6.js";import{E as pt}from"./order-workspace-DctsGq6t.js";import{w as ke,o as Qe,r as o,c,n as We,d as vt,a as ft}from"./runtime-dom.esm-bundler-VbUu4wz_.js";const gt={components:{OrderIcon:Ue},props:["order","loading","error","labels","currency","date","number","money","statusName"],emits:["close","retry","status","copy"],template:`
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
    `},yt={components:{OrderIcon:Ue,BuyerPicker:dt,ComboInput:mt,EditableText:pt},props:["config"],emits:["done","close","busy"],setup({config:y},{emit:d}){const{labels:i,urls:p,csrf:k,companies:j,columns:z,required:te,locale:I,orderFields:w=[],warehouses:v=[]}=y,le=new Intl.NumberFormat(I),B=e=>le.format(e??0),U=(e,l=i.error)=>[401,419].includes(e?.status)?i.session_expired:Object.values(e?.errors||{}).flat()[0]??l,_=(e,l)=>{const a=e.split("|");return(l===1?a[0]:a[a.length-1]).replace(/^(\{\d+\}|\[[^\]]*\])\s*/,"").replace(":count",B(l))},R=(e,l)=>Object.entries(l).reduce((a,[b,Q])=>a.replace(":"+b,Q),e),S=o(null),oe=o(null),A=c(()=>S.value?.id??""),T=o(null),C=o(null),re=o(!1),Z=o(!1),K=o(0),P=o([]),n=o([]),u=o({}),E=o(!1),F=o(!1),D=o(""),L=o(""),q=o("all"),x=o(1),M=o(25);let N,V,J=0,X=0;const f=o([]),O=e=>u.value[e]??null,Y=c(()=>n.value.reduce((e,l,a)=>e+(O(a)?1:0),0)),ue=c(()=>Object.values(u.value).reduce((e,l)=>e+Object.keys(l).length,0)),xe=c(()=>n.value.length-Y.value),Oe=c(()=>new Set(n.value.map(e=>e.values.order_reference.trim().toLowerCase()).filter(Boolean)).size),H=o(new Set);function W(e){H.value.has(e.key)||(H.value=new Set([...H.value,e.key])),G()}const h=c(()=>{const e=L.value.trim().toLowerCase();return n.value.map((l,a)=>({row:l,index:a})).filter(({row:l,index:a})=>H.value.has(l.key)?!0:q.value==="valid"&&O(a)||q.value==="invalid"&&!O(a)?!1:!e||String(l.line).includes(e)||z.some(b=>l.values[b].toLowerCase().includes(e)))}),$=c(()=>Math.max(1,Math.ceil(h.value.length/M.value))),ae=c(()=>h.value.slice((x.value-1)*M.value,x.value*M.value)),Ie=c(()=>{const e=Math.max(1,Math.min(x.value-2,$.value-4));return Array.from({length:Math.min(5,$.value)},(l,a)=>e+a)}),Ce=c(()=>{const e=new Set;return n.value.map(l=>{const a=l.values.order_reference.trim().toLowerCase();return!a||e.has(a)?!1:(e.add(a),!0)})}),De=e=>z.filter(l=>O(e)?.[l]),Se=(e,l)=>!Ce.value[e]&&w.includes(l)?i.same_as_order:l==="order_date"?i.today_default:"";function ne(e,l){const a=document.querySelector(`[data-cell="${e}:${l}"]`);a&&(a.scrollIntoView({block:"nearest",inline:"center"}),a.focus({preventScroll:!0}))}function Ee(e,l){const a=ae.value[e+1];a&&ne(a.row.key,l)}const qe=c(()=>n.value.length?3:A.value?2:1),de=c(()=>n.value.length>0&&ue.value===0&&!E.value&&!F.value&&!!A.value);ke([L,q,M],()=>{x.value=1,H.value=new Set}),ke([F,()=>n.value.length],([e,l])=>d("busy",e||l>0)),ke($,e=>{x.value>e&&(x.value=e)});function be(e){if(P.value=[],!!e){if(!/\.xlsx$/i.test(e.name)){P.value=[i.wrong_type];return}C.value=e}}function Te(e){be(e.target.files[0]??null)}function me(e){re.value=!1,be(e.dataTransfer?.files?.[0]??null)}function ie(){C.value=null,P.value=[],T.value&&(T.value.value="")}function se(e){return e>=1048576?(e/1048576).toFixed(1)+" MB":Math.max(1,Math.round(e/1024))+" KB"}async function Pe(){if(!C.value||Z.value)return;Z.value=!0,K.value=0,P.value=[],D.value="";const e=new FormData;e.append("file",C.value);try{const l=await ct(p.preview,e,k,a=>{K.value=a});oe.value=C.value?.name??null,n.value=l.rows.map(a=>({key:X++,line:a.line,values:{...a.values}})),u.value=l.errors??{},L.value="",q.value=Object.keys(u.value).length?"invalid":"all",x.value=1}catch(l){const a=[401,419].includes(l.status)?[]:Object.values(l.errors||{}).flat();P.value=a.length?a:[U(l)]}finally{Z.value=!1}}function pe(){clearTimeout(V),N?.abort(),J++,E.value=!1,n.value=[],u.value={},f.value=[],C.value=null,D.value="",T.value&&(T.value.value="")}function ce(){return n.value.map(e=>({line:e.line,values:e.values}))}function G(e=350){E.value=!0,clearTimeout(V),V=setTimeout(Fe,e)}async function Fe(){if(N?.abort(),!n.value.length){u.value={},E.value=!1;return}const e=new AbortController;N=e;const l=++J;try{const a=await he(p.validate,{method:"POST",body:{rows:ce()},csrfToken:k,signal:e.signal});l===J&&(u.value=a.errors??{})}catch(a){e.signal.aborted||(D.value=U(a))}finally{l===J&&(E.value=!1)}}const g=c(()=>new Set(f.value)),ve=c(()=>h.value.length>0&&h.value.every(({row:e})=>g.value.has(e.key))),je=c(()=>h.value.some(({row:e})=>g.value.has(e.key)));function ze(e,l){f.value=l?[...f.value,e]:f.value.filter(a=>a!==e)}function Be(e){const l=h.value.map(({row:a})=>a.key);f.value=e?[...new Set([...f.value,...l])]:f.value.filter(a=>!l.includes(a))}function fe(e){const l=new Map;for(const a of n.value){const b=a.values.order_reference.trim().toLowerCase();if(b){if(!l.has(b))l.set(b,{values:{...a.values},moved:e.has(a.key)});else if(!e.has(a.key)){const Q=l.get(b);Q.moved&&(w.forEach(ee=>{a.values[ee].trim()||(a.values[ee]=Q.values[ee])}),Q.moved=!1)}}}n.value=n.value.filter(a=>!e.has(a.key)),f.value=f.value.filter(a=>!e.has(a)),u.value={},G(0)}function Me(){const e=g.value;fe(new Set(e))}function ge(){const e=h.value.findIndex(({index:b})=>O(b)),l=e>=0?h.value[e]:null;if(!l)return q.value="invalid",We(ge);x.value=Math.floor(e/M.value)+1;const a=z.find(b=>O(l.index)?.[b]);We(()=>ne(l.row.key,a))}async function ye(e,l){const a=new URL(p.products,window.location.origin);return a.searchParams.set("q",e),A.value&&a.searchParams.set("buyer_id",A.value),he(a,{signal:l})}function we(e){const l=e.toLowerCase();return v.filter(a=>!l||a.code.toLowerCase().includes(l)||a.name.toLowerCase().includes(l)).slice(0,30)}function Ne(e,l){e.values.sku=l.sku,e.values.unit_price||(e.values.unit_price=l.price),W(e),G(0)}function $e(e,l){e.values.warehouse_code=l.code,W(e),G(0)}const Re=(e,l,a)=>[i.row+" "+e.line+" · "+i.columns[a],O(l)?.[a]].filter(Boolean).join(" — ");function Ae(e){fe(new Set([n.value[e].key]))}async function Le(){if(de.value){F.value=!0,D.value="";try{const e=await he(p.submit,{method:"POST",csrfToken:k,body:{company_id:S.value.company_id,buyer_id:S.value.id,file_name:oe.value,rows:ce()}});pe(),F.value=!1,d("done",e.message)}catch(e){const l=e.errors??{},a=Object.keys(l).every(b=>/^\d+$/.test(b));e.status===422&&a&&Object.keys(l).length?(u.value=l,q.value="invalid",D.value=i.still_invalid):D.value=U(e),F.value=!1}}}return Qe(()=>{clearTimeout(V),N?.abort()}),{labels:i,urls:p,companies:j,columns:z,required:te,number:B,fill:R,buyer:S,buyerId:A,fileInput:T,file:C,uploading:Z,progress:K,fileErrors:P,rows:n,errors:u,pending:E,submitting:F,notice:D,search:L,filter:q,page:x,perPage:M,rowErrors:O,invalidRows:Y,errorCells:ue,validRows:xe,orderCount:Oe,visible:h,lastPage:$,pageRows:ae,pages:Ie,canSubmit:de,dragging:re,step:qe,placeholder:Se,issueColumns:De,focusCell:ne,moveDown:Ee,choice:_,selected:f,selectedSet:g,allVisibleSelected:ve,someVisibleSelected:je,toggleRow:ze,toggleAll:Be,deleteSelected:Me,nextError:ge,touch:W,searchProducts:ye,searchWarehouses:we,pickProduct:Ne,pickWarehouse:$e,cellLabel:Re,pick:Te,drop:me,clearFile:ie,size:se,upload:Pe,reset:pe,schedule:G,removeRow:Ae,submit:Le}},template:`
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
    `},wt={components:{BulkOrderImport:yt},props:["config"],emits:["imported"],setup(y,{emit:d,expose:i}){const p=o(null),k=()=>p.value.showModal(),j=o(!1),z=()=>p.value.close(),te=w=>{j.value&&w.preventDefault()};function I(w){z(),d("imported",w)}return i({open:k}),{dialog:p,close:z,done:I,guard:te,busy:j}},template:`
      <dialog ref="dialog" class="ow-dialog boi-dialog" :aria-label="config.labels.title" @cancel="guard">
        <BulkOrderImport :config="config" @close="close" @done="done" @busy="value => busy = value"/>
      </dialog>
    `},_e=["order","company","buyer","items","total","status","date"],Je={order:"number",total:"total",status:"status",date:"created_at"},Xe={columns:_e,density:"compact",sort:"created_at",direction:"desc",perPage:10},Ve=["q","company_id","status","date_from","date_to","amount_min","amount_max"],ht=["date_from","date_to","amount_min","amount_max"],kt=[["total","box"],["pending","clock"],["approved","check"],["delivered","truck"],["rejected","reject"],["value","coins"]];function Ye(y,d){const i=new URL(y,window.location.origin);for(const[p,k]of Object.entries(d))Array.isArray(k)?k.forEach(j=>i.searchParams.append(p+"[]",j)):k!==""&&k!=null&&i.searchParams.set(p,k);return i}const _t={components:{FilterDrawer:ut,OrderIcon:Ue,OrderDetailsDrawer:gt,OrderImportDialog:wt,OrderCreateDialog:bt},props:["config"],setup({config:y}){const{labels:d,locale:i,urls:p,csrf:k,companies:j,currency:z}=y,te=`mawrid:admin-orders:${y.user}`;let I={};try{I=JSON.parse(localStorage.getItem(te)??"{}")??{}}catch{}const w=t=>({...Xe,...t,columns:["order",...(t?.columns??_e).filter(s=>s!=="order"&&_e.includes(s))]}),v=o(w(I.display)),le=o(w(I.display)),B=o(Array.isArray(I.views)?I.views:[]),U=o(""),_=o(Object.fromEntries(Ve.map(t=>[t,y.filters[t]??""]))),R=o({..._.value}),S=o([]),oe=o({}),A=o(null),T=o(1),C=o(1),re=o(0),Z=o({first:0,last:0}),K=o(!0),P=o(""),n=o([]),u=o(null),E=o(!1),F=o(null),D=o(null),L=o(!1),q=o(""),x=o(null),M=o(null),N=o(null),V=o(null),J=o(null),X=o([]),f=o(""),O=o(""),Y=o(!1),ue=o(null),xe=y.import??null,Oe=o(null),H=y.create??null;let W,h,$;const ae=(t,s={})=>he(t,{csrfToken:k,...s}),Ie=new Intl.NumberFormat(i),Ce=new Intl.NumberFormat(i,{minimumFractionDigits:2,maximumFractionDigits:2}),De=new Intl.DateTimeFormat(i,{dateStyle:"medium",timeStyle:"short",timeZone:y.timezone}),Se=new Intl.DateTimeFormat(i,{dateStyle:"medium",timeZone:y.timezone}),ne=new Intl.DateTimeFormat(i,{timeStyle:"short",timeZone:y.timezone}),Ee=t=>Ie.format(t??0),qe=t=>Ce.format(Number(t??0)/100),de=t=>t?De.format(new Date(t)):"—",be=t=>t?Se.format(new Date(t)):"—",Te=t=>t?ne.format(new Date(t)):"",me=t=>d.statuses[t]??t??"—",ie=(t,s=d.error)=>Object.values(t.errors||{}).flat()[0]??s,se=c(()=>Object.fromEntries(Ve.map(t=>[t,t==="q"?_.value[t].trim():_.value[t]]))),Pe=c(()=>S.value.length>0&&S.value.every(t=>n.value.some(s=>t.id===s.id))),pe=c(()=>n.value[0]?.next_statuses.filter(t=>n.value.every(s=>s.next_statuses.includes(t)))??[]),ce=c(()=>X.value[0]?.next_statuses.filter(t=>X.value.every(s=>s.next_statuses.includes(t)))??[]),G=c(()=>{const t=Math.max(1,Math.min(T.value-1,C.value-2));return Array.from({length:Math.min(3,C.value)},(s,r)=>t+r)}),Fe=c(()=>Object.entries(se.value).filter(([,t])=>t!=="").map(([t,s])=>{const r={q:d.search.split("…")[0],company_id:d.company,status:d.status}[t]??d[t];return t==="company_id"&&(s=j.find(m=>String(m.id)===String(s))?.name??s),t==="status"&&(s=me(s)),{key:t,field:r,value:s}}));async function g(t=1){clearTimeout($),W?.abort();const s=new AbortController;W=s,K.value=!0,P.value="";try{const r=await ae(Ye(p.index,{...se.value,page:t,sort:v.value.sort,direction:v.value.direction,per_page:v.value.perPage}),{signal:s.signal});if(s.signal.aborted)return;if(t>r.last_page)return g(r.last_page);S.value=r.data,oe.value=r.counts,A.value=r.summary,T.value=r.current_page,C.value=r.last_page,re.value=r.total,Z.value={first:r.from,last:r.to}}catch(r){s.signal.aborted||(P.value=ie(r))}finally{s.signal.aborted||(K.value=!1)}}function ve(){return Object.fromEntries(Ve.map(t=>[t,""]))}function je(){_.value=ve()}function ze(){R.value={..._.value}}function Be(){_.value={...R.value}}function fe(){R.value=ve()}function Me(t){_.value={..._.value,status:t}}function ge(t){const r=new Intl.DateTimeFormat("en-CA",{timeZone:y.timezone,year:"numeric",month:"2-digit",day:"2-digit"}).format(new Date),m=new Date(r+"T00:00:00Z");m.setUTCDate(m.getUTCDate()-t+1),R.value={...R.value,date_from:m.toISOString().slice(0,10),date_to:r}}async function ye(t){h?.abort();const s=new AbortController;h=s;const r=D.value?.id!==t.id;D.value=t,L.value=!0,q.value="",r&&(F.value=null),u.value.open||(E.value=!0,u.value.showModal(),We(()=>u.value.querySelector(".ow-drawer-header button")?.focus()));try{const m=await ae(t.url,{signal:s.signal});s.signal.aborted||(F.value=m)}catch(m){s.signal.aborted||(q.value=ie(m,d.details_error))}finally{s.signal.aborted||(L.value=!1)}}function we(){u.value.close()}function Ne(){u.value.open||(h?.abort(),E.value=!1)}function $e(t){const{left:s,right:r,top:m,bottom:it}=u.value.getBoundingClientRect();(t.clientX<s||t.clientX>r||t.clientY<m||t.clientY>it)&&we()}function Re(t,s){n.value=s?[...n.value,t]:n.value.filter(r=>r.id!==t.id)}function Ae(t){const s=new Set(S.value.map(m=>m.id)),r=n.value.filter(m=>!s.has(m.id));n.value=t?[...r,...S.value]:r}function Le(t){const s=Je[t];v.value.direction=v.value.sort===s&&v.value.direction==="asc"?"desc":"asc",v.value.sort=s,g()}function e(t){v.value.perPage=Number(t),g()}function l(t,s=""){t.length&&(N.value.open&&N.value.close(),X.value=t,f.value=s,O.value="",V.value.showModal())}async function a(){if(!(Y.value||!ce.value.includes(f.value))){Y.value=!0,O.value="";try{const t=X.value.map(r=>r.id);await ae(p.bulk,{method:"PATCH",body:{ids:t,status:f.value}}),n.value=n.value.filter(r=>!t.includes(r.id)),V.value.close(),document.dispatchEvent(new CustomEvent("success-toast",{detail:d.updated}));const s=D.value;await Promise.all([g(T.value),E.value&&s&&t.includes(s.id)?ye(s):null])}catch(t){O.value=ie(t)}finally{Y.value=!1}}}function b(t){J.value=t,N.value.showModal()}function Q(t=!1){return Ye(p.export,t?{ids:n.value.map(s=>s.id)}:se.value)}function ee(t=I.display){I={display:t,views:B.value};try{localStorage.setItem(te,JSON.stringify(I))}catch{}}function et(){le.value=w(v.value),x.value.showModal()}function tt(){v.value=w(le.value),ee(v.value),x.value.close(),g()}function lt(){le.value=w(Xe)}function at(){const t=U.value.trim();if(!t)return;const s={name:t,filters:{..._.value},display:w(v.value)},r=B.value.filter(m=>m.name!==t);B.value=[...r,s].slice(-25),ee(),U.value=""}function st(t){v.value=w(t.display),_.value={...t.filters},M.value.close()}function ot(t){B.value=B.value.filter(s=>s.name!==t),ee()}function rt(t){navigator.clipboard?.writeText?navigator.clipboard.writeText(t).then(Ke).catch(()=>Ze(t)):Ze(t)}function Ze(t){const s=document.createElement("textarea");s.value=t,s.style.position="fixed",s.style.opacity="0",document.body.append(s),s.select(),document.execCommand("copy")&&Ke(),s.remove()}function nt(t){g(1),document.dispatchEvent(new CustomEvent("success-toast",{detail:t}))}function Ke(){document.dispatchEvent(new CustomEvent("success-toast",{detail:d.copied}))}return ke(se,(t,s)=>{n.value=[],W?.abort(),clearTimeout($),t.q!==s.q?$=setTimeout(()=>g(),250):g()},{flush:"sync"}),vt(()=>g()),Qe(()=>{clearTimeout($),W?.abort(),h?.abort()}),{labels:d,companies:j,currency:z,filters:_,filterDraft:R,rows:S,counts:oe,summary:A,page:T,last:C,total:re,range:Z,loading:K,error:P,selected:n,allSelected:Pe,commonStatuses:pe,detailsDialog:u,detailOpen:E,detail:F,detailOrder:D,detailLoading:L,detailError:q,settings:x,views:M,actions:N,changeDialog:V,actionOrder:J,targets:X,nextStatus:f,actionError:O,busy:Y,choices:ce,display:v,displayDraft:le,savedViews:B,viewName:U,pages:G,chips:Fe,columns:_e,sortByColumn:Je,dateFilters:ht,stats:kt,load:g,clear:je,openFilters:ze,applyFilters:Be,resetFilterDraft:fe,changeTab:Me,quickDate:ge,openDetail:ye,closeDetail:we,detailClosed:Ne,dismissDetailBackdrop:$e,toggleOrder:Re,togglePage:Ae,changeSort:Le,pageSize:e,startChange:l,submitChange:a,openActions:b,exportUrl:Q,openSettings:et,saveSettings:tt,resetSettings:lt,importer:ue,orderImport:xe,imported:nt,creator:Oe,orderCreate:H,addView:at,applyView:st,removeView:ot,copyOrder:rt,number:Ee,money:qe,date:de,calendarDate:be,time:Te,statusName:me}},template:`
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
    `},He=document.getElementById("admin-orders-workspace"),Ge=document.getElementById("admin-orders-config");He&&Ge&&ft(_t,{config:JSON.parse(Ge.textContent)}).mount(He);
