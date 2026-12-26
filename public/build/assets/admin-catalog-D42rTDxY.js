import"./vue.esm-bundler-CeAhnq55.js";import{r as R,c as ne,a as U}from"./api-CVzQe9es.js";import{d as he,o as K,r as a,w as le,c as I,b as ae,n as Z,a as De}from"./runtime-dom.esm-bundler-VbUu4wz_.js";const Me={props:["brandId","categoryId","unitId","labels","url","number","locale","riyalSymbol"],setup(l){const i=new Intl.NumberFormat(l.locale,{minimumFractionDigits:2,maximumFractionDigits:2}),s=b=>i.format(b),n=a([]),v=a(1),F=a(1),f=a(0),m=a(!0),q=a("");let h;async function _(b=1){h?.abort(),h=new AbortController;const{signal:g}=h;m.value=!0,q.value="";try{const p=await R(ne(l.url,{brand_id:l.brandId,category_id:l.categoryId,unit_id:l.unitId,related:1,page:b}),{signal:g});if(g.aborted)return;n.value=p.data,v.value=p.meta.current_page,F.value=p.meta.last_page,f.value=p.meta.total}catch(p){g.aborted||(q.value=U(p,l.labels))}finally{g.aborted||(m.value=!1)}}return he(()=>_()),K(()=>h?.abort()),{products:n,page:v,lastPage:F,total:f,loading:m,failure:q,load:_,price:s}},template:`
        <section class="panel catalog-brand-products" :aria-busy="loading">
            <header>
                <h2>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                        stroke-width="1.7" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 3 9 5v8l-9 5-9-5V8Zm-9 5 9 5 9-5m-9 5v8M7.5 5.5l9 5"></path>
                    </svg>
                    {{ labels.brand_related_products }}
                </h2>
                <span v-if="!loading && !failure" class="catalog-badge">{{ number(total) }}</span>
            </header>
            <p v-if="loading" class="catalog-brand-products-message" role="status">{{ labels.loading }}</p>
            <p v-else-if="failure" class="catalog-brand-products-message" role="alert">
                {{ failure }} <button class="text-link catalog-link-button" type="button" @click="load(page)">{{ labels.retry }}</button>
            </p>
            <p v-else-if="!products.length" class="catalog-brand-products-message">{{ unitId ? labels.unit_no_products : (categoryId ? labels.category_no_products : labels.brand_no_products) }}</p>
            <ul v-else>
                <li v-for="product in products" :key="product.id" class="catalog-brand-product-tile">
                    <a class="catalog-brand-product-link" :href="url + '/' + product.id" :aria-label="product.name">
                        <div class="catalog-brand-product-visual">
                            <img v-if="product.thumbnail_url" :src="product.thumbnail_url" alt="" loading="lazy">
                            <span class="catalog-badge catalog-brand-product-status" :data-inactive="!product.active">
                                {{ product.active ? labels.active : labels.inactive }}
                            </span>
                        </div>
                        <div class="catalog-brand-product-content">
                            <div class="catalog-brand-product-title">
                                <h3><bdi>{{ product.name }}</bdi></h3>
                                <span class="catalog-brand-product-arrow" aria-hidden="true">↗</span>
                            </div>
                            <dl class="catalog-brand-product-facts">
                                <div>
                                    <dt>{{ labels.sku }}</dt><dd><bdi>{{ product.sku }}</bdi></dd>
                                </div>
                                <div class="catalog-brand-product-qty">
                                    <dt>{{ labels.stock }}</dt>
                                    <dd :data-stock-unknown="product.stock_quantity == null">
                                        {{ product.stock_quantity == null ? labels.unchosen : number(product.stock_quantity) }}
                                    </dd>
                                </div>
                                <div class="catalog-brand-product-price">
                                    <dt>{{ labels.brand_card_price }}</dt>
                                    <dd dir="ltr">
                                        <img :src="riyalSymbol" width="12" height="13" :alt="labels.saudi_riyal">
                                        <bdi>{{ price(product.price) }}</bdi>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </a>
                </li>
            </ul>
            <nav v-if="total > 0 && !failure" class="catalog-brand-products-pagination" :aria-label="labels.brand_related_products">
                <button type="button" class="btn btn-light" :aria-label="labels.previous" :disabled="loading || page === 1" @click="load(page - 1)">
                    <span aria-hidden="true" class="catalog-brand-products-chevron">‹</span>
                </button>
                <span>{{ labels.brand_product_page.replace(':page', number(page)).replace(':last', number(lastPage)) }}</span>
                <button type="button" class="btn btn-light" :aria-label="labels.next" :disabled="loading || page === lastPage" @click="load(page + 1)">
                    <span aria-hidden="true" class="catalog-brand-products-chevron">›</span>
                </button>
            </nav>
        </section>
    `},de={props:{id:{type:String,required:!0},label:{type:String,required:!0},placeholder:{type:String,required:!0},url:{type:String,required:!0},labels:{type:Object,required:!0},modelValue:{type:Array,required:!0},params:{type:Object,default:()=>({})},multiple:Boolean,disabled:Boolean,error:String},emits:["update:modelValue"],setup(l,{emit:i}){const s=a(!1),n=a(""),v=a([]),F=a(1),f=a(1),m=a(!1),q=a("");let h,_;function b(){clearTimeout(_),h?.abort()}K(b);async function g(c=1){b(),h=new AbortController;const{signal:u}=h;m.value=!0,q.value="",c===1&&(v.value=[]);try{const o=await R(ne(l.url,{...l.params,q:n.value,page:c}),{signal:u});if(u.aborted)return;v.value=c===1?o.data:[...v.value,...o.data],F.value=o.current_page,f.value=o.last_page}catch(o){u.aborted||(q.value=U(o,l.labels))}finally{u.aborted||(m.value=!1)}}le(n,()=>{s.value&&(b(),m.value=!0,v.value=[],_=setTimeout(()=>g(),250))});function p(){s.value=!s.value,s.value?g():b()}function w(){s.value&&(p(),document.getElementById(l.id)?.focus())}function S(c){return l.modelValue.some(({id:u})=>u===c.id)}function E(c){l.multiple?i("update:modelValue",S(c)?l.modelValue.filter(({id:u})=>u!==c.id):[...l.modelValue,c]):(i("update:modelValue",[c]),w())}return{open:s,query:n,options:v,page:F,lastPage:f,pending:m,failure:q,toggle:p,close:w,selected:S,pick:E,load:g}},template:`
        <div class="catalog-picker" @keydown.esc.stop="close">
            <label :id="id + '-label'" :for="id">{{ label }}</label>
            <div class="catalog-picker-control">
                <button class="catalog-picker-trigger" type="button" :id="id" :disabled="disabled"
                    :aria-expanded="open" :aria-controls="id + '-options'" :aria-invalid="!!error"
                    :aria-describedby="error ? id + '-error' : undefined" @click="toggle">
                    {{ !multiple && modelValue.length ? modelValue[0].name : placeholder }} <span aria-hidden="true">▾</span>
                </button>
                <button v-if="modelValue.length && !multiple" type="button" class="btn btn-light" :disabled="disabled"
                    @click="$emit('update:modelValue', [])">{{ labels.clear }}</button>
            </div>
            <div v-if="multiple && modelValue.length" class="catalog-selection">
                <button v-for="option in modelValue" :key="option.id" type="button" :disabled="disabled"
                    :aria-label="labels.remove + ' ' + option.name" @click="pick(option)">{{ option.name }} <span aria-hidden="true">×</span></button>
            </div>
            <div v-show="open" :id="id + '-options'" class="catalog-picker-options" role="group" :aria-labelledby="id + '-label'">
                <input v-model="query" type="search" :aria-label="labels.search_options" :placeholder="labels.search_options" @keydown.enter.prevent>
                <p v-if="pending" role="status">{{ labels.loading }}</p>
                <p v-else-if="failure" role="alert">{{ failure }} <button class="text-link catalog-link-button" type="button" @click="load()">{{ labels.retry }}</button></p>
                <p v-else-if="!options.length">{{ labels.empty_options }}</p>
                <ul v-if="options.length">
                    <li v-for="option in options" :key="option.id">
                        <button type="button" :aria-pressed="selected(option)" @click="pick(option)">{{ option.name }}</button>
                    </li>
                </ul>
                <button v-if="page < lastPage && !pending" class="btn btn-light" type="button" @click="load(page + 1)">{{ labels.more }}</button>
            </div>
            <small v-if="error" :id="id + '-error'" class="text-danger">{{ error }}</small>
        </div>
    `},ye={props:["labels","modelValue","existing","error","disabled","genericImage"],emits:["update:modelValue"],setup(l){const i=a("");return le(()=>l.modelValue,s=>{i.value&&URL.revokeObjectURL(i.value),i.value=s?URL.createObjectURL(s):""}),K(()=>{i.value&&URL.revokeObjectURL(i.value)}),{image:I(()=>i.value||l.existing)}},template:`
        <div class="catalog-brand-logo-field">
            <label class="catalog-brand-upload" :class="{ 'catalog-brand-upload-disabled': disabled }">
                <input class="catalog-brand-upload-input" type="file" accept="image/jpeg,image/png,image/webp"
                    :aria-label="genericImage ? (image ? labels.category_change_image : labels.category_upload_image) : (image ? labels.brand_change_logo : labels.brand_upload_logo)" :aria-invalid="!!error"
                    :aria-describedby="error ? 'catalog-logo-error' : undefined"
                    :disabled="disabled" @change="$emit('update:modelValue', $event.target.files[0] || null)">
                <img v-if="image" :src="image" alt="" class="catalog-brand-upload-image">
                <span v-else class="catalog-brand-upload-placeholder" aria-hidden="true">
                    <span class="catalog-brand-upload-plus">+</span>
                    {{ genericImage ? labels.category_upload_image : labels.brand_upload_logo }}
                </span>
            </label>
            <small v-if="error" id="catalog-logo-error" class="text-danger">{{ error }}</small>
            <slot></slot>
        </div>
    `},Ae={components:{CatalogBrandLogo:ye,CatalogPicker:de},props:["labels","url","record","kind","parentUrl","parentSeed"],emits:["saved","cancel"],setup({labels:l,url:i,record:s,kind:n,parentSeed:v},{emit:F}){const f=n==="categories",m=f?"category":n==="units"?"unit":"brand",q=s?.parentChoice||v,h=a(q?[q]:[]),_=a(""),b=a(s?.translations?.en?.name??""),g=a(s?.translations?.ar?.name??""),p=a(!1),w=a(""),S=a(null),E=a(!1),c=a(null),u=a(""),o=a(0);async function C(){E.value=!0,w.value="",u.value="",_.value="";const L=new FormData,P={...s?.translations,en:{...s?.translations?.en,name:b.value},ar:{...s?.translations?.ar,name:g.value}};for(const[x,V]of Object.entries(P))for(const[T,j]of Object.entries(V))L.set("translations["+x+"]["+T+"]",j??"");s&&L.set("_method","PUT"),f&&L.set("parent_id",h.value[0]?.id??""),s||L.set("active","1"),L.set("sort_order",s?.sort_order??0),p.value&&L.set("remove_image","1"),c.value&&L.set("image",c.value);try{await R(s?i+"/"+s.id:i,{method:"POST",body:L}),c.value=null,o.value++,b.value="",g.value="",F("saved"),s||S.value?.focus()}catch(x){u.value=x.errors?.image?.[0]||"",_.value=x.errors?.parent_id?.[0]||"",(!(u.value||_.value)||Object.keys(x.errors||{}).some(V=>!["image","parent_id"].includes(V)))&&(w.value=U(x,l))}finally{E.value=!1}}return{english:b,arabic:g,englishInput:S,error:w,saving:E,submit:C,logo:c,logoError:u,logoRevision:o,removeLogo:p,category:f,namePrefix:m,parent:h,parentError:_}},template:`
        <section class="panel catalog-brand-quick">
            <h2>{{ (record ? labels.update : labels.new)[kind] }}</h2>
            <form class="form-stack" @submit.prevent="submit">
                <catalog-brand-logo :key="logoRevision" :labels="labels" v-model="logo"
                    :generic-image="kind !== 'brands'" :existing="removeLogo ? null : record?.image_url" :error="logoError" :disabled="saving">
                    <label v-if="record?.image_url && !logo" class="checkbox-label">
                        <input type="checkbox" v-model="removeLogo" :disabled="saving"> {{ labels.remove_image }}
                    </label>
                </catalog-brand-logo>
                <label for="quick-brand-en">{{ labels[namePrefix + '_name_en'] }}
                    <input id="quick-brand-en" ref="englishInput" v-model="english" lang="en" dir="ltr" maxlength="200" required :readonly="saving">
                </label>
                <label for="quick-brand-ar">{{ labels[namePrefix + '_name_ar'] }}
                    <input id="quick-brand-ar" v-model="arabic" lang="ar" dir="rtl" maxlength="200" :readonly="saving">
                </label>
                <div v-if="category" class="catalog-quick-category-parent">
                    <catalog-picker id="quick-category-parent" :label="labels.parent_id" :placeholder="labels.no_parent"
                        :labels="labels" :url="parentUrl" :params="{ parent: 1, exclude: record?.id }"
                        v-model="parent" :error="parentError" :disabled="saving"></catalog-picker>
                    <a v-if="record && !saving" class="text-link catalog-category-settings-link"
                        :href="url + '/' + record.id + '/edit'">{{ labels.category_more_settings }}</a>
                </div>
                <p v-if="error" class="catalog-error" role="alert">{{ error }}</p>
                <div class="catalog-brand-quick-actions">
                    <button v-if="record" type="button" class="btn btn-light" :disabled="saving" @click="$emit('cancel')">{{ labels.cancel }}</button>
                    <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? labels.saving : (record ? labels.save : labels.new[kind]) }}</button>
                </div>
            </form>
        </section>
    `},ze={props:["records","labels","permissions","selection","working","number","first","pendingStatus","hierarchy","expanded","namePrefix"],emits:["update:selection","edit","remove","set-status","toggle","child"],computed:{items(){return this.hierarchy?this.records:this.records.map(l=>({record:l}))}},methods:{select(l,i){this.$emit("update:selection",i?[...this.selection,l]:this.selection.filter(s=>s!==l))}},template:`
        <div class="table-wrap catalog-brand-table">
            <table>
                <thead><tr>
                    <th v-if="permissions.edit || permissions.delete" scope="col">
                        <input type="checkbox" :aria-label="labels.select_page" :disabled="working"
                            :checked="items.every(({record}) => selection.includes(record.id))"
                            @change="$emit('update:selection', $event.target.checked ? items.map(({record}) => record.id) : [])">
                    </th>
                    <th scope="col">{{ hierarchy ? labels.category_level : "#" }}</th>
                    <th scope="col">{{ labels[namePrefix + '_name_en'] }}</th>
                    <th scope="col">{{ labels[namePrefix + '_name_ar'] }}</th>
                    <th scope="col">{{ labels.status }}</th>
                    <th v-if="permissions.edit || permissions.delete || (hierarchy && permissions.create)" scope="col">{{ labels.actions }}</th>
                </tr></thead>
                <tbody><tr v-for="({ record, parent, depth }, index) in items" :key="record.id" :class="{ 'is-selected': selection.includes(record.id) }">
                    <td v-if="permissions.edit || permissions.delete">
                        <input type="checkbox" :aria-label="labels.selection + ' ' + record.name" :checked="selection.includes(record.id)"
                            :disabled="working" @change="select(record.id, $event.target.checked)">
                    </td>
                    <td>{{ number(hierarchy ? depth : first + index) }}</td>
                    <td><div class="catalog-cell-name" :style="hierarchy ? { paddingInlineStart: (depth - 1) * 10 + 'px' } : null">
                        <button v-if="hierarchy && record.children?.length" type="button" class="catalog-tree-toggle"
                            :aria-expanded="expanded.has(record.id)" :aria-label="(expanded.has(record.id) ? labels.collapse : labels.expand) + ' ' + record.name"
                            @click="$emit('toggle', record.id)">{{ expanded.has(record.id) ? '−' : '+' }}</button>
                        <img v-if="record.image_url" :src="record.image_url" alt="" class="catalog-thumbnail" loading="lazy">
                        <bdi lang="en" dir="ltr">{{ record.translations?.en?.name || labels.unchosen }}</bdi>
                    </div></td>
                    <td><bdi lang="ar" dir="rtl">{{ record.translations?.ar?.name || labels.unchosen }}</bdi></td>
                    <td>
                        <label v-if="permissions.edit" class="catalog-brand-status-switch" :aria-busy="pendingStatus.has(record.id)">
                            <input type="checkbox" role="switch" :checked="pendingStatus.get(record.id) ?? record.active"
                                :disabled="pendingStatus.has(record.id)" :aria-label="labels.status + ' ' + record.name"
                                @change="$emit('set-status', record, $event.target.checked)">
                            <span aria-hidden="true" class="catalog-brand-status-track"></span>
                            <span>{{ (pendingStatus.get(record.id) ?? record.active) ? labels.active : labels.inactive }}</span>
                        </label>
                        <span v-else class="catalog-badge" :data-inactive="!record.active">{{ record.active ? labels.active : labels.inactive }}</span>
                    </td>
                    <td v-if="permissions.edit || permissions.delete || (hierarchy && permissions.create)"><div class="catalog-row-actions">
                        <button v-if="hierarchy && permissions.create && depth < 3" type="button" class="catalog-brand-action"
                            :aria-label="labels.add_child" :title="labels.add_child" @click="$emit('child', record)">+</button>
                        <button v-if="permissions.edit" type="button" class="catalog-brand-action" :id="'catalog-brand-edit-' + record.id"
                            :aria-label="labels.edit" :title="labels.edit" @click="$emit('edit', record, parent)">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-6"></path>
                                <path d="m14 7 3 3m-8 5 3.5-.6 7-7a2.1 2.1 0 0 0-3-3l-7 7L9 15Z"></path>
                            </svg>
                        </button>
                        <button v-if="permissions.delete" type="button" class="catalog-brand-action catalog-brand-action-delete"
                            :aria-label="labels.delete" :title="labels.delete" @click="$emit('remove', record)">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M6 7l.7 11a2 2 0 0 0 2 2h6.6a2 2 0 0 0 2-2L18 7"></path>
                                <path d="M10 11v5m4-5v5"></path>
                            </svg>
                        </button>
                    </div></td>
                </tr></tbody>
            </table>
        </div>
    `},ee=["name","slug","description","seo_title","seo_description"],Ne={name:200,slug:160,seo_title:160,seo_description:320},He={components:{CatalogBrandLogo:ye,CatalogPicker:de},props:{config:{type:Object,required:!0},record:{type:Object,required:!0}},emits:["saved","cancel"],setup({config:l,record:i},{emit:s}){const n=l.labels,v=l.kind==="products",F=l.kind==="categories",f=l.kind==="brands",m=f&&!i.id,q=f?["name"]:ee,h=a(l.locales.includes(l.locale)?l.locale:l.defaultLocale),_=ae(Object.fromEntries(l.locales.map(t=>[t,Object.fromEntries(ee.map(d=>[d,i.translations?.[t]?.[d]??""]))]))),b=ae({active:i.active??!0,sort_order:i.sort_order??0,sku:i.sku??"",category:i.category??"",price:i.price??"",unit:i.unit??"",stock_quantity:i.stock_quantity??"",illustration:i.illustration??"paper",color:i.color??"#EDF2EA",remove_image:!1}),g=a(i.parentChoice?[i.parentChoice]:[]),p=a(i.catalog_unit?[i.catalog_unit]:[]),w=a(i.brand?[i.brand]:[]),S=a(i.categories||[]),E=a(null),c=a(""),u=a({}),o=a(""),C=a(!1),L=I(()=>c.value||(b.remove_image?null:i.image_url)),P=(t,d)=>l.brandFieldLabels?.[d]?.[t]||n[t],x=t=>u.value[t]?.[0]||"",V=I(()=>Object.entries(u.value).find(([t])=>t==="category_ids"||t.startsWith("category_ids."))?.[1][0]),T=I(()=>l.locales.map(t=>({locale:t,error:ee.some(d=>x("translations."+t+"."+d))})));le(E,t=>{c.value&&URL.revokeObjectURL(c.value),c.value=t&&!f?URL.createObjectURL(t):""}),K(()=>{c.value&&URL.revokeObjectURL(c.value)});function j(t,d=h.value){return x("translations."+d+"."+t)||(d===l.defaultLocale?x(t):"")}function X(t,d){delete u.value["translations."+d+"."+t],d===l.defaultLocale&&delete u.value[t],!Object.keys(u.value).length&&o.value===n.field_errors&&(o.value="")}function A(){const t=new FormData;i.id&&t.set("_method","PUT"),l.standalone&&t.set("return_to_directory","1"),(!f||!i.id)&&t.set("active",b.active?"1":"0"),t.set("remove_image",b.remove_image?"1":"0");for(const[d,D]of Object.entries(_))for(const[z,N]of Object.entries(D))t.set("translations["+d+"]["+z+"]",N);if(E.value&&t.set("image",E.value),F&&t.set("parent_id",g.value[0]?.id??""),v){for(const d of["sku","category","price","unit","stock_quantity","illustration","color"])t.set(d,b[d]);for(const d of["name","description"])t.set(d,_[l.defaultLocale][d]);t.set("unit_id",p.value[0]?.id??""),t.set("brand_id",w.value[0]?.id??""),t.set("replace_categories","1"),S.value.forEach(({id:d})=>t.append("category_ids[]",d))}else t.set("sort_order",b.sort_order);return t}async function $(){C.value=!0,u.value={},o.value="";try{const t=await R(l.urls.index+(i.id?"/"+i.id:""),{method:"POST",body:A()});s("saved",t.data)}catch(t){if(t.status===422){u.value=t.errors;const d=l.locales.find(D=>ee.some(z=>j(z,D)));d&&(h.value=d),o.value=n.field_errors}else o.value=U(t,n)}finally{C.value=!1}}return{labels:n,product:v,category:F,values:b,parent:g,brand:w,unit:p,categories:S,languages:h,translations:_,visibleContentFields:q,brandFields:f,brandCreate:m,fieldLabel:P,limits:Ne,image:L,file:E,errors:u,errorFor:x,categoryError:V,fieldError:j,clearLocalizedError:X,localizedErrors:T,problem:o,saving:C,save:$}},template:`
        <form class="catalog-form" :class="{ 'catalog-brand-create': brandCreate }" @submit.prevent="save" novalidate>
            <div v-if="!brandFields" class="catalog-editor-heading">
                <div v-if="!config.standalone">
                    <button v-if="config.permissions.view" type="button" class="text-link catalog-link-button" :disabled="saving" @click="$emit('cancel')">{{ labels.back }}</button>
                    <h2>{{ (record.id ? labels.update : labels.new)[config.kind] }}</h2>
                </div>
                <a v-else-if="config.permissions.view" class="btn btn-light" :href="config.urls.index">{{ labels.cancel }}</a>
                <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? labels.saving : labels.save }}</button>
            </div>
            <p v-if="problem" role="alert" class="catalog-error">{{ problem }}</p>
            <fieldset :disabled="saving" class="catalog-form-layout">
                <div class="form-stack">
                    <section class="panel panel-body catalog-form-section">
                        <h3 v-if="!brandFields">{{ labels.translations }}</h3>
                        <catalog-brand-logo v-if="brandFields" :labels="labels" v-model="file" :existing="image"
                            :error="errorFor('image')" :disabled="saving">
                            <label v-if="record.image_url && !file" class="checkbox-label">
                                <input type="checkbox" v-model="values.remove_image"> {{ labels.remove_image }}
                            </label>
                        </catalog-brand-logo>
                        <div v-if="!brandFields" class="catalog-language" role="group" :aria-label="labels.translations">
                            <button v-for="item in localizedErrors" :key="item.locale" type="button" class="btn btn-light"
                                :aria-pressed="languages === item.locale" @click="languages = item.locale">
                                {{ labels.locales[item.locale] || item.locale }}
                                <span v-if="item.error" class="text-danger" :aria-label="labels.field_errors">●</span>
                            </button>
                        </div>
                        <p v-if="!brandFields" class="form-hint">{{ languages === config.defaultLocale ? labels.required_locale : labels.optional_locale }}</p>
                        <div :class="{ 'catalog-brand-languages': brandFields }">
                            <div v-for="locale in (brandFields ? config.locales : [languages])" :key="locale"
                                :class="{ 'catalog-brand-language-fields': brandFields }"
                                :lang="brandFields ? locale : undefined" :dir="brandFields ? (locale === 'ar' ? 'rtl' : 'ltr') : undefined">
                                <header v-if="brandFields" class="catalog-brand-language-heading">
                                    <h4 :lang="locale" dir="auto">{{ labels.native_locales[locale] || labels.locales[locale] || locale }}</h4>
                                    <small>{{ fieldLabel(locale === config.defaultLocale ? 'required_locale' : 'optional_locale', locale) }}</small>
                                </header>
                                <div class="form-stack">
                                    <label v-for="field in visibleContentFields" :key="field">
                                        <span>{{ fieldLabel(field, locale) }}<span v-if="brandFields && field === 'name' && locale === config.defaultLocale"
                                            class="catalog-brand-required" aria-hidden="true"> *</span></span>
                                        <textarea v-if="field === 'description' || field === 'seo_description'" v-model="translations[locale][field]"
                                            :rows="brandFields && field === 'description' ? 4 : 3" :lang="locale"
                                            :maxlength="limits[field] || (product ? 2000 : 5000)" :aria-invalid="!!fieldError(field, locale)"
                                            :aria-describedby="fieldError(field, locale) ? 'catalog-translation-error-' + locale + '-' + field : undefined"
                                            @input="clearLocalizedError(field, locale)" :dir="brandFields ? (locale === 'ar' ? 'rtl' : 'ltr') : 'auto'"></textarea>
                                        <input v-else v-model="translations[locale][field]" :maxlength="limits[field]" :lang="locale"
                                            :aria-invalid="!!fieldError(field, locale)" :aria-describedby="fieldError(field, locale) ? 'catalog-translation-error-' + locale + '-' + field : undefined"
                                            @input="clearLocalizedError(field, locale)" :required="field === 'name' && locale === config.defaultLocale"
                                            :dir="field === 'slug' ? 'ltr' : (brandFields ? (locale === 'ar' ? 'rtl' : 'ltr') : 'auto')">
                                        <small v-if="fieldError(field, locale)" :id="'catalog-translation-error-' + locale + '-' + field" class="text-danger">{{ fieldError(field, locale) }}</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <footer v-if="brandFields" class="catalog-brand-form-actions">
                            <a v-if="config.permissions.view" class="btn btn-light" :href="config.urls.index">{{ labels.cancel }}</a>
                            <button type="submit" class="btn btn-primary" :disabled="saving">
                                {{ saving ? labels.saving : (brandCreate ? labels.new.brands : labels.save) }}
                            </button>
                        </footer>
                    </section>
                    <section v-if="product || category" class="panel panel-body catalog-form-section">
                        <h3>{{ labels.placement }}</h3>
                        <div v-if="product" class="form-stack">
                            <catalog-picker id="entry-categories" :label="labels.category_ids" :placeholder="labels.pick_categories" :labels="labels"
                                :url="config.urls.categories" v-model="categories" :disabled="saving" :error="categoryError" multiple></catalog-picker>
                            <catalog-picker id="entry-brand" :label="labels.brand_id" :placeholder="labels.no_brand" :labels="labels"
                                :url="config.urls.brands" v-model="brand" :disabled="saving" :error="errorFor('brand_id')"></catalog-picker>
                            <label>{{ labels.category }}<small>{{ labels.category_hint }}</small>
                                <input v-model="values.category" maxlength="100" :required="!categories.length" :aria-invalid="!!errorFor('category')" dir="auto">
                                <small v-if="errorFor('category')" class="text-danger">{{ errorFor('category') }}</small>
                            </label>
                        </div>
                        <catalog-picker v-else id="entry-parent" :label="labels.parent_id" :placeholder="labels.no_parent" :labels="labels"
                            :url="config.urls.categories" :params="{ parent: 1, exclude: record.id }" v-model="parent"
                            :disabled="saving" :error="errorFor('parent_id')"></catalog-picker>
                    </section>
                </div>
                <div v-if="!brandFields" class="form-stack">
                    <section v-if="product" class="panel panel-body catalog-form-section">
                        <h3>{{ labels.details }}</h3>
                        <div class="form-stack">
                            <catalog-picker id="entry-unit" :label="labels.unit_id" :placeholder="labels.no_unit" :labels="labels"
                                :url="config.urls.units" v-model="unit" :disabled="saving" :error="errorFor('unit_id')"></catalog-picker>
                            <label v-for="field in ['sku', 'price', 'unit']" :key="field">{{ labels[field] }}
                                <small v-if="field === 'unit'">{{ labels.unit_hint }}</small>
                                <input v-model="values[field]" :type="field === 'price' ? 'number' : 'text'" :step="field === 'price' ? '0.01' : undefined"
                                    :min="field === 'price' ? '0.01' : undefined" :maxlength="field === 'sku' ? 100 : 150" :aria-invalid="!!errorFor(field)" :required="field !== 'unit' || !unit.length">
                                <small v-if="errorFor(field)" class="text-danger">{{ errorFor(field) }}</small>
                            </label>
                            <label>{{ labels.stock_quantity }}
                                <input v-model="values.stock_quantity" type="number" min="0" max="4294967295" step="1"
                                    :aria-invalid="!!errorFor('stock_quantity')">
                                <small v-if="errorFor('stock_quantity')" class="text-danger">{{ errorFor('stock_quantity') }}</small>
                            </label>
                        </div>
                    </section>
                    <section class="panel panel-body catalog-form-section">
                        <h3>{{ labels.visibility }}</h3>
                        <div class="form-stack">
                            <img v-if="image" :src="image" alt="" class="catalog-image-preview">
                            <label>{{ labels.image }}
                                <input type="file" accept="image/jpeg,image/png,image/webp" :aria-invalid="!!errorFor('image')" @change="file = $event.target.files[0] || null">
                                <small>{{ labels.upload_hint }}</small><small v-if="errorFor('image')" class="text-danger">{{ errorFor('image') }}</small>
                            </label>
                            <label v-if="record.image_url && !file" class="checkbox-label"><input type="checkbox" v-model="values.remove_image"> {{ labels.remove_image }}</label>
                            <template v-if="product">
                                <label>{{ labels.illustration }}
                                    <select v-model="values.illustration"><option v-for="(label, key) in labels.illustrations" :key="key" :value="key">{{ label }}</option></select>
                                    <small v-if="errorFor('illustration')" class="text-danger">{{ errorFor('illustration') }}</small>
                                </label>
                                <label>{{ labels.color }}<input type="color" v-model="values.color"><small v-if="errorFor('color')" class="text-danger">{{ errorFor('color') }}</small></label>
                            </template>
                            <label v-else>{{ labels.sort_order }}<input type="number" min="0" max="1000000" v-model="values.sort_order" :aria-invalid="!!errorFor('sort_order')">
                                <small v-if="errorFor('sort_order')" class="text-danger">{{ errorFor('sort_order') }}</small>
                            </label>
                            <label class="checkbox-label"><input type="checkbox" v-model="values.active"> {{ labels.active }}</label>
                        </div>
                    </section>
                </div>
            </fieldset>
        </form>
    `},We={components:{CatalogBrandDirectory:ze,CatalogBrandProducts:Me,CatalogBrandQuickForm:Ae,CatalogForm:He,CatalogPicker:de},props:{config:{type:Object,required:!0}},setup({config:l}){const{kind:i,labels:s,permissions:n,urls:v}=l,F=i==="brands",f=i==="products",m=i==="categories",q=i==="units",h=F||m||q,_=F?"brand":m?"category":"unit",b=a(null),g=a(null),p=a(l.initial||(l.mode==="create"?{}:null)),w=a([]),S=a(null),E=ae(new Map),c=a(""),u=[{value:"",label:"all_statuses",count:"all"},{value:"1",label:"active",count:"active"},{value:"0",label:"inactive",count:"inactive"}],o=a({current_page:1,last_page:1,total:0}),C=a(!1),L=a(""),P=a([]),x=new Map;let V=0;const T=a(new Set),j=a([]),X=a(0),A=a(""),$=a(!1),t=a(null),d=a(null),D=a(null),z=a(null),N=a(""),te=a([]),ie=a([]),se=a([]),re=new URLSearchParams(window.location.search),H=ae({q:re.get("q")||"",active:re.get("active")||"",sort:re.get("sort")||(F?"newest":"")}),ke=new Intl.NumberFormat(l.locale),_e=new Intl.NumberFormat(l.locale,{minimumFractionDigits:2,maximumFractionDigits:2}),M=e=>ke.format(e);let J,Y,oe,Q;const ce=I(()=>{const e=[],r=(y,k,W=null)=>{y.forEach(G=>{e.push({record:G,depth:k,parent:W}),G.children?.length&&T.value.has(G.id)&&r(G.children,k+1,G)})};return r(w.value,1),e});function ue(){const e=new Set,r=y=>y.forEach(k=>{k.children?.length&&(e.add(k.id),r(k.children))});r(w.value),T.value=e}function we(e){T.value.has(e)?T.value.delete(e):T.value.add(e)}function be(e){clearTimeout(x.get(e)),x.delete(e),P.value=P.value.filter(r=>r.id!==e)}function O(e){const r=++V;P.value.push({id:r,message:e}),x.set(r,setTimeout(()=>be(r),2e3))}async function B(e=1){if(clearTimeout(Y),!n.view)return;J?.abort(),J=new AbortController;const{signal:r}=J;C.value=!0,L.value="",j.value=[],A.value="";try{const y=await R(ne(v.index,{...H,page:e,brand_id:ie.value[0]?.id,category_id:se.value[0]?.id,unit_id:te.value[0]?.id}),{signal:r});if(r.aborted)return;if(w.value=y.data,o.value=y.meta,h&&(S.value=y.status_counts),e>y.meta.last_page){await B(y.meta.last_page);return}m&&(H.q||H.active)&&ue()}catch(y){r.aborted||(L.value=U(y,s))}finally{r.aborted||(C.value=!1)}}function xe(e,r){n[e.id?"edit":"create"]&&(oe=document.activeElement,p.value={...e,parentChoice:r?{id:r.id,name:r.name}:null},Z(()=>document.querySelector(".catalog-editor-heading button")?.focus()))}function ge(){l.mode&&n.view&&window.history.replaceState(null,"",v.index),p.value=null,Z(()=>{oe?.isConnected?oe.focus():document.querySelector("#admin-catalog")?.focus()})}function Fe(e){if(l.standalone&&n.view){window.location.assign(v.index);return}if(!n.view){l.mode==="create"?p.value={}:p.value={...e,parentChoice:p.value.parentChoice},X.value++,O(s.saved);return}ge(),O(s.saved),B(o.value.current_page)}function qe(e){j.value=e.target.checked?w.value.map(({id:r})=>r):[]}async function Ee(e){if(!(!n.edit||!j.value.length)){$.value=!0,A.value="";try{await R(v.index+"/bulk-status",{method:"PATCH",body:{ids:j.value,active:e}}),O(s.saved),await B(o.value.current_page)}catch(r){A.value=U(r,s)}finally{$.value=!1}}}function Se(e){n.delete&&(t.value=e,N.value="",D.value.showModal())}async function Le(e,r){if(!(!n.edit||E.has(e.id))){E.set(e.id,r),c.value="";try{await R(v.index+"/bulk-status",{method:"PATCH",body:{ids:[e.id],active:r}});const y=m?ce.value.some(k=>k.record===e):w.value.includes(e);H.active!==""||!y?await B(o.value.current_page):(e.active!==r&&S.value&&(S.value.active+=r?1:-1,S.value.inactive+=r?-1:1),e.active=r),O(s.saved)}catch(y){c.value=U(y,s)}finally{E.delete(e.id)}}}function Ce(e,r){n.edit&&(Q=null,b.value=null,g.value=m?{...e,parentChoice:r?{id:r.id,name:r.name}:null}:e,Z(()=>document.querySelector("#quick-brand-en")?.focus()))}function Te(e){n.create&&(b.value={id:e.id,name:e.name},Z(()=>document.querySelector("#quick-brand-en")?.focus()))}function pe(){if(Q==null)return;const e=document.getElementById("catalog-brand-edit-"+Q)||document.querySelector(".catalog-brand-search input");e&&(Q=null,e.focus())}function ve(e){Q=e,Z(pe)}function je(){const e=g.value.id;g.value=null,ve(e)}async function Be(){const e=g.value.id;g.value=null,O(s.saved),await B(o.value.current_page),ve(e)}function Pe(){O(s.saved),B()}async function Oe(){$.value=!0,N.value="";try{await R(v.index+"/"+t.value.id,{method:"DELETE"}),D.value.close(),O(s.deleted),B(o.value.current_page)}catch(e){N.value=U(e,s)}finally{$.value=!1}}function Re(e){d.value=e,Z(()=>z.value.showModal())}const Ue=I(()=>s.pagination.replace(":page",M(o.value.current_page)).replace(":last",M(o.value.last_page)).replace(":total",M(o.value.total))),Ie=I(()=>{const{current_page:e,last_page:r}=o.value,y=[...new Set([1,e-1,e,e+1,r])].filter(k=>k>=1&&k<=r).sort((k,W)=>k-W);return y.flatMap((k,W)=>W>0&&k-y[W-1]>1?["gap-"+k,k]:[k])}),Ve=I(()=>s[_+"_range"].replace(":from",M(o.value.from||0)).replace(":to",M(o.value.to||0)).replace(":total",M(o.value.total))),$e=f?["newest","name","price_low","price_high"]:["order","name","newest"];return le([H,ie,se,te],()=>{clearTimeout(Y),J?.abort(),C.value=!0,Y=setTimeout(()=>B(),240)}),he(()=>{n.view&&!l.standalone&&B(),l.saved&&O(s.saved)}),K(()=>{clearTimeout(Y),x.forEach(e=>clearTimeout(e)),J?.abort()}),{kind:i,labels:s,permissions:n,products:f,brands:F,units:q,directory:h,directoryLabel:_,parentSeed:b,addChild:Te,statusCounts:S,brandStatuses:u,isTree:m,editor:p,results:w,metadata:o,loading:C,failure:L,toasts:P,dismissToast:be,filters:H,sortOptions:$e,brand:ie,category:se,unit:te,expanded:T,selection:j,working:$,removal:t,dialog:D,detail:d,detailDialog:z,removeFailure:N,pageText:Ue,treeRows:ce,number:M,money:_e,load:B,openEditor:xe,closeEditor:ge,saved:Fe,confirmRemove:Se,destroy:Oe,openDetail:Re,toggle:we,expandAll:ue,togglePage:qe,bulkStatus:Ee,bulkFailure:A,formRevision:X,brandAdded:Pe,brandPages:Ie,brandRange:Ve,brandEditing:g,editBrand:Ce,closeBrandEditor:je,brandUpdated:Be,pendingBrandStatus:E,brandStatusFailure:c,setBrandStatus:Le,restoreBrandFocus:pe}},template:`
        <div class="catalog-workspace" :class="{ 'catalog-brands': directory }">
            <catalog-form v-if="editor" :key="(editor.id || 'new') + '-' + formRevision" :config="config" :record="editor" @saved="saved" @cancel="closeEditor"></catalog-form>
            <div v-if="!config.standalone" v-show="!editor && permissions.view">
                <div v-if="!directory" class="catalog-list-controls">
                    <form class="catalog-filters" role="search" @submit.prevent="load()">
                        <label><span class="sr-only">{{ products ? labels.search : labels.search_entries }}</span>
                            <input v-model="filters.q" type="search" maxlength="200" :placeholder="products ? labels.search : labels.search_entries">
                        </label>
                        <label><span class="sr-only">{{ labels.status }}</span>
                            <select v-model="filters.active"><option value="">{{ labels.all_statuses }}</option><option value="1">{{ labels.active }}</option><option value="0">{{ labels.inactive }}</option></select>
                        </label>
                        <label><span class="sr-only">{{ labels.sort }}</span>
                            <select v-model="filters.sort">
                                <option value="">{{ labels.sort }}</option>
                                <option v-for="option in sortOptions" :value="option" :key="option">{{ labels[option] }}</option>
                            </select>
                        </label>
                        <button type="submit" hidden></button>
                    </form>
                    <button v-if="permissions.create" type="button" class="btn btn-primary" @click="openEditor({})">{{ labels.new[kind] }}</button>
                </div>
                <div v-if="products" class="catalog-relation-filters">
                    <catalog-picker id="filter-category" :label="labels.category_ids" :placeholder="labels.all_categories" :labels="labels"
                        :url="config.urls.categories" v-model="category"></catalog-picker>
                    <catalog-picker id="filter-brand" :label="labels.brand_id" :placeholder="labels.all_brands" :labels="labels"
                        :url="config.urls.brands" v-model="brand"></catalog-picker>
                    <catalog-picker id="filter-unit" :label="labels.unit_id" :placeholder="labels.all_units" :labels="labels"
                        :url="config.urls.units" v-model="unit"></catalog-picker>
                </div>
                <div :class="{ 'catalog-brand-management': directory, 'catalog-brand-management-single': directory && !permissions.create && !brandEditing }">
                    <catalog-brand-quick-form v-if="directory && (permissions.create || brandEditing)"
                        :key="brandEditing?.id || 'new-' + (parentSeed?.id || 0)" :kind="kind" :parent-seed="parentSeed"
                        :parent-url="config.urls.categories" :record="brandEditing" :labels="labels" :url="config.urls.index"
                        @saved="brandEditing ? brandUpdated() : brandAdded()" @cancel="closeBrandEditor"></catalog-brand-quick-form>
                    <Transition name="catalog-brand-panel" mode="out-in" :css="directory" @after-enter="restoreBrandFocus">
                        <catalog-brand-products v-if="directory && brandEditing && config.relatedProducts" :key="brandEditing.id"
                            :brand-id="brands ? brandEditing.id : null" :category-id="isTree ? brandEditing.id : null" :unit-id="units ? brandEditing.id : null" :labels="labels" :url="config.relatedProducts.url"
                            :riyal-symbol="config.riyalSymbol" :locale="config.locale" :number="number"></catalog-brand-products>
                        <section v-else :class="{ 'panel catalog-brand-listing': directory }">
                            <header v-if="directory" class="catalog-brand-listing-header">
                                <h2>{{ labels['all_' + kind + '_heading'] }}</h2>
                            </header>
                            <form v-if="directory" class="catalog-brand-search" role="search" @submit.prevent="load()">
                                <label><span class="sr-only">{{ labels.search_entries }}</span>
                                    <input v-model="filters.q" type="search" maxlength="200" :placeholder="labels.search_entries">
                                </label>
                                <label class="catalog-brand-status-filter"><span class="sr-only">{{ labels.status }}</span>
                                    <select v-model="filters.active">
                                        <option v-for="status in brandStatuses" :key="status.count" :value="status.value">
                                            {{ labels[status.label] }}{{ statusCounts ? ' (' + number(statusCounts[status.count]) + ')' : '' }}
                                        </option>
                                    </select>
                                </label>
                            </form>
                            <div v-if="isTree && results.length && !loading" class="catalog-tree-controls">
                                <button type="button" class="text-link catalog-link-button" @click="expandAll">{{ labels.expand_all }}</button>
                                <button type="button" class="text-link catalog-link-button" @click="expanded = new Set()">{{ labels.collapse_all }}</button>
                            </div>
                            <div v-if="selection.length && permissions.edit" class="catalog-bulk">
                                <span>{{ labels.selection }} · {{ number(selection.length) }}</span>
                                <button type="button" class="btn btn-light" :disabled="working" @click="bulkStatus(true)">{{ labels.activate }}</button>
                                <button type="button" class="btn btn-light" :disabled="working" @click="bulkStatus(false)">{{ labels.deactivate }}</button>
                                <p v-if="bulkFailure" role="alert" class="catalog-error">{{ bulkFailure }}</p>
                            </div>
                            <p v-if="directory && brandStatusFailure" role="alert" class="catalog-error">{{ brandStatusFailure }}</p>
                            <div :aria-busy="loading" class="catalog-list" :class="{ panel: !directory || failure || (!loading && !results.length) }">
                                <div v-if="loading && directory" class="table-wrap catalog-brand-table catalog-brand-skeleton" role="status">
                                    <span class="sr-only">{{ labels.loading }}</span>
                                    <table aria-hidden="true">
                                        <thead><tr>
                                            <th v-if="permissions.edit || permissions.delete"><i class="catalog-brand-skeleton-box"></i></th>
                                            <th><i class="catalog-brand-skeleton-number"></i></th>
                                            <th>{{ labels[directoryLabel + '_name_en'] }}</th>
                                            <th>{{ labels[directoryLabel + '_name_ar'] }}</th>
                                            <th>{{ labels.status }}</th>
                                            <th v-if="permissions.edit || permissions.delete || (isTree && permissions.create)">{{ labels.actions }}</th>
                                        </tr></thead>
                                        <tbody><tr v-for="row in 5" :key="row" :style="{ '--brand-skeleton-delay': row * 65 + 'ms' }">
                                            <td v-if="permissions.edit || permissions.delete"><i class="catalog-brand-skeleton-box"></i></td>
                                            <td><i class="catalog-brand-skeleton-number"></i></td>
                                            <td><i :class="{ 'catalog-brand-skeleton-short': row % 2 === 0 }"></i></td>
                                            <td><i :class="{ 'catalog-brand-skeleton-short': row % 2 !== 0 }"></i></td>
                                            <td><i class="catalog-brand-skeleton-switch"></i></td>
                                            <td v-if="permissions.edit || permissions.delete">
                                                <div class="catalog-row-actions">
                                                    <i v-if="permissions.edit" class="catalog-brand-skeleton-action"></i>
                                                    <i v-if="permissions.delete" class="catalog-brand-skeleton-action"></i>
                                                </div>
                                            </td>
                                        </tr></tbody>
                                    </table>
                                </div>
                                <div v-else-if="loading" role="status" class="catalog-skeleton">
                                    <span class="sr-only">{{ labels.loading }}</span>
                                    <i v-for="index in 5" :key="index"></i>
                                </div>
                                <p v-else-if="failure" class="catalog-state" role="alert">
                                    {{ failure }} <button type="button" class="text-link catalog-link-button" @click="load()">{{ labels.retry }}</button>
                                </p>
                                <div v-else-if="!results.length" class="catalog-state"><strong>{{ directory && !filters.q && !filters.active ? labels['empty_' + kind] : labels.empty }}</strong></div>
                                <catalog-brand-directory v-else-if="directory" :records="isTree ? treeRows : results" :labels="labels" :permissions="permissions"
                                    v-model:selection="selection" :working="working" :number="number" :first="metadata.from || 1"
                                    :hierarchy="isTree" :name-prefix="directoryLabel" :expanded="expanded" :pending-status="pendingBrandStatus" @set-status="setBrandStatus"
                                    @toggle="toggle" @child="addChild" @edit="editBrand" @remove="confirmRemove"></catalog-brand-directory>
                                <div v-else class="table-wrap">
                                    <table>
                                        <thead><tr>
                                            <th v-if="permissions.edit" scope="col"><input type="checkbox" :aria-label="labels.select_page"
                                                :checked="results.length === selection.length" :disabled="working" @change="togglePage"></th>
                                            <th scope="col">{{ labels.name }}</th>
                                            <template v-if="products"><th scope="col">{{ labels.brand_id }}</th><th scope="col">{{ labels.category_ids }}</th><th scope="col">{{ labels.price }}</th><th scope="col">{{ labels.unit_id }}</th></template>
                                            <template v-else><th scope="col">{{ labels.product_count }}</th><th scope="col">{{ labels.sort_order }}</th></template>
                                            <th scope="col">{{ labels.status }}</th><th scope="col">{{ labels.actions }}</th>
                                        </tr></thead>
                                        <tbody><tr v-for="record in results" :key="record.id">
                                            <td v-if="permissions.edit"><input type="checkbox" :aria-label="labels.selection + ' ' + record.name" v-model="selection" :value="record.id" :disabled="working"></td>
                                            <td><div class="catalog-cell-name">
                                                <img v-if="record.image_url" :src="record.image_url" alt="" class="catalog-thumbnail">
                                                <div>
                                                    <button type="button" class="text-link catalog-link-button" @click="openDetail(record)">{{ record.name }}</button>
                                                    <small v-if="products || record.slug" dir="auto">{{ products ? record.sku : record.slug }}</small>
                                                </div>
                                            </div></td>
                                            <template v-if="products">
                                                <td>{{ record.brand?.name || labels.unchosen }}</td>
                                                <td><div class="catalog-category-tags">
                                                    <span v-for="item in record.categories" :key="item.id">{{ item.name }}</span>
                                                    <span v-if="!record.categories.length">{{ record.category || labels.unchosen }}</span>
                                                </div></td>
                                                <td><span class="mawrid-riyal-amount" dir="ltr"><img class="mawrid-riyal-symbol" :src="config.riyalSymbol" width="18" height="20" :alt="labels.saudi_riyal"><bdi>{{ money.format(record.price) }}</bdi></span></td>
                                                <td>{{ record.catalog_unit?.name || record.unit || labels.unchosen }}</td>
                                            </template>
                                            <template v-else><td>{{ number(record.products_count) }}</td><td>{{ number(record.sort_order) }}</td></template>
                                            <td><span class="catalog-badge" :data-inactive="!record.active">{{ record.active ? labels.active : labels.inactive }}</span></td>
                                            <td><div class="catalog-row-actions">
                                                <button v-if="permissions.edit" type="button" class="text-link catalog-link-button" @click="openEditor(record)">{{ labels.edit }}</button>
                                                <button v-if="permissions.delete" type="button" class="text-link catalog-link-button" @click="confirmRemove(record)">{{ labels.delete }}</button>
                                                <span v-if="!permissions.edit && !permissions.delete">{{ labels.unchosen }}</span>
                                            </div></td>
                                        </tr></tbody>
                                    </table>
                                </div>
                            </div>
                            <nav v-if="metadata.total && !failure" class="catalog-pagination" :aria-label="pageText">
                                <span role="status">{{ directory ? brandRange : pageText }}</span>
                                <button class="btn btn-light" type="button" :disabled="loading || metadata.current_page <= 1" @click="load(metadata.current_page - 1)">{{ labels.previous }}</button>
                                <template v-for="page in (directory ? brandPages : [])" :key="page">
                                    <button v-if="typeof page === 'number'" class="btn" :class="page === metadata.current_page ? 'btn-primary' : 'btn-light'" type="button"
                                        :aria-current="page === metadata.current_page ? 'page' : undefined" :disabled="loading" @click="page !== metadata.current_page && load(page)">{{ number(page) }}</button>
                                    <span v-else class="catalog-brand-pagination-gap" aria-hidden="true">…</span>
                                </template>
                                <button class="btn btn-light" type="button" :disabled="loading || metadata.current_page >= metadata.last_page" @click="load(metadata.current_page + 1)">{{ labels.next }}</button>
                            </nav>
                        </section>
                    </Transition>
                </div>
            </div>
            <div class="sr-only" aria-live="polite" aria-relevant="additions">
                <div v-for="toast in toasts" :key="toast.id">{{ toast.message }}</div>
            </div>
            <div v-if="toasts.length" class="success-toast-stack">
                <div v-for="toast in toasts" :key="toast.id" class="success-toast" data-visible="true">
                    <span class="success-toast-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"></path></svg>
                    </span>
                    <strong aria-hidden="true">{{ toast.message }}</strong>
                    <button class="success-toast-close" type="button" :aria-label="labels.dismiss" @click="dismissToast(toast.id)">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"></path></svg>
                    </button>
                </div>
            </div>
            <dialog ref="dialog" class="catalog-dialog" aria-labelledby="catalog-delete-title" @cancel="working && $event.preventDefault()">
                <h2 id="catalog-delete-title">{{ labels.delete_title }}</h2>
                <p v-if="removal">{{ (directory ? labels[directoryLabel + '_delete_confirm'] : labels.delete_confirm).replace(':name', removal.name) }}</p>
                <p v-if="removeFailure" class="catalog-error" role="alert">{{ removeFailure }}</p>
                <div class="catalog-dialog-actions">
                    <button type="button" class="btn btn-light" autofocus :disabled="working" @click="dialog.close()">{{ labels.cancel }}</button>
                    <button type="button" class="btn catalog-danger" :disabled="working" @click="destroy">{{ working ? labels.saving : labels.delete }}</button>
                </div>
            </dialog>
            <dialog ref="detailDialog" class="catalog-dialog" aria-labelledby="catalog-detail-title">
                <template v-if="detail">
                    <h2 id="catalog-detail-title">{{ detail.name }}</h2>
                    <img v-if="detail.image_url" :src="detail.image_url" alt="" class="catalog-image-preview">
                    <p v-if="detail.description" class="catalog-detail-description">{{ detail.description }}</p>
                    <span class="catalog-badge" :data-inactive="!detail.active">{{ detail.active ? labels.active : labels.inactive }}</span>
                    <div class="catalog-dialog-actions">
                        <button type="button" class="btn btn-light" autofocus @click="detailDialog.close()">{{ labels.back }}</button>
                    </div>
                </template>
            </dialog>
        </div>
    `},me=document.getElementById("admin-catalog"),fe=document.getElementById("admin-catalog-data");me&&fe&&De(We,{config:JSON.parse(fe.textContent)}).mount(me);
