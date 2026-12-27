import"./vue.esm-bundler-CeAhnq55.js";import{c as Ae,r as ht,u as ma}from"./api-CVzQe9es.js";import{F as fa}from"./FilterDrawer-ByT7Jft9.js";import{n as Ge,c as p,r as l,b as Te,w as _t,d as Ye,o as Ze,a as ya}from"./runtime-dom.esm-bundler-VbUu4wz_.js";import{O as ga}from"./OrderIcon-CPVEZr7w.js";/* empty css                        */import{C as ha}from"./catalogue-workspace-CeACEf8E.js";const _a={props:{field:String,label:String,modelValue:[String,Number,Boolean],error:String,disabled:Boolean,required:Boolean,readonly:Boolean,type:String,inputmode:String,dir:String,maxlength:[String,Number],placeholder:String},emits:["update:modelValue"],template:`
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
    `},wa={props:["modelValue","choices","labels","disabled","field","fallback","invalid","label"],emits:["update:modelValue"],setup(e,{emit:c}){const i=l(!1),m=l(""),b=l(null),s=l(null),x=p(()=>e.choices.find(P=>String(P.id)===String(e.modelValue))??e.fallback),r=p(()=>{const P=m.value.trim().toLocaleLowerCase();return e.choices.filter(S=>!P||`${S.name} ${S.code??""}`.toLocaleLowerCase().includes(P))});function k(){i.value=!i.value,m.value="",i.value&&Ge(()=>b.value?.focus())}function y(){i.value=!1,s.value?.focus()}function C(P){c("update:modelValue",P),y()}function g(P){P.preventDefault();const S=[...P.currentTarget.querySelectorAll(".product-lookup-option")],f=S.indexOf(document.activeElement),N=P.key==="ArrowDown"?f+1:f<0?S.length-1:f-1;S[Math.min(Math.max(0,N),S.length-1)]?.focus()}return{open:i,query:m,input:b,trigger:s,selected:x,matching:r,show:k,close:y,select:C,focusOption:g}},template:`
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
    `},ka={props:["items","labels","copy","disabled","error","productName","legacyImage"],emits:["add","move","remove","replace"],setup(e,{emit:c}){const i=l(null),m=l(null),b=l(null),s=l(null);function x(y=null){m.value=y,i.value.click()}function r(y){const C=[...y.target.files];m.value===null?c("add",C):C[0]&&c("replace",m.value,C[0]),y.target.value=""}function k(y,C){if(e.disabled)return;const g=[...y.dataTransfer.files];g.length&&C===null?c("add",g):g.length&&C!==null?c("replace",C,g[0]):b.value!==null&&C!==null&&c("move",b.value,C),b.value=null,s.value=null}return{picker:i,dragging:b,over:s,choose:x,picked:r,drop:k}},template:`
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
    `},xa={props:["copy","product","expanded"],template:`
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
    `},kt=20,Sa=50;function xt(e){return[...e.normalize("NFKC").toLowerCase().replace(/[\u0640\u064B-\u065F\u0670]/g,"").trim().replace(/[\s_]+/g,"_").replace(/[^\p{L}\p{M}\p{N}_-]/gu,"").replace(/^[_-]+|[_-]+$/g,"")].slice(0,Sa).join("").replace(/[_-]+$/,"")}const Da={props:{modelValue:Array,suggestions:Array,copy:Object,disabled:Boolean,error:String},emits:["update:modelValue"],setup(e,{emit:c}){const i=l(""),m=l(null),b=l(!1),s=l(-1),x=p(()=>{const v=xt(i.value);return e.suggestions.filter($=>!e.modelValue.includes($)&&$!==v&&$.includes(v)).sort(($,O)=>O.startsWith(v)-$.startsWith(v)).slice(0,8)}),r=p(()=>e.modelValue.length>=kt);function k(v){const h=v.split(/[#＃,،;؛\n]+/).map(xt).filter(Boolean),$=[...new Set([...e.modelValue,...h])].slice(0,kt);$.length!==e.modelValue.length&&c("update:modelValue",$),i.value="",s.value=-1}function y(v){c("update:modelValue",e.modelValue.filter(h=>h!==v)),m.value?.focus()}function C(){if(b.value=!0,s.value=-1,/[,،;؛\n]|[^#＃\s]\s*[#＃]/.test(i.value)){const v=i.value.search(/[#＃,،;؛\n][^#＃,،;؛\n]*$/),h=i.value.slice(v).replace(/^[,،;؛\n]/,"");k(i.value.slice(0,v)),i.value=h}}function g(v){const h=v.clipboardData.getData("text");/[#＃,،;؛\n]/.test(h)&&(v.preventDefault(),k(i.value+h))}function P(v){v.isComposing||(v.preventDefault(),k(x.value[s.value]??i.value))}function S(v){b.value=!0;const h=x.value.length;h&&(s.value=s.value<0&&v<0?h-1:(s.value+v+h)%h)}function f(v){!i.value&&!v.repeat&&e.modelValue.length&&c("update:modelValue",e.modelValue.slice(0,-1))}function N(){b.value=!1,k(i.value)}return{text:i,input:m,open:b,active:s,matching:x,full:r,add:k,remove:y,typed:C,paste:g,enter:P,move:S,backspace:f,blur:N}},template:`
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
    `},St=100;function Oa(){const e=crypto.getRandomValues(new Uint8Array(16));e[6]=e[6]&15|64,e[8]=e[8]&63|128;const c=Array.from(e,i=>i.toString(16).padStart(2,"0")).join("");return[c.slice(0,8),c.slice(8,12),c.slice(12,16),c.slice(16,20),c.slice(20)].join("-")}function Dt(e){return JSON.stringify(e.map(({name:c,value:i})=>[c.trim().toLocaleLowerCase(),i.trim().toLocaleLowerCase()]).sort())}function qa(e){const c=new Map;for(const i of e.filter(m=>m.enabled))for(const{name:m,value:b}of i.options)c.has(m)||c.set(m,new Set),c.get(m).add(b);return[...c].slice(0,3).map(([i,m])=>({name:i,values:[...m].join(", ")}))}const Na={props:["rows","stock","media","copy","labels","permissions","disabled","stockDisabled","vendor","errors"],setup(e){const c=l(qa(e.rows)),i=l([]),m=l(!e.rows.length),b=l(""),s=l(e.permissions.stock?"stock":"enabled"),x=l(""),r=p(()=>[...e.permissions.cost?["vendor_cost"]:[],...e.permissions.price&&!e.vendor?["price"]:[],...e.permissions.stock?["stock"]:[],"enabled"]),k=f=>[...new Map(f.split(/[,،\n]/).map(N=>N.trim()).filter(Boolean).map(N=>[N.toLocaleLowerCase(),N])).values()],y=f=>f.options.map(N=>N.value).join(" / "),C=p(()=>e.rows.length>0&&i.value.length===e.rows.length);function g(){b.value="";const f=c.value.map(O=>({name:O.name.trim(),values:k(O.values)}));if(f.length===0||f.some(O=>!O.name||!O.values.length||O.name.length>60||O.values.some(I=>I.length>60))||new Set(f.map(O=>O.name.toLocaleLowerCase())).size!==f.length||f.reduce((O,I)=>O*I.values.length,1)>St){b.value=e.copy.variant_limit;return}const v=new Set(e.rows.map(O=>Dt(O.options))),$=f.reduce((O,{name:I,values:ie})=>O.flatMap(de=>ie.map(E=>[...de,{name:I,value:E}])),[[]]).filter(O=>!v.has(Dt(O)));if(e.rows.length+$.length>St){b.value=e.copy.variant_limit;return}for(const O of $)e.rows.push({id:Oa(),options:O,enabled:!0,image_id:null});m.value=!1}function P(f){if(f.sku){f.enabled=!1;return}e.rows.splice(e.rows.indexOf(f),1),delete e.stock[f.id],i.value=i.value.filter(N=>N!==f.id)}function S(){if(!(s.value==="stock"?e.stockDisabled:e.disabled))for(const f of e.rows.filter(N=>i.value.includes(N.id)))s.value==="stock"?e.stock[f.id]=x.value:s.value==="enabled"?f.enabled=x.value==="true":f[s.value]=x.value}return{options:c,selected:i,showOptions:m,error:b,bulkField:s,bulkValue:x,editableColumns:r,optionValues:k,variantName:y,all:C,generate:g,remove:P,apply:S}},template:`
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
    `},Ie=["weight_kg","length_cm","width_cm","height_cm"],Ot=["vendor_remarks","admin_notes"],He=["description_en","description_ar"],mt={vendor_id:"vendors",primary_category_id:"categories",subcategory_id:"categories",brand_id:"brands",unit_id:"units"},Pa={available:!0,minimum_order:1},Ca=["minimum_order","units_per_carton","stock_quantity"],$a=["vendor_sku","barcode","vendor_cost","price",...Ie];function Le(e){if(e===""||e===null||e===void 0||!/^\d{1,6}(?:\.\d{1,2})?$/.test(e))return null;const[c,i=""]=String(e).split(".");return Number(c)*100+Number(i.padEnd(2,"0"))}function qt(e){return e.replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replace(/\*\*([^*\n]+)\*\*/g,"<strong>$1</strong>").replace(/\*([^*\n]+)\*/g,"<em>$1</em>").replace(/^- /gm,"• ").replaceAll(`
`,"<br>")}const Va={components:{EditorField:_a,EditorLookup:wa,EditorMedia:ka,EditorPreview:xa,EditorTags:Da,EditorVariants:Na},props:["record","options","labels","permissions","vendor","errors","busy","saved","api","urls","locale","uploadProgress"],emits:["save","load-options"],setup(e,{emit:c}){const i=e.labels.editor,m=["name_en","name_ar",...He,"sku","vendor_sku","barcode",...Object.keys(mt),"vendor_cost","price","stock_quantity","available","minimum_order","units_per_carton",...Ie,...Ot],b=a=>e.record[a]??Pa[a]??"",s=Te(Object.fromEntries(m.map(a=>[a,b(a)]))),x=l((e.record.gallery_ids??[]).map(a=>({key:a,url:e.record.gallery_urls?.[a]??`${e.urls.index}/${e.record.id}/images/${a}`}))),r=Te(JSON.parse(JSON.stringify(e.record.variants??e.record.duplicate_variants??[]))),k=Te({...e.record.variant_stock}),y=JSON.stringify(r),C=JSON.stringify(k),g=l(r.length>0),P=g.value,S=l([...e.record.tags??[]]),f=JSON.stringify(e.record.duplicate?[]:S.value),N=l("");let v=0;const h=l({}),$=l(e.locale==="ar"?"ar":"en"),O=p(()=>"description_"+$.value),I=l(!!s[O.value]),ie=l(null),de=l(null),E=l(null),ee=l(""),J=Te({en:"",ar:""}),H=Te({categories:[],brands:[]}),j=l(""),W=l(""),te=l(""),B=l(!1),K=l(""),X=l(null),Q=l(1),ne=l(!1),ve=l(""),be=l(!1),U=e.vendor||e.permissions.cost&&e.permissions.price,M=p(()=>e.record.approval_status??"draft"),ue=p(()=>e.vendor&&M.value==="pending"),R=p(()=>e.vendor&&e.record.requests?.some(a=>a.status==="pending")),F=p(()=>ue.value||R.value),oe=p(()=>M.value==="draft"),u=p(()=>[...e.vendor?[]:["vendor_id"],"primary_category_id","subcategory_id","brand_id"]),D=p(()=>F.value||!U),Y=p(()=>F.value||r.length>0&&!U),A=p(()=>!!e.options&&!e.busy&&!B.value),_=p(()=>({...e.errors,...h.value})),q=p(()=>JSON.stringify(x.value.map(a=>a.key))!==JSON.stringify(e.record.gallery_ids??[])),G=p(()=>JSON.stringify(r)!==y),me=p(()=>JSON.stringify(k)!==C),re=p(()=>JSON.stringify([...S.value].sort())!==JSON.stringify(JSON.parse(f).sort())),ce=p(()=>q.value||re.value||G.value||me.value||g.value!==P||m.some(a=>s[a]!==b(a))),ae=p(()=>{if(!g.value)return Le(s.price);const a=r.filter(o=>o.enabled).map(o=>Le(o.price)).filter(o=>o>0);return a.length?Math.min(...a):null}),we=p(()=>ae.value>0?Se(ae.value):""),Ue=p(()=>{const a=Le(s.vendor_cost);return e.permissions.cost&&!e.vendor&&a!==null&&ae.value!==null?ae.value-a:null}),ke=p(()=>[{id:"information",label:i.information,required:!0,done:["name_en","name_ar",...He].every(a=>!!s[a].trim())},{id:"media",label:i.media,done:!!(x.value.length||e.record.legacy_image)},{id:"organization",label:i.association,required:!0,done:!!((e.vendor||s.vendor_id||e.record.id&&!oe.value)&&s.primary_category_id)},{id:"identification",label:i.identification,required:!!(!g.value&&(e.vendor||s.vendor_id)),done:g.value?r.some(a=>a.enabled)&&r.filter(a=>a.enabled).every(a=>!!(a.vendor_sku?.trim()||a.sku)):!!(s.vendor_sku.trim()||!(e.vendor||s.vendor_id)&&(s.sku.trim()||s.barcode.trim()))},{id:g.value?"variants":"pricing",label:g.value?i.variants:i.pricing,required:!!(g.value||e.vendor||s.vendor_id),done:g.value?r.some(a=>a.enabled)&&r.filter(a=>a.enabled).every(a=>!e.vendor&&!s.vendor_id||a.vendor_sku&&Le(a.vendor_cost)!==null||!e.permissions.cost):e.permissions.cost&&(e.vendor||s.vendor_id)?Le(s.vendor_cost)!==null:!!ae.value},{id:g.value?"variants":"inventory",label:i.inventory,done:g.value?r.some(a=>a.enabled&&fe(k[a.id])):fe(s.stock_quantity)},{id:"packaging",label:i.shipping_details,required:!0,done:!!(s.unit_id&&Number(s.minimum_order)>=1)},{id:"packaging",label:Ie.map(a=>e.labels.fields[a]).join(" / "),done:Ie.every(a=>fe(s[a]))}]),Ce=p(()=>Math.round(100*ke.value.filter(a=>a.done).length/ke.value.length)),$e=p(()=>{const a=$.value==="ar"?s.name_ar:s.name_en;return{image:x.value[0]?.url??e.record.legacy_image,name:a||s.name_en||s.name_ar,description:qt(s[O.value]),price:we.value,category:De("subcategory_id")||De("primary_category_id"),brand:De("brand_id"),variantCount:r.filter(o=>o.enabled).length,variants:r.filter(o=>o.enabled).map(o=>o.options.map(w=>w.value).join(" / ")),available:g.value?r.some(o=>o.enabled&&(k[o.id]==null||Number(k[o.id])>0)):s.available&&(s.stock_quantity===""||Number(s.stock_quantity)>0),packaging:[s.minimum_order!==""&&`${e.labels.fields.minimum_order} · ${s.minimum_order} ${De("unit_id")}`,s.units_per_carton!==""&&`${e.labels.fields.units_per_carton} · ${s.units_per_carton}`].filter(Boolean)}}),Oe=new Intl.NumberFormat(e.locale,{style:"currency",currency:"SAR",currencyDisplay:"code"}),xe=new Intl.DateTimeFormat(e.locale,{dateStyle:"medium",timeStyle:"short"});function fe(a){return a!==""&&a!==null&&a!==void 0}function Se(a){return a===null?"—":Oe.format(a/100)}function Ve(a){return a?xe.format(new Date(a)):"—"}function qe(a){const o=mt[a],w=[...e.options?.[o]??[],...H[o]??[]];return a==="primary_category_id"?w.filter(T=>!T.parent_id):a==="subcategory_id"?w.filter(T=>String(T.parent_id)===String(s.primary_category_id)):w}function Ne(a){if(!s[a]||s[a]!==b(a))return null;const o={vendor_id:"vendor_name",primary_category_id:"category_name",subcategory_id:"subcategory_name",brand_id:"brand_name",unit_id:"unit_name"};return e.record[o[a]]?{name:e.record[o[a]],code:a==="vendor_id"?e.record.vendor_code:void 0}:null}function De(a){return qe(a).find(o=>String(o.id)===String(s[a]))?.name??Ne(a)?.name??""}function Re(a,o){a==="primary_category_id"&&s[a]!==o&&(s.subcategory_id=""),s[a]=o,delete h.value[a]}function ye(a){return F.value&&!["stock_quantity","available","vendor_remarks"].includes(a)}function Pe(a){const o=document.getElementById("product-field-"+O.value),{selectionStart:w,selectionEnd:T}=o,Z=o.value.slice(w,T),se={bold:"**",italic:"*"}[a],pe=se?se+Z+se:Z.split(`
`).map((V,z)=>(a==="bullet_list"?"- ":z+1+". ")+V).join(`
`);o.value.length-(T-w)+pe.length>2e3||(s[O.value]=o.value.slice(0,w)+pe+o.value.slice(T),Ge(()=>{o.focus(),o.setSelectionRange(w+(se?.length??pe.length),se?w+se.length+Z.length:w+pe.length)}))}function ze(a){return!["image/jpeg","image/png","image/webp"].includes(a.type)||a.size>2097152?(N.value=i.media_invalid,null):{key:"local-"+ ++v,url:URL.createObjectURL(a),file:a}}function et(a){if(N.value="",!Y.value)for(const o of a){if(x.value.length===8){N.value=i.media_limit;break}const w=ze(o);w&&x.value.push(w)}}function tt(a,o){N.value="";const w=ze(o);if(w){const T=x.value[a];for(const Z of r.filter(se=>se.image_id===T.key))Z.image_id=w.key;T.file&&URL.revokeObjectURL(T.url),x.value[a]=w}}function at(a){const[o]=x.value.splice(a,1);for(const w of r.filter(T=>T.image_id===o.key))w.image_id=null;o.file&&URL.revokeObjectURL(o.url)}function Je(a,o){if(a===o)return;const[w]=x.value.splice(a,1);x.value.splice(o,0,w)}function lt(a){!a&&r.length&&(r.splice(0),Object.keys(k).forEach(o=>delete k[o])),g.value=a}function it(a,o){return e.vendor&&["sku","vendor_id","admin_notes","price"].includes(a)||ye(a)||a==="vendor_cost"&&!e.permissions.cost||a==="price"&&!e.permissions.price||["stock_quantity","available"].includes(a)&&!e.permissions.stock||g.value&&["vendor_sku","barcode","vendor_cost","price","stock_quantity","available"].includes(a)?!1:s[a]!==b(a)||!e.record.id||o&&M.value!=="approved"&&!F.value&&e.vendor}function ot(a){if(!A.value)return;const o=a==="draft",w=!o&&!F.value,T={};if((o||w)&&g.value&&!r.some(V=>V.enabled)&&(T.variants=[i.enabled_variant_required]),(o||w)&&!e.vendor&&!e.record.vendor_id&&!s.vendor_id&&oe.value&&(T.vendor_id=[e.labels.fields.vendor_id+" · "+i.required]),o){const V=["name_en","name_ar",...He,"primary_category_id","unit_id","minimum_order"];!g.value&&(e.vendor||s.vendor_id)&&(V.push("vendor_sku"),e.permissions.cost&&V.push("vendor_cost"));for(const z of V)String(s[z]??"").trim()||(T[z]=[e.labels.fields[z]+" · "+i.required])}if(h.value=T,Object.keys(T).length)return;const Z={};for(const V of m.filter(z=>it(z,w))){const z=s[V];Z[V]=z===""?null:Ca.includes(V)&&/^\d+$/.test(z)?Number(z):z}const se=[],pe=new Map(x.value.map(V=>(V.file&&se.push(V.file),[V.key,V.file?-se.length:V.key])));if(q.value&&!Y.value&&(Z.gallery_ids=[...pe.values()]),!D.value&&(G.value||!e.record.id&&r.length)&&(Z.variants=r.map(V=>{const z={id:V.id,options:V.options,enabled:V.enabled,image_id:pe.get(V.image_id)??null};for(const le of $a)(le!=="price"||!e.vendor)&&(z[le]=V[le]===""?null:V[le]);return z})),e.permissions.stock&&me.value){const V=new Set((e.record.variants??[]).map(le=>le.id)),z=F.value?Object.keys(k).filter(le=>V.has(le)):Object.keys(k);Z.variant_stock=Object.fromEntries(z.map(le=>[le,k[le]===""?null:k[le]]))}!e.vendor&&re.value&&(Z.tags=S.value),e.vendor?Z.submit=w:oe.value&&(Z.draft=o),c("save",{payload:Z,files:Y.value?[]:se,draft:o})}function st(a){if(e.busy||B.value||ce.value&&!window.confirm(e.labels.discard)){a.preventDefault();return}be.value=!0}function We(a){!ce.value||e.saved||be.value||(a.preventDefault(),a.returnValue="")}function Ee(a){const o=document.getElementById("product-section-"+a);o?.scrollIntoView({block:"start"}),o?.focus({preventScroll:!0})}function Ke(a){return a==="vendor_id"||a==="subcategory_id"&&!s.primary_category_id?null:a==="brand_id"?e.urls.createBrand:e.urls.createCategory}function nt(a){ee.value=a,Object.assign(J,{en:"",ar:""}),j.value="",E.value.showModal()}async function rt(){if(!A.value||!J.en.trim())return;B.value=!0,j.value="";const a=ee.value,o=mt[a];try{const{data:w}=await e.api(Ke(a),{method:"POST",body:{translations:{en:{name:J.en},ar:{name:J.ar}},active:!0,sort_order:0,...a==="subcategory_id"?{parent_id:s.primary_category_id}:{}}});H[o].push(w),Re(a,w.id),E.value.close()}catch(w){j.value=Object.values(w.errors??{}).flat()[0]??e.labels.failed}finally{B.value=!1}}function ct(){ie.value.showModal()}async function dt(a){if(!(!A.value||ce.value)){B.value=!0,K.value="";try{await e.api(`${e.urls.index}/${e.record.id}/control`,{method:"PATCH",body:a}),window.location.reload()}catch(o){K.value=Object.values(o.errors??{}).flat()[0]??e.labels.failed}finally{B.value=!1}}}function ut(a){W.value=a,te.value="",K.value="",de.value.showModal()}async function pt(){if(!A.value||ce.value)return;const a=e.record.requests.find(o=>o.status==="pending");if(a){B.value=!0,K.value="";try{await e.api(e.urls.review,{method:"POST",body:{ids:[a.id],decision:W.value,reason:te.value}}),window.location.reload()}catch(o){K.value=Object.values(o.errors??{}).flat()[0]??e.labels.failed}finally{B.value=!1}}}async function vt(){if(!(ne.value||!Q.value)){ne.value=!0,ve.value="";try{const a=await e.api(`${e.urls.index}/${e.record.id}/activity?page=${Q.value}`);X.value=[...X.value??[],...a.data],Q.value=a.current_page<a.last_page?a.current_page+1:0}catch{ve.value=i.activity_failed}finally{ne.value=!1}}}function ge(a,o){return o==null||o===""?"—":a==="price"||a==="vendor_cost"?Se(o):a==="tags"?o.map(w=>"#"+w).join("  "):Array.isArray(o)||typeof o=="object"?JSON.stringify(o,null,2):e.labels.statuses[o]??String(o)}return _t(_,async a=>{const o=Object.keys(a)[0];if(!o)return;He.includes(o)&&($.value=o.endsWith("_ar")?"ar":"en",I.value=!1),await Ge();const w=document.getElementById("product-field-"+o);w?(w.closest("details")?.setAttribute("open",""),w.focus({preventScroll:!0}),w.scrollIntoView({block:"center"})):/^variant/.test(o)?Ee("variants"):/^(gallery|uploads)/.test(o)?Ee("media"):document.getElementById("product-editor-error")?.scrollIntoView({block:"center"})}),Ye(()=>window.addEventListener("beforeunload",We)),Ze(()=>{window.removeEventListener("beforeunload",We);for(const a of x.value.filter(o=>o.file))URL.revokeObjectURL(a.url)}),{copy:i,values:s,tags:S,validation:_,organization:u,choices:qe,fallback:Ne,updateLookup:Re,locked:ye,language:$,descriptionField:O,showFormatted:I,formattedDescription:qt,formatText:Pe,media:x,mediaLock:Y,imageError:N,add:et,replace:tt,remove:at,move:Je,variants:r,stock:k,variantType:g,variantLock:D,canEditVariants:U,setType:lt,status:M,isDraft:oe,restricted:F,ready:A,dirty:ce,save:ot,dismiss:st,groups:ke,completeness:Ce,preview:$e,previewDialog:ie,showPreview:ct,formatMoney:Se,priceCents:ae,grossProfit:Ue,dimensions:Ie,notes:Ot,goTo:Ee,decisionDialog:de,decision:W,reason:te,openDecision:ut,review:pt,changeStatus:dt,entryDialog:E,entryField:ee,entryNames:J,entryError:j,entryUrl:Ke,openEntry:nt,createEntry:rt,actionBusy:B,actionError:K,audit:X,auditNext:Q,auditBusy:ne,auditError:ve,loadActivity:vt,date:Ve,displayValue:ge,decisionLabels:{approved:i.approve,rejected:i.reject,changes_requested:i.request_changes}}},template:`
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
    `},Ea=["uploaded","validating","queued","processing"],$t={components:{OrderIcon:ga},props:{config:{type:Object,required:!0},closable:Boolean},emits:["imported","close"],setup({config:e},{emit:c}){const{labels:i,urls:m,mode:b}=e,s=l(b==="bulk"?"light":"new"),x=l(null),r=b==="new"&&Array.isArray(e.vendors),k=l(""),y=l(null),C=l(null),g=l(null),P=l("partial"),S=l(!1),f=l("");let N,v=0;const h=(u,D={})=>ht(u,{...D,csrfToken:e.csrf}),$=p(()=>Ae(m.template,{kind:s.value}).toString()),O=p(()=>y.value&&y.value.failed===0&&y.value.total<=e.atomicLimit),I=p(()=>Ea.includes(y.value?.status)),ie=p(()=>y.value?.kind==="new"),de=p(()=>g.value?.data.some(u=>u.input.vendor_cost!==void 0)),E=p(()=>{const u=y.value,D=ie.value&&!u.processing_error&&i.import_message[u.status];if(!D)return"";const Y={ready:u.total-u.failed-u.skipped,total:u.total,added:u.successful,failed:u.failed};return D.replace(/:(ready|total|added|failed)/g,(A,_)=>Y[_])}),ee=u=>(document.documentElement.lang==="ar"?u.input.name_ar||u.input.name_en:u.input.name_en||u.input.name_ar)||"—",J=u=>u===void 0||Number.isNaN(Number(u))?u??"—":Number(u).toFixed(2),H=u=>Object.values(u.errors||{}).flat()[0]||i.failed,j=i.import_ui,W=(u,D)=>u.replace(/:([a-z]+)/g,(Y,A)=>D[A]??Y),te=i[b==="new"?"import_new":b==="bulk"?"import_bulk":"import_history"],B=[...b==="bulk"?[j.step_type]:r?[j.step_vendor]:[],j.step_upload,j.step_review],K=p(()=>y.value?B.length:r&&!k.value?1:B.length-1),X=p(()=>{const u=r&&!k.value;return u&&!x.value?j.need_both:u?j.need_vendor:x.value?j.ready_check:j.need_file}),Q=p(()=>y.value?y.value.total-y.value.failed-y.value.skipped:0),ne=l(!1),ve=u=>u<1048576?`${Math.max(1,Math.round(u/1024))} KB`:`${(u/1048576).toFixed(1)} MB`;function be(u){ne.value=!1,f.value="";const D=u.target.files?.[0]??u.dataTransfer?.files?.[0]??null;D&&(/\.xlsx$/i.test(D.name)?D.size>e.limits.mb*1048576?f.value=W(j.too_large,e.limits):x.value=D:f.value=j.not_excel)}async function U(u=1){try{C.value=await h(Ae(m.index,{page:u}))}catch(D){f.value=H(D)}}async function M(u,D=1){clearTimeout(N);const Y=++v;try{const A=await h(Ae(`${m.index}/${u}`,{page:D}));if(Y!==v)return;const _=y.value?.id===A.batch.id&&!y.value.finished_at&&A.batch.finished_at;y.value=A.batch,g.value=A.rows,I.value?N=setTimeout(()=>M(u,D),1800):_&&A.batch.successful&&c("imported")}catch(A){Y===v&&(f.value=H(A))}}function ue(){v++,clearTimeout(N),y.value=null,g.value=null,x.value=null,f.value="",b==="history"&&U()}async function R(){if(!x.value||S.value||r&&!k.value)return;S.value=!0,f.value="";const u=new FormData;u.append("kind",s.value),u.append("file",x.value),r&&u.append("vendor_id",k.value);try{const D=await h(m.store,{method:"POST",body:u});await M(D.id)}catch(D){f.value=H(D)}finally{S.value=!1}}async function F(){if(!S.value){S.value=!0,f.value="";try{await h(`${m.index}/${y.value.id}/confirm`,{method:"POST",body:{mode:P.value}}),await M(y.value.id)}catch(u){f.value=H(u)}finally{S.value=!1}}}function oe(u,D){return D==null||D===""?"—":["vendor_cost","price"].includes(u)?(Number(D)/100).toFixed(2):typeof D=="boolean"?D?i.yes:i.no:D}return Ye(()=>{b==="history"&&U()}),Ze(()=>{v++,clearTimeout(N)}),{labels:i,urls:m,config:e,mode:b,kind:s,needsVendor:r,vendorId:k,file:x,batch:y,history:C,rows:g,execution:P,busy:S,error:f,templateUrl:$,ui:j,fill:W,title:te,steps:B,step:K,hint:X,ready:Q,dragging:ne,size:ve,isNew:ie,showCost:de,message:E,productName:ee,amount:J,atomicAvailable:O,isRunning:I,attach:be,loadHistory:U,show:M,clearBatch:ue,upload:R,confirm:F,value:oe}},template:`
      <div class="ow boi pim">
        <header class="boi-head">
          <span class="boi-head-icon"><OrderIcon :name="mode === 'history' ? 'clock' : 'upload'"/></span>
          <div class="boi-head-copy"><h2>{{ title }}</h2><p>{{ ui['intro_'+mode] }}</p></div>
          <button v-if="closable" type="button" class="boi-x" :aria-label="labels.close" :title="labels.close" @click="$emit('close')"><OrderIcon name="close"/></button>
        </header>
        <ol v-if="mode !== 'history'" class="boi-steps">
          <li v-for="(name,index) in steps" :key="name" :class="{ 'boi-step-done': step > index+1, 'boi-step-current': step === index+1 }" :aria-current="step === index+1 ? 'step' : undefined">
            <span class="boi-step-dot"><OrderIcon v-if="step > index+1" name="check"/><template v-else>{{ index+1 }}</template></span>{{ name }}</li>
        </ol>

        <form v-if="mode !== 'history' && !batch" class="pim-form" @submit.prevent="upload">
          <div class="boi-body">
            <section v-if="needsVendor" class="boi-card">
              <h3><label for="pim-vendor">{{ labels.import_vendor }}</label></h3><p class="boi-muted">{{ labels.import_vendor_hint }}</p>
              <select id="pim-vendor" v-model="vendorId" class="pim-select" required><option value="" disabled>{{ labels.import_vendor_choose }}</option>
                <option v-for="vendor in config.vendors" :key="vendor.id" :value="vendor.id">{{ vendor.name }}</option></select>
            </section>
            <section v-if="mode === 'bulk'" class="boi-card">
              <h3><label for="pim-kind">{{ ui.step_type }}</label></h3>
              <select id="pim-kind" v-model="kind" class="pim-select"><option value="light">{{ labels.light_template }}</option><option value="extended">{{ labels.extended_template }}</option></select>
            </section>
            <section class="boi-card">
              <h3>{{ ui.step_upload }}</h3>
              <p class="boi-template pim-template">{{ ui.template_hint }} <a :href="templateUrl"><OrderIcon name="download"/> {{ labels.download_template }}</a></p>
              <label v-if="!file" :class="['boi-drop', { 'boi-dragging': dragging }]" @dragenter.prevent="dragging=true" @dragover.prevent="dragging=true" @dragleave.prevent="dragging=false" @drop.prevent="attach">
                <input class="boi-file-input" type="file" accept=".xlsx" :aria-label="labels.upload_file" @change="attach">
                <span class="boi-drop-icon"><OrderIcon name="upload"/></span><strong>{{ ui.drop_title }}</strong>
                <span>{{ ui.drop_or }} <span class="boi-link">{{ ui.browse }}</span></span><small>{{ fill(ui.drop_hint, config.limits) }}</small>
              </label>
              <div v-else class="boi-file-chip"><span class="boi-file-icon"><OrderIcon name="document"/></span>
                <div><strong><bdi>{{ file.name }}</bdi></strong><small dir="ltr">{{ size(file.size) }}</small></div>
                <button type="button" class="boi-x" :aria-label="ui.remove_file" :title="ui.remove_file" :disabled="busy" @click="file=null"><OrderIcon name="close"/></button></div>
              <div v-if="error" class="boi-alert" role="alert">{{ error }}</div>
            </section>
          </div>
          <footer class="boi-foot"><span class="boi-foot-hint" role="status">{{ hint }}</span>
            <button v-if="closable" type="button" class="ow-btn" @click="$emit('close')">{{ labels.cancel }}</button>
            <button class="ow-btn ow-primary" :disabled="busy || !file || (needsVendor && !vendorId)"><span v-if="busy" class="boi-spinner"></span>{{ busy ? ui.uploading : ui.check }}</button></footer>
        </form>

        <div v-else-if="!batch" class="boi-body">
          <div v-if="error" class="boi-alert" role="alert">{{ error }}</div>
          <p v-if="!history?.data.length" class="boi-card">{{ history ? labels.empty : labels.loading }}</p>
          <div v-else class="pim-table-wrap"><table class="pim-table"><thead><tr><th>{{ labels.filename }}</th><th>{{ labels.status }}</th><th>{{ labels.date }}</th><th></th></tr></thead>
            <tbody><tr v-for="entry in history.data" :key="entry.id"><td><bdi>{{ entry.filename }}</bdi></td><td>{{ labels.import_status[entry.status] }}</td><td>{{ new Date(entry.created_at).toLocaleString() }}</td>
              <td><button type="button" class="ow-btn" @click="show(entry.id)">{{ labels.view }}</button></td></tr></tbody></table></div>
          <div v-if="history?.last_page>1" class="boi-pagination"><button type="button" class="ow-btn" :disabled="history.current_page<=1" @click="loadHistory(history.current_page-1)">{{ labels.previous }}</button>
            <button type="button" class="ow-btn" :disabled="history.current_page>=history.last_page" @click="loadHistory(history.current_page+1)">{{ labels.next }}</button></div>
        </div>

        <template v-else>
          <div class="boi-body">
            <div class="boi-customer-bar"><OrderIcon name="document"/><strong><bdi>{{ batch.filename }}</bdi></strong><span v-if="batch.target_vendor_name">{{ labels.fields.vendor_id }}: <bdi>{{ batch.target_vendor_name }}</bdi></span>
              <span class="pim-links" v-if="config.download"><a :href="urls.index+'/'+batch.id+'/original'">{{ labels.original_file }}</a><a v-if="batch.failed" :href="urls.index+'/'+batch.id+'/errors'">{{ labels.error_report }}</a></span></div>
            <div v-if="isRunning" class="boi-card pim-wait" role="status"><span class="boi-spinner"></span>{{ ['queued','processing'].includes(batch.status) ? ui.importing : ui.checking }}</div>
            <template v-else>
              <div v-if="error || batch.processing_error" class="boi-alert" role="alert">{{ error || batch.processing_error }}</div>
              <p v-if="message" :class="batch.failed && batch.status !== 'ready' ? 'boi-alert' : 'pim-success'" role="status">{{ message }}<template v-if="batch.status === 'ready' && batch.failed"> {{ ui.skip_note }}</template></p>
              <div class="boi-metrics" v-if="batch.total">
                <div class="boi-metric boi-metric-valid"><span class="boi-metric-icon"><OrderIcon name="check"/></span><div><strong>{{ batch.status === 'ready' ? ready : batch.successful }}</strong><span>{{ !isNew ? labels.successful : batch.status === 'ready' ? ui.to_add : ui.added }}</span></div></div>
                <div :class="['boi-metric', { 'boi-metric-error': batch.failed }]"><span class="boi-metric-icon"><OrderIcon name="reject"/></span><div><strong>{{ batch.failed }}</strong><span>{{ ui.errors }}</span></div></div>
                <div class="boi-metric"><span class="boi-metric-icon"><OrderIcon name="box"/></span><div><strong>{{ batch.total }}</strong><span>{{ ui.total }}</span></div></div>
              </div>
            </template>
            <div v-if="isNew && rows?.data.length" class="pim-table-wrap"><table class="pim-table"><thead><tr><th>{{ labels.row_number }}</th><th>{{ labels.import_product }}</th><th>{{ labels.import_result }}</th><th>{{ labels.fields.primary_category_id }}</th><th>{{ labels.fields.unit_id }}</th>
              <th v-if="showCost">{{ labels.fields.vendor_cost }}</th><th>{{ labels.fields.price }}</th><th>{{ labels.fields.stock_quantity }}</th></tr></thead>
              <tbody><tr v-for="row in rows.data" :key="row.id"><td>{{ row.number }}</td><td class="pim-wide"><strong><bdi>{{ productName(row) }}</bdi></strong><small><bdi>{{ row.input.sku || row.input.vendor_sku }}</bdi></small></td>
                <td :class="{ 'pim-wide': row.status === 'invalid' }"><span :class="['boi-status', row.status === 'invalid' ? 'boi-status-error' : 'boi-status-valid']">{{ labels.import_row_result[row.status] }}</span>
                  <small v-for="(messages,field) in row.errors" :key="field" class="pim-error"><template v-if="field !== '_row'">{{ labels.fields[field] ?? field }}: </template>{{ messages.join(' · ') }}</small></td>
                <td>{{ row.category_name ?? '—' }}</td><td>{{ row.unit_name ?? '—' }}</td><td v-if="showCost">{{ amount(row.input.vendor_cost) }}</td><td>{{ amount(row.input.price) }}</td><td>{{ row.input.stock_quantity ?? '—' }}</td></tr></tbody></table></div>
            <div v-else-if="rows?.data.length" class="pim-table-wrap"><table class="pim-table"><thead><tr><th>{{ labels.row_number }}</th><th>{{ labels.status }}</th><th>{{ labels.field }}</th><th>{{ labels.current }}</th><th>{{ labels.proposed }}</th><th>{{ labels.actions }}</th></tr></thead>
              <tbody><template v-for="row in rows.data" :key="row.id">
                <tr v-for="(messages,field) in row.errors" :key="'error-'+field"><td>{{ row.number }}</td><td>{{ labels.row_status[row.status] }}</td><td>{{ labels.fields[field] ?? field }}</td><td>—</td><td><bdi>{{ row.input[field] }}</bdi></td><td class="pim-error">{{ messages.join(' · ') }}</td></tr>
                <tr v-for="(change,field) in row.comparison" :key="field"><td>{{ row.number }}</td><td>{{ labels.row_status[row.status] }}</td><td>{{ labels.fields[field] ?? field }}</td><td><bdi>{{ value(field,change.old) }}</bdi></td><td><bdi>{{ value(field,change.new) }}</bdi></td><td>{{ labels.row_status[change.action] }}</td></tr>
              </template></tbody></table></div>
            <div v-if="rows?.last_page>1" class="boi-pagination"><button type="button" class="ow-btn" :disabled="rows.current_page<=1" @click="show(batch.id,rows.current_page-1)">{{ labels.previous }}</button>
              <button type="button" class="ow-btn" :disabled="rows.current_page>=rows.last_page" @click="show(batch.id,rows.current_page+1)">{{ labels.next }}</button></div>
          </div>
          <footer class="boi-foot">
            <label v-if="batch.status === 'ready' && !isNew && mode !== 'history'" class="boi-foot-hint">{{ labels.execution }} <select v-model="execution"><option value="partial">{{ labels.partial_mode }}</option><option value="atomic" :disabled="!atomicAvailable">{{ labels.atomic_mode }} ({{ config.atomicLimit }})</option></select></label>
            <button v-if="mode === 'history' || !isRunning" type="button" class="ow-btn" :disabled="busy" @click="clearBatch">{{ mode === 'history' ? labels.back : ui.replace }}</button>
            <button v-if="batch.status === 'ready' && mode !== 'history'" type="button" class="ow-btn ow-primary" :disabled="busy" @click="confirm">{{ isNew ? fill(ui.add, { count: ready }) : labels.confirm_import }}</button>
            <button v-else-if="closable && !isRunning" type="button" class="ow-btn ow-primary" @click="$emit('close')">{{ ui.done }}</button>
          </footer>
        </template>
      </div>
    `},Ma={props:["product","column","copy","labels","image","money","quantity","date","lowStock"],emits:["preview"],template:`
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
    `},Vt=["product","identifiers","category","vendor","price","stock","status","updated"],ja=["brand","unit","cost","type"],Nt={product:"name",price:"price",stock:"stock",status:"approval_status",updated:"updated_at"},Ba=["basic","pricing","inventory","vendor","features","date_status","quality"],Xe={vendor_ids:"vendors",category_ids:"categories",subcategory_ids:"subcategories",brand_ids:"brands",unit_ids:"units"},Pt={view:"table",columns:Vt,density:"compact",gridDensity:"comfortable",perPage:25,sort:"id",direction:"desc",summaries:!0},_e=e=>JSON.parse(JSON.stringify(e)),gt=e=>Array.isArray(e)?e.length>0:e!==null&&e!==""&&e!==void 0;function ft(e,c){const i=new URL(e,window.location.origin);for(const[m,b]of Object.entries(c))gt(b)&&(Array.isArray(b)?b.forEach(s=>i.searchParams.append(m+"[]",s)):i.searchParams.set(m,b));return i}const Fa={components:{CatalogueImports:$t,CatalogueMultiSelect:ha,CatalogueProductCell:Ma},props:["config"],setup({config:e}){const{labels:c,urls:i,permissions:m,locale:b,vendor:s,lowStock:x}=e,r=c.workspace,k=[...Vt,...ja].filter(t=>!(t==="cost"&&!m.see_cost)&&!(t==="vendor"&&s)),y=t=>{const n={...Pt,...t};return n.columns=["product",...n.columns.filter(d=>k.includes(d)&&d!=="product")],n},C=t=>Object.fromEntries(Object.entries(t??{}).filter(([n,d])=>gt(d)&&!(!m.see_cost&&/^(cost|margin)_/.test(n))&&!(s&&/^vendor_ids?$/.test(n)))),g=l(y(e.preferences?.display)),P=l(e.preferences?.views??[]),S=l(e.preferences?.defaultView??null),f=s?new URLSearchParams(window.location.search).get("q"):null,N=f===null?P.value.find(t=>t.id===S.value):null,v=l(y(N?.display??g.value)),h=l(_e(v.value)),$=p(()=>[...h.value.columns,...k.filter(t=>!h.value.columns.includes(t))]),O=l(N?.id??null),I=C(N?.filters),{q:ie,...de}=I,E=l(de),ee=l(_e(E.value)),J=l(f??ie??""),H=l(""),j=l("basic"),W=l(null),te=l([]),B=l({}),K=l(1),X=l(1),Q=l(0),ne=l(0),ve=l(0),be=l(!0),U=l(""),M=l(""),ue=l(!1),R=l([]),F=l(!1),oe=l([]),u=l(null),D=l([]),Y=l(0),A=l(0),_=l(!1),q=l("new"),G=l(0),me=l(null),re=l(null),ce=l(null),ae=l(null),we=l(null),Ue=l(null),ke=l(null),Ce=l(null),$e=l(null),Oe=l(""),xe=l(null),fe=l(""),Se=l(""),Ve=l("");let qe,Ne,De,Re=0;const ye=(t,n={})=>ht(t,{csrfToken:e.csrf,...n}),Pe=t=>Object.values(t.errors||{}).flat()[0]||c.failed,ze=new Intl.NumberFormat(b),et=new Intl.NumberFormat(b,{minimumFractionDigits:2,maximumFractionDigits:2}),tt=new Intl.DateTimeFormat(b,{dateStyle:"medium",timeStyle:"short"}),at=t=>ze.format(t??0),Je=t=>gt(t)?et.format(Number(t)):"—",lt=t=>t?tt.format(new Date(t)):"—",it=t=>t.thumbnail_url??(t.gallery_ids?.[0]?`${i.index}/${t.id}/images/${t.gallery_ids[0]}`:t.legacy_image),ot=t=>i.edit.replace("__ID__",t.id),st=t=>i.create+"?duplicate="+t.id,We=p(()=>v.value.columns.filter(t=>k.includes(t))),Ee=["total","approved","pending","rejected","draft","out_of_stock","changes_requested","suspended","inactive"],Ke=p(()=>Ee.filter((t,n)=>n<6||B.value[t]||E.value.status===t)),nt=p(()=>E.value.stock_state==="out"?"out_of_stock":E.value.status||"total"),rt=t=>t==="total"?r.all_products:t==="out_of_stock"?r.out:c.statuses[t],ct=p(()=>["in","low","out"].map(t=>({id:t,name:r[t]}))),dt=p(()=>Object.keys(c.statuses).filter(t=>t!=="active").map(t=>({id:t,name:c.statuses[t]}))),ut=["id","name","price","stock","approval_status","updated_at"],pt=t=>({id:r.newest,name:r.product,price:r.price,stock:r.stock,approval_status:r.status,updated_at:r.updated})[t],vt=p(()=>({...e.imports,mode:q.value})),ge=p(()=>C({...E.value,q:J.value.trim()})),a=p(()=>te.value.length>0&&(F.value||te.value.every(t=>R.value.includes(t.id)))),o=p(()=>F.value?Q.value:R.value.length),w=p(()=>{const t=Math.max(1,Math.min(K.value-2,X.value-4));return Array.from({length:Math.min(X.value,5)},(n,d)=>t+d)}),T=p(()=>[...m.publish?["publish","unpublish"]:[],...m.suspend?["suspend","deactivate","reactivate"]:[]]),Z=p(()=>[...["approved","rejected","changes_requested"].filter(t=>m[t]),...T.value,...m.bulk_edit?[...m.price?["price"]:[],...m.stock?["stock"]:[],"category","brand"]:[]]),se=t=>({approved:r.approve,rejected:r.reject,changes_requested:r.request_changes,price:r.update_price,stock:r.update_stock,category:r.assign_category,brand:r.assign_brand})[t]??r[t],pe=p(()=>({price:"price",stock:"stock_quantity",category:"primary_category_id",brand:"brand_id"})[fe.value]),V=p(()=>["rejected","changes_requested"].includes(fe.value)),z=t=>({vendor_ids:W.value?.vendors,category_ids:W.value?.categories.filter(n=>!n.parent_id),subcategory_ids:W.value?.categories.filter(n=>n.parent_id&&(!ee.value.category_ids?.length||ee.value.category_ids.includes(n.parent_id))),brand_ids:W.value?.brands,unit_ids:W.value?.units})[t]??[];function le(t){return{vendor_ids:r.vendor,category_ids:r.category,subcategory_ids:c.fields.subcategory_id,brand_ids:r.brand,unit_ids:r.unit,q:r.product_name,name:r.product_name,sku:c.fields.sku,vendor_sku:c.fields.vendor_sku,barcode:c.fields.barcode,stock_state:r.stock_state,available:r.availability,published:r.publication}[t]??r[t]??t}function Mt(t,n){return Xe[t]?n.map(d=>z(t).find(L=>L.id===d)?.name??d).join(", "):t==="status"?c.statuses[n]:t==="published"?n==="1"?r.published:r.unpublished:t==="available"?n==="1"?r.available:r.unavailable:["type","stock_state","quality"].includes(t)?r[n]:n}const jt=p(()=>Object.entries(ge.value).map(([t,n])=>({field:t,label:le(t),value:Mt(t,n)})));async function Me(){W.value||(De??=ye(i.filterOptions).then(t=>{W.value=t}).catch(t=>{U.value=Pe(t)}).finally(()=>{De=null}),await De)}function je(){R.value=[],F.value=!1}async function he(t=1){clearTimeout(qe),Ne?.abort();const n=new AbortController;Ne=n,be.value=!0,U.value="";try{const d=await ye(ft(i.index,{...ge.value,page:t,per_page:v.value.perPage,sort:v.value.sort,direction:v.value.direction}),{signal:n.signal});if(n.signal.aborted)return;if(t>d.last_page)return he(d.last_page);te.value=d.data,B.value=d.counts,Q.value=d.total,K.value=d.current_page,X.value=d.last_page,ne.value=d.from??0,ve.value=d.to??0}catch(d){n.signal.aborted||(U.value=Pe(d))}finally{n.signal.aborted||(be.value=!1)}}function Be(t){E.value=C(t),ee.value=_e(E.value),je(),he()}function Bt(t,n=t){if(H.value===t&&j.value===n){H.value="";return}H.value=t,j.value=n,ee.value=_e(E.value),Me()}function Ft(){Be(ee.value),H.value=""}function Tt(){J.value="",Be({})}function Lt(t){if(t==="q"){J.value="";return}const n={...E.value};delete n[t],Be(n)}function It(t){const n={...E.value};delete n.status,delete n.stock_state,t==="out_of_stock"?n.stock_state="out":t!=="total"&&(n.status=t),Be(n)}function At(t){const n=Nt[t];n&&(v.value.direction=v.value.sort===n&&v.value.direction==="asc"?"desc":"asc",v.value.sort=n,he())}function Ut(t){v.value.perPage=Number(t),he()}function Rt(t){F.value&&je();const n=new Set(R.value);for(const d of te.value)t?n.add(d.id):n.delete(d.id);R.value=[...n]}function zt(t,n){F.value&&(F.value=!1,R.value=te.value.map(d=>d.id)),R.value=n?[...new Set([...R.value,t])]:R.value.filter(d=>d!==t)}function Jt(){F.value=!0,R.value=[]}function Wt(t){oe.value=oe.value.includes(t)?oe.value.filter(n=>n!==t):[...oe.value,t]}function Kt(t){q.value=t,me.value.showModal()}function Ht(t){u.value=t,we.value.showModal()}async function Xt(t,n=1){if(!_.value){n===1&&(u.value=t,D.value=[],M.value="",Ue.value.showModal()),_.value=!0;try{const d=await ye(ft(`${i.index}/${t.id}/activity`,{page:n}));D.value=n===1?d.data:[...D.value,...d.data],Y.value=d.current_page,A.value=d.last_page}catch(d){M.value=Pe(d)}finally{_.value=!1}}}function Gt(t=""){fe.value=t,Se.value="",Ve.value="",M.value="",ke.value.open||ke.value.showModal(),["category","brand"].includes(t)&&Me()}async function Qt(){if(!(ue.value||!o.value)){if(o.value>50){M.value=r.bulk_limit;return}ue.value=!0,M.value="";try{const t=F.value?{matching:ge.value}:{ids:R.value};fe.value==="delete"?await ye(i.bulkDelete,{method:"DELETE",body:t}):await ye(i.bulk,{method:"PATCH",body:{...t,action:fe.value,reason:Ve.value,...pe.value?{[pe.value]:Se.value===""?null:Se.value}:{}}}),ke.value.close(),je(),document.dispatchEvent(new CustomEvent("success-toast",{detail:c.saved})),await he(K.value)}catch(t){M.value=Pe(t)}finally{ue.value=!1}}}function Yt(t=!1){return ft(i.export,t&&!F.value?{ids:R.value}:ge.value)}function Zt(){h.value=_e(v.value),M.value="",ce.value.showModal()}async function Fe(t,n,d){M.value="",ue.value=!0;try{return await ye(i.preferences,{method:"PUT",body:{display:t,views:n,defaultView:d}}),g.value=t,P.value=n,S.value=d,!0}catch(L){return M.value=Pe(L),!1}finally{ue.value=!1}}function ea(t,n){const d=h.value.columns;h.value.columns=n?[...d,t]:d.filter(L=>L!==t)}function ta(t,n){const d=[...h.value.columns],L=d.indexOf(t),bt=L+n;L<1||bt<1||bt>=d.length||(d.splice(L,1),d.splice(bt,0,t),h.value.columns=d)}async function aa(){const t=y(h.value);await Fe(t,P.value,S.value)&&(v.value=t,ce.value.close(),he())}function la(){h.value=y(Pt)}function ia(){Oe.value="",xe.value=null,M.value="",ae.value.showModal()}async function oa(){const t=Oe.value.trim();if(!t)return;const n=xe.value??`view-${Date.now()}-${++Re}`,d=xe.value?P.value.map(L=>L.id===n?{...L,name:t}:L):[...P.value,{id:n,name:t,filters:_e(ge.value),display:_e(v.value)}];await Fe(g.value,d,S.value)&&(Oe.value="",xe.value=null)}function sa(t){const{q:n,...d}=C(t.filters);J.value=n??"",v.value=y(t.display),O.value=t.id,Be(d),Object.keys(d).some(L=>Xe[L])&&Me(),ae.value.close()}function na(t){xe.value=t.id,Oe.value=t.name}async function ra(t){const n=P.value.map(d=>d.id===t.id?{...d,filters:_e(ge.value),display:_e(v.value)}:d);await Fe(g.value,n,S.value)}async function ca(t){window.confirm(r.delete_view+" · "+t.name+"?")&&await Fe(g.value,P.value.filter(n=>n.id!==t.id),S.value===t.id?null:S.value)&&O.value===t.id&&(O.value=null)}function da(t){return Fe(g.value,P.value,S.value===t.id?null:t.id)}function ua(t){$e.value=t,Ce.value.showModal()}function pa(t){const n=$e.value;Ce.value.close(),t(n)}function va(t){const n=c.fields[t.field]??r[t.field]??t.field,d=L=>L===null?"—":["price","vendor_cost"].includes(t.field)?Je(Number(L)/100):typeof L=="object"?JSON.stringify(L):c.statuses[L]??L;return`${n} · ${d(t.old_value)} → ${d(t.new_value)}`}_t(J,()=>{je(),clearTimeout(qe),Ne?.abort(),qe=setTimeout(()=>he(),250)},{flush:"sync"});function wt(t){const n=re.value;n?.open&&!n.contains(t.target)&&(n.open=!1)}function ba(){const t=re.value;t?.open&&(t.open=!1,t.querySelector("summary")?.focus())}return Ye(()=>{document.addEventListener("pointerdown",wt,!0),he(),Object.keys(E.value).some(t=>Xe[t])&&Me()}),Ze(()=>{document.removeEventListener("pointerdown",wt,!0),clearTimeout(qe),Ne?.abort()}),{labels:c,urls:i,permissions:m,vendor:s,copy:r,lowStock:x,filters:E,filterDraft:ee,criteria:ge,query:J,panel:H,section:j,options:W,rows:te,counts:B,page:K,last:X,first:ne,end:ve,total:Q,loading:be,error:U,dialogError:M,busy:ue,columns:We,display:v,displaySorts:ut,sortName:pt,sortColumns:Nt,tabs:Ke,activeTab:nt,tabName:rt,stockStates:ct,statuses:dt,chips:jt,sections:Ba,lookupFields:Xe,fieldName:le,lookup:z,number:at,money:Je,date:lt,image:it,editUrl:ot,duplicateUrl:st,load:he,loadOptions:Me,openPanel:Bt,applyFilters:Ft,clearFilters:Tt,removeChip:Lt,activateTab:It,sortBy:At,setPageSize:Ut,allMatching:F,allPage:a,selected:R,selectionCount:o,pageNumbers:w,clearSelection:je,togglePage:Rt,toggleProduct:zt,selectMatching:Jt,expanded:oe,toggleVariants:Wt,importDialog:me,importMenu:re,closeImportMenuFromKeyboard:ba,importMode:q,importRun:G,activeImport:vt,openImport:Kt,previewDialog:we,activityDialog:Ue,currentProduct:u,preview:Ht,activity:Xt,activityRows:D,activityPage:Y,activityLast:A,activityLoading:_,formatAudit:va,bulkDialog:ke,bulkAction:fe,bulkValue:Se,bulkReason:Ve,bulkActions:Z,statusActions:T,bulkField:pe,needsReason:V,actionName:se,openBulk:Gt,commitBulk:Qt,exportUrl:Yt,settingsDialog:ce,preferencesDraft:h,preferenceOrder:$,openSettings:Zt,setColumn:ea,moveColumn:ta,savePreferences:aa,resetPreferences:la,viewsDialog:ae,savedViews:P,defaultView:S,activeView:O,viewName:Oe,renameId:xe,openViews:ia,saveView:oa,applyView:sa,beginRename:na,updateView:ra,deleteView:ca,setDefault:da,menuDialog:Ce,menuProduct:$e,openMenu:ua,fromMenu:pa}},template:`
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

        <dialog ref="importDialog" class="pim-dialog" :aria-label="importMode==='new'?labels.import_new:importMode==='bulk'?labels.import_bulk:copy.import_history" @close="importRun++">
            <CatalogueImports :key="importMode+importRun" :config="activeImport" closable @close="importDialog.close()" @imported="load(page)" />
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
    `},Ta={components:{FilterDrawer:fa,ProductEditor:Va,CatalogueWorkspace:Fa},props:{config:{type:Object,required:!0}},setup({config:e}){const{labels:c,urls:i,permissions:m,mode:b,vendor:s}=e,x=["approvals","changes"].includes(b),r=()=>({status:""}),k=l(r()),y=l(r()),C=l(""),g=l([]),P=l({}),S=l(1),f=l(1),N=l(e.editor),v=l(null),h=l({}),$=l(""),O=l(!1),I=l(!1),ie=l(null),de=l(!1),E=l([]),ee=l(null),J=l(""),H=l(""),j=l(null),W=l(1),te=l(1);let B,K;const X=(_,q={})=>ht(_,{csrfToken:e.csrf,...q}),Q=_=>Object.values(_.errors||{}).flat()[0]||(_.status||_.endpoint?`${c.failed} (${_.status||"network"}${_.endpoint?` · ${_.endpoint}`:""})`:c.failed),ne=()=>document.dispatchEvent(new CustomEvent("success-toast",{detail:c.saved})),ve=p(()=>Object.values(k.value).filter(_=>_!=="").length),be=["total","approved","draft","pending","changes_requested","rejected","suspended","out_of_stock"];async function U(_=1){if(e.editor!==null||!x)return;clearTimeout(B),K?.abort();const q=new AbortController;K=q,de.value=!0,$.value="";try{const G=await X(Ae(i.list,{q:C.value.trim(),page:_,...k.value}),{signal:q.signal});if(q.signal.aborted)return;if(_>G.last_page){await U(G.last_page);return}g.value=G.data,P.value=G.counts,S.value=G.current_page,f.value=G.last_page,E.value=[]}catch(G){q.signal.aborted||($.value=Q(G))}finally{q.signal.aborted||(de.value=!1)}}async function M(){if(!v.value)try{v.value=await X(i.options),$.value="",h.value.options&&(h.value={})}catch(_){$.value=Q(_),N.value&&(h.value={options:[$.value]})}}function ue(){y.value={...k.value}}function R(){k.value={...y.value},U()}function F(){y.value=r(),R()}async function oe({payload:_,files:q,draft:G}){if(I.value)return;I.value=!0,h.value={};const me=N.value.id;try{const re=me?`${i.index}/${me}`:i.index;let ce;if(q.length){const ae=new FormData;me&&ae.append("_method","PUT"),ae.append("editor_payload",JSON.stringify(_)),q.forEach(we=>ae.append("uploads[]",we)),ie.value=0,ce=await ma(re,ae,e.csrf,we=>{ie.value=we})}else ce=await X(re,{method:me?"PUT":"POST",body:_});if(O.value=!0,ne(),e.editor!==null){await Ge(),window.location.assign(G?i.edit.replace("__ID__",ce.id):i.list);return}await U(S.value)}catch(re){h.value=Object.keys(re.errors||{}).length?re.errors:{product:[Q(re)]}}finally{ie.value=null,I.value=!1}}async function u(){if(!I.value){I.value=!0;try{await X(i.review,{method:"POST",body:{ids:E.value,decision:J.value,reason:H.value}}),J.value="",H.value="",ee.value=null,ne(),await U(S.value)}catch(_){$.value=Q(_)}finally{I.value=!1}}}function D(_,q=_.gallery_ids?.[0]){return q?_.gallery_urls?.[q]??`${i.index}/${_.id}/images/${q}`:_.legacy_image}function Y(_,q){return q==null||q===""?"—":["price","vendor_cost"].includes(_)?(Number(q)/100).toFixed(2):_==="tags"?q.map(G=>"#"+G).join("  "):typeof q=="boolean"?q?c.yes:c.no:typeof q=="object"?JSON.stringify(q):q}async function A(_=1){try{const q=await X(Ae(i.notifications,{page:_}));j.value=q.data,W.value=q.current_page,te.value=q.last_page}catch(q){$.value=Q(q)}}return Ye(()=>e.editor!==null?M():x&&U()),Ze(()=>{clearTimeout(B),K?.abort()}),_t(C,()=>{clearTimeout(B),K?.abort(),B=setTimeout(()=>U(),250)}),{config:e,labels:c,urls:i,permissions:m,mode:b,vendor:s,api:X,reviewMode:x,query:C,rows:g,filters:k,draft:y,uploadProgress:ie,loadOptions:M,counts:P,summaryFields:be,page:S,last:f,loading:de,editor:N,options:v,errors:h,error:$,busy:I,saved:O,selected:E,expanded:ee,decision:J,reason:H,messages:j,messagePage:W,messageLast:te,activeFilters:ve,load:U,openFilters:ue,applyFilters:R,resetFilters:F,save:oe,review:u,imageUrl:D,compareValue:Y,loadMessages:A}},template:`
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
    `},yt=document.getElementById("product-catalogue"),Qe=document.getElementById("product-catalogue-config");function Et(e,c,i){const m=b=>{console.error("Product catalogue failed to render.",b);const s=document.createElement("p");s.className="panel-body text-danger",s.setAttribute("role","alert"),s.textContent=i.labels?.failed||"The catalogue could not be loaded.",e.replaceChildren(s)};try{const b=ya(c,{config:i});b.config.errorHandler=m,b.mount(e)}catch(b){m(b)}}if(yt&&Qe)try{Et(yt,Ta,JSON.parse(Qe.textContent))}catch(e){console.error("Product catalogue configuration is invalid.",e),yt.replaceChildren(Object.assign(document.createElement("p"),{className:"panel-body text-danger",textContent:"The catalogue could not be loaded."}))}const Ct=document.getElementById("product-catalogue-import");Ct&&Qe&&Et(Ct,$t,JSON.parse(Qe.textContent));
