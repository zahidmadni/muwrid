import"./vue.esm-bundler-CeAhnq55.js";import{r as We,c as Je,u as ya}from"./api-CVzQe9es.js";import{F as ha}from"./FilterDrawer-ByT7Jft9.js";import{n as je,c as v,r as l,b as Re,w as Ie,d as tt,o as Ke,a as _a}from"./runtime-dom.esm-bundler-VbUu4wz_.js";import{O as Vt}from"./OrderIcon-B_zOds8o.js";import{E as wa}from"./order-workspace-DctsGq6t.js";import{C as ka}from"./catalogue-workspace-CeACEf8E.js";const xa={props:{field:String,label:String,modelValue:[String,Number,Boolean],error:String,disabled:Boolean,required:Boolean,readonly:Boolean,type:String,inputmode:String,dir:String,maxlength:[String,Number],placeholder:String},emits:["update:modelValue"],template:`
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
    `},Sa={props:["modelValue","choices","labels","disabled","field","fallback","invalid","label"],emits:["update:modelValue"],setup(e,{emit:b}){const o=l(!1),y=l(""),m=l(null),n=l(null),S=v(()=>e.choices.find(E=>String(E.id)===String(e.modelValue))??e.fallback),c=v(()=>{const E=y.value.trim().toLocaleLowerCase();return e.choices.filter(C=>!E||`${C.name} ${C.code??""}`.toLocaleLowerCase().includes(E))});function O(){o.value=!o.value,y.value="",o.value&&je(()=>m.value?.focus())}function _(){o.value=!1,n.value?.focus()}function j(E){b("update:modelValue",E),_()}function x(E){E.preventDefault();const C=[...E.currentTarget.querySelectorAll(".product-lookup-option")],h=C.indexOf(document.activeElement),$=E.key==="ArrowDown"?h+1:h<0?C.length-1:h-1;C[Math.min(Math.max(0,$),C.length-1)]?.focus()}return{open:o,query:y,input:m,trigger:n,selected:S,matching:c,show:O,close:_,select:j,focusOption:x}},template:`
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
    `},Oa={props:["items","labels","copy","disabled","error","productName","legacyImage"],emits:["add","move","remove","replace"],setup(e,{emit:b}){const o=l(null),y=l(null),m=l(null),n=l(null);function S(_=null){y.value=_,o.value.click()}function c(_){const j=[..._.target.files];y.value===null?b("add",j):j[0]&&b("replace",y.value,j[0]),_.target.value=""}function O(_,j){if(e.disabled)return;const x=[..._.dataTransfer.files];x.length&&j===null?b("add",x):x.length&&j!==null?b("replace",j,x[0]):m.value!==null&&j!==null&&b("move",m.value,j),m.value=null,n.value=null}return{picker:o,dragging:m,over:n,choose:S,picked:c,drop:O}},template:`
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
    `},Da={props:["copy","product","expanded"],template:`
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
    `},St=20,qa=50;function Ot(e){return[...e.normalize("NFKC").toLowerCase().replace(/[\u0640\u064B-\u065F\u0670]/g,"").trim().replace(/[\s_]+/g,"_").replace(/[^\p{L}\p{M}\p{N}_-]/gu,"").replace(/^[_-]+|[_-]+$/g,"")].slice(0,qa).join("").replace(/[_-]+$/,"")}const Ca={props:{modelValue:Array,suggestions:Array,copy:Object,disabled:Boolean,error:String},emits:["update:modelValue"],setup(e,{emit:b}){const o=l(""),y=l(null),m=l(!1),n=l(-1),S=v(()=>{const p=Ot(o.value);return e.suggestions.filter(V=>!e.modelValue.includes(V)&&V!==p&&V.includes(p)).sort((V,N)=>N.startsWith(p)-V.startsWith(p)).slice(0,8)}),c=v(()=>e.modelValue.length>=St);function O(p){const w=p.split(/[#＃,،;؛\n]+/).map(Ot).filter(Boolean),V=[...new Set([...e.modelValue,...w])].slice(0,St);V.length!==e.modelValue.length&&b("update:modelValue",V),o.value="",n.value=-1}function _(p){b("update:modelValue",e.modelValue.filter(w=>w!==p)),y.value?.focus()}function j(){if(m.value=!0,n.value=-1,/[,،;؛\n]|[^#＃\s]\s*[#＃]/.test(o.value)){const p=o.value.search(/[#＃,،;؛\n][^#＃,،;؛\n]*$/),w=o.value.slice(p).replace(/^[,،;؛\n]/,"");O(o.value.slice(0,p)),o.value=w}}function x(p){const w=p.clipboardData.getData("text");/[#＃,،;؛\n]/.test(w)&&(p.preventDefault(),O(o.value+w))}function E(p){p.isComposing||(p.preventDefault(),O(S.value[n.value]??o.value))}function C(p){m.value=!0;const w=S.value.length;w&&(n.value=n.value<0&&p<0?w-1:(n.value+p+w)%w)}function h(p){!o.value&&!p.repeat&&e.modelValue.length&&b("update:modelValue",e.modelValue.slice(0,-1))}function $(){m.value=!1,O(o.value)}return{text:o,input:y,open:m,active:n,matching:S,full:c,add:O,remove:_,typed:j,paste:x,enter:E,move:C,backspace:h,blur:$}},template:`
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
    `},Dt=100;function Pa(){const e=crypto.getRandomValues(new Uint8Array(16));e[6]=e[6]&15|64,e[8]=e[8]&63|128;const b=Array.from(e,o=>o.toString(16).padStart(2,"0")).join("");return[b.slice(0,8),b.slice(8,12),b.slice(12,16),b.slice(16,20),b.slice(20)].join("-")}function qt(e){return JSON.stringify(e.map(({name:b,value:o})=>[b.trim().toLocaleLowerCase(),o.trim().toLocaleLowerCase()]).sort())}function Na(e){const b=new Map;for(const o of e.filter(y=>y.enabled))for(const{name:y,value:m}of o.options)b.has(y)||b.set(y,new Set),b.get(y).add(m);return[...b].slice(0,3).map(([o,y])=>({name:o,values:[...y].join(", ")}))}const $a={props:["rows","stock","media","copy","labels","permissions","disabled","stockDisabled","vendor","errors"],setup(e){const b=l(Na(e.rows)),o=l([]),y=l(!e.rows.length),m=l(""),n=l(e.permissions.stock?"stock":"enabled"),S=l(""),c=v(()=>[...e.permissions.cost?["vendor_cost"]:[],...e.permissions.price&&!e.vendor?["price"]:[],...e.permissions.stock?["stock"]:[],"enabled"]),O=h=>[...new Map(h.split(/[,،\n]/).map($=>$.trim()).filter(Boolean).map($=>[$.toLocaleLowerCase(),$])).values()],_=h=>h.options.map($=>$.value).join(" / "),j=v(()=>e.rows.length>0&&o.value.length===e.rows.length);function x(){m.value="";const h=b.value.map(N=>({name:N.name.trim(),values:O(N.values)}));if(h.length===0||h.some(N=>!N.name||!N.values.length||N.name.length>60||N.values.some(W=>W.length>60))||new Set(h.map(N=>N.name.toLocaleLowerCase())).size!==h.length||h.reduce((N,W)=>N*W.values.length,1)>Dt){m.value=e.copy.variant_limit;return}const p=new Set(e.rows.map(N=>qt(N.options))),V=h.reduce((N,{name:W,values:le})=>N.flatMap(ve=>le.map(M=>[...ve,{name:W,value:M}])),[[]]).filter(N=>!p.has(qt(N)));if(e.rows.length+V.length>Dt){m.value=e.copy.variant_limit;return}for(const N of V)e.rows.push({id:Pa(),options:N,enabled:!0,image_id:null});y.value=!1}function E(h){if(h.sku){h.enabled=!1;return}e.rows.splice(e.rows.indexOf(h),1),delete e.stock[h.id],o.value=o.value.filter($=>$!==h.id)}function C(){if(!(n.value==="stock"?e.stockDisabled:e.disabled))for(const h of e.rows.filter($=>o.value.includes($.id)))n.value==="stock"?e.stock[h.id]=S.value:n.value==="enabled"?h.enabled=S.value==="true":h[n.value]=S.value}return{options:b,selected:o,showOptions:y,error:m,bulkField:n,bulkValue:S,editableColumns:c,optionValues:O,variantName:_,all:j,generate:x,remove:E,apply:C}},template:`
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
    `},ze=["weight_kg","length_cm","width_cm","height_cm"],Ct=["vendor_remarks","admin_notes"],Ye=["description_en","description_ar"],gt={vendor_id:"vendors",primary_category_id:"categories",subcategory_id:"categories",brand_id:"brands",unit_id:"units"},Ea={available:!0,minimum_order:1},Va=["minimum_order","units_per_carton","stock_quantity"],Ma=["vendor_sku","barcode","vendor_cost","price",...ze];function Ue(e){if(e===""||e===null||e===void 0||!/^\d{1,6}(?:\.\d{1,2})?$/.test(e))return null;const[b,o=""]=String(e).split(".");return Number(b)*100+Number(o.padEnd(2,"0"))}function Pt(e){return e.replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replace(/\*\*([^*\n]+)\*\*/g,"<strong>$1</strong>").replace(/\*([^*\n]+)\*/g,"<em>$1</em>").replace(/^- /gm,"• ").replaceAll(`
`,"<br>")}const ja={components:{EditorField:xa,EditorLookup:Sa,EditorMedia:Oa,EditorPreview:Da,EditorTags:Ca,EditorVariants:$a},props:["record","options","labels","permissions","vendor","errors","busy","saved","api","urls","locale","uploadProgress"],emits:["save","load-options"],setup(e,{emit:b}){const o=e.labels.editor,y=["name_en","name_ar",...Ye,"sku","vendor_sku","barcode",...Object.keys(gt),"vendor_cost","price","stock_quantity","available","minimum_order","units_per_carton",...ze,...Ct],m=a=>e.record[a]??Ea[a]??"",n=Re(Object.fromEntries(y.map(a=>[a,m(a)]))),S=l((e.record.gallery_ids??[]).map(a=>({key:a,url:e.record.gallery_urls?.[a]??`${e.urls.index}/${e.record.id}/images/${a}`}))),c=Re(JSON.parse(JSON.stringify(e.record.variants??e.record.duplicate_variants??[]))),O=Re({...e.record.variant_stock}),_=JSON.stringify(c),j=JSON.stringify(O),x=l(c.length>0),E=x.value,C=l([...e.record.tags??[]]),h=JSON.stringify(e.record.duplicate?[]:C.value),$=l("");let p=0;const w=l({}),V=l(e.locale==="ar"?"ar":"en"),N=v(()=>"description_"+V.value),W=l(!!n[N.value]),le=l(null),ve=l(null),M=l(null),te=l(""),z=Re({en:"",ar:""}),L=Re({categories:[],brands:[]}),I=l(""),J=l(""),A=l(""),R=l(!1),Y=l(""),X=l(null),ie=l(1),ue=l(!1),oe=l(""),se=l(!1),G=e.vendor||e.permissions.cost&&e.permissions.price,U=v(()=>e.record.approval_status??"draft"),ce=v(()=>e.vendor&&U.value==="pending"),B=v(()=>e.vendor&&e.record.requests?.some(a=>a.status==="pending")),F=v(()=>ce.value||B.value),ne=v(()=>U.value==="draft"),he=v(()=>[...e.vendor?[]:["vendor_id"],"primary_category_id","subcategory_id","brand_id"]),be=v(()=>F.value||!G),u=v(()=>F.value||c.length>0&&!G),D=v(()=>!!e.options&&!e.busy&&!R.value),k=v(()=>({...e.errors,...w.value})),f=v(()=>JSON.stringify(S.value.map(a=>a.key))!==JSON.stringify(e.record.gallery_ids??[])),K=v(()=>JSON.stringify(c)!==_),_e=v(()=>JSON.stringify(O)!==j),ge=v(()=>JSON.stringify([...C.value].sort())!==JSON.stringify(JSON.parse(h).sort())),me=v(()=>f.value||ge.value||K.value||_e.value||x.value!==E||y.some(a=>n[a]!==m(a))),re=v(()=>{if(!x.value)return Ue(n.price);const a=c.filter(s=>s.enabled).map(s=>Ue(s.price)).filter(s=>s>0);return a.length?Math.min(...a):null}),ye=v(()=>re.value>0?ae(re.value):""),Ce=v(()=>{const a=Ue(n.vendor_cost);return e.permissions.cost&&!e.vendor&&a!==null&&re.value!==null?re.value-a:null}),we=v(()=>[{id:"information",label:o.information,required:!0,done:["name_en","name_ar",...Ye].every(a=>!!n[a].trim())},{id:"media",label:o.media,done:!!(S.value.length||e.record.legacy_image)},{id:"organization",label:o.association,required:!0,done:!!((e.vendor||n.vendor_id||e.record.id&&!ne.value)&&n.primary_category_id)},{id:"identification",label:o.identification,required:!!(!x.value&&(e.vendor||n.vendor_id)),done:x.value?c.some(a=>a.enabled)&&c.filter(a=>a.enabled).every(a=>!!(a.vendor_sku?.trim()||a.sku)):!!(n.vendor_sku.trim()||!(e.vendor||n.vendor_id)&&(n.sku.trim()||n.barcode.trim()))},{id:x.value?"variants":"pricing",label:x.value?o.variants:o.pricing,required:!!(x.value||e.vendor||n.vendor_id),done:x.value?c.some(a=>a.enabled)&&c.filter(a=>a.enabled).every(a=>!e.vendor&&!n.vendor_id||a.vendor_sku&&Ue(a.vendor_cost)!==null||!e.permissions.cost):e.permissions.cost&&(e.vendor||n.vendor_id)?Ue(n.vendor_cost)!==null:!!re.value},{id:x.value?"variants":"inventory",label:o.inventory,done:x.value?c.some(a=>a.enabled&&Z(O[a.id])):Z(n.stock_quantity)},{id:"packaging",label:o.shipping_details,required:!0,done:!!(n.unit_id&&Number(n.minimum_order)>=1)},{id:"packaging",label:ze.map(a=>e.labels.fields[a]).join(" / "),done:ze.every(a=>Z(n[a]))}]),Ee=v(()=>Math.round(100*we.value.filter(a=>a.done).length/we.value.length)),i=v(()=>{const a=V.value==="ar"?n.name_ar:n.name_en;return{image:S.value[0]?.url??e.record.legacy_image,name:a||n.name_en||n.name_ar,description:Pt(n[N.value]),price:ye.value,category:xe("subcategory_id")||xe("primary_category_id"),brand:xe("brand_id"),variantCount:c.filter(s=>s.enabled).length,variants:c.filter(s=>s.enabled).map(s=>s.options.map(P=>P.value).join(" / ")),available:x.value?c.some(s=>s.enabled&&(O[s.id]==null||Number(O[s.id])>0)):n.available&&(n.stock_quantity===""||Number(n.stock_quantity)>0),packaging:[n.minimum_order!==""&&`${e.labels.fields.minimum_order} · ${n.minimum_order} ${xe("unit_id")}`,n.units_per_carton!==""&&`${e.labels.fields.units_per_carton} · ${n.units_per_carton}`].filter(Boolean)}}),d=new Intl.NumberFormat(e.locale,{style:"currency",currency:"SAR",currencyDisplay:"code"}),q=new Intl.DateTimeFormat(e.locale,{dateStyle:"medium",timeStyle:"short"});function Z(a){return a!==""&&a!==null&&a!==void 0}function ae(a){return a===null?"—":d.format(a/100)}function ke(a){return a?q.format(new Date(a)):"—"}function Pe(a){const s=gt[a],P=[...e.options?.[s]??[],...L[s]??[]];return a==="primary_category_id"?P.filter(H=>!H.parent_id):a==="subcategory_id"?P.filter(H=>String(H.parent_id)===String(n.primary_category_id)):P}function Ve(a){if(!n[a]||n[a]!==m(a))return null;const s={vendor_id:"vendor_name",primary_category_id:"category_name",subcategory_id:"subcategory_name",brand_id:"brand_name",unit_id:"unit_name"};return e.record[s[a]]?{name:e.record[s[a]],code:a==="vendor_id"?e.record.vendor_code:void 0}:null}function xe(a){return Pe(a).find(s=>String(s.id)===String(n[a]))?.name??Ve(a)?.name??""}function Ne(a,s){a==="primary_category_id"&&n[a]!==s&&(n.subcategory_id=""),n[a]=s,delete w.value[a]}function Me(a){return F.value&&!["stock_quantity","available","vendor_remarks"].includes(a)}function at(a){const s=document.getElementById("product-field-"+N.value),{selectionStart:P,selectionEnd:H}=s,de=s.value.slice(P,H),pe={bold:"**",italic:"*"}[a],Oe=pe?pe+de+pe:de.split(`
`).map((T,ee)=>(a==="bullet_list"?"- ":ee+1+". ")+T).join(`
`);s.value.length-(H-P)+Oe.length>2e3||(n[N.value]=s.value.slice(0,P)+Oe+s.value.slice(H),je(()=>{s.focus(),s.setSelectionRange(P+(pe?.length??Oe.length),pe?P+pe.length+de.length:P+Oe.length)}))}function Se(a){return!["image/jpeg","image/png","image/webp"].includes(a.type)||a.size>2097152?($.value=o.media_invalid,null):{key:"local-"+ ++p,url:URL.createObjectURL(a),file:a}}function $e(a){if($.value="",!u.value)for(const s of a){if(S.value.length===8){$.value=o.media_limit;break}const P=Se(s);P&&S.value.push(P)}}function lt(a,s){$.value="";const P=Se(s);if(P){const H=S.value[a];for(const de of c.filter(pe=>pe.image_id===H.key))de.image_id=P.key;H.file&&URL.revokeObjectURL(H.url),S.value[a]=P}}function it(a){const[s]=S.value.splice(a,1);for(const P of c.filter(H=>H.image_id===s.key))P.image_id=null;s.file&&URL.revokeObjectURL(s.url)}function ot(a,s){if(a===s)return;const[P]=S.value.splice(a,1);S.value.splice(s,0,P)}function He(a){!a&&c.length&&(c.splice(0),Object.keys(O).forEach(s=>delete O[s])),x.value=a}function Xe(a,s){return e.vendor&&["sku","vendor_id","admin_notes","price"].includes(a)||Me(a)||a==="vendor_cost"&&!e.permissions.cost||a==="price"&&!e.permissions.price||["stock_quantity","available"].includes(a)&&!e.permissions.stock||x.value&&["vendor_sku","barcode","vendor_cost","price","stock_quantity","available"].includes(a)?!1:n[a]!==m(a)||!e.record.id||s&&U.value!=="approved"&&!F.value&&e.vendor}function st(a){if(!D.value)return;const s=a==="draft",P=!s&&!F.value,H={};if((s||P)&&x.value&&!c.some(T=>T.enabled)&&(H.variants=[o.enabled_variant_required]),(s||P)&&!e.vendor&&!e.record.vendor_id&&!n.vendor_id&&ne.value&&(H.vendor_id=[e.labels.fields.vendor_id+" · "+o.required]),s){const T=["name_en","name_ar",...Ye,"primary_category_id","unit_id","minimum_order"];!x.value&&(e.vendor||n.vendor_id)&&(T.push("vendor_sku"),e.permissions.cost&&T.push("vendor_cost"));for(const ee of T)String(n[ee]??"").trim()||(H[ee]=[e.labels.fields[ee]+" · "+o.required])}if(w.value=H,Object.keys(H).length)return;const de={};for(const T of y.filter(ee=>Xe(ee,P))){const ee=n[T];de[T]=ee===""?null:Va.includes(T)&&/^\d+$/.test(ee)?Number(ee):ee}const pe=[],Oe=new Map(S.value.map(T=>(T.file&&pe.push(T.file),[T.key,T.file?-pe.length:T.key])));if(f.value&&!u.value&&(de.gallery_ids=[...Oe.values()]),!be.value&&(K.value||!e.record.id&&c.length)&&(de.variants=c.map(T=>{const ee={id:T.id,options:T.options,enabled:T.enabled,image_id:Oe.get(T.image_id)??null};for(const fe of Ma)(fe!=="price"||!e.vendor)&&(ee[fe]=T[fe]===""?null:T[fe]);return ee})),e.permissions.stock&&_e.value){const T=new Set((e.record.variants??[]).map(fe=>fe.id)),ee=F.value?Object.keys(O).filter(fe=>T.has(fe)):Object.keys(O);de.variant_stock=Object.fromEntries(ee.map(fe=>[fe,O[fe]===""?null:O[fe]]))}!e.vendor&&ge.value&&(de.tags=C.value),e.vendor?de.submit=P:ne.value&&(de.draft=s),b("save",{payload:de,files:u.value?[]:pe,draft:s})}function nt(a){if(e.busy||R.value||me.value&&!window.confirm(e.labels.discard)){a.preventDefault();return}se.value=!0}function Ge(a){!me.value||e.saved||se.value||(a.preventDefault(),a.returnValue="")}function Te(a){const s=document.getElementById("product-section-"+a);s?.scrollIntoView({block:"start"}),s?.focus({preventScroll:!0})}function Qe(a){return a==="vendor_id"||a==="subcategory_id"&&!n.primary_category_id?null:a==="brand_id"?e.urls.createBrand:e.urls.createCategory}function rt(a){te.value=a,Object.assign(z,{en:"",ar:""}),I.value="",M.value.showModal()}async function ct(){if(!D.value||!z.en.trim())return;R.value=!0,I.value="";const a=te.value,s=gt[a];try{const{data:P}=await e.api(Qe(a),{method:"POST",body:{translations:{en:{name:z.en},ar:{name:z.ar}},active:!0,sort_order:0,...a==="subcategory_id"?{parent_id:n.primary_category_id}:{}}});L[s].push(P),Ne(a,P.id),M.value.close()}catch(P){I.value=Object.values(P.errors??{}).flat()[0]??e.labels.failed}finally{R.value=!1}}function dt(){le.value.showModal()}async function ut(a){if(!(!D.value||me.value)){R.value=!0,Y.value="";try{await e.api(`${e.urls.index}/${e.record.id}/control`,{method:"PATCH",body:a}),window.location.reload()}catch(s){Y.value=Object.values(s.errors??{}).flat()[0]??e.labels.failed}finally{R.value=!1}}}function pt(a){J.value=a,A.value="",Y.value="",ve.value.showModal()}async function vt(){if(!D.value||me.value)return;const a=e.record.requests.find(s=>s.status==="pending");if(a){R.value=!0,Y.value="";try{await e.api(e.urls.review,{method:"POST",body:{ids:[a.id],decision:J.value,reason:A.value}}),window.location.reload()}catch(s){Y.value=Object.values(s.errors??{}).flat()[0]??e.labels.failed}finally{R.value=!1}}}async function bt(){if(!(ue.value||!ie.value)){ue.value=!0,oe.value="";try{const a=await e.api(`${e.urls.index}/${e.record.id}/activity?page=${ie.value}`);X.value=[...X.value??[],...a.data],ie.value=a.current_page<a.last_page?a.current_page+1:0}catch{oe.value=o.activity_failed}finally{ue.value=!1}}}function mt(a,s){return s==null||s===""?"—":a==="price"||a==="vendor_cost"?ae(s):a==="tags"?s.map(P=>"#"+P).join("  "):Array.isArray(s)||typeof s=="object"?JSON.stringify(s,null,2):e.labels.statuses[s]??String(s)}return Ie(k,async a=>{const s=Object.keys(a)[0];if(!s)return;Ye.includes(s)&&(V.value=s.endsWith("_ar")?"ar":"en",W.value=!1),await je();const P=document.getElementById("product-field-"+s);P?(P.closest("details")?.setAttribute("open",""),P.focus({preventScroll:!0}),P.scrollIntoView({block:"center"})):/^variant/.test(s)?Te("variants"):/^(gallery|uploads)/.test(s)?Te("media"):document.getElementById("product-editor-error")?.scrollIntoView({block:"center"})}),tt(()=>window.addEventListener("beforeunload",Ge)),Ke(()=>{window.removeEventListener("beforeunload",Ge);for(const a of S.value.filter(s=>s.file))URL.revokeObjectURL(a.url)}),{copy:o,values:n,tags:C,validation:k,organization:he,choices:Pe,fallback:Ve,updateLookup:Ne,locked:Me,language:V,descriptionField:N,showFormatted:W,formattedDescription:Pt,formatText:at,media:S,mediaLock:u,imageError:$,add:$e,replace:lt,remove:it,move:ot,variants:c,stock:O,variantType:x,variantLock:be,canEditVariants:G,setType:He,status:U,isDraft:ne,restricted:F,ready:D,dirty:me,save:st,dismiss:nt,groups:we,completeness:Ee,preview:i,previewDialog:le,showPreview:dt,formatMoney:ae,priceCents:re,grossProfit:Ce,dimensions:ze,notes:Ct,goTo:Te,decisionDialog:ve,decision:J,reason:A,openDecision:pt,review:vt,changeStatus:ut,entryDialog:M,entryField:te,entryNames:z,entryError:I,entryUrl:Qe,openEntry:rt,createEntry:ct,actionBusy:R,actionError:Y,audit:X,auditNext:ie,auditBusy:ue,auditError:oe,loadActivity:bt,date:ke,displayValue:mt,decisionLabels:{approved:o.approve,rejected:o.reject,changes_requested:o.request_changes}}},template:`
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
    `},Ia=["name_en","name_ar","description_en","description_ar","vendor_remarks"],Ta={components:{OrderIcon:Vt,EditableText:wa},props:["config","batch","initial","url","message","error","submitting","closable"],emits:["submit","replace","close"],setup(e,{emit:b}){const{config:o}=e,{editor:y,labels:m}=o,n=y.labels,S=m.import_ui,c=new Intl.NumberFormat(document.documentElement.lang||"en"),O=i=>c.format(i??0),_=(i,d)=>i.replace(/:([a-z]+)/g,(q,Z)=>d[Z]??q),j=(i,d)=>{const q=i.split("|");return q[d===1?0:q.length-1].replace(/^(\{\d+\}|\[[^\]]*\])\s*/,"").replace(":count",O(d))},x=i=>[401,419].includes(i?.status)?n.session_expired:Object.values(i?.errors||{}).flat()[0]??m.failed,E=[...y.fields,...e.initial.some(i=>i.input.available!==void 0)?["available"]:[]],C=E.filter(i=>e.initial.some(d=>d.errors[i])),h=[...C,...E.filter(i=>!C.includes(i))],$=i=>Object.fromEntries(h.map(d=>[d,String(i[d]??"")])),p=l(e.initial.filter(i=>i.status!=="applied").map(i=>({id:i.id,line:i.number,status:i.status,errors:{...i.errors},values:$(i.input),saved:$(i.input),checking:!1}))),w=i=>i.status==="invalid",V=v(()=>p.value.filter(w).length),N=v(()=>p.value.length-V.value),W=v(()=>p.value.reduce((i,d)=>i+Object.keys(d.errors).length,0)),le=i=>h.filter(d=>i.errors[d]),ve=i=>Object.keys(i.errors).filter(d=>!h.includes(d)).flatMap(d=>i.errors[d]),M=l(""),te=l(""),z=l(V.value?"invalid":"all"),L=l(1),I=l(25),J=l(new Set),A=v(()=>{const i=te.value.trim().toLowerCase();return p.value.filter(d=>J.value.has(d.id)?!0:z.value==="valid"&&w(d)||z.value==="invalid"&&!w(d)?!1:!i||String(d.line).includes(i)||h.some(q=>ue(d,q).toLowerCase().includes(i)))}),R=v(()=>Math.max(1,Math.ceil(A.value.length/I.value))),Y=v(()=>A.value.slice((L.value-1)*I.value,L.value*I.value));Ie([te,z,I],()=>{L.value=1,J.value=new Set}),Ie(R,i=>{L.value>i&&(L.value=i)});const X={primary_category_id:y.categories,brand_id:y.brands,unit_id:y.units,subcategory_id:y.subcategories,available:[{id:"1",name:m.yes},{id:"0",name:m.no}]};function ie(i,d){const q=d==="subcategory_id"?X[d].filter(ae=>ae.parent===i.values.primary_category_id):X[d],Z=i.values[d];return Z!==""&&!q.some(ae=>ae.id===Z)?[{id:Z,name:_(S.unknown,{id:Z})},...q]:q}const ue=(i,d)=>X[d]?.find(q=>q.id===i.values[d])?.name??i.values[d],oe=new Map,se=new Map,G=l(0),U=i=>h.some(d=>i.values[d]!==i.saved[d]),ce=v(()=>G.value>0||p.value.some(i=>i.checking)),B=i=>p.value.some(d=>d.id===i.id);let F=!1;function ne(i){clearTimeout(oe.get(i)),oe.delete(i),G.value=oe.size}function he(i,d=350){J.value.has(i.id)||(J.value=new Set([...J.value,i.id])),ne(i.id),oe.set(i.id,setTimeout(()=>u(i),d)),G.value=oe.size}function be(i){(i??[]).forEach(d=>{const q=p.value.find(Z=>Z.id===d.id);q&&Object.assign(q,{status:d.status,errors:{...d.errors}})})}function u(i,d=!1){if(ne(i.id),se.has(i.id))return se.get(i.id);if(F||!B(i)||!d&&!U(i))return Promise.resolve();const q={...i.values};i.checking=!0;const Z=We(`${e.url}/rows/${i.id}`,{method:"POST",body:{input:q},csrfToken:o.csrf}).then(ae=>{M.value="",Object.assign(i,{saved:q,status:ae.row.status,errors:{...ae.row.errors}}),be(ae.rechecked)}).catch(ae=>{M.value=x(ae)}).finally(()=>{i.checking=!1,se.delete(i.id),!F&&!M.value&&B(i)&&U(i)&&!oe.has(i.id)&&he(i)});return se.set(i.id,Z),Z}Ke(()=>{F=!0,oe.forEach(clearTimeout)});const D=l(!1),k=v(()=>e.submitting||D.value),f=l([]),K=v(()=>A.value.length>0&&A.value.every(i=>f.value.includes(i.id))),_e=v(()=>A.value.some(i=>f.value.includes(i.id)));function ge(i,d){f.value=d?[...f.value,i]:f.value.filter(q=>q!==i)}function me(i){const d=A.value.map(q=>q.id);f.value=i?[...new Set([...f.value,...d])]:f.value.filter(q=>!d.includes(q))}async function re(i){if(!(k.value||!i.length)){D.value=!0,M.value="";try{i.forEach(ne),await Promise.all(i.map(q=>se.get(q)));const d=await We(`${e.url}/remove-rows`,{method:"POST",body:{ids:i},csrfToken:o.csrf});p.value=p.value.filter(q=>!i.includes(q.id)),f.value=f.value.filter(q=>!i.includes(q)),be(d.rechecked),p.value.length||b("replace")}catch(d){M.value=x(d)}finally{D.value=!1}}}function ye(i,d){const q=document.querySelector(`[data-cell="${i}:${d}"]`);q&&(q.scrollIntoView({block:"nearest",inline:"center"}),q.focus({preventScroll:!0}))}function Ce(i,d){const q=Y.value[i+1];q&&ye(q.id,d)}function we(){const i=A.value.findIndex(w);if(i<0){te.value="",z.value="invalid",V.value&&je(we);return}L.value=Math.floor(i/I.value)+1;const d=A.value[i];je(()=>ye(d.id,le(d)[0]??h[0]))}async function Ee(){if(k.value)return;const i=p.value.filter(d=>d.checking||U(d));for(const d of i)if(await se.get(d.id),await u(d),M.value)return;if(i.some(w)){M.value=S.still_errors;return}b("submit")}return{labels:m,grid:n,ui:S,number:O,fill:_,choice:j,columns:h,wide:Ia,lists:X,rows:p,invalid:w,invalidRows:V,validRows:N,errorCells:W,issueColumns:le,otherIssues:ve,notice:M,search:te,filter:z,page:L,perPage:I,visible:A,lastPage:R,pageRows:Y,options:ie,touch:he,check:u,pending:ce,locked:k,selected:f,allVisibleSelected:K,someVisibleSelected:_e,toggleRow:ge,toggleAll:me,remove:re,focusCell:ye,moveDown:Ce,nextError:we,submit:Ee}},template:`
      <div class="boi-body">
        <div class="boi-customer-bar"><OrderIcon name="document"/><strong><bdi>{{ batch.filename }}</bdi></strong><span v-if="batch.target_vendor_name">{{ labels.fields.vendor_id }}: <bdi>{{ batch.target_vendor_name }}</bdi></span>
          <span class="pim-links"><template v-if="config.download"><a :href="url+'/original'">{{ labels.original_file }}</a><a v-if="invalidRows" :href="url+'/errors'">{{ labels.error_report }}</a></template></span>
          <button type="button" class="ow-btn" :disabled="locked" @click="$emit('replace')"><OrderIcon name="refresh"/> {{ grid.replace_file }}</button></div>

        <div class="boi-metrics">
          <div class="boi-metric boi-metric-valid"><span class="boi-metric-icon"><OrderIcon name="check"/></span><div><strong>{{ number(validRows) }}</strong><span>{{ grid.valid_rows }}</span></div></div>
          <div :class="['boi-metric', errorCells ? 'boi-metric-error' : 'boi-metric-clear']"><span class="boi-metric-icon"><OrderIcon name="reject"/></span><div><strong>{{ number(errorCells) }}</strong><span>{{ grid.error_cells }}</span></div></div>
          <div class="boi-metric"><span class="boi-metric-icon"><OrderIcon name="box"/></span><div><strong>{{ number(rows.length) }}</strong><span>{{ grid.total_rows }}</span></div></div>
        </div>

        <div class="boi-toolbar">
          <div class="ow-search boi-grid-search"><OrderIcon name="search"/><EditableText v-model="search" :placeholder="grid.search" :label="grid.search" role="searchbox"/></div>
          <div class="boi-segment" role="group">
            <button v-for="key in ['all','valid','invalid']" :key="key" type="button" :aria-pressed="filter===key" @click="filter=key">
              {{ grid['filter_'+key] }}<span class="boi-count">{{ number(key==='all' ? rows.length : key==='valid' ? validRows : invalidRows) }}</span></button>
          </div>
          <span v-if="pending" class="boi-checking" role="status"><span class="boi-spinner"></span>{{ grid.validating }}</span>
        </div>
        <div v-if="notice || error || message" class="boi-alert" role="alert">{{ notice || error || message }}</div>
        <div v-if="selected.length" class="boi-bulk" role="region" :aria-label="grid.delete_selected">
          <strong>{{ fill(grid.selected, { count: number(selected.length) }) }}</strong>
          <button type="button" class="ow-btn ow-danger" :disabled="locked" @click="remove([...selected])"><OrderIcon name="close"/> {{ grid.delete_selected }}</button>
          <button type="button" class="ow-btn" @click="selected = []">{{ grid.clear_selection }}</button>
        </div>

        <div class="boi-grid-wrap" role="region" :aria-label="ui.step_review" tabindex="0">
          <table class="boi-grid">
            <thead><tr>
              <th class="boi-sticky boi-check"><input type="checkbox" :checked="allVisibleSelected" :indeterminate.prop="!allVisibleSelected && someVisibleSelected"
                :aria-label="grid.select_all" :title="grid.select_all" :disabled="locked || !visible.length" @change="toggleAll($event.target.checked)"></th>
              <th class="boi-sticky boi-sticky-row">{{ grid.row }}</th><th>{{ grid.status }}</th><th>{{ grid.issues }}</th>
              <th v-for="column in columns" :key="column">{{ labels.fields[column] ?? column }}</th>
              <th><span class="boi-sr">{{ grid.remove_row }}</span></th>
            </tr></thead>
            <tbody>
              <tr v-for="(row, position) in pageRows" :key="row.id" :class="{ 'boi-row-invalid': invalid(row), 'boi-row-selected': selected.includes(row.id) }">
                <td class="boi-sticky boi-check"><input type="checkbox" :checked="selected.includes(row.id)" :aria-label="fill(grid.select_row, { row: row.line })" :disabled="locked" @change="toggleRow(row.id, $event.target.checked)"></td>
                <th class="boi-sticky boi-sticky-row" scope="row">{{ number(row.line) }}</th>
                <td><span :class="['boi-status', invalid(row) ? 'boi-status-error' : 'boi-status-valid']">{{ invalid(row) ? grid.invalid : grid.valid }}</span></td>
                <td class="boi-issues"><div class="boi-issue-list">
                  <button v-for="column in issueColumns(row).slice(0, 3)" :key="column" type="button" class="boi-issue" :title="row.errors[column].join(' · ')" @click="focusCell(row.id, column)">{{ labels.fields[column] ?? column }}</button>
                  <button v-if="issueColumns(row).length > 3" type="button" class="boi-issue boi-issue-more" @click="focusCell(row.id, issueColumns(row)[3])">+{{ number(issueColumns(row).length - 3) }}</button>
                  <template v-if="otherIssues(row).length"><small class="pim-error">{{ otherIssues(row).join(' · ') }}</small><button type="button" class="boi-issue" :disabled="locked" @click="check(row, true)">{{ ui.check_again }}</button></template>
                  <span v-if="!invalid(row)" class="boi-dash">—</span>
                </div></td>
                <td v-for="column in columns" :key="column" :class="['boi-cell', { 'boi-cell-invalid': row.errors[column], 'boi-cell-wide': wide.includes(column) }]">
                  <select v-if="lists[column]" v-model="row.values[column]" :data-cell="row.id+':'+column" :disabled="locked" :aria-label="grid.row+' '+row.line+' · '+(labels.fields[column] ?? column)" :aria-invalid="!!row.errors[column]" @change="touch(row, 0)">
                    <option value="">{{ ui.none }}</option><option v-for="option in options(row, column)" :key="option.id" :value="option.id">{{ option.name }}</option></select>
                  <EditableText v-else v-model="row.values[column]" :cell="row.id+':'+column" :label="grid.row+' '+row.line+' · '+(labels.fields[column] ?? column)" :invalid="!!row.errors[column]" :disabled="locked" @input="touch(row)" @enter="moveDown(position, column)"/>
                  <small v-if="row.errors[column]">{{ row.errors[column].join(' · ') }}</small>
                </td>
                <td><button type="button" class="boi-row-remove" :aria-label="grid.remove_row" :title="grid.remove_row" :disabled="locked" @click="remove([row.id])"><OrderIcon name="close"/></button></td>
              </tr>
            </tbody>
          </table>
          <p v-if="!visible.length" class="boi-empty">{{ grid.no_matches }}</p>
        </div>

        <div class="boi-pagination">
          <p>{{ fill(grid.results, { first: number(visible.length ? (page-1)*perPage+1 : 0), last: number(Math.min(page*perPage, visible.length)), total: number(visible.length) }) }}</p>
          <div class="ow-tools">
            <select v-model.number="perPage" :aria-label="grid.per_page"><option v-for="size in [25,50,100]" :key="size" :value="size">{{ number(size) }} {{ grid.per_page }}</option></select>
            <button type="button" class="ow-btn" :aria-label="grid.previous" :disabled="page<=1" @click="page--">‹</button>
            <button v-for="target in lastPage" :key="target" type="button" :class="['ow-btn',{'ow-primary':target===page}]" :aria-current="target===page?'page':undefined" @click="page=target">{{ number(target) }}</button>
            <button type="button" class="ow-btn" :aria-label="grid.next" :disabled="page>=lastPage" @click="page++">›</button>
          </div>
        </div>
      </div>
      <footer class="boi-foot">
        <div class="boi-foot-status" role="status">
          <template v-if="pending"><span class="boi-spinner"></span>{{ grid.validating }}</template>
          <template v-else-if="errorCells"><span class="boi-dot boi-dot-error"></span><strong>{{ choice(grid.cells_to_fix, errorCells) }}</strong>
            <button type="button" class="ow-btn boi-next-error" @click="nextError">{{ grid.next_error }}</button><span v-if="validRows" class="pim-skip">{{ ui.skip_note }}</span></template>
          <template v-else><span class="boi-dot boi-dot-ok"></span><strong>{{ fill(ui.all_valid, { count: number(rows.length) }) }}</strong></template>
        </div>
        <button v-if="closable" type="button" class="ow-btn" :disabled="submitting" @click="$emit('close')">{{ labels.cancel }}</button>
        <button type="button" class="ow-btn ow-primary" :disabled="locked || pending || !validRows" @click="submit"><OrderIcon name="check"/> {{ submitting ? ui.importing : fill(ui.add, { count: number(validRows) }) }}</button>
      </footer>
    `},Ba=["uploaded","validating","queued","processing"],Mt={components:{ImportReview:Ta,OrderIcon:Vt},props:{config:{type:Object,required:!0},closable:Boolean},emits:["imported","close","busy"],setup({config:e},{emit:b}){const{labels:o,urls:y,mode:m}=e,n=l(m==="bulk"?"light":"new"),S=l(null),c=m==="new"&&Array.isArray(e.vendors),O=l(""),_=l(null),j=l(null),x=l(null),E=l("partial"),C=l(!1),h=l("");let $,p=0;const w=(u,D={})=>We(u,{...D,csrfToken:e.csrf}),V=v(()=>Je(y.template,{kind:n.value}).toString()),N=v(()=>_.value&&_.value.failed===0&&_.value.total<=e.atomicLimit),W=v(()=>Ba.includes(_.value?.status)),le=v(()=>_.value?.kind==="new"),ve=v(()=>x.value?.data.some(u=>u.input.vendor_cost!==void 0)),M=v(()=>{const u=_.value,D=le.value&&!u.processing_error&&o.import_message[u.status];if(!D)return"";const k={ready:u.total-u.failed-u.skipped-u.successful,total:u.total,added:u.successful,failed:u.failed};return D.replace(/:(ready|total|added|failed)/g,(f,K)=>k[K])}),te=u=>(document.documentElement.lang==="ar"?u.input.name_ar||u.input.name_en:u.input.name_en||u.input.name_ar)||"—",z=u=>u===void 0||Number.isNaN(Number(u))?u??"—":Number(u).toFixed(2),L=u=>Object.values(u.errors||{}).flat()[0]||o.failed,I=o.import_ui,J=(u,D)=>u.replace(/:([a-z]+)/g,(k,f)=>D[f]??k),A=o[m==="new"?"import_new":m==="bulk"?"import_bulk":"import_history"],R=[...m==="bulk"?[I.step_type]:c?[I.step_vendor]:[],I.step_upload,I.step_review],Y=v(()=>_.value?R.length:c&&!O.value?1:R.length-1),X=v(()=>{const u=c&&!O.value;return u&&!S.value?I.need_both:u?I.need_vendor:S.value?I.ready_check:I.need_file}),ie=v(()=>_.value?_.value.total-_.value.failed-_.value.skipped-_.value.successful:0),ue=v(()=>m!=="history"&&le.value&&!!e.editor&&!!x.value?.data.length&&["ready","validation_failed","partial","failed"].includes(_.value.status)),oe=v(()=>["partial","failed"].includes(_.value?.status)?M.value:"");Ie(ue,u=>b("busy",u));const se=l(!1),G=u=>u<1048576?`${Math.max(1,Math.round(u/1024))} KB`:`${(u/1048576).toFixed(1)} MB`;function U(u){se.value=!1,h.value="";const D=u.target.files?.[0]??u.dataTransfer?.files?.[0]??null;D&&(/\.xlsx$/i.test(D.name)?D.size>e.limits.mb*1048576?h.value=J(I.too_large,e.limits):S.value=D:h.value=I.not_excel)}async function ce(u=1){try{j.value=await w(Je(y.index,{page:u}))}catch(D){h.value=L(D)}}async function B(u,D=1){clearTimeout($);const k=++p;try{const f=await w(Je(`${y.index}/${u}`,m==="new"?{all:1}:{page:D}));if(k!==p)return;const K=_.value?.id===f.batch.id&&!_.value.finished_at&&f.batch.finished_at;_.value=f.batch,x.value=f.rows,W.value?$=setTimeout(()=>B(u,D),1800):K&&f.batch.successful&&b("imported")}catch(f){k===p&&(h.value=L(f))}}function F(){p++,clearTimeout($),_.value=null,x.value=null,S.value=null,h.value="",m==="history"&&ce()}async function ne(){if(!S.value||C.value||c&&!O.value)return;C.value=!0,h.value="";const u=new FormData;u.append("kind",n.value),u.append("file",S.value),c&&u.append("vendor_id",O.value);try{const D=await w(y.store,{method:"POST",body:u});await B(D.id)}catch(D){h.value=L(D)}finally{C.value=!1}}async function he(){if(!C.value){C.value=!0,h.value="";try{await w(`${y.index}/${_.value.id}/confirm`,{method:"POST",body:{mode:E.value}}),await B(_.value.id)}catch(u){h.value=L(u)}finally{C.value=!1}}}function be(u,D){return D==null||D===""?"—":["vendor_cost","price"].includes(u)?(Number(D)/100).toFixed(2):typeof D=="boolean"?D?o.yes:o.no:D}return tt(()=>{m==="history"&&ce()}),Ke(()=>{p++,clearTimeout($)}),{labels:o,urls:y,config:e,mode:m,kind:n,needsVendor:c,vendorId:O,file:S,batch:_,history:j,rows:x,execution:E,busy:C,error:h,templateUrl:V,review:ue,reviewMessage:oe,ui:I,fill:J,title:A,steps:R,step:Y,hint:X,ready:ie,dragging:se,size:G,isNew:le,showCost:ve,message:M,productName:te,amount:z,atomicAvailable:N,isRunning:W,attach:U,loadHistory:ce,show:B,clearBatch:F,upload:ne,confirm:he,value:be}},template:`
      <div :class="['ow', 'boi', 'pim', { 'boi-wide': review }]">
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

        <ImportReview v-else-if="review" :key="batch.id" :config="config" :batch="batch" :initial="rows.data" :url="urls.index+'/'+batch.id" :message="reviewMessage" :error="error" :submitting="busy" :closable="closable"
          @submit="confirm" @replace="clearBatch" @close="$emit('close')"/>

        <template v-else>
          <div class="boi-body">
            <div class="boi-customer-bar"><OrderIcon name="document"/><strong><bdi>{{ batch.filename }}</bdi></strong><span v-if="batch.target_vendor_name">{{ labels.fields.vendor_id }}: <bdi>{{ batch.target_vendor_name }}</bdi></span>
              <span class="pim-links" v-if="config.download"><a :href="urls.index+'/'+batch.id+'/original'">{{ labels.original_file }}</a><a v-if="batch.failed" :href="urls.index+'/'+batch.id+'/errors'">{{ labels.error_report }}</a></span></div>
            <div v-if="isRunning" class="boi-card pim-wait" role="status"><span class="boi-spinner"></span>{{ ['queued','processing'].includes(batch.status) ? ui.importing : ui.checking }}</div>
            <template v-else>
              <div v-if="error || batch.processing_error" class="boi-alert" role="alert">{{ error || batch.processing_error }}</div>
              <p v-if="message" :class="batch.failed && batch.status !== 'ready' ? 'boi-alert' : 'pim-success'" role="status">{{ message }}</p>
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
    `},Fa={props:["product","column","copy","labels","image","money","quantity","date","lowStock"],emits:["preview"],template:`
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
    `},jt=["product","identifiers","category","vendor","price","stock","status","updated"],La=["brand","unit","cost","type"],Nt={product:"name",price:"price",stock:"stock",status:"approval_status",updated:"updated_at"},Aa=["basic","pricing","inventory","vendor","features","date_status","quality"],Ze={vendor_ids:"vendors",category_ids:"categories",subcategory_ids:"subcategories",brand_ids:"brands",unit_ids:"units"},$t={view:"table",columns:jt,density:"compact",gridDensity:"comfortable",perPage:25,sort:"id",direction:"desc",summaries:!0},qe=e=>JSON.parse(JSON.stringify(e)),_t=e=>Array.isArray(e)?e.length>0:e!==null&&e!==""&&e!==void 0;function yt(e,b){const o=new URL(e,window.location.origin);for(const[y,m]of Object.entries(b))_t(m)&&(Array.isArray(m)?m.forEach(n=>o.searchParams.append(y+"[]",n)):o.searchParams.set(y,m));return o}const Ra={components:{CatalogueImports:Mt,CatalogueMultiSelect:ka,CatalogueProductCell:Fa},props:["config"],setup({config:e}){const{labels:b,urls:o,permissions:y,locale:m,vendor:n,lowStock:S}=e,c=b.workspace,O=[...jt,...La].filter(t=>!(t==="cost"&&!y.see_cost)&&!(t==="vendor"&&n)),_=t=>{const r={...$t,...t};return r.columns=["product",...r.columns.filter(g=>O.includes(g)&&g!=="product")],r},j=t=>Object.fromEntries(Object.entries(t??{}).filter(([r,g])=>_t(g)&&!(!y.see_cost&&/^(cost|margin)_/.test(r))&&!(n&&/^vendor_ids?$/.test(r)))),x=l(_(e.preferences?.display)),E=l(e.preferences?.views??[]),C=l(e.preferences?.defaultView??null),h=n?new URLSearchParams(window.location.search).get("q"):null,$=h===null?E.value.find(t=>t.id===C.value):null,p=l(_($?.display??x.value)),w=l(qe(p.value)),V=v(()=>[...w.value.columns,...O.filter(t=>!w.value.columns.includes(t))]),N=l($?.id??null),W=j($?.filters),{q:le,...ve}=W,M=l(ve),te=l(qe(M.value)),z=l(h??le??""),L=l(""),I=l("basic"),J=l(null),A=l([]),R=l({}),Y=l(1),X=l(1),ie=l(0),ue=l(0),oe=l(0),se=l(!0),G=l(""),U=l(""),ce=l(!1),B=l([]),F=l(!1),ne=l([]),he=l(null),be=l([]),u=l(0),D=l(0),k=l(!1),f=l("new"),K=l(0),_e=l(!1),ge=t=>{_e.value&&t.preventDefault()},me=l(null),re=l(null),ye=l(null),Ce=l(null),we=l(null),Ee=l(null),i=l(null),d=l(null),q=l(null),Z=l(""),ae=l(null),ke=l(""),Pe=l(""),Ve=l("");let xe,Ne,Me,at=0;const Se=(t,r={})=>We(t,{csrfToken:e.csrf,...r}),$e=t=>Object.values(t.errors||{}).flat()[0]||b.failed,lt=new Intl.NumberFormat(m),it=new Intl.NumberFormat(m,{minimumFractionDigits:2,maximumFractionDigits:2}),ot=new Intl.DateTimeFormat(m,{dateStyle:"medium",timeStyle:"short"}),He=t=>lt.format(t??0),Xe=t=>_t(t)?it.format(Number(t)):"—",st=t=>t?ot.format(new Date(t)):"—",nt=t=>t.thumbnail_url??(t.gallery_ids?.[0]?`${o.index}/${t.id}/images/${t.gallery_ids[0]}`:t.legacy_image),Ge=t=>o.edit.replace("__ID__",t.id),Te=t=>o.create+"?duplicate="+t.id,Qe=v(()=>p.value.columns.filter(t=>O.includes(t))),rt=["total","approved","pending","rejected","draft","out_of_stock","changes_requested","suspended","inactive"],ct=v(()=>rt.filter((t,r)=>r<6||R.value[t]||M.value.status===t)),dt=v(()=>M.value.stock_state==="out"?"out_of_stock":M.value.status||"total"),ut=t=>t==="total"?c.all_products:t==="out_of_stock"?c.out:b.statuses[t],pt=v(()=>["in","low","out"].map(t=>({id:t,name:c[t]}))),vt=v(()=>Object.keys(b.statuses).filter(t=>t!=="active").map(t=>({id:t,name:b.statuses[t]}))),bt=["id","name","price","stock","approval_status","updated_at"],mt=t=>({id:c.newest,name:c.product,price:c.price,stock:c.stock,approval_status:c.status,updated_at:c.updated})[t],a=v(()=>({...e.imports,mode:f.value})),s=v(()=>j({...M.value,q:z.value.trim()})),P=v(()=>A.value.length>0&&(F.value||A.value.every(t=>B.value.includes(t.id)))),H=v(()=>F.value?ie.value:B.value.length),de=v(()=>{const t=Math.max(1,Math.min(Y.value-2,X.value-4));return Array.from({length:Math.min(X.value,5)},(r,g)=>t+g)}),pe=v(()=>[...y.publish?["publish","unpublish"]:[],...y.suspend?["suspend","deactivate","reactivate"]:[]]),Oe=v(()=>[...["approved","rejected","changes_requested"].filter(t=>y[t]),...pe.value,...y.bulk_edit?[...y.price?["price"]:[],...y.stock?["stock"]:[],"category","brand"]:[]]),T=t=>({approved:c.approve,rejected:c.reject,changes_requested:c.request_changes,price:c.update_price,stock:c.update_stock,category:c.assign_category,brand:c.assign_brand})[t]??c[t],ee=v(()=>({price:"price",stock:"stock_quantity",category:"primary_category_id",brand:"brand_id"})[ke.value]),fe=v(()=>["rejected","changes_requested"].includes(ke.value)),wt=t=>({vendor_ids:J.value?.vendors,category_ids:J.value?.categories.filter(r=>!r.parent_id),subcategory_ids:J.value?.categories.filter(r=>r.parent_id&&(!te.value.category_ids?.length||te.value.category_ids.includes(r.parent_id))),brand_ids:J.value?.brands,unit_ids:J.value?.units})[t]??[];function kt(t){return{vendor_ids:c.vendor,category_ids:c.category,subcategory_ids:b.fields.subcategory_id,brand_ids:c.brand,unit_ids:c.unit,q:c.product_name,name:c.product_name,sku:b.fields.sku,vendor_sku:b.fields.vendor_sku,barcode:b.fields.barcode,stock_state:c.stock_state,available:c.availability,published:c.publication}[t]??c[t]??t}function Tt(t,r){return Ze[t]?r.map(g=>wt(t).find(Q=>Q.id===g)?.name??g).join(", "):t==="status"?b.statuses[r]:t==="published"?r==="1"?c.published:c.unpublished:t==="available"?r==="1"?c.available:c.unavailable:["type","stock_state","quality"].includes(t)?c[r]:r}const Bt=v(()=>Object.entries(s.value).map(([t,r])=>({field:t,label:kt(t),value:Tt(t,r)})));async function Be(){J.value||(Me??=Se(o.filterOptions).then(t=>{J.value=t}).catch(t=>{G.value=$e(t)}).finally(()=>{Me=null}),await Me)}function Fe(){B.value=[],F.value=!1}async function De(t=1){clearTimeout(xe),Ne?.abort();const r=new AbortController;Ne=r,se.value=!0,G.value="";try{const g=await Se(yt(o.index,{...s.value,page:t,per_page:p.value.perPage,sort:p.value.sort,direction:p.value.direction}),{signal:r.signal});if(r.signal.aborted)return;if(t>g.last_page)return De(g.last_page);A.value=g.data,R.value=g.counts,ie.value=g.total,Y.value=g.current_page,X.value=g.last_page,ue.value=g.from??0,oe.value=g.to??0}catch(g){r.signal.aborted||(G.value=$e(g))}finally{r.signal.aborted||(se.value=!1)}}function Le(t){M.value=j(t),te.value=qe(M.value),Fe(),De()}function Ft(t,r=t){if(L.value===t&&I.value===r){L.value="";return}L.value=t,I.value=r,te.value=qe(M.value),Be()}function Lt(){Le(te.value),L.value=""}function At(){z.value="",Le({})}function Rt(t){if(t==="q"){z.value="";return}const r={...M.value};delete r[t],Le(r)}function Ut(t){const r={...M.value};delete r.status,delete r.stock_state,t==="out_of_stock"?r.stock_state="out":t!=="total"&&(r.status=t),Le(r)}function zt(t){const r=Nt[t];r&&(p.value.direction=p.value.sort===r&&p.value.direction==="asc"?"desc":"asc",p.value.sort=r,De())}function Jt(t){p.value.perPage=Number(t),De()}function Wt(t){F.value&&Fe();const r=new Set(B.value);for(const g of A.value)t?r.add(g.id):r.delete(g.id);B.value=[...r]}function Kt(t,r){F.value&&(F.value=!1,B.value=A.value.map(g=>g.id)),B.value=r?[...new Set([...B.value,t])]:B.value.filter(g=>g!==t)}function Ht(){F.value=!0,B.value=[]}function Xt(t){ne.value=ne.value.includes(t)?ne.value.filter(r=>r!==t):[...ne.value,t]}function Gt(t){f.value=t,me.value.showModal()}function Qt(t){he.value=t,we.value.showModal()}async function Yt(t,r=1){if(!k.value){r===1&&(he.value=t,be.value=[],U.value="",Ee.value.showModal()),k.value=!0;try{const g=await Se(yt(`${o.index}/${t.id}/activity`,{page:r}));be.value=r===1?g.data:[...be.value,...g.data],u.value=g.current_page,D.value=g.last_page}catch(g){U.value=$e(g)}finally{k.value=!1}}}function Zt(t=""){ke.value=t,Pe.value="",Ve.value="",U.value="",i.value.open||i.value.showModal(),["category","brand"].includes(t)&&Be()}async function ea(){if(ce.value||!H.value)return;const t=ke.value==="delete"?100:50;if(H.value>t){U.value=c.bulk_limit.replace(":max",He(t));return}ce.value=!0,U.value="";try{const r=F.value?{matching:s.value}:{ids:B.value};ke.value==="delete"?await Se(o.bulkDelete,{method:"DELETE",body:r}):await Se(o.bulk,{method:"PATCH",body:{...r,action:ke.value,reason:Ve.value,...ee.value?{[ee.value]:Pe.value===""?null:Pe.value}:{}}}),i.value.close(),Fe(),document.dispatchEvent(new CustomEvent("success-toast",{detail:b.saved})),await De(Y.value)}catch(r){U.value=$e(r)}finally{ce.value=!1}}function ta(t=!1){return yt(o.export,t&&!F.value?{ids:B.value}:s.value)}function aa(){w.value=qe(p.value),U.value="",ye.value.showModal()}async function Ae(t,r,g){U.value="",ce.value=!0;try{return await Se(o.preferences,{method:"PUT",body:{display:t,views:r,defaultView:g}}),x.value=t,E.value=r,C.value=g,!0}catch(Q){return U.value=$e(Q),!1}finally{ce.value=!1}}function la(t,r){const g=w.value.columns;w.value.columns=r?[...g,t]:g.filter(Q=>Q!==t)}function ia(t,r){const g=[...w.value.columns],Q=g.indexOf(t),ft=Q+r;Q<1||ft<1||ft>=g.length||(g.splice(Q,1),g.splice(ft,0,t),w.value.columns=g)}async function oa(){const t=_(w.value);await Ae(t,E.value,C.value)&&(p.value=t,ye.value.close(),De())}function sa(){w.value=_($t)}function na(){Z.value="",ae.value=null,U.value="",Ce.value.showModal()}async function ra(){const t=Z.value.trim();if(!t)return;const r=ae.value??`view-${Date.now()}-${++at}`,g=ae.value?E.value.map(Q=>Q.id===r?{...Q,name:t}:Q):[...E.value,{id:r,name:t,filters:qe(s.value),display:qe(p.value)}];await Ae(x.value,g,C.value)&&(Z.value="",ae.value=null)}function ca(t){const{q:r,...g}=j(t.filters);z.value=r??"",p.value=_(t.display),N.value=t.id,Le(g),Object.keys(g).some(Q=>Ze[Q])&&Be(),Ce.value.close()}function da(t){ae.value=t.id,Z.value=t.name}async function ua(t){const r=E.value.map(g=>g.id===t.id?{...g,filters:qe(s.value),display:qe(p.value)}:g);await Ae(x.value,r,C.value)}async function pa(t){window.confirm(c.delete_view+" · "+t.name+"?")&&await Ae(x.value,E.value.filter(r=>r.id!==t.id),C.value===t.id?null:C.value)&&N.value===t.id&&(N.value=null)}function va(t){return Ae(x.value,E.value,C.value===t.id?null:t.id)}function ba(t){q.value=t,d.value.showModal()}function ma(t){const r=q.value;d.value.close(),t(r)}function fa(t){const r=b.fields[t.field]??c[t.field]??t.field,g=Q=>Q===null?"—":["price","vendor_cost"].includes(t.field)?Xe(Number(Q)/100):typeof Q=="object"?JSON.stringify(Q):b.statuses[Q]??Q;return`${r} · ${g(t.old_value)} → ${g(t.new_value)}`}Ie(z,()=>{Fe(),clearTimeout(xe),Ne?.abort(),xe=setTimeout(()=>De(),250)},{flush:"sync"});function xt(t){const r=re.value;r?.open&&!r.contains(t.target)&&(r.open=!1)}function ga(){const t=re.value;t?.open&&(t.open=!1,t.querySelector("summary")?.focus())}return tt(()=>{document.addEventListener("pointerdown",xt,!0),De(),Object.keys(M.value).some(t=>Ze[t])&&Be()}),Ke(()=>{document.removeEventListener("pointerdown",xt,!0),clearTimeout(xe),Ne?.abort()}),{labels:b,urls:o,permissions:y,vendor:n,copy:c,lowStock:S,filters:M,filterDraft:te,criteria:s,query:z,panel:L,section:I,options:J,rows:A,counts:R,page:Y,last:X,first:ue,end:oe,total:ie,loading:se,error:G,dialogError:U,busy:ce,columns:Qe,display:p,displaySorts:bt,sortName:mt,sortColumns:Nt,tabs:ct,activeTab:dt,tabName:ut,stockStates:pt,statuses:vt,chips:Bt,sections:Aa,lookupFields:Ze,fieldName:kt,lookup:wt,number:He,money:Xe,date:st,image:nt,editUrl:Ge,duplicateUrl:Te,load:De,loadOptions:Be,openPanel:Ft,applyFilters:Lt,clearFilters:At,removeChip:Rt,activateTab:Ut,sortBy:zt,setPageSize:Jt,allMatching:F,allPage:P,selected:B,selectionCount:H,pageNumbers:de,clearSelection:Fe,togglePage:Wt,toggleProduct:Kt,selectMatching:Ht,expanded:ne,toggleVariants:Xt,importDialog:me,importMenu:re,closeImportMenuFromKeyboard:ga,importMode:f,importRun:K,importBusy:_e,guardImport:ge,activeImport:a,openImport:Gt,previewDialog:we,activityDialog:Ee,currentProduct:he,preview:Qt,activity:Yt,activityRows:be,activityPage:u,activityLast:D,activityLoading:k,formatAudit:fa,bulkDialog:i,bulkAction:ke,bulkValue:Pe,bulkReason:Ve,bulkActions:Oe,statusActions:pe,bulkField:ee,needsReason:fe,actionName:T,openBulk:Zt,commitBulk:ea,exportUrl:ta,settingsDialog:ye,preferencesDraft:w,preferenceOrder:V,openSettings:aa,setColumn:la,moveColumn:ia,savePreferences:oa,resetPreferences:sa,viewsDialog:Ce,savedViews:E,defaultView:C,activeView:N,viewName:Z,renameId:ae,openViews:na,saveView:ra,applyView:ca,beginRename:da,updateView:ua,deleteView:pa,setDefault:va,menuDialog:d,menuProduct:q,openMenu:ba,fromMenu:ma}},template:`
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

        <dialog ref="importDialog" class="pim-dialog" :aria-label="importMode==='new'?labels.import_new:importMode==='bulk'?labels.import_bulk:copy.import_history" @cancel="guardImport" @close="importRun++; importBusy=false">
            <CatalogueImports :key="importMode+importRun" :config="activeImport" closable @busy="value => importBusy = value" @close="importDialog.close()" @imported="load(page)" />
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
    `},Ua={components:{FilterDrawer:ha,ProductEditor:ja,CatalogueWorkspace:Ra},props:{config:{type:Object,required:!0}},setup({config:e}){const{labels:b,urls:o,permissions:y,mode:m,vendor:n}=e,S=["approvals","changes"].includes(m),c=()=>({status:""}),O=l(c()),_=l(c()),j=l(""),x=l([]),E=l({}),C=l(1),h=l(1),$=l(e.editor),p=l(null),w=l({}),V=l(""),N=l(!1),W=l(!1),le=l(null),ve=l(!1),M=l([]),te=l(null),z=l(""),L=l(""),I=l(null),J=l(1),A=l(1);let R,Y;const X=(k,f={})=>We(k,{csrfToken:e.csrf,...f}),ie=k=>Object.values(k.errors||{}).flat()[0]||(k.status||k.endpoint?`${b.failed} (${k.status||"network"}${k.endpoint?` · ${k.endpoint}`:""})`:b.failed),ue=()=>document.dispatchEvent(new CustomEvent("success-toast",{detail:b.saved})),oe=v(()=>Object.values(O.value).filter(k=>k!=="").length),se=["total","approved","draft","pending","changes_requested","rejected","suspended","out_of_stock"];async function G(k=1){if(e.editor!==null||!S)return;clearTimeout(R),Y?.abort();const f=new AbortController;Y=f,ve.value=!0,V.value="";try{const K=await X(Je(o.list,{q:j.value.trim(),page:k,...O.value}),{signal:f.signal});if(f.signal.aborted)return;if(k>K.last_page){await G(K.last_page);return}x.value=K.data,E.value=K.counts,C.value=K.current_page,h.value=K.last_page,M.value=[]}catch(K){f.signal.aborted||(V.value=ie(K))}finally{f.signal.aborted||(ve.value=!1)}}async function U(){if(!p.value)try{p.value=await X(o.options),V.value="",w.value.options&&(w.value={})}catch(k){V.value=ie(k),$.value&&(w.value={options:[V.value]})}}function ce(){_.value={...O.value}}function B(){O.value={..._.value},G()}function F(){_.value=c(),B()}async function ne({payload:k,files:f,draft:K}){if(W.value)return;W.value=!0,w.value={};const _e=$.value.id;try{const ge=_e?`${o.index}/${_e}`:o.index;let me;if(f.length){const re=new FormData;_e&&re.append("_method","PUT"),re.append("editor_payload",JSON.stringify(k)),f.forEach(ye=>re.append("uploads[]",ye)),le.value=0,me=await ya(ge,re,e.csrf,ye=>{le.value=ye})}else me=await X(ge,{method:_e?"PUT":"POST",body:k});if(N.value=!0,ue(),e.editor!==null){await je(),window.location.assign(K?o.edit.replace("__ID__",me.id):o.list);return}await G(C.value)}catch(ge){w.value=Object.keys(ge.errors||{}).length?ge.errors:{product:[ie(ge)]}}finally{le.value=null,W.value=!1}}async function he(){if(!W.value){W.value=!0;try{await X(o.review,{method:"POST",body:{ids:M.value,decision:z.value,reason:L.value}}),z.value="",L.value="",te.value=null,ue(),await G(C.value)}catch(k){V.value=ie(k)}finally{W.value=!1}}}function be(k,f=k.gallery_ids?.[0]){return f?k.gallery_urls?.[f]??`${o.index}/${k.id}/images/${f}`:k.legacy_image}function u(k,f){return f==null||f===""?"—":["price","vendor_cost"].includes(k)?(Number(f)/100).toFixed(2):k==="tags"?f.map(K=>"#"+K).join("  "):typeof f=="boolean"?f?b.yes:b.no:typeof f=="object"?JSON.stringify(f):f}async function D(k=1){try{const f=await X(Je(o.notifications,{page:k}));I.value=f.data,J.value=f.current_page,A.value=f.last_page}catch(f){V.value=ie(f)}}return tt(()=>e.editor!==null?U():S&&G()),Ke(()=>{clearTimeout(R),Y?.abort()}),Ie(j,()=>{clearTimeout(R),Y?.abort(),R=setTimeout(()=>G(),250)}),{config:e,labels:b,urls:o,permissions:y,mode:m,vendor:n,api:X,reviewMode:S,query:j,rows:x,filters:O,draft:_,uploadProgress:le,loadOptions:U,counts:E,summaryFields:se,page:C,last:h,loading:ve,editor:$,options:p,errors:w,error:V,busy:W,saved:N,selected:M,expanded:te,decision:z,reason:L,messages:I,messagePage:J,messageLast:A,activeFilters:oe,load:G,openFilters:ce,applyFilters:B,resetFilters:F,save:ne,review:he,imageUrl:be,compareValue:u,loadMessages:D}},template:`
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
    `},ht=document.getElementById("product-catalogue"),et=document.getElementById("product-catalogue-config");function It(e,b,o){const y=m=>{console.error("Product catalogue failed to render.",m);const n=document.createElement("p");n.className="panel-body text-danger",n.setAttribute("role","alert"),n.textContent=o.labels?.failed||"The catalogue could not be loaded.",e.replaceChildren(n)};try{const m=_a(b,{config:o});m.config.errorHandler=y,m.mount(e)}catch(m){y(m)}}if(ht&&et)try{It(ht,Ua,JSON.parse(et.textContent))}catch(e){console.error("Product catalogue configuration is invalid.",e),ht.replaceChildren(Object.assign(document.createElement("p"),{className:"panel-body text-danger",textContent:"The catalogue could not be loaded."}))}const Et=document.getElementById("product-catalogue-import");Et&&et&&It(Et,Mt,JSON.parse(et.textContent));
