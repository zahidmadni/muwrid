import"./vue.esm-bundler-tQXDEWSY.js";import{c as Le,r as ft,u as ua}from"./api-CVzQe9es.js";import{F as pa}from"./FilterDrawer-HI-m9mgc.js";import{n as We,b,a as l,r as Fe,w as yt,d as Ke,o as Xe,c as va}from"./runtime-dom.esm-bundler-CR9juz1X.js";const ba={props:{field:String,label:String,modelValue:[String,Number,Boolean],error:String,disabled:Boolean,required:Boolean,readonly:Boolean,type:String,inputmode:String,dir:String,maxlength:[String,Number],placeholder:String},emits:["update:modelValue"],template:`
        <label class="pe-field" :class="{'pe-check':type==='checkbox'}">
            <input v-if="type==='checkbox'" :id="'product-field-'+field" type="checkbox" :checked="modelValue" :disabled="disabled"
                @change="$emit('update:modelValue',$event.target.checked)">
            <span>{{ label }}<span v-if="required" aria-hidden="true"> *</span></span>
            <textarea v-if="type==='textarea'" :id="'product-field-'+field" :value="modelValue" :dir="dir" :disabled="disabled"
                :maxlength="maxlength" :aria-invalid="Boolean(error)||undefined" :aria-describedby="error?'product-error-'+field:undefined"
                @input="$emit('update:modelValue',$event.target.value)"></textarea>
            <input v-else-if="type!=='checkbox'" :id="'product-field-'+field" :value="modelValue" :dir="dir" :inputmode="inputmode" :disabled="disabled"
                :readonly="readonly" :maxlength="maxlength" :placeholder="placeholder" :aria-required="required||undefined"
                :aria-invalid="Boolean(error)||undefined" :aria-describedby="error?'product-error-'+field:undefined"
                @input="$emit('update:modelValue',$event.target.value)">
            <small v-if="error" :id="'product-error-'+field" class="pe-error">{{ error }}</small>
        </label>
    `},ma={props:["modelValue","choices","labels","disabled","field","fallback","invalid","label"],emits:["update:modelValue"],setup(t,{emit:c}){const s=l(!1),p=l(""),f=l(null),o=l(null),v=b(()=>t.choices.find(q=>String(q.id)===String(t.modelValue))??t.fallback),r=b(()=>{const q=p.value.trim().toLocaleLowerCase();return t.choices.filter(_=>!q||`${_.name} ${_.code??""}`.toLocaleLowerCase().includes(q))});function x(){s.value=!s.value,p.value="",s.value&&We(()=>f.value?.focus())}function C(){s.value=!1,o.value?.focus()}function D(q){c("update:modelValue",q),C()}function m(q){q.preventDefault();const _=[...q.currentTarget.querySelectorAll(".product-lookup-option")],h=_.indexOf(document.activeElement),g=q.key==="ArrowDown"?h+1:h<0?_.length-1:h-1;_[Math.min(Math.max(0,g),_.length-1)]?.focus()}return{open:s,query:p,input:f,trigger:o,selected:v,matching:r,show:x,close:C,select:D,focusOption:m}},template:`
        <div class="product-lookup" @focusout="!$event.currentTarget.contains($event.relatedTarget) && (open = false)" @keydown.esc.stop="open && close()">
            <button ref="trigger" :id="'product-field-'+field" type="button" class="product-lookup-trigger"
                :aria-label="label + ': ' + (selected?.name ?? labels.select)" :aria-expanded="open" :aria-controls="'product-options-'+field"
                :aria-invalid="invalid || undefined" :disabled="disabled" @click="show">
                <span>{{ selected?.name ?? labels.select }}</span><span aria-hidden="true">⌄</span>
            </button>
            <div v-if="open" class="product-lookup-menu" :id="'product-options-'+field" @keydown.down="focusOption" @keydown.up="focusOption">
                <input ref="input" v-model="query" type="search" :placeholder="labels.search" :aria-label="labels.search">
                <div class="product-lookup-list">
                    <button v-if="modelValue && !query" type="button" class="product-lookup-option" @click="select('')">{{ labels.clear }}</button>
                    <button v-for="choice in matching" :key="choice.id" type="button" class="product-lookup-option"
                        :aria-pressed="String(choice.id) === String(modelValue)" @click="select(choice.id)">
                        <span>{{ choice.name }}</span><small v-if="choice.code">{{ labels.vendor_reference }} {{ choice.code }} · {{ labels.vendor_eligible }}</small>
                    </button>
                    <p v-if="!matching.length">{{ labels.no_matches }}</p>
                </div>
            </div>
        </div>
    `},fa={props:["items","labels","copy","disabled","error","productName","legacyImage"],emits:["add","move","remove","replace"],setup(t,{emit:c}){const s=l(null),p=l(null),f=l(null),o=l(null);function v(C=null){p.value=C,s.value.click()}function r(C){const D=[...C.target.files];p.value===null?c("add",D):D[0]&&c("replace",p.value,D[0]),C.target.value=""}function x(C,D){if(t.disabled)return;const m=[...C.dataTransfer.files];m.length&&D===null?c("add",m):m.length&&D!==null?c("replace",D,m[0]):f.value!==null&&D!==null&&c("move",f.value,D),f.value=null,o.value=null}return{picker:s,dragging:f,over:o,choose:v,picked:r,drop:x}},template:`
        <input ref="picker" type="file" multiple accept="image/jpeg,image/png,image/webp" hidden :disabled="disabled" @change="picked">
        <p v-if="error" class="pe-error" role="alert">{{ error }}</p>
        <div class="pe-media-grid" :class="{'pe-media-empty':!items.length && !legacyImage}">
            <figure v-if="!items.length && legacyImage" class="pe-media-tile">
                <img :src="legacyImage" :alt="productName || copy.alt_name"><span class="pe-primary">{{ copy.primary }}</span>
            </figure>
            <figure v-for="(image,index) in items" :key="image.key" class="pe-media-tile" :class="{'pe-media-over':over===index}"
                :draggable="!disabled" @dragstart="dragging=index; $event.dataTransfer.setData('text/plain', String(index))"
                @dragend="dragging=null; over=null" @dragover.prevent="over=index" @dragleave="over=null" @drop.prevent="drop($event,index)">
                <img :src="image.url" :alt="productName || copy.alt_name">
                <span v-if="index===0" class="pe-primary">{{ copy.primary }}</span>
                <details v-if="!disabled" class="pe-media-menu">
                    <summary :aria-label="copy.more_fields">⋯</summary>
                    <div>
                        <button v-if="index>0" type="button" @click="$emit('move',index,0)">{{ labels.set_primary }}</button>
                        <button v-if="index>1" type="button" @click="$emit('move',index,index-1)">{{ labels.move_up }}</button>
                        <button v-if="index<items.length-1" type="button" @click="$emit('move',index,index+1)">{{ labels.move_down }}</button>
                        <button type="button" @click="choose(index)">{{ copy.replace }}</button>
                        <button type="button" @click="$emit('remove',index)">{{ labels.remove }}</button>
                    </div>
                </details>
            </figure>
            <button v-if="items.length<8 && !disabled" type="button" class="pe-media-add" :class="{'pe-media-over':over==='add'}"
                @click="choose()" @dragover.prevent="over='add'" @dragleave="over=null" @drop.prevent="drop($event,null)">
                <span aria-hidden="true">+</span>
                <strong>{{ items.length || legacyImage ? copy.add_media : copy.drop_media }}</strong>
                <small v-if="!items.length && !legacyImage">{{ copy.media_hint }}</small>
            </button>
        </div>
        <small v-if="items.length" class="pe-help">{{ copy.media_hint }}</small>
        <p v-if="!items.length && !legacyImage && disabled">{{ labels.no_images }}</p>
    `},ya={props:["copy","product","expanded"],template:`
        <div class="pe-preview" :class="{'pe-preview-expanded':expanded}">
            <div class="pe-preview-image">
                <img v-if="product.image" :src="product.image" :alt="product.name || copy.alt_name">
                <svg v-else aria-hidden="true" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.4">
                    <rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>
                </svg>
            </div>
            <div class="pe-preview-copy">
                <small v-if="product.category">{{ product.category }}</small>
                <strong dir="auto">{{ product.name || copy.information }}</strong>
                <b>{{ product.price || copy.no_price }}</b>
                <small v-if="product.variantCount">{{ product.variantCount }} · {{ copy.variant_count }}</small>
                <small v-if="product.brand">{{ product.brand }}</small>
                <template v-if="expanded">
                    <p v-if="product.description" class="pe-preview-description" dir="auto" v-html="product.description"></p>
                    <p>{{ product.available ? copy.available : copy.unavailable }}</p>
                    <p v-for="line in product.packaging" :key="line">{{ line }}</p>
                    <ul v-if="product.variants.length" class="pe-preview-variants"><li v-for="variant in product.variants" :key="variant">{{ variant }}</li></ul>
                </template>
            </div>
        </div>
    `},_t=100;function ga(){const t=crypto.getRandomValues(new Uint8Array(16));t[6]=t[6]&15|64,t[8]=t[8]&63|128;const c=Array.from(t,s=>s.toString(16).padStart(2,"0")).join("");return[c.slice(0,8),c.slice(8,12),c.slice(12,16),c.slice(16,20),c.slice(20)].join("-")}function kt(t){return JSON.stringify(t.map(({name:c,value:s})=>[c.trim().toLocaleLowerCase(),s.trim().toLocaleLowerCase()]).sort())}function ha(t){const c=new Map;for(const s of t.filter(p=>p.enabled))for(const{name:p,value:f}of s.options)c.has(p)||c.set(p,new Set),c.get(p).add(f);return[...c].slice(0,3).map(([s,p])=>({name:s,values:[...p].join(", ")}))}const _a={props:["rows","stock","media","copy","labels","permissions","disabled","stockDisabled","vendor","errors"],setup(t){const c=l(ha(t.rows)),s=l([]),p=l(!t.rows.length),f=l(""),o=l(t.permissions.stock?"stock":"enabled"),v=l(""),r=b(()=>[...t.permissions.cost?["vendor_cost"]:[],...t.permissions.price&&!t.vendor?["price"]:[],...t.permissions.stock?["stock"]:[],"enabled"]),x=h=>[...new Map(h.split(/[,،\n]/).map(g=>g.trim()).filter(Boolean).map(g=>[g.toLocaleLowerCase(),g])).values()],C=h=>h.options.map(g=>g.value).join(" / "),D=b(()=>t.rows.length>0&&s.value.length===t.rows.length);function m(){f.value="";const h=c.value.map(S=>({name:S.name.trim(),values:x(S.values)}));if(h.length===0||h.some(S=>!S.name||!S.values.length||S.name.length>60||S.values.some(j=>j.length>60))||new Set(h.map(S=>S.name.toLocaleLowerCase())).size!==h.length||h.reduce((S,j)=>S*j.values.length,1)>_t){f.value=t.copy.variant_limit;return}const N=new Set(t.rows.map(S=>kt(S.options))),M=h.reduce((S,{name:j,values:J})=>S.flatMap($=>J.map(B=>[...$,{name:j,value:B}])),[[]]).filter(S=>!N.has(kt(S)));if(t.rows.length+M.length>_t){f.value=t.copy.variant_limit;return}for(const S of M)t.rows.push({id:ga(),options:S,enabled:!0,image_id:null});p.value=!1}function q(h){if(h.sku){h.enabled=!1;return}t.rows.splice(t.rows.indexOf(h),1),delete t.stock[h.id],s.value=s.value.filter(g=>g!==h.id)}function _(){if(!(o.value==="stock"?t.stockDisabled:t.disabled))for(const h of t.rows.filter(g=>s.value.includes(g.id)))o.value==="stock"?t.stock[h.id]=v.value:o.value==="enabled"?h.enabled=v.value==="true":h[o.value]=v.value}return{options:c,selected:s,showOptions:p,error:f,bulkField:o,bulkValue:v,editableColumns:r,optionValues:x,variantName:C,all:D,generate:m,remove:q,apply:_}},template:`
        <div class="pe-variant-options">
            <div v-for="(option,index) in options" :key="index">
                <template v-if="showOptions">
                    <label>{{ copy.option_name }}<input v-model="option.name" maxlength="60" :disabled="disabled"></label>
                    <label>{{ copy.option_values }}<input v-model="option.values" :disabled="disabled"></label>
                    <button v-if="!disabled" class="btn btn-light btn-small" type="button" @click="options.splice(index,1)">{{ labels.remove }}</button>
                </template>
                <template v-else><strong>{{ option.name }}</strong><span v-for="value in optionValues(option.values)" :key="value" class="pe-chip">{{ value }}</span></template>
            </div>
            <div v-if="!disabled" class="pe-inline-actions">
                <button v-if="showOptions && options.length<3" type="button" class="btn pe-soft" @click="options.push({name:'',values:''})">+ {{ copy.add_option }}</button>
                <button v-if="!showOptions" type="button" class="btn pe-soft" @click="showOptions=true">{{ copy.edit_options }}</button>
                <button v-else-if="options.length" type="button" class="btn btn-light" @click="generate">{{ copy.generate }}</button>
            </div>
        </div>
        <p v-if="error" class="pe-error" role="alert">{{ error }}</p>
        <p v-if="!rows.length" class="pe-help">{{ copy.variant_empty }}</p>
        <p v-else-if="rows.some(row=>row.sku) && showOptions" class="pe-help">{{ copy.older_variants_retained }}</p>
        <div v-if="selected.length && (!disabled || !stockDisabled)" class="pe-variant-bulk">
            <select v-model="bulkField" :aria-label="copy.more_fields" @change="bulkValue=''">
                <option v-for="field in editableColumns" :key="field" :value="field" :disabled="field==='stock' ? stockDisabled : disabled">
                    {{ field==='stock' ? copy.stock : field==='enabled' ? copy.status : labels.fields[field] }}
                </option>
            </select>
            <select v-if="bulkField==='enabled'" v-model="bulkValue" :aria-label="copy.status">
                <option value="true">{{ copy.variant_enabled }}</option><option value="false">{{ copy.variant_disabled }}</option>
            </select>
            <input v-else v-model="bulkValue" :inputmode="bulkField==='stock'?'numeric':'decimal'" :aria-label="bulkField==='stock'?copy.stock:labels.fields[bulkField]">
            <button class="btn btn-light" type="button" :disabled="bulkValue===''" @click="apply">{{ copy.apply_selected }} ({{ selected.length }})</button>
        </div>
        <div v-if="rows.length" class="pe-variant-table" tabindex="0" role="region" :aria-label="copy.variants">
            <table>
                <thead><tr>
                    <th v-if="!disabled || !stockDisabled"><input type="checkbox" :checked="all" :aria-label="copy.select_all" @change="selected=$event.target.checked ? rows.map(row=>row.id) : []"></th>
                    <th>{{ copy.variant }}</th><th>{{ labels.fields.vendor_sku }}</th>
                    <th v-if="permissions.cost">{{ copy.cost }}</th><th>{{ copy.price }}</th>
                    <th v-if="permissions.stock">{{ copy.stock }}</th><th>{{ copy.more_fields }}</th>
                </tr></thead>
                <tbody><tr v-for="(row,index) in rows" :key="row.id">
                    <td v-if="!disabled || !stockDisabled"><input v-model="selected" type="checkbox" :value="row.id" :aria-label="variantName(row)"></td>
                    <td><div class="pe-variant-name">
                        <img v-if="media.find(item=>item.key===row.image_id)" :src="media.find(item=>item.key===row.image_id).url" alt="">
                        <span><strong>{{ variantName(row) }}</strong><small v-if="!row.enabled">{{ copy.variant_disabled }}</small></span>
                    </div></td>
                    <td><input v-model="row.vendor_sku" :disabled="disabled" :aria-label="variantName(row)+' '+labels.fields.vendor_sku" maxlength="100"></td>
                    <td v-if="permissions.cost"><input v-model="row.vendor_cost" :disabled="disabled" inputmode="decimal" :aria-label="variantName(row)+' '+copy.cost"></td>
                    <td><input v-if="permissions.price && !vendor" v-model="row.price" :disabled="disabled" inputmode="decimal" :aria-label="variantName(row)+' '+copy.price"><span v-else>{{ row.price ?? '—' }}</span></td>
                    <td v-if="permissions.stock"><input v-model="stock[row.id]" :disabled="stockDisabled" inputmode="numeric" :aria-label="variantName(row)+' '+copy.stock"></td>
                    <td>
                       <details class="pe-variant-detail" :open="Object.keys(errors).some(key=>key.startsWith('variants.'+index+'.')) || undefined">
                           <summary>{{ copy.more_fields }}</summary>
                           <label>{{ labels.fields.sku }}<input :value="row.sku ?? copy.generated" readonly></label>
                           <label>{{ labels.fields.barcode }}<input v-model="row.barcode" dir="ltr" :disabled="disabled" maxlength="64"></label>
                           <label>{{ copy.variant_image }}<select v-model="row.image_id" :disabled="disabled">
                               <option :value="null">{{ labels.none }}</option>
                               <option v-for="(item,position) in media" :key="item.key" :value="item.key">{{ copy.media }} {{ position+1 }}</option>
                           </select></label>
                           <label v-for="field in ['weight_kg','length_cm','width_cm','height_cm']" :key="field">{{ labels.fields[field] }}
                               <input v-model="row[field]" :disabled="disabled" inputmode="decimal">
                           </label>
                           <label class="pe-check"><input type="checkbox" v-model="row.enabled" :disabled="disabled">{{ copy.variant_enabled }}</label>
                           <small v-for="(messages,key) in errors" v-show="key.startsWith('variants.'+index+'.') || key==='variant_stock.'+row.id"
                               :key="key" class="pe-error">{{ messages[0] }}</small>
                           <button v-if="!disabled && !row.sku" type="button" class="btn btn-light btn-small" @click="remove(row)">{{ labels.remove }}</button>
                       </details>
                    </td>
                </tr></tbody>
            </table>
        </div>
    `},Be=["weight_kg","length_cm","width_cm","height_cm"],wt=["vendor_remarks","admin_notes"],ze=["description_en","description_ar"],pt={vendor_id:"vendors",primary_category_id:"categories",subcategory_id:"categories",brand_id:"brands",unit_id:"units"},ka={available:!0,minimum_order:1},wa=["minimum_order","units_per_carton","stock_quantity"],xa=["vendor_sku","barcode","vendor_cost","price",...Be];function je(t){if(t===""||t===null||t===void 0||!/^\d{1,6}(?:\.\d{1,2})?$/.test(t))return null;const[c,s=""]=String(t).split(".");return Number(c)*100+Number(s.padEnd(2,"0"))}function xt(t){return t.replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replace(/\*\*([^*\n]+)\*\*/g,"<strong>$1</strong>").replace(/\*([^*\n]+)\*/g,"<em>$1</em>").replace(/^- /gm,"• ").replaceAll(`
`,"<br>")}const Sa={components:{EditorField:ba,EditorLookup:ma,EditorMedia:fa,EditorPreview:ya,EditorVariants:_a},props:["record","options","labels","permissions","vendor","errors","busy","saved","api","urls","locale","uploadProgress"],emits:["save","load-options"],setup(t,{emit:c}){const s=t.labels.editor,p=["name_en","name_ar",...ze,"sku","vendor_sku","barcode",...Object.keys(pt),"vendor_cost","price","stock_quantity","available","minimum_order","units_per_carton",...Be,...wt],f=a=>t.record[a]??ka[a]??"",o=Fe(Object.fromEntries(p.map(a=>[a,f(a)]))),v=l((t.record.gallery_ids??[]).map(a=>({key:a,url:t.record.gallery_urls?.[a]??`${t.urls.index}/${t.record.id}/images/${a}`}))),r=Fe(JSON.parse(JSON.stringify(t.record.variants??t.record.duplicate_variants??[]))),x=Fe({...t.record.variant_stock}),C=JSON.stringify(r),D=JSON.stringify(x),m=l(r.length>0),q=m.value,_=l("");let h=0;const g=l({}),N=l(t.locale==="ar"?"ar":"en"),U=b(()=>"description_"+N.value),M=l(!!o[U.value]),S=l(null),j=l(null),J=l(null),$=l(""),B=Fe({en:"",ar:""}),G=Fe({categories:[],brands:[]}),W=l(""),ee=l(""),z=l(""),u=l(!1),O=l(""),H=l(null),A=l(1),X=l(!1),te=l(""),ge=l(!1),ue=t.vendor||t.permissions.cost&&t.permissions.price,le=b(()=>t.record.approval_status??"draft"),V=b(()=>t.vendor&&le.value==="pending"),ie=b(()=>t.vendor&&t.record.requests?.some(a=>a.status==="pending")),E=b(()=>V.value||ie.value),R=b(()=>le.value==="draft"),pe=b(()=>[...t.vendor?[]:["vendor_id"],"primary_category_id","subcategory_id","brand_id"]),he=b(()=>E.value||!ue),oe=b(()=>E.value||r.length>0&&!ue),ne=b(()=>!!t.options&&!t.busy&&!u.value),xe=b(()=>({...t.errors,...g.value})),ve=b(()=>JSON.stringify(v.value.map(a=>a.key))!==JSON.stringify(t.record.gallery_ids??[])),k=b(()=>JSON.stringify(r)!==C),w=b(()=>JSON.stringify(x)!==D),L=b(()=>ve.value||k.value||w.value||m.value!==q||p.some(a=>o[a]!==f(a))),Q=b(()=>{if(!m.value)return je(o.price);const a=r.filter(i=>i.enabled).map(i=>je(i.price)).filter(i=>i>0);return a.length?Math.min(...a):null}),ae=b(()=>Q.value>0?de(Q.value):""),_e=b(()=>{const a=je(o.vendor_cost);return t.permissions.cost&&!t.vendor&&a!==null&&Q.value!==null?Q.value-a:null}),se=b(()=>[{id:"information",label:s.information,required:!0,done:["name_en","name_ar",...ze].every(a=>!!o[a].trim())},{id:"media",label:s.media,done:!!(v.value.length||t.record.legacy_image)},{id:"organization",label:s.association,required:!0,done:!!((t.vendor||o.vendor_id||t.record.id&&!R.value)&&o.primary_category_id)},{id:"identification",label:s.identification,required:!!(!m.value&&(t.vendor||o.vendor_id)),done:m.value?r.some(a=>a.enabled)&&r.filter(a=>a.enabled).every(a=>!!(a.vendor_sku?.trim()||a.sku)):!!(o.vendor_sku.trim()||!(t.vendor||o.vendor_id)&&(o.sku.trim()||o.barcode.trim()))},{id:m.value?"variants":"pricing",label:m.value?s.variants:s.pricing,required:!!(m.value||t.vendor||o.vendor_id),done:m.value?r.some(a=>a.enabled)&&r.filter(a=>a.enabled).every(a=>!t.vendor&&!o.vendor_id||a.vendor_sku&&je(a.vendor_cost)!==null||!t.permissions.cost):t.permissions.cost&&(t.vendor||o.vendor_id)?je(o.vendor_cost)!==null:!!Q.value},{id:m.value?"variants":"inventory",label:s.inventory,done:m.value?r.some(a=>a.enabled&&ce(x[a.id])):ce(o.stock_quantity)},{id:"packaging",label:s.shipping_details,required:!0,done:!!(o.unit_id&&Number(o.minimum_order)>=1)},{id:"packaging",label:Be.map(a=>t.labels.fields[a]).join(" / "),done:Be.every(a=>ce(o[a]))}]),re=b(()=>Math.round(100*se.value.filter(a=>a.done).length/se.value.length)),$e=b(()=>{const a=N.value==="ar"?o.name_ar:o.name_en;return{image:v.value[0]?.url??t.record.legacy_image,name:a||o.name_en||o.name_ar,description:xt(o[U.value]),price:ae.value,category:be("subcategory_id")||be("primary_category_id"),brand:be("brand_id"),variantCount:r.filter(i=>i.enabled).length,variants:r.filter(i=>i.enabled).map(i=>i.options.map(y=>y.value).join(" / ")),available:m.value?r.some(i=>i.enabled&&(x[i.id]==null||Number(x[i.id])>0)):o.available&&(o.stock_quantity===""||Number(o.stock_quantity)>0),packaging:[o.minimum_order!==""&&`${t.labels.fields.minimum_order} · ${o.minimum_order} ${be("unit_id")}`,o.units_per_carton!==""&&`${t.labels.fields.units_per_carton} · ${o.units_per_carton}`].filter(Boolean)}}),Ce=new Intl.NumberFormat(t.locale,{style:"currency",currency:"SAR",currencyDisplay:"code"}),Se=new Intl.DateTimeFormat(t.locale,{dateStyle:"medium",timeStyle:"short"});function ce(a){return a!==""&&a!==null&&a!==void 0}function de(a){return a===null?"—":Ce.format(a/100)}function qe(a){return a?Se.format(new Date(a)):"—"}function Oe(a){const i=pt[a],y=[...t.options?.[i]??[],...G[i]??[]];return a==="primary_category_id"?y.filter(F=>!F.parent_id):a==="subcategory_id"?y.filter(F=>String(F.parent_id)===String(o.primary_category_id)):y}function De(a){if(!o[a]||o[a]!==f(a))return null;const i={vendor_id:"vendor_name",primary_category_id:"category_name",subcategory_id:"subcategory_name",brand_id:"brand_name",unit_id:"unit_name"};return t.record[i[a]]?{name:t.record[i[a]],code:a==="vendor_id"?t.record.vendor_code:void 0}:null}function be(a){return Oe(a).find(i=>String(i.id)===String(o[a]))?.name??De(a)?.name??""}function Pe(a,i){a==="primary_category_id"&&o[a]!==i&&(o.subcategory_id=""),o[a]=i,delete g.value[a]}function Ae(a){return E.value&&!["stock_quantity","available","vendor_remarks"].includes(a)}function ke(a){const i=document.getElementById("product-field-"+U.value),{selectionStart:y,selectionEnd:F}=i,K=i.value.slice(y,F),Z={bold:"**",italic:"*"}[a],me=Z?Z+K+Z:K.split(`
`).map((P,I)=>(a==="bullet_list"?"- ":I+1+". ")+P).join(`
`);i.value.length-(F-y)+me.length>2e3||(o[U.value]=i.value.slice(0,y)+me+i.value.slice(F),We(()=>{i.focus(),i.setSelectionRange(y+(Z?.length??me.length),Z?y+Z.length+K.length:y+me.length)}))}function we(a){return!["image/jpeg","image/png","image/webp"].includes(a.type)||a.size>2097152?(_.value=s.media_invalid,null):{key:"local-"+ ++h,url:URL.createObjectURL(a),file:a}}function Qe(a){if(_.value="",!oe.value)for(const i of a){if(v.value.length===8){_.value=s.media_limit;break}const y=we(i);y&&v.value.push(y)}}function Ye(a,i){_.value="";const y=we(i);if(y){const F=v.value[a];for(const K of r.filter(Z=>Z.image_id===F.key))K.image_id=y.key;F.file&&URL.revokeObjectURL(F.url),v.value[a]=y}}function Ge(a){const[i]=v.value.splice(a,1);for(const y of r.filter(F=>F.image_id===i.key))y.image_id=null;i.file&&URL.revokeObjectURL(i.url)}function Ze(a,i){if(a===i)return;const[y]=v.value.splice(a,1);v.value.splice(i,0,y)}function Ie(a){!a&&r.length&&(r.splice(0),Object.keys(x).forEach(i=>delete x[i])),m.value=a}function et(a,i){return t.vendor&&["sku","vendor_id","admin_notes","price"].includes(a)||Ae(a)||a==="vendor_cost"&&!t.permissions.cost||a==="price"&&!t.permissions.price||["stock_quantity","available"].includes(a)&&!t.permissions.stock||m.value&&["vendor_sku","barcode","vendor_cost","price","stock_quantity","available"].includes(a)?!1:o[a]!==f(a)||!t.record.id||i&&le.value!=="approved"&&!E.value&&t.vendor}function tt(a){if(!ne.value)return;const i=a==="draft",y=!i&&!E.value,F={};if((i||y)&&m.value&&!r.some(P=>P.enabled)&&(F.variants=[s.enabled_variant_required]),(i||y)&&!t.vendor&&!t.record.vendor_id&&!o.vendor_id&&R.value&&(F.vendor_id=[t.labels.fields.vendor_id+" · "+s.required]),i){const P=["name_en","name_ar",...ze,"primary_category_id","unit_id","minimum_order"];!m.value&&(t.vendor||o.vendor_id)&&(P.push("vendor_sku"),t.permissions.cost&&P.push("vendor_cost"));for(const I of P)String(o[I]??"").trim()||(F[I]=[t.labels.fields[I]+" · "+s.required])}if(g.value=F,Object.keys(F).length)return;const K={};for(const P of p.filter(I=>et(I,y))){const I=o[P];K[P]=I===""?null:wa.includes(P)&&/^\d+$/.test(I)?Number(I):I}const Z=[],me=new Map(v.value.map(P=>(P.file&&Z.push(P.file),[P.key,P.file?-Z.length:P.key])));if(ve.value&&!oe.value&&(K.gallery_ids=[...me.values()]),!he.value&&(k.value||!t.record.id&&r.length)&&(K.variants=r.map(P=>{const I={id:P.id,options:P.options,enabled:P.enabled,image_id:me.get(P.image_id)??null};for(const Y of xa)(Y!=="price"||!t.vendor)&&(I[Y]=P[Y]===""?null:P[Y]);return I})),t.permissions.stock&&w.value){const P=new Set((t.record.variants??[]).map(Y=>Y.id)),I=E.value?Object.keys(x).filter(Y=>P.has(Y)):Object.keys(x);K.variant_stock=Object.fromEntries(I.map(Y=>[Y,x[Y]===""?null:x[Y]]))}t.vendor?K.submit=y:R.value&&(K.draft=i),c("save",{payload:K,files:oe.value?[]:Z,draft:i})}function at(a){if(t.busy||u.value||L.value&&!window.confirm(t.labels.discard)){a.preventDefault();return}ge.value=!0}function Ue(a){!L.value||t.saved||ge.value||(a.preventDefault(),a.returnValue="")}function Ne(a){const i=document.getElementById("product-section-"+a);i?.scrollIntoView({block:"start"}),i?.focus({preventScroll:!0})}function Re(a){return a==="vendor_id"||a==="subcategory_id"&&!o.primary_category_id?null:a==="brand_id"?t.urls.createBrand:t.urls.createCategory}function lt(a){$.value=a,Object.assign(B,{en:"",ar:""}),W.value="",J.value.showModal()}async function it(){if(!ne.value||!B.en.trim())return;u.value=!0,W.value="";const a=$.value,i=pt[a];try{const{data:y}=await t.api(Re(a),{method:"POST",body:{translations:{en:{name:B.en},ar:{name:B.ar}},active:!0,sort_order:0,...a==="subcategory_id"?{parent_id:o.primary_category_id}:{}}});G[i].push(y),Pe(a,y.id),J.value.close()}catch(y){W.value=Object.values(y.errors??{}).flat()[0]??t.labels.failed}finally{u.value=!1}}function ot(){S.value.showModal()}async function st(a){if(!(!ne.value||L.value)){u.value=!0,O.value="";try{await t.api(`${t.urls.index}/${t.record.id}/control`,{method:"PATCH",body:a}),window.location.reload()}catch(i){O.value=Object.values(i.errors??{}).flat()[0]??t.labels.failed}finally{u.value=!1}}}function nt(a){ee.value=a,z.value="",O.value="",j.value.showModal()}async function rt(){if(!ne.value||L.value)return;const a=t.record.requests.find(i=>i.status==="pending");if(a){u.value=!0,O.value="";try{await t.api(t.urls.review,{method:"POST",body:{ids:[a.id],decision:ee.value,reason:z.value}}),window.location.reload()}catch(i){O.value=Object.values(i.errors??{}).flat()[0]??t.labels.failed}finally{u.value=!1}}}async function ct(){if(!(X.value||!A.value)){X.value=!0,te.value="";try{const a=await t.api(`${t.urls.index}/${t.record.id}/activity?page=${A.value}`);H.value=[...H.value??[],...a.data],A.value=a.current_page<a.last_page?a.current_page+1:0}catch{te.value=s.activity_failed}finally{X.value=!1}}}function dt(a,i){return i==null||i===""?"—":a==="price"||a==="vendor_cost"?de(i):Array.isArray(i)||typeof i=="object"?JSON.stringify(i,null,2):t.labels.statuses[i]??String(i)}return yt(xe,async a=>{const i=Object.keys(a)[0];if(!i)return;ze.includes(i)&&(N.value=i.endsWith("_ar")?"ar":"en",M.value=!1),await We();const y=document.getElementById("product-field-"+i);y?(y.closest("details")?.setAttribute("open",""),y.focus({preventScroll:!0}),y.scrollIntoView({block:"center"})):/^variant/.test(i)?Ne("variants"):/^(gallery|uploads)/.test(i)?Ne("media"):document.getElementById("product-editor-error")?.scrollIntoView({block:"center"})}),Ke(()=>window.addEventListener("beforeunload",Ue)),Xe(()=>{window.removeEventListener("beforeunload",Ue);for(const a of v.value.filter(i=>i.file))URL.revokeObjectURL(a.url)}),{copy:s,values:o,validation:xe,organization:pe,choices:Oe,fallback:De,updateLookup:Pe,locked:Ae,language:N,descriptionField:U,showFormatted:M,formattedDescription:xt,formatText:ke,media:v,mediaLock:oe,imageError:_,add:Qe,replace:Ye,remove:Ge,move:Ze,variants:r,stock:x,variantType:m,variantLock:he,canEditVariants:ue,setType:Ie,status:le,isDraft:R,restricted:E,ready:ne,dirty:L,save:tt,dismiss:at,groups:se,completeness:re,preview:$e,previewDialog:S,showPreview:ot,formatMoney:de,priceCents:Q,grossProfit:_e,dimensions:Be,notes:wt,goTo:Ne,decisionDialog:j,decision:ee,reason:z,openDecision:nt,review:rt,changeStatus:st,entryDialog:J,entryField:$,entryNames:B,entryError:W,entryUrl:Re,openEntry:lt,createEntry:it,actionBusy:u,actionError:O,audit:H,auditNext:A,auditBusy:X,auditError:te,loadActivity:ct,date:qe,displayValue:dt,decisionLabels:{approved:s.approve,rejected:s.reject,changes_requested:s.request_changes}}},template:`
        <form class="pe-workspace" novalidate @submit.prevent="save('submit')">
            <header class="pe-header">
                <div class="pe-heading">
                    <nav class="pe-breadcrumb" :aria-label="labels.catalogue_label">
                        <span>{{ labels.catalogue_label }}</span><span aria-hidden="true">/</span>
                        <a :href="urls.index" @click="dismiss">{{ copy.products }}</a><span aria-hidden="true">/</span>
                        <span aria-current="page">{{ record.id ? labels.edit : labels.create }}</span>
                    </nav>
                    <div><h2>{{ record.id ? labels.edit : labels.create }}</h2><span :class="['pe-badge', 'pe-status-'+status]">{{ labels.statuses[status] }}</span></div>
                </div>
                <div class="pe-header-actions">
                    <a class="pe-cancel" :href="urls.index" @click="dismiss">{{ copy.cancel }}</a>
                    <button v-if="isDraft && !restricted" type="button" class="btn btn-light" :disabled="!ready" @click="save('draft')">{{ labels.save_draft }}</button>
                    <button type="button" class="btn btn-light" @click="showPreview">{{ copy.preview }}</button>
                    <button type="submit" class="btn btn-primary pe-save" :disabled="!ready">
                        {{ busy ? copy.saving : restricted ? copy.pending_save : vendor ? (['rejected','changes_requested'].includes(status) ? copy.resubmit : labels.submit) : record.id && !isDraft ? copy.save_changes : copy.save_product }}
                    </button>
                </div>
                <div v-if="uploadProgress!==null" class="pe-upload-progress" role="status">
                    <span>{{ copy.uploading }} · {{ uploadProgress }}%</span><progress :aria-label="copy.uploading" :value="uploadProgress" max="100"></progress>
                </div>
            </header>
            <div v-if="Object.keys(validation).length" id="product-editor-error" class="pe-form-alert" role="alert">{{ Object.values(validation).flat()[0] }}</div>
            <div v-if="!options && !validation.options" class="pe-options-loading" role="status">{{ labels.loading }}</div>
            <div v-else-if="!options" class="pe-options-loading"><button type="button" class="btn btn-light" @click="$emit('load-options')">{{ copy.retry }}</button></div>
            <p v-if="record.duplicate" class="pe-context">{{ copy.duplicate_hint }}</p>
            <div class="pe-layout">
                <div class="pe-main">
                    <section id="product-section-information" class="pe-card pe-information" tabindex="-1">
                        <h3>{{ copy.information }}</h3>
                        <div class="pe-grid">
                            <editor-field v-for="field in ['name_en','name_ar']" :key="field" :field="field" :label="labels.fields[field]"
                                v-model="values[field]" :disabled="locked(field)" :error="validation[field]?.[0]" :dir="field==='name_ar'?'rtl':'ltr'" maxlength="200" required />
                        </div>
                        <div class="pe-description-title">
                            <label :for="'product-field-'+descriptionField">{{ copy.description }} *</label>
                            <div class="pe-segment" role="group" :aria-label="copy.description_language">
                                <button v-for="lang in ['en','ar']" :key="lang" type="button" :aria-pressed="language===lang" @click="language=lang">{{ lang.toUpperCase() }}<span v-if="validation['description_'+lang]" class="pe-error"> *</span></button>
                            </div>
                        </div>
                        <div class="pe-description-editor" :class="{'pe-invalid':validation[descriptionField]}">
                            <div class="pe-format-toolbar" v-if="!restricted">
                                <button v-for="action in ['bold','italic','bullet_list','numbered_list']" :key="action" type="button"
                                    :disabled="showFormatted" :aria-label="copy[action]" :title="copy[action]" @mousedown.prevent @click="formatText(action)">
                                    <strong v-if="action==='bold'">B</strong><em v-else-if="action==='italic'">I</em>
                                    <span v-else-if="action==='bullet_list'">☷</span><span v-else>≡</span>
                                </button>
                                <button class="pe-format-preview" type="button" :aria-pressed="showFormatted" @click="showFormatted=!showFormatted">{{ showFormatted ? copy.edit_description : copy.formatting_preview }}</button>
                            </div>
                            <div v-if="showFormatted" class="pe-description-display" :dir="language==='ar'?'rtl':'ltr'" v-html="formattedDescription(values[descriptionField])"></div>
                            <textarea v-else :id="'product-field-'+descriptionField" v-model="values[descriptionField]" :dir="language==='ar'?'rtl':'ltr'"
                                :lang="language" :aria-label="labels.fields[descriptionField]" :placeholder="copy.enter_description" rows="3"
                                maxlength="2000" :disabled="restricted" aria-required="true" :aria-invalid="Boolean(validation[descriptionField])||undefined"></textarea>
                        </div>
                        <small v-if="validation[descriptionField]" class="pe-error">{{ validation[descriptionField][0] }}</small>
                    </section>

                    <section id="product-section-media" class="pe-card pe-media-section" tabindex="-1">
                        <h3>{{ copy.media }}</h3>
                        <editor-media :items="media" :labels="labels" :copy="copy" :disabled="mediaLock || busy" :product-name="preview.name"
                            :legacy-image="record.legacy_image" :error="imageError || Object.entries(validation).find(([key])=>/^(gallery_ids|uploads)/.test(key))?.[1][0]"
                            @add="add" @move="move" @remove="remove" @replace="replace" />
                    </section>

                    <section id="product-section-variants" class="pe-card pe-variant-section" tabindex="-1">
                        <div class="pe-section-title"><h3>{{ copy.variants }}</h3>
                            <div class="pe-segment" role="group" :aria-label="copy.variants">
                                <button type="button" :aria-pressed="!variantType" :disabled="variantLock || Boolean(record.variants?.length)" @click="setType(false)">{{ copy.simple }}</button>
                                <button type="button" :aria-pressed="variantType" :disabled="variantLock || record.active" @click="setType(true)">{{ copy.with_variants }}</button>
                            </div>
                        </div>
                        <p v-if="record.active && !variantType" class="pe-help">{{ copy.no_variants_for_live }}</p>
                        <p v-if="!canEditVariants && !variantType" class="pe-help">{{ copy.variants_readonly }}</p>
                        <template v-if="variantType">
                            <p class="pe-help">{{ copy.variant_stock_hint }}</p>
                            <p v-if="validation.variants || validation.variant_stock" class="pe-error">{{ validation.variants?.[0] || validation.variant_stock?.[0] }}</p>
                            <editor-variants :rows="variants" :stock="stock" :media="media" :copy="copy" :labels="labels" :errors="validation"
                                :permissions="permissions" :vendor="vendor" :disabled="variantLock || busy" :stock-disabled="!permissions.stock || busy" />
                        </template>
                    </section>

                    <section id="product-section-identification" class="pe-card pe-identification" tabindex="-1">
                        <h3>{{ copy.identification }}</h3>
                        <div class="pe-grid">
                            <editor-field field="id" :label="copy.product_id" :model-value="record.id || copy.generated" readonly />
                            <editor-field v-if="vendor" field="sku" :label="labels.fields.sku" :model-value="record.sku || copy.generated" readonly />
                            <editor-field v-else field="sku" :label="labels.fields.sku" v-model="values.sku" :error="validation.sku?.[0]" :placeholder="copy.generated" dir="ltr" maxlength="100" />
                            <template v-if="!variantType">
                                <editor-field field="vendor_sku" :label="labels.fields.vendor_sku" v-model="values.vendor_sku" :error="validation.vendor_sku?.[0]"
                                    :required="Boolean(vendor || values.vendor_id)" :disabled="locked('vendor_sku')" dir="ltr" maxlength="100" />
                                <editor-field field="barcode" :label="labels.fields.barcode" v-model="values.barcode" :error="validation.barcode?.[0]"
                                    :disabled="locked('barcode')" dir="ltr" maxlength="64" />
                            </template>
                        </div>
                    </section>

                    <section v-if="!variantType" id="product-section-pricing" class="pe-card pe-pricing" tabindex="-1">
                        <h3>{{ copy.pricing }}</h3>
                        <div class="pe-grid">
                            <editor-field v-if="permissions.cost" field="vendor_cost" :label="labels.fields.vendor_cost" v-model="values.vendor_cost" inputmode="decimal" dir="ltr"
                                    :error="validation.vendor_cost?.[0]" :disabled="locked('vendor_cost')" :required="Boolean(vendor || values.vendor_id)" />
                            <editor-field field="price" :label="copy.net_price" v-model="values.price" :error="validation.price?.[0]"
                                    inputmode="decimal" dir="ltr" :readonly="!permissions.price" />
                        </div>
                        <p v-if="!permissions.price" class="pe-help">{{ copy.pricing_readonly }}</p>
                        <dl v-if="grossProfit!==null" class="pe-price-summary">
                            <div><dt>{{ copy.gross_profit }}</dt><dd>{{ formatMoney(grossProfit) }}</dd></div>
                            <div><dt>{{ copy.margin }}</dt><dd>{{ priceCents ? (100*grossProfit/priceCents).toFixed(1)+'%' : '—' }}</dd></div>
                        </dl>
                        <p v-if="grossProfit<0" class="pe-error" role="status">{{ copy.negative_margin }}</p>
                    </section>

                    <section v-if="!variantType && permissions.stock" id="product-section-inventory" class="pe-card pe-inventory" tabindex="-1">
                        <h3>{{ copy.inventory }}</h3>
                        <div class="pe-grid pe-inventory-fields">
                            <editor-field field="stock_quantity" :label="labels.fields.stock_quantity" v-model="values.stock_quantity" inputmode="numeric" dir="ltr" :error="validation.stock_quantity?.[0]" />
                            <editor-field field="available" :label="copy.available" v-model="values.available" type="checkbox" :error="validation.available?.[0]" />
                        </div>
                        <p v-if="values.stock_quantity!=='' && Number(values.stock_quantity)<Number(values.minimum_order)" class="pe-help">{{ copy.min_stock }}</p>
                    </section>

                    <section id="product-section-packaging" class="pe-card pe-packaging" tabindex="-1">
                        <h3>{{ copy.packaging }}</h3>
                        <div class="pe-grid pe-pack-grid">
                            <div class="pe-field">
                                <label for="product-field-unit_id">{{ labels.fields.unit_id }} *</label>
                                <editor-lookup :model-value="values.unit_id" :label="labels.fields.unit_id" field="unit_id" :labels="{...copy, clear:labels.none}" :choices="choices('unit_id')"
                                    :fallback="fallback('unit_id')" :disabled="!options || locked('unit_id')" :invalid="Boolean(validation.unit_id)" @update:model-value="updateLookup('unit_id',$event)" />
                                <small v-if="validation.unit_id" class="pe-error">{{ validation.unit_id[0] }}</small>
                            </div>
                            <editor-field v-for="field in ['minimum_order','units_per_carton']" :key="field" :field="field" :label="labels.fields[field]" v-model="values[field]"
                                :required="field==='minimum_order'" :disabled="locked(field)" :error="validation[field]?.[0]" dir="ltr" inputmode="numeric" />
                        </div>
                        <div class="pe-grid pe-dimensions">
                            <editor-field v-for="field in dimensions" :key="field" :field="field" :label="labels.fields[field]" v-model="values[field]"
                                :disabled="locked(field)" :error="validation[field]?.[0]" dir="ltr" inputmode="decimal" />
                        </div>
                    </section>

                    <details class="pe-card pe-advanced">
                        <summary>{{ copy.notes }}</summary>
                        <div class="pe-grid">
                            <editor-field v-for="field in notes.filter(field=>!vendor || field==='vendor_remarks')" :key="field"
                                :field="field" :label="labels.fields[field]" v-model="values[field]" :disabled="locked(field)" :error="validation[field]?.[0]" type="textarea"
                                :maxlength="field==='admin_notes'?4000:2000" />
                        </div>
                    </details>

                    <section v-if="record.id" class="pe-card pe-history">
                        <div class="pe-section-title"><h3>{{ copy.history }}</h3>
                           <a v-if="permissions.create" class="btn btn-light btn-small" :href="urls.create+'?duplicate='+record.id" @click="dismiss">{{ copy.duplicate }}</a>
                        </div>
                        <dl class="pe-meta">
                            <div><dt>{{ copy.created_at }}</dt><dd>{{ date(record.created_at) }}</dd></div>
                            <div><dt>{{ copy.updated_at }}</dt><dd>{{ date(record.updated_at) }}</dd></div>
                            <div v-if="record.created_by"><dt>{{ copy.created_by }}</dt><dd>{{ record.created_by }}</dd></div>
                            <div v-if="record.updated_by"><dt>{{ copy.updated_by }}</dt><dd>{{ record.updated_by }}</dd></div>
                        </dl>
                        <details v-if="record.requests?.length" class="pe-history-list" open>
                            <summary>{{ copy.approval_history }}</summary>
                            <details v-for="entry in record.requests" :key="entry.id" class="pe-history-entry" :open="entry.status==='pending' || undefined">
                                <summary><span :class="['pe-badge','pe-status-'+entry.status]">{{ labels.statuses[entry.status] }}</span> {{ date(entry.reviewed_at || entry.created_at) }}</summary>
                                <p v-if="entry.reason">{{ entry.reason }}</p>
                                <div v-for="(value,field) in entry.proposed" :key="field" v-show="(value!==null || entry.existing[field]!=null) && !(typeof value==='object' && field==='variant_stock')" class="pe-diff-row">
                                    <strong>{{ labels.fields[field] ?? copy[field] ?? field }}</strong>
                                    <del v-if="Object.hasOwn(entry.existing,field)">{{ displayValue(field,entry.existing[field]) }}</del><span>{{ displayValue(field,value) }}</span>
                                </div>
                            </details>
                        </details>
                        <details v-if="permissions.audit" class="pe-history-list" @toggle="$event.target.open && audit===null && loadActivity()">
                            <summary>{{ copy.history }}</summary>
                            <p v-if="auditError" class="pe-error">{{ auditError }}</p>
                            <p v-if="audit && !audit.length">{{ copy.no_activity }}</p>
                            <div v-for="entry in audit ?? []" :key="entry.id" class="pe-audit-entry">
                                <small>{{ date(entry.created_at) }} · {{ labels.actions_list[entry.action] ?? entry.action }}</small>
                                <div class="pe-diff-row"><strong>{{ labels.fields[entry.field] ?? copy[entry.field] ?? entry.field }}</strong>
                                    <del>{{ displayValue(entry.field,entry.old_value) }}</del><span>{{ displayValue(entry.field,entry.new_value) }}</span>
                                </div>
                            </div>
                            <button v-if="auditNext" type="button" class="btn btn-light btn-small" :disabled="auditBusy" @click="loadActivity">{{ auditBusy ? labels.loading : audit ? copy.load_more : copy.load_activity }}</button>
                        </details>
                    </section>
                </div>

                <aside class="pe-sidebar">
                    <section id="product-section-status" class="pe-card pe-status" tabindex="-1">
                        <h3>{{ copy.status }}</h3>
                        <div class="pe-status-control"><span :class="['pe-status-mark','pe-status-'+status]"></span>{{ labels.statuses[status] }}</div>
                        <p class="pe-help">{{ record.active ? copy.published : copy.unpublished }}<template v-if="record.operational_status && record.operational_status!=='active'"> · {{ labels.statuses[record.operational_status] }}</template></p>
                        <p class="pe-help" v-if="variantType">{{ copy.variant_publication }}</p>
                        <p v-if="record.requests?.[0]?.reason" class="pe-context">{{ record.requests[0].reason }}</p>
                        <p class="pe-help">{{ restricted ? labels.pending_hint : vendor ? (record.id && status==='approved' ? labels.vendor_hint : copy.submit_hint) : isDraft ? copy.draft_hint : copy.admin_hint }}</p>
                        <details v-if="record.id && !vendor && (permissions.publish || permissions.suspend || record.requests?.some(item=>item.status==='pending'))" class="pe-status-actions" :open="record.requests?.some(item=>item.status==='pending') || undefined">
                            <summary>{{ copy.manage_status }}</summary>
                            <p v-if="actionError && !decisionDialog?.open" class="pe-error" role="alert">{{ actionError }}</p>
                            <div class="pe-inline-actions" v-if="record.requests?.some(item=>item.status==='pending')">
                                <button v-for="state in ['approved','changes_requested','rejected'].filter(state=>permissions[state])" :key="state" class="btn btn-light btn-small"
                                    type="button" :disabled="dirty || !ready" @click="openDecision(state)">{{ decisionLabels[state] }}</button>
                            </div>
                            <div class="pe-inline-actions">
                                <button v-if="permissions.publish && (record.active || status==='approved' && !variantType && record.operational_status==='active')"
                                    type="button" class="btn btn-light btn-small" :disabled="dirty || !ready" @click="changeStatus({active:!record.active})">
                                    {{ record.active ? copy.unpublish : copy.publish }}
                                </button>
                                <template v-if="permissions.suspend">
                                    <button v-if="record.operational_status!=='suspended'" type="button" class="btn btn-light btn-small" :disabled="dirty || !ready"
                                        @click="changeStatus({operational_status:'suspended'})">{{ copy.suspend }}</button>
                                    <button v-if="record.operational_status==='active'" type="button" class="btn btn-light btn-small" :disabled="dirty || !ready"
                                        @click="changeStatus({operational_status:'inactive'})">{{ copy.deactivate }}</button>
                                    <button v-else type="button" class="btn btn-light btn-small" :disabled="dirty || !ready"
                                        @click="changeStatus({operational_status:'active'})">{{ copy.reactivate }}</button>
                                </template>
                            </div>
                            <p v-if="dirty" class="pe-help">{{ copy.after_save_status }}</p>
                        </details>
                    </section>

                    <section id="product-section-organization" class="pe-card pe-organization" tabindex="-1">
                        <h3>{{ copy.organization }}</h3>
                        <div v-if="vendor" class="pe-vendor-summary">
                            <small>{{ copy.vendor_account }}</small><strong dir="auto">{{ record.vendor_name }}</strong>
                            <small v-if="record.vendor_code">{{ copy.vendor_reference }} {{ record.vendor_code }}</small>
                        </div>
                        <div v-for="field in organization" :key="field" class="pe-field">
                            <div class="pe-organization-field-label">
                                <label :for="'product-field-'+field">{{ labels.fields[field] }}<span v-if="field==='primary_category_id' || field==='vendor_id' && isDraft"> *</span></label>
                                <button v-if="entryUrl(field) && ready" type="button" class="pe-create-entry" :aria-label="copy.create_entry+' · '+labels.fields[field]" @click="openEntry(field)">+ {{ copy.add }}</button>
                            </div>
                            <editor-lookup :model-value="values[field]" :label="labels.fields[field]" :field="field" :labels="{...copy, clear:labels.none}" :choices="choices(field)"
                                :fallback="fallback(field)" :disabled="!options || locked(field) || field==='vendor_id' && Boolean(record.vendor_id)
                                   || field==='subcategory_id' && !values.primary_category_id" :invalid="Boolean(validation[field])"
                                @update:model-value="updateLookup(field,$event)" />
                            <small v-if="validation[field]" class="pe-error">{{ validation[field][0] }}</small>
                            <small v-else-if="field==='vendor_id' && values.vendor_id">{{ copy.vendor_reference }} {{ values.vendor_id }}</small>
                        </div>
                    </section>

                    <section class="pe-card pe-completeness">
                        <h3>{{ copy.completeness }}</h3>
                        <div class="pe-completeness-score"><strong>{{ completeness }}%</strong></div>
                        <progress :aria-label="copy.completeness" :value="completeness" max="100"></progress>
                        <ul>
                            <li v-for="group in groups" :key="group.label">
                                <button type="button" @click="goTo(group.id)">
                                    <span :class="['pe-check-dot',{'pe-done':group.done}]" aria-hidden="true">{{ group.done ? '✓' : '' }}</span>
                                    <span>{{ group.label }}</span><small v-if="!group.done">{{ group.required ? copy.required : copy.optional }}</small><small v-else class="sr-only">{{ copy.complete }}</small>
                                </button>
                            </li>
                        </ul>
                    </section>

                    <section class="pe-card pe-quick-preview">
                        <h3>{{ copy.quick_preview }}</h3>
                        <editor-preview :copy="copy" :product="preview" />
                    </section>
                </aside>
            </div>

            <dialog ref="previewDialog" class="pe-dialog" aria-labelledby="product-preview-title">
                <div class="pe-dialog-heading"><h3 id="product-preview-title">{{ copy.preview }}</h3><button type="button" class="btn btn-light btn-small" @click="previewDialog.close()">{{ copy.close }}</button></div>
                <editor-preview :copy="copy" :product="preview" expanded />
            </dialog>

            <dialog ref="entryDialog" class="pe-dialog" aria-labelledby="product-entry-title" @cancel="actionBusy && $event.preventDefault()">
                <div class="pe-dialog-heading"><h3 id="product-entry-title">{{ copy.create_entry }} · {{ labels.fields[entryField] }}</h3>
                    <button type="button" class="btn btn-light btn-small" :disabled="actionBusy" @click="entryDialog.close()">{{ copy.close }}</button>
                </div>
                <div class="pe-grid">
                    <editor-field field="entry_en" :label="copy.name_en" v-model="entryNames.en" dir="ltr" maxlength="200" required />
                    <editor-field field="entry_ar" :label="copy.name_ar" v-model="entryNames.ar" dir="rtl" maxlength="200" />
                </div>
                <p v-if="entryError" class="pe-error" role="alert">{{ entryError }}</p>
                <button type="button" class="btn btn-primary" :disabled="!ready || !entryNames.en.trim()" @click="createEntry">{{ labels.save }}</button>
            </dialog>

            <dialog ref="decisionDialog" class="pe-dialog" aria-labelledby="product-decision-title">
                <div class="pe-dialog-heading"><h3 id="product-decision-title">{{ decisionLabels[decision] }}</h3>
                    <button type="button" class="btn btn-light btn-small" :disabled="actionBusy" @click="decisionDialog.close()">{{ copy.close }}</button>
                </div>
                <label>{{ copy.approval_reason }}<textarea v-model="reason" maxlength="2000" :required="decision!=='approved'" rows="4"></textarea></label>
                <p v-if="actionError" class="pe-error" role="alert">{{ actionError }}</p>
                <button type="button" class="btn btn-primary" :disabled="actionBusy || decision!=='approved' && !reason.trim()" @click="review">{{ decisionLabels[decision] }}</button>
            </dialog>
        </form>
    `},Da=["uploaded","validating","queued","processing"],Ot={props:{config:{type:Object,required:!0}},setup({config:t}){const{labels:c,urls:s,mode:p}=t,f=l(p==="bulk"?"light":"new"),o=l(null),v=l(null),r=l(null),x=l(null),C=l("partial"),D=l(!1),m=l("");let q,_=0;const h=(u,O={})=>ft(u,{...O,csrfToken:t.csrf}),g=b(()=>Le(s.template,{kind:f.value}).toString()),N=b(()=>v.value&&v.value.failed===0&&v.value.total<=t.atomicLimit),U=b(()=>Da.includes(v.value?.status)),M=b(()=>{const u=v.value;return u&&u.total?Math.floor(100*(u.successful+u.failed+u.skipped)/u.total):0}),S=u=>Object.values(u.errors||{}).flat()[0]||c.failed;function j(u){o.value=u.target.files?.[0]??u.dataTransfer?.files?.[0]??null}async function J(u=1){try{r.value=await h(Le(s.index,{page:u}))}catch(O){m.value=S(O)}}async function $(u,O=1){clearTimeout(q);const H=++_;try{const A=await h(Le(`${s.index}/${u}`,{page:O}));if(H!==_)return;v.value=A.batch,x.value=A.rows,U.value&&(q=setTimeout(()=>$(u,O),1800))}catch(A){H===_&&(m.value=S(A))}}function B(){_++,clearTimeout(q),v.value=null,x.value=null,o.value=null,m.value="",p==="history"&&J()}async function G(){if(!o.value||D.value)return;D.value=!0,m.value="";const u=new FormData;u.append("kind",f.value),u.append("file",o.value);try{const O=await h(s.store,{method:"POST",body:u});await $(O.id)}catch(O){m.value=S(O)}finally{D.value=!1}}async function W(){if(!D.value){D.value=!0,m.value="";try{await h(`${s.index}/${v.value.id}/confirm`,{method:"POST",body:{mode:C.value}}),await $(v.value.id)}catch(u){m.value=S(u)}finally{D.value=!1}}}async function ee(){try{await h(`${s.index}/${v.value.id}/cancel`,{method:"POST"}),await $(v.value.id)}catch(u){m.value=S(u)}}function z(u,O){return O==null||O===""?"—":["vendor_cost","price"].includes(u)?(Number(O)/100).toFixed(2):typeof O=="boolean"?O?c.yes:c.no:O}return Ke(()=>{p==="history"&&J()}),Xe(()=>{_++,clearTimeout(q)}),{labels:c,urls:s,config:t,mode:p,kind:f,file:o,batch:v,history:r,rows:x,execution:C,busy:D,error:m,templateUrl:g,atomicAvailable:N,isRunning:U,progress:M,attach:j,loadHistory:J,show:$,clearBatch:B,upload:G,confirm:W,cancel:ee,value:z}},template:`
        <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>
        <form v-if="mode !== 'history' && !batch" class="panel panel-body form-stack" @submit.prevent="upload">
            <label v-if="mode === 'bulk'">{{ labels.template }}
                <select v-model="kind"><option value="light">{{ labels.light_template }}</option><option value="extended">{{ labels.extended_template }}</option></select>
            </label>
            <div><a :href="templateUrl" class="btn btn-light">{{ labels.download_template }}</a></div>
            <label class="catalogue-upload" @dragover.prevent @drop.prevent="attach">
                {{ labels.upload_file }} <input type="file" accept=".xlsx" @change="attach">
                <span v-if="file">{{ file.name }}</span>
            </label>
            <div><button class="btn btn-primary" :disabled="busy || !file">{{ busy ? labels.loading : labels.validate_file }}</button></div>
        </form>
        <section v-if="mode === 'history' && !batch" class="panel table-wrap">
            <table><thead><tr><th>ID</th><th>{{ labels.filename }}</th><th>{{ labels.template }}</th><th>{{ labels.status }}</th><th>{{ labels.date }}</th><th>{{ labels.actions }}</th></tr></thead>
                <tbody><tr v-for="entry in history?.data" :key="entry.id"><td>{{ entry.id }}</td><td>{{ entry.filename }}</td><td>{{ entry.kind }} · {{ entry.version }}</td>
                    <td>{{ labels.import_status[entry.status] }}</td><td>{{ new Date(entry.created_at).toLocaleString() }}</td>
                    <td><button class="btn btn-light btn-small" @click="show(entry.id)">{{ labels.view }}</button></td></tr></tbody>
            </table>
            <p v-if="!history?.data.length" class="panel-body">{{ history ? labels.empty : labels.loading }}</p>
            <div v-if="history?.last_page>1" class="catalogue-pagination">
                <button class="btn btn-light" :disabled="history.current_page<=1" @click="loadHistory(history.current_page-1)">{{ labels.previous }}</button>
                <button class="btn btn-light" :disabled="history.current_page>=history.last_page" @click="loadHistory(history.current_page+1)">{{ labels.next }}</button>
            </div>
        </section>
        <section v-if="batch" class="panel panel-body form-stack">
            <div class="catalogue-toolbar">
                <div><h2>{{ batch.filename }}</h2><p>{{ labels.import_status[batch.status] }} · #{{ batch.id }}</p></div>
                <button class="btn btn-light" @click="clearBatch">{{ labels.back }}</button>
            </div>
            <p v-if="batch.processing_error" class="text-danger" role="alert">{{ batch.processing_error }}</p>
            <div class="catalogue-summary">
                <span>{{ labels.total }} <strong>{{ batch.total }}</strong></span>
                <span>{{ labels.successful }} <strong>{{ batch.successful }}</strong></span>
                <span>{{ labels.failed_rows }} <strong>{{ batch.failed }}</strong></span>
                <span>{{ labels.skipped }} <strong>{{ batch.skipped }}</strong></span>
                <span v-if="batch.created_products">{{ labels.created_products }} <strong>{{ batch.created_products }}</strong></span>
                <span v-if="batch.updated_products">{{ labels.updated_products }} <strong>{{ batch.updated_products }}</strong></span>
                <span v-if="batch.change_requests">{{ labels.changes }} <strong>{{ batch.change_requests }}</strong></span>
            </div>
            <progress v-if="isRunning" :value="batch.status==='processing' ? progress : undefined" max="100" :aria-label="labels.import_status[batch.status]"></progress>
            <form v-if="batch.status === 'ready' && mode !== 'history'" class="catalogue-actions" @submit.prevent="confirm">
                <label>{{ labels.execution }} <select v-model="execution"><option value="partial">{{ labels.partial_mode }}</option>
                    <option value="atomic" :disabled="!atomicAvailable">{{ labels.atomic_mode }} ({{ config.atomicLimit }})</option></select></label>
                <button class="btn btn-primary" :disabled="busy">{{ labels.confirm_import }}</button>
                <button class="btn btn-light" type="button" :disabled="busy" @click="cancel">{{ labels.cancel_import }}</button>
            </form>
            <div v-if="config.download" class="catalogue-actions">
                <a class="btn btn-light" :href="urls.index+'/'+batch.id+'/original'">{{ labels.original_file }}</a>
                <a v-if="batch.failed" class="btn btn-light" :href="urls.index+'/'+batch.id+'/errors'">{{ labels.error_report }}</a>
            </div>
            <div v-if="rows?.data.length" class="table-wrap">
                <table class="catalogue-table"><thead><tr><th>{{ labels.row_number }}</th><th>{{ labels.status }}</th><th>{{ labels.field }}</th><th>{{ labels.current }}</th><th>{{ labels.proposed }}</th><th>{{ labels.actions }}</th></tr></thead>
                    <tbody><template v-for="row in rows.data" :key="row.id">
                        <tr v-for="(messages,field) in row.errors" :key="'error-'+field"><td>{{ row.number }}</td><td>{{ labels.row_status[row.status] }}</td>
                            <td>{{ labels.fields[field] ?? field }}</td><td>—</td><td><bdi>{{ row.input[field] }}</bdi></td><td class="text-danger">{{ messages.join(' · ') }}</td></tr>
                        <tr v-for="(change,field) in row.comparison" :key="field"><td>{{ row.number }}</td><td>{{ labels.row_status[row.status] }}</td>
                            <td>{{ labels.fields[field] ?? field }}</td><td><bdi>{{ value(field,change.old) }}</bdi></td>
                            <td><bdi>{{ value(field,change.new) }}</bdi></td><td>{{ labels.row_status[change.action] }}</td></tr>
                    </template></tbody>
                </table>
            </div>
            <div v-if="rows?.last_page>1" class="catalogue-pagination">
                <button class="btn btn-light" :disabled="rows.current_page<=1" @click="show(batch.id,rows.current_page-1)">{{ labels.previous }}</button>
                <button class="btn btn-light" :disabled="rows.current_page>=rows.last_page" @click="show(batch.id,rows.current_page+1)">{{ labels.next }}</button>
            </div>
        </section>
    `},qa={props:["modelValue","options","label","copy"],emits:["update:modelValue","open"],setup(t,{emit:c}){const s=l(""),p=b(()=>{const o=s.value.trim().toLocaleLowerCase();return(t.options??[]).filter(v=>v.name.toLocaleLowerCase().includes(o)).slice(0,100)});function f(o){const v=t.modelValue??[];c("update:modelValue",v.includes(o)?v.filter(r=>r!==o):[...v,o])}return{search:s,matches:p,toggle:f}},template:`
        <details class="cw-multiselect" @toggle="$event.target.open && $emit('open')"
            @keydown.esc.stop="$event.currentTarget.open=false; $event.currentTarget.querySelector('summary').focus()"
            @focusout="!$event.currentTarget.contains($event.relatedTarget) && ($event.currentTarget.open=false)">
            <summary>{{ label }}<span v-if="modelValue?.length" class="cw-count">{{ modelValue.length }}</span><span aria-hidden="true">⌄</span></summary>
            <div class="cw-options">
                <input v-model="search" type="search" :placeholder="copy.search_options" :aria-label="label+' · '+copy.search_options">
                <div v-if="matches.length" class="cw-options-list">
                    <label v-for="item in matches" :key="item.id"><input type="checkbox" :checked="modelValue?.includes(item.id)" @change="toggle(item.id)"> {{ item.name }}</label>
                </div>
                <p v-else>{{ copy.no_options }}</p>
            </div>
        </details>
    `},Oa={props:["product","column","copy","labels","image","money","quantity","date","lowStock"],emits:["preview"],template:`
        <div v-if="column==='product'" class="cw-product-cell">
            <div class="cw-thumb">
                <img v-if="image" :src="image" alt="" loading="lazy" @error="$event.target.hidden=true">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
            </div>
            <button class="cw-text-button cw-product-name" type="button" @click="$emit('preview',product)" dir="auto">{{ product.label || product.sku }} <span aria-hidden="true">↗</span></button>
        </div>
        <div v-else-if="column==='identifiers'" class="cw-identifiers"><bdi>{{ product.sku }}</bdi><small v-if="product.barcode || product.vendor_sku" dir="ltr">{{ product.barcode || product.vendor_sku }}</small></div>
        <span v-else-if="column==='category'">{{ product.category_name || '—' }}<template v-if="product.subcategory_name"> › {{ product.subcategory_name }}</template></span>
        <span v-else-if="column==='vendor'" class="cw-vendor"><span v-if="product.vendor_name" aria-hidden="true">▣</span> {{ product.vendor_name || '—' }}</span>
        <span v-else-if="column==='brand'">{{ product.brand_name || '—' }}</span>
        <span v-else-if="column==='unit'">{{ product.unit_name || '—' }}</span>
        <strong v-else-if="column==='price'" class="cw-price"><bdi>{{ money(product.price) }}</bdi></strong>
        <span v-else-if="column==='cost'"><bdi>{{ money(product.vendor_cost) }}</bdi></span>
        <span v-else-if="column==='stock'" :class="['cw-tag', product.catalogue_stock===null ? '' : product.catalogue_stock===0 ? 'cw-rejected' : product.catalogue_stock<=lowStock ? 'cw-pending' : 'cw-approved']"
            :title="product.catalogue_stock===null ? copy.unknown_stock : product.catalogue_stock===0 ? copy.out : product.catalogue_stock<=lowStock ? copy.low : copy.in">
            {{ product.catalogue_stock===null ? '—' : quantity(product.catalogue_stock) }}
        </span>
        <span v-else-if="column==='type'">{{ product.variants?.length ? copy.variant_count.replace(':count',quantity(product.variants.length)) : copy.simple }}</span>
        <div v-else-if="column==='status'" class="cw-status-cell">
            <span :class="['cw-tag','cw-'+product.approval_status]"><span class="cw-dot" aria-hidden="true"></span>{{ labels.statuses[product.approval_status] }}</span>
            <small>{{ product.active ? copy.published : copy.unpublished }}<template v-if="product.operational_status!=='active'"> · {{ labels.statuses[product.operational_status] }}</template></small>
        </div>
        <time v-else-if="column==='updated'" :datetime="product.updated_at">{{ date(product.updated_at) }}</time>
    `},Pt=["product","identifiers","category","vendor","price","stock","status","updated"],Pa=["brand","unit","cost","type"],St={product:"name",price:"price",stock:"stock",status:"approval_status",updated:"updated_at"},$a=["basic","pricing","inventory","vendor","features","date_status","quality"],Je={vendor_ids:"vendors",category_ids:"categories",subcategory_ids:"subcategories",brand_ids:"brands",unit_ids:"units"},Dt={view:"table",columns:Pt,density:"compact",gridDensity:"comfortable",perPage:25,sort:"id",direction:"desc",summaries:!0},ye=t=>JSON.parse(JSON.stringify(t)),mt=t=>Array.isArray(t)?t.length>0:t!==null&&t!==""&&t!==void 0;function vt(t,c){const s=new URL(t,window.location.origin);for(const[p,f]of Object.entries(c))mt(f)&&(Array.isArray(f)?f.forEach(o=>s.searchParams.append(p+"[]",o)):s.searchParams.set(p,f));return s}const Ca={components:{CatalogueImports:Ot,CatalogueMultiSelect:qa,CatalogueProductCell:Oa},props:["config"],setup({config:t}){const{labels:c,urls:s,permissions:p,locale:f,vendor:o,lowStock:v}=t,r=c.workspace,x=[...Pt,...Pa].filter(e=>!(e==="cost"&&!p.see_cost)&&!(e==="vendor"&&o)),C=e=>{const n={...Dt,...e};return n.columns=["product",...n.columns.filter(d=>x.includes(d)&&d!=="product")],n},D=e=>Object.fromEntries(Object.entries(e??{}).filter(([n,d])=>mt(d)&&!(!p.see_cost&&/^(cost|margin)_/.test(n))&&!(o&&/^vendor_ids?$/.test(n)))),m=l(C(t.preferences?.display)),q=l(t.preferences?.views??[]),_=l(t.preferences?.defaultView??null),h=q.value.find(e=>e.id===_.value),g=l(C(h?.display??m.value)),N=l(ye(g.value)),U=b(()=>[...N.value.columns,...x.filter(e=>!N.value.columns.includes(e))]),M=l(h?.id??null),S=D(h?.filters),{q:j,...J}=S,$=l(J),B=l(ye($.value)),G=l(j??""),W=l(""),ee=l("basic"),z=l(null),u=l([]),O=l({}),H=l(1),A=l(1),X=l(0),te=l(0),ge=l(0),ue=l(!0),le=l(""),V=l(""),ie=l(!1),E=l([]),R=l(!1),pe=l([]),he=l(null),oe=l([]),ne=l(0),xe=l(0),ve=l(!1),k=l("new"),w=l(null),L=l(null),Q=l(null),ae=l(null),_e=l(null),se=l(null),re=l(null),$e=l(null),Ce=l(null),Se=l(""),ce=l(null),de=l(""),qe=l(""),Oe=l("");let De,be,Pe,Ae=0;const ke=(e,n={})=>ft(e,{csrfToken:t.csrf,...n}),we=e=>Object.values(e.errors||{}).flat()[0]||c.failed,Qe=new Intl.NumberFormat(f),Ye=new Intl.NumberFormat(f,{minimumFractionDigits:2,maximumFractionDigits:2}),Ge=new Intl.DateTimeFormat(f,{dateStyle:"medium",timeStyle:"short"}),Ze=e=>Qe.format(e??0),Ie=e=>mt(e)?Ye.format(Number(e)):"—",et=e=>e?Ge.format(new Date(e)):"—",tt=e=>e.thumbnail_url??(e.gallery_ids?.[0]?`${s.index}/${e.id}/images/${e.gallery_ids[0]}`:e.legacy_image),at=e=>s.edit.replace("__ID__",e.id),Ue=e=>s.create+"?duplicate="+e.id,Ne=b(()=>g.value.columns.filter(e=>x.includes(e))),Re=["total","approved","pending","rejected","draft","out_of_stock","changes_requested","suspended","inactive"],lt=b(()=>Re.filter((e,n)=>n<6||O.value[e]||$.value.status===e)),it=b(()=>$.value.stock_state==="out"?"out_of_stock":$.value.status||"total"),ot=e=>e==="total"?r.all_products:e==="out_of_stock"?r.out:c.statuses[e],st=b(()=>["in","low","out"].map(e=>({id:e,name:r[e]}))),nt=b(()=>Object.keys(c.statuses).filter(e=>e!=="active").map(e=>({id:e,name:c.statuses[e]}))),rt=["id","name","price","stock","approval_status","updated_at"],ct=e=>({id:r.newest,name:r.product,price:r.price,stock:r.stock,approval_status:r.status,updated_at:r.updated})[e],dt=b(()=>({...t.imports,mode:k.value})),a=b(()=>D({...$.value,q:G.value.trim()})),i=b(()=>u.value.length>0&&(R.value||u.value.every(e=>E.value.includes(e.id)))),y=b(()=>R.value?X.value:E.value.length),F=b(()=>{const e=Math.max(1,Math.min(H.value-2,A.value-4));return Array.from({length:Math.min(A.value,5)},(n,d)=>e+d)}),K=b(()=>[...p.publish?["publish","unpublish"]:[],...p.suspend?["suspend","deactivate","reactivate"]:[]]),Z=b(()=>[...["approved","rejected","changes_requested"].filter(e=>p[e]),...K.value,...p.bulk_edit?[...p.price?["price"]:[],...p.stock?["stock"]:[],"category","brand"]:[]]),me=e=>({approved:r.approve,rejected:r.reject,changes_requested:r.request_changes,price:r.update_price,stock:r.update_stock,category:r.assign_category,brand:r.assign_brand})[e]??r[e],P=b(()=>({price:"price",stock:"stock_quantity",category:"primary_category_id",brand:"brand_id"})[de.value]),I=b(()=>["rejected","changes_requested"].includes(de.value)),Y=e=>({vendor_ids:z.value?.vendors,category_ids:z.value?.categories.filter(n=>!n.parent_id),subcategory_ids:z.value?.categories.filter(n=>n.parent_id&&(!B.value.category_ids?.length||B.value.category_ids.includes(n.parent_id))),brand_ids:z.value?.brands,unit_ids:z.value?.units})[e]??[];function gt(e){return{vendor_ids:r.vendor,category_ids:r.category,subcategory_ids:c.fields.subcategory_id,brand_ids:r.brand,unit_ids:r.unit,q:r.product_name,name:r.product_name,sku:c.fields.sku,vendor_sku:c.fields.vendor_sku,barcode:c.fields.barcode,stock_state:r.stock_state,available:r.availability,published:r.publication}[e]??r[e]??e}function Ct(e,n){return Je[e]?n.map(d=>Y(e).find(T=>T.id===d)?.name??d).join(", "):e==="status"?c.statuses[n]:e==="published"?n==="1"?r.published:r.unpublished:e==="available"?n==="1"?r.available:r.unavailable:["type","stock_state","quality"].includes(e)?r[n]:n}const Nt=b(()=>Object.entries(a.value).map(([e,n])=>({field:e,label:gt(e),value:Ct(e,n)})));async function Ee(){z.value||(Pe??=ke(s.filterOptions).then(e=>{z.value=e}).catch(e=>{le.value=we(e)}).finally(()=>{Pe=null}),await Pe)}function Te(){E.value=[],R.value=!1}async function fe(e=1){clearTimeout(De),be?.abort();const n=new AbortController;be=n,ue.value=!0,le.value="";try{const d=await ke(vt(s.index,{...a.value,page:e,per_page:g.value.perPage,sort:g.value.sort,direction:g.value.direction}),{signal:n.signal});if(n.signal.aborted)return;if(e>d.last_page)return fe(d.last_page);u.value=d.data,O.value=d.counts,X.value=d.total,H.value=d.current_page,A.value=d.last_page,te.value=d.from??0,ge.value=d.to??0}catch(d){n.signal.aborted||(le.value=we(d))}finally{n.signal.aborted||(ue.value=!1)}}function Me(e){$.value=D(e),B.value=ye($.value),Te(),fe()}function Et(e,n=e){if(W.value===e&&ee.value===n){W.value="";return}W.value=e,ee.value=n,B.value=ye($.value),Ee()}function Tt(){Me(B.value),W.value=""}function Mt(){G.value="",Me({})}function Vt(e){if(e==="q"){G.value="";return}const n={...$.value};delete n[e],Me(n)}function Ft(e){const n={...$.value};delete n.status,delete n.stock_state,e==="out_of_stock"?n.stock_state="out":e!=="total"&&(n.status=e),Me(n)}function jt(e){const n=St[e];n&&(g.value.direction=g.value.sort===n&&g.value.direction==="asc"?"desc":"asc",g.value.sort=n,fe())}function Bt(e){g.value.perPage=Number(e),fe()}function Lt(e){R.value&&Te();const n=new Set(E.value);for(const d of u.value)e?n.add(d.id):n.delete(d.id);E.value=[...n]}function At(e,n){R.value&&(R.value=!1,E.value=u.value.map(d=>d.id)),E.value=n?[...new Set([...E.value,e])]:E.value.filter(d=>d!==e)}function It(){R.value=!0,E.value=[]}function Ut(e){pe.value=pe.value.includes(e)?pe.value.filter(n=>n!==e):[...pe.value,e]}function Rt(e){k.value=e,w.value.showModal()}function zt(e){he.value=e,_e.value.showModal()}async function Jt(e,n=1){if(!ve.value){n===1&&(he.value=e,oe.value=[],V.value="",se.value.showModal()),ve.value=!0;try{const d=await ke(vt(`${s.index}/${e.id}/activity`,{page:n}));oe.value=n===1?d.data:[...oe.value,...d.data],ne.value=d.current_page,xe.value=d.last_page}catch(d){V.value=we(d)}finally{ve.value=!1}}}function Wt(e=""){de.value=e,qe.value="",Oe.value="",V.value="",re.value.open||re.value.showModal(),["category","brand"].includes(e)&&Ee()}async function Ht(){if(!(ie.value||!y.value)){if(y.value>50){V.value=r.bulk_limit;return}ie.value=!0,V.value="";try{const e=R.value?{matching:a.value}:{ids:E.value};de.value==="delete"?await ke(s.bulkDelete,{method:"DELETE",body:e}):await ke(s.bulk,{method:"PATCH",body:{...e,action:de.value,reason:Oe.value,...P.value?{[P.value]:qe.value===""?null:qe.value}:{}}}),re.value.close(),Te(),document.dispatchEvent(new CustomEvent("success-toast",{detail:c.saved})),await fe(H.value)}catch(e){V.value=we(e)}finally{ie.value=!1}}}function Kt(e=!1){return vt(s.export,e&&!R.value?{ids:E.value}:a.value)}function Xt(){N.value=ye(g.value),V.value="",Q.value.showModal()}async function Ve(e,n,d){V.value="",ie.value=!0;try{return await ke(s.preferences,{method:"PUT",body:{display:e,views:n,defaultView:d}}),m.value=e,q.value=n,_.value=d,!0}catch(T){return V.value=we(T),!1}finally{ie.value=!1}}function Qt(e,n){const d=N.value.columns;N.value.columns=n?[...d,e]:d.filter(T=>T!==e)}function Yt(e,n){const d=[...N.value.columns],T=d.indexOf(e),ut=T+n;T<1||ut<1||ut>=d.length||(d.splice(T,1),d.splice(ut,0,e),N.value.columns=d)}async function Gt(){const e=C(N.value);await Ve(e,q.value,_.value)&&(g.value=e,Q.value.close(),fe())}function Zt(){N.value=C(Dt)}function ea(){Se.value="",ce.value=null,V.value="",ae.value.showModal()}async function ta(){const e=Se.value.trim();if(!e)return;const n=ce.value??`view-${Date.now()}-${++Ae}`,d=ce.value?q.value.map(T=>T.id===n?{...T,name:e}:T):[...q.value,{id:n,name:e,filters:ye(a.value),display:ye(g.value)}];await Ve(m.value,d,_.value)&&(Se.value="",ce.value=null)}function aa(e){const{q:n,...d}=D(e.filters);G.value=n??"",g.value=C(e.display),M.value=e.id,Me(d),Object.keys(d).some(T=>Je[T])&&Ee(),ae.value.close()}function la(e){ce.value=e.id,Se.value=e.name}async function ia(e){const n=q.value.map(d=>d.id===e.id?{...d,filters:ye(a.value),display:ye(g.value)}:d);await Ve(m.value,n,_.value)}async function oa(e){window.confirm(r.delete_view+" · "+e.name+"?")&&await Ve(m.value,q.value.filter(n=>n.id!==e.id),_.value===e.id?null:_.value)&&M.value===e.id&&(M.value=null)}function sa(e){return Ve(m.value,q.value,_.value===e.id?null:e.id)}function na(e){Ce.value=e,$e.value.showModal()}function ra(e){const n=Ce.value;$e.value.close(),e(n)}function ca(e){const n=c.fields[e.field]??r[e.field]??e.field,d=T=>T===null?"—":["price","vendor_cost"].includes(e.field)?Ie(Number(T)/100):typeof T=="object"?JSON.stringify(T):c.statuses[T]??T;return`${n} · ${d(e.old_value)} → ${d(e.new_value)}`}yt(G,()=>{Te(),clearTimeout(De),be?.abort(),De=setTimeout(()=>fe(),250)},{flush:"sync"});function ht(e){const n=L.value;n?.open&&!n.contains(e.target)&&(n.open=!1)}function da(){const e=L.value;e?.open&&(e.open=!1,e.querySelector("summary")?.focus())}return Ke(()=>{document.addEventListener("pointerdown",ht,!0),fe(),Object.keys($.value).some(e=>Je[e])&&Ee()}),Xe(()=>{document.removeEventListener("pointerdown",ht,!0),clearTimeout(De),be?.abort()}),{labels:c,urls:s,permissions:p,vendor:o,copy:r,lowStock:v,filters:$,filterDraft:B,criteria:a,query:G,panel:W,section:ee,options:z,rows:u,counts:O,page:H,last:A,first:te,end:ge,total:X,loading:ue,error:le,dialogError:V,busy:ie,columns:Ne,display:g,displaySorts:rt,sortName:ct,sortColumns:St,tabs:lt,activeTab:it,tabName:ot,stockStates:st,statuses:nt,chips:Nt,sections:$a,lookupFields:Je,fieldName:gt,lookup:Y,number:Ze,money:Ie,date:et,image:tt,editUrl:at,duplicateUrl:Ue,load:fe,loadOptions:Ee,openPanel:Et,applyFilters:Tt,clearFilters:Mt,removeChip:Vt,activateTab:Ft,sortBy:jt,setPageSize:Bt,allMatching:R,allPage:i,selected:E,selectionCount:y,pageNumbers:F,clearSelection:Te,togglePage:Lt,toggleProduct:At,selectMatching:It,expanded:pe,toggleVariants:Ut,importDialog:w,importMenu:L,closeImportMenuFromKeyboard:da,importMode:k,activeImport:dt,openImport:Rt,previewDialog:_e,activityDialog:se,currentProduct:he,preview:zt,activity:Jt,activityRows:oe,activityPage:ne,activityLast:xe,activityLoading:ve,formatAudit:ca,bulkDialog:re,bulkAction:de,bulkValue:qe,bulkReason:Oe,bulkActions:Z,statusActions:K,bulkField:P,needsReason:I,actionName:me,openBulk:Wt,commitBulk:Ht,exportUrl:Kt,settingsDialog:Q,preferencesDraft:N,preferenceOrder:U,openSettings:Xt,setColumn:Qt,moveColumn:Yt,savePreferences:Gt,resetPreferences:Zt,viewsDialog:ae,savedViews:q,defaultView:_,activeView:M,viewName:Se,renameId:ce,openViews:ea,saveView:ta,applyView:aa,beginRename:la,updateView:ia,deleteView:oa,setDefault:sa,menuDialog:$e,menuProduct:Ce,openMenu:na,fromMenu:ra}},template:`
      <section class="cw" :class="['cw-table-'+display.density,'cw-grid-'+display.gridDensity]">
        <header class="cw-heading">
            <div>
                <nav class="cw-breadcrumb" :aria-label="labels.catalogue_label"><span>{{ labels.catalogue_label }}</span><span aria-hidden="true">›</span><span>{{ copy.all_products }}</span></nav>
                <h2>{{ copy.title }}</h2><p>{{ copy.intro }}</p>
            </div>
            <div class="cw-header-actions">
                <details ref="importMenu" class="cw-dropdown" @keydown.esc.stop="closeImportMenuFromKeyboard">
                    <summary>↥ {{ copy.import_export }} <span aria-hidden="true">⌄</span></summary>
                    <div class="cw-menu">
                        <button v-if="permissions.import_new" type="button" @click="$event.target.closest('details').open=false; openImport('new')">{{ labels.import_new }}</button>
                        <button v-if="permissions.import_bulk" type="button" @click="$event.target.closest('details').open=false; openImport('bulk')">{{ labels.import_bulk }}</button>
                        <button v-if="permissions.import_history" type="button" @click="$event.target.closest('details').open=false; openImport('history')">{{ copy.import_history }}</button>
                        <a :href="exportUrl()" @click="$event.target.closest('details').open=false">{{ copy.export }}</a>
                    </div>
                </details>
                <button v-if="bulkActions.length" class="cw-btn" type="button" :disabled="!selectionCount" :title="!selectionCount?copy.select_first:undefined" @click="openBulk()">▤ {{ copy.bulk_actions }} <span aria-hidden="true">⌄</span></button>
                <a v-if="permissions.create" class="cw-btn cw-primary" :href="urls.create"><span aria-hidden="true">＋</span> {{ labels.create }}</a>
            </div>
        </header>

        <nav class="cw-tabs" :aria-label="copy.status">
            <button v-for="key in tabs" :key="key" type="button" :aria-pressed="activeTab===key" @click="activateTab(key)">
                {{ tabName(key) }}
                <span v-if="display.summaries" :class="['cw-count','cw-'+key]">{{ loading && !Object.hasOwn(counts,'total') ? '—' : number(counts[key] ?? 0) }}</span>
            </button>
        </nav>

        <div class="cw-toolbar">
            <label class="cw-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                <input v-model="query" type="search" :placeholder="copy.search" :aria-label="copy.search" maxlength="160">
            </label>
            <div class="cw-quick-filters">
                <button v-for="[key,label,area] in [
                    ...(!vendor?[['vendor',copy.vendor,'vendor']]:[]), ['category',copy.category,'basic'],
                    ['brand',copy.brand,'basic'], ['status',copy.status,'date_status'], ['availability',copy.availability,'inventory'],
                    ['price',copy.price.replace(/ (.*)$/, ''),'pricing'],
                ]" :key="key" type="button" class="cw-btn" :aria-expanded="panel===key" aria-controls="catalogue-inline-filters" @click="openPanel(key,area)">{{ label }} <span aria-hidden="true">⌄</span></button>
                <button type="button" class="cw-btn" :aria-expanded="panel==='more'" aria-controls="catalogue-inline-filters" @click="openPanel('more','basic')">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h7m4 0h7M3 12h12m4 0h2M3 18h3m4 0h11M10 4v4m5 2v4m-9 2v4"/></svg>
                    {{ copy.more_filters }}<span v-if="chips.length" class="cw-count">{{ chips.length }}</span>
                </button>
            </div>
            <div class="cw-view-tools">
                <button class="cw-btn cw-icon" type="button" :aria-label="copy.table" :title="copy.table" :aria-pressed="display.view==='table'" @click="display.view='table'"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5h13M8 12h13M8 19h13M3 5h1m-1 7h1m-1 7h1"/></svg></button>
                <button class="cw-btn cw-icon" type="button" :aria-label="copy.grid" :title="copy.grid" :aria-pressed="display.view==='grid'" @click="display.view='grid'"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></button>
                <button class="cw-btn cw-icon" type="button" :aria-label="copy.show_settings" :title="copy.settings" @click="openSettings"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 3h4l1 3 3 1 3 1v4l-2 2v2l-1 3-4 2-2-2h-2l-3 1-3-3 1-3-2-2V8l3-1 2-1z"/><circle cx="12" cy="12" r="3"/></svg></button>
                <button class="cw-btn cw-views" type="button" @click="openViews">{{ copy.saved_views }}</button>
            </div>
        </div>

        <form v-if="panel" id="catalogue-inline-filters" class="cw-filter-panel" @submit.prevent="applyFilters">
            <nav v-if="panel==='more'" class="cw-filter-tabs" :aria-label="copy.more_filters">
                <button v-for="area in sections.filter(item=>!vendor || item!=='vendor')" :key="area" class="cw-btn" :aria-pressed="section===area" type="button" @click="section=area">{{ copy[area] }}</button>
            </nav>
            <div class="cw-filter-grid">
                <template v-if="section==='basic'">
                    <label v-for="field in ['name','sku','vendor_sku','barcode'].filter(()=>panel==='more')" :key="field">{{ fieldName(field) }}<input v-model="filterDraft[field]" maxlength="160"></label>
                    <CatalogueMultiSelect v-for="field in (panel==='category'?['category_ids','subcategory_ids']:panel==='brand'?['brand_ids']:['category_ids','subcategory_ids','brand_ids'])"
                        :key="field" v-model="filterDraft[field]" :options="lookup(field)" :label="fieldName(field)" :copy="copy" @open="loadOptions" />
                    <label v-if="panel==='more'">{{ copy.type }}<select v-model="filterDraft.type"><option value="">{{ labels.all }}</option><option value="simple">{{ copy.simple }}</option><option value="variants">{{ copy.variants }}</option></select></label>
                </template>
                <template v-if="section==='pricing'">
                    <label v-for="field in ['price_min','price_max',...(panel==='more'?(permissions.see_cost?['cost_min','cost_max','margin_min','margin_max','vat']:['vat']):[])]"
                        :key="field">{{ copy[field] }}<input v-model="filterDraft[field]" inputmode="decimal" dir="ltr"></label>
                </template>
                <template v-if="section==='inventory'">
                    <label>{{ copy.stock_state }}<select v-model="filterDraft.stock_state"><option value="">{{ labels.all }}</option><option v-for="item in stockStates" :key="item.id" :value="item.id">{{ item.name }}</option></select></label>
                    <label>{{ copy.availability }}<select v-model="filterDraft.available"><option value="">{{ labels.all }}</option><option value="1">{{ copy.available }}</option><option value="0">{{ copy.unavailable }}</option></select></label>
                    <label v-if="panel==='more'" v-for="field in ['stock_min','stock_max']" :key="field">{{ copy[field] }}<input v-model="filterDraft[field]" inputmode="numeric" dir="ltr"></label>
                </template>
                <CatalogueMultiSelect v-if="section==='vendor'" v-model="filterDraft.vendor_ids" :options="lookup('vendor_ids')" :label="copy.vendor" :copy="copy" @open="loadOptions" />
                <template v-if="section==='features'">
                    <CatalogueMultiSelect v-model="filterDraft.unit_ids" :options="lookup('unit_ids')" :label="copy.unit" :copy="copy" @open="loadOptions" />
                    <label>{{ copy.attribute }}<input v-model="filterDraft.attribute" maxlength="160"></label>
                </template>
                <template v-if="section==='date_status'">
                    <label>{{ copy.status }}<select v-model="filterDraft.status"><option value="">{{ labels.all }}</option><option v-for="item in statuses" :key="item.id" :value="item.id">{{ item.name }}</option></select></label>
                    <label>{{ copy.publication }}<select v-model="filterDraft.published"><option value="">{{ labels.all }}</option><option value="1">{{ copy.published }}</option><option value="0">{{ copy.unpublished }}</option></select></label>
                    <label v-if="panel==='more'" v-for="field in ['created_from','created_to','updated_from','updated_to']" :key="field">{{ copy[field] }}<input v-model="filterDraft[field]" type="date"></label>
                </template>
                <label v-if="section==='quality'">{{ copy.quality }}<select v-model="filterDraft.quality"><option value="">{{ labels.all }}</option>
                    <option v-for="field in ['with_images','without_images','with_barcode','without_barcode','incomplete']" :key="field" :value="field">{{ copy[field] }}</option>
                </select></label>
            </div>
            <div class="cw-filter-actions"><button type="button" class="cw-btn" @click="panel=''">{{ labels.close }}</button><button type="submit" class="cw-btn cw-primary">{{ labels.apply }}</button></div>
        </form>

        <div v-if="chips.length" class="cw-chips">
            <button v-for="chip in chips" :key="chip.field" type="button" class="cw-chip" @click="removeChip(chip.field)">
                {{ chip.label }} · {{ chip.value }} <span aria-hidden="true">×</span>
            </button>
            <button class="cw-text-button" type="button" @click="clearFilters">{{ copy.clear_all }}</button>
        </div>

        <div v-if="selectionCount" class="cw-bulkbar" aria-live="polite">
            <input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage && selectionCount>0" :aria-label="copy.select_page" @change="togglePage($event.target.checked)">
            <strong>{{ copy.selected.replace(':count',number(selectionCount)) }}</strong>
            <button v-if="permissions.approved" class="cw-btn cw-green" type="button" @click="openBulk('approved')">✓ {{ copy.approve }}</button>
            <button v-if="permissions.rejected" class="cw-btn cw-danger" type="button" @click="openBulk('rejected')">× {{ copy.reject }}</button>
            <button v-if="statusActions.length || permissions.changes_requested" class="cw-btn" type="button" @click="openBulk()">{{ copy.change_status }} ⌄</button>
            <button v-if="permissions.bulk_edit && permissions.price" class="cw-btn" type="button" @click="openBulk('price')">{{ copy.update_price }}</button>
            <button v-if="permissions.bulk_edit && permissions.stock" class="cw-btn" type="button" @click="openBulk('stock')">{{ copy.update_stock }}</button>
            <a v-if="allMatching || selectionCount<=500" class="cw-btn" :href="exportUrl(true)">↓ {{ copy.export_selected }}</a>
            <button v-if="permissions.delete && !allMatching" class="cw-btn cw-danger" type="button" @click="openBulk('delete')">{{ copy.delete }}</button>
            <button v-if="!allMatching && allPage && total>selectionCount" class="cw-text-button" type="button" @click="selectMatching">{{ copy.select_matching.replace(':count',number(total)) }}</button>
            <button class="cw-text-button" type="button" @click="clearSelection">{{ copy.clear_selection }}</button>
        </div>

        <p v-if="error" class="cw-error" role="alert">{{ error }} <button class="cw-text-button" type="button" @click="load(page)">{{ copy.retry }}</button></p>
        <p v-if="loading && !rows.length" class="cw-empty" role="status">{{ copy.loading }}</p>
        <div v-else-if="!rows.length && !error" class="cw-empty"><strong>{{ copy.no_results }}</strong><p>{{ copy.empty_hint }}</p>
            <button v-if="chips.length" class="cw-btn" type="button" @click="clearFilters">{{ copy.clear_all }}</button>
        </div>

        <div v-if="rows.length && display.view==='table'" class="cw-table-wrap" :aria-busy="loading" role="region" tabindex="0" :aria-label="copy.table">
            <table class="cw-table">
                <thead><tr><th class="cw-selection"><input type="checkbox" :checked="allPage" :indeterminate.prop="!allPage && rows.some(row=>selected.includes(row.id))"
                    :aria-label="copy.select_page" @change="togglePage($event.target.checked)"></th>
                    <th v-for="column in columns" :key="column" :data-column="column"
                        :aria-sort="display.sort===sortColumns[column] ? (display.direction==='asc'?'ascending':'descending') : undefined">
                        <button v-if="sortColumns[column]" class="cw-head-sort" type="button" @click="sortBy(column)">{{ copy[column] }} <span aria-hidden="true">{{ display.sort===sortColumns[column] ? (display.direction==='asc'?'↑':'↓') : '↕' }}</span></button>
                        <template v-else>{{ copy[column] }}</template>
                    </th><th>{{ copy.actions }}</th>
                </tr></thead>
                <tbody>
                    <template v-for="product in rows" :key="product.id">
                        <tr>
                            <td><input type="checkbox" :checked="allMatching || selected.includes(product.id)" :aria-label="labels.select_product.replace(':name',product.label || product.sku)" @change="toggleProduct(product.id,$event.target.checked)"></td>
                            <td v-for="column in columns" :key="column" :data-column="column">
                                <CatalogueProductCell :product="product" :column="column" :copy="copy" :labels="labels" :image="image(product)" :money="money" :quantity="number" :date="date" :low-stock="lowStock" @preview="preview"/>
                                <button v-if="column==='product' && product.variants?.length" type="button" class="cw-text-button cw-variant-toggle" :aria-expanded="expanded.includes(product.id)" @click="toggleVariants(product.id)">
                                    {{ copy.variant_count.replace(':count',number(product.variants.length)) }} {{ expanded.includes(product.id) ? '⌃' : '⌄' }}
                                </button>
                            </td>
                            <td><div class="cw-row-actions">
                                <a v-if="permissions.edit" :href="editUrl(product)" :aria-label="labels.edit" :title="labels.edit" class="cw-action-icon">✎</a>
                                <button type="button" class="cw-action-icon" :aria-label="copy.more" :title="copy.more" @click="openMenu(product)">⋮</button>
                            </div></td>
                        </tr>
                        <tr v-if="expanded.includes(product.id)" class="cw-variant-row"><td :colspan="columns.length+2">
                            <table class="cw-variants"><thead><tr><th>{{ copy.variant }}</th><th>{{ copy.identifiers }}</th><th>{{ copy.price }}</th><th v-if="permissions.see_cost">{{ copy.cost }}</th><th>{{ copy.stock }}</th><th>{{ copy.availability }}</th></tr></thead>
                                <tbody><tr v-for="variant in product.variants" :key="variant.id">
                                    <td>{{ variant.options.map(option=>option.value).join(' / ') }}</td><td>{{ variant.sku }}<small v-if="variant.barcode"> · {{ variant.barcode }}</small></td>
                                    <td>{{ money(variant.price) }}</td><td v-if="permissions.see_cost">{{ money(variant.vendor_cost) }}</td>
                                    <td>{{ product.variant_stock?.[variant.id] == null ? '—' : number(product.variant_stock[variant.id]) }}</td><td>{{ variant.enabled ? copy.available : copy.unavailable }}</td>
                                </tr></tbody>
                            </table>
                        </td></tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div v-if="rows.length && display.view==='grid'" class="cw-grid" :aria-busy="loading">
            <article v-for="product in rows" :key="product.id" class="cw-card">
                <div class="cw-visual">
                    <img v-if="image(product)" :src="image(product)" :alt="product.label" loading="lazy" @error="$event.target.hidden=true">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10m-5-16 9 4"/></svg>
                    <input type="checkbox" :checked="allMatching || selected.includes(product.id)" :aria-label="labels.select_product.replace(':name',product.label || product.sku)" @change="toggleProduct(product.id,$event.target.checked)">
                    <button class="cw-action-icon" type="button" :aria-label="copy.more" @click="openMenu(product)">⋮</button>
                </div>
                <div class="cw-card-body">
                    <button class="cw-text-button cw-product-name" type="button" dir="auto" @click="preview(product)">{{ product.label || product.sku }}</button>
                    <div class="cw-card-fields">
                        <CatalogueProductCell v-for="field in columns.filter(column=>!['product','updated','stock','price','status'].includes(column))"
                            :key="field" :product="product" :column="field" :copy="copy" :labels="labels" :money="money" :quantity="number" :date="date" :low-stock="lowStock"/>
                        <small v-if="!columns.includes('type')">{{ product.variants?.length ? copy.variant_count.replace(':count',number(product.variants.length)) : copy.simple }}</small>
                    </div>
                    <div class="cw-card-bottom">
                        <CatalogueProductCell v-for="field in ['price','stock','status'].filter(column=>columns.includes(column))"
                            :key="field" :product="product" :column="field" :copy="copy" :labels="labels" :money="money" :quantity="number" :date="date" :low-stock="lowStock"/>
                    </div>
                    <a v-if="permissions.edit" class="cw-text-button" :href="editUrl(product)">{{ labels.edit }}</a>
                </div>
            </article>
        </div>

        <footer class="cw-footer" v-if="total">
            <p>{{ copy.results.replace(':first',number(first)).replace(':last',number(end)).replace(':total',number(total)) }}</p>
            <div><label>{{ copy.rows_per_page }} <select :value="display.perPage" @change="setPageSize($event.target.value)"><option v-for="size in [25,50,100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
                <div class="cw-pagination" role="group" :aria-label="copy.rows_per_page">
                    <button class="cw-btn" type="button" :disabled="page===1 || loading" :aria-label="copy.previous" @click="load(page-1)">‹</button>
                    <button v-for="target in pageNumbers" :key="target" :class="['cw-btn',{'cw-primary':target===page}]" type="button" :aria-current="target===page?'page':undefined" @click="load(target)">{{ number(target) }}</button>
                    <template v-if="pageNumbers.at(-1)<last"><span aria-hidden="true">…</span><button class="cw-btn" type="button" @click="load(last)">{{ number(last) }}</button></template>
                    <button class="cw-btn" type="button" :disabled="page===last || loading" :aria-label="copy.next" @click="load(page+1)">›</button>
                </div>
            </div>
        </footer>

        <dialog ref="importDialog" class="catalogue-import-dialog cw-dialog cw-import">
            <div class="cw-dialog-head"><h3>{{ importMode==='new'?labels.import_new:importMode==='bulk'?labels.import_bulk:copy.import_history }}</h3><button type="button" class="cw-btn" @click="importDialog.close()">{{ labels.close }}</button></div>
            <CatalogueImports :key="importMode" :config="activeImport" />
        </dialog>
        <dialog ref="settingsDialog" class="cw-dialog" aria-labelledby="cw-settings-title">
            <form @submit.prevent="savePreferences">
                <div class="cw-dialog-head"><h3 id="cw-settings-title">{{ copy.settings }}</h3><button class="cw-btn" type="button" @click="settingsDialog.close()">{{ labels.close }}</button></div>
                <div class="cw-filter-grid">
                    <label>{{ copy.default_view }}<select v-model="preferencesDraft.view"><option value="table">{{ copy.table }}</option><option value="grid">{{ copy.grid }}</option></select></label>
                    <label>{{ copy.table_density }}<select v-model="preferencesDraft.density"><option v-for="value in ['compact','comfortable']" :key="value" :value="value">{{ copy[value] }}</option></select></label>
                    <label>{{ copy.grid_density }}<select v-model="preferencesDraft.gridDensity"><option v-for="value in ['compact','comfortable']" :key="value" :value="value">{{ copy[value] }}</option></select></label>
                    <label>{{ copy.rows_per_page }}<select v-model.number="preferencesDraft.perPage"><option v-for="size in [25,50,100]" :key="size" :value="size">{{ number(size) }}</option></select></label>
                    <label>{{ copy.sort }}<select v-model="preferencesDraft.sort"><option v-for="sort in displaySorts" :key="sort" :value="sort">{{ sortName(sort) }}</option></select></label>
                    <label>{{ copy.sort }}<select v-model="preferencesDraft.direction"><option value="asc">{{ copy.ascending }}</option><option value="desc">{{ copy.descending }}</option></select></label>
                </div>
                <label class="cw-check"><input type="checkbox" v-model="preferencesDraft.summaries"> {{ copy.show_summaries }}</label>
                <h4>{{ copy.visible_fields }}</h4>
                <div v-for="field in preferenceOrder" :key="field" class="cw-preference-row">
                    <label class="cw-check"><input type="checkbox" :disabled="field==='product'" :checked="preferencesDraft.columns.includes(field)" @change="setColumn(field,$event.target.checked)"> {{ copy[field] }}</label>
                    <div v-if="field!=='product' && preferencesDraft.columns.includes(field)">
                        <button class="cw-btn cw-icon" type="button" :disabled="preferencesDraft.columns.indexOf(field)<=1" :aria-label="copy.move_up+' · '+copy[field]" @click="moveColumn(field,-1)">↑</button>
                        <button class="cw-btn cw-icon" type="button" :disabled="preferencesDraft.columns.at(-1)===field" :aria-label="copy.move_down+' · '+copy[field]" @click="moveColumn(field,1)">↓</button>
                    </div>
                </div>
                <p v-if="dialogError" class="cw-error" role="alert">{{ dialogError }}</p>
                <div class="cw-filter-actions"><button class="cw-btn" type="button" @click="resetPreferences">{{ copy.reset }}</button><button class="cw-btn cw-primary" type="submit" :disabled="busy">{{ labels.save }}</button></div>
            </form>
        </dialog>

        <dialog ref="viewsDialog" class="cw-dialog" aria-labelledby="cw-views-title">
            <div class="cw-dialog-head"><h3 id="cw-views-title">{{ copy.saved_views }}</h3><button class="cw-btn" type="button" @click="viewsDialog.close()">{{ labels.close }}</button></div>
            <form class="cw-save-view" @submit.prevent="saveView">
                <label>{{ copy.view_name }}<input v-model="viewName" maxlength="80"></label>
                <button type="submit" class="cw-btn cw-primary" :disabled="busy || !viewName.trim()">{{ renameId ? copy.rename : copy.save_view }}</button>
                <button v-if="renameId" type="button" class="cw-btn" @click="renameId=null; viewName=''">{{ labels.close }}</button>
            </form>
            <p v-if="!savedViews.length">{{ copy.empty_views }}</p>
            <div v-for="view in savedViews" :key="view.id" class="cw-saved-row">
                <button class="cw-text-button" type="button" :aria-current="activeView===view.id?'true':undefined" @click="applyView(view)">{{ view.name }}</button>
                <span v-if="view.id===defaultView" class="cw-count">{{ copy.default_label }}</span>
                <div>
                    <button type="button" class="cw-btn" :disabled="busy" @click="beginRename(view)">{{ copy.rename }}</button>
                    <button type="button" class="cw-btn" :disabled="busy" @click="updateView(view)">{{ copy.update_view }}</button>
                    <button type="button" class="cw-btn" :disabled="busy" @click="setDefault(view)">{{ defaultView===view.id ? copy.remove_default : copy.set_default }}</button>
                    <button type="button" class="cw-btn cw-danger" :disabled="busy" @click="deleteView(view)">{{ copy.delete }}</button>
                </div>
            </div>
            <p v-if="dialogError" class="cw-error" role="alert">{{ dialogError }}</p>
        </dialog>

        <dialog ref="bulkDialog" class="cw-dialog" aria-labelledby="cw-bulk-title">
            <form @submit.prevent="commitBulk">
                <div class="cw-dialog-head"><h3 id="cw-bulk-title">{{ actionName(bulkAction) || copy.bulk_actions }}</h3><button class="cw-btn" type="button" @click="bulkDialog.close()">{{ labels.close }}</button></div>
                <label v-if="bulkAction!=='delete'">{{ copy.choose_action }}<select :value="bulkAction" required @change="openBulk($event.target.value)">
                    <option value="">{{ labels.none }}</option><option v-for="action in bulkActions" :key="action" :value="action">{{ actionName(action) }}</option>
                </select></label>
                <label v-if="needsReason">{{ copy.reason }}<textarea v-model="bulkReason" required maxlength="2000"></textarea></label>
                <label v-if="['price','stock'].includes(bulkAction)">{{ copy[bulkAction] }}<input v-model="bulkValue" required :inputmode="bulkAction==='price'?'decimal':'numeric'"></label>
                <label v-if="['category','brand'].includes(bulkAction)">{{ copy[bulkAction] }}<select v-model="bulkValue" :required="bulkAction==='category'">
                    <option value="">{{ labels.none }}</option><option v-for="item in lookup(bulkAction+'_ids')" :key="item.id" :value="item.id">{{ item.name }}</option>
                </select></label>
                <p>{{ copy.confirm_bulk.replace(':count',number(selectionCount)) }}</p><p v-if="dialogError" class="cw-error" role="alert">{{ dialogError }}</p>
                <div class="cw-filter-actions"><button class="cw-btn cw-primary" type="submit" :disabled="busy || !bulkAction">{{ copy.confirm }}</button></div>
            </form>
        </dialog>
        <dialog ref="menuDialog" class="cw-dialog cw-context" aria-labelledby="cw-menu-title">
            <div class="cw-dialog-head"><h3 id="cw-menu-title">{{ menuProduct?.label || copy.more }}</h3><button class="cw-btn" type="button" @click="menuDialog.close()">{{ labels.close }}</button></div>
            <template v-if="menuProduct"><button class="cw-btn" type="button" @click="fromMenu(preview)">{{ copy.preview }}</button>
                <a v-if="permissions.edit" class="cw-btn" :href="editUrl(menuProduct)">{{ labels.edit }}</a>
                <a v-if="permissions.create" class="cw-btn" :href="duplicateUrl(menuProduct)">{{ copy.duplicate }}</a>
                <button v-if="permissions.audit" class="cw-btn" type="button" @click="fromMenu(activity)">{{ copy.activity }}</button>
            </template>
        </dialog>
        <dialog ref="previewDialog" class="cw-dialog" aria-labelledby="cw-preview-title">
            <div class="cw-dialog-head"><h3 id="cw-preview-title">{{ currentProduct?.label || copy.preview }}</h3><button class="cw-btn" type="button" @click="previewDialog.close()">{{ labels.close }}</button></div>
            <template v-if="currentProduct">
                <img v-if="image(currentProduct)" class="cw-preview-image" :src="image(currentProduct)" :alt="currentProduct.label">
                <div class="cw-filter-grid">
                    <div v-for="field in ['identifiers','category','vendor','brand','price','stock','status','type']" :key="field">
                        <strong>{{ copy[field] }}</strong><CatalogueProductCell :product="currentProduct" :column="field" :copy="copy" :labels="labels" :money="money" :quantity="number" :date="date" :low-stock="lowStock" />
                    </div>
                </div>
                <p class="cw-description" dir="auto">{{ (config?.locale==='ar'?currentProduct.description_ar:currentProduct.description_en) || currentProduct.description_en || currentProduct.description_ar }}</p>
            </template>
        </dialog>
        <dialog ref="activityDialog" class="cw-dialog" aria-labelledby="cw-activity-title">
            <div class="cw-dialog-head"><h3 id="cw-activity-title">{{ copy.activity }} · {{ currentProduct?.label }}</h3><button class="cw-btn" type="button" @click="activityDialog.close()">{{ labels.close }}</button></div>
            <p v-if="dialogError" class="cw-error" role="alert">{{ dialogError }}</p>
            <p v-else-if="activityLoading">{{ labels.loading }}</p>
            <p v-else-if="!activityRows.length">{{ copy.empty_activity }}</p>
            <div v-for="entry in activityRows" :key="entry.id" class="cw-activity-entry"><time>{{ date(entry.created_at) }}</time><p>{{ formatAudit(entry) }}</p></div>
            <button v-if="activityPage<activityLast" class="cw-btn" type="button" :disabled="activityLoading" @click="activity(currentProduct,activityPage+1)">{{ copy.next }}</button>
        </dialog>
      </section>
    `},Na={components:{FilterDrawer:pa,ProductEditor:Sa,CatalogueWorkspace:Ca},props:{config:{type:Object,required:!0}},setup({config:t}){const{labels:c,urls:s,permissions:p,mode:f,vendor:o}=t,v=["approvals","changes"].includes(f),r=()=>({status:""}),x=l(r()),C=l(r()),D=l(""),m=l([]),q=l({}),_=l(1),h=l(1),g=l(t.editor),N=l(null),U=l({}),M=l(""),S=l(!1),j=l(!1),J=l(null),$=l(!1),B=l([]),G=l(null),W=l(""),ee=l(""),z=l(null),u=l(1),O=l(1);let H,A;const X=(k,w={})=>ft(k,{csrfToken:t.csrf,...w}),te=k=>Object.values(k.errors||{}).flat()[0]||(k.status||k.endpoint?`${c.failed} (${k.status||"network"}${k.endpoint?` · ${k.endpoint}`:""})`:c.failed),ge=()=>document.dispatchEvent(new CustomEvent("success-toast",{detail:c.saved})),ue=b(()=>Object.values(x.value).filter(k=>k!=="").length),le=["total","approved","draft","pending","changes_requested","rejected","suspended","out_of_stock"];async function V(k=1){if(t.editor!==null||!v)return;clearTimeout(H),A?.abort();const w=new AbortController;A=w,$.value=!0,M.value="";try{const L=await X(Le(s.list,{q:D.value.trim(),page:k,...x.value}),{signal:w.signal});if(w.signal.aborted)return;if(k>L.last_page){await V(L.last_page);return}m.value=L.data,q.value=L.counts,_.value=L.current_page,h.value=L.last_page,B.value=[]}catch(L){w.signal.aborted||(M.value=te(L))}finally{w.signal.aborted||($.value=!1)}}async function ie(){if(!N.value)try{N.value=await X(s.options),M.value="",U.value.options&&(U.value={})}catch(k){M.value=te(k),g.value&&(U.value={options:[M.value]})}}function E(){C.value={...x.value}}function R(){x.value={...C.value},V()}function pe(){C.value=r(),R()}async function he({payload:k,files:w,draft:L}){if(j.value)return;j.value=!0,U.value={};const Q=g.value.id;try{const ae=Q?`${s.index}/${Q}`:s.index;let _e;if(w.length){const se=new FormData;Q&&se.append("_method","PUT"),se.append("editor_payload",JSON.stringify(k)),w.forEach(re=>se.append("uploads[]",re)),J.value=0,_e=await ua(ae,se,t.csrf,re=>{J.value=re})}else _e=await X(ae,{method:Q?"PUT":"POST",body:k});if(S.value=!0,ge(),t.editor!==null){await We(),window.location.assign(L?s.edit.replace("__ID__",_e.id):s.list);return}await V(_.value)}catch(ae){U.value=Object.keys(ae.errors||{}).length?ae.errors:{product:[te(ae)]}}finally{J.value=null,j.value=!1}}async function oe(){if(!j.value){j.value=!0;try{await X(s.review,{method:"POST",body:{ids:B.value,decision:W.value,reason:ee.value}}),W.value="",ee.value="",G.value=null,ge(),await V(_.value)}catch(k){M.value=te(k)}finally{j.value=!1}}}function ne(k,w=k.gallery_ids?.[0]){return w?k.gallery_urls?.[w]??`${s.index}/${k.id}/images/${w}`:k.legacy_image}function xe(k,w){return w==null||w===""?"—":["price","vendor_cost"].includes(k)?(Number(w)/100).toFixed(2):typeof w=="boolean"?w?c.yes:c.no:typeof w=="object"?JSON.stringify(w):w}async function ve(k=1){try{const w=await X(Le(s.notifications,{page:k}));z.value=w.data,u.value=w.current_page,O.value=w.last_page}catch(w){M.value=te(w)}}return Ke(()=>t.editor!==null?ie():v&&V()),Xe(()=>{clearTimeout(H),A?.abort()}),yt(D,()=>{clearTimeout(H),A?.abort(),H=setTimeout(()=>V(),250)}),{config:t,labels:c,urls:s,permissions:p,mode:f,vendor:o,api:X,reviewMode:v,query:D,rows:m,filters:x,draft:C,uploadProgress:J,loadOptions:ie,counts:q,summaryFields:le,page:_,last:h,loading:$,editor:g,options:N,errors:U,error:M,busy:j,saved:S,selected:B,expanded:G,decision:W,reason:ee,messages:z,messagePage:u,messageLast:O,activeFilters:ue,load:V,openFilters:E,applyFilters:R,resetFilters:pe,save:he,review:oe,imageUrl:ne,compareValue:xe,loadMessages:ve}},template:`
      <template v-if="config.editor !== null">
        <ProductEditor :key="editor?.id ?? 'new'" :record="editor || {}" :options="options" :labels="labels" :permissions="permissions" :vendor="vendor" :saved="saved"
          :errors="errors" :busy="busy" :api="api" :urls="urls" :locale="config.locale" :upload-progress="uploadProgress" @save="save" @load-options="loadOptions" />
      </template>
      <CatalogueWorkspace v-else-if="!reviewMode" :config="config" />
      <template v-else>
        <header class="page-heading catalogue-page-heading">
          <div>
            <span class="eyebrow">{{ labels.catalogue_label }}</span>
            <h2>{{ labels[mode] }}</h2>
            <p>{{ mode === 'approvals' ? labels.approvals_intro : labels.changes_intro }}</p>
          </div>
        </header>
        <section class="panel">
          <div class="catalogue-toolbar">
            <label class="catalogue-search"><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg><input v-model="query" type="search" maxlength="160" :placeholder="labels.search" :aria-label="labels.search"></label>
            <div class="catalogue-actions">
              <FilterDrawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply" :reset-label="labels.reset"
                  :active-count="activeFilters" @open="openFilters" @apply="applyFilters" @reset="resetFilters">
                <label>{{ labels.status }}
                    <select v-model="draft.status">
                        <option value="">{{ labels.statuses.pending }}</option>
                        <option v-for="value in ['approved','rejected','changes_requested']" :key="value" :value="value">{{ labels.statuses[value] }}</option>
                    </select>
                </label>
              </FilterDrawer>
            </div>
          </div>
          <div class="catalogue-summary">
            <span v-for="key in summaryFields" :key="key">{{ labels.statuses[key] ?? labels[key] }} <strong>{{ counts[key] ?? 0 }}</strong></span>
          </div>
          <p v-if="error" class="text-danger panel-body" role="alert">{{ error }}</p>
          <form v-if="selected.length" class="panel-body catalogue-actions" @submit.prevent="review">
              <select v-model="decision" :aria-label="labels.decision" required>
                <option value="">{{ labels.decision }}</option>
                <option v-for="value in ['approved','rejected','changes_requested'].filter(value=>permissions[value])" :key="value" :value="value">{{ labels.statuses[value] }}</option>
              </select>
              <input v-if="decision && decision !== 'approved'" v-model="reason" :placeholder="labels.reason" :aria-label="labels.reason" required maxlength="2000">
              <button class="btn btn-primary" :disabled="busy">{{ labels.apply }}</button>
          </form>
          <div class="table-wrap" :aria-busy="loading">
            <table class="catalogue-table">
              <thead><tr>
                <th v-if="!vendor" scope="col">{{ labels.select }}</th>
                <th scope="col">{{ labels.product }}</th>
                <th>{{ labels.fields.sku }}</th><th>{{ labels.status }}</th><th>{{ labels.reason }}</th><th>{{ labels.actions }}</th>
              </tr></thead>
              <tbody>
                <template v-for="record in rows" :key="record.id">
                  <tr>
                    <td v-if="!vendor"><input v-if="record.status==='pending' && (permissions.approved || permissions.rejected || permissions.changes_requested)" v-model="selected" type="checkbox" :value="record.id" :aria-label="labels.select + ' ' + record.product.sku"></td>
                    <td>{{ record.product.label || '—' }}<small v-if="record.product.vendor_name"> · {{ record.product.vendor_name }}</small></td>
                    <td><bdi>{{ record.product.sku }}</bdi></td><td>{{ labels.statuses[record.status] }}</td><td>{{ record.reason ?? '—' }}</td>
                    <td><button class="btn btn-light btn-small" type="button" @click="expanded=expanded===record.id?null:record.id">{{ labels.compare }}</button></td>
                  </tr>
                  <tr v-if="expanded===record.id"><td :colspan="vendor?5:6">
                    <table class="catalogue-review-table"><thead><tr><th>{{ labels.field }}</th><th>{{ labels.current }}</th><th>{{ labels.proposed }}</th></tr></thead>
                    <tbody><tr v-for="(value,field) in record.proposed" :key="field"><td>{{ labels.fields[field] ?? field }}</td><td><template v-if="field==='gallery_ids'"><img v-for="image in record.existing[field] || []" :key="image" class="catalogue-review-image" :src="imageUrl(record.product,image)" :alt="labels.images"></template><template v-else>{{ compareValue(field,record.existing[field]) }}</template></td>
                        <td><template v-if="field==='gallery_ids'"><img v-for="image in value || []" :key="image" class="catalogue-review-image" :src="imageUrl(record.product,image)" :alt="labels.images"></template><template v-else>{{ compareValue(field,value) }}</template></td></tr></tbody>
                    </table>
                  </td></tr>
                </template>
              </tbody>
            </table>
          </div>
          <p v-if="!rows.length" class="panel-body catalogue-empty" role="status">{{ loading ? labels.loading : labels.empty }}</p>
          <div v-if="last>1" class="catalogue-pagination">
              <button class="btn btn-light" :disabled="page<=1 || loading" @click="load(page-1)">{{ labels.previous }}</button>
              <span>{{ page }} / {{ last }}</span>
              <button class="btn btn-light" :disabled="page>=last || loading" @click="load(page+1)">{{ labels.next }}</button>
          </div>
        </section>
      </template>
      <details v-if="config.editor===null" class="panel panel-body catalogue-feeds" @toggle="$event.target.open && loadMessages()">
            <summary>{{ labels.notifications }}</summary>
            <ul v-if="messages?.length"><li v-for="message in messages" :key="message.id"><a class="text-link" :href="message.url"><bdi>{{ message.sku }}</bdi></a> · {{ labels.statuses[message.event] ?? labels.import_status[message.event] ?? labels[message.event] }}<p v-if="message.reason">{{ message.reason }}</p></li></ul>
            <p v-else>{{ labels.empty }}</p>
            <div v-if="messageLast>1" class="catalogue-pagination"><button class="btn btn-light" :disabled="messagePage<=1" @click="loadMessages(messagePage-1)">{{ labels.previous }}</button><button class="btn btn-light" :disabled="messagePage>=messageLast" @click="loadMessages(messagePage+1)">{{ labels.next }}</button></div>
      </details>
    `},bt=document.getElementById("product-catalogue"),He=document.getElementById("product-catalogue-config");function $t(t,c,s){const p=f=>{console.error("Product catalogue failed to render.",f);const o=document.createElement("p");o.className="panel-body text-danger",o.setAttribute("role","alert"),o.textContent=s.labels?.failed||"The catalogue could not be loaded.",t.replaceChildren(o)};try{const f=va(c,{config:s});f.config.errorHandler=p,f.mount(t)}catch(f){p(f)}}if(bt&&He)try{$t(bt,Na,JSON.parse(He.textContent))}catch(t){console.error("Product catalogue configuration is invalid.",t),bt.replaceChildren(Object.assign(document.createElement("p"),{className:"panel-body text-danger",textContent:"The catalogue could not be loaded."}))}const qt=document.getElementById("product-catalogue-import");qt&&He&&$t(qt,Ot,JSON.parse(He.textContent));
