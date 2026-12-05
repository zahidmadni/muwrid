import"./vue.esm-bundler-tQXDEWSY.js";import{r as at}from"./api-CVzQe9es.js";import{F as lt}from"./FilterDrawer-HI-m9mgc.js";import{O as fe}from"./OrderIcon-D5NFyBJY.js";import{a as l,w as st,d as ot,o as nt,b as w,n as rt,c as it}from"./runtime-dom.esm-bundler-CR9juz1X.js";const ct={components:{OrderIcon:fe},props:["order","loading","error","labels","currency","date","number","money","statusName"],emits:["close","retry","status","copy"],template:`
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
                        <div><strong><bdi>{{ order.number }}</bdi></strong><small>{{ date(order.created_at) }}</small></div>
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
    `},P=["order","company","buyer","items","total","status","date"],ue={order:"number",total:"total",status:"status",date:"created_at"},me={columns:P,density:"compact",sort:"created_at",direction:"desc",perPage:10},H=["q","company_id","status","date_from","date_to","amount_min","amount_max"],dt=["date_from","date_to","amount_min","amount_max"],ut=[["total","box"],["pending","clock"],["approved","check"],["delivered","truck"],["rejected","reject"],["value","coins"]];function be(h,r){const c=new URL(h,window.location.origin);for(const[v,m]of Object.entries(r))Array.isArray(m)?m.forEach(O=>c.searchParams.append(v+"[]",O)):m!==""&&m!=null&&c.searchParams.set(v,m);return c}const mt={components:{FilterDrawer:lt,OrderIcon:fe,OrderDetailsDrawer:ct},props:["config"],setup({config:h}){const{labels:r,locale:c,urls:v,csrf:m,companies:O,currency:ge}=h,K=`mawrid:admin-orders:${h.user}`;let u={};try{u=JSON.parse(localStorage.getItem(K)??"{}")??{}}catch{}const b=e=>({...me,...e,columns:["order",...(e?.columns??P).filter(t=>t!=="order"&&P.includes(t))]}),o=l(b(u.display)),x=l(b(u.display)),f=l(Array.isArray(u.views)?u.views:[]),A=l(""),i=l(Object.fromEntries(H.map(e=>[e,h.filters[e]??""]))),g=l({...i.value}),y=l([]),G=l({}),Q=l(null),D=l(1),I=l(1),Z=l(0),ee=l({first:0,last:0}),B=l(!0),M=l(""),n=l([]),p=l(null),S=l(!1),V=l(null),C=l(null),U=l(!1),W=l(""),R=l(null),te=l(null),q=l(null),J=l(null),ae=l(null),k=l([]),F=l(""),N=l(""),E=l(!1);let j,T,$;const L=(e,t={})=>at(e,{csrfToken:m,...t}),ye=new Intl.NumberFormat(c),we=new Intl.NumberFormat(c,{minimumFractionDigits:2,maximumFractionDigits:2}),he=new Intl.DateTimeFormat(c,{dateStyle:"medium",timeStyle:"short"}),ke=new Intl.DateTimeFormat(c,{dateStyle:"medium"}),_e=new Intl.DateTimeFormat(c,{timeStyle:"short"}),Oe=e=>ye.format(e??0),xe=e=>we.format(Number(e??0)/100),De=e=>e?he.format(new Date(e)):"—",Ie=e=>e?ke.format(new Date(e)):"—",Se=e=>e?_e.format(new Date(e)):"",le=e=>r.statuses[e]??e??"—",Y=(e,t=r.error)=>Object.values(e.errors||{}).flat()[0]??t,z=w(()=>Object.fromEntries(H.map(e=>[e,e==="q"?i.value[e].trim():i.value[e]]))),Ce=w(()=>y.value.length>0&&y.value.every(e=>n.value.some(t=>e.id===t.id))),qe=w(()=>n.value[0]?.next_statuses.filter(e=>n.value.every(t=>t.next_statuses.includes(e)))??[]),se=w(()=>k.value[0]?.next_statuses.filter(e=>k.value.every(t=>t.next_statuses.includes(e)))??[]),Fe=w(()=>{const e=Math.max(1,Math.min(D.value-1,I.value-2));return Array.from({length:Math.min(3,I.value)},(t,a)=>e+a)}),Ne=w(()=>Object.entries(z.value).filter(([,e])=>e!=="").map(([e,t])=>{const a={q:r.search.split("…")[0],company_id:r.company,status:r.status}[e]??r[e];return e==="company_id"&&(t=O.find(s=>String(s.id)===String(t))?.name??t),e==="status"&&(t=le(t)),{key:e,field:a,value:t}}));async function d(e=1){clearTimeout($),j?.abort();const t=new AbortController;j=t,B.value=!0,M.value="";try{const a=await L(be(v.index,{...z.value,page:e,sort:o.value.sort,direction:o.value.direction,per_page:o.value.perPage}),{signal:t.signal});if(t.signal.aborted)return;if(e>a.last_page)return d(a.last_page);y.value=a.data,G.value=a.counts,Q.value=a.summary,D.value=a.current_page,I.value=a.last_page,Z.value=a.total,ee.value={first:a.from,last:a.to}}catch(a){t.signal.aborted||(M.value=Y(a))}finally{t.signal.aborted||(B.value=!1)}}function oe(){return Object.fromEntries(H.map(e=>[e,""]))}function Ee(){i.value=oe()}function je(){g.value={...i.value}}function Te(){i.value={...g.value}}function $e(){g.value=oe()}function ze(e){i.value={...i.value,status:e}}function Pe(e){const t=_=>{const de=tt=>String(tt).padStart(2,"0");return`${_.getFullYear()}-${de(_.getMonth()+1)}-${de(_.getDate())}`},a=new Date,s=new Date(a);s.setDate(a.getDate()-e+1),g.value={...g.value,date_from:t(s),date_to:t(a)}}async function ne(e){T?.abort();const t=new AbortController;T=t;const a=C.value?.id!==e.id;C.value=e,U.value=!0,W.value="",a&&(V.value=null),p.value.open||(S.value=!0,p.value.showModal(),rt(()=>p.value.querySelector(".ow-drawer-header button")?.focus()));try{const s=await L(e.url,{signal:t.signal});t.signal.aborted||(V.value=s)}catch(s){t.signal.aborted||(W.value=Y(s,r.details_error))}finally{t.signal.aborted||(U.value=!1)}}function re(){p.value.close()}function Ae(){p.value.open||(T?.abort(),S.value=!1)}function Be(e){const{left:t,right:a,top:s,bottom:_}=p.value.getBoundingClientRect();(e.clientX<t||e.clientX>a||e.clientY<s||e.clientY>_)&&re()}function Me(e,t){n.value=t?[...n.value,e]:n.value.filter(a=>a.id!==e.id)}function Ve(e){const t=new Set(y.value.map(s=>s.id)),a=n.value.filter(s=>!t.has(s.id));n.value=e?[...a,...y.value]:a}function Ue(e){const t=ue[e];o.value.direction=o.value.sort===t&&o.value.direction==="asc"?"desc":"asc",o.value.sort=t,d()}function We(e){o.value.perPage=Number(e),d()}function Re(e,t=""){e.length&&(q.value.open&&q.value.close(),k.value=e,F.value=t,N.value="",J.value.showModal())}async function Je(){if(!(E.value||!se.value.includes(F.value))){E.value=!0,N.value="";try{const e=k.value.map(a=>a.id);await L(v.bulk,{method:"PATCH",body:{ids:e,status:F.value}}),n.value=n.value.filter(a=>!e.includes(a.id)),J.value.close(),document.dispatchEvent(new CustomEvent("success-toast",{detail:r.updated}));const t=C.value;await Promise.all([d(D.value),S.value&&t&&e.includes(t.id)?ne(t):null])}catch(e){N.value=Y(e)}finally{E.value=!1}}}function Le(e){ae.value=e,q.value.showModal()}function Ye(e=!1){return be(v.export,e?{ids:n.value.map(t=>t.id)}:z.value)}function X(e=u.display){u={display:e,views:f.value};try{localStorage.setItem(K,JSON.stringify(u))}catch{}}function Xe(){x.value=b(o.value),R.value.showModal()}function He(){o.value=b(x.value),X(o.value),R.value.close(),d()}function Ke(){x.value=b(me)}function Ge(){const e=A.value.trim();if(!e)return;const t={name:e,filters:{...i.value},display:b(o.value)},a=f.value.filter(s=>s.name!==e);f.value=[...a,t].slice(-25),X(),A.value=""}function Qe(e){o.value=b(e.display),i.value={...e.filters},te.value.close()}function Ze(e){f.value=f.value.filter(t=>t.name!==e),X()}function et(e){navigator.clipboard?.writeText?navigator.clipboard.writeText(e).then(ce).catch(()=>ie(e)):ie(e)}function ie(e){const t=document.createElement("textarea");t.value=e,t.style.position="fixed",t.style.opacity="0",document.body.append(t),t.select(),document.execCommand("copy")&&ce(),t.remove()}function ce(){document.dispatchEvent(new CustomEvent("success-toast",{detail:r.copied}))}return st(z,(e,t)=>{n.value=[],j?.abort(),clearTimeout($),e.q!==t.q?$=setTimeout(()=>d(),250):d()},{flush:"sync"}),ot(()=>d()),nt(()=>{clearTimeout($),j?.abort(),T?.abort()}),{labels:r,companies:O,currency:ge,filters:i,filterDraft:g,rows:y,counts:G,summary:Q,page:D,last:I,total:Z,range:ee,loading:B,error:M,selected:n,allSelected:Ce,commonStatuses:qe,detailsDialog:p,detailOpen:S,detail:V,detailOrder:C,detailLoading:U,detailError:W,settings:R,views:te,actions:q,changeDialog:J,actionOrder:ae,targets:k,nextStatus:F,actionError:N,busy:E,choices:se,display:o,displayDraft:x,savedViews:f,viewName:A,pages:Fe,chips:Ne,columns:P,sortByColumn:ue,dateFilters:dt,stats:ut,load:d,clear:Ee,openFilters:je,applyFilters:Te,resetFilterDraft:$e,changeTab:ze,quickDate:Pe,openDetail:ne,closeDetail:re,detailClosed:Ae,dismissDetailBackdrop:Be,toggleOrder:Me,togglePage:Ve,changeSort:Ue,pageSize:We,startChange:Re,submitChange:Je,openActions:Le,exportUrl:Ye,openSettings:Xe,saveSettings:He,resetSettings:Ke,addView:Ge,applyView:Qe,removeView:Ze,copyOrder:et,number:Oe,money:xe,date:De,calendarDate:Ie,time:Se,statusName:le}},template:`
      <section :class="['ow', 'ow-'+display.density]">
        <main class="ow-main">
          <header class="ow-heading">
            <div class="ow-heading-copy"><OrderIcon name="box"/><div><h2>{{ labels.title }}</h2><p>{{ labels.intro }}</p></div></div>
            <div class="ow-tools">
              <a class="ow-btn ow-export" :href="exportUrl()"><OrderIcon name="download"/> {{ labels.export }}</a>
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
    `},pe=document.getElementById("admin-orders-workspace"),ve=document.getElementById("admin-orders-config");pe&&ve&&it(mt,{config:JSON.parse(ve.textContent)}).mount(pe);
