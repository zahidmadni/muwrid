import"./vue.esm-bundler-tQXDEWSY.js";import{c as Q,a as B,r as de}from"./api-CVzQe9es.js";import{F as ue}from"./FilterDrawer-HI-m9mgc.js";import{r as W,d as ee,o as te,a as r,b as A,w as be,c as pe}from"./runtime-dom.esm-bundler-CR9juz1X.js";const me={props:{record:{type:Object,required:!0},formFields:Array,warehouseCreateUrl:String,labels:{type:Object,required:!0},icons:{type:Object,required:!0},options:Object,optionError:String,errors:{type:Object,required:!0},saving:Boolean},emits:["save","close","retry"],setup(l,{emit:w}){const c=r(),n=W(l.formFields?{...Object.fromEntries(l.formFields.map(t=>[t.key,l.record[t.key]??""])),active:l.record.active??!0}:{name:l.record.name??"",code:l.record.code??"",country_id:l.record.country_id??"",city_id:l.record.city_id??"",contact_person:l.record.contact_person??"",contact_mobile:E(l.record.contact_mobile??""),email:l.record.email??"",address:l.record.address??"",active:l.record.active??!0}),_=A(()=>l.options?.cities.filter(t=>String(t.country_id)===String(n.country_id))??[]),s=t=>l.errors[t]?.[0];let b=!1;function E(t){const i=t.replace(/[٠-٩۰-۹]/g,u=>String(u.charCodeAt(0)-(u<="٩"?1632:1776)));return(i.trimStart().startsWith("+")?"+":"")+i.replace(/[^0-9]/g,"")}function h(t){const i=t.target,u=E(i.value.slice(0,i.selectionStart)).length,m=E(i.value);i.value!==m&&(i.value=m,i.setSelectionRange(u,u)),n.contact_mobile=m}function k(t){if(l.saving){t.preventDefault();return}w("close")}function q(t){if(t.target!==c.value)return!1;const{left:i,top:u,right:m,bottom:g}=c.value.getBoundingClientRect();return t.clientX<i||t.clientX>m||t.clientY<u||t.clientY>g}function p(t){b=q(t)}function d(t){b&&q(t)&&k(t),b=!1}return ee(()=>c.value.showModal()),te(()=>c.value.close()),{dialog:c,fields:n,cities:_,field:s,updateMobile:h,dismiss:k,recordPointerStart:p,dismissBackdrop:d}},template:`
        <dialog ref="dialog" class="warehouse-form-dialog" data-dialog-manual-dismiss aria-labelledby="warehouse-form-title"
            @cancel.prevent="dismiss" @pointerdown="recordPointerStart" @click.self="dismissBackdrop">
            <header class="dialog-heading">
                <h2 id="warehouse-form-title">{{ record.id ? labels.edit_record : labels.create }}</h2>
                <button type="button" class="icon-button" :aria-label="labels.close" :disabled="saving" @click="$emit('close')" v-html="icons.close"></button>
            </header>

            <form class="form-stack" @submit.prevent="$emit('save', {...fields})" :aria-busy="saving">
                <p v-if="optionError" role="alert" class="text-danger">{{ optionError }} <button class="btn btn-light" type="button" @click="$emit('retry')">{{ labels.retry }}</button></p>
                <p v-else-if="!options" role="status">{{ labels.loading }}</p>
                <p v-if="warehouseCreateUrl && options?.warehouses?.length === 0" role="status">
                    {{ labels.create_warehouse_first }} <a class="text-link" :href="warehouseCreateUrl">{{ labels.add_warehouse }}</a>
                </p>
                <p v-if="errors.form" class="text-danger" role="alert">{{ errors.form[0] }}</p>

                <div v-if="formFields" class="form-grid">
                    <label v-for="definition in formFields" :key="definition.key">
                        <span>{{ labels[definition.label] }} <span v-if="definition.required" aria-hidden="true">*</span></span>
                        <select v-if="definition.options" v-model="fields[definition.key]" :name="definition.key" :required="definition.required" :disabled="!options">
                            <option value="">{{ labels[definition.placeholder] }}</option>
                            <option v-for="option in options?.[definition.options]" :key="option.id" :value="option.id">{{ option.label }}</option>
                        </select>
                        <input v-else v-model="fields[definition.key]" :name="definition.key" :maxlength="definition.max" :dir="definition.dir"
                            :required="definition.required" :autofocus="definition === formFields[0]">
                        <small v-if="field(definition.key)" class="text-danger">{{ field(definition.key) }}</small>
                    </label>
                </div>
                <div v-else class="form-grid">
                    <label>
                        <span>{{ labels.name }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.name" name="name" :placeholder="labels.enter_name" maxlength="160" required autofocus>
                        <small v-if="field('name')" class="text-danger">{{ field('name') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.code }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.code" name="code" :placeholder="labels.enter_code" maxlength="40" required>
                        <small v-if="field('code')" class="text-danger">{{ field('code') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.country }} <span aria-hidden="true">*</span></span>
                        <select v-model="fields.country_id" name="country_id" :disabled="!options" required @change="fields.city_id = ''">
                            <option value="">{{ labels.choose_country }}</option>
                            <option v-for="country in options?.countries" :key="country.id" :value="country.id">{{ country.label }}</option>
                        </select>
                        <small v-if="field('country_id')" class="text-danger">{{ field('country_id') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.city }} <span aria-hidden="true">*</span></span>
                        <select v-model="fields.city_id" name="city_id" :disabled="!options || !fields.country_id" required>
                            <option value="">{{ labels.choose_city }}</option>
                            <option v-for="city in cities" :key="city.id" :value="city.id">{{ city.label }}</option>
                        </select>
                        <small v-if="field('city_id')" class="text-danger">{{ field('city_id') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.contact_person }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.contact_person" name="contact_person" :placeholder="labels.enter_person" maxlength="160" required>
                        <small v-if="field('contact_person')" class="text-danger">{{ field('contact_person') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.contact_mobile }} <span aria-hidden="true">*</span></span>
                        <input :value="fields.contact_mobile" type="tel" inputmode="tel" pattern="\\+?[0-9]{7,15}" dir="ltr" name="contact_mobile" :placeholder="labels.enter_mobile" maxlength="32" required @input="updateMobile">
                        <small v-if="field('contact_mobile')" class="text-danger">{{ field('contact_mobile') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.email }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.email" type="email" dir="ltr" name="email" :placeholder="labels.enter_email" maxlength="254" required>
                        <small v-if="field('email')" class="text-danger">{{ field('email') }}</small>
                    </label>
                    <label>
                        <span>{{ labels.warehouse_address }} <span aria-hidden="true">*</span></span>
                        <input v-model="fields.address" name="address" :placeholder="labels.enter_address" maxlength="255" required>
                        <small v-if="field('address')" class="text-danger">{{ field('address') }}</small>
                    </label>
                </div>
                <label v-if="record.id" class="checkbox-label"><input v-model="fields.active" type="checkbox" name="active"> {{ labels.active }}</label>
                <div><button class="btn btn-primary" type="submit" :disabled="saving || !options || options?.warehouses?.length === 0"><span v-html="icons.check"></span> {{ labels.submit }}</button></div>
            </form>
        </dialog>
    `},fe={props:{meta:{type:Object,required:!0},labels:{type:Object,required:!0},loading:Boolean},emits:["change"],setup(l){return{numbers:A(()=>{const{current_page:c,last_page:n}=l.meta,_=[...new Set([1,c-1,c,c+1,n])].filter(s=>s>=1&&s<=n).sort((s,b)=>s-b);return _.flatMap((s,b)=>b&&s-_[b-1]>1?[`gap-${s}`,s]:[s])})}},template:`
        <nav v-if="meta.last_page > 1" class="warehouse-pagination" :aria-label="labels.pagination">
            <button class="btn btn-light btn-small" type="button" :disabled="loading || meta.current_page === 1" @click="$emit('change', meta.current_page - 1)">{{ labels.previous }}</button>
            <template v-for="page in numbers" :key="page">
                <span v-if="typeof page === 'string'" aria-hidden="true">…</span>
                <button v-else class="btn btn-small" :class="page === meta.current_page ? 'btn-primary' : 'btn-light'" type="button"
                    :aria-current="page === meta.current_page ? 'page' : undefined" :disabled="loading" @click="$emit('change', page)">{{ page }}</button>
            </template>
            <button class="btn btn-light btn-small" type="button" :disabled="loading || meta.current_page === meta.last_page" @click="$emit('change', meta.current_page + 1)">{{ labels.next }}</button>
        </nav>
    `},ve={components:{FilterDrawer:ue,WarehouseForm:me,WarehousePagination:fe},props:{config:{type:Object,required:!0}},setup({config:l}){const{columns:w,filterFields:c,labels:n,canManage:_,urls:s,icons:b}=l,E=Object.fromEntries(Object.entries(w).filter(([e])=>e!=="name")),h=new URLSearchParams(window.location.search),k=r(h.get("q")??""),q={active:"",...Object.fromEntries(c.map(e=>[e.key,""]))},p=W({...q}),d=W({...p}),t=r(Object.hasOwn(w,h.get("sort"))?h.get("sort"):"name"),i=r(h.get("direction")==="desc"?"desc":"asc"),u=r([]),m=r({current_page:1,last_page:1,from:1}),g=r(!0),F=r(""),x=r(""),y=W(new Set),O=r(l.editor),$=r(null),R=r(""),S=r({}),P=r(!1),j=A(()=>[...k.value.trim()].length>=3?k.value.trim():""),X=A(()=>Object.values(p).filter(e=>e!=="").length),Y=e=>($.value?.[e.options]??[]).filter(a=>!e.dependsOn||!d[e.dependsOn]||String(a[e.dependsOn])===String(d[e.dependsOn]));let T,I,U,z=null,C=1;const H=(e,a=j.value)=>({q:a,sort:t.value==="name"&&i.value==="asc"?"":t.value,direction:i.value==="asc"?"":i.value,page:e>1?e:""}),L=e=>document.dispatchEvent(new CustomEvent("success-toast",{detail:e})),N=e=>`${s.index.replace(/\/$/,"")}/${e}`,M=(e,a={})=>de(e,{csrfToken:l.csrf,...a}),J=()=>{const e=X.value||(z??j.value)?1:m.value.current_page;window.history.replaceState(window.history.state,"",Q(s.index,H(e,"")))};async function f(e){C=e,clearTimeout(U),T?.abort();const a=new AbortController;T=a;const o=j.value;g.value=!0,F.value="";try{const v=await M(Q(s.index,{...H(e,o),...p}),{signal:a.signal});if(a.signal.aborted)return;if(e>v.meta.last_page){await f(v.meta.last_page);return}u.value=v.data,m.value=v.meta,z=o,O.value||J()}catch(v){a.signal.aborted||(F.value=B(v,n))}finally{a.signal.aborted||(g.value=!1)}}be(j,e=>{clearTimeout(U),T?.abort(),!(e===z&&!g.value&&!F.value)&&(C=1,F.value="",g.value=!0,U=setTimeout(()=>f(1),250))});function ae(e){i.value=t.value===e&&i.value==="asc"?"desc":"asc",t.value=e,f(1)}function le(){Object.assign(d,p),D()}function ie(e){for(const a of c.filter(o=>o.dependsOn===e.key))Y(a).some(o=>String(o.id)===String(d[a.key]))||(d[a.key]="")}function G(){Object.keys(p).every(e=>p[e]===d[e])||(Object.assign(p,d),f(1))}function ne(){Object.assign(d,q),G()}function D(){$.value||I||(R.value="",I=M(s.options).then(e=>{$.value=e}).catch(e=>{R.value=B(e,n)}).finally(()=>{I=null}))}function se(e={}){S.value={},x.value="",O.value=e,D()}function K(){O.value=null,S.value={},l.editor&&J()}async function oe(e){if(P.value)return;P.value=!0,S.value={};const a=O.value.id;try{await M(a?N(a):s.index,{method:a?"PUT":"POST",body:e}),K(),L(n.saved),await f(a?C:1)}catch(o){S.value=o.status===422&&Object.keys(o.errors).length?o.errors:{form:[B(o,n)]}}finally{P.value=!1}}async function re(e){if(!y.has(e.id)){y.add(e.id),x.value="";try{const{data:a}=await M(`${N(e.id)}/status`,{method:"PATCH",body:{active:!e.active}}),o=u.value.find(v=>v.id===a.id);o&&(o.active=a.active),L(n.saved),await f(C)}catch(a){x.value=B(a,n)}finally{y.delete(e.id)}}}async function ce(e){if(!(y.has(e.id)||!window.confirm(n.confirm_delete.replace(":name",()=>e.name)))){y.add(e.id),x.value="";try{await M(N(e.id),{method:"DELETE"}),L(n.deleted),await f(C)}catch(a){x.value=B(a,n)}finally{y.delete(e.id)}}}return ee(()=>{f(Math.max(1,Number.parseInt(h.get("page"),10)||1)),O.value&&D()}),te(()=>{T?.abort(),clearTimeout(U)}),{labels:n,icons:b,canManage:_,columns:w,dataColumns:E,query:k,search:j,sort:t,direction:i,rows:u,meta:m,loading:g,listError:F,actionError:x,changing:y,editor:O,options:$,optionError:R,formErrors:S,saving:P,draftFilters:d,filterCount:X,filterFields:c,filterOptions:Y,load:f,orderBy:ae,openFilters:le,changeFilter:ie,applyFilters:G,resetFilters:ne,startEditing:se,closeEditor:K,loadOptions:D,save:oe,changeStatus:re,remove:ce}},template:`
        <section class="panel warehouse-directory" :aria-label="labels.title">
            <div class="warehouse-toolbar">
                <form class="warehouse-search" role="search" @submit.prevent="load(1)">
                    <input v-model="query" type="search" name="q" minlength="3" maxlength="160" :placeholder="labels.search_table" :aria-label="labels.search_table">
                </form>
                <div class="warehouse-filters">
                    <FilterDrawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply_filters"
                        :reset-label="labels.reset" :active-count="filterCount" @open="openFilters" @apply="applyFilters" @reset="resetFilters">
                        <p v-if="optionError" role="alert" class="text-danger">{{ optionError }}
                            <button class="btn btn-light btn-small" type="button" @click="loadOptions">{{ labels.retry }}</button>
                        </p>
                        <label>
                            {{ labels.status }}
                            <select v-model="draftFilters.active">
                                <option value="">{{ labels.all_statuses }}</option>
                                <option value="1">{{ labels.active }}</option>
                                <option value="0">{{ labels.inactive }}</option>
                            </select>
                        </label>
                        <label v-for="field in filterFields" :key="field.key">
                            {{ labels[field.label] }}
                            <select v-model="draftFilters[field.key]" :disabled="!options" @change="changeFilter(field)">
                                <option value="">{{ labels[field.all] }}</option>
                                <option v-for="option in filterOptions(field)" :key="option.id" :value="option.id">{{ option.label }}</option>
                            </select>
                        </label>
                    </FilterDrawer>
                    <button v-if="canManage" class="btn btn-primary warehouse-create" type="button" @click="startEditing()"><span class="warehouse-create-icon" aria-hidden="true" v-html="icons.plus"></span> {{ labels.create }}</button>
                </div>
            </div>
            <p v-if="actionError || listError" class="warehouse-message text-danger" role="alert">{{ actionError || listError }}
                <button v-if="listError" class="btn btn-light btn-small" type="button" @click="load(meta.current_page)">{{ labels.retry }}</button>
            </p>
            <div class="table-wrap" :aria-busy="loading">
                <table class="warehouse-table" :class="'warehouse-table--' + config.section">
                    <colgroup>
                        <col class="warehouse-column-number">
                        <col v-for="(_, column) in columns" :key="column" :class="'warehouse-column-' + column">
                        <col class="warehouse-column-status">
                        <col v-if="canManage" class="warehouse-column-actions">
                    </colgroup>
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th v-for="(_, column) in columns" :key="column" scope="col" :aria-sort="column === sort ? (direction === 'asc' ? 'ascending' : 'descending') : undefined">
                                <button class="warehouse-sort" type="button" @click="orderBy(column)">
                                    <span>{{ labels['table_' + column] }}</span><span class="warehouse-sort-icon" v-html="icons.sort"></span>
                                </button>
                            </th>
                            <th scope="col">{{ labels.status }}</th>
                            <th v-if="canManage" scope="col">{{ labels.actions }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, index) in rows" :key="row.id">
                            <td>{{ meta.from + index }}</td>
                            <th scope="row"><bdi class="warehouse-cell-value" :title="row.name">{{ row.name }}</bdi></th>
                            <td v-for="(key, column) in dataColumns" :key="column"><bdi class="warehouse-cell-value" :title="row[key] ?? undefined">{{ row[key] ?? '—' }}</bdi></td>
                            <td>
                                <button v-if="canManage" class="warehouse-switch" type="button" role="switch" :aria-checked="row.active"
                                    :aria-label="labels.status_for.replace(':name', () => row.name)" :disabled="changing.has(row.id)" @click="changeStatus(row)"></button>
                                <template v-else>{{ row.active ? labels.active : labels.inactive }}</template>
                            </td>
                            <td v-if="canManage">
                                <div class="warehouse-actions">
                                    <button class="icon-button warehouse-edit" type="button" :aria-label="labels.edit" :title="labels.edit" :disabled="changing.has(row.id)" @click="startEditing(row)" v-html="icons.pencil"></button>
                                    <button class="icon-button warehouse-delete" type="button" :aria-label="labels.delete" :title="labels.delete" :disabled="changing.has(row.id)" @click="remove(row)" v-html="icons.trash"></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!rows.length"><td :colspan="Object.keys(columns).length + (canManage ? 3 : 2)">{{ loading ? labels.loading : !listError ? (search || filterCount ? labels.no_matches : labels.empty) : '' }}</td></tr>
                    </tbody>
                </table>
            </div>
            <WarehousePagination :meta="meta" :labels="labels" :loading="loading" @change="load" />
        </section>
        <WarehouseForm v-if="editor" :record="editor" :form-fields="config.formFields" :warehouse-create-url="config.urls.warehouseCreate"
            :labels="labels" :icons="icons" :options="options" :option-error="optionError"
            :errors="formErrors" :saving="saving" @close="closeEditor" @retry="loadOptions" @save="save" />
    `},V=document.getElementById("admin-warehouse"),Z=document.getElementById("admin-warehouse-data");V&&Z&&pe(ve,{config:JSON.parse(Z.textContent)}).mount(V);
