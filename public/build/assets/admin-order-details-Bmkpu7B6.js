import"./vue.esm-bundler-tQXDEWSY.js";import{r as O}from"./api-CVzQe9es.js";import{O as L}from"./OrderAmount-B5ljwQJN.js";import{O as U}from"./buyer-order-details-B6WqeJ-E.js";import{O as J}from"./OrderIcon-D5NFyBJY.js";import{d as $,b,a as r,c as G}from"./runtime-dom.esm-bundler-CR9juz1X.js";const K={card:"M3 5h18v14H3zM3 10h18m-14 5h3",cart:"M2 4h3l3 11h11l2-8H6m3 13h.01m9 0h.01",calendar:"M4 6h16v15H4zM4 11h16M8 3v6m8-6v6",activity:"M2 12h5l3-8 4 16 3-8h5",tag:"M3 3h8l10 10-8 8L3 11zM7 7h.01",pin:"M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 0 1 16 0ZM12 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z",mail:"M3 5h18v14H3zM3 6l9 7 9-7",phone:"m5 3 4 1 1 5-3 2a14 14 0 0 0 6 6l2-3 5 1 1 4c0 1-1 2-2 2A17 17 0 0 1 3 5c0-1 1-2 2-2Z",chevron:"m6 9 6 6 6-6"},Q={components:{OrderIcon:J},props:["name"],setup:()=>({detailIconPaths:K}),template:`<svg v-if="detailIconPaths[name]" viewBox="0 0 24 24" aria-hidden="true"><path :d="detailIconPaths[name]"/></svg>
        <OrderIcon v-else :name="name"/>`},R={pending:"check",approved:"eye",processing:"settings",shipped:"truck",delivered:"check",rejected:"reject",cancelled:"reject",on_hold:"clock",backorder:"clock"},V={components:{OrderAmount:L,OrderIcon:Q,OrderItems:U},props:["config"],setup({config:v}){const{labels:n,workspace:c,details:a,locale:u,urls:y,csrf:x,canUpdate:h,buyer:D}=v,t=r(null),m=r(""),s=r(!1),o=r(!1),l=r(""),p=r(""),d=r(""),N=new Intl.NumberFormat(u),M=new Intl.NumberFormat(u,{minimumFractionDigits:2,maximumFractionDigits:2}),E=new Intl.DateTimeFormat(u,{dateStyle:"medium",timeStyle:"short"}),S=new Intl.DateTimeFormat(u,{day:"numeric",month:"short",hour:"2-digit",minute:"2-digit"}),P=e=>S.format(new Date(e)),F=e=>N.format(e),T=e=>e?E.format(new Date(e)):"—",g=e=>c.statuses[e]??e,A={format:e=>M.format(e/100),symbol:v.currency,label:v.currencyLabel},C=e=>e==="pending"?n.placed:g(e),I=b(()=>t.value?[{status:"pending",at:t.value.created_at,state:t.value.status==="pending"?"current":"completed"},...t.value.timeline]:[]),H=b(()=>I.value.filter(e=>e.at).sort((e,i)=>new Date(e.at)-new Date(i.at))),j=b(()=>t.value?.timeline.find(e=>e.status==="shipped")?.at),z=b(()=>t.value?.timeline.find(e=>e.status==="delivered")?.at),B=[{icon:"card",title:n.payment_method,value:a.unavailable},{icon:"coins",title:a.payment_status,value:a.unavailable},{icon:"truck",title:a.delivery_method,value:a.unavailable},{icon:"calendar",title:a.expected_delivery,value:"—"}];async function f(){const e=await O(y.show);t.value={...e,items:e.items.map(i=>({...i,unitPrice:i.price}))},o.value=!1,m.value=""}async function k(){if(!s.value){s.value=!0,l.value="",p.value="",d.value="";try{await f()}catch{l.value=n.failed}finally{s.value=!1}}}async function Z(){if(!(s.value||o.value||!h||!t.value.next_statuses.includes(m.value))){s.value=!0,p.value="",l.value="",d.value="";try{await O(y.update,{method:"PATCH",csrfToken:x,body:{status:m.value}}),o.value=!0,await f(),d.value=c.updated}catch(e){if(p.value=o.value?a.refresh_failed:Object.values(e.errors??{}).flat()[0]??a.update_failed,e.status===422){o.value=!0;try{await f()}catch{l.value=n.failed}}}finally{s.value=!1}}}async function q(){try{if(navigator.clipboard)await navigator.clipboard.writeText(t.value.number);else{const e=document.createElement("textarea"),i=document.activeElement;e.value=t.value.number,e.style.position="fixed",e.style.opacity="0",document.body.append(e),e.select();try{if(!document.execCommand("copy"))throw new Error}finally{e.remove(),i?.focus()}}d.value=c.copied}catch{d.value=a.copy_failed}}return $(k),{labels:n,workspace:c,details:a,urls:y,buyer:D,summaries:B,canUpdate:h,order:t,status:m,busy:s,stale:o,loadError:l,actionError:p,notice:d,formatNumber:F,formatDate:T,formatShortDate:P,amountProps:A,stageName:C,statusName:g,stageIcons:R,progress:I,activity:H,shipment:j,delivery:z,refresh:k,updateStatus:Z,copyNumber:q}},template:`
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
                                <li v-for="step in activity" :key="step.status">
                                    <span class="aod-activity-dot" aria-hidden="true"></span>
                                    <div>
                                        <strong>{{ step.status === 'pending' ? details.created : statusName(step.status) }}</strong>
                                        <p v-if="step.status === 'pending'">{{ details.created_description.replace(':number', order.number) }}</p>
                                        <p v-else>{{ details.status_description.replace(':status', statusName(step.status)) }}</p>
                                    </div>
                                    <div class="aod-activity-meta">
                                        <time :datetime="step.at">{{ formatDate(step.at) }}</time>
                                        <bdi v-if="step.status === 'pending' && order.buyer">{{ order.buyer }}</bdi>
                                    </div>
                                </li>
                            </ol>
                        </section>
                    </div>
                </div>
            </template>
        </article>
    `},w=document.getElementById("admin-order-details"),_=document.getElementById("admin-order-details-config");w&&_&&G(V,{config:JSON.parse(_.textContent)}).mount(w);
