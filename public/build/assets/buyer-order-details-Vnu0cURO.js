import"./vue.esm-bundler-tQXDEWSY.js";import{O as y}from"./OrderIcon-D5NFyBJY.js";import{O as g}from"./buyer-order-details-B6WqeJ-E.js";import{O as k}from"./OrderAmount-B5ljwQJN.js";import{a as n,c as _}from"./runtime-dom.esm-bundler-CR9juz1X.js";const w={placed:"document",pending:"clock",approved:"check",shipped:"truck",delivered:"box",cancelled:"reject",rejected:"reject",revised:"refresh"},O={props:{config:{type:Object,required:!0}},components:{OrderIcon:y,OrderItems:g,OrderAmount:k},setup({config:e}){const{labels:d,order:t,statuses:s}=e,a=n(null),l=n(null),b=new Intl.NumberFormat(e.locale),p=new Intl.NumberFormat(e.locale,{minimumFractionDigits:2,maximumFractionDigits:2}),u={symbol:e.currency,label:d.currency,format:r=>p.format(r/100)},m=d.product_count,i=r=>s[r]??d.unknown_status,v=r=>d[r]??i(r);function h(){l.value.open=!1,window.print()}function f(r){r.target===a.value&&a.value.close()}return{order:t,labels:d,track:a,actions:l,amountProps:u,productCount:m,formatNumber:b.format,statusLabel:i,stageLabel:v,stageIcons:w,printOrder:h,closeTrackingBackdrop:f}},template:`
        <article class="buyer-order-detail">
            <header class="bod-heading">
                <div class="bod-heading-copy">
                    <a class="text-link bod-back" :href="config.allOrdersUrl"><span aria-hidden="true">←</span>{{ labels.all_orders }}</a>
                    <div class="bod-title">
                        <h1><bdi>{{ order.number }}</bdi></h1>
                        <span class="bod-status" :class="'status-' + order.status"><i aria-hidden="true"></i>{{ statusLabel(order.status) }}</span>
                    </div>
                    <ul class="bod-meta">
                        <li><order-icon name="user" /><span>{{ labels.buyer }} <bdi>{{ order.buyer || labels.unknown_buyer }}</bdi></span></li>
                        <li v-if="order.placed"><order-icon name="clock" /><time :datetime="order.placed.iso">{{ order.placed.label }}</time></li>
                        <li><order-icon name="box" />{{ productCount }}</li>
                        <li><order-icon name="building" /><span>{{ labels.department }} <bdi>{{ order.department }}</bdi></span></li>
                    </ul>
                </div>
                <div class="bod-actions">
                    <button v-if="order.canTrack" type="button" class="btn btn-light" aria-haspopup="dialog" @click="track.showModal()">
                        <order-icon name="truck" />{{ labels.track_order }}
                    </button>
                    <details ref="actions" class="bod-more" @keydown.esc.stop="actions.open = false">
                        <summary class="btn btn-light"><span aria-hidden="true">⋯</span>{{ labels.more }}</summary>
                        <button class="btn btn-light" type="button" @click="printOrder"><order-icon name="print" />{{ labels.print }}</button>
                    </details>
                </div>
            </header>

            <div class="bod-layout">
                <div class="bod-primary">
                    <section class="bod-progress" :aria-label="labels.progress">
                        <ol :style="{ '--stage-count': order.timeline.length }">
                            <li v-for="stage in order.timeline" :key="stage.status"
                                :class="['stage-' + stage.state, 'stage-' + stage.status]" :aria-current="stage.state === 'current' ? 'step' : undefined">
                                <span class="bod-stage-icon"><order-icon :name="stageIcons[stage.status]" /></span>
                                <strong>{{ stageLabel(stage.status) }}</strong>
                                <span class="sr-only">{{ labels['milestone_' + stage.state] }}</span>
                                <time v-if="stage.date" :datetime="stage.date.iso">{{ stage.date.shortLabel }}</time>
                            </li>
                        </ol>
                    </section>
                    <order-items :order="order" :labels="labels" :amount-props="amountProps" :format-number="formatNumber" :product-count="productCount" />
                </div>

                <div class="bod-sidebar">
                    <section class="panel bod-panel" aria-labelledby="bod-summary-title">
                        <header><h2 id="bod-summary-title"><order-icon name="document" />{{ labels.summary }}</h2></header>
                        <dl class="bod-fields">
                            <div><dt>{{ labels.number }}</dt><dd><bdi>{{ order.number }}</bdi></dd></div>
                            <div><dt>{{ labels.status }}</dt><dd><span class="bod-status" :class="'status-' + order.status"><i aria-hidden="true"></i>{{ statusLabel(order.status) }}</span></dd></div>
                            <div><dt>{{ labels.payment }}</dt><dd>{{ labels.unrecorded }}</dd></div>
                            <div><dt>{{ labels.payment_method }}</dt><dd>{{ labels.unrecorded }}</dd></div>
                            <div v-if="order.placed"><dt>{{ labels.date }}</dt><dd><time :datetime="order.placed.iso">{{ order.placed.label }}</time></dd></div>
                            <div class="bod-summary-total"><dt>{{ labels.grand_total }}</dt><dd><order-amount :amount="order.total" v-bind="amountProps" /></dd></div>
                        </dl>
                    </section>
                    <section class="panel bod-panel" aria-labelledby="bod-delivery-title">
                        <header><h2 id="bod-delivery-title"><order-icon name="truck" />{{ labels.delivery }}</h2></header>
                        <dl class="bod-fields">
                            <div><dt>{{ labels.department }}</dt><dd><bdi>{{ order.department }}</bdi></dd></div>
                            <div><dt>{{ labels.address }}</dt><dd class="bod-preserve" dir="auto">{{ order.address }}</dd></div>
                            <div v-if="order.priority"><dt>{{ labels.priority }}</dt><dd>{{ order.priority }}</dd></div>
                            <div v-if="order.requiredBy"><dt>{{ labels.required_by }}</dt><dd>{{ order.requiredBy }}</dd></div>
                            <div v-if="order.shipped"><dt>{{ labels.shipped_on }}</dt><dd><time :datetime="order.shipped.iso">{{ order.shipped.label }}</time></dd></div>
                            <div v-if="order.delivered"><dt>{{ labels.delivered_on }}</dt><dd><time :datetime="order.delivered.iso">{{ order.delivered.label }}</time></dd></div>
                        </dl>
                    </section>
                    <section class="panel bod-panel" aria-labelledby="bod-approval-title">
                        <header><h2 id="bod-approval-title"><order-icon name="check" />{{ labels.approval }}</h2></header>
                        <dl class="bod-fields">
                            <div><dt>{{ labels.approval_status }}</dt><dd><span class="bod-status" :class="'status-' + order.approval.status">
                                <i aria-hidden="true"></i>{{ statusLabel(order.approval.status) }}</span></dd></div>
                            <div v-if="order.approval.reviewer"><dt>{{ labels.reviewer }}</dt><dd><bdi>{{ order.approval.reviewer }}</bdi></dd></div>
                            <div v-if="order.approval.date"><dt>{{ labels.reviewed_on }}</dt><dd><time :datetime="order.approval.date.iso">{{ order.approval.date.label }}</time></dd></div>
                        </dl>
                        <div v-if="config.review" class="bod-review">
                            <p>{{ labels.pending_review }}</p>
                            <div>
                                <form v-for="status in ['approved', 'rejected']" :key="status" method="post" :action="config.review.url"
                                    :data-confirm="status === 'rejected' ? labels.confirm_reject : null">
                                    <input type="hidden" name="_token" :value="config.review.token">
                                    <input type="hidden" name="_method" value="PATCH">
                                    <input type="hidden" name="status" :value="status">
                                    <button type="submit" class="btn btn-small" :class="status === 'approved' ? 'btn-primary' : 'btn-danger'">
                                        {{ status === 'approved' ? labels.approve : labels.reject }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </section>
                    <section class="panel bod-panel bod-notes" aria-labelledby="bod-notes-title">
                        <header><h2 id="bod-notes-title"><order-icon name="document" />{{ labels.notes }}</h2></header>
                        <p class="bod-preserve" dir="auto">{{ order.notes || labels.no_notes }}</p>
                    </section>
                </div>
            </div>

            <dialog v-if="order.canTrack" ref="track" class="bod-track-dialog" :aria-label="labels.track_order" @click="closeTrackingBackdrop">
                <section>
                    <header><h2><order-icon name="truck" />{{ labels.track_order }}</h2>
                        <button class="icon-button" type="button" :aria-label="labels.close" @click="track.close()"><order-icon name="close" /></button>
                    </header>
                    <dl class="bod-fields">
                        <div><dt>{{ labels.number }}</dt><dd><bdi>{{ order.number }}</bdi></dd></div>
                        <div><dt>{{ labels.status }}</dt><dd><span class="bod-status" :class="'status-' + order.status"><i aria-hidden="true"></i>{{ statusLabel(order.status) }}</span></dd></div>
                        <div v-if="order.shipped"><dt>{{ labels.shipped_on }}</dt><dd><time :datetime="order.shipped.iso">{{ order.shipped.label }}</time></dd></div>
                        <div v-if="order.delivered"><dt>{{ labels.delivered_on }}</dt><dd><time :datetime="order.delivered.iso">{{ order.delivered.label }}</time></dd></div>
                        <div><dt>{{ labels.address }}</dt><dd class="bod-preserve" dir="auto">{{ order.address }}</dd></div>
                    </dl>
                    <p>{{ labels.shipment_note }}</p>
                </section>
            </dialog>
        </article>
    `},o=document.getElementById("buyer-order-details"),c=document.getElementById("buyer-order-details-config");if(o&&c){const e=JSON.parse(c.textContent),d=t=>{console.error(t);const s=document.createElement("p");s.className="alert alert-error",s.setAttribute("role","alert"),s.textContent=e.labels.failed;const a=document.createElement("a");a.href=window.location.href,a.className="btn btn-light",a.textContent=e.labels.retry,o.replaceChildren(s,a)};try{const t=_(O,{config:e});t.config.errorHandler=d,t.mount(o)}catch(t){d(t)}}
