import"./vue.esm-bundler-CeAhnq55.js";import{c as Ue,r as ht,u as ba}from"./api-CVzQe9es.js";import{F as ma}from"./FilterDrawer-ByT7Jft9.js";import{n as Xe,c as p,r as l,b as Le,w as _t,d as Qe,o as Ye,a as fa}from"./runtime-dom.esm-bundler-VbUu4wz_.js";import{C as ya}from"./catalogue-workspace-CeACEf8E.js";const ga={props:{field:String,label:String,modelValue:[String,Number,Boolean],error:String,disabled:Boolean,required:Boolean,readonly:Boolean,type:String,inputmode:String,dir:String,maxlength:[String,Number],placeholder:String},emits:["update:modelValue"],template:`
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
    `},ha={props:["modelValue","choices","labels","disabled","field","fallback","invalid","label"],emits:["update:modelValue"],setup(t,{emit:c}){const i=l(!1),v=l(""),m=l(null),s=l(null),f=p(()=>t.choices.find(O=>String(O.id)===String(t.modelValue))??t.fallback),r=p(()=>{const O=v.value.trim().toLocaleLowerCase();return t.choices.filter(S=>!O||`${S.name} ${S.code??""}`.toLocaleLowerCase().includes(O))});function w(){i.value=!i.value,v.value="",i.value&&Xe(()=>m.value?.focus())}function C(){i.value=!1,s.value?.focus()}function q(O){c("update:modelValue",O),C()}function b(O){O.preventDefault();const S=[...O.currentTarget.querySelectorAll(".product-lookup-option")],_=S.indexOf(document.activeElement),N=O.key==="ArrowDown"?_+1:_<0?S.length-1:_-1;S[Math.min(Math.max(0,N),S.length-1)]?.focus()}return{open:i,query:v,input:m,trigger:s,selected:f,matching:r,show:w,close:C,select:q,focusOption:b}},template:`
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
    `},_a={props:["items","labels","copy","disabled","error","productName","legacyImage"],emits:["add","move","remove","replace"],setup(t,{emit:c}){const i=l(null),v=l(null),m=l(null),s=l(null);function f(C=null){v.value=C,i.value.click()}function r(C){const q=[...C.target.files];v.value===null?c("add",q):q[0]&&c("replace",v.value,q[0]),C.target.value=""}function w(C,q){if(t.disabled)return;const b=[...C.dataTransfer.files];b.length&&q===null?c("add",b):b.length&&q!==null?c("replace",q,b[0]):m.value!==null&&q!==null&&c("move",m.value,q),m.value=null,s.value=null}return{picker:i,dragging:m,over:s,choose:f,picked:r,drop:w}},template:`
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
    `},ka={props:["copy","product","expanded"],template:`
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
    `},wt=20,wa=50;function xt(t){return[...t.normalize("NFKC").toLowerCase().replace(/[\u0640\u064B-\u065F\u0670]/g,"").trim().replace(/[\s_]+/g,"_").replace(/[^\p{L}\p{M}\p{N}_-]/gu,"").replace(/^[_-]+|[_-]+$/g,"")].slice(0,wa).join("").replace(/[_-]+$/,"")}const xa={props:{modelValue:Array,suggestions:Array,copy:Object,disabled:Boolean,error:String},emits:["update:modelValue"],setup(t,{emit:c}){const i=l(""),v=l(null),m=l(!1),s=l(-1),f=p(()=>{const u=xt(i.value);return t.suggestions.filter($=>!t.modelValue.includes($)&&$!==u&&$.includes(u)).sort(($,h)=>h.startsWith(u)-$.startsWith(u)).slice(0,8)}),r=p(()=>t.modelValue.length>=wt);function w(u){const k=u.split(/[#＃,،;؛\n]+/).map(xt).filter(Boolean),$=[...new Set([...t.modelValue,...k])].slice(0,wt);$.length!==t.modelValue.length&&c("update:modelValue",$),i.value="",s.value=-1}function C(u){c("update:modelValue",t.modelValue.filter(k=>k!==u)),v.value?.focus()}function q(){if(m.value=!0,s.value=-1,/[,،;؛\n]|[^#＃\s]\s*[#＃]/.test(i.value)){const u=i.value.search(/[#＃,،;؛\n][^#＃,،;؛\n]*$/),k=i.value.slice(u).replace(/^[,،;؛\n]/,"");w(i.value.slice(0,u)),i.value=k}}function b(u){const k=u.clipboardData.getData("text");/[#＃,،;؛\n]/.test(k)&&(u.preventDefault(),w(i.value+k))}function O(u){u.isComposing||(u.preventDefault(),w(f.value[s.value]??i.value))}function S(u){m.value=!0;const k=f.value.length;k&&(s.value=s.value<0&&u<0?k-1:(s.value+u+k)%k)}function _(u){!i.value&&!u.repeat&&t.modelValue.length&&c("update:modelValue",t.modelValue.slice(0,-1))}function N(){m.value=!1,w(i.value)}return{text:i,input:v,open:m,active:s,matching:f,full:r,add:w,remove:C,typed:q,paste:b,enter:O,move:S,backspace:_,blur:N}},template:`
        <div class="pe-tags">
            <div class="pe-tags-box" :class="{'pe-invalid':error}" @click.self="input?.focus()">
                <span v-for="tag in modelValue" :key="tag" class="pe-tag"><bdi>#{{ tag }}</bdi>
                    <button type="button" :disabled="disabled" :aria-label="copy.remove_tag + ': ' + tag" @click="remove(tag)">×</button>
                </span>
                <input v-if="!full" ref="input" id="product-field-tags" v-model="text" type="text" :dir="text ? 'auto' : undefined" autocomplete="off" maxlength="50"
                    :placeholder="modelValue.length ? '' : copy.add_tag" :disabled="disabled" role="combobox" aria-autocomplete="list"
                    :aria-expanded="open && matching.length > 0" aria-controls="product-tag-options"
                    :aria-activedescendant="active < 0 ? undefined : 'product-tag-option-' + active" :aria-invalid="Boolean(error) || undefined"
                    @input="typed" @paste="paste" @focus="open=true" @click="open=true" @blur="blur" @keydown.enter="enter"
                    @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.backspace="backspace" @keydown.esc="open=false">
            </div>
            <div v-if="!full && open && matching.length" id="product-tag-options" class="product-lookup-menu" role="listbox" :aria-label="copy.suggested_tags">
                <div v-for="(tag,index) in matching" :key="tag" :id="'product-tag-option-'+index" role="option" :aria-selected="index===active"
                    class="pe-tag-option" @mousedown.prevent="add(tag)"><bdi>#{{ tag }}</bdi></div>
            </div>
            <small v-if="error" class="pe-error">{{ error }}</small>
        </div>
    `},St=100;function Sa(){const t=crypto.getRandomValues(new Uint8Array(16));t[6]=t[6]&15|64,t[8]=t[8]&63|128;const c=Array.from(t,i=>i.toString(16).padStart(2,"0")).join("");return[c.slice(0,8),c.slice(8,12),c.slice(12,16),c.slice(16,20),c.slice(20)].join("-")}function Dt(t){return JSON.stringify(t.map(({name:c,value:i})=>[c.trim().toLocaleLowerCase(),i.trim().toLocaleLowerCase()]).sort())}function Da(t){const c=new Map;for(const i of t.filter(v=>v.enabled))for(const{name:v,value:m}of i.options)c.has(v)||c.set(v,new Set),c.get(v).add(m);return[...c].slice(0,3).map(([i,v])=>({name:i,values:[...v].join(", ")}))}const qa={props:["rows","stock","media","copy","labels","permissions","disabled","stockDisabled","vendor","errors"],setup(t){const c=l(Da(t.rows)),i=l([]),v=l(!t.rows.length),m=l(""),s=l(t.permissions.stock?"stock":"enabled"),f=l(""),r=p(()=>[...t.permissions.cost?["vendor_cost"]:[],...t.permissions.price&&!t.vendor?["price"]:[],...t.permissions.stock?["stock"]:[],"enabled"]),w=_=>[...new Map(_.split(/[,،\n]/).map(N=>N.trim()).filter(Boolean).map(N=>[N.toLocaleLowerCase(),N])).values()],C=_=>_.options.map(N=>N.value).join(" / "),q=p(()=>t.rows.length>0&&i.value.length===t.rows.length);function b(){m.value="";const _=c.value.map(h=>({name:h.name.trim(),values:w(h.values)}));if(_.length===0||_.some(h=>!h.name||!h.values.length||h.name.length>60||h.values.some(B=>B.length>60))||new Set(_.map(h=>h.name.toLocaleLowerCase())).size!==_.length||_.reduce((h,B)=>h*B.values.length,1)>St){m.value=t.copy.variant_limit;return}const u=new Set(t.rows.map(h=>Dt(h.options))),$=_.reduce((h,{name:B,values:X})=>h.flatMap(J=>X.map(E=>[...J,{name:B,value:E}])),[[]]).filter(h=>!u.has(Dt(h)));if(t.rows.length+$.length>St){m.value=t.copy.variant_limit;return}for(const h of $)t.rows.push({id:Sa(),options:h,enabled:!0,image_id:null});v.value=!1}function O(_){if(_.sku){_.enabled=!1;return}t.rows.splice(t.rows.indexOf(_),1),delete t.stock[_.id],i.value=i.value.filter(N=>N!==_.id)}function S(){if(!(s.value==="stock"?t.stockDisabled:t.disabled))for(const _ of t.rows.filter(N=>i.value.includes(N.id)))s.value==="stock"?t.stock[_.id]=f.value:s.value==="enabled"?_.enabled=f.value==="true":_[s.value]=f.value}return{options:c,selected:i,showOptions:v,error:m,bulkField:s,bulkValue:f,editableColumns:r,optionValues:w,variantName:C,all:q,generate:b,remove:O,apply:S}},template:`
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
    `},Ie=["weight_kg","length_cm","width_cm","height_cm"],qt=["vendor_remarks","admin_notes"],He=["description_en","description_ar"],mt={vendor_id:"vendors",primary_category_id:"categories",subcategory_id:"categories",brand_id:"brands",unit_id:"units"},Oa={available:!0,minimum_order:1},Pa=["minimum_order","units_per_carton","stock_quantity"],Na=["vendor_sku","barcode","vendor_cost","price",...Ie];function Ae(t){if(t===""||t===null||t===void 0||!/^\d{1,6}(?:\.\d{1,2})?$/.test(t))return null;const[c,i=""]=String(t).split(".");return Number(c)*100+Number(i.padEnd(2,"0"))}function Ot(t){return t.replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replace(/\*\*([^*\n]+)\*\*/g,"<strong>$1</strong>").replace(/\*([^*\n]+)\*/g,"<em>$1</em>").replace(/^- /gm,"• ").replaceAll(`
`,"<br>")}const Ca={components:{EditorField:ga,EditorLookup:ha,EditorMedia:_a,EditorPreview:ka,EditorTags:xa,EditorVariants:qa},props:["record","options","labels","permissions","vendor","errors","busy","saved","api","urls","locale","uploadProgress"],emits:["save","load-options"],setup(t,{emit:c}){const i=t.labels.editor,v=["name_en","name_ar",...He,"sku","vendor_sku","barcode",...Object.keys(mt),"vendor_cost","price","stock_quantity","available","minimum_order","units_per_carton",...Ie,...qt],m=a=>t.record[a]??Oa[a]??"",s=Le(Object.fromEntries(v.map(a=>[a,m(a)]))),f=l((t.record.gallery_ids??[]).map(a=>({key:a,url:t.record.gallery_urls?.[a]??`${t.urls.index}/${t.record.id}/images/${a}`}))),r=Le(JSON.parse(JSON.stringify(t.record.variants??t.record.duplicate_variants??[]))),w=Le({...t.record.variant_stock}),C=JSON.stringify(r),q=JSON.stringify(w),b=l(r.length>0),O=b.value,S=l([...t.record.tags??[]]),_=JSON.stringify(t.record.duplicate?[]:S.value),N=l("");let u=0;const k=l({}),$=l(t.locale==="ar"?"ar":"en"),h=p(()=>"description_"+$.value),B=l(!!s[h.value]),X=l(null),J=l(null),E=l(null),G=l(""),U=Le({en:"",ar:""}),Y=Le({categories:[],brands:[]}),ae=l(""),y=l(""),P=l(""),j=l(!1),T=l(""),Q=l(null),Z=l(1),ne=l(!1),ye=l(""),ge=l(!1),W=t.vendor||t.permissions.cost&&t.permissions.price,I=p(()=>t.record.approval_status??"draft"),re=p(()=>t.vendor&&I.value==="pending"),R=p(()=>t.vendor&&t.record.requests?.some(a=>a.status==="pending")),L=p(()=>re.value||R.value),oe=p(()=>I.value==="draft"),Se=p(()=>[...t.vendor?[]:["vendor_id"],"primary_category_id","subcategory_id","brand_id"]),de=p(()=>L.value||!W),ue=p(()=>L.value||r.length>0&&!W),ce=p(()=>!!t.options&&!t.busy&&!j.value),x=p(()=>({...t.errors,...k.value})),D=p(()=>JSON.stringify(f.value.map(a=>a.key))!==JSON.stringify(t.record.gallery_ids??[])),z=p(()=>JSON.stringify(r)!==C),se=p(()=>JSON.stringify(w)!==q),le=p(()=>JSON.stringify([...S.value].sort())!==JSON.stringify(JSON.parse(_).sort())),ie=p(()=>D.value||le.value||z.value||se.value||b.value!==O||v.some(a=>s[a]!==m(a))),ee=p(()=>{if(!b.value)return Ae(s.price);const a=r.filter(o=>o.enabled).map(o=>Ae(o.price)).filter(o=>o>0);return a.length?Math.min(...a):null}),he=p(()=>ee.value>0?Oe(ee.value):""),Ne=p(()=>{const a=Ae(s.vendor_cost);return t.permissions.cost&&!t.vendor&&a!==null&&ee.value!==null?ee.value-a:null}),De=p(()=>[{id:"information",label:i.information,required:!0,done:["name_en","name_ar",...He].every(a=>!!s[a].trim())},{id:"media",label:i.media,done:!!(f.value.length||t.record.legacy_image)},{id:"organization",label:i.association,required:!0,done:!!((t.vendor||s.vendor_id||t.record.id&&!oe.value)&&s.primary_category_id)},{id:"identification",label:i.identification,required:!!(!b.value&&(t.vendor||s.vendor_id)),done:b.value?r.some(a=>a.enabled)&&r.filter(a=>a.enabled).every(a=>!!(a.vendor_sku?.trim()||a.sku)):!!(s.vendor_sku.trim()||!(t.vendor||s.vendor_id)&&(s.sku.trim()||s.barcode.trim()))},{id:b.value?"variants":"pricing",label:b.value?i.variants:i.pricing,required:!!(b.value||t.vendor||s.vendor_id),done:b.value?r.some(a=>a.enabled)&&r.filter(a=>a.enabled).every(a=>!t.vendor&&!s.vendor_id||a.vendor_sku&&Ae(a.vendor_cost)!==null||!t.permissions.cost):t.permissions.cost&&(t.vendor||s.vendor_id)?Ae(s.vendor_cost)!==null:!!ee.value},{id:b.value?"variants":"inventory",label:i.inventory,done:b.value?r.some(a=>a.enabled&&we(w[a.id])):we(s.stock_quantity)},{id:"packaging",label:i.shipping_details,required:!0,done:!!(s.unit_id&&Number(s.minimum_order)>=1)},{id:"packaging",label:Ie.map(a=>t.labels.fields[a]).join(" / "),done:Ie.every(a=>we(s[a]))}]),Ee=p(()=>Math.round(100*De.value.filter(a=>a.done).length/De.value.length)),qe=p(()=>{const a=$.value==="ar"?s.name_ar:s.name_en;return{image:f.value[0]?.url??t.record.legacy_image,name:a||s.name_en||s.name_ar,description:Ot(s[h.value]),price:he.value,category:Ve("subcategory_id")||Ve("primary_category_id"),brand:Ve("brand_id"),variantCount:r.filter(o=>o.enabled).length,variants:r.filter(o=>o.enabled).map(o=>o.options.map(g=>g.value).join(" / ")),available:b.value?r.some(o=>o.enabled&&(w[o.id]==null||Number(w[o.id])>0)):s.available&&(s.stock_quantity===""||Number(s.stock_quantity)>0),packaging:[s.minimum_order!==""&&`${t.labels.fields.minimum_order} · ${s.minimum_order} ${Ve("unit_id")}`,s.units_per_carton!==""&&`${t.labels.fields.units_per_carton} · ${s.units_per_carton}`].filter(Boolean)}}),_e=new Intl.NumberFormat(t.locale,{style:"currency",currency:"SAR",currencyDisplay:"code"}),ke=new Intl.DateTimeFormat(t.locale,{dateStyle:"medium",timeStyle:"short"});function we(a){return a!==""&&a!==null&&a!==void 0}function Oe(a){return a===null?"—":_e.format(a/100)}function Ce(a){return a?ke.format(new Date(a)):"—"}function Pe(a){const o=mt[a],g=[...t.options?.[o]??[],...Y[o]??[]];return a==="primary_category_id"?g.filter(F=>!F.parent_id):a==="subcategory_id"?g.filter(F=>String(F.parent_id)===String(s.primary_category_id)):g}function $e(a){if(!s[a]||s[a]!==m(a))return null;const o={vendor_id:"vendor_name",primary_category_id:"category_name",subcategory_id:"subcategory_name",brand_id:"brand_name",unit_id:"unit_name"};return t.record[o[a]]?{name:t.record[o[a]],code:a==="vendor_id"?t.record.vendor_code:void 0}:null}function Ve(a){return Pe(a).find(o=>String(o.id)===String(s[a]))?.name??$e(a)?.name??""}function pe(a,o){a==="primary_category_id"&&s[a]!==o&&(s.subcategory_id=""),s[a]=o,delete k.value[a]}function xe(a){return L.value&&!["stock_quantity","available","vendor_remarks"].includes(a)}function Ze(a){const o=document.getElementById("product-field-"+h.value),{selectionStart:g,selectionEnd:F}=o,H=o.value.slice(g,F),K={bold:"**",italic:"*"}[a],be=K?K+H+K:H.split(`
`).map((V,A)=>(a==="bullet_list"?"- ":A+1+". ")+V).join(`
`);o.value.length-(F-g)+be.length>2e3||(s[h.value]=o.value.slice(0,g)+be+o.value.slice(F),Xe(()=>{o.focus(),o.setSelectionRange(g+(K?.length??be.length),K?g+K.length+H.length:g+be.length)}))}function Re(a){return!["image/jpeg","image/png","image/webp"].includes(a.type)||a.size>2097152?(N.value=i.media_invalid,null):{key:"local-"+ ++u,url:URL.createObjectURL(a),file:a}}function et(a){if(N.value="",!ue.value)for(const o of a){if(f.value.length===8){N.value=i.media_limit;break}const g=Re(o);g&&f.value.push(g)}}function tt(a,o){N.value="";const g=Re(o);if(g){const F=f.value[a];for(const H of r.filter(K=>K.image_id===F.key))H.image_id=g.key;F.file&&URL.revokeObjectURL(F.url),f.value[a]=g}}function ze(a){const[o]=f.value.splice(a,1);for(const g of r.filter(F=>F.image_id===o.key))g.image_id=null;o.file&&URL.revokeObjectURL(o.url)}function at(a,o){if(a===o)return;const[g]=f.value.splice(a,1);f.value.splice(o,0,g)}function lt(a){!a&&r.length&&(r.splice(0),Object.keys(w).forEach(o=>delete w[o])),b.value=a}function it(a,o){return t.vendor&&["sku","vendor_id","admin_notes","price"].includes(a)||xe(a)||a==="vendor_cost"&&!t.permissions.cost||a==="price"&&!t.permissions.price||["stock_quantity","available"].includes(a)&&!t.permissions.stock||b.value&&["vendor_sku","barcode","vendor_cost","price","stock_quantity","available"].includes(a)?!1:s[a]!==m(a)||!t.record.id||o&&I.value!=="approved"&&!L.value&&t.vendor}function ot(a){if(!ce.value)return;const o=a==="draft",g=!o&&!L.value,F={};if((o||g)&&b.value&&!r.some(V=>V.enabled)&&(F.variants=[i.enabled_variant_required]),(o||g)&&!t.vendor&&!t.record.vendor_id&&!s.vendor_id&&oe.value&&(F.vendor_id=[t.labels.fields.vendor_id+" · "+i.required]),o){const V=["name_en","name_ar",...He,"primary_category_id","unit_id","minimum_order"];!b.value&&(t.vendor||s.vendor_id)&&(V.push("vendor_sku"),t.permissions.cost&&V.push("vendor_cost"));for(const A of V)String(s[A]??"").trim()||(F[A]=[t.labels.fields[A]+" · "+i.required])}if(k.value=F,Object.keys(F).length)return;const H={};for(const V of v.filter(A=>it(A,g))){const A=s[V];H[V]=A===""?null:Pa.includes(V)&&/^\d+$/.test(A)?Number(A):A}const K=[],be=new Map(f.value.map(V=>(V.file&&K.push(V.file),[V.key,V.file?-K.length:V.key])));if(D.value&&!ue.value&&(H.gallery_ids=[...be.values()]),!de.value&&(z.value||!t.record.id&&r.length)&&(H.variants=r.map(V=>{const A={id:V.id,options:V.options,enabled:V.enabled,image_id:be.get(V.image_id)??null};for(const te of Na)(te!=="price"||!t.vendor)&&(A[te]=V[te]===""?null:V[te]);return A})),t.permissions.stock&&se.value){const V=new Set((t.record.variants??[]).map(te=>te.id)),A=L.value?Object.keys(w).filter(te=>V.has(te)):Object.keys(w);H.variant_stock=Object.fromEntries(A.map(te=>[te,w[te]===""?null:w[te]]))}!t.vendor&&le.value&&(H.tags=S.value),t.vendor?H.submit=g:oe.value&&(H.draft=o),c("save",{payload:H,files:ue.value?[]:K,draft:o})}function st(a){if(t.busy||j.value||ie.value&&!window.confirm(t.labels.discard)){a.preventDefault();return}ge.value=!0}function Je(a){!ie.value||t.saved||ge.value||(a.preventDefault(),a.returnValue="")}function Me(a){const o=document.getElementById("product-section-"+a);o?.scrollIntoView({block:"start"}),o?.focus({preventScroll:!0})}function We(a){return a==="vendor_id"||a==="subcategory_id"&&!s.primary_category_id?null:a==="brand_id"?t.urls.createBrand:t.urls.createCategory}function nt(a){G.value=a,Object.assign(U,{en:"",ar:""}),ae.value="",E.value.showModal()}async function rt(){if(!ce.value||!U.en.trim())return;j.value=!0,ae.value="";const a=G.value,o=mt[a];try{const{data:g}=await t.api(We(a),{method:"POST",body:{translations:{en:{name:U.en},ar:{name:U.ar}},active:!0,sort_order:0,...a==="subcategory_id"?{parent_id:s.primary_category_id}:{}}});Y[o].push(g),pe(a,g.id),E.value.close()}catch(g){ae.value=Object.values(g.errors??{}).flat()[0]??t.labels.failed}finally{j.value=!1}}function ct(){X.value.showModal()}async function dt(a){if(!(!ce.value||ie.value)){j.value=!0,T.value="";try{await t.api(`${t.urls.index}/${t.record.id}/control`,{method:"PATCH",body:a}),window.location.reload()}catch(o){T.value=Object.values(o.errors??{}).flat()[0]??t.labels.failed}finally{j.value=!1}}}function ut(a){y.value=a,P.value="",T.value="",J.value.showModal()}async function pt(){if(!ce.value||ie.value)return;const a=t.record.requests.find(o=>o.status==="pending");if(a){j.value=!0,T.value="";try{await t.api(t.urls.review,{method:"POST",body:{ids:[a.id],decision:y.value,reason:P.value}}),window.location.reload()}catch(o){T.value=Object.values(o.errors??{}).flat()[0]??t.labels.failed}finally{j.value=!1}}}async function ve(){if(!(ne.value||!Z.value)){ne.value=!0,ye.value="";try{const a=await t.api(`${t.urls.index}/${t.record.id}/activity?page=${Z.value}`);Q.value=[...Q.value??[],...a.data],Z.value=a.current_page<a.last_page?a.current_page+1:0}catch{ye.value=i.activity_failed}finally{ne.value=!1}}}function vt(a,o){return o==null||o===""?"—":a==="price"||a==="vendor_cost"?Oe(o):a==="tags"?o.map(g=>"#"+g).join("  "):Array.isArray(o)||typeof o=="object"?JSON.stringify(o,null,2):t.labels.statuses[o]??String(o)}return _t(x,async a=>{const o=Object.keys(a)[0];if(!o)return;He.includes(o)&&($.value=o.endsWith("_ar")?"ar":"en",B.value=!1),await Xe();const g=document.getElementById("product-field-"+o);g?(g.closest("details")?.setAttribute("open",""),g.focus({preventScroll:!0}),g.scrollIntoView({block:"center"})):/^variant/.test(o)?Me("variants"):/^(gallery|uploads)/.test(o)?Me("media"):document.getElementById("product-editor-error")?.scrollIntoView({block:"center"})}),Qe(()=>window.addEventListener("beforeunload",Je)),Ye(()=>{window.removeEventListener("beforeunload",Je);for(const a of f.value.filter(o=>o.file))URL.revokeObjectURL(a.url)}),{copy:i,values:s,tags:S,validation:x,organization:Se,choices:Pe,fallback:$e,updateLookup:pe,locked:xe,language:$,descriptionField:h,showFormatted:B,formattedDescription:Ot,formatText:Ze,media:f,mediaLock:ue,imageError:N,add:et,replace:tt,remove:ze,move:at,variants:r,stock:w,variantType:b,variantLock:de,canEditVariants:W,setType:lt,status:I,isDraft:oe,restricted:L,ready:ce,dirty:ie,save:ot,dismiss:st,groups:De,completeness:Ee,preview:qe,previewDialog:X,showPreview:ct,formatMoney:Oe,priceCents:ee,grossProfit:Ne,dimensions:Ie,notes:qt,goTo:Me,decisionDialog:J,decision:y,reason:P,openDecision:ut,review:pt,changeStatus:dt,entryDialog:E,entryField:G,entryNames:U,entryError:ae,entryUrl:We,openEntry:nt,createEntry:rt,actionBusy:j,actionError:T,audit:Q,auditNext:Z,auditBusy:ne,auditError:ye,loadActivity:ve,date:Ce,displayValue:vt,decisionLabels:{approved:i.approve,rejected:i.reject,changes_requested:i.request_changes}}},template:`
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

                    <section v-if="!vendor" id="product-section-tags" class="pe-card" tabindex="-1">
                        <h3><label for="product-field-tags">{{ copy.tags }}</label></h3>
                        <editor-tags v-model="tags" :suggestions="options?.tags ?? []" :copy="copy" :disabled="busy"
                            :error="Object.entries(validation).find(([key])=>/^tags/.test(key))?.[1][0]" />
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
    `},$a=["uploaded","validating","queued","processing"],$t={props:{config:{type:Object,required:!0}},setup({config:t}){const{labels:c,urls:i,mode:v}=t,m=l(v==="bulk"?"light":"new"),s=l(null),f=l(null),r=l(null),w=l(null),C=l("partial"),q=l(!1),b=l("");let O,S=0;const _=(y,P={})=>ht(y,{...P,csrfToken:t.csrf}),N=p(()=>Ue(i.template,{kind:m.value}).toString()),u=p(()=>f.value&&f.value.failed===0&&f.value.total<=t.atomicLimit),k=p(()=>$a.includes(f.value?.status)),$=p(()=>{const y=f.value;return y&&y.total?Math.floor(100*(y.successful+y.failed+y.skipped)/y.total):0}),h=y=>Object.values(y.errors||{}).flat()[0]||c.failed;function B(y){s.value=y.target.files?.[0]??y.dataTransfer?.files?.[0]??null}async function X(y=1){try{r.value=await _(Ue(i.index,{page:y}))}catch(P){b.value=h(P)}}async function J(y,P=1){clearTimeout(O);const j=++S;try{const T=await _(Ue(`${i.index}/${y}`,{page:P}));if(j!==S)return;f.value=T.batch,w.value=T.rows,k.value&&(O=setTimeout(()=>J(y,P),1800))}catch(T){j===S&&(b.value=h(T))}}function E(){S++,clearTimeout(O),f.value=null,w.value=null,s.value=null,b.value="",v==="history"&&X()}async function G(){if(!s.value||q.value)return;q.value=!0,b.value="";const y=new FormData;y.append("kind",m.value),y.append("file",s.value);try{const P=await _(i.store,{method:"POST",body:y});await J(P.id)}catch(P){b.value=h(P)}finally{q.value=!1}}async function U(){if(!q.value){q.value=!0,b.value="";try{await _(`${i.index}/${f.value.id}/confirm`,{method:"POST",body:{mode:C.value}}),await J(f.value.id)}catch(y){b.value=h(y)}finally{q.value=!1}}}async function Y(){try{await _(`${i.index}/${f.value.id}/cancel`,{method:"POST"}),await J(f.value.id)}catch(y){b.value=h(y)}}function ae(y,P){return P==null||P===""?"—":["vendor_cost","price"].includes(y)?(Number(P)/100).toFixed(2):typeof P=="boolean"?P?c.yes:c.no:P}return Qe(()=>{v==="history"&&X()}),Ye(()=>{S++,clearTimeout(O)}),{labels:c,urls:i,config:t,mode:v,kind:m,file:s,batch:f,history:r,rows:w,execution:C,busy:q,error:b,templateUrl:N,atomicAvailable:u,isRunning:k,progress:$,attach:B,loadHistory:X,show:J,clearBatch:E,upload:G,confirm:U,cancel:Y,value:ae}},template:`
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
    `},Va={props:["product","column","copy","labels","image","money","quantity","date","lowStock"],emits:["preview"],template:`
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
    `},Vt=["product","identifiers","category","vendor","price","stock","status","updated"],Ea=["brand","unit","cost","type"],Pt={product:"name",price:"price",stock:"stock",status:"approval_status",updated:"updated_at"},Ma=["basic","pricing","inventory","vendor","features","date_status","quality"],Ke={vendor_ids:"vendors",category_ids:"categories",subcategory_ids:"subcategories",brand_ids:"brands",unit_ids:"units"},Nt={view:"table",columns:Vt,density:"compact",gridDensity:"comfortable",perPage:25,sort:"id",direction:"desc",summaries:!0},fe=t=>JSON.parse(JSON.stringify(t)),gt=t=>Array.isArray(t)?t.length>0:t!==null&&t!==""&&t!==void 0;function ft(t,c){const i=new URL(t,window.location.origin);for(const[v,m]of Object.entries(c))gt(m)&&(Array.isArray(m)?m.forEach(s=>i.searchParams.append(v+"[]",s)):i.searchParams.set(v,m));return i}const ja={components:{CatalogueImports:$t,CatalogueMultiSelect:ya,CatalogueProductCell:Va},props:["config"],setup({config:t}){const{labels:c,urls:i,permissions:v,locale:m,vendor:s,lowStock:f}=t,r=c.workspace,w=[...Vt,...Ea].filter(e=>!(e==="cost"&&!v.see_cost)&&!(e==="vendor"&&s)),C=e=>{const n={...Nt,...e};return n.columns=["product",...n.columns.filter(d=>w.includes(d)&&d!=="product")],n},q=e=>Object.fromEntries(Object.entries(e??{}).filter(([n,d])=>gt(d)&&!(!v.see_cost&&/^(cost|margin)_/.test(n))&&!(s&&/^vendor_ids?$/.test(n)))),b=l(C(t.preferences?.display)),O=l(t.preferences?.views??[]),S=l(t.preferences?.defaultView??null),_=s?new URLSearchParams(window.location.search).get("q"):null,N=_===null?O.value.find(e=>e.id===S.value):null,u=l(C(N?.display??b.value)),k=l(fe(u.value)),$=p(()=>[...k.value.columns,...w.filter(e=>!k.value.columns.includes(e))]),h=l(N?.id??null),B=q(N?.filters),{q:X,...J}=B,E=l(J),G=l(fe(E.value)),U=l(_??X??""),Y=l(""),ae=l("basic"),y=l(null),P=l([]),j=l({}),T=l(1),Q=l(1),Z=l(0),ne=l(0),ye=l(0),ge=l(!0),W=l(""),I=l(""),re=l(!1),R=l([]),L=l(!1),oe=l([]),Se=l(null),de=l([]),ue=l(0),ce=l(0),x=l(!1),D=l("new"),z=l(null),se=l(null),le=l(null),ie=l(null),ee=l(null),he=l(null),Ne=l(null),De=l(null),Ee=l(null),qe=l(""),_e=l(null),ke=l(""),we=l(""),Oe=l("");let Ce,Pe,$e,Ve=0;const pe=(e,n={})=>ht(e,{csrfToken:t.csrf,...n}),xe=e=>Object.values(e.errors||{}).flat()[0]||c.failed,Ze=new Intl.NumberFormat(m),Re=new Intl.NumberFormat(m,{minimumFractionDigits:2,maximumFractionDigits:2}),et=new Intl.DateTimeFormat(m,{dateStyle:"medium",timeStyle:"short"}),tt=e=>Ze.format(e??0),ze=e=>gt(e)?Re.format(Number(e)):"—",at=e=>e?et.format(new Date(e)):"—",lt=e=>e.thumbnail_url??(e.gallery_ids?.[0]?`${i.index}/${e.id}/images/${e.gallery_ids[0]}`:e.legacy_image),it=e=>i.edit.replace("__ID__",e.id),ot=e=>i.create+"?duplicate="+e.id,st=p(()=>u.value.columns.filter(e=>w.includes(e))),Je=["total","approved","pending","rejected","draft","out_of_stock","changes_requested","suspended","inactive"],Me=p(()=>Je.filter((e,n)=>n<6||j.value[e]||E.value.status===e)),We=p(()=>E.value.stock_state==="out"?"out_of_stock":E.value.status||"total"),nt=e=>e==="total"?r.all_products:e==="out_of_stock"?r.out:c.statuses[e],rt=p(()=>["in","low","out"].map(e=>({id:e,name:r[e]}))),ct=p(()=>Object.keys(c.statuses).filter(e=>e!=="active").map(e=>({id:e,name:c.statuses[e]}))),dt=["id","name","price","stock","approval_status","updated_at"],ut=e=>({id:r.newest,name:r.product,price:r.price,stock:r.stock,approval_status:r.status,updated_at:r.updated})[e],pt=p(()=>({...t.imports,mode:D.value})),ve=p(()=>q({...E.value,q:U.value.trim()})),vt=p(()=>P.value.length>0&&(L.value||P.value.every(e=>R.value.includes(e.id)))),a=p(()=>L.value?Z.value:R.value.length),o=p(()=>{const e=Math.max(1,Math.min(T.value-2,Q.value-4));return Array.from({length:Math.min(Q.value,5)},(n,d)=>e+d)}),g=p(()=>[...v.publish?["publish","unpublish"]:[],...v.suspend?["suspend","deactivate","reactivate"]:[]]),F=p(()=>[...["approved","rejected","changes_requested"].filter(e=>v[e]),...g.value,...v.bulk_edit?[...v.price?["price"]:[],...v.stock?["stock"]:[],"category","brand"]:[]]),H=e=>({approved:r.approve,rejected:r.reject,changes_requested:r.request_changes,price:r.update_price,stock:r.update_stock,category:r.assign_category,brand:r.assign_brand})[e]??r[e],K=p(()=>({price:"price",stock:"stock_quantity",category:"primary_category_id",brand:"brand_id"})[ke.value]),be=p(()=>["rejected","changes_requested"].includes(ke.value)),V=e=>({vendor_ids:y.value?.vendors,category_ids:y.value?.categories.filter(n=>!n.parent_id),subcategory_ids:y.value?.categories.filter(n=>n.parent_id&&(!G.value.category_ids?.length||G.value.category_ids.includes(n.parent_id))),brand_ids:y.value?.brands,unit_ids:y.value?.units})[e]??[];function A(e){return{vendor_ids:r.vendor,category_ids:r.category,subcategory_ids:c.fields.subcategory_id,brand_ids:r.brand,unit_ids:r.unit,q:r.product_name,name:r.product_name,sku:c.fields.sku,vendor_sku:c.fields.vendor_sku,barcode:c.fields.barcode,stock_state:r.stock_state,available:r.availability,published:r.publication}[e]??r[e]??e}function te(e,n){return Ke[e]?n.map(d=>V(e).find(M=>M.id===d)?.name??d).join(", "):e==="status"?c.statuses[n]:e==="published"?n==="1"?r.published:r.unpublished:e==="available"?n==="1"?r.available:r.unavailable:["type","stock_state","quality"].includes(e)?r[n]:n}const Mt=p(()=>Object.entries(ve.value).map(([e,n])=>({field:e,label:A(e),value:te(e,n)})));async function je(){y.value||($e??=pe(i.filterOptions).then(e=>{y.value=e}).catch(e=>{W.value=xe(e)}).finally(()=>{$e=null}),await $e)}function Te(){R.value=[],L.value=!1}async function me(e=1){clearTimeout(Ce),Pe?.abort();const n=new AbortController;Pe=n,ge.value=!0,W.value="";try{const d=await pe(ft(i.index,{...ve.value,page:e,per_page:u.value.perPage,sort:u.value.sort,direction:u.value.direction}),{signal:n.signal});if(n.signal.aborted)return;if(e>d.last_page)return me(d.last_page);P.value=d.data,j.value=d.counts,Z.value=d.total,T.value=d.current_page,Q.value=d.last_page,ne.value=d.from??0,ye.value=d.to??0}catch(d){n.signal.aborted||(W.value=xe(d))}finally{n.signal.aborted||(ge.value=!1)}}function Fe(e){E.value=q(e),G.value=fe(E.value),Te(),me()}function jt(e,n=e){if(Y.value===e&&ae.value===n){Y.value="";return}Y.value=e,ae.value=n,G.value=fe(E.value),je()}function Tt(){Fe(G.value),Y.value=""}function Ft(){U.value="",Fe({})}function Bt(e){if(e==="q"){U.value="";return}const n={...E.value};delete n[e],Fe(n)}function Lt(e){const n={...E.value};delete n.status,delete n.stock_state,e==="out_of_stock"?n.stock_state="out":e!=="total"&&(n.status=e),Fe(n)}function At(e){const n=Pt[e];n&&(u.value.direction=u.value.sort===n&&u.value.direction==="asc"?"desc":"asc",u.value.sort=n,me())}function It(e){u.value.perPage=Number(e),me()}function Ut(e){L.value&&Te();const n=new Set(R.value);for(const d of P.value)e?n.add(d.id):n.delete(d.id);R.value=[...n]}function Rt(e,n){L.value&&(L.value=!1,R.value=P.value.map(d=>d.id)),R.value=n?[...new Set([...R.value,e])]:R.value.filter(d=>d!==e)}function zt(){L.value=!0,R.value=[]}function Jt(e){oe.value=oe.value.includes(e)?oe.value.filter(n=>n!==e):[...oe.value,e]}function Wt(e){D.value=e,z.value.showModal()}function Ht(e){Se.value=e,ee.value.showModal()}async function Kt(e,n=1){if(!x.value){n===1&&(Se.value=e,de.value=[],I.value="",he.value.showModal()),x.value=!0;try{const d=await pe(ft(`${i.index}/${e.id}/activity`,{page:n}));de.value=n===1?d.data:[...de.value,...d.data],ue.value=d.current_page,ce.value=d.last_page}catch(d){I.value=xe(d)}finally{x.value=!1}}}function Xt(e=""){ke.value=e,we.value="",Oe.value="",I.value="",Ne.value.open||Ne.value.showModal(),["category","brand"].includes(e)&&je()}async function Gt(){if(!(re.value||!a.value)){if(a.value>50){I.value=r.bulk_limit;return}re.value=!0,I.value="";try{const e=L.value?{matching:ve.value}:{ids:R.value};ke.value==="delete"?await pe(i.bulkDelete,{method:"DELETE",body:e}):await pe(i.bulk,{method:"PATCH",body:{...e,action:ke.value,reason:Oe.value,...K.value?{[K.value]:we.value===""?null:we.value}:{}}}),Ne.value.close(),Te(),document.dispatchEvent(new CustomEvent("success-toast",{detail:c.saved})),await me(T.value)}catch(e){I.value=xe(e)}finally{re.value=!1}}}function Qt(e=!1){return ft(i.export,e&&!L.value?{ids:R.value}:ve.value)}function Yt(){k.value=fe(u.value),I.value="",le.value.showModal()}async function Be(e,n,d){I.value="",re.value=!0;try{return await pe(i.preferences,{method:"PUT",body:{display:e,views:n,defaultView:d}}),b.value=e,O.value=n,S.value=d,!0}catch(M){return I.value=xe(M),!1}finally{re.value=!1}}function Zt(e,n){const d=k.value.columns;k.value.columns=n?[...d,e]:d.filter(M=>M!==e)}function ea(e,n){const d=[...k.value.columns],M=d.indexOf(e),bt=M+n;M<1||bt<1||bt>=d.length||(d.splice(M,1),d.splice(bt,0,e),k.value.columns=d)}async function ta(){const e=C(k.value);await Be(e,O.value,S.value)&&(u.value=e,le.value.close(),me())}function aa(){k.value=C(Nt)}function la(){qe.value="",_e.value=null,I.value="",ie.value.showModal()}async function ia(){const e=qe.value.trim();if(!e)return;const n=_e.value??`view-${Date.now()}-${++Ve}`,d=_e.value?O.value.map(M=>M.id===n?{...M,name:e}:M):[...O.value,{id:n,name:e,filters:fe(ve.value),display:fe(u.value)}];await Be(b.value,d,S.value)&&(qe.value="",_e.value=null)}function oa(e){const{q:n,...d}=q(e.filters);U.value=n??"",u.value=C(e.display),h.value=e.id,Fe(d),Object.keys(d).some(M=>Ke[M])&&je(),ie.value.close()}function sa(e){_e.value=e.id,qe.value=e.name}async function na(e){const n=O.value.map(d=>d.id===e.id?{...d,filters:fe(ve.value),display:fe(u.value)}:d);await Be(b.value,n,S.value)}async function ra(e){window.confirm(r.delete_view+" · "+e.name+"?")&&await Be(b.value,O.value.filter(n=>n.id!==e.id),S.value===e.id?null:S.value)&&h.value===e.id&&(h.value=null)}function ca(e){return Be(b.value,O.value,S.value===e.id?null:e.id)}function da(e){Ee.value=e,De.value.showModal()}function ua(e){const n=Ee.value;De.value.close(),e(n)}function pa(e){const n=c.fields[e.field]??r[e.field]??e.field,d=M=>M===null?"—":["price","vendor_cost"].includes(e.field)?ze(Number(M)/100):typeof M=="object"?JSON.stringify(M):c.statuses[M]??M;return`${n} · ${d(e.old_value)} → ${d(e.new_value)}`}_t(U,()=>{Te(),clearTimeout(Ce),Pe?.abort(),Ce=setTimeout(()=>me(),250)},{flush:"sync"});function kt(e){const n=se.value;n?.open&&!n.contains(e.target)&&(n.open=!1)}function va(){const e=se.value;e?.open&&(e.open=!1,e.querySelector("summary")?.focus())}return Qe(()=>{document.addEventListener("pointerdown",kt,!0),me(),Object.keys(E.value).some(e=>Ke[e])&&je()}),Ye(()=>{document.removeEventListener("pointerdown",kt,!0),clearTimeout(Ce),Pe?.abort()}),{labels:c,urls:i,permissions:v,vendor:s,copy:r,lowStock:f,filters:E,filterDraft:G,criteria:ve,query:U,panel:Y,section:ae,options:y,rows:P,counts:j,page:T,last:Q,first:ne,end:ye,total:Z,loading:ge,error:W,dialogError:I,busy:re,columns:st,display:u,displaySorts:dt,sortName:ut,sortColumns:Pt,tabs:Me,activeTab:We,tabName:nt,stockStates:rt,statuses:ct,chips:Mt,sections:Ma,lookupFields:Ke,fieldName:A,lookup:V,number:tt,money:ze,date:at,image:lt,editUrl:it,duplicateUrl:ot,load:me,loadOptions:je,openPanel:jt,applyFilters:Tt,clearFilters:Ft,removeChip:Bt,activateTab:Lt,sortBy:At,setPageSize:It,allMatching:L,allPage:vt,selected:R,selectionCount:a,pageNumbers:o,clearSelection:Te,togglePage:Ut,toggleProduct:Rt,selectMatching:zt,expanded:oe,toggleVariants:Jt,importDialog:z,importMenu:se,closeImportMenuFromKeyboard:va,importMode:D,activeImport:pt,openImport:Wt,previewDialog:ee,activityDialog:he,currentProduct:Se,preview:Ht,activity:Kt,activityRows:de,activityPage:ue,activityLast:ce,activityLoading:x,formatAudit:pa,bulkDialog:Ne,bulkAction:ke,bulkValue:we,bulkReason:Oe,bulkActions:F,statusActions:g,bulkField:K,needsReason:be,actionName:H,openBulk:Xt,commitBulk:Gt,exportUrl:Qt,settingsDialog:le,preferencesDraft:k,preferenceOrder:$,openSettings:Yt,setColumn:Zt,moveColumn:ea,savePreferences:ta,resetPreferences:aa,viewsDialog:ie,savedViews:O,defaultView:S,activeView:h,viewName:qe,renameId:_e,openViews:la,saveView:ia,applyView:oa,beginRename:sa,updateView:na,deleteView:ra,setDefault:ca,menuDialog:De,menuProduct:Ee,openMenu:da,fromMenu:ua}},template:`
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
    `},Ta={components:{FilterDrawer:ma,ProductEditor:Ca,CatalogueWorkspace:ja},props:{config:{type:Object,required:!0}},setup({config:t}){const{labels:c,urls:i,permissions:v,mode:m,vendor:s}=t,f=["approvals","changes"].includes(m),r=()=>({status:""}),w=l(r()),C=l(r()),q=l(""),b=l([]),O=l({}),S=l(1),_=l(1),N=l(t.editor),u=l(null),k=l({}),$=l(""),h=l(!1),B=l(!1),X=l(null),J=l(!1),E=l([]),G=l(null),U=l(""),Y=l(""),ae=l(null),y=l(1),P=l(1);let j,T;const Q=(x,D={})=>ht(x,{csrfToken:t.csrf,...D}),Z=x=>Object.values(x.errors||{}).flat()[0]||(x.status||x.endpoint?`${c.failed} (${x.status||"network"}${x.endpoint?` · ${x.endpoint}`:""})`:c.failed),ne=()=>document.dispatchEvent(new CustomEvent("success-toast",{detail:c.saved})),ye=p(()=>Object.values(w.value).filter(x=>x!=="").length),ge=["total","approved","draft","pending","changes_requested","rejected","suspended","out_of_stock"];async function W(x=1){if(t.editor!==null||!f)return;clearTimeout(j),T?.abort();const D=new AbortController;T=D,J.value=!0,$.value="";try{const z=await Q(Ue(i.list,{q:q.value.trim(),page:x,...w.value}),{signal:D.signal});if(D.signal.aborted)return;if(x>z.last_page){await W(z.last_page);return}b.value=z.data,O.value=z.counts,S.value=z.current_page,_.value=z.last_page,E.value=[]}catch(z){D.signal.aborted||($.value=Z(z))}finally{D.signal.aborted||(J.value=!1)}}async function I(){if(!u.value)try{u.value=await Q(i.options),$.value="",k.value.options&&(k.value={})}catch(x){$.value=Z(x),N.value&&(k.value={options:[$.value]})}}function re(){C.value={...w.value}}function R(){w.value={...C.value},W()}function L(){C.value=r(),R()}async function oe({payload:x,files:D,draft:z}){if(B.value)return;B.value=!0,k.value={};const se=N.value.id;try{const le=se?`${i.index}/${se}`:i.index;let ie;if(D.length){const ee=new FormData;se&&ee.append("_method","PUT"),ee.append("editor_payload",JSON.stringify(x)),D.forEach(he=>ee.append("uploads[]",he)),X.value=0,ie=await ba(le,ee,t.csrf,he=>{X.value=he})}else ie=await Q(le,{method:se?"PUT":"POST",body:x});if(h.value=!0,ne(),t.editor!==null){await Xe(),window.location.assign(z?i.edit.replace("__ID__",ie.id):i.list);return}await W(S.value)}catch(le){k.value=Object.keys(le.errors||{}).length?le.errors:{product:[Z(le)]}}finally{X.value=null,B.value=!1}}async function Se(){if(!B.value){B.value=!0;try{await Q(i.review,{method:"POST",body:{ids:E.value,decision:U.value,reason:Y.value}}),U.value="",Y.value="",G.value=null,ne(),await W(S.value)}catch(x){$.value=Z(x)}finally{B.value=!1}}}function de(x,D=x.gallery_ids?.[0]){return D?x.gallery_urls?.[D]??`${i.index}/${x.id}/images/${D}`:x.legacy_image}function ue(x,D){return D==null||D===""?"—":["price","vendor_cost"].includes(x)?(Number(D)/100).toFixed(2):x==="tags"?D.map(z=>"#"+z).join("  "):typeof D=="boolean"?D?c.yes:c.no:typeof D=="object"?JSON.stringify(D):D}async function ce(x=1){try{const D=await Q(Ue(i.notifications,{page:x}));ae.value=D.data,y.value=D.current_page,P.value=D.last_page}catch(D){$.value=Z(D)}}return Qe(()=>t.editor!==null?I():f&&W()),Ye(()=>{clearTimeout(j),T?.abort()}),_t(q,()=>{clearTimeout(j),T?.abort(),j=setTimeout(()=>W(),250)}),{config:t,labels:c,urls:i,permissions:v,mode:m,vendor:s,api:Q,reviewMode:f,query:q,rows:b,filters:w,draft:C,uploadProgress:X,loadOptions:I,counts:O,summaryFields:ge,page:S,last:_,loading:J,editor:N,options:u,errors:k,error:$,busy:B,saved:h,selected:E,expanded:G,decision:U,reason:Y,messages:ae,messagePage:y,messageLast:P,activeFilters:ye,load:W,openFilters:re,applyFilters:R,resetFilters:L,save:oe,review:Se,imageUrl:de,compareValue:ue,loadMessages:ce}},template:`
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
    `},yt=document.getElementById("product-catalogue"),Ge=document.getElementById("product-catalogue-config");function Et(t,c,i){const v=m=>{console.error("Product catalogue failed to render.",m);const s=document.createElement("p");s.className="panel-body text-danger",s.setAttribute("role","alert"),s.textContent=i.labels?.failed||"The catalogue could not be loaded.",t.replaceChildren(s)};try{const m=fa(c,{config:i});m.config.errorHandler=v,m.mount(t)}catch(m){v(m)}}if(yt&&Ge)try{Et(yt,Ta,JSON.parse(Ge.textContent))}catch(t){console.error("Product catalogue configuration is invalid.",t),yt.replaceChildren(Object.assign(document.createElement("p"),{className:"panel-body text-danger",textContent:"The catalogue could not be loaded."}))}const Ct=document.getElementById("product-catalogue-import");Ct&&Ge&&Et(Ct,$t,JSON.parse(Ge.textContent));
