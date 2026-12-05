import"./vue.esm-bundler-tQXDEWSY.js";import{O as le}from"./OrderIcon-D5NFyBJY.js";import{c as ae,r as S,a as n,d as oe,b as d}from"./runtime-dom.esm-bundler-CR9juz1X.js";const D=[[40,30],[50,30],[50,25],[60,40]],ie=["show_name","show_sku","show_logo","show_text"],ne={props:["symbol","sku","module","height"],setup(l){const c=d(()=>l.height?l.height/l.module:20),y=d(()=>l.symbol.bars.map(([v,b])=>`M${v} 0h${b}v${c.value}h-${b}Z`).join(""));return{units:c,path:y}},template:`
        <svg :viewBox="'0 0 ' + symbol.width + ' ' + units" :width="module ? symbol.width * module + 'mm' : undefined"
            :height="height ? height + 'mm' : undefined" role="img" :aria-label="sku">
            <path :d="path" fill="currentColor"/>
        </svg>`},re={props:["config"],components:{OrderIcon:le,Barcode:ne},setup({config:l}){const c=l.labels,y=()=>({q:"",category:"",brand:"",status:""}),v=S({...y(),...l.filters}),b=n({...v}),j=n([]),C=n(0),I=n(1),L=n(1),O=n(!0),E=n(""),p=n(""),g=n(""),m=n(!1),r=S(new Map),h=S({}),R=n(null),$=n(null),q=n(null),H=new Intl.NumberFormat(l.locale),J=(e,s={})=>Object.entries(s).reduce((a,[o,i])=>a.replace(`{${o}}`,i),c[e]),T=e=>H.format(e),f=d(()=>j.value.filter(e=>e.barcode)),z=d(()=>f.value.length>0&&f.value.every(e=>r.has(e.id))),F=d(()=>!z.value&&f.value.some(e=>r.has(e.id))),M=d(()=>q.value??r.values().next().value??f.value[0]);let w=0;const t=S({...l.defaults}),K=()=>D.find(([e,s])=>e===Number(t.width)&&s===Number(t.height))?.join("x")??"custom";try{const e=JSON.parse(localStorage.getItem(l.preferenceKey)??"null");if(e&&typeof e=="object")for(const s of Object.keys(l.defaults))typeof e[s]==typeof l.defaults[s]&&(t[s]=e[s])}catch{}const N=n(K()),W=d(()=>M.value?.barcode?Math.min(.38,(t.width-2*t.margin)/M.value.barcode.width):0),U=d(()=>2*Number(t.margin)+Number(t.barcode_height)+(t.show_name?7:0)+(t.show_sku?4:0)+(t.show_logo?6:0)+(t.show_text?4:0)),X=d(()=>({width:t.width+"mm",height:t.height+"mm",padding:t.margin+"mm",textAlign:t.alignment,alignItems:{start:"flex-start",center:"center",end:"flex-end"}[t.alignment]}));async function _(e=1,s=!1){const a=++w,o=s?{...v}:b.value,i=new URL(l.urls.index);for(const[k,u]of Object.entries(o))u!==""&&u!=null&&i.searchParams.set(k,u);e>1&&i.searchParams.set("page",e),O.value=!0,E.value="";try{const k=await fetch(i,{headers:{Accept:"application/json"}});if(!k.ok)throw new Error;const u=await k.json();if(a!==w)return;if(e>u.last_page)return _(u.last_page,s);j.value=u.data,C.value=u.total,I.value=u.current_page,L.value=u.last_page,b.value=o,history.replaceState(history.state,"",i)}catch{a===w&&(E.value=c.request_error)}finally{a===w&&(O.value=!1)}}function Z(){Object.assign(v,y()),_(1,!0)}function A(e){r.has(e.id)?(r.delete(e.id),delete h[e.id]):r.size<l.maxLabels&&e.barcode&&r.set(e.id,e)}function G(){const e=z.value;for(const s of f.value)r.has(s.id)===e&&A(s)}function Q(){r.clear();for(const e of Object.keys(h))delete h[e]}function V(){N.value!=="custom"&&([t.width,t.height]=N.value.split("x").map(Number))}function Y(e=null){q.value=e,g.value="",p.value="",R.value.showModal()}function ee(){if(U.value>t.height){g.value=c.height_error;return}try{localStorage.setItem(l.preferenceKey,JSON.stringify(t)),g.value=c.saved}catch{g.value=c.save_failed}}async function B(e,s){const a=await fetch(e,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json","X-CSRF-TOKEN":l.csrf},body:JSON.stringify(s)});if(!a.ok){const o=await a.json().catch(()=>null);throw new Error(Object.values(o?.errors??{}).flat()[0]??c.request_error)}return a}async function te(e="selected",s=null){if(m.value)return;const a=s?[s.id]:[...r.keys()];if(e==="selected"&&!a.length)return;p.value="";const o=window.open("","_blank");if(!o){p.value=c.popup;return}o.opener=null,o.document.body.textContent=c.loading,m.value=!0;try{const i={scope:e,settings:{...t}};e==="matching"?i.filters=b.value:(i.ids=a,i.copies=Object.fromEntries(a.filter(x=>h[x]).map(x=>[x,h[x]])),Object.keys(i.copies).length||delete i.copies);const u=await(await B(l.urls.print,i)).text();o.closed||(o.document.open(),o.document.write(u),o.document.close())}catch(i){o.close(),p.value=i.message}finally{m.value=!1}}async function se(){if(!(m.value||!r.size)){p.value="",m.value=!0;try{const e=await B(l.urls.export,{scope:"selected",ids:[...r.keys()]}),s=URL.createObjectURL(await e.blob()),a=document.createElement("a");a.href=s,a.download="mawrid-skus.csv",a.click(),setTimeout(()=>URL.revokeObjectURL(s),1e3)}catch(e){p.value=e.message}finally{m.value=!1}}}return oe(()=>_(Math.max(1,Number(new URL(location.href).searchParams.get("page"))||1))),{config:l,labels:c,presets:D,toggles:ie,preset:N,settings:t,previewStyle:X,labelHeight:U,moduleSize:W,filters:v,applied:b,rows:j,total:C,page:I,last:L,loading:O,loadError:E,actionError:p,feedback:g,busy:m,selected:r,quantities:h,allChecked:z,someChecked:F,sample:M,activeProduct:q,editor:R,confirmDialog:$,tr:J,number:T,load:_,reset:Z,toggle:A,togglePage:G,clear:Q,applyPreset:V,openSettings:Y,saveSettings:ee,print:te,exportSkus:se}},template:`
        <div class="sku-workspace" :aria-busy="loading">
            <header class="sku-header">
                <div class="sku-heading">
                    <span class="sku-heading-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4H4v4m13-4h3v4M4 16v4h3m13-4v4h-3M7 8v8m3-8v8m4-8v8m3-8v8"/></svg>
                    </span>
                    <div><h1>{{ labels.title }}</h1><p>{{ labels.intro }}</p></div>
                </div>
                <div class="sku-actions">
                    <button class="btn sku-outline" type="button" @click="openSettings()"><order-icon name="settings"/> {{ labels.settings }}</button>
                    <button class="btn btn-primary" type="button" :disabled="!selected.size || busy" @click="print()"><order-icon name="print"/> {{ labels.print_selected }}</button>
                </div>
            </header>
            <form class="sku-filters" @submit.prevent="load(1, true)">
                <label class="sku-search"><order-icon name="search"/><input type="search" maxlength="200" v-model="filters.q" :aria-label="labels.search" :placeholder="labels.search"></label>
                <select v-model="filters.category" :aria-label="labels.category"><option value="">{{ labels.category }}</option><option v-for="item in config.categories" :key="item.id" :value="item.id">{{ item.name }}</option></select>
                <select v-model="filters.brand" :aria-label="labels.brand"><option value="">{{ labels.brand }}</option><option v-for="item in config.brands" :key="item.id" :value="item.id">{{ item.name }}</option></select>
                <select v-model="filters.status" :aria-label="labels.status"><option value="">{{ labels.status }}</option><option v-for="(label, key) in config.statuses" :key="key" :value="key">{{ label }}</option></select>
                <button class="btn btn-light" type="button" @click="reset"><order-icon name="refresh"/> {{ labels.reset }}</button>
                <button class="btn btn-primary" type="submit"><order-icon name="filter"/> {{ labels.filter }}</button>
            </form>
            <p v-if="actionError" class="sku-alert" role="alert">{{ actionError }}</p>
            <div class="sku-table">
                <table>
                    <thead>
                        <tr><th><input type="checkbox" :checked="allChecked" :indeterminate.prop="someChecked" :disabled="loading || !rows.some(row => row.barcode)" :aria-label="labels.select_page" @change="togglePage"><span class="sku-mobile-select">{{ labels.select_page }}</span></th>
                            <th>{{ labels.product }}</th><th>{{ labels.sku }}</th><th>{{ labels.barcode }}</th><th>{{ labels.actions }}</th></tr>
                    </thead>
                    <tbody v-if="loading">
                        <tr v-for="n in 6" :key="n" aria-hidden="true"><td v-for="col in 5" :key="col"><span class="sku-skeleton"></span></td></tr>
                    </tbody>
                    <tbody v-else-if="loadError"><tr><td colspan="5" class="sku-empty">
                        <p role="alert">{{ loadError }}</p><button class="btn sku-outline" @click="load(page, true)">{{ labels.retry }}</button>
                    </td></tr></tbody>
                    <tbody v-else>
                        <tr v-for="row in rows" :key="row.id">
                            <td><input type="checkbox" :checked="selected.has(row.id)" :disabled="!row.barcode" :aria-label="labels.select_product + ' ' + row.name" @change="toggle(row)"></td>
                            <td><div class="sku-product"><span class="sku-thumb">
                                <img v-if="row.image" :src="row.image" alt="" width="52" height="44" loading="lazy" @error="row.image = null">
                                <order-icon v-else name="box"/>
                            </span><strong>{{ row.name }}</strong></div></td>
                            <td><bdi v-if="row.sku" class="sku-chip">{{ row.sku }}</bdi><span v-else>—</span></td>
                            <td><div v-if="row.barcode" class="sku-code"><barcode :symbol="row.barcode" :sku="row.sku"/><bdi>{{ row.sku }}</bdi></div><span v-else class="sku-unavailable">{{ labels.unsupported }}</span></td>
                            <td><div class="sku-actions sku-row-actions">
                                <button class="btn sku-outline" type="button" :disabled="!row.barcode || busy" @click="print('selected', row)"><order-icon name="print"/> {{ labels.print }}</button>
                                <button class="btn btn-light" type="button" :disabled="!row.barcode" :aria-label="labels.view + ' ' + row.name" :title="labels.view" @click="openSettings(row)"><order-icon name="eye"/></button>
                            </div></td>
                        </tr>
                        <tr v-if="!rows.length"><td colspan="5" class="sku-empty">{{ labels.empty }}</td></tr>
                    </tbody>
                </table>
            </div>
            <div v-if="!loading && !loadError && total" class="sku-pagination">
                <button class="btn btn-light" :disabled="page <= 1" @click="load(page - 1)">{{ labels.previous }}</button>
                <span>{{ tr('page', { page: number(page), last: number(last) }) }}</span>
                <button class="btn btn-light" :disabled="page >= last" @click="load(page + 1)">{{ labels.next }}</button>
            </div>
            <aside v-if="selected.size" class="sku-bulk">
                <strong aria-live="polite"><order-icon name="check"/> {{ tr('selected', { count: number(selected.size) }) }}</strong>
                <div class="sku-actions">
                    <button class="btn sku-outline" :disabled="busy" @click="print()"><order-icon name="print"/> {{ labels.print_selected }} ({{ number(selected.size) }})</button>
                    <button class="btn sku-outline" :disabled="!total || busy || loading || !!loadError" @click="confirmDialog.showModal()">{{ labels.print_all }} ({{ number(total) }})</button>
                    <button class="btn sku-outline" :disabled="busy" @click="exportSkus"><order-icon name="download"/> {{ labels.export }}</button>
                    <button class="btn sku-clear" @click="clear"><order-icon name="close"/> {{ labels.clear }}</button>
                </div>
            </aside>
            <dialog ref="confirmDialog" class="sku-confirm" aria-labelledby="sku-confirm-title">
                <h2 id="sku-confirm-title">{{ labels.print_all }}</h2>
                <p>{{ tr('confirm_all', { count: number(total) }) }}</p>
                <div class="sku-actions"><button class="btn btn-light" @click="confirmDialog.close()">{{ labels.cancel }}</button>
                    <button class="btn btn-primary" @click="confirmDialog.close(); print('matching')">{{ labels.confirm }}</button></div>
            </dialog>
            <dialog ref="editor" class="sku-drawer" aria-labelledby="sku-settings-title">
                <header><h2 id="sku-settings-title">{{ activeProduct ? labels.view : labels.settings }}</h2>
                    <button type="button" class="btn btn-light" :aria-label="labels.close" @click="editor.close()"><order-icon name="close"/></button></header>
                <form @submit.prevent="saveSettings">
                    <div class="sku-settings-body">
                        <div class="sku-preview">
                            <div v-if="sample && moduleSize >= config.minModule && labelHeight <= settings.height" class="sku-preview-label" :style="previewStyle">
                                <img v-if="settings.show_logo" :src="config.logo" alt="" class="sku-preview-logo">
                                <strong v-if="settings.show_name" class="sku-preview-name">{{ sample.name }}</strong>
                                <bdi v-if="settings.show_sku" class="sku-preview-text">{{ labels.sku }} {{ sample.sku }}</bdi>
                                <barcode :symbol="sample.barcode" :sku="sample.sku" :height="settings.barcode_height" :module="moduleSize"/>
                                <bdi v-if="settings.show_text" class="sku-preview-text">{{ sample.sku }}</bdi>
                            </div>
                            <p v-else>{{ !sample ? labels.no_sample : labelHeight > settings.height ? labels.height_error : labels.fit_preview }}</p>
                        </div>
                        <div class="sku-settings-fields">
                            <label>{{ labels.label_size }}<select v-model="preset" @change="applyPreset"><option v-for="[w,h] in presets" :value="w+'x'+h" :key="w+'x'+h">{{ w }} × {{ h }} mm</option><option value="custom">{{ labels.custom }}</option></select></label>
                            <label>{{ labels.paper }}<select v-model="settings.paper"><option value="a4">{{ labels.a4 }}</option><option value="thermal">{{ labels.thermal }}</option></select></label>
                            <label v-if="preset === 'custom'">{{ labels.width }}<input type="number" required min="25" max="194" step="any" v-model.number="settings.width"></label>
                            <label v-if="preset === 'custom'">{{ labels.height }}<input type="number" required min="20" max="281" step="any" v-model.number="settings.height"></label>
                            <label>{{ labels.barcode_height }}<input type="number" required min="6" max="80" step="any" v-model.number="settings.barcode_height"></label>
                            <label>{{ labels.margin }}<input type="number" required min="0" max="12" step="any" v-model.number="settings.margin"></label>
                            <label>{{ labels.alignment }}<select v-model="settings.alignment"><option v-for="align in ['start','center','end']" :key="align" :value="align">{{ labels[align] }}</option></select></label>
                            <label>{{ labels.copies }}<input type="number" required min="1" max="100" v-model.number="settings.copies"></label>
                        </div>
                        <div class="sku-toggles"><label v-for="key in toggles" :key="key"><input type="checkbox" v-model="settings[key]"> {{ labels[key] }}</label></div>
                        <details v-if="selected.size" class="sku-copies">
                            <summary>{{ labels.individual_copies }}</summary>
                            <label v-for="[id, row] in selected" :key="id"><span>{{ row.name }} <bdi>{{ row.sku }}</bdi></span>
                                <input type="number" min="1" max="100" :placeholder="labels.use_default" v-model.number="quantities[id]"></label>
                        </details>
                        <p v-if="feedback" role="status">{{ feedback }}</p>
                        <p v-if="actionError" class="sku-alert" role="alert">{{ actionError }}</p>
                    </div>
                    <footer class="sku-actions">
                        <button class="btn sku-outline" type="submit">{{ labels.save }}</button>
                        <button v-if="sample" class="btn btn-primary" type="button" :disabled="busy" @click="print('selected', activeProduct || (selected.size ? null : sample))">{{ labels.print_preview }}</button>
                    </footer>
                </form>
            </dialog>
        </div>`},P=document.getElementById("sku-barcode-workspace");P&&(P.removeAttribute("aria-busy"),ae(re,{config:JSON.parse(document.getElementById("sku-barcode-config").textContent)}).mount(P));
