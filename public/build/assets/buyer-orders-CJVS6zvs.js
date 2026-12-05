import"./vue.esm-bundler-tQXDEWSY.js";import{F as Y}from"./FilterDrawer-HI-m9mgc.js";import{O as A}from"./OrderIcon-D5NFyBJY.js";import{a as b,d as ee,f as ae,n as te,b as d,c as re}from"./runtime-dom.esm-bundler-CR9juz1X.js";const se=[{key:"number",sort:!0},{key:"buyer",sort:!0},{key:"department",sort:!0},{key:"date",sort:!0},{key:"amount",sort:!0},{key:"payment"},{key:"status",sort:!0},{key:"actions"}],le={components:{OrderIcon:A},props:["orders","config","filters","loading","filtered","money","statusLabel"],emits:["sort","view","clear"],setup({config:l}){const a=new Intl.DateTimeFormat(l.locale,{day:"2-digit",month:"short",year:"numeric",timeZone:"UTC",calendar:"gregory"});function i(o){return(o?.trim().split(/\s+/).slice(0,2)??[]).map(m=>Array.from(m)[0]).join("").toLocaleUpperCase()}return{columns:se,date:a,initials:i,labels:l.labels}},template:`
        <div class="buyer-orders-table-wrap" :aria-busy="loading">
            <div class="buyer-orders-mobile-sort">
                <label>{{ labels.sort_by }}
                    <select :value="filters.sort" @change="$emit('sort', $event.target.value)">
                        <option v-for="column in columns.filter(column => column.sort)" :key="column.key" :value="column.key">
                            {{ labels[column.key] }}
                        </option>
                    </select>
                </label>
                <button class="btn btn-light" type="button" :aria-label="filters.direction === 'asc' ? labels.descending : labels.ascending"
                    @click="$emit('sort', filters.sort)">{{ filters.direction === 'asc' ? '↑' : '↓' }}</button>
            </div>
            <table class="buyer-orders-table" role="table">
                <caption class="sr-only">{{ labels.title }}</caption>
                <thead role="rowgroup">
                    <tr role="row">
                        <th v-for="column in columns" :key="column.key" scope="col" role="columnheader"
                            :aria-sort="filters.sort === column.key ? (filters.direction === 'asc' ? 'ascending' : 'descending') : undefined">
                            <button v-if="column.sort" type="button" @click="$emit('sort', column.key)">
                                {{ labels[column.key] }}
                                <span aria-hidden="true">{{ filters.sort === column.key ? (filters.direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                            </button>
                            <template v-else>{{ labels[column.key] }}</template>
                            <span v-if="column.sort" class="buyer-orders-mobile-label">{{ labels[column.key] }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody v-if="loading" aria-hidden="true">
                    <tr v-for="row in 5" :key="row"><td v-for="column in columns" :key="column.key"><span class="buyer-orders-skeleton"></span></td></tr>
                </tbody>
                <tbody v-else-if="orders.length" role="rowgroup">
                    <tr v-for="order in orders" :key="order.id" role="row">
                        <td role="cell"><a :href="order.details_url" class="buyer-orders-order-number"><bdi>{{ order.number }}</bdi></a></td>
                        <td role="cell">
                            <span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.buyer }}</span>
                            <span class="buyer-orders-person">
                                <span class="avatar avatar-tiny" aria-hidden="true">{{ initials(order.buyer) }}</span>
                                <bdi>{{ order.buyer || labels.unknown_buyer }}</bdi>
                            </span>
                        </td>
                        <td role="cell"><span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.department }}</span><span class="buyer-orders-department"><order-icon name="building" /> <bdi>{{ order.department || '—' }}</bdi></span></td>
                        <td role="cell"><span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.date }}</span><time :datetime="order.date">{{ date.format(new Date(order.date + 'T00:00:00Z')) }}</time></td>
                        <td role="cell">
                            <span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.amount }}</span>
                            <strong class="mawrid-riyal-amount" dir="ltr">
                                <img class="mawrid-riyal-symbol" :src="config.currency" :alt="labels.currency">
                                <bdi>{{ money(order.amount) }}</bdi>
                            </strong>
                        </td>
                        <td role="cell"><span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.payment }}</span><span class="buyer-orders-badge status-unrecorded">{{ labels.unrecorded }}</span></td>
                        <td role="cell"><span class="buyer-orders-mobile-label" aria-hidden="true">{{ labels.status }}</span><span class="buyer-orders-badge" :class="'status-' + order.status">{{ statusLabel(order.status) }}</span></td>
                        <td role="cell">
                            <div class="buyer-orders-row-actions">
                                <button type="button" class="icon-button" aria-haspopup="dialog" :title="labels.view"
                                    :aria-label="labels.view + ' ' + order.number" @click="$emit('view', order)">
                                    <order-icon name="eye" />
                                </button>
                                <button v-if="order.status === 'shipped' || order.status === 'delivered'" type="button"
                                    class="icon-button" aria-haspopup="dialog" :title="labels.track" :aria-label="labels.track + ' ' + order.number"
                                    @click="$emit('view', order, true)">
                                    <order-icon name="truck" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <div v-if="!loading && !orders.length" class="buyer-orders-empty">
                <span><order-icon :name="filtered ? 'search' : 'document'" /></span>
                <h2>{{ filtered ? labels.no_matches : labels.no_orders }}</h2>
                <p>{{ filtered ? labels.no_matches_help : labels.no_orders_help }}</p>
                <button v-if="filtered" class="btn btn-light" type="button" @click="$emit('clear')">{{ labels.clear }}</button>
                <a v-else-if="config.newOrderUrl" class="btn btn-light" :href="config.newOrderUrl">{{ labels.new_order }}</a>
            </div>
        </div>
    `},x=["q","from","to","department","payment","status"],O=["department","payment","status"],oe={components:{BuyerOrderTable:le,FilterDrawer:Y,OrderIcon:A},props:{config:{type:Object,required:!0}},setup({config:l}){const a=l.labels,i=b(l.initial),o=b({...i.value.filters}),m=b({}),k=b(!1),f=b(""),D=b(null),w=b(null);let g,U,E;const h=new Intl.NumberFormat(l.locale),q=new Intl.NumberFormat(l.locale,{minimumFractionDigits:2,maximumFractionDigits:2}),B=e=>q.format(e/100),n=d(()=>i.value.filters),y=d(()=>i.value.pagination),v=e=>a.statuses[e]??a.unknown_status,L=d(()=>{const e={count:0,amount:0},t=i.value.summary,r=t.rejected??e,s=t.cancelled??e;return{...t,closed:{count:r.count+s.count,amount:r.amount+s.amount}}}),I=e=>L.value[e||"all"]?.count??0,z=[{id:"all",label:a.total_orders,icon:"box",status:""},{id:"pending",label:a.pending_approval,icon:"clock",status:"pending"},{id:"approved",label:v("approved"),icon:"check",status:"approved"},{id:"shipped",label:v("shipped"),icon:"truck",status:"shipped"},{id:"delivered",label:v("delivered"),icon:"check",status:"delivered"},{id:"closed",label:a.closed,icon:"reject",status:"closed"},{id:"value",label:a.total_value,icon:"coins",status:""}],N=[{status:"",label:a.all},{status:"pending",label:a.waiting},...l.statuses.filter(e=>e!=="pending").map(e=>({status:e,label:v(e)}))],T=d(()=>O.filter(e=>n.value[e]).length),S=d(()=>x.some(e=>n.value[e])),H=d(()=>x.some(e=>o.value[e])),M=d(()=>[["department",n.value.department],["payment",n.value.payment&&a.unrecorded],["status",n.value.status==="closed"&&a.closed]].filter(([,e])=>e)),P=d(()=>a.range.replace("{from}",h.format(y.value.from??0)).replace("{to}",h.format(y.value.to??0)).replace("{total}",h.format(y.value.total)));function _(e,t,r){const s=new URL(l.url);return Object.entries({...e,page:t,per_page:r}).forEach(([u,c])=>{c!==""&&c!=null&&s.searchParams.set(u,c)}),s}const Z=d(()=>{const e=_(n.value);return e.searchParams.set("export","csv"),e.href});async function F(e,t=!0){g?.abort();const r=new AbortController;g=r,k.value=!0,f.value="";try{const s=await fetch(e,{headers:{Accept:"application/json"},signal:r.signal});if(s.status===422){const c=await s.json();f.value=c.message||a.invalid_filters;return}if(!s.ok||!s.headers.get("content-type")?.includes("application/json"))throw new Error("Unexpected order listing response");const u=await s.json();if(r.signal.aborted)return;if(i.value=u,o.value={...u.filters},t){const c=_(u.filters,u.pagination.page,u.pagination.per_page);c.href!==window.location.href&&history.pushState(null,"",c)}}catch(s){s.name!=="AbortError"&&(f.value=a.failed,U=e,E=t)}finally{g===r&&(k.value=!1)}}function J(){F(U,E)}function p(e={},t=1,r=y.value.per_page){F(_({...n.value,...e},t,r))}function R(){const{q:e,from:t,to:r}=o.value;p({q:e.trim(),from:t,to:r})}function G(){p(Object.fromEntries(x.map(e=>[e,""])))}function K(){m.value=Object.fromEntries(O.map(e=>[e,n.value[e]]))}function Q(){m.value=Object.fromEntries(O.map(e=>[e,""]))}function V(e){p({sort:e,direction:n.value.sort===e&&n.value.direction==="asc"?"desc":"asc"})}function W(e){e.id==="value"?p({status:"",sort:"amount",direction:"desc"}):p({status:e.status})}async function X(e,t=!1){D.value={order:e,shipment:t},await te(),w.value.open||w.value.showModal()}const C=()=>F(window.location.href,!1);return ee(()=>window.addEventListener("popstate",C)),ae(()=>{window.removeEventListener("popstate",C),g?.abort()}),{labels:a,payload:i,draft:o,advanced:m,pending:k,error:f,detail:D,detailsDialog:w,number:h,money:B,active:n,pagination:y,summaries:L,totalFor:I,statusLabel:v,cards:z,tabs:N,advancedCount:T,hasFilters:S,hasDraft:H,chips:M,range:P,exportUrl:Z,change:p,search:R,clear:G,openFilters:K,resetAdvanced:Q,sortBy:V,useCard:W,showDetails:X,retry:J}},template:`
        <div class="buyer-orders">
            <header class="buyer-orders-heading">
                <div class="buyer-orders-title">
                    <span class="buyer-orders-title-icon"><order-icon name="box" /></span>
                    <div><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
                </div>
                <div class="buyer-orders-header-actions">
                    <a class="btn btn-light buyer-orders-export" :href="exportUrl" download>
                        <order-icon name="download" />{{ labels.export }}
                    </a>
                    <a v-if="config.newOrderUrl" class="btn btn-primary" :href="config.newOrderUrl">
                        <span class="buyer-orders-plus" aria-hidden="true">+</span>{{ labels.new_order }}
                    </a>
                </div>
            </header>

            <section class="buyer-orders-stats" :aria-label="labels.summary">
                <button v-for="card in cards" :key="card.id" type="button" class="buyer-orders-stat"
                    :class="'is-' + card.id" @click="useCard(card)">
                    <span class="buyer-orders-stat-icon"><order-icon :name="card.icon" /></span>
                    <span class="buyer-orders-stat-content">
                        <span class="buyer-orders-stat-label">{{ card.label }}</span>
                        <strong v-if="card.id !== 'value'" class="buyer-orders-stat-count">{{ number.format(totalFor(card.status)) }}</strong>
                        <span class="mawrid-riyal-amount" :class="{ 'buyer-orders-stat-count': card.id === 'value' }" dir="ltr">
                            <img class="mawrid-riyal-symbol" :src="config.currency" :alt="labels.currency">
                            <bdi>{{ money(summaries[card.status || 'all']?.amount ?? 0) }}</bdi>
                        </span>
                    </span>
                </button>
            </section>

            <section class="buyer-orders-panel panel" :aria-label="labels.title">
                <nav class="buyer-orders-tabs" :aria-label="labels.status_filters">
                    <button v-for="tab in tabs" :key="tab.status" type="button" :aria-pressed="active.status === tab.status"
                        @click="change({ status: tab.status })">
                        <order-icon v-if="tab.status === 'pending'" name="clock" />
                        {{ tab.label }} <span>{{ number.format(totalFor(tab.status)) }}</span>
                    </button>
                </nav>

                <div class="buyer-orders-toolbar">
                    <form class="buyer-orders-search-form" @submit.prevent="search">
                        <label class="buyer-orders-search">
                            <span class="sr-only">{{ labels.search }}</span>
                            <order-icon name="search" />
                            <input v-model="draft.q" type="search" maxlength="100" :placeholder="labels.search">
                        </label>
                        <label class="buyer-orders-date">{{ labels.from }}
                            <input v-model="draft.from" type="date" :max="draft.to || undefined">
                        </label>
                        <label class="buyer-orders-date">{{ labels.to }}
                            <input v-model="draft.to" type="date" :min="draft.from || undefined">
                        </label>
                        <button class="btn btn-light buyer-orders-search-button" type="submit">{{ labels.search_button }}</button>
                    </form>
                    <filter-drawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply"
                        :reset-label="labels.reset" :active-count="advancedCount"
                        @open="openFilters" @apply="change(advanced)" @reset="resetAdvanced">
                        <label>{{ labels.department }}
                            <select v-model="advanced.department">
                                <option value="">{{ labels.all_departments }}</option>
                                <option v-for="department in config.departments" :key="department" :value="department">{{ department }}</option>
                            </select>
                        </label>
                        <label>{{ labels.status }}
                            <select v-model="advanced.status">
                                <option value="">{{ labels.all_statuses }}</option>
                                <option v-for="status in config.statuses" :key="status" :value="status">{{ statusLabel(status) }}</option>
                                <option value="closed">{{ labels.closed }}</option>
                            </select>
                        </label>
                        <label>{{ labels.payment }}
                            <select v-model="advanced.payment">
                                <option value="">{{ labels.all_statuses }}</option>
                                <option value="unrecorded">{{ labels.unrecorded }}</option>
                            </select>
                        </label>
                    </filter-drawer>
                </div>
                <div v-if="hasFilters || hasDraft" class="buyer-orders-chips">
                    <button v-for="[field, label] in chips" :key="field" class="buyer-orders-chip" type="button"
                        @click="change({ [field]: '' })">
                        {{ label }} <order-icon name="close" />
                    </button>
                    <button type="button" class="text-link" @click="clear">{{ labels.clear }}</button>
                </div>

                <div v-if="error" class="buyer-orders-error alert alert-error" role="alert">
                    {{ error }} <button v-if="error === labels.failed" type="button" class="text-link" @click="retry">{{ labels.retry }}</button>
                </div>
                <div class="sr-only" role="status">{{ pending ? labels.loading : range }}</div>
                <buyer-order-table :orders="payload.orders" :config="config" :filters="active" :loading="pending"
                    :filtered="hasFilters" :money="money" :status-label="statusLabel"
                    @sort="sortBy" @view="showDetails" @clear="clear" />

                <footer class="buyer-orders-footer">
                    <span>{{ range }}</span>
                    <div>
                        <label>{{ labels.per_page }}
                            <select :value="pagination.per_page" @change="change({}, 1, Number($event.target.value))">
                                <option v-for="size in config.pageSizes" :key="size" :value="size">{{ number.format(size) }}</option>
                            </select>
                        </label>
                        <nav :aria-label="labels.pagination">
                            <button type="button" class="btn btn-light" :aria-label="labels.previous"
                                :disabled="pagination.page <= 1 || pending" @click="change({}, pagination.page - 1)">
                                <span aria-hidden="true">‹</span>
                            </button>
                            <span class="buyer-orders-current-page" aria-current="page">{{ number.format(pagination.page) }}</span>
                            <button type="button" class="btn btn-light" :aria-label="labels.next"
                                :disabled="pagination.page >= pagination.last_page || pending" @click="change({}, pagination.page + 1)">
                                <span aria-hidden="true">›</span>
                            </button>
                        </nav>
                    </div>
                </footer>
            </section>

            <dialog ref="detailsDialog" class="buyer-orders-details" :aria-label="detail?.shipment ? labels.track : labels.details"
                @click.self="$event.target.close()">
                <article v-if="detail">
                    <header>
                        <h2><order-icon :name="detail.shipment ? 'truck' : 'document'" /> {{ detail.shipment ? labels.track : labels.details }}</h2>
                        <button type="button" class="icon-button" :aria-label="labels.close" @click="detailsDialog.close()"><order-icon name="close" /></button>
                    </header>
                    <div class="buyer-orders-detail-identity">
                        <bdi>{{ detail.order.number }}</bdi>
                        <span class="buyer-orders-badge" :class="'status-' + detail.order.status">{{ statusLabel(detail.order.status) }}</span>
                    </div>
                    <div v-if="detail.shipment" class="buyer-orders-shipment">
                        <h3>{{ labels.shipment_status }}</h3>
                        <strong>{{ statusLabel(detail.order.status) }}</strong>
                        <p>{{ labels.shipment_note }}</p>
                    </div>
                    <dl v-else class="buyer-orders-detail-fields">
                        <div><dt>{{ labels.buyer }}</dt><dd><bdi>{{ detail.order.buyer || labels.unknown_buyer }}</bdi></dd></div>
                        <div><dt>{{ labels.department }}</dt><dd><bdi>{{ detail.order.department }}</bdi></dd></div>
                        <div><dt>{{ labels.amount }}</dt><dd dir="ltr" class="mawrid-riyal-amount"><img class="mawrid-riyal-symbol"
                            :src="config.currency" :alt="labels.currency"><bdi>{{ money(detail.order.amount) }}</bdi></dd></div>
                        <div><dt>{{ labels.payment }}</dt><dd>{{ labels.unrecorded }}</dd></div>
                    </dl>
                    <footer><a class="btn btn-primary" :href="detail.order.details_url">{{ labels.view }}</a></footer>
                </article>
            </dialog>
        </div>
    `},j=document.getElementById("buyer-orders"),$=document.getElementById("buyer-orders-config");if(j&&$){const l=JSON.parse($.textContent),a=re(oe,{config:l});a.config.errorHandler=i=>{console.error(i);const o=document.createElement("p");o.className="alert alert-error",o.setAttribute("role","alert"),o.textContent=l.labels.failed,j.replaceChildren(o)},a.mount(j)}
