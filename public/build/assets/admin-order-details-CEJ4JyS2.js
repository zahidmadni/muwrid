import"./vue.esm-bundler-tQXDEWSY.js";import{r as _}from"./api-CVzQe9es.js";import{O as G}from"./OrderAmount-B5ljwQJN.js";import{O as K}from"./buyer-order-details-D7f3Uae9.js";import{O as Q}from"./OrderIcon-CPVEZr7w.js";import{d as R,b as o,a as d,c as V}from"./runtime-dom.esm-bundler-CR9juz1X.js";const W={card:"M3 5h18v14H3zM3 10h18m-14 5h3",cart:"M2 4h3l3 11h11l2-8H6m3 13h.01m9 0h.01",calendar:"M4 6h16v15H4zM4 11h16M8 3v6m8-6v6",activity:"M2 12h5l3-8 4 16 3-8h5",tag:"M3 3h8l10 10-8 8L3 11zM7 7h.01",pin:"M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 0 1 16 0ZM12 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z",mail:"M3 5h18v14H3zM3 6l9 7 9-7",phone:"m5 3 4 1 1 5-3 2a14 14 0 0 0 6 6l2-3 5 1 1 4c0 1-1 2-2 2A17 17 0 0 1 3 5c0-1 1-2 2-2Z",chevron:"m6 9 6 6 6-6"},X={components:{OrderIcon:Q},props:["name"],setup:()=>({detailIconPaths:W}),template:`<svg v-if="detailIconPaths[name]" viewBox="0 0 24 24" aria-hidden="true"><path :d="detailIconPaths[name]"/></svg>
        <OrderIcon v-else :name="name"/>`},Y={pending:"check",approved:"eye",processing:"settings",shipped:"truck",delivered:"check",rejected:"reject",cancelled:"reject",on_hold:"clock",backorder:"clock"},ee={components:{OrderAmount:G,OrderIcon:X,OrderItems:K},props:["config"],setup({config:c}){const{labels:u,workspace:p,details:t,locale:b,urls:f,csrf:x,canUpdate:g,buyer:N}=c,a=d(null),v=d(""),r=d(!1),i=d(!1),m=d(""),y=d(""),n=d(""),D=new Intl.NumberFormat(b),M=new Intl.NumberFormat(b,{minimumFractionDigits:2,maximumFractionDigits:2}),E=new Intl.DateTimeFormat(b,{dateStyle:"medium",timeStyle:"short",timeZone:c.timezone}),B=new Intl.DateTimeFormat(b,{day:"numeric",month:"short",hour:"2-digit",minute:"2-digit",timeZone:c.timezone}),S=e=>B.format(new Date(e)),T=e=>D.format(e),P=e=>e?E.format(new Date(e)):"—",k=e=>p.statuses[e]??e,z={format:e=>M.format(e/100),symbol:c.currency,label:c.currencyLabel},F=e=>e==="pending"?u.placed:k(e),A=o(()=>a.value?[{status:"pending",at:a.value.created_at,state:a.value.status==="pending"?"current":"completed"},...a.value.timeline]:[]),C=o(()=>a.value?[{key:"created",status:"pending",at:a.value.created_at},...(a.value.history??[]).map(e=>({key:"event-"+e.id,...e,status:e.to}))]:[]),H=e=>e.by?e.by+" · "+t.admin_role:t.admin_role,l=o(()=>a.value?.origin??{source:"buyer"}),Z=o(()=>{const e=l.value.source,s=a.value?.number??"";return e==="admin_import"?(l.value.file?t.imported_file_description.replace(":file",l.value.file):t.imported_description).replace(":number",s):e==="admin_manual"?t.manual_description.replace(":number",s):t.created_description.replace(":number",s)}),j=o(()=>l.value.source!=="buyer"?l.value.by?l.value.by+" · "+t.admin_role:t.admin_role:a.value?.buyer),q=o(()=>a.value?.timeline.find(e=>e.status==="shipped")?.at),L=o(()=>a.value?.timeline.find(e=>e.status==="delivered")?.at),U=[{icon:"card",title:u.payment_method,value:t.unavailable},{icon:"coins",title:t.payment_status,value:t.unavailable},{icon:"truck",title:t.delivery_method,value:t.unavailable},{icon:"calendar",title:t.expected_delivery,value:"—"}];async function h(){const e=await _(f.show);a.value={...e,items:e.items.map(s=>({...s,unitPrice:s.price}))},i.value=!1,v.value=""}async function I(){if(!r.value){r.value=!0,m.value="",y.value="",n.value="";try{await h()}catch{m.value=u.failed}finally{r.value=!1}}}async function J(){if(!(r.value||i.value||!g||!a.value.next_statuses.includes(v.value))){r.value=!0,y.value="",m.value="",n.value="";try{await _(f.update,{method:"PATCH",csrfToken:x,body:{status:v.value}}),i.value=!0,await h(),n.value=p.updated}catch(e){if(y.value=i.value?t.refresh_failed:Object.values(e.errors??{}).flat()[0]??t.update_failed,e.status===422){i.value=!0;try{await h()}catch{m.value=u.failed}}}finally{r.value=!1}}}async function $(){try{if(navigator.clipboard)await navigator.clipboard.writeText(a.value.number);else{const e=document.createElement("textarea"),s=document.activeElement;e.value=a.value.number,e.style.position="fixed",e.style.opacity="0",document.body.append(e),e.select();try{if(!document.execCommand("copy"))throw new Error}finally{e.remove(),s?.focus()}}n.value=p.copied}catch{n.value=t.copy_failed}}return R(I),{labels:u,workspace:p,details:t,urls:f,buyer:N,summaries:U,canUpdate:g,order:a,status:v,busy:r,stale:i,loadError:m,actionError:y,notice:n,formatNumber:T,formatDate:P,formatShortDate:S,amountProps:z,stageName:F,statusName:k,stageIcons:Y,progress:A,activity:C,createdText:Z,createdBy:j,changedBy:H,shipment:q,delivery:L,refresh:I,updateStatus:J,copyNumber:$}},template:`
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
                                        <strong>{{ step.key === 'created' ? details.created : statusName(step.status) }}</strong>
                                        <p v-if="step.key === 'created'">{{ createdText }}</p>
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
    `},O=document.getElementById("admin-order-details"),w=document.getElementById("admin-order-details-config");O&&w&&V(ee,{config:JSON.parse(w.textContent)}).mount(O);
