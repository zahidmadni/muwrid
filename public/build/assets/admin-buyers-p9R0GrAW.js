import"./vue.esm-bundler-tQXDEWSY.js";import{r as $,c as ue}from"./api-CVzQe9es.js";import{O as be}from"./OrderIcon-CPVEZr7w.js";import{c as me,r as U,a as s,w as pe,o as ve,n as J,b as _}from"./runtime-dom.esm-bundler-CR9juz1X.js";const l=JSON.parse(document.getElementById("admin-buyer-directory-config").textContent),m=l.labels,V=o=>l.url.replace(/\/$/,"")+o,K=()=>({q:"",company_id:"",status:"",from:"",to:"",sort:"registered",direction:"desc",per_page:15}),fe=[["total",l.vendor?"building":"users"],["active","check"],["pending","clock"],["inactive","pause"],l.vendor?["suspended","reject"]:["companies","building"]],ge=l.vendor?["active","pending","inactive","suspended"]:["active","pending","inactive"],A=l.vendor?[["active","active"],["inactive","inactive"],["suspended","suspended"]]:[["1","active"],["0","inactive"]],ye=o=>l.vendor?o.businessStatus==="active"?"inactive":"active":o.status==="inactive"?"1":"0",he=["buyer","company","status","registered","orders","spend"],we=new Intl.NumberFormat(l.locale),ke=new Intl.NumberFormat(l.locale,{style:"currency",currency:"SAR",currencyDisplay:"code"}),Me=new Intl.DateTimeFormat(l.locale,{dateStyle:"medium",timeZone:"Asia/Riyadh"}),xe={users:"M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-3.9M14 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm3-4a4 4 0 0 1 0 8",pause:"M9 8v8m6-8v8m7-4a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z",list:"M9 6h12M9 12h12M9 18h12M3 6h.1M3 12h.1M3 18h.1",grid:"M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z",edit:"m4 16 12-12 4 4L8 20H4zm10-10 4 4",plus:"M12 5v14M5 12h14",more:"M12 4h.01M12 12h.01M12 20h.01",calendar:"M3 6h18v15H3zm0 5h18M8 3v6m8-6v6",trash:"M4 7h16m-14 0 1 14h10l1-14M9 7V4h6v3m-5 4v6m4-6v6"},_e={props:["name"],components:{OrderIcon:be},setup:()=>({iconPaths:xe}),template:'<svg v-if="iconPaths[name]" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths[name]"/></svg><order-icon v-else :name="name"/>'},Te={props:["row"],template:`<a :href="row.summary" class="ba-person"><span class="ba-avatar"><img v-if="row.avatar" :src="row.avatar" alt=""><template v-else>{{ row.initials }}</template></span>
        <span><strong><bdi>{{ row.name }}</bdi></strong><small><bdi>{{ row.email }}</bdi></small></span></a>`},De={components:{Icon:_e,Person:Te},setup(){const o=U({...K(),...l.filters}),T=s({...o}),F=s({}),d=s([]),H=s(0),D=s(1),I=s(1),X=s("list"),r=s(!1),P=s(!0),u=s(""),b=s(""),f=s(""),n=U(new Map),z=s(null),O=s(null),C=s(null),L=s(null),E=s(null),g=s(null),R=U({name:"",email:"",mobile:"",address:""}),y=s(A[0][0]),B=s(null);let h,w,k=0;const N=e=>we.format(e),G=e=>e?Me.format(new Date(e)):"—",Q=e=>ke.format(e/100),S=_(()=>d.value.length>0&&d.value.every(e=>n.has(e.id))),Y=_(()=>!S.value&&d.value.some(e=>n.has(e.id))),ee=_(()=>n.size>0&&[...n.values()].every(e=>e.canDelete)),ae=_(()=>n.size>0&&[...n.values()].every(e=>e.canManage)),te=(e,a)=>m[e].replace("{count}",N(a)),M=e=>Object.values(e.errors??{}).flat()[0]||e.message||m.request_error,x=(e,a,t)=>$(V(e),{method:a,body:t,csrfToken:l.csrf});async function p(e=1,a=!1){clearTimeout(w),h?.abort();const t=++k;h=new AbortController;const i=a?{...o}:T.value;P.value=!0,u.value="";try{const c=await $(ue(l.url,{...i,page:e}),{signal:h.signal});if(t!==k)return;if(e>c.buyers.last_page)return p(c.buyers.last_page,a);d.value=c.buyers.data,D.value=c.buyers.current_page,I.value=c.buyers.last_page,H.value=c.buyers.total,F.value=c.counts,T.value=i;for(const q of d.value)n.has(q.id)&&n.set(q.id,q)}catch(c){t===k&&c.name!=="AbortError"&&(u.value=M(c))}finally{t===k&&(P.value=!1)}}function v(){O.value&&(O.value.open=!1),p(1,!0)}function W(){Object.assign(o,K()),v()}function se(e){if(e==="companies"){z.value.focus();try{z.value.showPicker?.()}catch{}}else e==="total"?W():(o.status=e,v())}function le(e){o.direction=o.sort===e&&o.direction==="asc"?"desc":"asc",o.sort=e,v()}function Z(e){n.has(e.id)?n.delete(e.id):n.size<500&&n.set(e.id,e)}function ne(){const e=S.value;for(const a of d.value)n.has(a.id)===e&&Z(a)}async function oe(e,a){B.value=a.currentTarget;const t=a.currentTarget.getBoundingClientRect(),i=document.documentElement.dir==="rtl"?window.innerWidth-t.left-208:window.innerWidth-t.right;C.value={row:e,right:Math.max(8,i),top:Math.min(t.bottom+6,window.innerHeight-175)},await J(),L.value?.querySelector("button:not(:disabled)")?.focus()}function j(e=!1){C.value=null,e&&B.value?.focus()}async function ie(e,a,t=A[0][0]){j(),y.value=t,f.value="",g.value={kind:e,items:a},e==="edit"&&Object.assign(R,{name:a[0].name,email:a[0].email,mobile:a[0].mobile||"",address:a[0].address||""}),await J(),E.value.showModal()}async function ce(){if(r.value||!g.value)return;const{kind:e,items:a}=g.value,t=a.map(i=>i.id);f.value="",b.value="",r.value=!0;try{if(e==="edit"&&await x("/"+t[0]+"/details","PUT",{...R}),e==="status"&&await x("/status","PATCH",l.vendor?{ids:t,status:y.value}:{ids:t,active:y.value==="1"}),e==="delete"){await x("/selection","DELETE",{ids:t});for(const i of t)n.delete(i)}E.value.close(),await p(D.value),b.value=m[e==="edit"?"saved":e==="status"?"status_saved":"deleted"]}catch(i){f.value=M(i)}finally{r.value=!1}}async function re(e){j(),r.value=!0,u.value="",b.value="";try{await x("/"+e.id+"/resend-verification","POST",{}),b.value=m.resent}catch(a){const t={422:"not_pending",429:"resend_limited",503:"delivery_failed"}[a.status];u.value=t?m[t]:M(a)}finally{r.value=!1}}async function de(e=!1){if(!r.value){r.value=!0,b.value="",u.value="";try{const a=await fetch(V("/export"),{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json","X-CSRF-TOKEN":l.csrf},body:JSON.stringify(e?{ids:[...n.keys()]}:T.value)});if(!a.ok)throw await a.json().catch(()=>({}));const t=URL.createObjectURL(await a.blob()),i=document.createElement("a");i.href=t,i.download=l.vendor?"mawrid-vendors.csv":"mawrid-buyers.csv",i.click(),setTimeout(()=>URL.revokeObjectURL(t),1e3),b.value=m.exported}catch(a){u.value=M(a)}finally{r.value=!1}}}return pe(()=>o.q,()=>{clearTimeout(w),w=setTimeout(v,300)}),ve(()=>{clearTimeout(w),h?.abort()}),p(l.filters.page??1),{config:l,labels:m,filters:o,metrics:fe,statuses:ge,statusOptions:A,changeFor:ye,columns:he,counts:F,rows:d,total:H,current:D,last:I,mode:X,busy:r,loading:P,error:u,notice:b,selected:n,companySelect:z,datesPicker:O,menu:C,menuPanel:L,dialog:E,dialogError:f,operation:g,edit:R,active:y,count:N,date:G,amount:Q,allChecked:S,someChecked:Y,canDelete:ee,canManage:ae,interpolate:te,load:p,apply:v,reset:W,card:se,sort:le,toggle:Z,togglePage:ne,openMenu:oe,closeMenu:j,openDialog:ie,applyDialog:ce,resend:re,exportRows:de}},template:`
        <div class="ba-workspace" :class="{ 'ba-vendors':config.vendor }" @keydown.esc="closeMenu(true)">
            <header class="ba-header">
                <div class="ba-title"><span class="ba-emblem ba-total"><icon :name="config.vendor ? 'building' : 'users'"/></span>
                    <div><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
                </div>
                <div class="ba-actions">
                    <button class="btn ba-outline" :disabled="busy || loading" @click="exportRows()"><icon name="download"/> {{ labels.export }}</button>
                    <a v-if="config.createUrl" class="btn btn-primary" :href="config.createUrl"><icon name="plus"/> {{ labels.add }}</a>
                </div>
            </header>
            <div class="ba-metrics">
                <button v-for="[key,icon] in metrics" :key="key" type="button" :class="{ 'ba-current': filters.status===key || (key==='companies' && filters.company_id) }"
                    :aria-pressed="filters.status===key || (key==='companies' && !!filters.company_id)" @click="card(key)">
                    <span class="ba-emblem" :class="'ba-'+key"><icon :name="icon"/></span>
                    <span><strong>{{ counts[key] == null ? '—' : count(counts[key]) }}</strong><span>{{ labels[key] }}</span></span>
                </button>
            </div>
            <form class="ba-filters" @submit.prevent="apply">
                <label class="ba-search"><icon name="search"/><input type="search" maxlength="120" v-model="filters.q" :placeholder="labels.search" :aria-label="labels.search"></label>
                <select v-model="filters.status" :aria-label="labels.status" @change="apply">
                    <option value="">{{ labels.status }}</option><option v-for="status in statuses" :key="status" :value="status">{{ labels[status] }}</option>
                </select>
                <select v-if="!config.vendor" v-model="filters.company_id" ref="companySelect" :aria-label="labels.company" @change="apply">
                    <option value="">{{ labels.company }}</option><option v-for="company in config.companies" :key="company.id" :value="company.id">{{ company.name }}</option>
                </select>
                <details ref="datesPicker" class="ba-dates"><summary :class="{ 'ba-current': filters.from || filters.to }">{{ labels.joined_dates }} <span aria-hidden="true">⌄</span></summary>
                    <div><label>{{ labels.from }}<input type="date" v-model="filters.from" :max="filters.to || undefined"></label>
                        <label>{{ labels.to }}<input type="date" v-model="filters.to" :min="filters.from || undefined"></label>
                        <button class="btn btn-primary" type="submit">{{ labels.filter }}</button></div>
                </details>
                <button class="btn ba-reset" type="button" @click="reset"><icon name="refresh"/> {{ labels.reset }}</button>
                <button class="btn btn-primary" type="submit"><icon name="filter"/> {{ labels.filter }}</button>
            </form>

            <p v-if="error" class="ba-alert" role="alert">{{ error }}</p>
            <p v-if="notice" class="ba-notice" role="status">{{ notice }}</p>
            <section class="ba-board" :aria-busy="loading">
                <header><h2>{{ labels.title }} <span>({{ count(total) }})</span></h2>
                    <div class="ba-actions">
                        <label>{{ labels.per_page }} <select v-model.number="filters.per_page" @change="apply"><option v-for="size in [10,15,25,50,100]" :key="size" :value="size">{{ count(size) }}</option></select></label>
                        <div class="ba-switch">
                            <button v-for="layout in ['list','grid']" :key="layout" type="button" :class="{ 'ba-current': mode===layout }" :aria-pressed="mode===layout"
                                :aria-label="labels[layout]" :title="labels[layout]" @click="mode=layout"><icon :name="layout"/></button>
                        </div>
                    </div>
                </header>
                <div v-if="loading" class="ba-skeleton" role="status" :aria-label="labels.loading"><i v-for="n in 6" :key="n"></i></div>
                <div v-else-if="!rows.length" class="ba-empty"><span class="ba-emblem ba-total"><icon :name="config.vendor ? 'building' : 'users'"/></span>
                    <h3>{{ counts.total ? labels.empty : labels.no_buyers }}</h3>
                    <p v-if="counts.total">{{ labels.empty_hint }}</p><button v-if="counts.total" class="btn ba-outline" @click="reset">{{ labels.reset }}</button>
                </div>
                <div v-else-if="mode==='list'" class="ba-table">
                    <table><thead><tr>
                        <th><input type="checkbox" :checked="allChecked" :indeterminate.prop="someChecked" :aria-label="labels.select_page" @change="togglePage"></th>
                        <th v-for="column in columns" :key="column" :aria-sort="filters.sort===column ? (filters.direction==='asc' ? 'ascending' : 'descending') : undefined">
                            <button type="button" @click="sort(column)" :title="column==='spend' ? labels.spend_help : undefined">{{ labels[column] }}
                                <span v-if="filters.sort===column" aria-hidden="true">{{ filters.direction==='asc'?'↑':'↓' }}</span></button>
                        </th><th>{{ labels.actions }}</th>
                    </tr></thead><tbody>
                        <tr v-for="row in rows" :key="row.id" :class="{ 'ba-selected':selected.has(row.id) }">
                            <td><input type="checkbox" :checked="selected.has(row.id)" :aria-label="labels.select+' '+row.name" @change="toggle(row)"></td>
                            <td><person :row="row"/></td><td><bdi>{{ row.company }}</bdi></td>
                            <td><span class="ba-badge" :class="'ba-'+row.status">{{ labels[row.status] }}</span></td>
                            <td><span class="ba-date"><icon name="calendar"/> {{ date(row.registered) }}</span></td>
                            <td>{{ count(row.orders) }}</td><td><span v-if="config.vendor" class="ba-badge" :class="'ba-'+(row.access==='enabled'?'active':row.access==='setup_pending'?'pending':'inactive')">{{ labels[row.access] }}</span><bdi v-else>{{ amount(row.spend) }}</bdi></td>
                            <td><div class="ba-actions ba-row-actions">
                                <a class="ba-icon-button" :href="row.summary" :aria-label="labels.view+' '+row.name" :title="labels.view"><icon name="eye"/></a>
                                <a v-if="row.edit" class="ba-icon-button" :href="row.edit" :aria-label="labels.edit+' '+row.name" :title="labels.edit"><icon name="edit"/></a>
                                <button v-else-if="row.canManage" class="ba-icon-button" :aria-label="labels.edit+' '+row.name" :title="labels.edit" @click="openDialog('edit',[row])"><icon name="edit"/></button>
                                <button v-if="row.canManage" class="ba-icon-button" :aria-label="labels.more+' '+row.name" :title="labels.more" :aria-expanded="menu?.row.id===row.id" @click="openMenu(row,$event)"><icon name="more"/></button>
                            </div></td>
                        </tr>
                    </tbody></table>
                </div>
                <template v-else>
                    <label class="ba-grid-select"><input type="checkbox" :checked="allChecked" :indeterminate.prop="someChecked" @change="togglePage">{{ labels.select_page }}</label>
                    <div class="ba-grid">
                        <article v-for="row in rows" :key="row.id" :class="{ 'ba-selected':selected.has(row.id) }">
                            <div class="ba-card-head"><person :row="row"/><input type="checkbox" :checked="selected.has(row.id)" :aria-label="labels.select+' '+row.name" @change="toggle(row)"></div>
                            <dl><div><dt>{{ labels.company }}</dt><dd>{{ row.company }}</dd></div><div><dt>{{ labels.status }}</dt><dd><span class="ba-badge" :class="'ba-'+row.status">{{ labels[row.status] }}</span></dd></div>
                                <div><dt>{{ labels.registered }}</dt><dd>{{ date(row.registered) }}</dd></div><div><dt>{{ labels.orders }}</dt><dd>{{ count(row.orders) }}</dd></div><div><dt>{{ labels.spend }}</dt><dd><span v-if="config.vendor" class="ba-badge" :class="'ba-'+(row.access==='enabled'?'active':row.access==='setup_pending'?'pending':'inactive')">{{ labels[row.access] }}</span><bdi v-else>{{ amount(row.spend) }}</bdi></dd></div></dl>
                            <div class="ba-actions ba-row-actions">
                                <a class="ba-icon-button" :href="row.summary" :aria-label="labels.view+' '+row.name" :title="labels.view"><icon name="eye"/></a>
                                <a v-if="row.edit" class="ba-icon-button" :href="row.edit" :aria-label="labels.edit+' '+row.name" :title="labels.edit"><icon name="edit"/></a>
                                <button v-else-if="row.canManage" class="ba-icon-button" :aria-label="labels.edit+' '+row.name" :title="labels.edit" @click="openDialog('edit',[row])"><icon name="edit"/></button>
                                <button v-if="row.canManage" class="ba-icon-button" :aria-label="labels.more+' '+row.name" :title="labels.more" :aria-expanded="menu?.row.id===row.id" @click="openMenu(row,$event)"><icon name="more"/></button>
                            </div>
                        </article>
                    </div>
                </template>
                <footer v-if="total" class="ba-actions ba-pagination">
                    <button class="btn btn-light" :disabled="loading || current<=1" @click="load(current-1)">{{ labels.previous }}</button>
                    <span>{{ labels.page }} {{ count(current) }} / {{ count(last) }}</span>
                    <button class="btn btn-light" :disabled="loading || current>=last" @click="load(current+1)">{{ labels.next }}</button>
                </footer>
            </section>

            <aside v-if="selected.size" class="ba-bulk" aria-live="polite">
                <strong><icon name="check"/> {{ interpolate('selected',selected.size) }}</strong>
                <div class="ba-actions">
                    <button class="btn ba-outline" :disabled="!canManage || busy" @click="openDialog('status',[...selected.values()])"><icon name="refresh"/> {{ labels.change_status }}</button>
                    <button class="btn ba-outline" :disabled="busy" @click="exportRows(true)"><icon name="download"/> {{ labels.export_selected }}</button>
                    <button v-if="!config.vendor" class="btn ba-danger" :disabled="!canDelete || busy" @click="openDialog('delete',[...selected.values()])"><icon name="trash"/> {{ labels.delete_selected }}</button>
                    <button class="btn ba-reset" @click="selected.clear()">{{ labels.clear }}</button>
                </div>
            </aside>
            <template v-if="menu">
                <div class="ba-menu-dismiss" @click="closeMenu(true)"></div>
                <div ref="menuPanel" class="ba-menu" :style="{ top: menu.top+'px', right: menu.right+'px' }">
                    <button @click="openDialog('status',[menu.row],changeFor(menu.row))">{{ labels[(config.vendor ? changeFor(menu.row)==='active' : changeFor(menu.row)==='1')?'activate':'deactivate'] }}</button>
                    <button v-if="menu.row.canResend" :disabled="busy" @click="resend(menu.row)">{{ labels.resend }}</button>
                    <button v-if="menu.row.canDelete" class="ba-red" @click="openDialog('delete',[menu.row])">{{ labels.delete }}</button>
                </div>
            </template>
            <dialog ref="dialog" class="ba-dialog" aria-labelledby="ba-dialog-title" @cancel.prevent="!busy && dialog.close()">
                <form v-if="operation" @submit.prevent="applyDialog">
                    <header><h2 id="ba-dialog-title">{{ labels[operation.kind==='status'?'change_status':operation.kind] }}</h2>
                        <button type="button" class="ba-icon-button" :disabled="busy" :aria-label="labels.close" @click="dialog.close()"><icon name="close"/></button></header>
                    <p v-if="dialogError" class="ba-alert" role="alert">{{ dialogError }}</p>
                    <div v-if="operation.kind==='edit'" class="ba-edit-fields">
                        <label>{{ labels.name }}<input v-model="edit.name" required maxlength="100" autocomplete="name"></label>
                        <label>{{ labels.email }}<input v-model="edit.email" required type="email" maxlength="255" autocomplete="email"></label>
                        <label>{{ labels.mobile }}<input v-model="edit.mobile" type="tel" maxlength="32" autocomplete="tel"></label>
                        <label>{{ labels.address }}<textarea v-model="edit.address" rows="2" maxlength="2000" autocomplete="street-address"></textarea></label>
                    </div>
                    <template v-else-if="operation.kind==='status'"><p>{{ interpolate('status_confirm',operation.items.length) }}</p>
                        <label>{{ labels.status }}<select v-model="active"><option v-for="[value,key] in statusOptions" :key="value" :value="value">{{ labels[key] }}</option></select></label>
                    </template>
                    <p v-else>{{ interpolate('delete_confirm',operation.items.length) }}</p>
                    <footer class="ba-actions"><button type="button" class="btn btn-light" :disabled="busy" @click="dialog.close()">{{ labels.cancel }}</button>
                        <button type="submit" class="btn" :class="operation.kind==='delete'?'ba-danger':'btn-primary'" :disabled="busy">{{ operation.kind==='edit'?labels.save:labels.confirm }}</button></footer>
                </form>
            </dialog>
        </div>`};document.getElementById("admin-buyer-directory").removeAttribute("aria-busy");me(De).mount("#admin-buyer-directory");
