import"./vue.esm-bundler-CeAhnq55.js";import{r as D}from"./api-CVzQe9es.js";import{O as Y}from"./OrderAmount-B5ljwQJN.js";import{O as ee}from"./buyer-order-details-_I5kTGR9.js";import{O as te}from"./OrderIcon-B_zOds8o.js";import{O as ae}from"./OrderCreateDialog-SEswaFoq.js";import"./order-workspace-DctsGq6t.js";import{d as re,c as d,r as i,a as se}from"./runtime-dom.esm-bundler-VbUu4wz_.js";import"./order-create-De9OQTya.js";const de={card:"M3 5h18v14H3zM3 10h18m-14 5h3",cart:"M2 4h3l3 11h11l2-8H6m3 13h.01m9 0h.01",calendar:"M4 6h16v15H4zM4 11h16M8 3v6m8-6v6",activity:"M2 12h5l3-8 4 16 3-8h5",tag:"M3 3h8l10 10-8 8L3 11zM7 7h.01",pin:"M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 0 1 16 0ZM12 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z",mail:"M3 5h18v14H3zM3 6l9 7 9-7",phone:"m5 3 4 1 1 5-3 2a14 14 0 0 0 6 6l2-3 5 1 1 4c0 1-1 2-2 2A17 17 0 0 1 3 5c0-1 1-2 2-2Z",chevron:"m6 9 6 6 6-6"},ie={components:{OrderIcon:te},props:["name"],setup:()=>({detailIconPaths:de}),template:`<svg v-if="detailIconPaths[name]" viewBox="0 0 24 24" aria-hidden="true"><path :d="detailIconPaths[name]"/></svg>
        <OrderIcon v-else :name="name"/>`},oe={pending:"check",approved:"eye",processing:"settings",shipped:"truck",delivered:"check",rejected:"reject",cancelled:"reject",on_hold:"clock",backorder:"clock"},ne={components:{OrderAmount:Y,OrderCreateDialog:ae,OrderIcon:ie,OrderItems:ee},props:["config"],setup({config:r}){const{labels:m,workspace:v,details:a,locale:u,urls:h,csrf:C,canUpdate:_,buyer:E}=r,t=i(null),y=i(""),o=i(!1),n=i(!1),p=i(""),f=i(""),l=i(""),T=new Intl.NumberFormat(u),S=new Intl.NumberFormat(u,{minimumFractionDigits:2,maximumFractionDigits:2}),B=new Intl.DateTimeFormat(u,{dateStyle:"medium",timeStyle:"short",timeZone:r.timezone}),F=new Intl.DateTimeFormat(u,{day:"numeric",month:"short",hour:"2-digit",minute:"2-digit",timeZone:r.timezone}),P=e=>F.format(new Date(e)),k=e=>T.format(e),Z=e=>e?B.format(new Date(e)):"—",I=e=>v.statuses[e]??e,z={format:e=>S.format(e/100),symbol:r.currency,label:r.currencyLabel},A=e=>e==="pending"?m.placed:I(e),H=d(()=>t.value?[{status:"pending",at:t.value.created_at,state:t.value.status==="pending"?"current":"completed"},...t.value.timeline]:[]),j=d(()=>t.value?[{key:"created",status:"pending",at:t.value.created_at},...(t.value.history??[]).map(e=>({key:"event-"+e.id,...e,status:e.to??"edited"}))]:[]),U=e=>e.by?e.by+" · "+a.admin_role:a.admin_role,c=d(()=>t.value?.origin??{source:"buyer"}),q=d(()=>{const e=c.value.source,s=t.value?.number??"";return e==="admin_import"?(c.value.file?a.imported_file_description.replace(":file",c.value.file):a.imported_description).replace(":number",s):e==="admin_manual"?a.manual_description.replace(":number",s):a.created_description.replace(":number",s)}),L=d(()=>c.value.source!=="buyer"?c.value.by?c.value.by+" · "+a.admin_role:a.admin_role:t.value?.buyer),J=d(()=>t.value?.timeline.find(e=>e.status==="shipped")?.at),$=d(()=>t.value?.timeline.find(e=>e.status==="delivered")?.at),G=new Intl.DateTimeFormat(u,{dateStyle:"medium",timeZone:"UTC"}),b=r.payments,K=d(()=>{const{payment_type:e,payment_method:s,payment_within_days:w,expected_delivery:x}=t.value??{};return[{icon:"card",title:m.payment_method,value:b[s]??a.unavailable},{icon:"coins",title:a.payment_status,value:e?e==="credit"&&w?b.credit+" · "+b.payment_within+": "+k(w):b[e]:a.unavailable},{icon:"truck",title:a.delivery_method,value:a.unavailable},{icon:"calendar",title:a.expected_delivery,value:x?G.format(new Date(x+"T00:00:00Z")):"—"}]}),Q=i(null),R=d(()=>{const e=t.value?.edit;return e&&r.edit?{...r.edit,edit:e,warehouses:e.warehouses,labels:{...r.edit.labels,title:r.edit.labels.title.replace(":number",t.value.number)}}:null}),V=()=>window.location.reload();async function g(){const e=await D(h.show);t.value={...e,items:e.items.map(s=>({...s,unitPrice:s.price}))},n.value=!1,y.value=""}async function O(){if(!o.value){o.value=!0,p.value="",f.value="",l.value="";try{await g()}catch{p.value=m.failed}finally{o.value=!1}}}async function W(){if(!(o.value||n.value||!_||!t.value.next_statuses.includes(y.value))){o.value=!0,f.value="",p.value="",l.value="";try{await D(h.update,{method:"PATCH",csrfToken:C,body:{status:y.value}}),n.value=!0,await g(),l.value=v.updated}catch(e){if(f.value=n.value?a.refresh_failed:Object.values(e.errors??{}).flat()[0]??a.update_failed,e.status===422){n.value=!0;try{await g()}catch{p.value=m.failed}}}finally{o.value=!1}}}async function X(){try{if(navigator.clipboard)await navigator.clipboard.writeText(t.value.number);else{const e=document.createElement("textarea"),s=document.activeElement;e.value=t.value.number,e.style.position="fixed",e.style.opacity="0",document.body.append(e),e.select();try{if(!document.execCommand("copy"))throw new Error}finally{e.remove(),s?.focus()}}l.value=v.copied}catch{l.value=a.copy_failed}}return re(O),{editor:Q,editConfig:R,edited:V,payments:b,labels:m,workspace:v,details:a,urls:h,buyer:E,summaries:K,canUpdate:_,order:t,status:y,busy:o,stale:n,loadError:p,actionError:f,notice:l,formatNumber:k,formatDate:Z,formatShortDate:P,amountProps:z,stageName:A,statusName:I,stageIcons:oe,progress:H,activity:j,createdText:q,createdBy:L,changedBy:U,shipment:J,delivery:$,refresh:O,updateStatus:W,copyNumber:X}},template:`
        <article class="buyer-order-detail admin-order-detail" :aria-label="labels.title">
            <div class="bod-back">
                <a class="text-link" :href="urls.index"><span aria-hidden="true">←</span> {{ labels.all_orders }}</a>
            </div>
            <p v-if="busy && !order" role="status">{{ labels.loading }}</p>
            <p v-if="loadError" class="aod-feedback aod-error" role="alert">
                {{ loadError }}
                <button type="button" class="btn" :disabled="busy" @click="refresh">{{ workspace.refresh }}</button>
            </p>
            <template v-if="order">
                <header class="bod-heading">
                    <div class="bod-heading-copy">
                        <div class="bod-title">
                            <h1><bdi>{{ order.number }}</bdi></h1>
                            <button type="button" class="aod-copy" :title="workspace.copy" :aria-label="workspace.copy" @click="copyNumber">
                                <OrderIcon name="copy"/>
                            </button>
                            <span :class="['bod-status', 'status-' + order.status]">
                                <OrderIcon :name="order.status === 'pending' ? 'clock' : stageIcons[order.status] || 'document'"/>
                                {{ statusName(order.status) }}
                            </span>
                        </div>
                        <ul class="bod-meta">
                            <li v-if="order.company"><OrderIcon name="building"/><bdi>{{ order.company }}</bdi></li>
                            <li v-if="order.buyer"><OrderIcon name="user"/><bdi>{{ order.buyer }}</bdi></li>
                            <li><OrderIcon name="calendar"/><time :datetime="order.created_at">{{ formatDate(order.created_at) }}</time></li>
                            <li><OrderIcon name="cart"/>{{ config.itemCount }}</li>
                        </ul>
                    </div>
                    <div class="bod-actions">
                        <button v-if="editConfig" type="button" class="btn" :disabled="busy" @click="editor.open()"><OrderIcon name="edit"/>{{ editConfig.labels.button }}</button>
                        <a class="btn" :href="urls.print" target="_blank" rel="noopener"><OrderIcon name="print"/>{{ workspace.print }}</a>
                        <a class="btn" :href="urls.print" target="_blank" rel="noopener"><OrderIcon name="download"/>{{ details.save_pdf }}</a>
                        <details class="bod-more">
                            <summary class="btn">{{ labels.more }} <OrderIcon name="chevron"/></summary>
                            <button class="btn" type="button" :disabled="busy" @click="refresh(); $event.currentTarget.closest('details').open = false">
                                <OrderIcon name="refresh"/>{{ workspace.refresh }}
                            </button>
                        </details>
                    </div>
                </header>
                <p v-if="notice" class="aod-feedback" role="status">{{ notice }}</p>

                <div class="bod-layout">
                    <div class="bod-primary">
                        <section class="panel bod-panel bod-progress aod-progress" :aria-label="labels.progress">
                            <ol :style="{ '--stage-count': progress.length }">
                                <li v-for="step in progress" :key="step.status" :class="['stage-' + step.state, 'stage-' + step.status]"
                                    :aria-current="step.state === 'current' ? 'step' : undefined">
                                    <span class="bod-stage-icon"><OrderIcon :name="step.state === 'completed' ? 'check' : stageIcons[step.status]"/></span>
                                    <strong>{{ stageName(step.status) }}</strong>
                                    <time v-if="step.at" :datetime="step.at">{{ formatShortDate(step.at) }}</time>
                                    <small v-else-if="step.state === 'skipped'">{{ workspace.timeline_states.skipped }}</small>
                                </li>
                            </ol>
                        </section>
                        <OrderItems :order="order" :labels="labels" :amount-props="amountProps" :format-number="formatNumber">
                            <template #heading>
                                <h2 id="bod-items-title"><OrderIcon name="box"/>{{ labels.items }} ({{ formatNumber(order.item_count) }})</h2>
                            </template>
                            <template #summary>
                                <OrderIcon name="tag"/>
                                <div><h3>{{ details.order_note }}</h3><p class="bod-preserve" dir="auto">{{ order.notes || '—' }}</p></div>
                            </template>
                        </OrderItems>
                        <div class="aod-summaries">
                            <section v-for="summary in summaries" :key="summary.icon" class="panel aod-summary">
                                <OrderIcon :name="summary.icon"/>
                                <div><h2>{{ summary.title }}</h2><p>{{ summary.value }}</p></div>
                            </section>
                        </div>
                    </div>

                    <div class="bod-sidebar">
                        <section class="panel bod-panel aod-status" aria-labelledby="aod-status-title">
                            <header><h2 id="aod-status-title"><OrderIcon name="cart"/>{{ details.order_status }}</h2></header>
                            <div class="aod-status-body">
                                <form v-if="canUpdate && order.next_statuses.length" class="aod-status-form" @submit.prevent="updateStatus">
                                    <label for="aod-next-status">{{ workspace.update_status }}</label>
                                    <select id="aod-next-status" v-model="status" :disabled="busy || stale" required>
                                        <option value="" disabled>{{ statusName(order.status) }}</option>
                                        <option v-for="next in order.next_statuses" :key="next" :value="next">{{ statusName(next) }}</option>
                                    </select>
                                    <button class="btn btn-primary" :disabled="busy || stale || !status" type="submit">
                                        {{ workspace.update_status }} <OrderIcon name="check"/>
                                    </button>
                                </form>
                                <p v-else class="aod-hint">{{ statusName(order.status) }} · {{ details.workflow_complete }}</p>
                                <p v-if="actionError" class="aod-error aod-feedback" role="alert">
                                    {{ actionError }}
                                    <button v-if="stale" type="button" class="btn" :disabled="busy" @click="refresh">{{ workspace.refresh }}</button>
                                </p>
                            </div>
                        </section>
                        <section class="panel bod-panel" aria-labelledby="aod-buyer-title">
                            <header><h2 id="aod-buyer-title"><OrderIcon name="user"/>{{ details.buyer_information }}</h2></header>
                            <dl class="aod-buyer-fields">
                                <div><dt><OrderIcon name="building"/>{{ workspace.company }}</dt><dd>
                                    <a v-if="urls.company" class="text-link" :href="urls.company"><bdi>{{ order.company }}</bdi></a>
                                    <bdi v-else>{{ order.company || '—' }}</bdi>
                                </dd></div>
                                <div><dt><OrderIcon name="building"/>{{ details.department }}</dt><dd><bdi>{{ order.department || '—' }}</bdi></dd></div>
                                <div><dt><OrderIcon name="pin"/>{{ labels.address }}</dt><dd class="bod-preserve" dir="auto">{{ order.delivery_address || '—' }}</dd></div>
                                <div><dt><OrderIcon name="user"/>{{ details.buyer }}</dt><dd class="aod-contact">
                                    <bdi>{{ order.buyer || '—' }}</bdi>
                                    <a v-if="buyer.mobile" :href="'tel:' + buyer.mobile"><OrderIcon name="phone"/><bdi>{{ buyer.mobile }}</bdi></a>
                                    <a v-if="buyer.email" :href="'mailto:' + buyer.email"><OrderIcon name="mail"/><bdi>{{ buyer.email }}</bdi></a>
                                </dd></div>
                                <div v-if="order.receiver_name || order.receiver_mobile"><dt><OrderIcon name="user"/>{{ payments.receiver_name }}</dt><dd class="aod-contact">
                                    <bdi v-if="order.receiver_name">{{ order.receiver_name }}</bdi>
                                    <a v-if="order.receiver_mobile" :href="'tel:' + order.receiver_mobile"><OrderIcon name="phone"/><bdi>{{ order.receiver_mobile }}</bdi></a>
                                </dd></div>
                                <div v-if="shipment"><dt><OrderIcon name="truck"/>{{ labels.shipped_on }}</dt><dd><time :datetime="shipment">{{ formatDate(shipment) }}</time></dd></div>
                                <div v-if="delivery"><dt><OrderIcon name="check"/>{{ labels.delivered_on }}</dt><dd><time :datetime="delivery">{{ formatDate(delivery) }}</time></dd></div>
                            </dl>
                        </section>
                        <section class="panel bod-panel" aria-labelledby="aod-activity-title">
                            <header><h2 id="aod-activity-title"><OrderIcon name="activity"/>{{ details.activity }}</h2></header>
                            <ol class="aod-activity">
                                <li v-for="step in activity" :key="step.key">
                                    <span class="aod-activity-dot" aria-hidden="true"></span>
                                    <div>
                                        <strong>{{ step.key === 'created' ? details.created : step.edits ? details.edited : statusName(step.status) }}</strong>
                                        <p v-if="step.key === 'created'">{{ createdText }}</p>
                                        <template v-else-if="step.edits"><p v-for="(line, index) in step.edits" :key="index" dir="auto">{{ line }}</p></template>
                                        <p v-else-if="step.from">{{ details.status_changed_description.replace(':from', statusName(step.from)).replace(':to', statusName(step.to)) }}</p>
                                        <p v-else>{{ details.status_description.replace(':status', statusName(step.status)) }}</p>
                                    </div>
                                    <div class="aod-activity-meta">
                                        <time :datetime="step.at">{{ formatDate(step.at) }}</time>
                                        <bdi v-if="step.key === 'created' && createdBy">{{ createdBy }}</bdi>
                                        <bdi v-else-if="step.key !== 'created'">{{ changedBy(step) }}</bdi>
                                    </div>
                                </li>
                            </ol>
                        </section>
                    </div>
                </div>
            </template>
        </article>
        <div v-if="editConfig" class="ow"><OrderCreateDialog ref="editor" :key="order.edit.version" :config="editConfig" @created="edited"/></div>
    `},N=document.getElementById("admin-order-details"),M=document.getElementById("admin-order-details-config");N&&M&&se(ne,{config:JSON.parse(M.textContent)}).mount(N);
